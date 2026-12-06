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
 * Page « What Épure covers in accessibility »: for each point of the referential of the country of the site (RGAA,
 * EN 301 549 or WCAG), who answers it: the theme, the guide « Accessibility of the course », the authors or Moodle.
 * Open without logging in: it holds nothing of the platform, to give to those who choose or audit it.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- The page holds nothing of the platform, to give to the auditors.
require(__DIR__ . '/../../config.php');

// Open to all, unless the site asks every visitor to log in.
if (!empty($CFG->forcelogin)) {
    require_login(null, false);
}

$model = optional_param('model', null, PARAM_ALPHA);
$model = in_array($model, \local_epurea11y\accessibility_coverage::MODELS, true) ? $model : null;

$PAGE->set_context(context_system::instance());
$PAGE->set_url(\local_epurea11y\accessibility_coverage::url($model));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('coverage', 'local_epurea11y'));
$PAGE->set_heading(get_string('coverage', 'local_epurea11y'));

// The grid of the referential, criterion by criterion, as a file (CSV, Excel, ODS, PDF…).
$dataformat = optional_param('download', '', PARAM_ALPHA);
if ($dataformat !== '') {
    $grid = \local_epurea11y\accessibility_coverage::model($model);
    $columns = [
        'number' => get_string('coverage_grid_criterion', 'local_epurea11y'),
        'title' => get_string('coverage_grid_title', 'local_epurea11y'),
        'owner' => get_string('coverage_grid_who', 'local_epurea11y'),
        'state' => get_string('coverage_grid_state', 'local_epurea11y'),
        'note' => get_string('coverage_grid_remark', 'local_epurea11y'),
    ];
    $rows = array_map(fn(array $row): array => [
        'number' => $row['number'],
        'title' => $row['title'],
        'owner' => get_string('coverage_owner_' . $row['owner'], 'local_epurea11y'),
        'state' => get_string('coverage_state_' . $row['state'], 'local_epurea11y'),
        'note' => get_string('coverage_note_' . $row['note'], 'local_epurea11y'),
    ], \local_epurea11y\accessibility_grid::rows($grid));
    $filename = 'epure-' . ['fr' => 'rgaa', 'eu' => 'en301549', 'world' => 'wcag22'][$grid];
    \core\dataformat::download_data($filename, $dataformat, $columns, new ArrayIterator($rows));
    die();
}

echo $OUTPUT->header();
$context = \local_epurea11y\accessibility_coverage::export($model);
$context['downloadselector'] = $OUTPUT->download_dataformat_selector(
    get_string('coverage_grid_download', 'local_epurea11y'),
    $PAGE->url->out_omit_querystring(),
    'download',
    ['model' => \local_epurea11y\accessibility_coverage::model($model)]
);
echo $OUTPUT->render_from_template('local_epurea11y/coverage', $context);
echo $OUTPUT->footer();
