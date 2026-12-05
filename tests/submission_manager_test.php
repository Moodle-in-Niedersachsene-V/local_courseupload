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

use local_courseupload\event\submission_created;
use local_courseupload\event\submission_status_updated;
use local_courseupload\local\notifier;
use local_courseupload\local\submission_manager;
use local_courseupload\local\uploader;

/**
 * Tests for creating and moderating submissions and notifying moderators.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(submission_manager::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(notifier::class)]
final class submission_manager_test extends \advanced_testcase {
    /**
     * Returns an uploader double that records uploads, or fails if asked to.
     *
     * @param bool $fail Whether every upload fails
     * @return uploader
     */
    private function recording_uploader(bool $fail = false): uploader {
        return new class ($fail) implements uploader {
            /** @var array Uploaded remote name => content */
            public array $uploads = [];

            /**
             * Constructor.
             *
             * @param bool $fail Whether every upload fails
             */
            public function __construct(
                /** @var bool Whether every upload fails */
                private readonly bool $fail
            ) {
            }

            #[\Override]
            public function upload(string $localpath, string $remotename): void {
                if ($this->fail) {
                    throw new \local_courseupload\local\transfer_exception('error_uploadfailed', 413, 0, false);
                }
                $this->uploads[$remotename] = file_get_contents($localpath);
            }
        };
    }

    /**
     * Creates a file in the user's draft area.
     *
     * @param int $userid Owner
     * @return \stored_file
     */
    private function draft_file(int $userid): \stored_file {
        return get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($userid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => random_int(1, 999999999),
            'filepath' => '/',
            'filename' => 'course.mbz',
        ], 'backup-content');
    }

    /**
     * Returns valid form data.
     *
     * @return \stdClass
     */
    private function form_data(): \stdClass {
        return (object) [
            'title' => '  Fractions für Klasse 6  ',
            'subject' => ['Mathematics', 'Physics'],
            'schooltype' => ['Grammar school'],
            'gradelevel' => ['5', '6'],
            'description' => 'Short description',
            'license' => 'cc-sa-4.0',
            'tags' => 'Fractions, number line,fractions , practice',
            'contactname' => 'Erika Muster',
            'contactemail' => 'erika.muster@example.org',
            'school' => 'Gymnasium Musterstadt',
            'copyright' => 1,
            'namecredit' => 1,
        ];
    }

    /**
     * A submission uploads the backup under a safe name and is recorded as pending.
     */
    public function test_submit_uploads_and_records_pending_submission(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $uploader = $this->recording_uploader();
        $sink = $this->redirectEvents();

        $id = (new submission_manager())->submit($this->form_data(), $this->draft_file($user->id), (int) $user->id, $uploader);

        $record = $DB->get_record('local_courseupload', ['id' => $id], '*', MUST_EXIST);
        $this->assertSame('pending', $record->status);
        $this->assertSame('Fractions für Klasse 6', $record->title);
        $this->assertEquals($user->id, $record->userid);
        $this->assertSame('Fractions, number line, practice', $record->tags);
        $this->assertSame('Erika Muster', $record->contactname);
        $this->assertSame('erika.muster@example.org', $record->contactemail);
        $this->assertSame('Gymnasium Musterstadt', $record->school);
        $this->assertGreaterThan(0, (int) $record->copyrightconfirmed);
        $this->assertGreaterThan(0, (int) $record->namecredit);
        $this->assertSame("Mathematics\nPhysics", $record->subject);
        $this->assertSame("5\n6", $record->gradelevel);
        $this->assertMatchesRegularExpression('/^\d{8}-\d{6}_[A-Za-z0-9]{8}_fractions-fur-klasse-6\.mbz$/', $record->ncfilename);
        $this->assertSame(['backup-content'], array_values($uploader->uploads));
        $this->assertSame($record->ncfilename, array_key_first($uploader->uploads));

        $events = array_filter($sink->get_events(), fn($e) => $e instanceof submission_created);
        $this->assertCount(1, $events);
        $this->assertEquals($id, reset($events)->objectid);
    }

    /**
     * A failed upload reaches the caller with its reason, leaves no record behind and is logged.
     */
    public function test_failed_upload_records_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $sink = $this->redirectEvents();

        try {
            (new submission_manager())->submit(
                $this->form_data(),
                $this->draft_file($user->id),
                (int) $user->id,
                $this->recording_uploader(true)
            );
            $this->fail('Expected the upload error to reach the caller.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_uploadfailed', $e->errorcode);
            $this->assertStringContainsString(get_string('reason_toolarge', 'local_courseupload'), $e->getMessage());
        }
        $this->assertSame(0, $DB->count_records('local_courseupload'));
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof \local_courseupload\event\upload_failed));
        $this->assertCount(1, $events);
        $this->assertEquals($user->id, $events[0]->userid);
        $this->assertSame(413, $events[0]->other['httpcode']);
        $this->assertSame('reason_toolarge', $events[0]->other['reason']);
    }

    /**
     * Rejecting changes the status, deletes the contact details and raises an event naming the submitter.
     */
    public function test_reject_updates_record_and_raises_event(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $manager = new submission_manager();
        $id = $manager->submit($this->form_data(), $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());
        $sink = $this->redirectEvents();

        $manager->set_status($id, 'rejected');

        $record = $DB->get_record('local_courseupload', ['id' => $id]);
        $this->assertSame('rejected', $record->status);
        $this->assertNull($record->contactname);
        $this->assertNull($record->contactemail);
        $this->assertNull($record->school);
        $this->assertGreaterThan(0, (int) $record->contactcleared);
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof submission_status_updated));
        $this->assertCount(1, $events);
        $this->assertEquals($user->id, $events[0]->relateduserid);
        $this->assertSame('rejected', $events[0]->other['status']);
    }

    /**
     * Sets up review category, parent category with one child, and a submission in review with its course.
     *
     * @return array{0: int, 1: \stdClass, 2: \stdClass, 3: \stdClass} Submission id, review category, child category, course
     */
    private function submission_in_review(): array {
        global $DB;
        $review = $this->getDataGenerator()->create_category(['name' => 'Review']);
        $parent = $this->getDataGenerator()->create_category(['name' => 'Courses']);
        $child = $this->getDataGenerator()->create_category(['name' => 'Mathematics', 'parent' => $parent->id]);
        set_config('reviewcategory', $review->id, 'local_courseupload');
        set_config('parentcategory', $parent->id, 'local_courseupload');
        $course = $this->getDataGenerator()->create_course([
            'category' => $review->id,
            'visible' => 0,
            'summary' => '<p>Intro</p>',
            'summaryformat' => FORMAT_HTML,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $manager = new submission_manager();
        $id = $manager->submit($this->form_data(), $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());
        $manager->mark_restored($id, (int) $course->id);
        return [$id, $review, $child, $course];
    }

    /**
     * With automatic restore, a new submission is queued for review as the site administrator.
     */
    public function test_submit_queues_review_restore_when_enabled(): void {
        global $DB;
        $this->resetAfterTest();
        $review = $this->getDataGenerator()->create_category();
        set_config('reviewcategory', $review->id, 'local_courseupload');
        set_config('autorestore', 1, 'local_courseupload');
        set_config('ncuser', 'moderation', 'local_courseupload');
        set_config('ncapppassword', 'secret', 'local_courseupload');
        $user = $this->getDataGenerator()->create_user();

        $id = (new submission_manager())->submit(
            $this->form_data(),
            $this->draft_file($user->id),
            (int) $user->id,
            $this->recording_uploader()
        );

        $this->assertSame('queued', $DB->get_field('local_courseupload', 'restorestatus', ['id' => $id]));
        $this->assertSame('pending', $DB->get_field('local_courseupload', 'status', ['id' => $id]));
        $tasks = \core\task\manager::get_adhoc_tasks(\local_courseupload\task\restore_submission::class);
        $this->assertCount(1, $tasks);
        $task = reset($tasks);
        $this->assertEquals(get_admin()->id, $task->get_userid());
        $this->assertEquals((object) ['submissionid' => $id], $task->get_custom_data());
    }

    /**
     * Without read access, automatic restore stays off and moderators queue the restore themselves.
     */
    public function test_moderator_queues_restore_without_autorestore(): void {
        global $DB;
        $this->resetAfterTest();
        $review = $this->getDataGenerator()->create_category();
        set_config('reviewcategory', $review->id, 'local_courseupload');
        set_config('autorestore', 1, 'local_courseupload');
        $user = $this->getDataGenerator()->create_user();
        $moderator = $this->getDataGenerator()->create_user();
        $manager = new submission_manager();
        $id = $manager->submit($this->form_data(), $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());
        $this->assertNull($DB->get_field('local_courseupload', 'restorestatus', ['id' => $id]));
        $this->assertEmpty(\core\task\manager::get_adhoc_tasks(\local_courseupload\task\restore_submission::class));

        $manager->queue_restore($id, (int) $moderator->id);

        $this->assertSame('queued', $DB->get_field('local_courseupload', 'restorestatus', ['id' => $id]));
        $tasks = \core\task\manager::get_adhoc_tasks(\local_courseupload\task\restore_submission::class);
        $this->assertEquals($moderator->id, reset($tasks)->get_userid());

        try {
            $manager->queue_restore($id, (int) $moderator->id);
            $this->fail('Expected a second restore to be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_cannotrestore', $e->errorcode);
        }
    }

    /**
     * A finished restore puts the submission in review and keeps the contact details for the decision.
     */
    public function test_mark_restored_puts_submission_in_review(): void {
        global $DB;
        $this->resetAfterTest();
        $sink = $this->redirectEvents();

        [$id, , , $course] = $this->submission_in_review();

        $record = $DB->get_record('local_courseupload', ['id' => $id]);
        $this->assertSame('review', $record->status);
        $this->assertSame('done', $record->restorestatus);
        $this->assertEquals($course->id, $record->courseid);
        $this->assertSame('Erika Muster', $record->contactname);
        $this->assertEmpty($record->contactcleared);
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof submission_status_updated));
        $this->assertSame('review', end($events)->other['status']);
    }

    /**
     * Approving moves the course into the chosen category, publishes it and deletes the contact details.
     */
    public function test_approve_moves_and_publishes_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$id, , $child, $course] = $this->submission_in_review();
        $sink = $this->redirectEvents();

        (new submission_manager())->approve($id, (int) $child->id, true, 'Fractions, year 6');

        $published = get_course($course->id);
        $this->assertEquals($child->id, $published->category);
        $this->assertEquals(1, $published->visible);
        $this->assertStringContainsString('Erika Muster', $published->summary);
        $this->assertEqualsCanonicalizing(
            ['Fractions', 'year 6'],
            array_values(\core_tag_tag::get_item_tags_array('core', 'course', $course->id))
        );
        $record = $DB->get_record('local_courseupload', ['id' => $id]);
        $this->assertSame('approved', $record->status);
        $this->assertEquals($child->id, $record->categoryid);
        $this->assertSame('Fractions, year 6', $record->tags);
        $this->assertNull($record->contactname);
        $this->assertNull($record->contactemail);
        $this->assertNull($record->school);
        $this->assertGreaterThan(0, (int) $record->contactcleared);
        $this->assertGreaterThan(0, (int) $record->namecredit, 'The consent itself stays documented.');
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof submission_status_updated));
        $this->assertSame('approved', $events[0]->other['status']);
    }

    /**
     * The review category and categories outside the parent are refused; nothing moves.
     */
    public function test_approve_outside_parent_category_is_refused(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$id, $review, , $course] = $this->submission_in_review();
        $other = $this->getDataGenerator()->create_category(['name' => 'Staff room']);

        foreach ([$other->id, $review->id] as $categoryid) {
            try {
                (new submission_manager())->approve($id, (int) $categoryid, true);
                $this->fail('Expected the category to be refused.');
            } catch (\moodle_exception $e) {
                $this->assertSame('error_invalidcategory', $e->errorcode);
            }
        }
        $this->assertSame('review', $DB->get_field('local_courseupload', 'status', ['id' => $id]));
        $this->assertEquals($review->id, get_course($course->id)->category);
    }

    /**
     * A submission that has not been restored for review cannot be approved.
     */
    public function test_pending_submission_cannot_be_approved(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $parent = $this->getDataGenerator()->create_category();
        set_config('parentcategory', $parent->id, 'local_courseupload');
        $user = $this->getDataGenerator()->create_user();
        $manager = new submission_manager();
        $id = $manager->submit($this->form_data(), $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_cannotapprove', 'local_courseupload'));
        $manager->approve($id, (int) $parent->id, true);
    }

    /**
     * Rejecting a submission in review deletes its course and the contact details.
     */
    public function test_reject_in_review_deletes_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$id, , , $course] = $this->submission_in_review();

        (new submission_manager())->set_status($id, 'rejected');

        $this->assertFalse($DB->record_exists('course', ['id' => $course->id]));
        $record = $DB->get_record('local_courseupload', ['id' => $id]);
        $this->assertSame('rejected', $record->status);
        $this->assertNull($record->courseid);
        $this->assertNull($record->contactname);
    }

    /**
     * A queued restore and an approved submission lock the status; only rejected ones go back to pending.
     */
    public function test_status_changes_are_limited(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $review = $this->getDataGenerator()->create_category();
        set_config('reviewcategory', $review->id, 'local_courseupload');
        $user = $this->getDataGenerator()->create_user();
        $manager = new submission_manager();
        $id = $manager->submit($this->form_data(), $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());

        try {
            $manager->set_status($id, 'pending');
        } catch (\moodle_exception $e) {
            $this->fail('Setting a pending submission to pending changes nothing.');
        }
        $manager->queue_restore($id, (int) get_admin()->id);
        try {
            $manager->set_status($id, 'rejected');
            $this->fail('Expected the status change to be refused while queued.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_restorelocked', $e->errorcode);
        }

        $DB->update_record('local_courseupload', (object) ['id' => $id, 'status' => 'approved', 'restorestatus' => 'done']);
        try {
            $manager->set_status($id, 'rejected');
            $this->fail('Expected the status change to be refused once approved.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_restorelocked', $e->errorcode);
        }

        $DB->update_record('local_courseupload', (object) ['id' => $id, 'status' => 'review', 'restorestatus' => 'done']);
        try {
            $manager->set_status($id, 'pending');
            $this->fail('Expected a submission in review not to go back to pending.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_cannotreset', $e->errorcode);
        }
    }

    /**
     * An unknown status is refused and leaves the submission unchanged.
     */
    public function test_unknown_status_is_refused(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $manager = new submission_manager();
        $id = $manager->submit($this->form_data(), $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());

        try {
            $manager->set_status($id, 'published');
            $this->fail('Expected the unknown status to be refused.');
        } catch (\invalid_parameter_exception $e) {
            $this->assertSame('pending', $DB->get_field('local_courseupload', 'status', ['id' => $id]));
        }
    }

    /**
     * Every configured moderator address receives an email with the course title and reply-to submitter.
     */
    public function test_moderators_receive_email(): void {
        global $DB;
        $this->resetAfterTest();
        set_config('moderatoremails', 'mod1@example.org, mod2@example.org', 'local_courseupload');
        $user = $this->getDataGenerator()->create_user(['email' => 'teacher@example.org']);
        $id = (new submission_manager())->submit(
            $this->form_data(),
            $this->draft_file($user->id),
            (int) $user->id,
            $this->recording_uploader()
        );
        $submission = $DB->get_record('local_courseupload', ['id' => $id]);
        $sink = $this->redirectEmails();

        $sent = (new notifier())->notify_moderators($submission, $user);

        $this->assertTrue($sent);
        $messages = $sink->get_messages();
        $this->assertEqualsCanonicalizing(['mod1@example.org', 'mod2@example.org'], array_column($messages, 'to'));
        $this->assertStringContainsString('Fractions für Klasse 6', $messages[0]->subject);
        $this->assertStringContainsString('Reply-To: "Erika Muster" <erika.muster@example.org>', $messages[0]->header);
        $body = quoted_printable_decode($messages[0]->body);
        $this->assertStringContainsString('Gymnasium Musterstadt', $body);
        $this->assertStringContainsString('Fractions, number line, practice', $body);
    }

    /**
     * A placeholder contact address is refused before anything is uploaded.
     */
    public function test_submit_with_placeholder_email_is_refused(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $uploader = $this->recording_uploader();
        $data = $this->form_data();
        $data->contactemail = 'kursfilter_guest01@kursfilter.invalid';

        try {
            (new submission_manager())->submit($data, $this->draft_file($user->id), (int) $user->id, $uploader);
            $this->fail('Expected the placeholder address to be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_placeholderemail', $e->errorcode);
        }
        $this->assertSame([], $uploader->uploads);
        $this->assertSame(0, $DB->count_records('local_courseupload'));
    }

    /**
     * A license that requires attribution needs the consent to naming; CC0 does not.
     */
    public function test_attribution_licenses_require_name_consent(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $manager = new submission_manager();
        $data = $this->form_data();
        unset($data->namecredit);

        try {
            $manager->submit($data, $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());
            $this->fail('Expected the missing consent to be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_namecredit', $e->errorcode);
        }

        $data->license = 'public';
        $id = $manager->submit($data, $this->draft_file($user->id), (int) $user->id, $this->recording_uploader());
        $this->assertNull($DB->get_field('local_courseupload', 'namecredit', ['id' => $id]));
    }

    /**
     * Without the copyright confirmation nothing is uploaded or recorded.
     */
    public function test_submit_without_copyright_confirmation_is_refused(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $uploader = $this->recording_uploader();
        $data = $this->form_data();
        unset($data->copyright);

        try {
            (new submission_manager())->submit($data, $this->draft_file($user->id), (int) $user->id, $uploader);
            $this->fail('Expected the missing confirmation to be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_copyright', $e->errorcode);
        }
        $this->assertSame([], $uploader->uploads);
        $this->assertSame(0, $DB->count_records('local_courseupload'));
    }

    /**
     * Without configured addresses the notification reports failure.
     */
    public function test_no_moderator_address_reports_failure(): void {
        $this->resetAfterTest();
        set_config('moderatoremails', '', 'local_courseupload');
        $user = $this->getDataGenerator()->create_user();
        $sink = $this->redirectEmails();

        $sent = (new notifier())->notify_moderators((object) [
            'title' => 'T', 'subject' => 'S', 'schooltype' => 'X', 'gradelevel' => '5', 'description' => '',
            'license' => 'public', 'ncfilename' => 'f.mbz',
        ], $user);

        $this->assertFalse($sent);
        $this->assertSame(0, $sink->count());
    }
}
