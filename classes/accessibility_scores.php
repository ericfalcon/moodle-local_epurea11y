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
 * The scores of accessibility of the courses ({@see course_accessibility}), kept week by week for the page of the
 * scores (scores.php): the score of the whole platform or of a category, the courses to look at first, and how the
 * score goes over the weeks.
 *
 * A course changed is read again by an ad hoc task, a few minutes after its last change; a scheduled task reads at night
 * the courses not read this week. Each keeps one row per course and per week: its score, and its mistakes by severity;
 * a course read again in the same week replaces its row. Reading every course at each display would be too slow on a
 * large platform.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class accessibility_scores {
    /** @var string Table of the scores. */
    public const TABLE = 'local_epurea11y_score';

    /** @var int Weeks kept: a year. */
    public const WEEKS = 53;

    /** @var int Weeks of the trend shown on the dashboard. */
    public const TREND = 12;

    /** @var int Courses and categories listed, the lowest scores first. */
    public const TOP = 5;

    /** @var int Seconds after the last change of a course before its score is computed again. */
    public const DELAY = 300;

    /** @var int Seconds a run of the task reads courses for at most; the others wait for the next night. */
    public const TIMELIMIT = 600;

    /**
     * The start of the week of a time: Monday at midnight (UTC), the same everywhere on the platform.
     *
     * @param int $time Time.
     * @return int
     */
    public static function week(int $time): int {
        // The 1 January 1970 was a Thursday: Mondays fall 4 days after the multiples of a week.
        $offset = 4 * DAYSECS;
        return $time - (($time - $offset) % WEEKSECS + WEEKSECS) % WEEKSECS;
    }

    /**
     * Reads the courses whose score of the week is not known yet, or whose content changed since: those never read
     * first, then the oldest. Stops after a time, the others waiting for the next run. Forgets the weeks of more than
     * a year, and the courses deleted.
     *
     * @param int|null $now Time of reference, now by default.
     * @param int $timelimit Seconds to read for at most.
     * @return int Courses read.
     */
    public static function compute(?int $now = null, int $timelimit = self::TIMELIMIT): int {
        global $DB;
        $now = $now ?? time();
        $week = self::week($now);
        $DB->delete_records_select(self::TABLE, 'weekstart < :oldest', ['oldest' => $week - (self::WEEKS - 1) * WEEKSECS]);
        $DB->delete_records_select(self::TABLE, 'courseid NOT IN (SELECT id FROM {course})');
        $courses = $DB->get_records_sql(
            "SELECT c.*, s.id AS scoreid
               FROM {course} c
          LEFT JOIN {" . self::TABLE . "} s ON s.courseid = c.id AND s.weekstart = :week
              WHERE c.id <> :site AND (s.id IS NULL OR s.cacherev <> c.cacherev)
           ORDER BY CASE WHEN s.id IS NULL THEN 0 ELSE 1 END, s.timecomputed ASC, c.id ASC",
            ['week' => $week, 'site' => SITEID]
        );
        $start = microtime(true);
        $read = 0;
        foreach ($courses as $course) {
            if ($read && microtime(true) - $start > $timelimit) {
                break;
            }
            unset($course->scoreid);
            self::store($course, $now);
            $read++;
        }
        return $read;
    }

    /**
     * Reads a course and keeps its score of the week, in place of the one already kept this week.
     *
     * @param \stdClass $course Course.
     * @param int $now Time of reference.
     */
    public static function store(\stdClass $course, int $now): void {
        global $DB;
        $week = self::week($now);
        $record = self::read($course) + ['weekstart' => $week, 'timecomputed' => $now];
        $id = $DB->get_field(self::TABLE, 'id', ['courseid' => $course->id, 'weekstart' => $week]);
        if ($id) {
            $DB->update_record(self::TABLE, (object) (['id' => $id] + $record));
        } else {
            $DB->insert_record(self::TABLE, (object) $record);
        }
    }

    /**
     * Whether the scores are computed: when the guide « Accessibility of the course » is on.
     *
     * @return bool
     */
    public static function active(): bool {
        return course_accessibility::enabled();
    }

    /**
     * Asks for the score of a course to be computed again by an ad hoc task, a few minutes after its last change: the
     * changes made one after the other are read once, by the cron, and the teacher does not wait. Nothing when the guide
     * is off ({@see self::active()}).
     *
     * @param int $courseid Course changed.
     */
    public static function queue(int $courseid): void {
        if ($courseid <= SITEID || !self::active()) {
            return;
        }
        $task = new task\refresh_accessibility_score();
        $task->set_custom_data(['courseid' => $courseid]);
        // The end of the next slot of five minutes: the changes and the activities of the learners within one slot
        // find the task already at that time, and do not write it again.
        $task->set_next_run_time((intdiv(time(), self::DELAY) + 2) * self::DELAY);
        \core\task\manager::reschedule_or_queue_adhoc_task($task);
    }

    /**
     * The score of a course and its mistakes by severity, as its guide shows them.
     *
     * @param \stdClass $course Course.
     * @return array courseid, cacherev, score, parts, blocking, serious and minor.
     */
    public static function read(\stdClass $course): array {
        $figures = course_accessibility::figures(
            course_accessibility::analyse($course),
            course_accessibility::confirmations((int) $course->id)
        );
        return [
            'courseid' => (int) $course->id,
            'cacherev' => (int) $course->cacherev,
            'score' => (int) $figures['score'],
            'parts' => (int) $figures['total'],
            'blocking' => (int) $figures['levels']['blocking'],
            'serious' => (int) $figures['levels']['serious'],
            'minor' => (int) $figures['levels']['minor'],
        ];
    }

    /**
     * The condition on the courses of a category, with its subcategories.
     *
     * @param string $column Column of the course.
     * @param int $categoryid Category, 0 for all.
     * @return array SQL to add after a WHERE, and its parameters.
     */
    protected static function scope(string $column, int $categoryid): array {
        global $DB;
        $sql = '';
        $params = [];
        $courses = self::visible_courses();
        if ($courses === []) {
            return [' AND 1 = 0', []];
        }
        if ($courses !== null) {
            [$insql, $params] = $DB->get_in_or_equal($courses, SQL_PARAMS_NAMED, 'scopecourse');
            $sql = " AND {$column} {$insql}";
        }
        if (!$categoryid) {
            return [$sql, $params];
        }
        $path = (string) $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        $sql .= " AND {$column} IN (SELECT sc.id FROM {course} sc JOIN {course_categories} scc ON scc.id = sc.category
                                    WHERE scc.id = :scopecategory OR " . $DB->sql_like('scc.path', ':scopepath') . ')';
        return [$sql, $params + ['scopecategory' => $categoryid, 'scopepath' => $DB->sql_like_escape($path) . '/%']];
    }

    /**
     * Whether the current user sees the scores of the whole platform of IOMAD, with the campus of each course.
     *
     * @return bool False without IOMAD.
     */
    public static function whole_iomad(): bool {
        return iomad::installed() && self::visible_courses() === null;
    }

    /**
     * The courses whose scores the current user sees. Without IOMAD, all of them. With IOMAD, a user who belongs to
     * companies sees the courses of their companies only, whatever capabilities they were given, even on the whole
     * site: what decides is the company, not the capability. The whole platform is for the administrators of the site,
     * and for those who see all the companies (block/iomad_company_admin:company_view_all) and belong to none.
     *
     * @return int[]|null Ids of the courses; null for all of them.
     */
    public static function visible_courses(): ?array {
        global $USER;
        if (!iomad::installed() || is_siteadmin()) {
            return null;
        }
        $companies = iomad::user_companies((int) $USER->id);
        if ($companies) {
            return iomad::company_courses($companies);
        }
        return has_capability('block/iomad_company_admin:company_view_all', \context_system::instance()) ? null : [];
    }

    /**
     * The last score known of each course of a scope, with its course and its category.
     *
     * @param int $categoryid Category, 0 for all.
     * @return \stdClass[] By course: courseid, shortname, fullname, category, score, blocking, serious, minor, timecomputed.
     */
    public static function latest(int $categoryid = 0): array {
        global $DB;
        [$scope, $params] = self::scope('s.courseid', $categoryid);
        return $DB->get_records_sql(
            "SELECT s.courseid, c.shortname, c.fullname, c.category, s.score, s.blocking, s.serious, s.minor, s.timecomputed
               FROM {" . self::TABLE . "} s
               JOIN {course} c ON c.id = s.courseid
              WHERE s.weekstart = (SELECT MAX(w.weekstart) FROM {" . self::TABLE . "} w WHERE w.courseid = s.courseid){$scope}
           ORDER BY s.score ASC, s.blocking DESC, c.fullname ASC",
            $params
        );
    }

    /**
     * The last score known of some courses, for the table of the courses a teacher teaches.
     *
     * @param int[] $courseids Courses.
     * @return \stdClass[] By course: courseid, score, blocking, serious, minor, timecomputed; none for a course not read.
     */
    public static function of_courses(array $courseids): array {
        global $DB;
        if (!$courseids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal(array_map('intval', $courseids), SQL_PARAMS_NAMED);
        return $DB->get_records_sql(
            "SELECT s.courseid, s.score, s.blocking, s.serious, s.minor, s.timecomputed
               FROM {" . self::TABLE . "} s
              WHERE s.courseid {$in}
                AND s.weekstart = (SELECT MAX(w.weekstart) FROM {" . self::TABLE . "} w WHERE w.courseid = s.courseid)",
            $params
        );
    }

    /**
     * The average score of the courses of a scope, week by week, the last weeks first.
     *
     * @param int $now Time of reference.
     * @param int $categoryid Category, 0 for all.
     * @return array[] Each with week, score (average) and courses.
     */
    public static function trend(int $now, int $categoryid = 0): array {
        global $DB;
        [$scope, $params] = self::scope('s.courseid', $categoryid);
        $records = $DB->get_records_sql(
            "SELECT s.weekstart AS weekof, AVG(s.score) AS score, COUNT(1) AS courses
               FROM {" . self::TABLE . "} s
              WHERE s.weekstart > :since{$scope}
           GROUP BY s.weekstart
           ORDER BY s.weekstart DESC",
            ['since' => self::week($now) - self::TREND * WEEKSECS] + $params
        );
        return array_values(array_map(fn($r) => [
            'week' => (int) $r->weekof,
            // Rounded down, as the scores of the courses (the margin keeps 100.0 read as 99.999… at 100).
            'score' => (int) floor((float) $r->score + 1e-9),
            'courses' => (int) $r->courses,
        ], $records));
    }

    /**
     * Context of the template local_epurea11y/scores.
     *
     * @param int $now Time of reference.
     * @param int $categoryid Category, 0 for all.
     * @return array
     */
    public static function export(int $now, int $categoryid = 0): array {
        $latest = self::latest($categoryid);
        $count = count($latest);
        // Rounded down, as the score of a course: 100 % only when every course is at 100 %.
        $average = $count ? intdiv(array_sum(array_column($latest, 'score')), $count) : 0;
        $blocking = count(array_filter($latest, fn($r) => (int) $r->blocking > 0));
        $levels = [];
        foreach (array_keys(course_accessibility::WEIGHTS) as $level) {
            $levels[] = [
                'level' => $level,
                'text' => get_string(
                    'courseaccessibility_levelcount_' . $level,
                    'local_epurea11y',
                    array_sum(array_column($latest, $level))
                ),
            ];
        }

        // The courses with the lowest scores, to look at first.
        // On the dashboard of the whole platform of IOMAD, the campus of each course and of each category: the courses
        // and the categories of several companies often have the same names. Not for a user of companies, who sees
        // the courses of their companies only.
        $showcampus = self::whole_iomad();
        $lowest = array_filter(array_slice($latest, 0, self::TOP), fn($r) => (int) $r->score < 100);
        $campuses = $showcampus ? iomad::course_companies(array_map(fn($r) => (int) $r->courseid, $lowest)) : [];
        $courses = [];
        foreach ($lowest as $record) {
            $context = \context_course::instance($record->courseid);
            // Not escaped here: the template escapes them, once.
            $courses[] = [
                'shortname' => format_string($record->shortname, true, ['context' => $context, 'escape' => false]),
                'name' => format_string($record->fullname, true, ['context' => $context, 'escape' => false]),
                'campus' => $campuses[(int) $record->courseid] ?? '',
                'category' => self::category_path((int) $record->category),
                'url' => course_accessibility::url((int) $record->courseid)->out(false),
                'score' => (int) $record->score,
                'blocking' => (int) $record->blocking,
            ];
        }

        // The categories, the lowest averages first.
        $bycategory = [];
        foreach ($latest as $record) {
            $bycategory[(int) $record->category][] = $record;
        }
        $categories = [];
        $categorycampuses = $showcampus ? iomad::category_companies(array_keys($bycategory)) : [];
        foreach ($bycategory as $id => $records) {
            // By its path: several categories often have the same name.
            $name = self::category_path($id);
            if ($name === '') {
                continue;
            }
            $categories[] = [
                'name' => $name,
                'campus' => $categorycampuses[$id] ?? '',
                'courses' => count($records),
                'score' => intdiv(array_sum(array_column($records, 'score')), count($records)),
                'blocking' => count(array_filter($records, fn($r) => (int) $r->blocking > 0)),
            ];
        }
        usort($categories, fn($a, $b) => [$a['score'], $a['name']] <=> [$b['score'], $b['name']]);

        // The weeks, the last first, with the change of the score since the oldest one shown.
        $weeks = [];
        foreach (self::trend($now, $categoryid) as $week) {
            $weeks[] = $week + [
                'date' => userdate($week['week'], get_string('strftimedatefullshort', 'core_langconfig')),
            ];
        }
        $change = '';
        if (count($weeks) > 1) {
            $points = $weeks[0]['score'] - $weeks[count($weeks) - 1]['score'];
            $key = 'same';
            if ($points) {
                $key = $points > 0 ? 'up' : 'down';
            }
            $change = get_string('a11yscores_change_' . $key, 'local_epurea11y', (object) [
                'points' => abs($points),
                'weeks' => count($weeks) - 1,
            ]);
        }
        $last = $latest ? max(array_column($latest, 'timecomputed')) : 0;
        $watch = has_capability('moodle/site:config', \context_system::instance());

        return [
            'hasdata' => $count > 0,
            'score' => $average,
            'scoretext' => get_string('a11yscores_score', 'local_epurea11y', $average),
            'coursestext' => get_string($count === 1 ? 'a11yscores_courses_one' : 'a11yscores_courses', 'local_epurea11y', $count),
            'blockingtext' => get_string('a11yscores_blocking', 'local_epurea11y', $blocking),
            'levels' => $levels,
            'courses' => $courses,
            'hascourses' => !empty($courses),
            'showcampus' => $showcampus,
            'categories' => array_slice($categories, 0, self::TOP),
            'hascategories' => count($categories) > 1,
            'weeks' => $weeks,
            'hasweeks' => count($weeks) > 1,
            'change' => $change,
            'computed' => $last ? get_string('a11yscores_computed', 'local_epurea11y', userdate($last)) : '',
            'categorychoices' => self::category_choices($categoryid),
            'download' => $count ? self::download_selector($categoryid) : '',
            // How the computing goes: for the platform, to whoever configures it.
            'health' => $watch ? self::health($now) : null,
        ];
    }

    /**
     * How the computing of the scores goes, for whoever watches the platform: the courses read this week out of all,
     * those changed and waiting to be read again, the last run of the reading of the night; and what to look at: the
     * cron that no longer runs, the reading of the night turned off or failing, the courses whose reading fails. A task
     * that fails is tried again later, up to a day later: a score may then stay old.
     *
     * @param int $now Time of reference.
     * @return array lines (texts), alerts (texts), hasalerts.
     */
    public static function health(int $now): array {
        global $DB;
        $week = self::week($now);
        $total = $DB->count_records_select('course', 'id <> :site', ['site' => SITEID]);
        $read = $DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {" . self::TABLE . "} s
               JOIN {course} c ON c.id = s.courseid
              WHERE s.weekstart = :week AND s.cacherev = c.cacherev",
            ['week' => $week]
        );
        $refresh = '\\' . task\refresh_accessibility_score::class;
        $waiting = $DB->count_records('task_adhoc', ['classname' => $refresh]);
        $failing = $DB->count_records_select('task_adhoc', 'classname = :classname AND faildelay > 0', ['classname' => $refresh]);
        $nightly = \core\task\manager::get_scheduled_task(task\compute_accessibility_scores::class);
        $lastrun = $nightly ? (int) $nightly->get_last_run_time() : 0;
        $cron = (int) get_config('tool_task', 'lastcronstart');

        $lines = [
            get_string('a11yhealth_read', 'local_epurea11y', (object) ['read' => $read, 'total' => $total]),
            get_string('a11yhealth_waiting', 'local_epurea11y', $waiting),
            $lastrun ? get_string('a11yhealth_lastrun', 'local_epurea11y', userdate($lastrun))
                : get_string('a11yhealth_neverrun', 'local_epurea11y'),
        ];
        $alerts = [];
        if (!$cron || $now - $cron > DAYSECS) {
            $alerts[] = get_string('a11yhealth_cron', 'local_epurea11y', $cron ? userdate($cron) : get_string('never'));
        }
        if ($nightly && $nightly->get_disabled()) {
            $alerts[] = get_string('a11yhealth_disabled', 'local_epurea11y');
        } else if ($nightly && $nightly->get_fail_delay() > 0) {
            $alerts[] = get_string('a11yhealth_nightlyfails', 'local_epurea11y');
        }
        if ($failing) {
            $alerts[] = get_string('a11yhealth_failing', 'local_epurea11y', $failing);
        }
        return ['lines' => $lines, 'alerts' => $alerts, 'hasalerts' => (bool) $alerts,
            'tasksurl' => (new \moodle_url('/admin/tool/task/scheduledtasks.php'))->out(false)];
    }

    /**
     * A course of the download of the section, in the order of its columns: short name, course, campus (the IOMAD
     * companies of the course, on the dashboard of the whole platform), category, score, blocking, serious, minor
     * mistakes, and when it was read.
     *
     * @param \stdClass|null $record Course with its score ({@see self::latest()}); null for the names of the columns.
     * @param array|null $campuses Companies of the courses, by course ({@see iomad::course_companies()}); null without it.
     * @return array
     */
    public static function download_row(?\stdClass $record, ?array $campuses = null): array {
        $keys = ['shortname', 'course', 'campus', 'category', 'score', 'blocking', 'serious', 'minor', 'read'];
        if ($campuses === null) {
            $keys = array_values(array_diff($keys, ['campus']));
        }
        if (!$record) {
            return array_fill_keys($keys, '');
        }
        $context = \context_course::instance($record->courseid);
        $row = [
            'shortname' => format_string($record->shortname, true, ['context' => $context, 'escape' => false]),
            'course' => format_string($record->fullname, true, ['context' => $context, 'escape' => false]),
            'campus' => $campuses[(int) $record->courseid] ?? '',
            'category' => self::category_path((int) $record->category),
            'score' => (int) $record->score,
            'blocking' => (int) $record->blocking,
            'serious' => (int) $record->serious,
            'minor' => (int) $record->minor,
            'read' => userdate((int) $record->timecomputed, get_string('strftimedatetimeshort', 'core_langconfig')),
        ];
        return array_intersect_key($row, array_flip($keys));
    }

    /**
     * The choice of the format of the download of the section, for its scope.
     *
     * @param int $categoryid Category, 0 for all.
     * @return string HTML.
     */
    protected static function download_selector(int $categoryid): string {
        global $PAGE;
        return $PAGE->get_renderer('core')->download_dataformat_selector(
            get_string('a11yscores_download', 'local_epurea11y'),
            new \moodle_url('/local/epurea11y/scores_download.php'),
            'dataformat',
            array_filter(['categoryid' => $categoryid])
        );
    }

    /**
     * The choices of the list of the categories: all, then each category by its path.
     *
     * @param int $categoryid Category chosen, 0 for all.
     * @return array[] Each with value, name and selected.
     */
    public static function category_choices(int $categoryid): array {
        $choices = [['value' => 0, 'name' => get_string('a11yscores_allcategories', 'local_epurea11y'),
            'selected' => $categoryid === 0]];
        foreach (\core_course_category::make_categories_list() as $id => $name) {
            $choices[] = ['value' => (int) $id, 'name' => $name, 'selected' => (int) $id === $categoryid];
        }
        return $choices;
    }

    /**
     * The path of a category, from the top category, its names not escaped (the templates and the downloads escape
     * them, once): several categories, and several courses, often have the same name, and the path tells them apart.
     *
     * @param int $categoryid Category.
     * @return string Empty for a category that does not exist any more.
     */
    public static function category_path(int $categoryid): string {
        global $DB;
        // Read in the table, not with core_course_category::get(): IOMAD 4.5 filters the categories there by company,
        // with a debugging message when several companies have no category.
        $path = $DB->get_field('course_categories', 'path', ['id' => $categoryid]);
        if ($path === false) {
            return '';
        }
        $ids = array_map('intval', array_filter(explode('/', (string) $path)));
        $records = $DB->get_records_list('course_categories', 'id', $ids, '', 'id, name');
        $names = [];
        foreach ($ids as $id) {
            if (isset($records[$id])) {
                $context = \context_coursecat::instance($id, IGNORE_MISSING);
                $options = ['context' => $context ?: \context_system::instance(), 'escape' => false];
                $names[] = format_string($records[$id]->name, true, $options);
            }
        }
        return implode(' / ', $names);
    }
}
