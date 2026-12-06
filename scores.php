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
 * The accessibility of the courses of the platform, as their guides « Accessibility of the course » read them in the
 * background: the average score, the courses and the categories with the lowest scores, the score week by week, how the
 * reading goes, and the download of all the courses.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_epurea11y\accessibility_scores;

$categoryid = optional_param('categoryid', 0, PARAM_INT);

admin_externalpage_setup('local_epurea11y_scores', '', $categoryid ? ['categoryid' => $categoryid] : []);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('a11yscores', 'local_epurea11y'));
if (!accessibility_scores::active()) {
    echo $OUTPUT->notification(get_string('a11yscores_inactive', 'local_epurea11y'), \core\output\notification::NOTIFY_INFO);
} else {
    $data = accessibility_scores::export(time(), $categoryid);
    $data['url'] = (new moodle_url('/local/epurea11y/scores.php'))->out(false);
    echo $OUTPUT->render_from_template('local_epurea11y/scores', $data);
}
echo $OUTPUT->footer();
