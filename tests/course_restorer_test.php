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

use local_courseupload\local\course_restorer;
use local_courseupload\local\downloader;
use local_courseupload\local\nextcloud_downloader;
use local_courseupload\task\restore_submission;

/**
 * Tests for restoring submissions for review and publishing them.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(course_restorer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(restore_submission::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(nextcloud_downloader::class)]
final class course_restorer_test extends \advanced_testcase {
    /**
     * Returns a downloader double that serves a local file, or fails.
     *
     * @param string|null $source Local file served for every name, null to fail
     * @return downloader
     */
    private function local_downloader(?string $source): downloader {
        return new class ($source) implements downloader {
            /**
             * Constructor.
             *
             * @param string|null $source Local file served for every name, null to fail
             */
            public function __construct(
                /** @var string|null Local file served for every name, null to fail */
                private readonly ?string $source
            ) {
            }

            #[\Override]
            public function download(string $remotename, string $localpath): void {
                if ($this->source === null) {
                    throw new \moodle_exception('error_downloadfailed', 'local_courseupload');
                }
                copy($this->source, $localpath);
            }
        };
    }

    /**
     * Backs up a course with a page and an enrolled student, including user data.
     *
     * @return string Path of the backup file
     */
    private function course_backup_with_users(): string {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');

        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Original name',
            'summary' => '<p>Intro</p>',
            'summaryformat' => FORMAT_HTML,
        ]);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'name' => 'Worksheet']);
        $this->getDataGenerator()->enrol_user($this->getDataGenerator()->create_user()->id, $course->id, 'student');

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            get_admin()->id
        );
        $bc->get_plan()->get_setting('users')->set_value(true);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $bc->destroy();
        $path = make_request_directory() . '/course.mbz';
        $file->copy_content_to($path);
        return $path;
    }

    /**
     * Returns a submission record targeting the given category.
     *
     * @param int $categoryid Target category
     * @param string $license Moodle license shortname
     * @return \stdClass
     */
    private function submission(int $categoryid, string $license = 'cc-sa-4.0'): \stdClass {
        return (object) [
            'id' => 7,
            'title' => 'Fractions for year 6',
            'ncfilename' => 'x.mbz',
            'categoryid' => $categoryid,
            'tags' => 'Fractions, year 6',
            'license' => $license,
            'contactname' => 'Erika <b>Muster</b>',
            'namecredit' => time(),
        ];
    }

    /**
     * The backup becomes a hidden course in the category, named after the submission, without user data.
     */
    public function test_restore_creates_hidden_course_without_users(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $backup = $this->course_backup_with_users();

        $courseid = (new course_restorer())->restore(
            $this->submission((int) $category->id),
            (int) get_admin()->id,
            $this->local_downloader($backup),
            (int) $category->id
        );

        $course = get_course($courseid);
        $this->assertEquals($category->id, $course->category);
        $this->assertSame('Fractions for year 6', $course->fullname);
        $this->assertEquals(0, $course->visible);
        $this->assertTrue($DB->record_exists('page', ['course' => $courseid, 'name' => 'Worksheet']));
        $this->assertSame(0, count_enrolled_users(\context_course::instance($courseid)));
        $this->assertStringNotContainsString('Muster', $course->summary, 'The author is named only on approval.');
        $this->assertSame([], \core_tag_tag::get_item_tags_array('core', 'course', $courseid));
    }

    /**
     * Publishing moves the course, sets visibility, names the author with license link and adds the tags.
     */
    public function test_publish_moves_course_and_adds_attribution(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $review = $this->getDataGenerator()->create_category();
        $target = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course([
            'category' => $review->id, 'visible' => 0, 'summary' => '<p>Intro</p>', 'summaryformat' => FORMAT_HTML,
        ]);
        $submission = $this->submission((int) $target->id);
        $submission->courseid = $course->id;

        (new course_restorer())->publish($submission, (int) $target->id, true);

        $published = get_course($course->id);
        $this->assertEquals($target->id, $published->category);
        $this->assertEquals(1, $published->visible);
        $this->assertStringStartsWith('<p>Intro</p>', $published->summary);
        $this->assertStringContainsString('Erika &lt;b&gt;Muster&lt;/b&gt;', $published->summary);
        $this->assertStringContainsString(get_string('license_ccbysa', 'local_courseupload'), $published->summary);
        $this->assertStringContainsString('creativecommons.org', $published->summary);
        $this->assertEqualsCanonicalizing(
            ['Fractions', 'year 6'],
            array_values(\core_tag_tag::get_item_tags_array('core', 'course', $course->id))
        );
    }

    /**
     * With CC0 no author is written into the course description.
     */
    public function test_cc0_course_gets_no_attribution(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $course = $this->getDataGenerator()->create_course(['category' => $category->id, 'summary' => 'Intro']);
        $submission = $this->submission((int) $category->id, 'public');
        $submission->courseid = $course->id;

        (new course_restorer())->publish($submission, (int) $category->id, false);

        $this->assertStringNotContainsString('Muster', (string) get_course($course->id)->summary);
        $this->assertEquals(0, get_course($course->id)->visible);
    }

    /**
     * A failed download leaves no course behind and reaches the caller.
     */
    public function test_failed_download_creates_no_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $before = $DB->count_records('course');

        try {
            (new course_restorer())->restore(
                $this->submission((int) $category->id),
                (int) get_admin()->id,
                $this->local_downloader(null),
                (int) $category->id
            );
            $this->fail('Expected the download error to reach the caller.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_downloadfailed', $e->errorcode);
        }
        $this->assertSame($before, $DB->count_records('course'));
    }

    /**
     * A file that is no course backup is refused before a course is created.
     */
    public function test_invalid_backup_creates_no_course(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $fake = make_request_directory() . '/fake.mbz';
        file_put_contents($fake, 'not a backup');
        $before = $DB->count_records('course');

        try {
            (new course_restorer())->restore(
                $this->submission((int) $category->id),
                (int) get_admin()->id,
                $this->local_downloader($fake),
                (int) $category->id
            );
            $this->fail('Expected the invalid backup to be refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame('error_notarchive', $e->errorcode);
        }
        $this->assertSame($before, $DB->count_records('course'));
    }

    /**
     * Without configured read access the task records the failure on the submission.
     */
    public function test_task_records_failure_without_read_access(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        set_config('reviewcategory', $category->id, 'local_courseupload');
        $id = $DB->insert_record('local_courseupload', (object) [
            'userid' => get_admin()->id, 'title' => 'T', 'subject' => 'S', 'schooltype' => 'X', 'gradelevel' => '6',
            'license' => 'public', 'ncfilename' => 'x.mbz', 'status' => 'pending',
            'restorestatus' => 'queued', 'timecreated' => time(), 'timemodified' => time(),
        ]);
        $task = new restore_submission();
        $task->set_userid(get_admin()->id);
        $task->set_custom_data(['submissionid' => $id]);

        $this->expectOutputRegex('/failed/');
        $task->execute();

        $record = $DB->get_record('local_courseupload', ['id' => $id]);
        $this->assertSame('failed', $record->restorestatus);
        $this->assertSame(get_string('error_noreadaccess', 'local_courseupload'), $record->restoreerror);
        $this->assertNull($record->courseid);
    }

    /**
     * The WebDAV URL is built from server, user and folder, each segment encoded.
     */
    public function test_downloader_builds_webdav_url(): void {
        $downloader = new nextcloud_downloader('https://cloud.example.org', 'mod user', 'secret', '/Moderation/Kurs Einreichung/');

        $this->assertSame(
            'https://cloud.example.org/remote.php/dav/files/mod%20user/Moderation/Kurs%20Einreichung/a%20b.mbz',
            $downloader->get_file_url('a b.mbz')
        );
    }
}
