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
 * Tests of the accessibility statement: its content, its model by country, its form step by step, and its mention.
 *
 * @package    local_epurea11y
 * @category   test
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_epurea11y\accessibility_statement
 * @covers     \local_epurea11y\form\a11y_statement_form
 */
final class accessibility_statement_test extends \advanced_testcase {
    /**
     * The statement is only published once a compliance status is chosen.
     */
    public function test_statement(): void {
        $this->resetAfterTest();
        $this->assertFalse(accessibility_statement::enabled());
        $this->assertFalse(accessibility_statement::export()['published']);

        accessibility_statement::write(0, ['a11ystatus' => 'partial']);
        accessibility_statement::write(0, ['a11yentity' => 'Clinique des Tilleuls']);
        accessibility_statement::write(0, ['a11yrate' => '75 %']);
        accessibility_statement::write(0, ['a11ynoncompliant' => "- Some PDF documents"]);
        $this->assertTrue(accessibility_statement::enabled());

        $statement = accessibility_statement::export();
        $this->assertTrue($statement['published']);
        $this->assertSame('Clinique des Tilleuls', $statement['entity']);
        $this->assertTrue($statement['hasaudit']);
        $this->assertSame(get_string('a11ystatus_partial', 'local_epurea11y'), $statement['status']);
        $this->assertStringContainsString('<li>Some PDF documents</li>', $statement['noncompliant']);
        $this->assertSame('', $statement['derogations']);
        $this->assertCount(accessibility_statement::MEASURES, $statement['measures']);
        // Without a contact, the support email is given, else the support form.
        set_config('supportemail', 'support@example.com');
        $this->assertStringContainsString('mailto:support@example.com', accessibility_statement::export()['contact']);
        set_config('supportemail', '');
        $this->assertStringContainsString('contactsitesupport.php', accessibility_statement::export()['contact']);

        // An email address entered as contact becomes a link.
        accessibility_statement::write(0, ['a11ycontact' => 'Écrire à eric@example.fr']);
        $this->assertStringContainsString('href="mailto:eric@example.fr"', accessibility_statement::export()['contact']);

        accessibility_statement::write(0, ['a11ystatus' => 'other']);
        $this->assertFalse(accessibility_statement::enabled());
    }

    /**
     * The model of the statement follows the default country of the site: France (and without a country), the
     * European Union and the EEA, elsewhere.
     */
    public function test_statement_model(): void {
        global $CFG;
        $this->resetAfterTest();
        accessibility_statement::write(0, ['a11ystatus' => 'partial']);
        accessibility_statement::write(0, ['a11yentity' => 'Clinique des Tilleuls']);
        accessibility_statement::write(0, ['a11yrate' => '75 %']);

        $models = ['' => 'fr', 'FR' => 'fr', 'RE' => 'fr', 'BE' => 'eu', 'NO' => 'eu', 'CH' => 'world', 'CA' => 'world'];
        foreach ($models as $country => $model) {
            $CFG->country = $country;
            $this->assertSame($model, accessibility_statement::model(), $country);
        }

        // France: the RGAA, the Défenseur des droits.
        $CFG->country = 'FR';
        $statement = accessibility_statement::export();
        $this->assertSame(get_string('a11ystatement_status_partial', 'local_epurea11y'), $statement['statusphrase']);
        $this->assertSame(get_string('a11ystatement_intro', 'local_epurea11y', 'Clinique des Tilleuls'), $statement['intro']);
        $this->assertTrue($statement['france']);
        $this->assertNotSame('', $statement['remedies']);
        $this->assertStringContainsString(get_string('a11ymodel_nocountry', 'local_epurea11y'), (function () {
            global $CFG;
            $CFG->country = '';
            return accessibility_statement::model_note();
        })());

        // Belgium: the standard EN 301 549, the body of the country.
        $CFG->country = 'BE';
        $statement = accessibility_statement::export();
        $this->assertSame(get_string('a11ystatement_status_partial_eu', 'local_epurea11y'), $statement['statusphrase']);
        $this->assertSame(get_string('a11ystatement_rate_eu', 'local_epurea11y', '75 %'), $statement['ratetext']);
        $this->assertFalse($statement['france']);
        $this->assertSame(get_string('a11ystatement_remedies_text_eu', 'local_epurea11y'), $statement['remedies']);

        // Switzerland: the WCAG 2.1 AA, no remedies set by the theme.
        $CFG->country = 'CH';
        $statement = accessibility_statement::export();
        $this->assertSame(get_string('a11ystatement_status_partial_world', 'local_epurea11y'), $statement['statusphrase']);
        $this->assertSame(get_string('a11ystatement_intro_world', 'local_epurea11y', 'Clinique des Tilleuls'), $statement['intro']);
        $this->assertSame('', $statement['remedies']);
        // A string without a variant is the French one.
        $feedback = get_string('a11ystatement_feedback', 'local_epurea11y');
        $this->assertSame($feedback, accessibility_statement::string('a11ystatement_feedback'));
        $this->assertStringContainsString('locationsettings', accessibility_statement::model_note());

        // Non compliant after an audit: the statement does not say that no audit was carried out; without an audit, it
        // says so.
        global $OUTPUT;
        $noaudit = get_string('a11ystatement_noaudit', 'local_epurea11y');
        foreach (['', '_eu', '_world'] as $suffix) {
            $this->assertStringNotContainsString('audit', get_string('a11ystatement_status_none' . $suffix, 'local_epurea11y'));
        }
        accessibility_statement::write(0, ['a11ystatus' => 'none']);
        accessibility_statement::write(0, ['a11yrate' => '30 %']);
        $html = $OUTPUT->render_from_template('local_epurea11y/accessibility_statement', accessibility_statement::export());
        $this->assertStringNotContainsString($noaudit, $html);
        accessibility_statement::write(0, ['a11yrate' => '']);
        $html = $OUTPUT->render_from_template('local_epurea11y/accessibility_statement', accessibility_statement::export());
        $this->assertStringContainsString($noaudit, $html);
    }

    /**
     * The statement filled step by step: its steps hold all its settings, and each step saves its own only.
     */
    public function test_statement_steps(): void {
        global $CFG;
        require_once($CFG->libdir . '/formslib.php');
        // The steps hold every setting of the statement, each once.
        $names = array_merge(...array_values(accessibility_statement::STEPS));
        $texts = array_map(fn($name) => 'a11y' . $name, accessibility_statement::TEXTS);
        $fields = ['a11ystatus', 'a11yentity', 'a11yrate', 'a11yauditor', 'a11yauditdate', 'a11ystatementdate'];
        $expected = array_merge($fields, $texts);
        sort($names);
        sort($expected);
        $this->assertSame($expected, $names);

        // The values of a step only, trimmed; an unknown status leaves the statement unpublished.
        $data = (object) ['step' => 3, 'a11ystatus' => 'perfect', 'a11yentity' => 'Other'];
        $this->assertSame(['a11ystatus' => ''], form\a11y_statement_form::values_from($data));
        $data = (object) ['step' => 1, 'a11yentity' => '  Clinique  ', 'a11ystatementdate' => '30 October 2026'];
        $values = form\a11y_statement_form::values_from($data);
        $this->assertSame(['a11yentity' => 'Clinique', 'a11ystatementdate' => '30 October 2026'], $values);
        $this->assertSame('2', accessibility_statement::edit_url(2)->get_param('step'));
    }

    /**
     * Each step of the guided form shows its settings, with their current values.
     */
    public function test_statement_form(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        accessibility_statement::write(0, ['a11yrate' => '78 %']);
        foreach (array_keys(accessibility_statement::STEPS) as $i => $key) {
            $form = new form\a11y_statement_form(null, ['step' => $i + 1]);
            $html = $form->render();
            foreach (accessibility_statement::STEPS[$key] as $name) {
                $this->assertStringContainsString('name="' . $name . '"', $html, $name);
            }
        }
        $html = (new form\a11y_statement_form(null, ['step' => 3]))->render();
        $this->assertStringContainsString(get_string('a11ywizard_rate', 'local_epurea11y', '78 %'), $html);
    }

    /**
     * The settings are kept in the table of the plugin, a row per setting filled: an empty one is removed, an IOMAD
     * company has its own; a published statement is shown with its mention and its link, but not on a page of Épure.
     */
    public function test_storage_and_mention(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        accessibility_statement::write(0, ['a11yentity' => ' Clinique ', 'a11ystatus' => 'full', 'unknown' => 'x']);
        accessibility_statement::write(7, ['a11yentity' => 'Company']);
        $this->assertSame(3, $DB->count_records(accessibility_statement::TABLE));
        $this->assertSame('Clinique', accessibility_statement::values()->a11yentity);
        $this->assertSame('Company', accessibility_statement::values(7)->a11yentity);
        $this->assertSame('', accessibility_statement::values(7)->a11ystatus);
        $this->assertSame(
            [0 => ['a11yentity' => 'Clinique', 'a11ystatus' => 'full'], 7 => ['a11yentity' => 'Company']],
            accessibility_statement::all()
        );
        accessibility_statement::write(0, ['a11yentity' => '']);
        $this->assertSame(2, $DB->count_records(accessibility_statement::TABLE));

        $PAGE->set_url('/');
        $this->assertTrue(accessibility_statement::shown($PAGE));
        $mention = accessibility_statement::mention();
        $this->assertSame(get_string('a11ystatus_full', 'local_epurea11y'), $mention['status']);
        $this->assertStringContainsString('/local/epurea11y/statement.php', $mention['url']);
        accessibility_statement::write(0, ['a11ystatus' => '']);
        $this->assertFalse(accessibility_statement::shown($PAGE));
    }
}
