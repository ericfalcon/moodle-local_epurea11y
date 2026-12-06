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
 * Callbacks of local_epurea11y.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the guide « Accessibility of the course » to the menu of a course (« More »), for its teachers.
 *
 * @param navigation_node $navigation Node of the course.
 * @param stdClass $course Course.
 * @param context $context Context of the course.
 */
function local_epurea11y_extend_navigation_course(navigation_node $navigation, stdClass $course, context $context) {
    \local_epurea11y\course_accessibility::extend_navigation($navigation, $course, $context);
}
