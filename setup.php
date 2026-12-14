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
// Purpose: setup.php — Required entry point for all GLPI plugins.
//          Contains ONLY:
//            1. Constants
//            2. plugin_init_virtualcapacity()    — hook/tab registration
//            3. plugin_version_virtualcapacity() — version metadata
//            4. plugin_virtualcapacity_check_prerequisites()
//            5. plugin_virtualcapacity_check_config()
//
//          Install/uninstall lifecycle is in hook.php (per GLPI guidelines).
// ----------------------------------------------------------------------

use Glpi\Plugin\Hooks;
use GlpiPlugin\Virtualcapacity\Profile;

// -----------------------------------------------------------------------
// 1. Plugin Constants
// -----------------------------------------------------------------------

define('PLUGIN_VIRTUALCAPACITY_VERSION', '1.0.0');

/** Minimum GLPI version (inclusive) */
define('PLUGIN_VIRTUALCAPACITY_MIN_GLPI', '11.0.0');

/** Maximum GLPI version (exclusive) */
define('PLUGIN_VIRTUALCAPACITY_MAX_GLPI', '11.0.99');

/** Plugin root directory */
define('PLUGIN_VIRTUALCAPACITY_DIR', __DIR__);

// No web-root constant: Plugin::getWebDir() is deprecated in GLPI 11, where
// plugin files are always served from /plugins/virtualcapacity/.

// -----------------------------------------------------------------------
// 2. Init Hook — Called on every page load when the plugin is active
// -----------------------------------------------------------------------

/**
 * Registers GLPI hooks, CSS assets, and tab classes.
 *
 * Per GLPI Plugin Guidelines this function must contain ONLY hook and
 * class registrations. Install/uninstall logic lives in hook.php.
 *
 * @return void
 */
function plugin_init_virtualcapacity(): void
{
    global $PLUGIN_HOOKS, $CFG_GLPI;

    // CSRF compliance — required for all GLPI 10+ / 11.x plugins
    $PLUGIN_HOOKS['csrf_compliant']['virtualcapacity'] = true;

    // Load the plugin stylesheet on every page
    $PLUGIN_HOOKS[Hooks::ADD_CSS]['virtualcapacity'] = 'virtualcapacity.css';

    // Post-init callback (defined in hook.php)
    $PLUGIN_HOOKS['post_init']['virtualcapacity'] = 'plugin_virtualcapacity_postinit';

    // Require an active user session before registering the tab
    if (!Session::getLoginUserID()) {
        return;
    }

    if (Plugin::isPluginActive('virtualcapacity')) {
        // Register the Profile class to inject a tab into the Computer form
        Plugin::registerClass(
            Profile::class,
            ['addtabon' => ['Computer']]
        );
    }
}

// -----------------------------------------------------------------------
// 3. Plugin Version Definition
// -----------------------------------------------------------------------

/**
 * Returns plugin metadata for GLPI's plugin manager.
 *
 * @return array{name:string, version:string, author:string, license:string,
 *               homepage:string, minGlpiVersion:string, maxGlpiVersion:string}
 */
function plugin_version_virtualcapacity(): array
{
    return [
        'name'           => __('Virtual Capacity', 'virtualcapacity'),
        'version'        => PLUGIN_VIRTUALCAPACITY_VERSION,
        'author'         => '<a href="https://github.com/tahir242">Tahir Ali Channa</a>',
        'license'        => 'GPL v3+',
        'homepage'       => 'https://github.com/tahir242/virtualcapacity',
        'minGlpiVersion' => PLUGIN_VIRTUALCAPACITY_MIN_GLPI,
        'maxGlpiVersion' => PLUGIN_VIRTUALCAPACITY_MAX_GLPI,
    ];
}

// -----------------------------------------------------------------------
// 4. Prerequisites Check
// -----------------------------------------------------------------------

/**
 * Checks that the system meets the plugin's minimum requirements.
 *
 * Evaluated by GLPI before allowing installation.
 *
 * @return bool True when all requirements are satisfied
 */
function plugin_virtualcapacity_check_prerequisites(): bool
{
    // PHP version
    if (PHP_MAJOR_VERSION < 8 || (PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION < 2)) {
        echo __('This plugin requires PHP 8.2 or higher.', 'virtualcapacity');
        return false;
    }

    // GLPI version
    if (!defined('GLPI_VERSION')) {
        return false;
    }

    return version_compare(GLPI_VERSION, PLUGIN_VIRTUALCAPACITY_MIN_GLPI, 'ge')
        && version_compare(GLPI_VERSION, PLUGIN_VIRTUALCAPACITY_MAX_GLPI, 'lt');
}

// -----------------------------------------------------------------------
// 5. Configuration Check
// -----------------------------------------------------------------------

/**
 * Checks the plugin's configuration status after installation.
 *
 * This plugin has no configuration requirements beyond activation.
 *
 * @param bool $verbose If true, output diagnostic messages
 * @return bool Always true — no configuration needed
 */
function plugin_virtualcapacity_check_config(bool $verbose = false): bool
{
    return true;
}
