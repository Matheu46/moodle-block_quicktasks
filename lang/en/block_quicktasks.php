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
 * Language strings for block_quicktasks.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'QuickTasks';
$string['quicktasks:addinstance'] = 'Add a new QuickTasks block';
$string['quicktasks:myaddinstance'] = 'Add a new QuickTasks block to Dashboard';
$string['quicktasks:view'] = 'View QuickTasks';

// Task status.
$string['status_todo'] = 'To Do';
$string['status_doing'] = 'In Progress';
$string['status_done'] = 'Completed';

// Interface strings.
$string['addtask'] = 'Add task';
$string['edittask'] = 'Edit task';
$string['savechanges'] = 'Save changes';
$string['cancel'] = 'Cancel';
$string['newtaskplaceholder'] = 'Add a quick task...';
$string['openboard'] = 'Open full board';
$string['notasks'] = 'No tasks yet. Good job!';
$string['title'] = 'Title';
$string['description'] = 'Description';
$string['duedate'] = 'Due date';
$string['noduedate'] = 'No due date';
$string['overdue'] = 'Overdue';
$string['duetoday'] = 'Due today';
$string['duetomorrow'] = 'Due tomorrow';
$string['priority'] = 'Priority';
$string['priority_low'] = 'Low';
$string['priority_normal'] = 'Normal';
$string['priority_high'] = 'High';
$string['filter_all'] = 'All courses';
$string['filter_course'] = 'This course only';
$string['general'] = 'General';
$string['delete'] = 'Delete';
$string['deletetaskconfirm'] = 'Are you sure you want to delete this task?';
$string['taskcreated'] = 'Task created successfully';
$string['taskupdated'] = 'Task updated successfully';
$string['taskdeleted'] = 'Task deleted successfully';
$string['boardtitle'] = 'QuickTasks Board';
$string['view_kanban'] = 'Kanban Board';
$string['view_checklist'] = 'Checklist';

// Privacy strings.
$string['privacy:metadata:block_quicktasks'] = 'Stores personal tasks and checklist items created by users.';
$string['privacy:metadata:block_quicktasks:userid'] = 'The ID of the user who owns the task.';
$string['privacy:metadata:block_quicktasks:courseid'] = 'The course ID linked to the task, or 0 if general.';
$string['privacy:metadata:block_quicktasks:title'] = 'The title or summary of the task.';
$string['privacy:metadata:block_quicktasks:description'] = 'Detailed notes or description of the task.';
$string['privacy:metadata:block_quicktasks:status'] = 'The current progress status of the task.';
$string['privacy:metadata:block_quicktasks:priority'] = 'The priority level of the task.';
$string['privacy:metadata:block_quicktasks:duedate'] = 'The due timestamp of the task.';
$string['privacy:metadata:block_quicktasks:timecreated'] = 'The timestamp when the task was created.';
$string['privacy:metadata:block_quicktasks:timemodified'] = 'The timestamp when the task was last modified.';
