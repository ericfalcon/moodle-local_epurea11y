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
 * Tests of the confirmations and the scores kept the same as those of the theme Épure: no data lost going from the theme
 * to the plugin, nor back.
 *
 * Without the theme, its tables are made for the test (tables of the same columns, dropped after the test: MySQL
 * cannot read a temporary table twice in one query).
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_epurea11y\sync
 * @covers     \local_epurea11y\observer::config_changed
 * @covers     \local_epurea11y\hook_callbacks::after_config
 */
final class sync_test extends \advanced_testcase {
    /** @var bool Whether the tables of the theme were made for the test. */
    protected bool $temporary = false;

    /**
     * The tables of the theme, those of the theme installed or made for the test.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        if (sync::theme_tables()) {
            return;
        }
        $dbman = $DB->get_manager();
        $file = new \xmldb_file(__DIR__ . '/../db/install.xml');
        $file->loadXMLStructure();
        foreach (sync::TABLES as $plugin => $table) {
            $definition = $file->getStructure()->getTable($plugin);
            $definition->setName($table['theme']);
            $definition->setPrevious(null);
            $definition->setNext(null);
            $dbman->create_table($definition);
        }
        $this->temporary = true;
    }

    /**
     * The tables made for the test dropped.
     */
    protected function tearDown(): void {
        global $DB;
        if ($this->temporary) {
            $dbman = $DB->get_manager();
            foreach (sync::TABLES as $table) {
                $dbman->drop_table(new \xmldb_table($table['theme']));
            }
        }
        parent::tearDown();
    }

    /**
     * A confirmation.
     *
     * @param string $table Table.
     * @param int $courseid Course.
     * @param string $key Point.
     * @param int $time Time of the confirmation.
     */
    protected function confirm(string $table, int $courseid, string $key, int $time = 1000): void {
        global $DB;
        $DB->insert_record($table, (object) ['courseid' => $courseid, 'cmid' => 0, 'checkkey' => $key, 'userid' => 2,
            'timecreated' => $time]);
    }

    /**
     * A score.
     *
     * @param string $table Table.
     * @param int $courseid Course.
     * @param int $week Start of the week.
     * @param int $score Score.
     */
    protected function score(string $table, int $courseid, int $week, int $score): void {
        global $DB;
        $DB->insert_record($table, (object) ['courseid' => $courseid, 'weekstart' => $week, 'cacherev' => 1,
            'score' => $score, 'parts' => 3, 'blocking' => 0, 'serious' => 1, 'minor' => 0, 'timecomputed' => $week + 10]);
    }

    /**
     * The confirmations of a table, by point and time.
     *
     * @param string $table Table.
     * @return array
     */
    protected function points(string $table): array {
        global $DB;
        $points = $DB->get_records_menu($table, null, 'checkkey', 'checkkey, timecreated');
        return array_map('intval', $points);
    }

    /**
     * The plugin installed after the theme takes all its confirmations and its scores.
     */
    public function test_install_takes_the_data_of_the_theme(): void {
        global $CFG, $DB;
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('theme_epure_a11ycheck', $course->id, 'colour');
        $this->confirm('theme_epure_a11ycheck', $course->id, 'deadlines');
        $this->score('theme_epure_a11yscore', $course->id, 604800, 72);

        require_once($CFG->dirroot . '/local/epurea11y/db/install.php');
        xmldb_local_epurea11y_install();

        $this->assertSame(['colour' => 1000, 'deadlines' => 1000], $this->points('local_epurea11y_check'));
        $this->assertSame(72, (int) $DB->get_field('local_epurea11y_score', 'score', ['courseid' => $course->id]));
    }

    /**
     * From the theme: what is added, changed and removed in the theme is the same in the plugin.
     */
    public function test_from_theme_mirrors(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('theme_epure_a11ycheck', $course->id, 'colour', 2000);
        $this->confirm('theme_epure_a11ycheck', $course->id, 'deadlines');
        $this->confirm('local_epurea11y_check', $course->id, 'colour', 1000);
        $this->confirm('local_epurea11y_check', $course->id, 'removed');
        $this->score('theme_epure_a11yscore', $course->id, 604800, 90);
        $this->score('local_epurea11y_score', $course->id, 604800, 40);

        sync::from_theme();

        $this->assertSame(['colour' => 2000, 'deadlines' => 1000], $this->points('local_epurea11y_check'));
        $this->assertSame(90, (int) $DB->get_field('local_epurea11y_score', 'score', ['courseid' => $course->id]));
        $this->assertSame(1, $DB->count_records('local_epurea11y_score'));
        // The theme is not touched.
        $this->assertSame(['colour' => 2000, 'deadlines' => 1000], $this->points('theme_epure_a11ycheck'));
    }

    /**
     * To the theme: the plugin uninstalled, the theme finds what the plugin had.
     */
    public function test_uninstall_gives_the_data_to_the_theme(): void {
        global $CFG;
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('local_epurea11y_check', $course->id, 'colour');
        $this->confirm('theme_epure_a11ycheck', $course->id, 'old');

        require_once($CFG->dirroot . '/local/epurea11y/db/uninstall.php');
        xmldb_local_epurea11y_uninstall();

        $this->assertSame(['colour' => 1000], $this->points('theme_epure_a11ycheck'));
    }

    /**
     * The theme uninstalled with its guide off: what it has and the plugin not is added, nothing of the plugin is lost.
     */
    public function test_before_theme_uninstall_merges(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('theme_epure_a11ycheck', $course->id, 'colour');
        $this->confirm('local_epurea11y_check', $course->id, 'deadlines');
        set_config('courseaccessibility', '0', 'theme_epure');

        sync::before_theme_uninstall();

        $this->assertSame(['colour' => 1000, 'deadlines' => 1000], $this->points('local_epurea11y_check'));
    }

    /**
     * The theme uninstalled with its guide on: its data are the source, the plugin takes them as they are.
     */
    public function test_before_theme_uninstall_from_theme(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('theme_epure_a11ycheck', $course->id, 'colour');
        $this->confirm('local_epurea11y_check', $course->id, 'unchecked');
        set_config('courseaccessibility', '1', 'theme_epure');

        sync::before_theme_uninstall();

        $this->assertSame(['colour' => 1000], $this->points('local_epurea11y_check'));
    }

    /**
     * The request that uninstalls the theme is recognised, in the administration and on the command line; the others not.
     */
    public function test_uninstalling_theme(): void {
        global $CFG;
        $server = $_SERVER;
        $get = $_GET;
        try {
            $_SERVER['SCRIPT_FILENAME'] = $CFG->dirroot . '/admin/cli/uninstall_plugins.php';
            $_SERVER['argv'] = ['uninstall_plugins.php', '--plugins=theme_epure', '--run'];
            $this->assertTrue(sync::uninstalling_theme());
            $_SERVER['argv'] = ['uninstall_plugins.php', '--plugins=mod_forum,theme_epure', '--run'];
            $this->assertTrue(sync::uninstalling_theme());
            $_SERVER['argv'] = ['uninstall_plugins.php', '--plugins=theme_epurex', '--run'];
            $this->assertFalse(sync::uninstalling_theme());
            $_SERVER['SCRIPT_FILENAME'] = $CFG->dirroot . '/admin/cli/upgrade.php';
            $_SERVER['argv'] = ['upgrade.php', 'theme_epure'];
            $this->assertFalse(sync::uninstalling_theme());
        } finally {
            $_SERVER = $server;
            $_GET = $get;
        }
    }

    /**
     * The hourly task: from the plugin to the theme while the guide of the theme is off.
     */
    public function test_task_to_theme(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('local_epurea11y_check', $course->id, 'colour');
        set_config('courseaccessibility', '0', 'theme_epure');

        ob_start();
        (new task\sync_theme())->execute();
        ob_end_clean();

        $this->assertSame(['colour' => 1000], $this->points('theme_epure_a11ycheck'));
    }

    /**
     * The guide of the theme turned off: the data of the theme, used until then, copied to the plugin first.
     */
    public function test_config_changed(): void {
        if (\core_component::get_component_directory('theme_epure') === null) {
            $this->markTestSkipped('The theme Épure is not installed.');
        }
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('theme_epure_a11ycheck', $course->id, 'colour');
        set_config('courseaccessibility', '0', 'theme_epure');
        $event = \core\event\config_log_created::create([
            'objectid' => 1,
            'context' => \context_system::instance(),
            'other' => ['name' => 'courseaccessibility', 'plugin' => 'theme_epure', 'oldvalue' => '1', 'value' => '0'],
        ]);
        observer::config_changed($event);
        $this->assertSame(['colour' => 1000], $this->points('local_epurea11y_check'));

        // Turned on again: what the plugin had copied to the theme, which becomes the source.
        $this->confirm('local_epurea11y_check', $course->id, 'deadlines');
        set_config('courseaccessibility', '1', 'theme_epure');
        $event = \core\event\config_log_created::create([
            'objectid' => 1,
            'context' => \context_system::instance(),
            'other' => ['name' => 'courseaccessibility', 'plugin' => 'theme_epure', 'oldvalue' => '0', 'value' => '1'],
        ]);
        observer::config_changed($event);
        $this->assertSame(['colour' => 1000, 'deadlines' => 1000], $this->points('theme_epure_a11ycheck'));
    }

    /**
     * The plugin first, then the theme installed and its guide turned on from the command line (no event): the next run
     * gives the theme what the plugin had before taking the theme as the source; nothing is lost.
     */
    public function test_theme_installed_after_the_plugin(): void {
        if (\core_component::get_component_directory('theme_epure') === null) {
            $this->markTestSkipped('The theme Épure is not installed.');
        }
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('local_epurea11y_check', $course->id, 'colour');
        $this->score('local_epurea11y_score', $course->id, 604800, 64);
        set_config('courseaccessibility', '0', 'theme_epure');
        $this->assertSame('plugin', sync::run());

        // The guide of the theme on, without the settings page: a teacher confirms a point in it before the next run.
        set_config('courseaccessibility', '1', 'theme_epure');
        $this->confirm('theme_epure_a11ycheck', $course->id, 'deadlines');
        $this->assertSame('theme', sync::run());

        $this->assertSame(['colour' => 1000, 'deadlines' => 1000], $this->points('theme_epure_a11ycheck'));
        $this->assertSame(['colour' => 1000, 'deadlines' => 1000], $this->points('local_epurea11y_check'));
    }

    /**
     * The guide of the theme turned off without the settings page: what the theme had is added to the plugin first.
     */
    public function test_switch_back_to_the_plugin_merges(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->confirm('theme_epure_a11ycheck', $course->id, 'colour');
        $this->confirm('local_epurea11y_check', $course->id, 'deadlines');
        set_config('syncsource', 'theme', 'local_epurea11y');
        set_config('courseaccessibility', '0', 'theme_epure');

        $this->assertSame('plugin', sync::run());

        $this->assertSame(['colour' => 1000, 'deadlines' => 1000], $this->points('local_epurea11y_check'));
        $this->assertSame(['colour' => 1000, 'deadlines' => 1000], $this->points('theme_epure_a11ycheck'));
        $this->assertSame('plugin', get_config('local_epurea11y', 'syncsource'));
    }

    /**
     * The theme taken as installed, with no setting of the statement, and the copy started afresh.
     */
    protected function theme_without_statement(): void {
        if (!sync::theme_installed()) {
            set_config('version', 2026010100, 'theme_epure');
        }
        foreach (array_keys((array) get_config('theme_epure')) as $name) {
            if (in_array($name, accessibility_statement::names(), true) || str_starts_with($name, 'companya11y_')) {
                unset_config($name, 'theme_epure');
            }
        }
        unset_config('statementsync', 'local_epurea11y');
    }

    /**
     * The first time, a setting filled on one side only is taken from it: the statements of the theme (the platform and
     * an IOMAD company) come into the plugin, those of the plugin go into the theme.
     */
    public function test_statements_first_time(): void {
        $this->theme_without_statement();
        set_config('a11yentity', 'Clinique', 'theme_epure');
        set_config('companya11y_5', json_encode(['a11ystatus' => 'partial', 'a11yentity' => 'Company']), 'theme_epure');
        accessibility_statement::write(0, ['a11ycontact' => 'support@example.com']);

        sync::statements();

        $this->assertSame('Clinique', accessibility_statement::values()->a11yentity);
        $this->assertSame('partial', accessibility_statement::values(5)->a11ystatus);
        $this->assertSame('support@example.com', get_config('theme_epure', 'a11ycontact'));
        $this->assertEquals(accessibility_statement::all(), sync::theme_statements());
        $this->assertNotFalse(get_config('local_epurea11y', 'statementsync'));
    }

    /**
     * Afterwards, what changed on one side is taken from it, setting by setting; a setting changed on both sides is
     * taken from the plugin, or from the theme when it is the theme of the site. A setting emptied is emptied on the
     * other side, a statement of a company removed is removed.
     */
    public function test_statements_changes(): void {
        global $CFG;
        $this->theme_without_statement();
        accessibility_statement::write(0, ['a11yentity' => 'Clinique', 'a11yrate' => '50 %', 'a11yauditor' => 'Audit']);
        accessibility_statement::write(5, ['a11yentity' => 'Company']);
        sync::statements();

        set_config('a11yrate', '75 %', 'theme_epure');
        accessibility_statement::write(0, ['a11ystatus' => 'partial', 'a11yauditor' => '']);
        unset_config('companya11y_5', 'theme_epure');
        sync::statements();
        $this->assertSame('75 %', accessibility_statement::values()->a11yrate);
        $this->assertSame('partial', get_config('theme_epure', 'a11ystatus'));
        $this->assertSame('', get_config('theme_epure', 'a11yauditor'));
        $this->assertSame('', accessibility_statement::values(5)->a11yentity);

        set_config('a11yentity', 'From the theme', 'theme_epure');
        accessibility_statement::write(0, ['a11yentity' => 'From the plugin']);
        $CFG->theme = 'boost';
        sync::statements();
        $this->assertSame('From the plugin', get_config('theme_epure', 'a11yentity'));

        set_config('a11yentity', 'From the theme', 'theme_epure');
        accessibility_statement::write(0, ['a11yentity' => 'From the plugin again']);
        $CFG->theme = 'epure';
        sync::statements();
        $this->assertSame('From the theme', accessibility_statement::values()->a11yentity);
    }

    /**
     * The theme uninstalled then installed again: its last statement taken before, the copy started afresh, so that its
     * empty settings, at its new installation, do not empty those of the plugin, which go back to the theme.
     */
    public function test_statements_theme_uninstalled_and_installed_again(): void {
        $this->theme_without_statement();
        set_config('a11yentity', 'Clinique', 'theme_epure');
        sync::statements();
        set_config('a11ystatus', 'full', 'theme_epure');

        sync::before_theme_uninstall();
        $this->assertSame('full', accessibility_statement::values()->a11ystatus);
        $this->assertFalse(get_config('local_epurea11y', 'statementsync'));

        // Its settings removed with it, then it is installed again.
        $this->theme_without_statement();
        sync::statements();
        $this->assertSame('Clinique', accessibility_statement::values()->a11yentity);
        $this->assertSame('Clinique', get_config('theme_epure', 'a11yentity'));
        $this->assertSame('full', get_config('theme_epure', 'a11ystatus'));
    }

    /**
     * Without the theme, nothing is copied, and the next time starts afresh.
     */
    public function test_statements_without_theme(): void {
        if (\core_component::get_component_directory('theme_epure') !== null) {
            $this->markTestSkipped('The theme Épure is installed.');
        }
        unset_config('version', 'theme_epure');
        set_config('statementsync', '{}', 'local_epurea11y');
        accessibility_statement::write(0, ['a11yentity' => 'Clinique']);
        sync::statements();
        $this->assertFalse(get_config('theme_epure', 'a11yentity'));
        $this->assertFalse(get_config('local_epurea11y', 'statementsync'));
    }

    /**
     * The plugin installed beside the theme takes its statement; uninstalled, it gives it its own.
     */
    public function test_statements_install_and_uninstall(): void {
        global $CFG;
        $this->theme_without_statement();
        set_config('a11yentity', 'Clinique', 'theme_epure');
        require_once($CFG->dirroot . '/local/epurea11y/db/install.php');
        xmldb_local_epurea11y_install();
        $this->assertSame('Clinique', accessibility_statement::values()->a11yentity);

        accessibility_statement::write(0, ['a11ystatus' => 'none']);
        require_once($CFG->dirroot . '/local/epurea11y/db/uninstall.php');
        xmldb_local_epurea11y_uninstall();
        $this->assertSame('none', get_config('theme_epure', 'a11ystatus'));
    }
}
