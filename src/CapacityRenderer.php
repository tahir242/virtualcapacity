<?php

/**
 * -------------------------------------------------------------------------
 * Virtual Capacity plugin for GLPI
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of Virtual Capacity.
 *
 * Virtual Capacity is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Virtual Capacity is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Virtual Capacity. If not, see <https://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2022-2026 by Virtual Capacity plugin team.
 * @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/tahir242/virtualcapacity
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

namespace GlpiPlugin\Virtualcapacity;

use Computer;
use Glpi\Application\View\TemplateRenderer;
use Html;

/**
 * Presentation layer for the capacity view.
 *
 *   1. render() collects raw figures from Capacity (database) and GLPI.
 *   2. buildViewData() turns them into every display value. It is a pure
 *      function: no database, no globals, so it is unit-tested directly.
 *   3. The result is passed to templates/capacity_tab.html.twig.
 */
class CapacityRenderer
{
    // ------------------------------------------------------------------
    // Public entry point
    // ------------------------------------------------------------------

    /**
     * Renders the full "Resource Capacity" tab via Twig.
     *
     * Called from:
     *   - CapacityTab::displayTabContentForItem() (tab inside Computer form)
     *   - front/report.php                     (standalone printable report)
     *
     * @param int  $computerId GLPI Computer primary key
     * @param bool $printMode  If true, adds the vc-print wrapper class
     */
    public static function render(int $computerId, bool $printMode = false): void
    {
        global $CFG_GLPI;

        $allocations = Capacity::getVmAllocations($computerId);

        // Do NOT pre-escape here: Twig auto-escapes every {{ }} expression.
        $computer = new Computer();
        $computerName = '';
        $backUrl = '';
        if ($computer->getFromDB($computerId)) {
            $computerName = $computer->getName();
            $backUrl = Computer::getFormURLWithID($computerId);
        }

        $data = self::buildViewData(
            [
                'phys_ram_mb' => Capacity::getPhysicalRam($computerId),
                'phys_cores' => Capacity::getPhysicalCores($computerId),
                'phys_storage_mb' => Capacity::getPhysicalStorageMb($computerId),
                'alloc_ram_mb' => $allocations['total_ram_mb'],
                'alloc_vcpu' => $allocations['total_vcpu'],
                'drives' => Capacity::getPhysicalDrives($computerId),
                'volumes' => Capacity::getLogicalVolumes($computerId),
                'vms' => Capacity::getLinkedVMs($computerId),
            ],
            $printMode,
        );

        TemplateRenderer::getInstance()->display(
            '@virtualcapacity/capacity_tab.html.twig',
            $data + [
                'computer_id' => $computerId,
                'computer_name' => $computerName,
                'back_url' => $backUrl,
                // GLPI 11 serves plugin files under /plugins/<key>/;
                // Plugin::getWebDir() is deprecated there.
                'report_url' => ($CFG_GLPI['root_doc'] ?? '')
                    . '/plugins/virtualcapacity/front/report.php?computers_id=' . $computerId,
                'generated_at' => $printMode ? Html::convDateTime(date('Y-m-d H:i:s')) : '',
            ],
        );
    }

    /**
     * Computes every value the templates display from raw capacity figures.
     *
     * Pure function (no database, no globals) so it can be unit-tested.
     *
     * @param array{
     *     phys_ram_mb: int,
     *     phys_cores: int,
     *     phys_storage_mb: int,
     *     alloc_ram_mb: int,
     *     alloc_vcpu: int,
     *     drives: array<int, array{designation: string, type_name: string, capacity_mb: int, serial: string}>,
     *     volumes: array<int, array{name: string, mountpoint: string, filesystem: string, totalsize_mb: int, freesize_mb: int}>,
     *     vms: array<int, array{name: string, ram: int, vcpu: int, storage: int}>
     * } $raw
     * @param bool $printMode True for the standalone report page
     *
     * @return array<string, mixed> Template variables
     */
    public static function buildViewData(array $raw, bool $printMode = false): array
    {
        $physRamMb = $raw['phys_ram_mb'];
        $physCores = $raw['phys_cores'];
        $physStorageMb = $raw['phys_storage_mb'];
        $allocRamMb = $raw['alloc_ram_mb'];
        $allocVcpu = $raw['alloc_vcpu'];
        $physDrives = $raw['drives'];
        $logicalVols = $raw['volumes'];
        $vms = $raw['vms'];

        // ── 2. Logical volumes — sanitise and aggregate ───────────────
        // Inventory can report free > total (stale or bad agent data):
        // clamp so used space never goes negative.
        $logTotalMb = 0;
        $logFreeMb = 0;
        $volsView = [];
        foreach ($logicalVols as $vol) {
            $totalMb = $vol['totalsize_mb'];
            $freeMb = max(0, min($vol['freesize_mb'], $totalMb));
            $usedMb = $totalMb - $freeMb;
            $logTotalMb += $totalMb;
            $logFreeMb += $freeMb;
            $volPct = self::percent($usedMb, $totalMb);
            $volsView[] = [
                'name' => $vol['name'],
                'filesystem' => $vol['filesystem'],
                'total_disp' => self::formatStorage($totalMb),
                'free_disp' => self::formatStorage($freeMb),
                'used_pct' => $volPct,
                'bar_class' => self::usageBarClass($volPct),
            ];
        }
        $logUsedMb = $logTotalMb - $logFreeMb;

        // ── 3. RAM & CPU derived values ───────────────────────────────
        // Percentages are NOT capped: allocating more than the host has
        // (overcommit) is common on hypervisors and must be visible.
        // Only the progress-bar width is capped at 100.
        $hasRamData = $physRamMb > 0;
        $hasCpuData = $physCores > 0;

        $availRamMb = $physRamMb - $allocRamMb;       // negative = overcommitted
        $availCores = $physCores - $allocVcpu;        // negative = overcommitted
        $ramOvercommit = $hasRamData && $availRamMb < 0;
        $cpuOvercommit = $hasCpuData && $availCores < 0;

        $ramUsedPct = self::percent($allocRamMb, $physRamMb);
        $coreUsedPct = self::percent($allocVcpu, $physCores);
        $ramAvailPct = max(0, 100 - $ramUsedPct);
        $coreAvailPct = max(0, 100 - $coreUsedPct);
        $cpuRatio = $hasCpuData ? number_format($allocVcpu / $physCores, 1) : '';

        // ── 4. Storage derived values ─────────────────────────────────
        $diskUsedPct = self::percent($logUsedMb, $logTotalMb);
        $diskFreePct = 100 - $diskUsedPct;

        // ── 5. Card colour classes for storage summary card ───────────
        $storageBg = $diskUsedPct >= 80 ? 'bg-danger'
                    : ($diskUsedPct >= 60 ? 'bg-warning' : 'bg-secondary');
        $storageTxt = $diskUsedPct >= 60 ? 'text-dark' : 'text-white';

        // ── 6. Physical drives — pre-compute per-row display values ───
        $drivesTotalMb = 0;
        $drivesView = [];
        foreach ($physDrives as $drive) {
            $drivesTotalMb += $drive['capacity_mb'];
            $drivesView[] = [
                'designation' => $drive['designation'],
                'type_name' => $drive['type_name'],
                'serial' => $drive['serial'],
                'cap_disp' => self::formatStorage($drive['capacity_mb']),
                'type_badge' => self::driveTypeBadgeClass($drive['type_name']),
            ];
        }

        // ── 7. VMs — pre-compute per-row display values ───────────────
        $allocStorageMb = 0;
        $unknownStorageCount = 0;
        $vmsView = [];
        foreach ($vms as $vm) {
            $vmRamMb = $vm['ram'];
            $vmPct = self::percent($vmRamMb, $physRamMb);
            $allocStorageMb += $vm['storage'];
            if ($vm['storage'] <= 0) {
                $unknownStorageCount++;
            }
            $vmsView[] = [
                'name' => $vm['name'],
                'ram_mb' => $vmRamMb,
                'ram_gb' => number_format($vmRamMb / 1024, 1),
                'vcpu' => $vm['vcpu'],
                'storage_mb' => $vm['storage'],
                'storage_disp' => self::formatStorage($vm['storage']),
                'ram_pct' => $vmPct,
                'ram_bar_pct' => min(100, $vmPct),
                'bar_class' => self::usageBarClass($vmPct),
            ];
        }

        // Unallocated storage is only meaningful when every VM's storage is
        // known: a VM whose disks could not be resolved would otherwise count
        // as 0 and overstate what is left.
        if ($physStorageMb <= 0) {
            $availStorageDisp = __('N/A', 'virtualcapacity');
        } elseif ($unknownStorageCount > 0) {
            $availStorageDisp = __('Unknown', 'virtualcapacity');
        } else {
            $availStorageDisp = self::formatStorage(max(0, $physStorageMb - $allocStorageMb));
        }
        $storageUnknownNote = $unknownStorageCount > 0
            ? sprintf(
                __('VMs with unknown storage: %d. Unallocated storage cannot be calculated.', 'virtualcapacity'),
                $unknownStorageCount,
            )
            : '';

        // ── 8. VM count label ─────────────────────────────────────────
        $vmCount = count($vms);
        $vmCountLabel = sprintf(_n('%d VM', '%d VMs', $vmCount, 'virtualcapacity'), $vmCount);

        return
            [
                // meta & toolbar
                'print_mode' => $printMode,

                // RAM card & progress
                'has_ram_data' => $hasRamData,
                'ram_overcommit' => $ramOvercommit,
                'phys_ram_mb' => $physRamMb,
                'phys_ram_gb' => number_format($physRamMb / 1024, 1),
                'alloc_ram_mb' => $allocRamMb,
                'alloc_ram_gb' => number_format($allocRamMb / 1024, 1),
                'avail_ram_mb' => max(0, $availRamMb),
                'avail_ram_gb' => number_format(max(0, $availRamMb) / 1024, 1),
                'over_ram_mb' => max(0, -$availRamMb),
                'over_ram_gb' => number_format(max(0, -$availRamMb) / 1024, 1),
                'ram_used_pct' => $ramUsedPct,
                'ram_bar_pct' => min(100, $ramUsedPct),
                'ram_avail_pct' => $ramAvailPct,
                'ram_bar_class' => self::usageBarClass($ramUsedPct),

                // CPU card & progress
                'has_cpu_data' => $hasCpuData,
                'cpu_overcommit' => $cpuOvercommit,
                'phys_cores' => $physCores,
                'alloc_vcpu' => $allocVcpu,
                'avail_cores' => max(0, $availCores),
                'over_vcpu' => max(0, -$availCores),
                'cpu_ratio' => $cpuRatio,
                'core_used_pct' => $coreUsedPct,
                'core_bar_pct' => min(100, $coreUsedPct),
                'core_avail_pct' => $coreAvailPct,
                'core_bar_class' => self::usageBarClass($coreUsedPct),

                // Storage card & progress
                'phys_storage_mb' => $physStorageMb,
                'phys_storage_disp' => self::formatStorage($physStorageMb),
                'log_total_mb' => $logTotalMb,
                'log_used_gb' => number_format($logUsedMb / 1024, 1),
                'log_free_gb' => number_format($logFreeMb / 1024, 1),
                'disk_used_pct' => $diskUsedPct,
                'disk_free_pct' => $diskFreePct,
                'disk_bar_class' => self::usageBarClass($diskUsedPct),
                'storage_bg' => $storageBg,
                'storage_txt' => $storageTxt,

                // Drives table
                'drive_count' => count($physDrives),
                'phys_drives' => $drivesView,
                'drives_total_disp' => self::formatStorage($drivesTotalMb),

                // Volumes table
                'logical_vols' => $volsView,
                'vols_total_disp' => self::formatStorage($logTotalMb),
                'vols_free_disp' => self::formatStorage($logFreeMb),
                'vols_used_disp' => self::formatStorage($logUsedMb),

                // VM table
                'vms' => $vmsView,
                'vm_count_label' => $vmCountLabel,
                'alloc_storage_disp' => self::formatStorage($allocStorageMb),
                'avail_storage_disp' => $availStorageDisp,
                'storage_unknown_note' => $storageUnknownNote,

                // i18n strings
                'i18n' => self::buildI18n(),
            ];
    }

    // ------------------------------------------------------------------
    // Public helpers (reusable outside this class)
    // ------------------------------------------------------------------

    /**
     * Returns $part as a whole-number percentage of $whole.
     *
     * Not capped at 100 (overcommit is reported as e.g. 200) and never
     * negative. Returns 0 when $whole is 0.
     *
     * @param int $part  Used / allocated amount
     * @param int $whole Total amount
     *
     * @return int Percentage, 0 or more
     */
    public static function percent(int $part, int $whole): int
    {
        if ($whole <= 0 || $part <= 0) {
            return 0;
        }

        return (int) round($part / $whole * 100);
    }

    /**
     * Returns a Bootstrap progress-bar background class based on usage %.
     *
     *    0 –  59 % → bg-success  (green  — healthy)
     *   60 –  79 % → bg-warning  (amber  — moderate)
     *   80 – 100 % → bg-danger   (red    — critical)
     *
     * @param int $pct 0–100
     *
     * @return string Bootstrap BG utility class
     */
    public static function usageBarClass(int $pct): string
    {
        return match (true) {
            $pct >= 80 => 'bg-danger',
            $pct >= 60 => 'bg-warning',
            default => 'bg-success',
        };
    }

    /**
     * Formats a storage value in MB to a human-readable string.
     *
     *   ≥ 1 TiB (1 048 576 MB) → X.XX TB
     *   ≥ 1 GiB (    1 024 MB) → X.X GB
     *   otherwise               → X MB
     *
     * @param int $mb Storage value in megabytes
     *
     * @return string Formatted string with unit suffix
     */
    public static function formatStorage(int $mb): string
    {
        if ($mb >= 1048576) {
            return number_format($mb / 1048576, 2) . ' TB';
        }
        if ($mb >= 1024) {
            return number_format($mb / 1024, 1) . ' GB';
        }

        return "{$mb} MB";
    }

    // ------------------------------------------------------------------
    // Private helpers
    // ------------------------------------------------------------------

    /**
     * Returns the Bootstrap badge class for a hard-drive type string.
     *
     * @param string $typeName Raw type name (e.g. 'SSD', 'HDD', 'NVMe')
     *
     * @return string Bootstrap badge + text classes
     */
    private static function driveTypeBadgeClass(string $typeName): string
    {
        return match (strtolower($typeName)) {
            'ssd' => 'bg-primary text-white',
            'hdd' => 'bg-secondary text-white',
            'nvme' => 'bg-info text-dark',
            default => 'bg-light text-dark border',
        };
    }

    /**
     * Builds the full i18n label array (resolved once per render call).
     *
     * @return array<string,string>
     */
    private static function buildI18n(): array
    {
        return [
            'tab_title' => __('Resource Capacity', 'virtualcapacity'),
            'print_report' => __('Print Report', 'virtualcapacity'),
            'back_to_computer' => __('Back to Computer', 'virtualcapacity'),
            'print_export_pdf' => __('Print / Export PDF', 'virtualcapacity'),
            'physical_ram' => __('Physical RAM', 'virtualcapacity'),
            'allocated_vms' => __('Allocated to VMs', 'virtualcapacity'),
            'available_ram' => __('Available RAM', 'virtualcapacity'),
            'cpu_cores' => __('CPU Cores', 'virtualcapacity'),
            'physical_storage' => __('Physical Storage', 'virtualcapacity'),
            'storage_summary' => __('Storage Summary', 'virtualcapacity'),
            'ram_util' => __('RAM Utilisation', 'virtualcapacity'),
            'cpu_util' => __('CPU Core Utilisation', 'virtualcapacity'),
            'disk_util' => __('Disk Utilisation', 'virtualcapacity'),
            'used' => __('Used', 'virtualcapacity'),
            'free' => __('Free', 'virtualcapacity'),
            'physical_drives' => __('Physical Hard Drives', 'virtualcapacity'),
            'logical_volumes' => __('Logical Volumes / Partitions', 'virtualcapacity'),
            'drive_model' => __('Drive / Model', 'virtualcapacity'),
            'drive_type' => __('Type', 'virtualcapacity'),
            'capacity' => __('Capacity', 'virtualcapacity'),
            'serial' => __('Serial', 'virtualcapacity'),
            'total_capacity' => __('Total Capacity', 'virtualcapacity'),
            'volume_name' => __('Volume Name', 'virtualcapacity'),
            'filesystem' => __('Filesystem', 'virtualcapacity'),
            'total_size' => __('Total Size', 'virtualcapacity'),
            'free_size' => __('Free Size', 'virtualcapacity'),
            'usage' => __('Usage', 'virtualcapacity'),
            'vm_breakdown' => __('Virtual Machine Breakdown', 'virtualcapacity'),
            'vm_name' => __('VM Name', 'virtualcapacity'),
            'ram_allocated' => __('RAM Allocated', 'virtualcapacity'),
            'vcpus' => __('vCPUs', 'virtualcapacity'),
            'storage_alloc' => __('Storage Allocated', 'virtualcapacity'),
            'ram_share' => __('RAM Share', 'virtualcapacity'),
            'total_allocated' => __('Total Allocated', 'virtualcapacity'),
            'available_unalloc' => __('Available (Unallocated)', 'virtualcapacity'),
            'no_vms' => __('No virtual machines linked to this host.', 'virtualcapacity'),
            'no_drives' => __('No physical hard drives found for this host.', 'virtualcapacity'),
            'no_volumes' => __('No logical volumes found for this host.', 'virtualcapacity'),
            'vcpus_allocated' => __('vCPUs allocated', 'virtualcapacity'),
            'cores'           => __('cores', 'virtualcapacity'),
            'not_available'   => __('N/A', 'virtualcapacity'),
            // Strings previously hardcoded in Twig templates
            'capacity_report_title' => __('Capacity Report — %s', 'virtualcapacity'),
            'generated_at_label'    => __('Generated: %s', 'virtualcapacity'),
            'drive_singular'        => __('drive', 'virtualcapacity'),
            'drive_plural'          => __('drives', 'virtualcapacity'),
            'pct_used_suffix'       => __('% used', 'virtualcapacity'),
            'no_volume_data'        => __('No volume data', 'virtualcapacity'),
            'used_label'            => __('used', 'virtualcapacity'),
            // Overcommit, missing-data and storage states
            'total'                 => __('Total', 'virtualcapacity'),
            'overcommitted'         => __('Overcommitted', 'virtualcapacity'),
            'over_by'               => __('Over by', 'virtualcapacity'),
            'physical_cores'        => __('physical cores', 'virtualcapacity'),
            'vcpu_ratio'            => __('vCPU:core ratio %s:1', 'virtualcapacity'),
            'no_ram_data'           => __('No memory recorded for this host.', 'virtualcapacity'),
            'no_cpu_data'           => __('No processor cores recorded for this host.', 'virtualcapacity'),
        ];
    }
}
