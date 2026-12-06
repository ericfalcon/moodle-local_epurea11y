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
 * The filter of the guide of a course: only the parts with a mistake of the severity chosen, or with points to confirm;
 * a section without any part left is hidden too. The number of parts shown is told.
 *
 * @module     local_epurea11y/guide_filter
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * The filters of the guides of the page made to work.
 */
export const init = () => {
    document.querySelectorAll('.epure-a11yguide-filter').forEach((filter) => {
        if (filter.dataset.epureFilter) {
            return;
        }
        filter.dataset.epureFilter = '1';
        const guide = filter.closest('.epure-a11yguide');
        const status = filter.querySelector('[data-region="epure-a11yguide-filter-status"]');
        filter.addEventListener('change', () => {
            const value = filter.querySelector('input:checked').value;
            let shown = 0;
            guide.querySelectorAll('.epure-a11yguide-part').forEach((part) => {
                const levels = (part.getAttribute('data-levels') || '').split(' ');
                part.hidden = value !== '' && !levels.includes(value);
                shown += part.hidden ? 0 : 1;
            });
            guide.querySelectorAll('.epure-a11yguide-section').forEach((section) => {
                section.hidden = !section.querySelector('.epure-a11yguide-part:not([hidden])');
            });
            status.textContent = filter.getAttribute('data-shown').replace('{$a}', shown);
        });
    });
};
