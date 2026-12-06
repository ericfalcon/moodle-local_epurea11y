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
 * Settings of local_epurea11y: the guide « Accessibility of the course » on or off, the pages of the accessibility of
 * the platform (the scores of the courses, what is covered, the reminder of the teachers).
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_epurea11y', new lang_string('pluginname', 'local_epurea11y'));
    if ($ADMIN->fulltree) {
        // The theme Épure with its own guide on: the plugin stays silent.
        if (\local_epurea11y\course_accessibility::theme_guide()) {
            $settings->add(new admin_setting_heading(
                'local_epurea11y/themeguide',
                '',
                html_writer::div(get_string('themeguide', 'local_epurea11y'), 'alert alert-info')
            ));
        }
        $settings->add(new admin_setting_configcheckbox(
            'local_epurea11y/enabled',
            new lang_string('enabled', 'local_epurea11y'),
            get_string('enabled_desc', 'local_epurea11y') . ' ' . \local_epurea11y\content_sources::report(),
            1
        ));
        $settings->add(new admin_setting_heading(
            'local_epurea11y/pages',
            new lang_string('a11yreports', 'local_epurea11y'),
            html_writer::alist([
                html_writer::link(new moodle_url('/local/epurea11y/scores.php'), get_string('a11yscores', 'local_epurea11y')),
                html_writer::link(\local_epurea11y\accessibility_coverage::url(), get_string('coverage', 'local_epurea11y')),
                html_writer::link(new moodle_url('/local/epurea11y/checklist.php'), get_string('checklist', 'local_epurea11y')),
            ])
        ));
    }
    $ADMIN->add('localplugins', $settings);
}

// The scores of the courses, in the reports, for the managers.
$ADMIN->add('reports', new admin_externalpage(
    'local_epurea11y_scores',
    new lang_string('a11yscores', 'local_epurea11y'),
    new moodle_url('/local/epurea11y/scores.php'),
    'local/epurea11y:viewscores'
));
