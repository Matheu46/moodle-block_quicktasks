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
 * Main block class file for block_quicktasks.
 *
 * @package     block_quicktasks
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * QuickTasks block instance handler.
 *
 * @package    block_quicktasks
 * @copyright  2026 Matheus Mathias
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_quicktasks extends block_base {
    /**
     * Initializes the block.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_quicktasks');
    }

    /**
     * Applicable formats for the block.
     *
     * @return array
     */
    public function applicable_formats() {
        return [
            'my' => true,
            'course-view' => true,
        ];
    }

    /**
     * Allow multiple instances on the same page.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Returns the contents of the block.
     *
     * @return stdClass|null
     */
    public function get_content() {
        global $USER, $OUTPUT;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->footer = '';
        $this->content->text = '';

        if (!isloggedin() || isguestuser()) {
            return $this->content;
        }

        $courseid = $this->page->course->id ?? SITEID;
        $manager = new \block_quicktasks\manager();
        $tasks = $manager->get_tasks_for_block($USER->id, $courseid);

        $renderdata = [
            'tasks' => $tasks,
            'has_tasks' => !empty($tasks),
            'courseid' => $courseid,
            'boardurl' => (new moodle_url('/blocks/quicktasks/view.php', ['courseid' => $courseid]))->out(false),
            'uniqid' => uniqid(),
        ];

        $this->content->text = $OUTPUT->render_from_template('block_quicktasks/block_content', $renderdata);

        return $this->content;
    }
}
