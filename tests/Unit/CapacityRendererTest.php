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

namespace GlpiPlugin\Virtualcapacity\Tests\Unit;

use GlpiPlugin\Virtualcapacity\CapacityRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CapacityRendererTest extends TestCase
{
    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function storageProvider(): iterable
    {
        yield 'zero' => [0, '0 MB'];
        yield 'megabytes' => [512, '512 MB'];
        yield 'one GiB' => [1024, '1.0 GB'];
        yield 'fractional GB' => [1536, '1.5 GB'];
        yield 'one TiB' => [1048576, '1.00 TB'];
        yield 'multi TB' => [6606028, '6.30 TB'];
    }

    #[DataProvider('storageProvider')]
    public function testFormatStorage(int $mb, string $expected): void
    {
        self::assertSame($expected, CapacityRenderer::formatStorage($mb));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function barClassProvider(): iterable
    {
        yield 'healthy' => [59, 'bg-success'];
        yield 'warning starts at 60' => [60, 'bg-warning'];
        yield 'still warning' => [79, 'bg-warning'];
        yield 'danger starts at 80' => [80, 'bg-danger'];
        yield 'overcommitted' => [250, 'bg-danger'];
    }

    #[DataProvider('barClassProvider')]
    public function testUsageBarClass(int $pct, string $expected): void
    {
        self::assertSame($expected, CapacityRenderer::usageBarClass($pct));
    }

    public function testPercentIsNotCappedAndNeverNegative(): void
    {
        self::assertSame(50, CapacityRenderer::percent(5, 10));
        self::assertSame(200, CapacityRenderer::percent(12, 6));
        self::assertSame(0, CapacityRenderer::percent(5, 0));
        self::assertSame(0, CapacityRenderer::percent(-5, 10));
    }

    // ------------------------------------------------------------------
    // buildViewData(): business rules
    // ------------------------------------------------------------------

    public function testHealthyHost(): void
    {
        $view = CapacityRenderer::buildViewData(Fixtures::host());

        self::assertTrue($view['has_ram_data']);
        self::assertFalse($view['ram_overcommit']);
        self::assertSame(13, $view['ram_used_pct']);
        self::assertSame(87, $view['ram_avail_pct']);
        self::assertSame('112.0', $view['avail_ram_gb']);
        self::assertSame(17, $view['core_used_pct']);
        self::assertSame(20, $view['avail_cores']);
        self::assertSame('0.2', $view['cpu_ratio']);
        self::assertSame('1 VM', $view['vm_count_label']);
        self::assertSame('', $view['storage_unknown_note']);
    }

    public function testRamAndCpuOvercommitAreReportedAbove100Percent(): void
    {
        $view = CapacityRenderer::buildViewData(Fixtures::host([
            'phys_ram_mb' => 32768,
            'phys_cores' => 6,
            'alloc_ram_mb' => 40960,
            'alloc_vcpu' => 12,
        ]));

        self::assertTrue($view['ram_overcommit']);
        self::assertSame(125, $view['ram_used_pct']);
        self::assertSame(100, $view['ram_bar_pct'], 'Only the bar width is capped');
        self::assertSame(0, $view['ram_avail_pct']);
        self::assertSame(8192, $view['over_ram_mb']);
        self::assertSame(0, $view['avail_ram_mb']);

        self::assertTrue($view['cpu_overcommit']);
        self::assertSame(200, $view['core_used_pct']);
        self::assertSame(100, $view['core_bar_pct']);
        self::assertSame(6, $view['over_vcpu']);
        self::assertSame('2.0', $view['cpu_ratio']);
        self::assertSame('bg-danger', $view['core_bar_class']);
    }

    public function testHostWithoutHardwareDataIsNotReportedAsFree(): void
    {
        $view = CapacityRenderer::buildViewData(Fixtures::host([
            'phys_ram_mb' => 0,
            'phys_cores' => 0,
            'alloc_ram_mb' => 12589,
            'alloc_vcpu' => 4,
        ]));

        self::assertFalse($view['has_ram_data']);
        self::assertFalse($view['has_cpu_data']);
        self::assertFalse($view['ram_overcommit'], 'No data is not overcommit');
        self::assertFalse($view['cpu_overcommit']);
        self::assertSame(0, $view['ram_used_pct']);
        self::assertSame('', $view['cpu_ratio']);
    }

    public function testUnallocatedStorageIsUnknownWhenAVmStorageIsUnresolved(): void
    {
        $view = CapacityRenderer::buildViewData(Fixtures::host([
            'vms' => [
                ['name' => 'resolved', 'ram' => 1024, 'vcpu' => 1, 'storage' => 51200],
                ['name' => 'unresolved', 'ram' => 1024, 'vcpu' => 1, 'storage' => 0],
            ],
        ]));

        self::assertSame('Unknown', $view['avail_storage_disp']);
        self::assertStringContainsString('1', $view['storage_unknown_note']);
        self::assertSame('50.0 GB', $view['alloc_storage_disp']);
    }

    public function testUnallocatedStorageWhenEveryVmIsResolved(): void
    {
        $view = CapacityRenderer::buildViewData(Fixtures::host());

        // 1 TiB of drives minus a 50 GiB VM.
        self::assertSame('974.0 GB', $view['avail_storage_disp']);
    }

    public function testVolumeReportingMoreFreeThanTotalIsClamped(): void
    {
        $view = CapacityRenderer::buildViewData(Fixtures::host([
            'volumes' => [
                ['name' => 'X:', 'mountpoint' => 'X:', 'filesystem' => 'NTFS', 'totalsize_mb' => 1000, 'freesize_mb' => 1500],
            ],
        ]));

        self::assertSame(0, $view['logical_vols'][0]['used_pct']);
        self::assertSame('1000 MB', $view['logical_vols'][0]['free_disp']);
        self::assertSame(0, $view['disk_used_pct']);
        self::assertSame('0 MB', $view['vols_used_disp']);
    }

    public function testStorageSummaryColourFollowsDiskUsage(): void
    {
        $full = CapacityRenderer::buildViewData(Fixtures::host([
            'volumes' => [
                ['name' => 'C:', 'mountpoint' => 'C:', 'filesystem' => 'NTFS', 'totalsize_mb' => 1000, 'freesize_mb' => 100],
            ],
        ]));
        self::assertSame(90, $full['disk_used_pct']);
        self::assertSame('bg-danger', $full['storage_bg']);

        $healthy = CapacityRenderer::buildViewData(Fixtures::host([
            'volumes' => [
                ['name' => 'C:', 'mountpoint' => 'C:', 'filesystem' => 'NTFS', 'totalsize_mb' => 1000, 'freesize_mb' => 700],
            ],
        ]));
        self::assertSame(30, $healthy['disk_used_pct']);
        self::assertSame('bg-secondary', $healthy['storage_bg']);

        // The default fixture volume is 60 % used: amber.
        self::assertSame('bg-warning', CapacityRenderer::buildViewData(Fixtures::host())['storage_bg']);
    }

    public function testDriveTypeBadges(): void
    {
        $view = CapacityRenderer::buildViewData(Fixtures::host([
            'drives' => [
                ['designation' => 'a', 'type_name' => 'NVMe', 'capacity_mb' => 1, 'serial' => '—'],
                ['designation' => 'b', 'type_name' => '—', 'capacity_mb' => 1, 'serial' => '—'],
            ],
        ]));

        self::assertSame('bg-info text-dark', $view['phys_drives'][0]['type_badge']);
        self::assertSame('bg-light text-dark border', $view['phys_drives'][1]['type_badge']);
        self::assertSame(2, $view['drive_count']);
    }
}
