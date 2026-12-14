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

/**
 * hook.php — install and uninstall lifecycle, loaded by GLPI with setup.php.
 *
 * The plugin is read-only: it creates no tables, rights, configuration or
 * files. It only reads GLPI core inventory tables.
 */

/**
 * Installs the plugin. Nothing to create.
 */
function plugin_virtualcapacity_install(): bool
{
    return true;
}

/**
 * Uninstalls the plugin.
 *
 * Version 1.0.0 created an empty GLPI_PLUGIN_DOC_DIR/virtualcapacity
 * directory at install time; remove it if it is still there.
 */
function plugin_virtualcapacity_uninstall(): bool
{
    $docDir = GLPI_PLUGIN_DOC_DIR . '/virtualcapacity';
    if (!is_dir($docDir)) {
        return true;
    }

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($docDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($files as $fileInfo) {
        /** @var SplFileInfo $fileInfo */
        $path = $fileInfo->getPathname();
        $fileInfo->isDir() ? rmdir($path) : unlink($path);
    }

    rmdir($docDir);

    // A leftover empty folder must not block uninstalling the plugin.
    return true;
}
