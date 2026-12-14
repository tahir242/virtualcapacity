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

/**
 * Standalone, printable capacity report for one computer:
 * /plugins/virtualcapacity/front/report.php?computers_id=<id>
 *
 * Authentication: GLPI 11's firewall only lets authenticated users reach
 * plugin front scripts (default strategy), so no session check is needed.
 * Authorization: Computer::can($id, READ) enforces both the Computer read
 * right and the entity restriction of the current profile.
 */

use Glpi\Exception\Http\AccessDeniedHttpException;
use Glpi\Exception\Http\BadRequestHttpException;
use Glpi\Exception\Http\NotFoundHttpException;
use GlpiPlugin\Virtualcapacity\CapacityRenderer;

// ---- Input validation: a positive integer, nothing else --------------
$rawId = $_GET['computers_id'] ?? '';
if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId <= 0) {
    throw new BadRequestHttpException(
        __('Missing or invalid computer ID.', 'virtualcapacity'),
    );
}
$computersId = (int) $rawId;

// ---- Existence, then authorization (rights + entity) -----------------
$computer = new Computer();
if (!$computer->getFromDB($computersId) || $computer->isTemplate()) {
    throw new NotFoundHttpException();
}
if (!$computer->can($computersId, READ)) {
    throw new AccessDeniedHttpException();
}

// Html::header() takes plain text and escapes it itself.
Html::header(
    sprintf(__('Capacity Report — %s', 'virtualcapacity'), $computer->getName()),
    '',
    ...Computer::getSectorizedDetails(),
);

CapacityRenderer::render($computersId, true);

Html::footer();
