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

namespace local_courseupload;

/**
 * Tests for the link to the moderation page in the primary navigation.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(hook_callbacks::class)]
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * Builds the primary navigation for the current user and returns the moderation node, if any.
     *
     * @return \navigation_node|false
     */
    private function moderation_node() {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $primary = new \core\navigation\views\primary($PAGE);
        $primary->initialise();
        return $primary->find('local_courseupload_moderate', \navigation_node::TYPE_CUSTOM);
    }

    /**
     * Inserts a submission with the given status.
     *
     * @param string $status Submission status
     * @return void
     */
    private function add_submission(string $status): void {
        global $DB;
        $DB->insert_record('local_courseupload', (object) [
            'userid' => get_admin()->id, 'title' => 'T', 'subject' => 'S', 'schooltype' => 'X', 'gradelevel' => '6',
            'license' => 'public', 'ncfilename' => 'x.mbz', 'status' => $status, 'timecreated' => time(), 'timemodified' => time(),
        ]);
    }

    /**
     * Administrators and users with a moderator role see the link, with the number of pending and reviewed submissions.
     */
    public function test_moderators_and_admins_see_link(): void {
        $this->resetAfterTest();
        $this->add_submission('pending');
        $this->add_submission('review');
        $this->add_submission('approved');

        $this->setAdminUser();
        $node = $this->moderation_node();
        $this->assertNotFalse($node);
        $this->assertSame(get_string('navlinkpending', 'local_courseupload', 2), $node->text);
        $this->assertSame('/local/courseupload/moderate.php', $node->action()->out_as_local_url(false));

        $moderator = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'coursemoderator']);
        assign_capability('local/courseupload:moderate', CAP_ALLOW, $roleid, \context_system::instance());
        role_assign($roleid, $moderator->id, \context_system::instance());
        $this->setUser($moderator);
        $this->assertNotFalse($this->moderation_node());
    }

    /**
     * Without pending submissions the link has no number.
     */
    public function test_link_without_pending_submissions_has_no_number(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->assertSame(get_string('navlink', 'local_courseupload'), $this->moderation_node()->text);
    }

    /**
     * Teachers, pool accounts and guests do not see the link.
     */
    public function test_others_do_not_see_link(): void {
        $this->resetAfterTest();

        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse($this->moderation_node());

        $this->setUser($this->getDataGenerator()->create_user(['email' => 'kursfilter_guest01@kursfilter.invalid']));
        $this->assertFalse($this->moderation_node());

        $this->setGuestUser();
        $this->assertFalse($this->moderation_node());
    }
}
