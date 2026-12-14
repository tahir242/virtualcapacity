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

/**
 * Raw capacity figures, in the shape CapacityRenderer::buildViewData() takes.
 */
final class Fixtures
{
    /**
     * A healthy hypervisor: 128 GB RAM, 24 cores, one VM.
     *
     * @param array<string, mixed> $overrides Keys to replace
     *
     * @return array<string, mixed>
     */
    public static function host(array $overrides = []): array
    {
        return $overrides + [
            'phys_ram_mb' => 131072,
            'phys_cores' => 24,
            'phys_storage_mb' => 1048576,
            'alloc_ram_mb' => 16384,
            'alloc_vcpu' => 4,
            'drives' => [
                ['designation' => 'RAID-5 array', 'type_name' => 'SSD', 'capacity_mb' => 1048576, 'serial' => 'SN1'],
            ],
            'volumes' => [
                ['name' => 'C:', 'mountpoint' => 'C:', 'filesystem' => 'NTFS', 'totalsize_mb' => 100000, 'freesize_mb' => 40000],
            ],
            'vms' => [
                ['name' => 'vm1', 'ram' => 16384, 'vcpu' => 4, 'storage' => 51200],
            ],
        ];
    }
}
