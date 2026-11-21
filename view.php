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
 * Kanban board full page view for block_quicktasks.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('courseid', 0, PARAM_INT);

require_login();
if (isguestuser()) {
    throw new require_login_exception('Guests cannot use QuickTasks.');
}

$context = context_system::instance();
require_capability('block/quicktasks:view', $context);

$url = new moodle_url('/blocks/quicktasks/view.php', ['courseid' => $courseid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('boardtitle', 'block_quicktasks'));
$PAGE->set_heading(get_string('boardtitle', 'block_quicktasks'));

$manager = new \block_quicktasks\manager();
$boardtasks = $manager->get_tasks_for_board($USER->id, $courseid);

// Get enrolled courses for filter dropdown.
$enrolledcourses = enrol_get_all_users_courses($USER->id, true);
$courselist = [
    [
        'id' => 0,
        'fullname' => get_string('filter_all', 'block_quicktasks'),
        'selected' => ($courseid == 0),
    ],
];

foreach ($enrolledcourses as $c) {
    if ((int) $c->id === SITEID) {
        continue;
    }
    $courselist[] = [
        'id' => $c->id,
        'fullname' => format_string($c->fullname),
        'selected' => ((int) $courseid === (int) $c->id),
    ];
}

$renderdata = [
    'courseid' => $courseid,
    'courses' => $courselist,
    'has_courses' => count($courselist) > 1,
    'todo_tasks' => $boardtasks[\block_quicktasks\manager::STATUS_TODO],
    'doing_tasks' => $boardtasks[\block_quicktasks\manager::STATUS_DOING],
    'done_tasks' => $boardtasks[\block_quicktasks\manager::STATUS_DONE],
    'todo_count' => count($boardtasks[\block_quicktasks\manager::STATUS_TODO]),
    'doing_count' => count($boardtasks[\block_quicktasks\manager::STATUS_DOING]),
    'done_count' => count($boardtasks[\block_quicktasks\manager::STATUS_DONE]),
    'uniqid' => uniqid(),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('block_quicktasks/view_kanban', $renderdata);
echo $OUTPUT->footer();
