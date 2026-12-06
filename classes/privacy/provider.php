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

namespace local_epurea11y\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_epurea11y\course_accessibility;

/**
 * Privacy provider for local_epurea11y: the points of accessibility a teacher confirmed in the guide of a course, in
 * the context of the course (the table shared with the theme Épure). The scores of the courses hold no personal data.
 *
 * @package    local_epurea11y
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the data stored by the plugin.
     *
     * @param collection $collection Collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(course_accessibility::TABLE, [
            'courseid' => 'privacy:metadata:a11ycheck:courseid',
            'cmid' => 'privacy:metadata:a11ycheck:cmid',
            'checkkey' => 'privacy:metadata:a11ycheck:checkkey',
            'userid' => 'privacy:metadata:a11ycheck:userid',
            'timecreated' => 'privacy:metadata:a11ycheck:timecreated',
        ], 'privacy:metadata:a11ycheck');
        return $collection;
    }

    /**
     * The courses where a user confirmed points.
     *
     * @param int $userid User.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            'SELECT ctx.id
               FROM {context} ctx
               JOIN {' . course_accessibility::TABLE . '} c ON c.courseid = ctx.instanceid AND ctx.contextlevel = :level
              WHERE c.userid = :userid',
            ['level' => CONTEXT_COURSE, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * The teachers who confirmed points in a course.
     *
     * @param userlist $userlist Users.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . course_accessibility::TABLE . '} WHERE courseid = :courseid',
            ['courseid' => $context->instanceid]
        );
    }

    /**
     * Exports the points a user confirmed, course by course.
     *
     * @param approved_contextlist $contextlist Contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_COURSE) {
                continue;
            }
            $confirmations = [];
            $records = $DB->get_records(
                course_accessibility::TABLE,
                ['courseid' => $context->instanceid, 'userid' => $userid],
                'timecreated'
            );
            foreach ($records as $record) {
                $confirmations[] = [
                    'cmid' => (int) $record->cmid,
                    'point' => $record->checkkey,
                    'timecreated' => \core_privacy\local\request\transform::datetime($record->timecreated),
                ];
            }
            if ($confirmations) {
                writer::with_context($context)->export_data(
                    [get_string('courseaccessibility', 'local_epurea11y')],
                    (object) ['confirmations' => $confirmations]
                );
            }
        }
    }

    /**
     * Deletes the confirmations of a course.
     *
     * @param \context $context Context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel === CONTEXT_COURSE) {
            $DB->delete_records(course_accessibility::TABLE, ['courseid' => $context->instanceid]);
        }
    }

    /**
     * Deletes the confirmations of a user.
     *
     * @param approved_contextlist $contextlist Contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_COURSE) {
                $DB->delete_records(course_accessibility::TABLE, ['courseid' => $context->instanceid, 'userid' => $userid]);
            }
        }
    }

    /**
     * Deletes the confirmations of users in a course.
     *
     * @param approved_userlist $userlist Users.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context->contextlevel === CONTEXT_COURSE && $userlist->get_userids()) {
            [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
            $DB->delete_records_select(
                course_accessibility::TABLE,
                "courseid = :courseid AND userid $insql",
                $params + ['courseid' => $context->instanceid]
            );
        }
    }
}
