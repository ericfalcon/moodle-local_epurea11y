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
 * The colours chosen in the settings of a theme, with their contrast and, under 4.5:1, the colour suggested.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_epurea11y\theme_colours;

$theme = optional_param('theme', $CFG->theme, PARAM_PLUGIN);
if (!array_key_exists($theme, theme_colours::themes())) {
    $theme = $CFG->theme;
}

admin_externalpage_setup('local_epurea11y_themecolours', '', $theme !== $CFG->theme ? ['theme' => $theme] : []);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('themecolours', 'local_epurea11y'));
echo $OUTPUT->render_from_template('local_epurea11y/theme_colours', theme_colours::export($theme));
echo $OUTPUT->footer();
