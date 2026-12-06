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
 * The confirmations and the scores of the guide « Accessibility of the course », kept in step with those of the theme
 * Épure (theme_epure_a11ycheck, theme_epure_a11yscore), so that a site goes from the theme to the plugin, and back,
 * without losing any.
 *
 * One guide is used at a time: the one of the theme when it is installed with its guide on ({@see self::theme_source()}),
 * else the one of the plugin. Its tables are the source; those of the other are made the same (a mirror): the points
 * added, changed and removed. They are made the same:
 * - when the plugin is installed: the confirmations and the scores of the theme are taken;
 * - every hour (task\sync_theme), while both are installed;
 * - when the guide of the theme is turned on or off (observer::config_changed), from the one used until then;
 * - just before the theme is uninstalled (hook_callbacks::after_config), from the theme: Moodle drops its tables then;
 * - when the plugin is uninstalled, the theme still there: from the plugin, before Moodle drops its tables.
 *
 * The accessibility statements (of the platform and of the IOMAD companies) are kept the same as the settings of the
 * theme ({@see self::statements()}), at the same moments and after each change made in one or the other.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sync {
    /** @var array<string, array{theme: string, key: string[], values: string[]}> The tables of the plugin, with those of
     * the theme, the columns that name a row and the others. */
    public const TABLES = [
        'local_epurea11y_check' => [
            'theme' => 'theme_epure_a11ycheck',
            'key' => ['courseid', 'cmid', 'checkkey'],
            'values' => ['userid', 'timecreated'],
        ],
        'local_epurea11y_score' => [
            'theme' => 'theme_epure_a11yscore',
            'key' => ['courseid', 'weekstart'],
            'values' => ['cacherev', 'score', 'parts', 'blocking', 'serious', 'minor', 'timecomputed'],
        ],
    ];

    /**
     * Whether the tables of the theme Épure are there (installed, or uninstalled with its tables not dropped yet).
     *
     * @return bool
     */
    public static function theme_tables(): bool {
        global $DB;
        $dbman = $DB->get_manager();
        foreach (self::TABLES as $tables) {
            if (!$dbman->table_exists($tables['theme'])) {
                return false;
            }
        }
        return true;
    }

    /**
     * Whether the theme Épure is the source: installed, with its guide on for the site or for an IOMAD company.
     *
     * @return bool
     */
    public static function theme_source(): bool {
        return course_accessibility::theme_guide() && self::theme_tables();
    }

    /**
     * Makes the tables of the guide not used the same as those of the one used, when both are there.
     *
     * The guide used is remembered at each run (setting syncsource). When it changed since, without the plugin seeing it
     * (the guide of the theme turned on or off from the command line, or the theme installed after the plugin and its
     * guide turned on at once), what the guide used before has and the new one not is added to the new one first:
     * nothing written in either is lost, even when the new one starts empty.
     *
     * @return string|null 'theme' when the plugin took the data of the theme, 'plugin' the other way, null for nothing.
     */
    public static function run(): ?string {
        if (!self::theme_tables()) {
            return null;
        }
        $source = self::theme_source() ? 'theme' : 'plugin';
        $previous = (string) get_config('local_epurea11y', 'syncsource');
        if ($previous !== '' && $previous !== $source) {
            if ($source === 'theme') {
                self::merge_to_theme();
            } else {
                self::merge_from_theme();
            }
        }
        if ($source === 'theme') {
            self::from_theme();
        } else {
            self::to_theme();
        }
        return $source;
    }

    /**
     * Makes the tables of the plugin the same as those of the theme.
     */
    public static function from_theme(): void {
        foreach (self::TABLES as $plugin => $table) {
            self::mirror($table['theme'], $plugin, $table['key'], $table['values']);
        }
        self::forget_scores_cache();
        set_config('syncsource', 'theme', 'local_epurea11y');
    }

    /**
     * Makes the tables of the theme the same as those of the plugin.
     */
    public static function to_theme(): void {
        foreach (self::TABLES as $plugin => $table) {
            self::mirror($plugin, $table['theme'], $table['key'], $table['values']);
        }
        set_config('syncsource', 'plugin', 'local_epurea11y');
    }

    /**
     * Adds to the tables of the theme what the plugin has and the theme not, without removing nor changing anything.
     */
    public static function merge_to_theme(): void {
        global $DB;
        foreach (self::TABLES as $plugin => $table) {
            $columns = array_merge($table['key'], $table['values']);
            $DB->execute(self::insert_missing($plugin, $table['theme'], $table['key'], $columns));
        }
    }

    /**
     * Adds to the tables of the plugin what the theme has and the plugin not, without removing nor changing anything: for
     * the theme uninstalled while its guide was off (its tables were then the copy of those of the plugin).
     */
    public static function merge_from_theme(): void {
        global $DB;
        foreach (self::TABLES as $plugin => $table) {
            $columns = array_merge($table['key'], $table['values']);
            $DB->execute(self::insert_missing($table['theme'], $plugin, $table['key'], $columns));
        }
    }

    /**
     * Makes a table the same as another, by three queries that the database runs: the rows of the copy that the source
     * does not have as they are, removed; the rows of the source that the copy does not have, added.
     *
     * @param string $source Table read.
     * @param string $copy Table written.
     * @param string[] $key Columns that name a row.
     * @param string[] $values The other columns.
     */
    protected static function mirror(string $source, string $copy, array $key, array $values): void {
        global $DB;
        $columns = array_merge($key, $values);
        $transaction = $DB->start_delegated_transaction();
        // The rows of the copy that are not in the source with the same values: removed (those changed come back below).
        $same = implode(' AND ', array_map(fn(string $column) => "s.{$column} = {{$copy}}.{$column}", $columns));
        $DB->execute("DELETE FROM {{$copy}} WHERE NOT EXISTS (SELECT 1 FROM {{$source}} s WHERE {$same})");
        $DB->execute(self::insert_missing($source, $copy, $key, $columns));
        $transaction->allow_commit();
    }

    /**
     * The query that adds to a table the rows of another it does not have, by their key.
     *
     * @param string $source Table read.
     * @param string $copy Table written.
     * @param string[] $key Columns that name a row.
     * @param string[] $columns All the columns but the id.
     * @return string SQL.
     */
    protected static function insert_missing(string $source, string $copy, array $key, array $columns): string {
        $list = implode(', ', $columns);
        $selected = implode(', ', array_map(fn(string $column) => "s.{$column}", $columns));
        $match = implode(' AND ', array_map(fn(string $column) => "c.{$column} = s.{$column}", $key));
        return "INSERT INTO {{$copy}} ({$list})
                SELECT {$selected}
                  FROM {{$source}} s
                 WHERE NOT EXISTS (SELECT 1 FROM {{$copy}} c WHERE {$match})";
    }

    /**
     * Forgets what the guide read of the courses: the confirmations may have changed.
     */
    protected static function forget_scores_cache(): void {
        \cache::make('local_epurea11y', 'courseaccessibility')->purge();
    }

    /**
     * Just before the theme Épure is uninstalled, in the same request: its data taken, before Moodle drops its tables.
     * From the theme when its guide was on (its data are the source), else what it has and the plugin not.
     */
    public static function before_theme_uninstall(): void {
        // The statements, then the next time starts afresh: the settings of the theme are removed with it.
        if (self::theme_installed()) {
            self::statements();
            unset_config('statementsync', 'local_epurea11y');
        }
        if (!self::theme_tables()) {
            return;
        }
        if (self::theme_config_on()) {
            self::from_theme();
        } else {
            self::merge_from_theme();
        }
    }

    /**
     * Whether the guide of the theme is on in its settings, for the site or for an IOMAD company, whether the theme is
     * still on the disk or not.
     *
     * @param string|null $site The setting of the site to consider, its current one by default.
     * @param string[] $companies Settings of IOMAD companies to consider in place of their current ones.
     * @return bool
     */
    public static function theme_config_on(?string $site = null, array $companies = []): bool {
        $site = $site ?? get_config('theme_epure', 'courseaccessibility');
        if ((string) $site === '1') {
            return true;
        }
        foreach ($companies + (array) get_config('theme_epure') as $name => $value) {
            if (str_starts_with((string) $name, 'companystyle_')) {
                $settings = json_decode((string) $value, true);
                if (is_array($settings) && ($settings['courseaccessibility'] ?? '') === 'show') {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Whether the current request is the uninstall of the theme Épure: its page in the administration (the confirmation,
     * then the uninstall), or the script of the command line that uninstalls plugins and names it.
     *
     * @return bool
     */
    public static function uninstalling_theme(): bool {
        $script = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
        $name = basename($script);
        $dir = basename(dirname($script));
        if (CLI_SCRIPT) {
            if ($name !== 'uninstall_plugins.php' || $dir !== 'cli') {
                return false;
            }
            $argv = (array) ($_SERVER['argv'] ?? []);
            return (bool) preg_grep('/(^|[=,])theme_epure(,|$)/', $argv);
        }
        return $name === 'plugins.php' && $dir === 'admin'
            && optional_param('uninstall', '', PARAM_COMPONENT) === 'theme_epure';
    }

    /**
     * Whether the theme Épure is installed (its settings are there).
     *
     * @return bool
     */
    public static function theme_installed(): bool {
        return get_config('theme_epure', 'version') !== false;
    }

    /**
     * Whether a page is drawn by the theme Épure, which shows there its own statement, mention and preview of the files.
     *
     * @param \moodle_page $page Page.
     * @return bool
     */
    public static function epure_page(\moodle_page $page): bool {
        return $page->theme->name === 'epure';
    }

    /**
     * The accessibility statements kept in the settings of the theme: the platform (its settings a11y…) and the IOMAD
     * companies (a setting companya11y_<id> each, in JSON).
     *
     * @return array<int, array<string, string>> By company (0 for the platform), its settings that are not empty.
     */
    public static function theme_statements(): array {
        $names = accessibility_statement::names();
        $all = [];
        foreach ((array) get_config('theme_epure') as $name => $value) {
            if (in_array($name, $names, true)) {
                $all[0][$name] = trim((string) $value);
            } else if (preg_match('/^companya11y_(\d+)$/', (string) $name, $match)) {
                $own = json_decode((string) $value, true);
                foreach (is_array($own) ? array_intersect_key($own, array_flip($names)) : [] as $key => $text) {
                    $all[(int) $match[1]][$key] = trim((string) $text);
                }
            }
        }
        return array_map(fn(array $values) => array_filter($values, fn($value) => $value !== ''), $all);
    }

    /**
     * Makes the accessibility statements of the plugin and of the theme Épure the same, setting by setting, from what
     * each changed since they were last made the same (setting statementsync): a setting changed on one side only is
     * taken from it; changed on both sides, it is taken from the theme when it is the theme of the site, else from the
     * plugin. The first time (the plugin installed beside the theme, or the theme installed beside the plugin), a setting
     * filled on one side only is taken from it. Without the theme, nothing is done, and the next time starts afresh.
     */
    public static function statements(): void {
        global $CFG;
        if (!self::theme_installed()) {
            unset_config('statementsync', 'local_epurea11y');
            return;
        }
        $plugin = accessibility_statement::all();
        $theme = self::theme_statements();
        $json = get_config('local_epurea11y', 'statementsync');
        $last = $json === false ? null : (array) json_decode((string) $json, true);
        $themefirst = ($CFG->theme ?? '') === 'epure';
        $result = [];
        foreach (array_unique(array_merge(array_keys($plugin), array_keys($theme), array_keys($last ?? []))) as $companyid) {
            foreach (accessibility_statement::names() as $name) {
                $p = $plugin[$companyid][$name] ?? '';
                $t = $theme[$companyid][$name] ?? '';
                if ($last === null) {
                    $value = $p === '' ? $t : ($t === '' || !$themefirst ? $p : $t);
                } else {
                    $l = (string) ($last[$companyid][$name] ?? '');
                    if ($t !== $l && $p === $l) {
                        $value = $t;
                    } else if ($p !== $l && $t === $l) {
                        $value = $p;
                    } else {
                        $value = $themefirst ? $t : $p;
                    }
                }
                if ($value !== '') {
                    $result[$companyid][$name] = $value;
                }
            }
        }
        // The plugin.
        foreach (array_unique(array_merge(array_keys($plugin), array_keys($result))) as $companyid) {
            $values = array_fill_keys(accessibility_statement::names(), '');
            accessibility_statement::write((int) $companyid, ($result[$companyid] ?? []) + $values);
        }
        // The theme.
        foreach (accessibility_statement::names() as $name) {
            $value = $result[0][$name] ?? '';
            if ((string) get_config('theme_epure', $name) !== $value) {
                set_config($name, $value, 'theme_epure');
            }
        }
        foreach (array_unique(array_merge(array_keys($theme), array_keys($result))) as $companyid) {
            if (!$companyid) {
                continue;
            }
            $setting = 'companya11y_' . $companyid;
            if (empty($result[$companyid])) {
                unset_config($setting, 'theme_epure');
            } else if (($theme[$companyid] ?? []) != $result[$companyid]) {
                set_config($setting, json_encode($result[$companyid]), 'theme_epure');
            }
        }
        set_config('statementsync', json_encode((object) $result), 'local_epurea11y');
    }
}
