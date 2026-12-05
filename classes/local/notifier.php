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

use core_user;
use moodle_url;
use stdClass;

/**
 * Sends the notification email about a new submission to the moderators.
 *
 * The moderators are plain addresses from the settings, not Moodle accounts.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class notifier {
    /**
     * Notifies every configured moderator address.
     *
     * @param stdClass $submission Record of local_courseupload
     * @param stdClass $submitter User record of the submitting user
     * @return bool True if a message went to every address and at least one is configured
     */
    public function notify_moderators(stdClass $submission, stdClass $submitter): bool {
        $addresses = options::get_moderator_emails();
        if (!$addresses) {
            return false;
        }

        $licensekey = options::LICENSES[$submission->license] ?? null;
        // Contact details from the form; submissions from before build 2026101604 fall back to the account.
        $contactname = (string) ($submission->contactname ?? '') ?: fullname($submitter);
        $contactemail = (string) ($submission->contactemail ?? '') ?: $submitter->email;
        $a = (object) [
            'title' => $submission->title,
            'subject' => options::display_values($submission->subject),
            'schooltype' => options::display_values($submission->schooltype),
            'gradelevel' => options::display_values($submission->gradelevel),
            'namecredit' => !options::requires_attribution((string) $submission->license)
                ? '-'
                : get_string(empty($submission->namecredit) ? 'no' : 'yes'),
            'license' => $licensekey ? get_string($licensekey, 'local_courseupload') : $submission->license,
            'description' => (string) $submission->description,
            'filename' => $submission->ncfilename,
            'tags' => (string) ($submission->tags ?? '') ?: '-',
            'fullname' => $contactname,
            'email' => $contactemail,
            'school' => (string) ($submission->school ?? '') ?: '-',
            'account' => fullname($submitter),
            'url' => (new moodle_url('/local/courseupload/moderate.php'))->out(false),
            'site' => format_string(get_site()->fullname),
        ];
        $mailsubject = get_string('email_subject', 'local_courseupload', $a);
        $body = get_string('email_body', 'local_courseupload', $a);

        $from = core_user::get_noreply_user();
        $allsent = true;
        foreach ($addresses as $address) {
            $recipient = core_user::get_noreply_user();
            $recipient->email = $address;
            $recipient->firstname = '';
            $recipient->lastname = '';
            $recipient->mailformat = 0;
            $sent = email_to_user(
                $recipient,
                $from,
                $mailsubject,
                $body,
                '',
                '',
                '',
                true,
                $contactemail,
                $contactname
            );
            $allsent = $allsent && $sent;
        }
        return $allsent;
    }
}
