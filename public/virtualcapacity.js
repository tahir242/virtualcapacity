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
 * Print button handler, loaded on every page through the ADD_JAVASCRIPT
 * hook. Event delegation also covers tab content loaded later by AJAX, and
 * avoids inline onclick handlers, which GLPI's Content Security Policy blocks.
 */

document.addEventListener('click', (event) => {
    const target = event.target instanceof Element
        ? event.target.closest('[data-vc-action="print"]')
        : null;

    if (target !== null) {
        event.preventDefault();
        window.print();
    }
});
