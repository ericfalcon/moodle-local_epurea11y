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
                $OUTPUT->render_from_template('local_epurea11y/settings_notice', [
                    'text' => get_string('themeguide', 'local_epurea11y'),
                ])
            ));
        }
        $settings->add(new admin_setting_configcheckbox(
            'local_epurea11y/enabled',
            new lang_string('enabled', 'local_epurea11y'),
            get_string('enabled_desc', 'local_epurea11y') . ' ' . \local_epurea11y\content_sources::report(),
            1
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_epurea11y/filepreview',
            new lang_string('filepreview', 'local_epurea11y'),
            new lang_string('filepreview_desc', 'local_epurea11y'),
            1
        ));
        $statementurl = \local_epurea11y\accessibility_statement::url(0)->out(false);
        $settings->add(new admin_setting_heading(
            'local_epurea11y/statement',
            new lang_string('statementsettings', 'local_epurea11y'),
            $OUTPUT->render_from_template('local_epurea11y/settings_statement', [
                'description' => get_string(
                    'statementsettings_desc',
                    'local_epurea11y',
                    $OUTPUT->render_from_template('local_epurea11y/link', ['url' => $statementurl, 'label' => $statementurl])
                ),
                'modelnote' => \local_epurea11y\accessibility_statement::model_note(),
                'wizardurl' => \local_epurea11y\accessibility_statement::edit_url()->out(false),
            ])
        ));
        $settings->add(new admin_setting_heading(
            'local_epurea11y/pages',
            new lang_string('a11yreports', 'local_epurea11y'),
            $OUTPUT->render_from_template('local_epurea11y/settings_links', ['links' => [
                ['url' => (new moodle_url('/local/epurea11y/scores.php'))->out(false),
                    'label' => get_string('a11yscores', 'local_epurea11y')],
                ['url' => \local_epurea11y\accessibility_coverage::url()->out(false),
                    'label' => get_string('coverage', 'local_epurea11y')],
                ['url' => (new moodle_url('/local/epurea11y/checklist.php'))->out(false),
                    'label' => get_string('checklist', 'local_epurea11y')],
                ['url' => (new moodle_url('/local/epurea11y/theme_colours.php'))->out(false),
                    'label' => get_string('themecolours', 'local_epurea11y')],
            ]])
        ));
    }
    $ADMIN->add('localplugins', $settings);

    // The accessibility statement, filled step by step: a page of its own, for the administrators.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_epurea11y_a11ystatement',
        new lang_string('a11ywizard', 'local_epurea11y'),
        new moodle_url('/local/epurea11y/statement_edit.php')
    ));

    // The colours of the themes and their contrast, beside the themes.
    $ADMIN->add('themes', new admin_externalpage(
        'local_epurea11y_themecolours',
        new lang_string('themecolours', 'local_epurea11y'),
        new moodle_url('/local/epurea11y/theme_colours.php')
    ));
}

// The scores of the courses, in the reports, for the managers.
$ADMIN->add('reports', new admin_externalpage(
    'local_epurea11y_scores',
    new lang_string('a11yscores', 'local_epurea11y'),
    new moodle_url('/local/epurea11y/scores.php'),
    'local/epurea11y:viewscores'
));
