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

use moodle_exception;
use stdClass;

/**
 * Restores a submission as a new course for review and publishes it on approval.
 *
 * The backup is fetched again from the moderation folder, checked again, and restored hidden and
 * without user data into the review category. Course full name and short name come from the
 * submission title. On approval the course is moved into its category and published.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_restorer {
    /**
     * Restores the submission as a hidden course into the given category, usually the review category.
     *
     * A course created before a failure is deleted again, so a failed restore leaves nothing behind.
     *
     * @param stdClass $submission Record of local_courseupload
     * @param int $userid User the restore runs as; needs the restore capabilities in the category
     * @param downloader $downloader Source of the backup file
     * @param int $categoryid Category of the new course
     * @return int Id of the new course
     * @throws moodle_exception If download, check or restore fails
     */
    public function restore(stdClass $submission, int $userid, downloader $downloader, int $categoryid): int {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        require_once($CFG->dirroot . '/course/lib.php');

        $category = \core_course_category::get($categoryid, MUST_EXIST, true);

        $archive = make_request_directory() . '/backup.mbz';
        $downloader->download($submission->ncfilename, $archive);
        (new backup_validator())->validate($archive, 0);

        $backupdir = 'local_courseupload_' . $submission->id . '_' . random_string(8);
        $backuppath = make_backup_temp_directory($backupdir);
        $courseid = 0;
        try {
            get_file_packer('application/vnd.moodle.backup')->extract_to_pathname($archive, $backuppath);
            unlink($archive);

            [$fullname, $shortname] = \restore_dbops::calculate_course_names(
                0,
                $submission->title,
                \core_text::substr($submission->title, 0, 90)
            );
            $courseid = (int) \restore_dbops::create_new_course($fullname, $shortname, $category->id);

            $controller = new \restore_controller(
                $backupdir,
                $courseid,
                \backup::INTERACTIVE_NO,
                \backup::MODE_GENERAL,
                $userid,
                \backup::TARGET_NEW_COURSE
            );
            try {
                $plan = $controller->get_plan();
                $this->set_setting($plan, 'users', false);
                if ($plan->setting_exists('users') && $plan->get_setting('users')->get_value()) {
                    // User data must never be restored from a submitted course.
                    throw new moodle_exception('error_restoreusers', 'local_courseupload');
                }
                $this->set_setting($plan, 'course_fullname', $fullname);
                $this->set_setting($plan, 'course_shortname', $shortname);
                if (!$controller->execute_precheck()) {
                    $errors = $controller->get_precheck_results()['errors'] ?? [];
                    if ($errors) {
                        throw new moodle_exception('error_restorefailed', 'local_courseupload', '', null, implode('; ', $errors));
                    }
                }
                $controller->execute_plan();
            } finally {
                $controller->destroy();
            }

            course_change_visibility($courseid, false);
            return $courseid;
        } catch (\Throwable $e) {
            if ($courseid) {
                delete_course($courseid, false);
            }
            throw $e;
        } finally {
            fulldelete($backuppath);
        }
    }

    /**
     * Publishes the reviewed course: moves it into the category and sets its visibility.
     *
     * The tags of the submission are added to the course, and the author is named in the course
     * description if the license requires it and the submitter agreed.
     *
     * @param stdClass $submission Record of local_courseupload with courseid set
     * @param int $categoryid Target category
     * @param bool $visible Whether the course is visible
     * @return void
     * @throws moodle_exception If the course cannot be moved
     */
    public function publish(stdClass $submission, int $categoryid, bool $visible): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');

        $courseid = (int) $submission->courseid;
        \core_course_category::get($categoryid, MUST_EXIST, true);
        if ((int) get_course($courseid)->category !== $categoryid && !move_courses([$courseid], $categoryid)) {
            throw new moodle_exception('error_movefailed', 'local_courseupload');
        }
        course_change_visibility($courseid, $visible);
        $this->add_attribution($courseid, $submission);
        $this->add_tags($courseid, (string) ($submission->tags ?? ''));
    }

    /**
     * Appends author and license to the course description.
     *
     * Only for licenses that require attribution and only with the submitter's consent. The line is
     * written in the site language, because the description is the same for every viewer.
     *
     * @param int $courseid Restored course
     * @param stdClass $submission Record of local_courseupload
     * @return void
     */
    private function add_attribution(int $courseid, stdClass $submission): void {
        global $CFG;
        $name = trim((string) ($submission->contactname ?? ''));
        if (!options::requires_attribution((string) $submission->license) || empty($submission->namecredit) || $name === '') {
            return;
        }
        require_once($CFG->libdir . '/licenselib.php');

        $strings = get_string_manager();
        $licensekey = options::LICENSES[$submission->license] ?? null;
        $licensename = $licensekey
            ? $strings->get_string($licensekey, 'local_courseupload', null, $CFG->lang)
            : (string) $submission->license;
        $line = $strings->get_string(
            'attribution',
            'local_courseupload',
            (object) ['name' => $name, 'license' => $licensename],
            $CFG->lang
        );

        $course = get_course($courseid);
        if (in_array((int) $course->summaryformat, [(int) FORMAT_HTML, (int) FORMAT_MOODLE], true)) {
            $license = \license_manager::get_license_by_shortname((string) $submission->license);
            $licensehtml = s($licensename);
            if ($license && !empty($license->source)) {
                $licensehtml = \html_writer::link($license->source, $licensehtml);
            }
            $html = $strings->get_string(
                'attribution',
                'local_courseupload',
                (object) ['name' => s($name), 'license' => $licensehtml],
                $CFG->lang
            );
            $paragraph = \html_writer::tag('p', $html, ['class' => 'local-courseupload-attribution']);
            $summary = trim((string) $course->summary) . $paragraph;
        } else {
            $summary = rtrim((string) $course->summary) . "\n\n" . $line;
        }
        update_course((object) ['id' => $courseid, 'summary' => $summary, 'summaryformat' => $course->summaryformat]);
    }

    /**
     * Adds the approved tags to the course, keeping tags that came with the backup.
     *
     * Does nothing if tags are disabled for courses.
     *
     * @param int $courseid Restored course
     * @param string $taglist Comma-separated tags
     * @return void
     */
    private function add_tags(int $courseid, string $taglist): void {
        if (!\core_tag_tag::is_enabled('core', 'course')) {
            return;
        }
        $context = \context_course::instance($courseid);
        foreach (options::parse_tags($taglist) as $tag) {
            \core_tag_tag::add_item_tag('core', 'course', $courseid, $context, $tag);
        }
    }

    /**
     * Sets a restore setting if the plan has it and it is not locked.
     *
     * @param \restore_plan $plan Restore plan
     * @param string $name Setting name
     * @param mixed $value New value
     * @return void
     */
    private function set_setting(\restore_plan $plan, string $name, $value): void {
        if (!$plan->setting_exists($name)) {
            return;
        }
        $setting = $plan->get_setting($name);
        if ($setting->get_status() === \base_setting::NOT_LOCKED) {
            $setting->set_value($value);
        }
    }
}
