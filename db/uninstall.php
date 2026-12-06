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
 * Uninstallation of local_epurea11y.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Gives the confirmations and the scores of the guide to the theme Épure, when it is installed, before Moodle drops the
 * tables of the plugin: its own guide goes on with them. Its guide was the source: they are already the same. The
 * accessibility statements too, made the same once more.
 *
 * @return bool
 */
function xmldb_local_epurea11y_uninstall() {
    \local_epurea11y\sync::statements();
    if (\local_epurea11y\sync::theme_tables() && !\local_epurea11y\sync::theme_source()) {
        \local_epurea11y\sync::to_theme();
    }
    return true;
}
