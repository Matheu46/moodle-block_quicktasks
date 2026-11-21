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

namespace block_quicktasks\privacy;

use context;
use context_user;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API provider for block_quicktasks.
 *
 * @package     block_quicktasks
 * @category    privacy
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Return metadata about user data stored by this plugin.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(
            'block_quicktasks',
            [
                'userid' => 'privacy:metadata:block_quicktasks:userid',
                'courseid' => 'privacy:metadata:block_quicktasks:courseid',
                'title' => 'privacy:metadata:block_quicktasks:title',
                'description' => 'privacy:metadata:block_quicktasks:description',
                'status' => 'privacy:metadata:block_quicktasks:status',
                'priority' => 'privacy:metadata:block_quicktasks:priority',
                'duedate' => 'privacy:metadata:block_quicktasks:duedate',
                'timecreated' => 'privacy:metadata:block_quicktasks:timecreated',
                'timemodified' => 'privacy:metadata:block_quicktasks:timemodified',
            ],
            'privacy:metadata:block_quicktasks'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $usercontext = context_user::instance($userid);
        $contextlist->add_from_sql(
            "SELECT c.id FROM {context} c WHERE c.id = :contextid",
            ['contextid' => $usercontext->id]
        );
        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof context_user) {
            $userlist->add_user($context->instanceid);
        }
    }

    /**
     * Export all user data for the specified user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $user = $contextlist->get_user();

        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel != CONTEXT_USER && $context->contextlevel != CONTEXT_COURSE) {
                continue;
            }

            if ($context->contextlevel == CONTEXT_USER) {
                $records = $DB->get_records('block_quicktasks', ['userid' => $user->id]);
            } else {
                $records = $DB->get_records('block_quicktasks', [
                    'userid' => $user->id,
                    'courseid' => (int) $context->instanceid,
                ]);
            }

            if (empty($records)) {
                continue;
            }

            $data = [];
            foreach ($records as $record) {
                $data[] = [
                    'title' => $record->title,
                    'description' => $record->description,
                    'status' => $record->status,
                    'priority' => $record->priority,
                    'duedate' => $record->duedate ? transform::datetime($record->duedate) : '',
                    'timecreated' => transform::datetime($record->timecreated),
                    'timemodified' => transform::datetime($record->timemodified),
                ];
            }

            writer::with_context($context)->export_data(
                [get_string('pluginname', 'block_quicktasks')],
                (object) ['tasks' => $data]
            );
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param context $context
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        global $DB;

        if ($context instanceof context_user) {
            $DB->delete_records('block_quicktasks', ['userid' => $context->instanceid]);
        }
    }

    /**
     * Delete all user data for the specified user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();
        $DB->delete_records('block_quicktasks', ['userid' => $user->id]);
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        [$insql, $inparams] = $DB->get_in_or_equal($userids);
        $DB->delete_records_select('block_quicktasks', "userid $insql", $inparams);
    }
}
