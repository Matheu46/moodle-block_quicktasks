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
 * External API to create a new task.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class create_task extends external_api {
    /**
     * Parameter definitions.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'title' => new external_value(PARAM_TEXT, 'Task title.'),
            'description' => new external_value(PARAM_RAW, 'Task description.', VALUE_DEFAULT, ''),
            'courseid' => new external_value(PARAM_INT, 'Course ID or 0 for general.', VALUE_DEFAULT, 0),
            'status' => new external_value(PARAM_ALPHA, 'Status (todo, doing, done).', VALUE_DEFAULT, 'todo'),
            'priority' => new external_value(PARAM_INT, 'Priority level (0: low, 1: normal, 2: high).', VALUE_DEFAULT, 1),
            'duedate' => new external_value(PARAM_INT, 'Due date unix timestamp.', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Create a new task.
     *
     * @param string $title
     * @param string $description
     * @param int $courseid
     * @param string $status
     * @param int $priority
     * @param int $duedate
     * @return array
     */
    public static function execute(
        string $title,
        string $description = '',
        int $courseid = 0,
        string $status = 'todo',
        int $priority = 1,
        int $duedate = 0
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'title' => $title,
            'description' => $description,
            'courseid' => $courseid,
            'status' => $status,
            'priority' => $priority,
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
        $task = $manager->create_task($USER->id, $params);

        return [
            'id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
            'priority' => $task->priority,
            'courseid' => $task->courseid,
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
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
            'success' => new external_value(PARAM_BOOL, 'Success flag'),
        ]);
    }
}
