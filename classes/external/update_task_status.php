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
 * External API to update task status.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class update_task_status extends external_api {
    /**
     * Parameter definitions.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'taskid' => new external_value(PARAM_INT, 'Task ID to update.'),
            'status' => new external_value(PARAM_ALPHA, 'New status (todo, doing, done).'),
        ]);
    }

    /**
     * Update task status.
     *
     * @param int $taskid
     * @param string $status
     * @return array
     */
    public static function execute(int $taskid, string $status): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'taskid' => $taskid,
            'status' => $status,
        ]);

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('block/quicktasks:view', $context);

        $allowed = ['todo', 'doing', 'done'];
        if (!in_array($params['status'], $allowed)) {
            throw new invalid_parameter_exception('Invalid task status.');
        }

        $manager = new \block_quicktasks\manager();
        $success = $manager->update_task_status($USER->id, $params['taskid'], $params['status']);

        return [
            'taskid' => $params['taskid'],
            'status' => $params['status'],
            'success' => $success,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'taskid' => new external_value(PARAM_INT, 'Task ID'),
            'status' => new external_value(PARAM_ALPHA, 'Updated status'),
            'success' => new external_value(PARAM_BOOL, 'Success flag'),
        ]);
    }
}
