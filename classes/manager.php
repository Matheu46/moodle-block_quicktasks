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

namespace block_quicktasks;

use stdClass;

/**
 * Task manager service for block_quicktasks.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manager {
    /** @var string Task todo status. */
    public const STATUS_TODO = 'todo';

    /** @var string Task doing status. */
    public const STATUS_DOING = 'doing';

    /** @var string Task done status. */
    public const STATUS_DONE = 'done';

    /** @var int Low priority. */
    public const PRIORITY_LOW = 0;

    /** @var int Normal priority. */
    public const PRIORITY_NORMAL = 1;

    /** @var int High priority. */
    public const PRIORITY_HIGH = 2;

    /**
     * Get tasks for the compact block view.
     *
     * @param int $userid
     * @param int $courseid
     * @param int $limit
     * @return array
     */
    public function get_tasks_for_block(int $userid, int $courseid = 0, int $limit = 10): array {
        global $DB;

        $params = ['userid' => $userid];
        $select = 'userid = :userid AND status != :donestatus';
        $params['donestatus'] = self::STATUS_DONE;

        if ($courseid > 0 && $courseid != SITEID) {
            $select .= ' AND (courseid = :courseid OR courseid = 0)';
            $params['courseid'] = $courseid;
        }

        $records = $DB->get_records_select(
            'block_quicktasks',
            $select,
            $params,
            'priority DESC, duedate ASC, sortorder ASC, id DESC',
            '*',
            0,
            $limit
        );

        $tasks = [];
        foreach ($records as $record) {
            $tasks[] = $this->format_task($record);
        }

        return $tasks;
    }

    /**
     * Get tasks grouped for the full kanban board.
     *
     * @param int $userid
     * @param int $courseid
     * @return array
     */
    public function get_tasks_for_board(int $userid, int $courseid = 0): array {
        global $DB;

        $params = ['userid' => $userid];
        $select = 'userid = :userid';

        if ($courseid > 0 && $courseid != SITEID) {
            $select .= ' AND courseid = :courseid';
            $params['courseid'] = $courseid;
        }

        $records = $DB->get_records_select(
            'block_quicktasks',
            $select,
            $params,
            'sortorder ASC, id ASC'
        );

        $board = [
            self::STATUS_TODO => [],
            self::STATUS_DOING => [],
            self::STATUS_DONE => [],
        ];

        foreach ($records as $record) {
            $formatted = $this->format_task($record);
            $status = in_array($record->status, array_keys($board)) ? $record->status : self::STATUS_TODO;
            $board[$status][] = $formatted;
        }

        return $board;
    }

    /**
     * Creates a new task.
     *
     * @param int $userid
     * @param array $data
     * @return stdClass
     */
    public function create_task(int $userid, array $data): stdClass {
        global $DB;

        $task = new stdClass();
        $task->userid = $userid;
        $task->courseid = !empty($data['courseid']) ? (int) $data['courseid'] : 0;
        $task->title = trim($data['title']);
        $task->description = !empty($data['description']) ? trim($data['description']) : '';
        $task->status = !empty($data['status']) ? $data['status'] : self::STATUS_TODO;
        $task->priority = isset($data['priority']) ? (int) $data['priority'] : self::PRIORITY_NORMAL;
        $task->duedate = !empty($data['duedate']) ? (int) $data['duedate'] : 0;
        $task->sortorder = (int) $DB->count_records('block_quicktasks', [
            'userid' => $userid,
            'status' => $task->status,
        ]);
        $task->timecreated = time();
        $task->timemodified = $task->timecreated;

        $task->id = $DB->insert_record('block_quicktasks', $task);

        return $this->format_task($task);
    }

    /**
     * Gets a single task by ID for a user.
     *
     * @param int $userid
     * @param int $taskid
     * @return stdClass
     */
    public function get_task(int $userid, int $taskid): stdClass {
        global $DB;

        $task = $DB->get_record('block_quicktasks', ['id' => $taskid, 'userid' => $userid], '*', MUST_EXIST);
        return $this->format_task($task);
    }

    /**
     * Updates full task details.
     *
     * @param int $userid
     * @param int $taskid
     * @param array $data
     * @return stdClass
     */
    public function update_task(int $userid, int $taskid, array $data): stdClass {
        global $DB;

        $task = $DB->get_record('block_quicktasks', ['id' => $taskid, 'userid' => $userid], '*', MUST_EXIST);

        if (isset($data['title'])) {
            $task->title = trim($data['title']);
        }
        if (isset($data['description'])) {
            $task->description = trim($data['description']);
        }
        if (isset($data['priority'])) {
            $task->priority = (int) $data['priority'];
        }
        if (isset($data['status'])) {
            $task->status = $data['status'];
        }
        if (isset($data['duedate'])) {
            $task->duedate = (int) $data['duedate'];
        }
        $task->timemodified = time();

        $DB->update_record('block_quicktasks', $task);

        return $this->format_task($task);
    }

    /**
     * Updates a task status.
     *
     * @param int $userid
     * @param int $taskid
     * @param string $status
     * @return bool
     */
    public function update_task_status(int $userid, int $taskid, string $status): bool {
        global $DB;

        $task = $DB->get_record('block_quicktasks', ['id' => $taskid, 'userid' => $userid], '*', MUST_EXIST);
        $task->status = $status;
        $task->timemodified = time();

        return $DB->update_record('block_quicktasks', $task);
    }

    /**
     * Deletes a task.
     *
     * @param int $userid
     * @param int $taskid
     * @return bool
     */
    public function delete_task(int $userid, int $taskid): bool {
        global $DB;

        return $DB->delete_records('block_quicktasks', ['id' => $taskid, 'userid' => $userid]);
    }

    /**
     * Format a task record for template rendering.
     *
     * @param stdClass $task
     * @return stdClass
     */
    public function format_task(stdClass $task): stdClass {
        $formatted = clone $task;
        $formatted->is_done = ($task->status === self::STATUS_DONE);
        $formatted->is_doing = ($task->status === self::STATUS_DOING);
        $formatted->is_todo = ($task->status === self::STATUS_TODO);

        $formatted->is_high_priority = ((int) $task->priority === self::PRIORITY_HIGH);
        $formatted->is_normal_priority = ((int) $task->priority === self::PRIORITY_NORMAL);
        $formatted->is_low_priority = ((int) $task->priority === self::PRIORITY_LOW);

        $formatted->has_duedate = !empty($task->duedate);
        $formatted->is_overdue = false;
        $formatted->is_due_today = false;
        $formatted->is_due_tomorrow = false;
        $formatted->badge_class = '';
        $formatted->badge_text = '';

        if ($formatted->has_duedate) {
            $formatted->formatted_duedate = userdate($task->duedate, get_string('strftimedatetimeshort', 'langconfig'));
            $formatted->duedate_iso = date('Y-m-d', $task->duedate);

            $now = time();
            $todaystart = usergetmidnight($now);
            $tomorrowstart = $todaystart + DAYSECS;
            $taskmidnight = usergetmidnight($task->duedate);

            if ($task->status === self::STATUS_DONE) {
                $formatted->is_overdue = false;
                $formatted->badge_class = 'text-bg-secondary';
                $formatted->badge_text = userdate($task->duedate, get_string('strftimedateshort', 'langconfig'));
            } else if ($task->duedate < $now) {
                $formatted->is_overdue = true;
                $formatted->badge_class = 'text-bg-danger';
                $formatted->badge_text = get_string('overdue', 'block_quicktasks');
            } else if ($taskmidnight === $todaystart) {
                $formatted->is_due_today = true;
                $formatted->badge_class = 'text-bg-warning text-dark';
                $formatted->badge_text = get_string('duetoday', 'block_quicktasks');
            } else if ($taskmidnight === $tomorrowstart) {
                $formatted->is_due_tomorrow = true;
                $formatted->badge_class = 'text-bg-info text-dark';
                $formatted->badge_text = get_string('duetomorrow', 'block_quicktasks');
            } else {
                $formatted->badge_class = 'text-bg-light text-secondary border';
                $formatted->badge_text = userdate($task->duedate, get_string('strftimedateshort', 'langconfig'));
            }
        } else {
            $formatted->formatted_duedate = '';
            $formatted->duedate_iso = '';
        }

        return $formatted;
    }
}
