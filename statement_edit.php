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
 * Accessibility statement, filled step by step: who publishes it, the audit, the compliance status, the contents not
 * accessible and the contact. With companyid, the own statement of an IOMAD company, for those who change its
 * appearance.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_epurea11y\accessibility_statement;
use local_epurea11y\form\a11y_statement_form;
use local_epurea11y\iomad;

$companyid = optional_param('companyid', 0, PARAM_INT);
if ($companyid) {
    // The own statement of an IOMAD company.
    require_login();
    if (!accessibility_statement::can_edit($companyid)) {
        throw new required_capability_exception(
            iomad::company_context($companyid),
            'block/iomad_company_admin:company_edit_appearance',
            'nopermissions',
            ''
        );
    }
    $PAGE->set_context(context_system::instance());
    $PAGE->set_url(accessibility_statement::edit_url(1, $companyid));
    $PAGE->set_pagelayout('admin');
    $PAGE->set_title(get_string('a11ywizard_company', 'local_epurea11y', format_string(iomad::company($companyid)->name)));
    $PAGE->set_heading(format_string($SITE->fullname));
} else {
    admin_externalpage_setup('local_epurea11y_a11ystatement');
}

$keys = array_keys(accessibility_statement::STEPS);
$total = count($keys);
$step = min(max(optional_param('step', 1, PARAM_INT), 1), $total);
$form = new a11y_statement_form(
    accessibility_statement::edit_url($step, $companyid),
    ['step' => $step, 'companyid' => $companyid]
);

if ($data = $form->get_data()) {
    $values = a11y_statement_form::values_from($data);
    accessibility_statement::save($companyid, $values);
    if (!empty($data->back)) {
        redirect(accessibility_statement::edit_url($step - 1, $companyid));
    }
    if ($step < $total) {
        redirect(accessibility_statement::edit_url($step + 1, $companyid));
    }
    $published = accessibility_statement::status($companyid) !== null;
    redirect(
        accessibility_statement::url($published ? $companyid : 0),
        get_string($published ? 'a11ywizard_saved' : 'a11ywizard_unpublished', 'local_epurea11y'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

// The steps, each a link to it, the current one marked.
$steps = [];
foreach ($keys as $i => $key) {
    $steps[] = [
        'title' => get_string('a11ywizard_' . $key, 'local_epurea11y'),
        'url' => accessibility_statement::edit_url($i + 1, $companyid)->out(false),
        'current' => $i + 1 === $step,
    ];
}

echo $OUTPUT->header();
$heading = $companyid ? get_string('a11ywizard_company', 'local_epurea11y', format_string(iomad::company($companyid)->name))
    : get_string('a11ywizard', 'local_epurea11y');
echo $OUTPUT->heading($heading);
echo $OUTPUT->render_from_template('local_epurea11y/statement_wizard', [
    'steps' => $steps,
    // The model of the statement, from the country of the site.
    'modelnote' => accessibility_statement::model_note(),
    // Until it is published, the users of the company see the statement of the platform.
    'companynote' => (bool) $companyid,
    'stepheading' => get_string('a11ywizard_step', 'local_epurea11y', (object) [
        'step' => $step,
        'total' => $total,
        'title' => get_string('a11ywizard_' . $keys[$step - 1], 'local_epurea11y'),
    ]),
    'form' => $form->render(),
    'viewurl' => accessibility_statement::url(accessibility_statement::status($companyid) !== null ? $companyid : 0)
        ->out(false),
]);
echo $OUTPUT->footer();
