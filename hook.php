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
 * @copyright Copyright (C) 2022-2026 by Virtual Capacity plugin team.
 * @license   GPL v3+ https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/tahir242/virtualcapacity
 * -------------------------------------------------------------------------
 */

// ----------------------------------------------------------------------
// Author:  Tahir Ali Channa
// Purpose: hook.php — Plugin install/uninstall lifecycle functions and
//          all callback hook implementations for the virtualcapacity plugin.
//          Loaded automatically by GLPI alongside setup.php.
// ----------------------------------------------------------------------

/**
 * Plugin install process.
 *
 * Called when the plugin is installed from the GLPI Plugin Manager.
 * Creates the plugin document directory under GLPI_PLUGIN_DOC_DIR so
 * the plugin can safely write files without needing write access to its
 * own source directory (per the GLPI Plugin Guidelines).
 *
 * This plugin uses no custom database tables; it reads exclusively from
 * GLPI core tables:
 *   glpi_items_devicememories, glpi_items_deviceprocessors,
 *   glpi_itemvirtualmachines, glpi_items_deviceharddrives,
 *   glpi_deviceharddrives, glpi_deviceharddrivetypes,
 *   glpi_items_disks, glpi_filesystems
 *
 * @return bool True on success
 */
function plugin_virtualcapacity_install(): bool
{
    // Create the plugin document directory (writable area outside the plugin dir)
    $docDir = GLPI_PLUGIN_DOC_DIR . '/virtualcapacity';
    if (!is_dir($docDir)) {
        mkdir($docDir, 0755, true);
    }

    return true;
}

/**
 * Plugin uninstall process.
 *
 * Called when the plugin is uninstalled from the GLPI Plugin Manager.
 * Removes the plugin document directory created during install.
 *
 * @return bool True on success
 */
function plugin_virtualcapacity_uninstall(): bool
{
    // Remove the plugin document directory and all its contents
    $docDir = GLPI_PLUGIN_DOC_DIR . '/virtualcapacity';
    if (is_dir($docDir)) {
        // Recursively remove directory contents
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($docDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $fileInfo) {
            $fileInfo->isDir() ? rmdir($fileInfo->getRealPath()) : unlink($fileInfo->getRealPath());
        }
        rmdir($docDir);
    }

    return true;
}

/**
 * Post-init hook — called after all plugins have been initialised.
 *
 * At this point every plugin's types are registered, making it safe to
 * interact with other plugins' item types. For Virtual Capacity this is
 * a no-op placeholder for future extensibility.
 *
 * @return void
 */
function plugin_virtualcapacity_postinit(): void
{
    // Reserved for future cross-plugin interaction.
}
