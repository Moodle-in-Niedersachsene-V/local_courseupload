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

namespace local_courseupload\form;

/**
 * Tests for the submission form as the page uses it.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(submission_form::class)]
final class submission_form_test extends \advanced_testcase {
    /**
     * Puts a file into a new draft area of the current user.
     *
     * @param string $content File content
     * @return int Draft item id
     */
    private function draft_with(string $content): int {
        global $USER;
        $itemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $itemid,
            'filepath' => '/',
            'filename' => 'course.mbz',
        ], $content);
        return $itemid;
    }

    /**
     * Returns the content of a minimal course backup as ZIP.
     *
     * @return string
     */
    private function course_backup(): string {
        $dir = make_request_directory();
        file_put_contents($dir . '/xml', '<?xml version="1.0"?><moodle_backup><information><details>' .
            '<detail backup_id="1"><type>course</type></detail></details></information></moodle_backup>');
        get_file_packer('application/zip')->archive_to_pathname(['moodle_backup.xml' => $dir . '/xml'], $dir . '/b.mbz');
        return file_get_contents($dir . '/b.mbz');
    }

    /**
     * Submits the form with the given values.
     *
     * @param array $values Overrides of the valid default values
     * @param string $poolname Name of the shared pool account, empty for personal accounts
     * @return submission_form
     */
    private function submit_form(array $values, string $poolname = ''): submission_form {
        set_config('subjects', "Mathematics\nGerman", 'local_courseupload');
        set_config('schooltypes', 'Grammar school', 'local_courseupload');
        set_config('gradelevels', "5\n6", 'local_courseupload');
        submission_form::mock_submit($values + [
            'title' => 'Fractions',
            'subject' => ['Mathematics', 'German'],
            'schooltype' => ['Grammar school'],
            'gradelevel' => ['5', '6'],
            'description' => '',
            'license' => 'cc-4.0',
            'tags' => 'Fractions, practice',
            'contactname' => 'Erika Muster',
            'contactemail' => 'erika.muster@example.org',
            'school' => 'Gymnasium Musterstadt',
            'copyright' => 1,
            'namecredit' => 1,
        ]);
        return new submission_form(null, ['poolname' => $poolname]);
    }

    /**
     * A complete submission with a course backup is accepted and exposes the file.
     */
    public function test_valid_submission_is_accepted(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $form = $this->submit_form(['backupfile' => $this->draft_with($this->course_backup())]);

        $data = $form->get_data();
        $this->assertNotNull($data);
        $this->assertSame('cc-4.0', $data->license);
        $this->assertSame(['Mathematics', 'German'], $data->subject);
        $this->assertSame(['5', '6'], $data->gradelevel);
        $this->assertSame('Fractions,practice', $data->tags);
        $this->assertSame('Gymnasium Musterstadt', $data->school);
        $this->assertEquals(1, $data->copyright);
        $this->assertSame('course.mbz', $form->get_backup_file()->get_filename());
    }

    /**
     * A file that is no backup, a choice outside the list and a missing license are each refused.
     */
    public function test_invalid_submission_is_refused(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $form = $this->submit_form([
            'backupfile' => $this->draft_with('no backup'),
            'subject' => ['Mathematics', 'Astrology'],
            'license' => '',
        ]);

        $this->assertNull($form->get_data());
        $invalid = ['subject' => ['Mathematics', 'Astrology'], 'license' => ''];
        $errors = $form->validation($invalid + (array) $form->get_submitted_data(), []);
        $this->assertSame(get_string('error_notarchive', 'local_courseupload'), $errors['backupfile']);
        $this->assertArrayHasKey('subject', $errors);
        $this->assertArrayHasKey('licensegroup', $errors);
    }

    /**
     * Missing contact details, missing confirmation and too many tags are each refused.
     */
    public function test_contact_confirmation_and_tags_are_checked(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $values = [
            'backupfile' => $this->draft_with($this->course_backup()),
            'contactname' => ' ',
            'contactemail' => 'not-an-address',
            'school' => '',
            'copyright' => 0,
            'tags' => implode(',', range(1, 11)),
        ];

        $form = $this->submit_form($values);

        $this->assertNull($form->get_data());
        $errors = $form->validation($values + (array) $form->get_submitted_data(), []);
        $this->assertSame(get_string('error_copyright', 'local_courseupload'), $errors['copyright']);
        $this->assertSame(get_string('error_toomanytags', 'local_courseupload', 10), $errors['tags']);
        $this->assertArrayHasKey('contactname', $errors);
        $this->assertArrayHasKey('contactemail', $errors);
        $this->assertArrayHasKey('school', $errors);
        $this->assertArrayNotHasKey('backupfile', $errors);
    }

    /**
     * A pool user must replace the pool name and may not give a placeholder address.
     */
    public function test_pool_user_must_enter_own_details(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $values = [
            'backupfile' => $this->draft_with($this->course_backup()),
            'contactname' => 'kursbesucher 01',
            'contactemail' => 'kursfilter_guest01@kursfilter.invalid',
        ];

        $form = $this->submit_form($values, 'Kursbesucher 01');

        $this->assertNull($form->get_data());
        $errors = $form->validation($values + (array) $form->get_submitted_data(), []);
        $this->assertSame(get_string('error_poolname', 'local_courseupload'), $errors['contactname']);
        $this->assertSame(get_string('error_placeholderemail', 'local_courseupload'), $errors['contactemail']);
    }

    /**
     * A pool user who enters own details is accepted.
     */
    public function test_pool_user_with_own_details_is_accepted(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $form = $this->submit_form(['backupfile' => $this->draft_with($this->course_backup())], 'Kursbesucher 01');

        $data = $form->get_data();
        $this->assertNotNull($data);
        $this->assertSame('Erika Muster', $data->contactname);
    }

    /**
     * Without consent to naming, a CC BY license is refused but CC0 is accepted.
     */
    public function test_name_consent_is_required_except_for_cc0(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $values = ['backupfile' => $this->draft_with($this->course_backup()), 'namecredit' => 0];

        $form = $this->submit_form($values);
        $this->assertNull($form->get_data());
        $errors = $form->validation($values + (array) $form->get_submitted_data(), []);
        $this->assertSame(get_string('error_namecredit', 'local_courseupload'), $errors['namecredit']);

        $form = $this->submit_form(['license' => 'public'] + $values);
        $this->assertNotNull($form->get_data());
    }
}
