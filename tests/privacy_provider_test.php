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

use advanced_testcase;
use context_user;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;

/**
 * Unit tests for Privacy API provider.
 *
 * @package     block_quicktasks
 * @category    test
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_quicktasks\privacy\provider
 */
final class privacy_provider_test extends advanced_testcase {
    /**
     * Test exporting user data and deleting user data.
     */
    public function test_export_and_delete_user_data(): void {
        global $DB;
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $manager = new \block_quicktasks\manager();

        $manager->create_task($user->id, [
            'title' => 'Task for privacy test',
            'description' => 'Checking export and delete functions',
        ]);

        $usercontext = context_user::instance($user->id);
        $contextlist = new approved_contextlist($user, 'block_quicktasks', [$usercontext->id]);

        provider::export_user_data($contextlist);
        $writer = writer::with_context($usercontext);
        $this->assertTrue($writer->has_any_data());

        // Test deleting data for user.
        provider::delete_data_for_user($contextlist);
        $this->assertEquals(0, $DB->count_records('block_quicktasks', ['userid' => $user->id]));
    }
}
