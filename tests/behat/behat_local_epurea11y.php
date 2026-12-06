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
}
