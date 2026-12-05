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

namespace local_courseupload\local;

use core_text;
use local_courseupload\event\submission_created;
use local_courseupload\event\submission_status_updated;
use local_courseupload\event\upload_failed;
use moodle_exception;
use stdClass;
use stored_file;

/**
 * Creates submissions and changes their moderation status.
 *
 * Flow: pending (submitted) → restore into the review category → review → approved (course moved
 * into its category and published) or rejected (review course deleted).
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class submission_manager {
    /** @var string Database table. */
    public const TABLE = 'local_courseupload';

    /**
     * Uploads the backup and records the submission as pending.
     *
     * The upload comes first: if it fails, no record is written and the error reaches the caller.
     *
     * @param stdClass $data Validated form data (title, subject, schooltype, gradelevel as arrays or strings,
     *     description, license, tags, contactname, contactemail, school, copyright, namecredit)
     * @param stored_file $file The course backup
     * @param int $userid Submitting user
     * @param uploader $uploader Storage that receives the backup file
     * @return int Id of the new submission
     * @throws moodle_exception If the upload fails
     */
    public function submit(stdClass $data, stored_file $file, int $userid, uploader $uploader): int {
        global $DB;

        if (empty($data->copyright)) {
            throw new moodle_exception('error_copyright', 'local_courseupload');
        }
        if (options::requires_attribution((string) $data->license) && empty($data->namecredit)) {
            throw new moodle_exception('error_namecredit', 'local_courseupload');
        }
        if (options::is_placeholder_email(trim((string) $data->contactemail))) {
            throw new moodle_exception('error_placeholderemail', 'local_courseupload');
        }
        $now = time();
        $ncfilename = $this->build_filename((string) $data->title);
        $temppath = $file->copy_content_to_temp('local_courseupload', 'upload_');
        if ($temppath === false) {
            throw new moodle_exception('error_tempcopy', 'local_courseupload');
        }
        try {
            $uploader->upload($temppath, $ncfilename);
        } catch (transfer_exception $e) {
            upload_failed::create([
                'context' => \context_system::instance(),
                'userid' => $userid,
                'other' => [
                    'httpcode' => $e->httpcode,
                    'curlerrno' => $e->curlerrno,
                    'blocked' => $e->blocked,
                    'reason' => $e->get_reason_key(),
                ],
            ])->trigger();
            throw $e;
        } finally {
            if (file_exists($temppath)) {
                unlink($temppath);
            }
        }

        $record = (object) [
            'userid' => $userid,
            'title' => trim((string) $data->title),
            'subject' => options::join_values($data->subject),
            'schooltype' => options::join_values($data->schooltype),
            'gradelevel' => options::join_values($data->gradelevel),
            'description' => trim((string) ($data->description ?? '')),
            'license' => (string) $data->license,
            'tags' => implode(', ', options::parse_tags((string) ($data->tags ?? ''))),
            'contactname' => trim((string) $data->contactname),
            'contactemail' => trim((string) $data->contactemail),
            'school' => trim((string) $data->school),
            'copyrightconfirmed' => $now,
            'namecredit' => options::requires_attribution((string) $data->license) ? $now : null,
            'ncfilename' => $ncfilename,
            'status' => 'pending',
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $record->id = $DB->insert_record(self::TABLE, $record);
        if (options::is_autorestore_enabled()) {
            // Runs as the site administrator: submitters may lack the restore capabilities.
            $this->queue_restore((int) $record->id, (int) get_admin()->id);
        }

        submission_created::create([
            'objectid' => $record->id,
            'context' => \context_system::instance(),
            'userid' => $userid,
        ])->trigger();

        return (int) $record->id;
    }

    /**
     * Queues the restore of a pending submission into the review category.
     *
     * Also restarts a restore that failed earlier. The course is restored hidden, so that
     * moderators can look at it in Moodle before deciding.
     *
     * @param int $id Submission id
     * @param int $userid User the restore runs as; needs the restore capabilities in the review category
     * @return void
     * @throws moodle_exception If the submission is not waiting for a restore or no review category is set
     */
    public function queue_restore(int $id, int $userid): void {
        global $DB;

        options::get_review_category();
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        if ($record->status !== 'pending' || !in_array($record->restorestatus, [null, 'failed'], true)) {
            throw new moodle_exception('error_cannotrestore', 'local_courseupload');
        }
        $DB->update_record(self::TABLE, (object) [
            'id' => $id,
            'restorestatus' => 'queued',
            'restoreerror' => null,
            'timemodified' => time(),
        ]);

        $task = new \local_courseupload\task\restore_submission();
        $task->set_userid($userid);
        $task->set_custom_data(['submissionid' => $id]);
        \core\task\manager::queue_adhoc_task($task);
    }

    /**
     * Records the restore into the review category; the submission is then in review.
     *
     * The contact details stay until the decision, because the name is written into the
     * course description only on approval.
     *
     * @param int $id Submission id
     * @param int $courseid Restored course in the review category
     * @return void
     */
    public function mark_restored(int $id, int $courseid): void {
        global $DB;
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $DB->update_record(self::TABLE, (object) [
            'id' => $id,
            'status' => 'review',
            'restorestatus' => 'done',
            'courseid' => $courseid,
            'restoreerror' => null,
            'timemodified' => time(),
        ]);
        $this->trigger_status_event($id, (int) $record->userid, 'review');
    }

    /**
     * Approves a submission in review: moves its course into the chosen category and publishes it.
     *
     * Sets the visibility, names the author in the course description if the license requires
     * it and the submitter agreed, adds the tags and then deletes the contact details. The
     * category must be one of {@see options::get_target_categories()} for the current user.
     *
     * @param int $id Submission id
     * @param int $categoryid Target course category
     * @param bool $visible Whether the course is visible
     * @param string|null $tags Final comma-separated course tags; null keeps the submitted ones
     * @return void
     * @throws moodle_exception If the category or tags are not allowed, the submission is not in review
     *     or its course no longer exists
     */
    public function approve(int $id, int $categoryid, bool $visible, ?string $tags = null): void {
        global $DB;

        if (!array_key_exists($categoryid, options::get_target_categories())) {
            throw new moodle_exception('error_invalidcategory', 'local_courseupload');
        }
        if ($tags !== null && ($tagerror = options::validate_tags($tags)) !== null) {
            throw new moodle_exception('error_invalidtags', 'local_courseupload', '', null, $tagerror);
        }
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        if ($record->status !== 'review') {
            throw new moodle_exception('error_cannotapprove', 'local_courseupload');
        }
        if (empty($record->courseid) || !$DB->record_exists('course', ['id' => $record->courseid])) {
            throw new moodle_exception('error_coursemissing', 'local_courseupload');
        }
        if ($tags !== null) {
            $record->tags = implode(', ', options::parse_tags($tags));
        }

        $transaction = $DB->start_delegated_transaction();
        (new course_restorer())->publish($record, $categoryid, $visible);
        $DB->update_record(self::TABLE, (object) ([
            'id' => $id,
            'status' => 'approved',
            'categoryid' => $categoryid,
            'tags' => $record->tags,
            'timemodified' => time(),
        ] + self::cleared_contact()));
        $transaction->allow_commit();
        $this->trigger_status_event($id, (int) $record->userid, 'approved');
    }

    /**
     * Rejects a submission or sets a rejected one back to pending.
     *
     * Rejecting deletes the course restored for review and the name, email address and school of
     * the submitter. Approval goes through {@see self::approve()}. A submission whose restore is
     * queued or that has been approved cannot be changed here.
     *
     * @param int $id Submission id
     * @param string $status rejected, or pending for a rejected submission
     * @return void
     * @throws moodle_exception If the status is not allowed or the submission does not exist
     */
    public function set_status(int $id, string $status): void {
        global $CFG, $DB;

        if (!in_array($status, ['pending', 'rejected'], true)) {
            throw new \invalid_parameter_exception('Status not settable here: ' . $status);
        }
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        if ($record->restorestatus === 'queued' || $record->status === 'approved') {
            throw new moodle_exception('error_restorelocked', 'local_courseupload');
        }
        if ($record->status === $status) {
            return;
        }
        if ($status === 'pending' && $record->status !== 'rejected') {
            throw new moodle_exception('error_cannotreset', 'local_courseupload');
        }
        $reviewcourse = $record->status === 'review' && !empty($record->courseid)
            && $DB->record_exists('course', ['id' => $record->courseid]);
        if ($status === 'rejected' && $reviewcourse) {
            require_once($CFG->dirroot . '/course/lib.php');
            delete_course((int) $record->courseid, false);
        }
        $update = (object) [
            'id' => $id,
            'status' => $status,
            'categoryid' => null,
            'courseid' => null,
            'restorestatus' => null,
            'restoreerror' => null,
            'timemodified' => time(),
        ];
        if ($status === 'rejected') {
            // A rejected submission needs no contact any more.
            $update = (object) ((array) $update + self::cleared_contact());
        }
        $DB->update_record(self::TABLE, $update);
        $this->trigger_status_event($id, (int) $record->userid, $status);
    }

    /**
     * Returns the field values that delete name, email address and school.
     *
     * @return array
     */
    private static function cleared_contact(): array {
        return [
            'contactname' => null,
            'contactemail' => null,
            'school' => null,
            'contactcleared' => time(),
        ];
    }

    /**
     * Raises the status event for a submission.
     *
     * @param int $id Submission id
     * @param int $submitterid Submitting user
     * @param string $status New status
     * @return void
     */
    private function trigger_status_event(int $id, int $submitterid, string $status): void {
        submission_status_updated::create([
            'objectid' => $id,
            'context' => \context_system::instance(),
            'relateduserid' => $submitterid,
            'other' => ['status' => $status],
        ])->trigger();
    }

    /**
     * Builds a unique, ASCII-only file name for the moderation folder.
     *
     * @param string $title Course title
     * @return string
     */
    private function build_filename(string $title): string {
        $slug = core_text::strtolower(core_text::specialtoascii($title));
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
        $slug = substr($slug, 0, 60) ?: 'course';
        return date('Ymd-His') . '_' . random_string(8) . '_' . $slug . '.mbz';
    }
}
