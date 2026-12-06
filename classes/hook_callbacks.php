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
 * Hook callbacks of local_epurea11y: what the guide « Accessibility of the course » adds to the pages, whatever the
 * theme.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Just before the theme Épure is uninstalled, in the same request: its confirmations and its scores are taken
     * before Moodle drops its tables ({@see sync::before_theme_uninstall()}).
     *
     * @param \core\hook\after_config $hook Hook.
     */
    public static function after_config(\core\hook\after_config $hook): void {
        if (during_initial_install() || get_config('local_epurea11y', 'version') === false || !sync::uninstalling_theme()) {
            return;
        }
        sync::before_theme_uninstall();
    }

    /**
     * For the teachers: the contents of the editors checked for the common mistakes of accessibility when a form is
     * saved; on the page of a course in edit mode, what the guide finds, under the header, and the points of each
     * activity beside its name.
     *
     * @param \core\hook\output\before_footer_html_generation $hook Hook.
     */
    public static function before_footer_html_generation(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $OUTPUT;
        if (
            during_initial_install() || !isloggedin() || isguestuser() || $PAGE->pagelayout === 'maintenance'
                || !course_accessibility::enabled()
        ) {
            return;
        }
        $courseid = !empty($PAGE->course->id) && (int) $PAGE->course->id !== (int) SITEID ? (int) $PAGE->course->id : 0;
        $context = $courseid ? \context_course::instance($courseid) : null;

        // The check of the editors, with the guide of the whole course for its teachers.
        if (has_capability('moodle/course:manageactivities', $PAGE->context)) {
            $guide = $context && course_accessibility::can_use($context)
                ? course_accessibility::url($courseid)->out(false) : null;
            $PAGE->requires->js_call_amd('local_epurea11y/content_check', 'init', [$guide]);
        }

        // The course page in edit mode.
        if (
            $context && str_starts_with((string) $PAGE->pagetype, 'course-view-') && $PAGE->user_is_editing()
                && ($editmode = course_accessibility::edit_mode($PAGE->course))
        ) {
            $hook->add_html($OUTPUT->render_from_template('local_epurea11y/edit_bar', $editmode));
            // The points of each activity: their data in the page, a course has many activities.
            $hook->add_html(\html_writer::tag(
                'script',
                json_encode(['cms' => $editmode['cms']], JSON_HEX_TAG | JSON_HEX_AMP),
                ['type' => 'application/json', 'id' => 'epure-course-accessibility-data']
            ));
            $PAGE->requires->js_call_amd('local_epurea11y/course_accessibility', 'init');
        }
    }
}
