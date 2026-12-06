<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Installation of local_epurea11y.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Takes the confirmations and the scores of the guide of the theme Épure, when it is installed or its tables are there:
 * the teachers find their guide as they left it. Its accessibility statements too.
 *
 * @return bool
 */
function xmldb_local_epurea11y_install() {
    if (\local_epurea11y\sync::theme_tables()) {
        \local_epurea11y\sync::from_theme();
    }
    \local_epurea11y\sync::statements();
    return true;
}
