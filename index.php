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
// Purpose: index.php — Direct-access guard.
//          Prevents direct URL access to the plugin root directory by
//          redirecting to the GLPI home page. Required by GLPI plugin
//          security guidelines.
// ----------------------------------------------------------------------

/**
 * @var array $CFG_GLPI
 */
global $CFG_GLPI;

// Only redirect when running in a web context
if (PHP_SAPI !== 'cli') {
    header('Location: ' . ($CFG_GLPI['root_doc'] ?? '/'));
    exit;
}
