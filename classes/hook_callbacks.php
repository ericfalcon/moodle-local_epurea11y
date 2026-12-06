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
 * Hook callbacks of local_epurea11y: what the guide « Accessibility of the course », the accessibility statement and the
 * preview of the files add to the pages, whatever the theme. On the pages drawn by the theme Épure, the statement and
 * the preview are its own: the plugin adds none ({@see sync::epure_page()}).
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
     * The link to the accessibility statement in the footer of the page (in the window « ? » of Boost), once published.
     *
     * @param \core\hook\output\before_standard_footer_html_generation $hook Hook.
     */
    public static function before_standard_footer_html_generation(
        \core\hook\output\before_standard_footer_html_generation $hook
    ): void {
        global $PAGE, $OUTPUT;
        if (accessibility_statement::shown($PAGE)) {
            $hook->add_html($OUTPUT->render_from_template('local_epurea11y/footer_link', [
                'url' => accessibility_statement::url()->out(false),
            ]));
        }
    }

    /**
     * Under the content of every page, the mention of the accessibility statement, once published. For whoever is
     * logged in: the files of a course opened in a preview, without leaving it; the text of the document of a resource
     * under it, in its page.
     *
     * For the teachers: the contents of the editors checked for the common mistakes of accessibility when a form is
     * saved; on the page of a course in edit mode, what the guide finds, under the header, and the points of each
     * activity beside its name.
     *
     * @param \core\hook\output\before_footer_html_generation $hook Hook.
     */
    public static function before_footer_html_generation(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $OUTPUT;
        if (during_initial_install() || $PAGE->pagelayout === 'maintenance') {
            return;
        }
        if (accessibility_statement::shown($PAGE)) {
            $hook->add_html($OUTPUT->render_from_template('local_epurea11y/a11y_mention', accessibility_statement::mention()));
        }
        if (!isloggedin() || isguestuser()) {
            return;
        }

        // The settings page of a theme: the contrast of each colour checked as it is chosen, with a suggestion.
        if (
            str_starts_with((string) $PAGE->pagetype, 'admin-setting-') && str_contains((string) $PAGE->pagetype, 'theme')
                && has_capability('moodle/site:config', \context_system::instance())
        ) {
            $fields = [];
            foreach (array_keys(theme_colours::themes()) as $theme) {
                if ($theme !== 'epure') {
                    $fields = array_merge($fields, theme_colours::fields($theme));
                }
            }
            if ($fields) {
                $PAGE->requires->js_call_amd('local_epurea11y/theme_colours', 'init', [$fields]);
            }
        }

        // The files of the resources that open in the preview, without leaving the course.
        if (file_preview::applies($PAGE) && ($files = file_preview::items($PAGE->course))) {
            $PAGE->requires->js_call_amd('local_epurea11y/file_preview', 'init');
            $hook->add_html($OUTPUT->render_from_template('local_epurea11y/page_data', [
                'id' => 'epure-file-preview-data',
                'json' => json_encode(['files' => $files], JSON_HEX_TAG | JSON_HEX_AMP),
            ]));
        }
        // The text of the document of a resource shown in its page (a PDF embedded…): to read, and to hear read aloud.
        if (file_preview::enabled($PAGE) && $PAGE->pagetype === 'mod-resource-view' && $PAGE->cm) {
            $file = file_preview::main_file($PAGE->cm);
            if ($file && document_text::supported((string) $file->get_mimetype())) {
                $PAGE->requires->js_call_amd('local_epurea11y/resource_text', 'init', [(int) $PAGE->cm->id]);
            }
        }

        if (!course_accessibility::enabled()) {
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
            $hook->add_html($OUTPUT->render_from_template('local_epurea11y/page_data', [
                'id' => 'epure-course-accessibility-data',
                'json' => json_encode(['cms' => $editmode['cms']], JSON_HEX_TAG | JSON_HEX_AMP),
            ]));
            $PAGE->requires->js_call_amd('local_epurea11y/course_accessibility', 'init');
        }
    }
}
