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

use local_courseupload\local\backup_validator;

/**
 * Tests for the course backup check.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(backup_validator::class)]
final class backup_validator_test extends \advanced_testcase {
    /**
     * Builds an archive with the given files.
     *
     * @param string $mimetype application/zip or application/x-gzip
     * @param array $files Archive path => content
     * @return string Path of the archive
     */
    private function make_archive(string $mimetype, array $files): string {
        $dir = make_request_directory();
        $sources = [];
        foreach ($files as $name => $content) {
            $path = $dir . '/source' . count($sources);
            file_put_contents($path, $content);
            $sources[$name] = $path;
        }
        $archive = $dir . '/backup.mbz';
        get_file_packer($mimetype)->archive_to_pathname($sources, $archive);
        return $archive;
    }

    /**
     * Returns a minimal moodle_backup.xml.
     *
     * @param string $type Backup type
     * @return string
     */
    private function descriptor(string $type): string {
        return '<?xml version="1.0" encoding="UTF-8"?><moodle_backup><information><details>' .
            '<detail backup_id="1"><type>' . $type . '</type><format>moodle2</format></detail>' .
            '</details></information></moodle_backup>';
    }

    /**
     * Course backups in both archive formats Moodle writes are accepted.
     */
    public function test_course_backup_is_accepted_as_zip_and_tgz(): void {
        $this->resetAfterTest();
        $files = ['moodle_backup.xml' => $this->descriptor('course'), 'course/course.xml' => '<course/>'];
        $validator = new backup_validator();

        foreach (['application/zip', 'application/x-gzip'] as $mimetype) {
            $archive = $this->make_archive($mimetype, $files);
            $validator->validate($archive, 0);
            $this->assertFileExists($archive, 'Validation must leave the file in place.');
        }
    }

    /**
     * A real backup created by Moodle's backup controller is accepted.
     */
    public function test_backup_from_moodle_is_accepted(): void {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_value(false);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $bc->destroy();

        $path = $file->copy_content_to_temp();
        (new backup_validator())->validate($path, 0);
        $this->assertTrue(unlink($path));
    }

    /**
     * Files that fail a check, and the error each must raise.
     *
     * @return array
     */
    public static function invalid_files_provider(): array {
        return [
            'not an archive' => ['text', 'error_notarchive'],
            'zip without descriptor' => ['zip-nodescriptor', 'error_nodescriptor'],
            'tgz without descriptor' => ['tgz-nodescriptor', 'error_nodescriptor'],
            'activity backup' => ['zip-activity', 'error_notcoursebackup'],
            'broken descriptor' => ['zip-brokenxml', 'error_notcoursebackup'],
            'empty file' => ['empty', 'error_emptyfile'],
        ];
    }

    /**
     * A file that is no course backup is refused with the matching message.
     *
     * @param string $kind Kind of test file
     * @param string $errorkey Expected language string
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_files_provider')]
    public function test_invalid_file_is_refused(string $kind, string $errorkey): void {
        $this->resetAfterTest();
        $other = ['course/course.xml' => '<course/>'];
        $path = match ($kind) {
            'text' => make_request_directory() . '/fake.mbz',
            'empty' => make_request_directory() . '/empty.mbz',
            'zip-nodescriptor' => $this->make_archive('application/zip', $other),
            'tgz-nodescriptor' => $this->make_archive('application/x-gzip', $other),
            'zip-activity' => $this->make_archive('application/zip', ['moodle_backup.xml' => $this->descriptor('activity')]),
            'zip-brokenxml' => $this->make_archive('application/zip', ['moodle_backup.xml' => '<moodle_backup><unclosed>']),
        };
        if ($kind === 'text') {
            file_put_contents($path, 'This is no backup.');
        } else if ($kind === 'empty') {
            touch($path);
        }

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string($errorkey, 'local_courseupload'));
        (new backup_validator())->validate($path, 0);
    }

    /**
     * A file above the size limit is refused before it is opened.
     */
    public function test_file_above_limit_is_refused(): void {
        $this->resetAfterTest();
        $archive = $this->make_archive('application/zip', ['moodle_backup.xml' => $this->descriptor('course')]);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_toolarge', 'local_courseupload', display_size(10)));
        (new backup_validator())->validate($archive, 10);
    }
}
