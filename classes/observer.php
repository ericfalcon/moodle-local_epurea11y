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

namespace local_epurea11y;

/**
 * Event observers of local_epurea11y.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Forgets what the guide « Accessibility of the course » read of a course whose contents changed: an activity, a
     * section, the course, a chapter of a book, a page of a lesson, a question.
     *
     * @param \core\event\base $event Change of a content.
     */
    public static function course_content_changed(\core\event\base $event): void {
        if (!empty($event->courseid) && (int) $event->courseid !== (int) SITEID) {
            course_accessibility::forget((int) $event->courseid);
        }
    }

    /**
     * Any event: when an activity of a course creates, changes or deletes something (its content, its texts, its
     * files), the guide forgets what it read of the course, for its next view to read it again. For every module, of
     * Moodle or of another plugin, without knowing its events. Called for each event of the site: a few comparisons,
     * and a deletion in the cache only when needed.
     *
     * @param \core\event\base $event Event.
     */
    public static function activity_changed(\core\event\base $event): void {
        if (
            $event->crud === 'r' || empty($event->courseid) || (int) $event->courseid === SITEID
                || !str_starts_with((string) $event->component, 'mod_')
        ) {
            return;
        }
        course_accessibility::forget((int) $event->courseid);
    }

    /**
     * Deletes the confirmations of an activity deleted.
     *
     * @param \core\event\course_module_deleted $event Event.
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        global $DB;
        $DB->delete_records(course_accessibility::TABLE, ['courseid' => $event->courseid, 'cmid' => $event->objectid]);
        course_accessibility::forget((int) $event->courseid);
    }

    /**
     * Deletes the confirmations and the scores of a course deleted.
     *
     * @param \core\event\course_deleted $event Event.
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        $DB->delete_records(course_accessibility::TABLE, ['courseid' => $event->objectid]);
        $DB->delete_records(accessibility_scores::TABLE, ['courseid' => $event->objectid]);
        // What was read of it, without asking for its score again (forget()): it is gone.
        \cache::make('local_epurea11y', 'courseaccessibility')->delete((int) $event->objectid);
    }

    /**
     * Deletes the confirmations of a user deleted.
     *
     * @param \core\event\user_deleted $event Event.
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->delete_records(course_accessibility::TABLE, ['userid' => $event->objectid]);
    }

    /**
     * The guide of the theme Épure turned on or off (for the site or for an IOMAD company): the confirmations and the
     * scores of the guide used until then copied to the other, before it is used.
     *
     * A setting of the accessibility statement changed in the theme: the plugin gets it ({@see sync::statements()}).
     *
     * @param \core\event\config_log_created $event Event.
     */
    public static function config_changed(\core\event\config_log_created $event): void {
        $other = $event->other;
        $name = (string) ($other['name'] ?? '');
        // A setting of the accessibility statement, in the theme or in the plugin: the other one gets it.
        $statement = in_array($name, \local_epurea11y\accessibility_statement::names(), true)
            || str_starts_with($name, 'companya11y_');
        if (
            $statement && in_array($other['plugin'] ?? '', ['theme_epure', 'local_epurea11y'], true)
                && get_config('local_epurea11y', 'version') !== false
        ) {
            sync::statements();
            return;
        }
        if (
            ($other['plugin'] ?? '') !== 'theme_epure'
                || ($name !== 'courseaccessibility' && !str_starts_with($name, 'companystyle_'))
                || get_config('local_epurea11y', 'version') === false || !sync::theme_tables()
                || \core_component::get_component_directory('theme_epure') === null
        ) {
            return;
        }
        // The guide used until then: the theme when its guide was on before this change.
        $old = (string) ($other['oldvalue'] ?? '');
        $wason = $name === 'courseaccessibility' ? sync::theme_config_on($old) : sync::theme_config_on(null, [$name => $old]);
        // The copy from the guide used until then, which also remembers it as the source: the next run sees the change
        // and adds to the new one what it misses.
        if ($wason) {
            sync::from_theme();
        } else {
            sync::to_theme();
        }
    }
}
