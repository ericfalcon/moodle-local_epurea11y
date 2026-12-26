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
 * Steps of the guide « Accessibility of the course ».
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

use Behat\Gherkin\Node\TableNode;
use Moodle\BehatExtension\Exception\SkippedException;
use local_epurea11y\accessibility_scores;
use local_epurea11y\iomad;

/**
 * Steps of the guide « Accessibility of the course ».
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_epurea11y extends behat_base {
    /**
     * Confirms a point of the guide, or takes its confirmation back. The point is brought to the middle of the page
     * first: the bar of saving stays at the bottom of the page, and a point under it is seen in the viewport by the
     * browser of the tests, which then clicks the bar.
     *
     * @When /^I (?P<action>confirm|unconfirm) the accessibility point "(?P<label>(?:[^"]|\\")*)"$/
     * @param string $action Confirm or unconfirm.
     * @param string $label The label of the point.
     */
    public function i_confirm_the_accessibility_point(string $action, string $label): void {
        $node = $this->find_field($label);
        $this->execute_js_on_node($node, '{{ELEMENT}}.scrollIntoView({block: "center", inline: "nearest"});');
        $this->execute('behat_forms::i_set_the_field_to', [$this->escape($label), $action === 'confirm' ? '1' : '0']);
    }

    /**
     * Skips the scenario without IOMAD.
     *
     * @Given /^the site runs IOMAD$/
     */
    public function the_site_runs_iomad(): void {
        if (!iomad::installed()) {
            throw new SkippedException('IOMAD is not installed.');
        }
    }

    /**
     * Creates IOMAD companies, each with its category of courses and its top department, as IOMAD makes them.
     *
     * @Given /^these IOMAD companies exist:$/
     * @param TableNode $data Columns name and shortname.
     */
    public function these_iomad_companies_exist(TableNode $data): void {
        global $DB;
        foreach ($data->getHash() as $row) {
            $company = (object) ($row + ['city' => 'Lyon', 'country' => 'FR', 'theme' => 'iomad', 'headingcolor' => '',
                'linkcolor' => '', 'maincolor' => '', 'customcss' => '']);
            $category = \core_course_category::create(['name' => $company->shortname]);
            $columns = $DB->get_columns(iomad::table('company'));
            $company->{isset($columns['coursecategoryid']) ? 'coursecategoryid' : 'category'} = $category->id;
            $company->id = $DB->insert_record(iomad::table('company'), $company);
            $department = ['name' => $company->name, 'shortname' => $company->shortname];
            $department += iomad::renamed() ? ['companyid' => $company->id, 'parentid' => 0]
                : ['company' => $company->id, 'parent' => 0];
            $DB->insert_record(iomad::table('department'), (object) $department);
        }
    }

    /**
     * Makes users members of IOMAD companies, in their top department; a manager through IOMAD itself, which gives
     * them the role of company manager in the company.
     *
     * @Given /^these IOMAD company users exist:$/
     * @param TableNode $data Columns user (username), company (short name) and, optionally, manager (1).
     */
    public function these_iomad_company_users_exist(TableNode $data): void {
        global $CFG, $DB;
        foreach ($data->getHash() as $row) {
            $userid = (int) $DB->get_field('user', 'id', ['username' => $row['user']], MUST_EXIST);
            [$companyid, $departmentid] = $this->iomad_company($row['company']);
            if (!empty($row['manager'])) {
                if (iomad::renamed()) {
                    $class = '\local_iomad\company';
                } else {
                    require_once($CFG->dirroot . '/local/iomad/lib/company.php');
                    $class = '\company';
                }
                $class::upsert_company_user($userid, $companyid, $departmentid, 1);
                continue;
            }
            $DB->insert_record(iomad::table('company_users'), (object) ['companyid' => $companyid, 'userid' => $userid,
                'managertype' => 0, 'departmentid' => $departmentid]);
        }
    }

    /**
     * Gives courses to IOMAD companies (their « Company courses »).
     *
     * @Given /^these IOMAD company courses exist:$/
     * @param TableNode $data Columns course (short name) and company (short name).
     */
    public function these_iomad_company_courses_exist(TableNode $data): void {
        global $DB;
        foreach ($data->getHash() as $row) {
            $courseid = (int) $DB->get_field('course', 'id', ['shortname' => $row['course']], MUST_EXIST);
            [$companyid, $departmentid] = $this->iomad_company($row['company']);
            $DB->insert_record(iomad::table('company_course'), (object) ['companyid' => $companyid, 'courseid' => $courseid,
                'departmentid' => $departmentid]);
        }
    }

    /**
     * Computes the scores of accessibility of the courses, as the task of the night does.
     *
     * @Given /^the accessibility scores of the courses are computed$/
     */
    public function the_accessibility_scores_of_the_courses_are_computed(): void {
        accessibility_scores::compute();
    }

    /**
     * An IOMAD company and its top department.
     *
     * @param string $shortname Short name of the company.
     * @return int[] Company and department.
     */
    protected function iomad_company(string $shortname): array {
        global $DB;
        $companyid = (int) $DB->get_field(iomad::table('company'), 'id', ['shortname' => $shortname], MUST_EXIST);
        $field = iomad::renamed() ? 'companyid' : 'company';
        $parent = iomad::renamed() ? 'parentid' : 'parent';
        $departmentid = (int) $DB->get_field(iomad::table('department'), 'id', [$field => $companyid, $parent => 0], MUST_EXIST);
        return [$companyid, $departmentid];
    }
}
