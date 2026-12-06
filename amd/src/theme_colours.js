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
 * The live check of the colours on the settings page of a theme: under each colour field, its contrast and, under
 * 4.5:1, the closest colour of the same hue that reaches it, with a button to use it. The administrator saves, or not.
 * The rules are those of local_epurea11y\theme_colours and local_epurea11y\colour.
 *
 * @module     local_epurea11y/theme_colours
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';

const MINIMUM = 4.5;
const WHITE = '#FFFFFF';
const DARK_TEXT = '#1D2125';

/**
 * A colour as #RRGGBB, or null.
 *
 * @param {string} value Value of the field.
 * @returns {string|null}
 */
const normalise = (value) => {
    const match = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec((value || '').trim());
    if (!match) {
        return null;
    }
    let hex = match[1];
    if (hex.length === 3) {
        hex = hex.split('').map((c) => c + c).join('');
    }
    return '#' + hex.toUpperCase();
};

const rgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.substr(i, 2), 16));

const toHex = (values) => '#' + values.map((v) => Math.round(Math.max(0, Math.min(255, v)))
    .toString(16).padStart(2, '0')).join('').toUpperCase();

const luminance = (hex) => rgb(hex).map((c) => c / 255)
    .map((c) => (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4)))
    .reduce((sum, c, i) => sum + c * [0.2126, 0.7152, 0.0722][i], 0);

const contrast = (a, b) => {
    const [la, lb] = [luminance(a), luminance(b)];
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
};

const toHsl = (hex) => {
    const [r, g, b] = rgb(hex).map((c) => c / 255);
    const max = Math.max(r, g, b);
    const min = Math.min(r, g, b);
    const l = (max + min) / 2;
    if (max === min) {
        return [0, 0, l];
    }
    const d = max - min;
    const s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
    let h;
    if (max === r) {
        h = (g - b) / d + (g < b ? 6 : 0);
    } else if (max === g) {
        h = (b - r) / d + 2;
    } else {
        h = (r - g) / d + 4;
    }
    return [h * 60, s, l];
};

const fromHsl = (h, s, l) => {
    const c = (1 - Math.abs(2 * l - 1)) * s;
    const x = c * (1 - Math.abs((h / 60) % 2 - 1));
    const m = l - c / 2;
    const sector = Math.floor(h / 60) % 6;
    const values = [[c, x, 0], [x, c, 0], [0, c, x], [0, x, c], [x, 0, c], [c, 0, x]][sector];
    return toHex(values.map((v) => (v + m) * 255));
};

const towards = (h, s, from, to, against) => {
    if (contrast(fromHsl(h, s, to), against) < MINIMUM) {
        return null;
    }
    let near = from;
    let far = to;
    for (let i = 0; i < 30; i++) {
        const middle = (near + far) / 2;
        if (contrast(fromHsl(h, s, middle), against) >= MINIMUM) {
            far = middle;
        } else {
            near = middle;
        }
    }
    return fromHsl(h, s, far);
};

/**
 * The closest colour of the same hue that reaches 4.5:1 against another (as colour::readable).
 *
 * @param {string} hex Colour to change.
 * @param {string} against Colour it must stand out from.
 * @returns {string}
 */
const readable = (hex, against) => {
    if (contrast(hex, against) >= MINIMUM) {
        return hex;
    }
    const [h, s, l] = toHsl(hex);
    const darker = luminance(against) >= luminance(hex);
    return towards(h, s, l, darker ? 0 : 1, against) || towards(h, s, l, darker ? 1 : 0, against)
        || (darker ? '#000000' : WHITE);
};

const format = (ratio) => (Math.floor(ratio * 100) / 100).toLocaleString(document.documentElement.lang || undefined);

/**
 * The colour fields of the page checked, as they change.
 *
 * @param {Object[]} fields Each: field (name of the field), kind (text, background, brand), pair (field of the
 *     background of a text, or null).
 */
export const init = async(fields) => {
    const present = fields.filter((field) => document.querySelector('[name="' + field.field + '"]'));
    if (!present.length) {
        return;
    }
    const [ok, low, use, background] = await getStrings([
        {key: 'themecolours_live_ok', component: 'local_epurea11y'},
        {key: 'themecolours_live_low', component: 'local_epurea11y'},
        {key: 'themecolours_live_use', component: 'local_epurea11y'},
        {key: 'themecolours_live_background', component: 'local_epurea11y'},
    ]);
    present.forEach((field) => {
        const input = document.querySelector('[name="' + field.field + '"]');
        const pair = field.pair ? document.querySelector('[name="' + field.pair + '"]') : null;
        const status = document.createElement('div');
        status.className = 'epure-themecolours-live form-text';
        status.id = input.id + '-epure-contrast';
        status.setAttribute('aria-live', 'polite');
        (input.closest('.form-setting') || input.parentNode).appendChild(status);
        input.setAttribute('aria-describedby', ((input.getAttribute('aria-describedby') || '') + ' ' + status.id).trim());

        const update = () => {
            const colour = normalise(input.value);
            status.textContent = '';
            if (!colour) {
                return;
            }
            let against = (pair && normalise(pair.value)) || WHITE;
            if (field.kind === 'background') {
                against = contrast(colour, WHITE) >= contrast(colour, DARK_TEXT) ? WHITE : DARK_TEXT;
            }
            const ratio = contrast(colour, against);
            if (ratio >= MINIMUM) {
                status.textContent = ok.replace('{$a}', format(ratio));
                return;
            }
            const suggestion = readable(colour, against);
            const text = document.createElement('span');
            text.textContent = low.replace('{$a->ratio}', format(ratio)).replace('{$a->suggestion}', suggestion)
                .replace('{$a->suggestionratio}', format(contrast(suggestion, against)))
                + (field.kind === 'background' ? ' ' + background : '');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-secondary ms-2 ml-2';
            button.textContent = use.replace('{$a}', suggestion);
            button.addEventListener('click', () => {
                input.value = suggestion;
                input.dispatchEvent(new Event('input', {bubbles: true}));
                input.dispatchEvent(new Event('change', {bubbles: true}));
                input.focus();
            });
            status.append(text, button);
        };
        input.addEventListener('input', update);
        input.addEventListener('change', update);
        if (pair) {
            pair.addEventListener('input', update);
            pair.addEventListener('change', update);
        }
        update();
    });
};
