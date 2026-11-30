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

use advanced_testcase;

/**
 * Unit tests for QuickTasks manager class.
 *
 * @package     block_quicktasks
 * @category    test
 * @copyright   2026 Matheus Mathias
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers      \block_quicktasks\manager
 */
final class manager_test extends advanced_testcase {
    /**
     * Test creating a task and default values.
     */
    public function test_create_task(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $manager = new manager();

        $task = $manager->create_task($user->id, [
            'title' => 'Read chapter 3',
            'description' => 'Important notes on pages 45-50',
            'status' => manager::STATUS_TODO,
            'priority' => manager::PRIORITY_HIGH,
        ]);

        $this->assertNotEmpty($task->id);
        $this->assertEquals('Read chapter 3', $task->title);
        $this->assertEquals(manager::STATUS_TODO, $task->status);
        $this->assertEquals(manager::PRIORITY_HIGH, $task->priority);
        $this->assertTrue($task->is_high_priority);
        $this->assertTrue($task->is_todo);
    }

    /**
     * Test updating task status.
     */
    public function test_update_task_status(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $manager = new manager();

        $task = $manager->create_task($user->id, [
            'title' => 'Complete assignment',
        ]);

        $this->assertEquals(manager::STATUS_TODO, $task->status);

        $success = $manager->update_task_status($user->id, $task->id, manager::STATUS_DOING);
        $this->assertTrue($success);

        $board = $manager->get_tasks_for_board($user->id);
        $this->assertCount(0, $board[manager::STATUS_TODO]);
        $this->assertCount(1, $board[manager::STATUS_DOING]);
        $this->assertEquals('Complete assignment', $board[manager::STATUS_DOING][0]->title);
    }

    /**
     * Test updating full task details.
     */
    public function test_update_task(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $manager = new manager();

        $task = $manager->create_task($user->id, [
            'title' => 'Original title',
            'priority' => manager::PRIORITY_LOW,
        ]);

        $futuredate = time() + (2 * DAYSECS);
        $updated = $manager->update_task($user->id, $task->id, [
            'title' => 'Updated title',
            'description' => 'Updated notes',
            'priority' => manager::PRIORITY_HIGH,
            'status' => manager::STATUS_DOING,
            'duedate' => $futuredate,
        ]);

        $this->assertEquals('Updated title', $updated->title);
        $this->assertEquals('Updated notes', $updated->description);
        $this->assertEquals(manager::PRIORITY_HIGH, $updated->priority);
        $this->assertEquals(manager::STATUS_DOING, $updated->status);
        $this->assertEquals($futuredate, $updated->duedate);
        $this->assertTrue($updated->has_duedate);
        $this->assertFalse($updated->is_overdue);
    }

    /**
     * Test overdue and due today badge calculations.
     */
    public function test_duedate_badges(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $manager = new manager();

        // 1. Overdue task (yesterday).
        $yesterday = time() - DAYSECS;
        $overduetask = $manager->create_task($user->id, [
            'title' => 'Overdue task',
            'duedate' => $yesterday,
        ]);
        $this->assertTrue($overduetask->is_overdue);
        $this->assertEquals('text-bg-danger', $overduetask->badge_class);

        // 2. Due today.
        $today = usergetmidnight(time()) + 3600; // 1 AM today.
        $todaytask = $manager->create_task($user->id, [
            'title' => 'Today task',
            'duedate' => $today,
        ]);
        $this->assertTrue($todaytask->is_due_today);
        $this->assertStringContainsString('text-bg-warning', $todaytask->badge_class);
    }

    /**
     * Test deleting a task.
     */
    public function test_delete_task(): void {
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $manager = new manager();

        $task = $manager->create_task($user->id, [
            'title' => 'Delete me later',
        ]);

        $this->assertTrue($manager->delete_task($user->id, $task->id));

        $board = $manager->get_tasks_for_board($user->id);
        $this->assertCount(0, $board[manager::STATUS_TODO]);
    }

    /**
     * Test user privacy isolation (User A cannot see User B tasks).
     */
    public function test_user_task_isolation(): void {
        $this->resetAfterTest();

        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $manager = new manager();

        $manager->create_task($user1->id, ['title' => 'User 1 task']);
        $manager->create_task($user2->id, ['title' => 'User 2 task']);

        $tasks1 = $manager->get_tasks_for_block($user1->id);
        $tasks2 = $manager->get_tasks_for_block($user2->id);

        $this->assertCount(1, $tasks1);
        $this->assertEquals('User 1 task', $tasks1[0]->title);

        $this->assertCount(1, $tasks2);
        $this->assertEquals('User 2 task', $tasks2[0]->title);
    }
}
