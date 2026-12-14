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

// ----------------------------------------------------------------------
// Author:  Tahir Ali Channa
// Purpose: Data layer — retrieves raw hardware metrics for a Computer
//          from GLPI's core tables. All HTML rendering is delegated to
//          CapacityRenderer and tab registration is handled by CapacityTab.
// ----------------------------------------------------------------------

declare(strict_types=1);

namespace GlpiPlugin\Virtualcapacity;

use Glpi\DBAL\QueryExpression;

/**
 * Class Capacity
 *
 * Pure data-access layer: provides all public static methods that query
 * GLPI core tables for hardware metrics of a Computer.
 *
 * Data methods are public static so they can be called by:
 *   - CapacityRenderer::render()   (tab output)
 *   - front/report.php             (standalone printable report)
 */
class Capacity
{
    // ------------------------------------------------------------------
    // Data Layer — GLPI DB Iterator Queries
    // All methods are PUBLIC STATIC to be accessible from front/report.php
    // ------------------------------------------------------------------

    /**
     * Returns total physical RAM (MB) installed on the host computer.
     *
     * Tables: glpi_items_devicememories LEFT JOIN glpi_devicememories
     * Column: `size` (MB), falling back to the model's `size_default`
     *
     * @param int $computerId Computer primary key
     *
     * @return int Total physical RAM in MB
     */
    public static function getPhysicalRam(int $computerId): int
    {
        global $DB;

        // Per-item size wins; when it is empty (manually added component),
        // fall back to the memory model's size_default.
        $iterator = $DB->request([
            'SELECT' => [
                new QueryExpression(
                    'SUM(IF(COALESCE(`glpi_items_devicememories`.`size`, 0) > 0,'
                    . ' `glpi_items_devicememories`.`size`,'
                    . ' COALESCE(`glpi_devicememories`.`size_default`, 0))) AS `total_size`',
                ),
            ],
            'FROM' => 'glpi_items_devicememories',
            'LEFT JOIN' => [
                'glpi_devicememories' => [
                    'ON' => [
                        'glpi_items_devicememories' => 'devicememories_id',
                        'glpi_devicememories' => 'id',
                    ],
                ],
            ],
            'WHERE' => [
                'glpi_items_devicememories.items_id' => $computerId,
                'glpi_items_devicememories.itemtype' => 'Computer',
                'glpi_items_devicememories.is_deleted' => 0,
            ],
        ]);

        if ($iterator->count() > 0) {
            $row = $iterator->current();

            return (int) ($row['total_size'] ?? 0);
        }

        return 0;
    }

    /**
     * Returns total physical CPU cores on the host computer.
     *
     * Tables: glpi_items_deviceprocessors LEFT JOIN glpi_deviceprocessors
     * Column: `nbcores` per socket (falling back to the model's
     *         `nbcores_default`); SUM across all sockets
     *
     * @param int $computerId Computer primary key
     *
     * @return int Total physical CPU cores
     */
    public static function getPhysicalCores(int $computerId): int
    {
        global $DB;

        // Per-item core count wins; when it is empty (manually added CPU),
        // fall back to the processor model's nbcores_default.
        $iterator = $DB->request([
            'SELECT' => [
                new QueryExpression(
                    'SUM(IF(COALESCE(`glpi_items_deviceprocessors`.`nbcores`, 0) > 0,'
                    . ' `glpi_items_deviceprocessors`.`nbcores`,'
                    . ' COALESCE(`glpi_deviceprocessors`.`nbcores_default`, 0))) AS `total_cores`',
                ),
            ],
            'FROM' => 'glpi_items_deviceprocessors',
            'LEFT JOIN' => [
                'glpi_deviceprocessors' => [
                    'ON' => [
                        'glpi_items_deviceprocessors' => 'deviceprocessors_id',
                        'glpi_deviceprocessors' => 'id',
                    ],
                ],
            ],
            'WHERE' => [
                'glpi_items_deviceprocessors.items_id' => $computerId,
                'glpi_items_deviceprocessors.itemtype' => 'Computer',
                'glpi_items_deviceprocessors.is_deleted' => 0,
            ],
        ]);

        if ($iterator->count() > 0) {
            $row = $iterator->current();

            return (int) ($row['total_cores'] ?? 0);
        }

        return 0;
    }

    /**
     * Returns total physical hard-drive raw capacity (MB) for the host.
     *
     * Uses GREATEST(per_item_capacity, model_default) to always pick the
     * best available value — so manually-entered RAID volumes without a
     * per-item MB still show their model capacity_default.
     *
     * Tables: glpi_items_deviceharddrives  LEFT JOIN glpi_deviceharddrives
     *
     * @param int $computerId Computer primary key
     *
     * @return int Total raw physical capacity in MB
     */
    public static function getPhysicalStorageMb(int $computerId): int
    {
        global $DB;

        $iterator = $DB->request([
            'SELECT' => [
                new QueryExpression(
                    'SUM(GREATEST(COALESCE(`glpi_items_deviceharddrives`.`capacity`, 0),'
                    . ' COALESCE(`glpi_deviceharddrives`.`capacity_default`, 0))) AS `total_capacity`',
                ),
            ],
            'FROM' => 'glpi_items_deviceharddrives',
            'LEFT JOIN' => [
                'glpi_deviceharddrives' => [
                    'ON' => [
                        'glpi_items_deviceharddrives' => 'deviceharddrives_id',
                        'glpi_deviceharddrives' => 'id',
                    ],
                ],
            ],
            'WHERE' => [
                'glpi_items_deviceharddrives.items_id' => $computerId,
                'glpi_items_deviceharddrives.itemtype' => 'Computer',
                'glpi_items_deviceharddrives.is_deleted' => 0,
            ],
        ]);

        if ($iterator->count() > 0) {
            $row = $iterator->current();

            return (int) ($row['total_capacity'] ?? 0);
        }

        return 0;
    }

    /**
     * Returns each physical hard drive attached to this host.
     *
     * Tables: glpi_items_deviceharddrives
     *         LEFT JOIN glpi_deviceharddrives
     *         LEFT JOIN glpi_deviceharddrivetypes
     *
     * @param int $computerId Computer primary key
     *
     * @return array<int, array{designation:string, type_name:string, capacity_mb:int, serial:string}>
     */
    public static function getPhysicalDrives(int $computerId): array
    {
        global $DB;

        $drives = [];

        $iterator = $DB->request([
            'SELECT' => [
                'glpi_items_deviceharddrives.id',
                'glpi_items_deviceharddrives.serial',
                new QueryExpression(
                    'GREATEST(COALESCE(`glpi_items_deviceharddrives`.`capacity`, 0),'
                    . ' COALESCE(`glpi_deviceharddrives`.`capacity_default`, 0)) AS `capacity_mb`',
                ),
                'glpi_deviceharddrives.designation',
                'glpi_deviceharddrivetypes.name AS type_name',
            ],
            'FROM' => 'glpi_items_deviceharddrives',
            'LEFT JOIN' => [
                'glpi_deviceharddrives' => [
                    'ON' => [
                        'glpi_items_deviceharddrives' => 'deviceharddrives_id',
                        'glpi_deviceharddrives' => 'id',
                    ],
                ],
                'glpi_deviceharddrivetypes' => [
                    'ON' => [
                        'glpi_deviceharddrives' => 'deviceharddrivetypes_id',
                        'glpi_deviceharddrivetypes' => 'id',
                    ],
                ],
            ],
            'WHERE' => [
                'glpi_items_deviceharddrives.items_id' => $computerId,
                'glpi_items_deviceharddrives.itemtype' => 'Computer',
                'glpi_items_deviceharddrives.is_deleted' => 0,
            ],
            'ORDERBY' => 'glpi_items_deviceharddrives.id',
        ]);

        foreach ($iterator as $row) {
            $drives[] = [
                'designation' => $row['designation'] ?? __('(unnamed)', 'virtualcapacity'),
                'type_name' => $row['type_name'] ?? '—',
                'capacity_mb' => (int) ($row['capacity_mb'] ?? 0),
                'serial' => $row['serial'] ?? '—',
            ];
        }

        return $drives;
    }

    /**
     * Returns logical disk volumes (mount points) for the host.
     *
     * Table:  glpi_items_disks  (populated by GLPI Agent inventory)
     * Column: totalsize / freesize both in MB
     *
     * Only volumes with totalsize > 0 are included (skips unmounted entries).
     *
     * @param int $computerId Computer primary key
     *
     * @return array<int, array{name:string, mountpoint:string, filesystem:string, totalsize_mb:int, freesize_mb:int}>
     */
    public static function getLogicalVolumes(int $computerId): array
    {
        global $DB;

        $volumes = [];

        $iterator = $DB->request([
            'SELECT' => [
                'glpi_items_disks.id',
                'glpi_items_disks.name',
                'glpi_items_disks.mountpoint',
                'glpi_items_disks.totalsize',
                'glpi_items_disks.freesize',
                'glpi_filesystems.name AS fs_name',
            ],
            'FROM' => 'glpi_items_disks',
            'LEFT JOIN' => [
                'glpi_filesystems' => [
                    'ON' => [
                        'glpi_items_disks' => 'filesystems_id',
                        'glpi_filesystems' => 'id',
                    ],
                ],
            ],
            'WHERE' => [
                'glpi_items_disks.items_id' => $computerId,
                'glpi_items_disks.itemtype' => 'Computer',
                'glpi_items_disks.is_deleted' => 0,
                new QueryExpression('`glpi_items_disks`.`totalsize` > 0'),
            ],
            'ORDERBY' => 'glpi_items_disks.id',
        ]);

        foreach ($iterator as $row) {
            $volumes[] = [
                'name' => $row['name'] ?? __('(unnamed)', 'virtualcapacity'),
                'mountpoint' => $row['mountpoint'] ?? '—',
                'filesystem' => $row['fs_name'] ?? '—',
                'totalsize_mb' => (int) ($row['totalsize'] ?? 0),
                'freesize_mb' => (int) ($row['freesize'] ?? 0),
            ];
        }

        return $volumes;
    }

    /**
     * Returns aggregated VM allocations (RAM + vCPU) for this host.
     *
     * Table: glpi_itemvirtualmachines
     *   `ram`  — stored in MB
     *   `vcpu` — virtual CPU count
     *
     * @param int $computerId Computer primary key
     *
     * @return array{total_ram_mb: int, total_vcpu: int}
     */
    public static function getVmAllocations(int $computerId): array
    {
        global $DB;

        $result = ['total_ram_mb' => 0, 'total_vcpu' => 0];

        // Both aggregates share the same table and WHERE clause — fetch in one query.
        $iter = $DB->request([
            'SELECT' => [
                new QueryExpression('SUM(`ram`)  AS `total_ram`'),
                new QueryExpression('SUM(`vcpu`) AS `total_vcpu`'),
            ],
            'FROM'  => 'glpi_itemvirtualmachines',
            'WHERE' => self::vmCriteria($computerId),
        ]);

        if ($iter->count() > 0) {
            $row = $iter->current();
            $result['total_ram_mb'] = (int) ($row['total_ram']  ?? 0);
            $result['total_vcpu']   = (int) ($row['total_vcpu'] ?? 0);
        }

        return $result;
    }

    /**
     * Counts the VMs hosted on this computer (the computer itself excluded).
     *
     * Used to decide whether the "Resource Capacity" tab applies at all:
     * a desktop or a guest VM has nothing to show.
     *
     * @param int $computerId Computer primary key
     *
     * @return int Number of hosted VMs
     */
    public static function countLinkedVMs(int $computerId): int
    {
        return countElementsInTable('glpi_itemvirtualmachines', self::vmCriteria($computerId));
    }

    /**
     * WHERE criteria selecting the VMs hosted on a computer.
     *
     * An inventory agent running inside a guest can report the guest itself
     * as a virtual machine of that computer. Such a row has the computer's
     * own UUID and is not a hosted VM, so it is excluded.
     *
     * @param int $computerId Computer primary key
     *
     * @return array<int|string, mixed>
     */
    private static function vmCriteria(int $computerId): array
    {
        global $DB;

        $criteria = [
            'itemtype' => 'Computer',
            'items_id' => $computerId,
            'is_deleted' => 0,
        ];

        $hostIter = $DB->request([
            'SELECT' => ['uuid'],
            'FROM' => 'glpi_computers',
            'WHERE' => ['id' => $computerId],
            'LIMIT' => 1,
        ]);
        $hostUuid = $hostIter->count() > 0 ? (string) ($hostIter->current()['uuid'] ?? '') : '';

        if ($hostUuid !== '') {
            $criteria[] = [
                'OR' => [
                    ['uuid' => null],
                    ['NOT' => ['uuid' => $hostUuid]],
                ],
            ];
        }

        return $criteria;
    }

    /**
     * Returns individual VM records linked to this host.
     *
     * @param int $computerId Computer primary key
     *
     * @return array<int, array{name: string, ram: int, vcpu: int, storage: int}>
     */
    public static function getLinkedVMs(int $computerId): array
    {
        global $DB;

        $vms = [];

        $iterator = $DB->request([
            'SELECT' => ['uuid', 'name', 'ram', 'vcpu'],
            'FROM' => 'glpi_itemvirtualmachines',
            'WHERE' => self::vmCriteria($computerId),
            'ORDER' => 'name ASC',
        ]);

        foreach ($iterator as $row) {
            $uuid = $row['uuid'] ?? '';
            $storageMb = 0;

            if (!empty($uuid)) {
                // Resolve the VM's inventory UUID to a Computer row.
                // Restrict to entities the current session can access so that
                // a VM migrated between entities cannot expose storage data from
                // a Computer in an entity the viewer has no right to see.
                // See security review finding LOW/Capacity.php:365.
                $compIter = $DB->request([
                    'SELECT' => ['id'],
                    'FROM'   => 'glpi_computers',
                    'WHERE'  => [
                        'uuid'        => $uuid,
                        'is_deleted'  => 0,
                        'is_template' => 0,
                    ] + getEntitiesRestrictCriteria('glpi_computers'),
                    'LIMIT'  => 1,
                ]);

                if ($compIter->count() > 0) {
                    $compRow = $compIter->current();
                    $vmCompId = (int) $compRow['id'];

                    // Sum disks for this VM
                    $diskIter = $DB->request([
                        'SELECT' => [new QueryExpression('SUM(`totalsize`) AS `total_storage`')],
                        'FROM' => 'glpi_items_disks',
                        'WHERE' => [
                            'itemtype' => 'Computer',
                            'items_id' => $vmCompId,
                            'is_deleted' => 0,
                        ],
                    ]);
                    if ($diskIter->count() > 0) {
                        $diskRow = $diskIter->current();
                        $storageMb = (int) ($diskRow['total_storage'] ?? 0);
                    }
                }
            }

            $vms[] = [
                'name' => $row['name'] ?? __('(unnamed)', 'virtualcapacity'),
                'ram' => (int) ($row['ram'] ?? 0),
                'vcpu' => (int) ($row['vcpu'] ?? 0),
                'storage' => $storageMb,
            ];
        }

        return $vms;
    }
}
