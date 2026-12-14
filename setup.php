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

use Glpi\Plugin\Hooks;
use GlpiPlugin\Virtualcapacity\CapacityTab;

/**
 * setup.php — the entry point GLPI loads for every plugin.
 *
 * Contains only constants, plugin_init_virtualcapacity() (hook and tab
 * registration) and plugin_version_virtualcapacity() (metadata and
 * requirements). The install/uninstall lifecycle lives in hook.php.
 */

define('PLUGIN_VIRTUALCAPACITY_VERSION', '1.1.0');

/** Minimal GLPI version, inclusive */
define('PLUGIN_VIRTUALCAPACITY_MIN_GLPI', '11.0.0');

/** Maximum GLPI version, exclusive */
define('PLUGIN_VIRTUALCAPACITY_MAX_GLPI', '11.0.99');

/** Minimal PHP version, inclusive (same as GLPI 11) */
define('PLUGIN_VIRTUALCAPACITY_MIN_PHP', '8.2');

/**
 * Registers hooks, assets and the "Resource Capacity" tab.
 *
 * Called by GLPI on every request while the plugin is active.
 */
function plugin_init_virtualcapacity(): void
{
    /** @var array<string, array<string, mixed>> $PLUGIN_HOOKS */
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['virtualcapacity'] = true;

    // Served from public/ (GLPI 11 drops the "public" segment from URLs).
    $PLUGIN_HOOKS[Hooks::ADD_CSS]['virtualcapacity'] = 'virtualcapacity.css';
    // Print button handler: a static file instead of an inline onclick,
    // so the plugin works under GLPI's Content Security Policy.
    $PLUGIN_HOOKS[Hooks::ADD_JAVASCRIPT]['virtualcapacity'] = 'virtualcapacity.js';

    if (!Session::getLoginUserID()) {
        return;
    }

    Plugin::registerClass(CapacityTab::class, ['addtabon' => ['Computer']]);
}

/**
 * Plugin metadata and requirements, read by GLPI's plugin manager.
 *
 * GLPI checks the "requirements" block itself before installation, so
 * no plugin_virtualcapacity_check_prerequisites() function is needed.
 *
 * @return array<string, mixed>
 */
function plugin_version_virtualcapacity(): array
{
    return [
        'name'          => __('Virtual Capacity', 'virtualcapacity'),
        'version'       => PLUGIN_VIRTUALCAPACITY_VERSION,
        'author'        => '<a href="https://github.com/tahir242">Tahir Ali Channa</a>',
        'license'       => 'GPLv3+',
        'homepage'      => 'https://github.com/tahir242/virtualcapacity',
        'csp_compliant' => true,
        'requirements'  => [
            'glpi' => [
                'min' => PLUGIN_VIRTUALCAPACITY_MIN_GLPI,
                'max' => PLUGIN_VIRTUALCAPACITY_MAX_GLPI,
            ],
            'php' => [
                'min' => PLUGIN_VIRTUALCAPACITY_MIN_PHP,
            ],
        ],
    ];
}

/**
 * Configuration check, called by GLPI after installation.
 *
 * The plugin has no configuration, so it is always ready.
 *
 * @param bool $verbose Whether to print diagnostics (unused)
 */
function plugin_virtualcapacity_check_config(bool $verbose = false): bool
{
    return true;
}
