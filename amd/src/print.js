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
 * The buttons « Print » of the pages of the plugin (the guide of a course, its checklist, the accessibility statement).
 *
 * @module     local_epurea11y/print
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The buttons of the action given print the page.
 *
 * @param {string} action The value of their data-action.
 */
export const init = (action) => {
    document.querySelectorAll('[data-action="' + action + '"]').forEach((button) => {
        if (button.dataset.epurePrint) {
            return;
        }
        button.dataset.epurePrint = '1';
        button.addEventListener('click', () => window.print());
    });
};
