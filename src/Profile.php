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
 * Virtual Capacity is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * Virtual Capacity is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Virtual Capacity. If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 *
 * @copyright Copyright (C) 2022-2026 by Virtual Capacity plugin team.
 * @license   GPL v3+ https://www.gnu.org/licenses/gpl-3.0.html
 *
 * @link      https://github.com/tahir242/virtualcapacity
 * -------------------------------------------------------------------------
 */

// ----------------------------------------------------------------------
// Author:  Tahir Ali Channa
// Purpose: Tab registration layer — registers the "Resource Capacity" tab
//          on Computer objects that host VMs and delegates rendering to
//          CapacityRenderer.
//          All data retrieval is handled by the Capacity data layer.
// ----------------------------------------------------------------------

declare(strict_types=1);

namespace GlpiPlugin\Virtualcapacity;

use CommonGLPI;
use Computer;

/**
 * Class Profile
 *
 * Implements the CommonGLPI tab interface for the Virtual Capacity plugin.
 * Responsible solely for tab registration and delegating rendering to
 * CapacityRenderer. Data access is provided by the Capacity class.
 */
class Profile extends CommonGLPI
{
    // ------------------------------------------------------------------
    // Tab Registration
    // ------------------------------------------------------------------

    /** Plugin icon — Tabler Icons class */
    public static function getIcon(): string
    {
        return 'ti ti-chart-dots-3';
    }

    /**
     * Returns the display name for the tab.
     *
     * @param int $nb Number of items (unused for single-named tab)
     *
     * @return string Translated tab label
     */
    public static function getTypeName($nb = 0): string
    {
        return __('Resource Capacity', 'virtualcapacity');
    }

    /**
     * Registers this tab on supported item types.
     *
     * @param CommonGLPI $item         The host object
     * @param int        $withtemplate 0 = normal, 1 = template
     *
     * @return string Tab name HTML (empty string = tab hidden)
     */
    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        // Only hypervisors (computers hosting at least one VM) get the tab:
        // on a desktop or a guest VM every "allocated to VMs" figure is empty
        // or misleading.
        if (
            $item instanceof Computer
            && (int) $withtemplate === 0
            && Capacity::countLinkedVMs((int) $item->getID()) > 0
        ) {
            return '<span class="d-flex align-items-center">'
                . '<i class="' . self::getIcon() . ' me-2"></i>'
                . self::getTypeName()
                . '</span>';
        }

        return '';
    }

    /**
     * Delegates rendering to CapacityRenderer.
     *
     * @param CommonGLPI $item         The Computer object
     * @param int        $tabnum       Tab index (always 1 here)
     * @param int        $withtemplate Template flag
     *
     * @return bool Always true
     */
    public static function displayTabContentForItem(
        CommonGLPI $item,
        $tabnum = 1,
        $withtemplate = 0
    ): bool {
        if ($item instanceof Computer) {
            CapacityRenderer::render((int) $item->getID());
        }

        return true;
    }
}
