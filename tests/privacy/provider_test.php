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

namespace local_courseupload\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Contract test for the privacy provider (T4).
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Inserts a submission for the user.
     *
     * @param int $userid Submitting user
     * @param string $title Course title
     * @return void
     */
    private function add_submission(int $userid, string $title): void {
        global $DB;
        $DB->insert_record('local_courseupload', (object) [
            'userid' => $userid, 'title' => $title, 'subject' => 'Mathematics', 'schooltype' => 'Grammar school',
            'gradelevel' => '6', 'description' => '', 'license' => 'public', 'ncfilename' => $title . '.mbz',
            'status' => 'pending', 'timecreated' => time(), 'timemodified' => time(),
        ]);
    }

    /**
     * Users with submissions are found in the system context, others are not.
     */
    public function test_contexts_and_users_are_found(): void {
        $this->resetAfterTest();
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $this->add_submission($user1->id, 'one');
        $system = \context_system::instance();

        $this->assertSame([$system->id], array_map('intval', provider::get_contexts_for_userid($user1->id)->get_contextids()));
        $this->assertSame([], provider::get_contexts_for_userid($user2->id)->get_contextids());

        $userlist = new userlist($system, 'local_courseupload');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$user1->id], $userlist->get_userids());
    }

    /**
     * The export holds the user's own submissions only.
     */
    public function test_export_contains_own_submissions(): void {
        $this->resetAfterTest();
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $this->add_submission($user1->id, 'mine');
        $this->add_submission($user2->id, 'theirs');
        $system = \context_system::instance();

        provider::export_user_data(new approved_contextlist($user1, 'local_courseupload', [$system->id]));

        $data = writer::with_context($system)->get_data([get_string('pluginname', 'local_courseupload')]);
        $this->assertSame(['mine'], array_column($data->submissions, 'title'));
    }

    /**
     * Deleting for one user, a user list and the whole context removes exactly those submissions.
     */
    public function test_delete_removes_selected_submissions(): void {
        global $DB;
        $this->resetAfterTest();
        $user1 = $this->getDataGenerator()->create_user();
        $user2 = $this->getDataGenerator()->create_user();
        $user3 = $this->getDataGenerator()->create_user();
        foreach ([$user1, $user2, $user3] as $user) {
            $this->add_submission($user->id, 'c' . $user->id);
        }
        $system = \context_system::instance();

        provider::delete_data_for_user(new approved_contextlist($user1, 'local_courseupload', [$system->id]));
        $this->assertFalse($DB->record_exists('local_courseupload', ['userid' => $user1->id]));
        $this->assertSame(2, $DB->count_records('local_courseupload'));

        provider::delete_data_for_users(new approved_userlist($system, 'local_courseupload', [$user2->id]));
        $this->assertSame([(string) $user3->id], array_values($DB->get_fieldset_select('local_courseupload', 'userid', '1 = 1')));

        provider::delete_data_for_all_users_in_context($system);
        $this->assertSame(0, $DB->count_records('local_courseupload'));
    }
}
