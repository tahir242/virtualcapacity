<?php

declare(strict_types=1);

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
// Purpose: front/report.php — standalone, printable capacity report page.
//          Accessible via URL:
//            /plugins/virtualcapacity/front/report.php?computers_id=<id>
//
//          Authentication is required (Session::checkLoginUser()).
//          All rendering is delegated to CapacityRenderer::render() so
//          the view logic stays in the presentation layer.
// ----------------------------------------------------------------------

use GlpiPlugin\Virtualcapacity\CapacityRenderer;

// Bootstrap GLPI — path is 3 levels up from plugins/virtualcapacity/front/
include '../../../inc/includes.php';

// ---- Authentication check -------------------------------------------
Session::checkLoginUser();

// ---- Input validation -----------------------------------------------
$computersId = (int) ($_GET['computers_id'] ?? 0);

if ($computersId <= 0) {
    throw new \Glpi\Exception\Http\BadRequestHttpException(
        __('Missing or invalid computer ID.', 'virtualcapacity')
    );
}

// ---- Authorization: per-object check (entity-aware) -----------------
// Computer::can($id, READ) calls canView() AND canViewItem() → checkEntity()
// → Session::haveAccessToEntity(). The global canView() alone does not
// enforce entity boundaries — see security review finding HIGH/report.php:65.
$computer = new Computer();
if (!$computer->can($computersId, READ)) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}

$computerName = htmlspecialchars($computer->getName(), ENT_QUOTES, 'UTF-8');
$pageTitle = sprintf(__('Capacity Report — %s', 'virtualcapacity'), $computerName);

// ---- HTML header ----------------------------------------------------
Html::header(
    $pageTitle,
    $_SERVER['PHP_SELF'],
    'Assets',
    'computer'
);

// ---- Render capacity tab in print mode ------------------------------
// The toolbar (back button + print button) is rendered inside the Twig
// template so there is no duplicate HTML here.
CapacityRenderer::render($computersId, true);

// ---- HTML footer ----------------------------------------------------
Html::footer();
