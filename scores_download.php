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
 * Download of the accessibility of all the courses ({@see \local_epurea11y\accessibility_scores}), or of a category, in
 * a format of Moodle: each course with its score, its mistakes by severity and
 * when it was read. For the files of a quality process or an annual audit.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_epurea11y\accessibility_scores;
<<<<<<< plugin
=======
use local_epurea11y\iomad;
use local_epurea11y\management;
>>>>>>> theme now

require_login(null, false);
$dataformat = required_param('dataformat', PARAM_ALPHA);
$categoryid = optional_param('categoryid', 0, PARAM_INT);
$context = context_system::instance();
require_capability('local/epurea11y:viewscores', $context);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/epurea11y/scores_download.php'));

$latest = array_values(accessibility_scores::latest($categoryid, $companyid));
// The campus of each course, for the whole platform of IOMAD.
$campuses = !$companyid && iomad::installed()
    ? iomad::course_companies(array_map(fn($record) => (int) $record->courseid, $latest)) : null;
$columns = [];
foreach (array_keys(accessibility_scores::download_row(null, $campuses)) as $column) {
    $columns[$column] = get_string('a11yscores_column_' . $column, 'local_epurea11y');
}
<<<<<<< plugin
$rows = array_map(
    [accessibility_scores::class, 'download_row'],
    array_values(accessibility_scores::latest($categoryid))
);
=======
$rows = array_map(fn($record) => accessibility_scores::download_row($record, $campuses), $latest);
>>>>>>> theme now
\core\dataformat::download_data(
    clean_filename(get_string('a11yscores_downloadname', 'local_epurea11y') . '-' . userdate(time(), '%Y-%m-%d')),
    $dataformat,
    $columns,
    new ArrayIterator($rows)
);
