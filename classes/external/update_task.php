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

namespace block_quicktasks\external;

use context_system;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use invalid_parameter_exception;

/**
 * External API to update full task details.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_task extends external_api {
    /**
     * Parameter definitions.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'taskid' => new external_value(PARAM_INT, 'Task ID to update.'),
            'title' => new external_value(PARAM_TEXT, 'Task title.'),
            'description' => new external_value(PARAM_RAW, 'Task description.', VALUE_DEFAULT, ''),
            'priority' => new external_value(PARAM_INT, 'Priority level (0: low, 1: normal, 2: high).', VALUE_DEFAULT, 1),
            'status' => new external_value(PARAM_ALPHA, 'Status (todo, doing, done).', VALUE_DEFAULT, 'todo'),
            'duedate' => new external_value(PARAM_INT, 'Due date unix timestamp.', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Update task details.
     *
     * @param int $taskid
     * @param string $title
     * @param string $description
     * @param int $priority
     * @param string $status
     * @param int $duedate
     * @return array
     */
    public static function execute(
        int $taskid,
        string $title,
        string $description = '',
        int $priority = 1,
        string $status = 'todo',
        int $duedate = 0
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'taskid' => $taskid,
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'status' => $status,
            'duedate' => $duedate,
        ]);

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('block/quicktasks:view', $context);

        $clean = trim($params['title']);
        if ($clean === '') {
            throw new invalid_parameter_exception('Task title cannot be empty.');
        }

        $manager = new \block_quicktasks\manager();
        $updated = $manager->update_task($USER->id, $params['taskid'], $params);

        return [
            'id' => $updated->id,
            'title' => $updated->title,
            'status' => $updated->status,
            'priority' => $updated->priority,
            'duedate' => $updated->duedate,
            'success' => true,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Task ID'),
            'title' => new external_value(PARAM_TEXT, 'Task title'),
            'status' => new external_value(PARAM_ALPHA, 'Status'),
            'priority' => new external_value(PARAM_INT, 'Priority'),
            'duedate' => new external_value(PARAM_INT, 'Due date timestamp'),
            'success' => new external_value(PARAM_BOOL, 'Success flag'),
        ]);
    }
}
