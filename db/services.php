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

/**
 * External service definitions for QuickTasks.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'block_quicktasks_create_task' => [
        'classname' => 'block_quicktasks\\external\\create_task',
        'methodname' => 'execute',
        'description' => 'Create a new task for the current user.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'block_quicktasks_update_task_status' => [
        'classname' => 'block_quicktasks\\external\\update_task_status',
        'methodname' => 'execute',
        'description' => 'Update task status (todo, doing, done).',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'block_quicktasks_update_task' => [
        'classname' => 'block_quicktasks\\external\\update_task',
        'methodname' => 'execute',
        'description' => 'Update full task details (title, description, priority, duedate, status).',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'block_quicktasks_delete_task' => [
        'classname' => 'block_quicktasks\\external\\delete_task',
        'methodname' => 'execute',
        'description' => 'Delete a personal task.',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
