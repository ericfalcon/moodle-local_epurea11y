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
 * Hook callbacks for local_epurea11y.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    // Just before the theme Épure is uninstalled: its confirmations and its scores taken, before Moodle drops its tables.
    [
        'hook' => \core\hook\after_config::class,
        'callback' => [\local_epurea11y\hook_callbacks::class, 'after_config'],
    ],
    // The link to the accessibility statement in the footer.
    [
        'hook' => \core\hook\output\before_standard_footer_html_generation::class,
        'callback' => [\local_epurea11y\hook_callbacks::class, 'before_standard_footer_html_generation'],
    ],
    // The mention of the statement, the preview of the files, the check of the editors and the guide in the course page.
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_epurea11y\hook_callbacks::class, 'before_footer_html_generation'],
    ],
];
