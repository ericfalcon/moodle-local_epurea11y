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
 * Accessibility statement of the platform. Public: it must be readable without an account.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// The statement is public, like the legal notices: no login is required.
// phpcs:ignore moodle.Files.RequireLogin.Missing
require(__DIR__ . '/../../config.php');

use local_epurea11y\accessibility_statement;

// The statement of an IOMAD company that published its own (its users, its login page, its address); else, and for
// a company without one, the statement of the platform.
$companyid = optional_param('companyid', -1, PARAM_INT);
if ($companyid < 0) {
    $companyid = accessibility_statement::company();
}
if ($companyid && (!accessibility_statement::company_exists($companyid) || accessibility_statement::status($companyid) === null)) {
    $companyid = 0;
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url(accessibility_statement::url($companyid));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('a11ystatement', 'local_epurea11y'));
$PAGE->set_heading(format_string($SITE->fullname));

echo $OUTPUT->header();
$data = accessibility_statement::export($companyid);
// Who can change it finds the guided form from the statement.
$data['editurl'] = accessibility_statement::can_edit($companyid)
    ? accessibility_statement::edit_url(1, $companyid)->out(false) : '';
// Who changes the appearance of an IOMAD company without a statement of its own yet finds where to fill it.
$company = \local_epurea11y\iomad::current_company();
$data['company'] = $data['company'] ?? '';
$data['companyedit'] = $company && !$companyid && accessibility_statement::can_edit((int) $company->id) ? [
    'text' => get_string('companya11ystatement', 'local_epurea11y', format_string($company->name)),
    'url' => accessibility_statement::edit_url(1, (int) $company->id)->out(false),
] : null;
echo $OUTPUT->render_from_template('local_epurea11y/accessibility_statement', $data);
echo $OUTPUT->footer();
