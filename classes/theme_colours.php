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
 * The colours chosen in the settings of a theme, and in the SCSS written in them, with their contrast: under 4.5:1, a
 * text is hard to read for many (WCAG 1.4.3). For each colour too pale or too dark, the closest colour of the same hue
 * that reaches 4.5:1 is suggested; the administrator chooses whether to take it.
 *
 * What a colour is used for is guessed from its name: a colour of text (text, font, heading…) is read on its background,
 * the setting of the same name with « bg » or « background » (navbartextcolor on navbarcolor), else on the white of the
 * page; a colour of background (bg, navbar, header, footer…) without a colour of text of its own must carry a white or a
 * dark text; any other colour (brand, primary, link, button…) is used by the themes made from Boost for the links on the
 * white of the page and under the white text of the buttons: it is read on white.
 *
 * Épure computes its colours itself so that every contrast reaches 4.5:1: it is not checked.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class theme_colours {
    /** @var string A colour of text. */
    public const TEXT = 'text';

    /** @var string A colour of background. */
    public const BACKGROUND = 'background';

    /** @var string The colour of the brand: links and buttons. */
    public const BRAND = 'brand';

    /** @var string The dark text of the themes made from Boost. */
    public const DARK_TEXT = '#1D2125';

    /**
     * What a colour is used for, from its name.
     *
     * @param string $name Name of the setting or of the SCSS variable.
     * @return string One of TEXT, BACKGROUND, BRAND.
     */
    public static function kind(string $name): string {
        $name = strtolower($name);
        if (preg_match('/bg|background|backcolou?r|fill|surface/', $name)) {
            return self::BACKGROUND;
        }
        if (preg_match('/text|font|fg|foreground|heading|title|body-colou?r|ink/', $name)) {
            return self::TEXT;
        }
        if (preg_match('/navbar|header|footer|drawer|banner|sidebar|menu|block|nav/', $name)) {
            return self::BACKGROUND;
        }
        return self::BRAND;
    }

    /**
     * The background a colour of text is read on: among the names given, the one of the same name for a background.
     *
     * @param string $name Name of the colour of text.
     * @param string[] $names Names of the other colours of the theme.
     * @return string|null
     */
    public static function pair(string $name, array $names): ?string {
        $candidates = [];
        foreach (['text', 'font', 'foreground', 'fg', 'colour', 'color'] as $word) {
            if (stripos($name, $word) === false) {
                continue;
            }
            foreach (['', 'bg', 'background', 'backgroundcolor', 'bgcolor', 'background-color'] as $replace) {
                $candidate = trim(str_ireplace($word, $replace, $name), '-_');
                if ($candidate !== '' && strcasecmp($candidate, $name)) {
                    $candidates[] = strtolower($candidate);
                }
            }
        }
        foreach ($names as $other) {
            if (in_array(strtolower($other), $candidates, true) && self::kind($other) === self::BACKGROUND) {
                return $other;
            }
        }
        return null;
    }

    /**
     * The themes installed, the theme of the site first.
     *
     * @return string[] Name => visible name.
     */
    public static function themes(): array {
        global $CFG;
        $themes = [];
        foreach (\core_component::get_plugin_list('theme') as $name => $dir) {
            $themes[$name] = get_string('pluginname', 'theme_' . $name);
        }
        $site = $CFG->theme ?? 'boost';
        uksort($themes, fn($a, $b) => [$a !== $site, $themes[$a]] <=> [$b !== $site, $themes[$b]]);
        return $themes;
    }

    /**
     * The colours of a theme: of its settings, and of the SCSS variables written in its settings.
     *
     * @param string $theme Name of the theme.
     * @return array[] Each: setting, variable (null for a setting), colour.
     */
    public static function colours(string $theme): array {
        $found = [];
        foreach ((array) get_config('theme_' . $theme) as $setting => $value) {
            if (!is_string($value) || $setting === 'version' || trim($value) === '') {
                continue;
            }
            if ($colour = colour::normalise($value)) {
                $found[] = ['setting' => $setting, 'variable' => null, 'colour' => $colour];
                continue;
            }
            if (preg_match_all('/\$([a-z0-9_-]+)\s*:\s*(#[0-9a-f]{3}(?:[0-9a-f]{3})?)\b/i', $value, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $found[] = ['setting' => $setting, 'variable' => $match[1], 'colour' => colour::normalise($match[2])];
                }
            }
        }
        return $found;
    }

    /**
     * The colours of a theme checked: their use, their contrast and, under 4.5:1, the colour suggested.
     *
     * @param string $theme Name of the theme.
     * @return array[] Each: setting, variable, colour, kind, against, ratio, ok, suggestion, suggestionratio.
     */
    public static function check(string $theme): array {
        $colours = self::colours($theme);
        $byname = [];
        foreach ($colours as $item) {
            $byname[$item['variable'] ?? $item['setting']] = $item['colour'];
        }
        $paired = [];
        foreach (array_keys($byname) as $name) {
            if (self::kind($name) === self::TEXT && ($pair = self::pair($name, array_keys($byname)))) {
                $paired[$pair] = true;
            }
        }
        $checked = [];
        foreach ($colours as $item) {
            $name = $item['variable'] ?? $item['setting'];
            $kind = self::kind($name);
            $pair = $kind === self::TEXT ? self::pair($name, array_keys($byname)) : null;
            if ($kind === self::BACKGROUND && isset($paired[$name])) {
                // Its colour of text is checked on it.
                continue;
            }
            if ($kind === self::BACKGROUND) {
                // The text the theme writes on it is not known: the white or the dark text, the better of both.
                $white = colour::contrast($item['colour'], colour::SURFACE_LIGHT);
                $dark = colour::contrast($item['colour'], self::DARK_TEXT);
                $against = $white >= $dark ? colour::SURFACE_LIGHT : self::DARK_TEXT;
                $suggestion = colour::readable($item['colour'], $against);
            } else {
                $against = $pair ? $byname[$pair] : colour::SURFACE_LIGHT;
                $suggestion = colour::readable($item['colour'], $against);
            }
            $ratio = colour::contrast($item['colour'], $against);
            $checked[] = $item + [
                'kind' => $kind,
                'pair' => $pair,
                'against' => $against,
                'ratio' => $ratio,
                'ok' => $ratio >= colour::AA_TEXT,
                'suggestion' => $suggestion,
                'suggestionratio' => colour::contrast($suggestion, $against),
            ];
        }
        return $checked;
    }

    /**
     * The colours of a theme for the live check of its settings page: by the name of their field.
     *
     * @param string $theme Name of the theme.
     * @return array[] Each: field, kind, pair (field of the background of a text, or null).
     */
    public static function fields(string $theme): array {
        $names = array_column(array_filter(self::colours($theme), fn($item) => $item['variable'] === null), 'setting');
        $fields = [];
        foreach ($names as $name) {
            $kind = self::kind($name);
            $pair = $kind === self::TEXT ? self::pair($name, $names) : null;
            $fields[] = [
                'field' => 's_theme_' . $theme . '_' . $name,
                'kind' => $kind,
                'pair' => $pair ? 's_theme_' . $theme . '_' . $pair : null,
            ];
        }
        return $fields;
    }

    /**
     * The page of the administration where a setting of a theme is changed.
     *
     * @param string $theme Name of the theme.
     * @param string $setting Name of the setting.
     * @return \moodle_url|null
     */
    public static function settings_url(string $theme, string $setting): ?\moodle_url {
        global $CFG;
        static $pages = null;
        if ($pages === null) {
            require_once($CFG->libdir . '/adminlib.php');
            $pages = [];
            $walk = function ($node) use (&$walk, &$pages) {
                if ($node instanceof \admin_category) {
                    foreach ($node->get_children() as $child) {
                        $walk($child);
                    }
                } else if ($node instanceof \admin_settingpage) {
                    foreach ((array) $node->settings as $item) {
                        if (isset($item->plugin)) {
                            $pages[$item->plugin . '/' . $item->name] ??= $node->name;
                        }
                    }
                }
            };
            $walk(\admin_get_root(false, true));
        }
        $section = $pages['theme_' . $theme . '/' . $setting] ?? null;
        return $section ? new \moodle_url('/admin/settings.php', ['section' => $section]) : null;
    }

    /**
     * The check of a theme, for the template of the report.
     *
     * @param string $theme Name of the theme.
     * @return array
     */
    public static function export(string $theme): array {
        $themes = self::themes();
        $rows = [];
        foreach (self::check($theme) as $i => $item) {
            $url = self::settings_url($theme, $item['setting']);
            $rows[] = [
                'key' => 'c' . $i,
                'name' => $item['variable'] !== null ? $item['setting'] . ': $' . $item['variable'] : $item['setting'],
                'colour' => $item['colour'],
                'use' => get_string('themecolours_use_' . $item['kind'], 'local_epurea11y', $item['pair'] ?? get_string(
                    $item['against'] === colour::SURFACE_LIGHT ? 'themecolours_white' : 'themecolours_dark',
                    'local_epurea11y'
                )),
                'against' => $item['against'],
                'ratio' => format_float($item['ratio'], 2),
                'ok' => $item['ok'],
                'suggestion' => $item['ok'] ? null : $item['suggestion'],
                'suggestionratio' => format_float($item['suggestionratio'], 2),
                'settingsurl' => $url ? $url->out(false) : null,
            ];
        }
        return [
            'themes' => array_map(
                fn($name, $label) => ['name' => $name, 'label' => $label, 'selected' => $name === $theme],
                array_keys($themes),
                $themes
            ),
            'themename' => $themes[$theme] ?? $theme,
            'epure' => $theme === 'epure',
            'rows' => $rows,
            'hasrows' => !empty($rows),
            'failing' => count(array_filter($rows, fn($row) => !$row['ok'])),
            'url' => (new \moodle_url('/local/epurea11y/theme_colours.php'))->out(false),
        ];
    }
}
