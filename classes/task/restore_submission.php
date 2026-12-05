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

namespace local_courseupload\task;

use local_courseupload\local\course_restorer;
use local_courseupload\local\nextcloud_downloader;
use local_courseupload\local\options;
use local_courseupload\local\submission_manager;

/**
 * Ad hoc task that restores one submission hidden into the review category; queued, not scheduled.
 *
 * Runs as the user who queued it, or as the site administrator for automatic restores. A failure
 * is recorded on the submission for the moderation page instead of letting the task retry on its
 * own; moderators restart it there.
 *
 * Custom data: submissionid (int).
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_submission extends \core\task\adhoc_task {
    #[\Override]
    public function get_name() {
        return get_string('task_restoresubmission', 'local_courseupload');
    }

    #[\Override]
    public function execute() {
        global $DB;

        $data = $this->get_custom_data();
        $submission = $DB->get_record(submission_manager::TABLE, ['id' => (int) $data->submissionid]);
        if (!$submission || $submission->status !== 'pending' || $submission->restorestatus !== 'queued') {
            mtrace('Submission ' . (int) $data->submissionid . ' is not waiting for a restore; nothing to do.');
            return;
        }

        try {
            $courseid = (new course_restorer())->restore(
                $submission,
                (int) $this->get_userid(),
                nextcloud_downloader::from_config(),
                options::get_review_category()
            );
            (new submission_manager())->mark_restored((int) $submission->id, $courseid);
            mtrace('Submission ' . $submission->id . ' restored as course ' . $courseid . '.');
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if ($e instanceof \moodle_exception && $e->debuginfo) {
                $message .= ' (' . $e->debuginfo . ')';
            }
            $DB->update_record(submission_manager::TABLE, (object) [
                'id' => $submission->id,
                'restorestatus' => 'failed',
                'restoreerror' => \core_text::substr($message, 0, 2000),
                'timemodified' => time(),
            ]);
            mtrace('Restore of submission ' . $submission->id . ' failed: ' . $message);
        }
    }
}
