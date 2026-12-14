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

/*
 * PHPStan bootstrap. GLPI is not booted (no database, no kernel): only its
 * Composer autoloader and constants are loaded; its classes are read from
 * source through the scanDirectories setting in phpstan.neon. The plugin must be
 * installed in GLPI's plugins/ folder, so GLPI sits two levels up.
 */

$glpiRoot = dirname(__DIR__, 3);

require_once $glpiRoot . '/vendor/autoload.php';
require_once $glpiRoot . '/src/autoload/constants.php';

// Runtime constants defined by GLPI's kernel at boot.
foreach (['GLPI_ROOT' => $glpiRoot, 'GLPI_PLUGIN_DOC_DIR' => $glpiRoot . '/files/_plugins'] as $name => $value) {
    if (!defined($name)) {
        define($name, $value);
    }
}

require_once dirname(__DIR__) . '/setup.php';
