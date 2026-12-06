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

namespace local_epurea11y\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_epurea11y\accessibility_statement;

/**
 * One step of the accessibility statement, filled step by step: the settings of the step, with what the RGAA asks for above them.
 *
 * Custom data: step (from 1), companyid (an IOMAD company whose own statement it is, 0 for the platform).
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class a11y_statement_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition() {
        global $OUTPUT;
        $mform = $this->_form;
        $step = (int) $this->_customdata['step'];
        $keys = array_keys(accessibility_statement::STEPS);
        $key = $keys[$step - 1];
        // The settings of the platform, or the own statement of an IOMAD company.
        $companyid = (int) ($this->_customdata['companyid'] ?? 0);
        $config = accessibility_statement::values($companyid);

        $mform->addElement('hidden', 'step', $step);
        $mform->setType('step', PARAM_INT);
        $mform->addElement('hidden', 'companyid', $companyid);
        $mform->setType('companyid', PARAM_INT);
        $mform->addElement('html', $OUTPUT->render_from_template('local_epurea11y/statement_form_note', [
            'text' => accessibility_statement::string('a11ywizard_' . $key . '_intro'),
            'info' => false,
        ]));

        if ($key === 'status') {
            // The rate of the audit, as a reminder: the status comes from it, the plugin does not compute it.
            $rate = trim((string) ($config->a11yrate ?? ''));
            $mform->addElement('html', $OUTPUT->render_from_template('local_epurea11y/statement_form_note', [
                'text' => $rate === '' ? accessibility_statement::string('a11ywizard_norate')
                    : get_string('a11ywizard_rate', 'local_epurea11y', s($rate)),
                'info' => true,
            ]));
        }

        foreach (accessibility_statement::STEPS[$key] as $name) {
            if ($name === 'a11ystatus') {
                $statuses = ['' => get_string('a11ystatus_unpublished', 'local_epurea11y')];
                foreach (accessibility_statement::STATUSES as $status) {
                    $statuses[$status] = get_string('a11ystatus_' . $status, 'local_epurea11y');
                }
                $mform->addElement('select', $name, get_string($name, 'local_epurea11y'), $statuses);
            } else if (in_array(substr($name, 4), accessibility_statement::TEXTS, true)) {
                $mform->addElement('textarea', $name, get_string($name, 'local_epurea11y'), ['rows' => 6, 'cols' => 60]);
                $mform->setType($name, PARAM_RAW);
            } else {
                $mform->addElement('text', $name, get_string($name, 'local_epurea11y'), ['size' => 50]);
                $mform->setType($name, PARAM_TEXT);
            }
            $mform->addElement('static', $name . '_help', '', accessibility_statement::string($name . '_desc'));
            $mform->setDefault($name, (string) ($config->$name ?? ''));
        }

        $buttons = [];
        if ($step > 1) {
            $buttons[] = $mform->createElement('submit', 'back', get_string('a11ywizard_back', 'local_epurea11y'));
        }
        $buttons[] = $mform->createElement('submit', 'next', $step < count($keys)
            ? get_string('a11ywizard_next', 'local_epurea11y') : get_string('savechanges'));
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
    }

    /**
     * The settings of the step, cleaned, as setting name => value.
     *
     * @param \stdClass $data Submitted data.
     * @return array
     */
    public static function values_from(\stdClass $data): array {
        $keys = array_keys(accessibility_statement::STEPS);
        $names = accessibility_statement::STEPS[$keys[(int) $data->step - 1]] ?? [];
        $values = [];
        foreach ($names as $name) {
            $value = trim((string) ($data->$name ?? ''));
            if ($name === 'a11ystatus' && !in_array($value, accessibility_statement::STATUSES, true)) {
                $value = '';
            }
            $values[$name] = $value;
        }
        return $values;
    }
}
