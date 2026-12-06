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
 * Event observers of local_epurea11y: what the guide « Accessibility of the course » read of a course is forgotten when
 * its contents change; the confirmations and the scores of what is deleted go with it.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [];
// The changes of the activities, the sections, the course; a chapter of a book, a page of a lesson, a question.
foreach (
    [
    '\core\event\course_module_created', '\core\event\course_module_updated', '\core\event\course_section_updated',
    '\core\event\course_updated', '\core\event\course_section_created', '\core\event\course_section_deleted',
    '\core\event\question_created', '\core\event\question_updated', '\core\event\question_deleted',
    ] as $eventname
) {
    $observers[] = ['eventname' => $eventname, 'callback' => '\local_epurea11y\observer::course_content_changed'];
}
$observers = array_merge($observers, [
    [
        'eventname' => '\core\event\course_module_deleted',
        'callback' => '\local_epurea11y\observer::course_module_deleted',
    ],
    [
        'eventname' => '\core\event\course_deleted',
        'callback' => '\local_epurea11y\observer::course_deleted',
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\local_epurea11y\observer::user_deleted',
    ],
    // The guide of the theme Épure turned on or off: the data of the one used until then copied to the other.
    [
        'eventname' => '\core\event\config_log_created',
        'callback' => '\local_epurea11y\observer::config_changed',
    ],
    // Any change made in an activity, by any module of Moodle or of another plugin, without knowing its events.
    [
        'eventname' => '*',
        'callback' => '\local_epurea11y\observer::activity_changed',
    ],
]);
