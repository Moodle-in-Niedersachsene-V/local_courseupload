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

/**
 * English language strings for local_courseupload.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['account'] = 'Moodle account: {$a}';
$string['action_approve'] = 'Approve';
$string['action_approvemove'] = 'Approve and move course';
$string['action_reject'] = 'Reject';
$string['action_reset'] = 'Back to pending';
$string['action_restore'] = 'Restore for review';
$string['approve_help'] = 'The course has been restored hidden into the review category. Choose the category it is moved into, check the tags and decide whether it is visible. On approval the author is added to the course description (if the license requires it and the submitter agreed), the tags are added to the course and name, email address and school of the submitter are deleted.';
$string['approved'] = 'Submission approved. The course has been moved into its category.';
$string['attribution'] = 'Author: {$a->name} · License: {$a->license}';
$string['confirmreject'] = 'Reject the submission "{$a}"? Name, email address and school of the submitter will be deleted.';
$string['confirmrejectreview'] = 'Reject the submission "{$a}"? The course restored for review will be deleted, as will name, email address and school of the submitter.';
$string['contactclearedon'] = 'Contact details deleted on {$a}';
$string['contactheader'] = 'Contact and confirmation';
$string['copyrightconfirmedon'] = 'Copyright confirmed on {$a}';
$string['copyrightstatement'] = 'I confirm that the course contains no copyrighted material of third parties for which I do not hold the rights of use.';
$string['courseupload:moderate'] = 'Moderate course submissions';
$string['courseupload:submit'] = 'Submit course backups';
$string['default_gradelevels'] = '1
2
3
4
5
6
7
8
9
10
11
12
13';
$string['default_schooltypes'] = 'Primary school
Lower secondary school
Intermediate secondary school
Comprehensive school
Grammar school
Special needs school
Vocational school';
$string['default_subjects'] = 'Art
Biology
Chemistry
Computer science
English
French
Geography
German
History
Latin
Mathematics
Music
Physical education
Physics
Politics
Religious education
Spanish
Other';
$string['disabled'] = 'Course submission is currently not available on this site.';
$string['email_body'] = 'A new course was submitted on {$a->site} and is waiting for moderation.

Title: {$a->title}
Subject: {$a->subject}
Type of school: {$a->schooltype}
Grade level: {$a->gradelevel}
License: {$a->license}
Suggested tags: {$a->tags}

Submitted by: {$a->fullname} ({$a->email})
School: {$a->school}
Moodle account: {$a->account}
Copyright confirmed: yes
Naming as author agreed: {$a->namecredit}

Description:
{$a->description}

File in the Nextcloud moderation folder: {$a->filename}

Moderation overview: {$a->url}';
$string['email_subject'] = 'New course submission: {$a->title}';
$string['error_cannotapprove'] = 'This submission cannot be approved in its current state.';
$string['error_cannotreset'] = 'Only rejected submissions can be set back to pending.';
$string['error_cannotrestore'] = 'This submission cannot be restored in its current state.';
$string['error_copyright'] = 'Please confirm that the course contains no copyrighted material of third parties without rights of use.';
$string['error_coursemissing'] = 'The course restored for review no longer exists. Reject the submission and set it back to pending to restore it again.';
$string['error_downloadfailed'] = 'The course backup could not be fetched from the Nextcloud moderation folder. Reason: {$a}';
$string['error_emptyfile'] = 'The uploaded file is empty or cannot be read.';
$string['error_invalidcategory'] = 'Please choose one of the offered course categories.';
$string['error_invaliddroplink'] = 'This is not a valid Nextcloud share link. Expected format: https://cloud.example.org/s/TOKEN';
$string['error_invalidemail'] = 'Invalid email address: {$a}';
$string['error_invalidtags'] = 'The tags are not valid.';
$string['error_movefailed'] = 'The course could not be moved into the chosen category.';
$string['error_namecredit'] = 'With this license the author must be named. Please agree to your name being shown in the course description, or choose CC0.';
$string['error_nocategories'] = 'No course category is available. Check the setting "Parent category for restored courses" and your permissions to create and restore courses there.';
$string['error_nodescriptor'] = 'The archive contains no moodle_backup.xml and is therefore no Moodle backup.';
$string['error_noreadaccess'] = 'No Nextcloud read access is configured for restoring courses.';
$string['error_noreviewcategory'] = 'No course category for review is set. Choose one in the plugin settings under "Course category for review".';
$string['error_notarchive'] = 'The file is not a Moodle backup (.mbz). Please create a course backup in Moodle and upload that file.';
$string['error_notconfigured'] = 'No Nextcloud file drop link is configured.';
$string['error_notcoursebackup'] = 'The file is a Moodle backup, but not of a whole course. Please back up the whole course.';
$string['error_placeholderemail'] = 'Please enter your own email address. This address cannot receive mail.';
$string['error_poolname'] = 'Please enter your own name, not the name of the shared account.';
$string['error_restorefailed'] = 'The course could not be restored.';
$string['error_restorelocked'] = 'The course of this submission is being restored or has been approved; the status can no longer be changed.';
$string['error_restoreusers'] = 'The restore would include user data, which is not allowed for submitted courses.';
$string['error_tagtoolong'] = 'Each tag may have at most {$a} characters.';
$string['error_tempcopy'] = 'The uploaded file could not be prepared for checking. Please try again.';
$string['error_toolarge'] = 'The file is larger than the permitted maximum of {$a}.';
$string['error_toomanytags'] = 'At most {$a} tags are allowed.';
$string['error_uploadfailed'] = 'The course could not be passed on to the moderation folder. Reason: {$a}';
$string['event_submissioncreated'] = 'Course backup submitted';
$string['event_submissionstatusupdated'] = 'Course submission status changed';
$string['event_uploadfailed'] = 'Upload of a course backup failed';
$string['field_approvetags'] = 'Tags';
$string['field_approvetags_help'] = 'Tags suggested by the submitter. Correct or complete them; on restore they are added to the course and can be used for searching, for example in the course filter.';
$string['field_backupfile'] = 'Course backup (.mbz)';
$string['field_backupfile_help'] = 'Back up your course in Moodle (course menu "More" > "Course reuse" > "Backup"), download the .mbz file and upload it here. Only backups of a whole course are accepted. Include no user data in the backup.';
$string['field_category'] = 'Course category';
$string['field_category_help'] = 'The category the course is restored into. Offered are the parent category set by the administrator and all categories below it in which you may create and restore courses.';
$string['field_contactemail'] = 'Email address';
$string['field_contactemail_help'] = 'The moderation team replies to this address with questions about the submission. For personal accounts the account address is filled in; you may change it. Shared pool accounts must enter their own address.';
$string['field_contactname'] = 'Name';
$string['field_contactname_help'] = 'Your name as it should be known to the moderation team.';
$string['field_copyright'] = 'Copyright';
$string['field_copyright_help'] = 'Images, texts, videos, worksheets and other material by other people may only be included if they are under a free license or you have permission to use them. Your own material is fine; you release it under the license chosen above.';
$string['field_description'] = 'Short description';
$string['field_description_help'] = 'Describe in a few sentences what the course covers and how it can be used in class. The text appears in the moderation overview.';
$string['field_gradelevel'] = 'Grade levels';
$string['field_gradelevel_help'] = 'The grade levels the course is intended for. Several can be chosen.';
$string['field_license'] = 'License';
$string['field_license_help'] = 'The Creative Commons license under which you release the course. CC0: no conditions. CC BY: name the author. CC BY-SA: name the author and share adaptations under the same license. CC BY-NC: name the author, no commercial use. Only submit material you hold the rights to.';
$string['field_namecredit'] = 'Naming of the author';
$string['field_namecredit_help'] = 'CC BY, CC BY-SA and CC BY-NC require naming the author. After approval your name is added to the course description together with the license, for example "Author: Erika Muster · License: CC BY-SA". Your email address and school are not published and are deleted once the course is published. With CC0 no name is published.';
$string['field_school'] = 'School';
$string['field_school_help'] = 'The school you work at.';
$string['field_schooltype'] = 'Types of school';
$string['field_schooltype_help'] = 'The types of school the course is designed for. Several can be chosen.';
$string['field_subject'] = 'Subjects';
$string['field_subject_help'] = 'The school subjects the course belongs to. Several can be chosen.';
$string['field_tags'] = 'Suggested tags';
$string['field_tags_help'] = 'Keywords that help to find the course, separated by commas, for example: fractions, number line, practice. The moderation team checks the suggestions. At most 10 tags with 50 characters each.';
$string['field_title'] = 'Course title';
$string['field_title_help'] = 'The title under which the course will be offered on the Material-Hub.';
$string['field_visible'] = 'Course visible';
$string['field_visible_help'] = 'If ticked, the restored course is visible to users straight away. Otherwise it stays hidden until a moderator shows it.';
$string['intro'] = 'Submit a finished Moodle course as a backup file. The moderation team checks it before it is published. Maximum file size: {$a}.';
$string['invalidaction'] = 'Unknown action.';
$string['license_cc0'] = 'CC0 (public domain)';
$string['license_ccby'] = 'CC BY';
$string['license_ccbync'] = 'CC BY-NC';
$string['license_ccbysa'] = 'CC BY-SA';
$string['moderate'] = 'Moderate course submissions';
$string['moderate_help'] = 'New submissions are restored hidden into the review category, automatically or with "Restore for review". Open the course with "View course" and check it in Moodle. "Approve" moves it into the chosen category, sets its visibility and adds the author and the tags. "Reject" deletes the course. Name, email address and school of the submitter are deleted on approval or rejection.';
$string['mysubmissions'] = 'My submissions';
$string['mysubmissions_help'] = 'Your submitted courses and their moderation status: pending (not yet checked), in review, approved or rejected.';
$string['namecredit_no'] = 'Naming of the author: not agreed';
$string['namecredit_yes'] = 'Naming of the author: agreed';
$string['namecreditstatement'] = 'I agree that my name is shown as author, together with the license, in the description of the published course.';
$string['navlink'] = 'Course submissions';
$string['navlinkpending'] = 'Course submissions ({$a})';
$string['ncfilename'] = 'File name';
$string['nosubmissions'] = 'No submissions.';
$string['pluginname'] = 'Course submission';
$string['poolaccountnotice'] = 'You are logged in with a shared account. Please enter your own name, email address and school under "Contact and confirmation" so that the moderation team can reach you.';
$string['privacy:metadata:moderatoremail'] = 'The moderators are informed about each submission by email.';
$string['privacy:metadata:moderatoremail:email'] = 'Email address given by the submitter, used as reply-to address.';
$string['privacy:metadata:moderatoremail:fullname'] = 'Name given by the submitter and full name of the Moodle account.';
$string['privacy:metadata:moderatoremail:school'] = 'School given by the submitter.';
$string['privacy:metadata:moderatoremail:title'] = 'Title and details of the submitted course.';
$string['privacy:metadata:nextcloud'] = 'The course backup is uploaded to a Nextcloud moderation folder. The plugin can only upload there; files have to be deleted in Nextcloud.';
$string['privacy:metadata:nextcloud:backupfile'] = 'The course backup file, which may contain the name of the author.';
$string['privacy:metadata:nextcloud:ncfilename'] = 'The file name, derived from the course title.';
$string['privacy:metadata:table'] = 'Course submissions with their moderation status.';
$string['privacy:metadata:table:contactcleared'] = 'Time name, email address and school were deleted.';
$string['privacy:metadata:table:contactemail'] = 'Email address given by the submitter. It is deleted after the course is published or the submission rejected.';
$string['privacy:metadata:table:contactname'] = 'Name given by the submitter. It is deleted after the course is published or the submission rejected; with consent it is shown as author in the description of the published course.';
$string['privacy:metadata:table:copyrightconfirmed'] = 'Time the submitter confirmed the copyright statement.';
$string['privacy:metadata:table:description'] = 'Short description of the course.';
$string['privacy:metadata:table:gradelevel'] = 'Grade level of the course.';
$string['privacy:metadata:table:license'] = 'License chosen by the user.';
$string['privacy:metadata:table:namecredit'] = 'Time the submitter agreed to be named as author in the course description.';
$string['privacy:metadata:table:ncfilename'] = 'File name in the Nextcloud moderation folder.';
$string['privacy:metadata:table:school'] = 'School given by the submitter. It is deleted after the course is published or the submission rejected.';
$string['privacy:metadata:table:schooltype'] = 'Type of school of the course.';
$string['privacy:metadata:table:status'] = 'Moderation status.';
$string['privacy:metadata:table:subject'] = 'Subject of the course.';
$string['privacy:metadata:table:tags'] = 'Suggested and approved tags of the course.';
$string['privacy:metadata:table:timecreated'] = 'Time of submission.';
$string['privacy:metadata:table:timemodified'] = 'Time of the last status change.';
$string['privacy:metadata:table:title'] = 'Course title.';
$string['privacy:metadata:table:userid'] = 'The submitting user.';
$string['reason_badrequest'] = 'Nextcloud rejected the upload. The share may be a "file request" that asks for the uploader\'s name; Moodle needs a share with custom permissions that only allow uploading. Please inform the site administrator.';
$string['reason_blocked'] = 'Moodle blocks connections to the Nextcloud server (Site administration › General › Security › HTTP security, "cURL blocked hosts list"). Please inform the site administrator.';
$string['reason_conflict'] = 'Nextcloud could not store the file in the target folder (HTTP 409). The folder may have been moved or deleted, or the share may be a "file request". Please inform the site administrator.';
$string['reason_connect'] = 'The Nextcloud server cannot be reached. Please try again later.';
$string['reason_denied'] = 'Nextcloud refused access. The file drop link may be invalid, expired or password protected. Please inform the site administrator.';
$string['reason_dns'] = 'The address of the Nextcloud server cannot be resolved. Please inform the site administrator.';
$string['reason_network'] = 'Network error while connecting to Nextcloud. Please try again later.';
$string['reason_notfound'] = 'The share or folder no longer exists in Nextcloud. Please inform the site administrator.';
$string['reason_readdenied'] = 'Nextcloud refused the login of the account for reading (HTTP 401/403). Check the settings "Nextcloud user for reading" (account name, not display name or email) and "Nextcloud app password". The app password must have been created while logged in with that account name; one created after logging in with the email address only works with the email address.';
$string['reason_readnotfound'] = 'The file was not found with the account for reading (HTTP 404). Check the setting "Moderation folder": it must be the path of the file drop folder as seen by that account.';
$string['reason_servererror'] = 'The Nextcloud server reported an error. Please try again later.';
$string['reason_storagefull'] = 'The storage space of the Nextcloud moderation folder is full. Please inform the site administrator.';
$string['reason_throttled'] = 'Nextcloud is temporarily refusing requests because there were too many. Please try again in a few minutes.';
$string['reason_timeout'] = 'The transfer took too long and was cancelled. Please try again later or with a smaller backup.';
$string['reason_tls'] = 'The secure connection to Nextcloud failed (certificate). Please inform the site administrator.';
$string['reason_toolarge'] = 'The file is too large for the Nextcloud server or the web server in front of it. Please create a smaller backup, for example without large videos, or inform the site administrator.';
$string['reason_unknown'] = 'Unexpected answer from Nextcloud. Please inform the site administrator.';
$string['restore'] = 'Course';
$string['restore_done'] = 'Open course';
$string['restore_failed'] = 'Restore failed';
$string['restore_missing'] = 'The course for review no longer exists';
$string['restore_none'] = 'Not restored yet';
$string['restore_queued'] = 'Restore queued';
$string['restore_review'] = 'View course';
$string['restorequeued'] = 'The course will be restored into the review category with the next cron run.';
$string['reviewcourse'] = 'Course for review';
$string['reviewcourse_help'] = 'The submitted course, restored hidden into the review category. It opens in a new tab. Changes you make there are kept when the course is approved.';
$string['reviewnoaccess'] = 'You cannot open the hidden courses in the review category. Give the moderation role moodle/course:view and moodle/course:viewhiddencourses there, for example by assigning the role manager in that category.';
$string['setting_autorestore'] = 'Restore new submissions for review automatically';
$string['setting_autorestore_desc'] = 'Each new submission is restored hidden into the review category with the next cron run, as the site administrator. If disabled, moderators start the restore with "Restore for review". Needs the Nextcloud account for reading below.';
$string['setting_dropurl'] = 'Nextcloud file drop link';
$string['setting_dropurl_desc'] = 'Share link of a Nextcloud folder that only allows uploading, for example https://cloud.example.org/s/AbCd1234. In Nextcloud choose "Custom permissions" for the link and allow only uploading (create), without password and without "file request": a file request asks every uploader for a name, which Moodle cannot answer. The link is used as upload credential and is masked like a password. Check it with "Test Nextcloud connection".';
$string['setting_enabled'] = 'Enable course submission';
$string['setting_enabled_desc'] = 'If disabled, the submission page shows a notice and other plugins hide their submission button.';
$string['setting_gradelevels'] = 'Grade levels';
$string['setting_list_desc'] = 'One entry per line. The entries are offered as choices in the submission form.';
$string['setting_maxsizemb'] = 'Maximum file size (MB)';
$string['setting_maxsizemb_desc'] = 'Largest accepted backup file. The PHP limits upload_max_filesize and post_max_size and the site limit apply additionally, as does the upload limit of the Nextcloud server.';
$string['setting_moderatoremails'] = 'Moderator email addresses';
$string['setting_moderatoremails_desc'] = 'Comma-separated. Each address receives an email for every new submission.';
$string['setting_ncapppassword'] = 'Nextcloud app password';
$string['setting_ncapppassword_desc'] = 'App password of that account (Nextcloud: Personal settings > Security > Devices & sessions). Log in to Nextcloud with the account name, not the email address, before creating it. Do not use the account password.';
$string['setting_ncfolder'] = 'Moderation folder';
$string['setting_ncfolder_desc'] = 'Folder of the file drop as this account sees it in Nextcloud Files, for example Moderation/Course submissions. Leave empty if the files land in the root folder of the account. If the file drop link belongs to another account, share the folder with this account and enter the name it has here.';
$string['setting_ncuser'] = 'Nextcloud user for reading';
$string['setting_ncuser_desc'] = 'Account name (not the email address) of the Nextcloud account that owns the moderation folder or has it shared. The file drop link only allows uploads, so restoring needs this account. The server is taken from the file drop link.';
$string['setting_parentcategory'] = 'Parent category for approved courses';
$string['setting_parentcategory_desc'] = 'On approval, moderators choose the target category from this category and all categories below it, for example "Courses". The review category is never offered.';
$string['setting_pooldomains'] = 'Email domains of pool accounts';
$string['setting_pooldomains_desc'] = 'Comma-separated. Accounts with an email address in one of these domains are treated as shared pool accounts: their name and email address are not filled into the form, and addresses in these domains are not accepted as contact address. Addresses ending in .invalid always count as placeholders.';
$string['setting_restoreheading'] = 'Restore, review and approval';
$string['setting_restoreheading_desc'] = 'Submissions are fetched from the moderation folder and restored hidden and without user data into the review category. Moderators look at the course there; approval moves it into its category, rejection deletes it.';
$string['setting_reviewcategory'] = 'Course category for review';
$string['setting_reviewcategory_desc'] = 'Submitted courses are restored hidden into this category, for example "Administration / Restore". It should not be visible to teachers. Moderators need moodle/course:view and moodle/course:viewhiddencourses here.';
$string['setting_schooltypes'] = 'Types of school';
$string['setting_subjects'] = 'Subjects';
$string['status_approved'] = 'Approved';
$string['status_pending'] = 'Pending';
$string['status_rejected'] = 'Rejected';
$string['status_review'] = 'In review';
$string['statusupdated'] = 'Status updated.';
$string['submitcourse'] = 'Submit a course';
$string['submitcourse_help'] = 'Teachers can submit finished Moodle courses here. The backup file is checked, passed on to the moderation team and published on the Material-Hub after approval.';
$string['submitted'] = 'Thank you, your course has been submitted. The moderation team has been notified.';
$string['submittednomail'] = 'Your course has been submitted, but the moderation team could not be notified by email. Please inform the site administrator.';
$string['submitter'] = 'Submitted by';
$string['task_restoresubmission'] = 'Restore a course submission for review';
$string['testconnection'] = 'Test Nextcloud connection';
$string['testconnection_help'] = 'Uploads a small text file through the file drop link into the moderation folder and, if read access is configured, reads it back with the Nextcloud account. The test file stays in the moderation folder and can be deleted there.';
$string['testconnection_intro'] = 'Checks the file drop link and the read access for restoring with the current settings.';
$string['testconnection_readfailed'] = 'Reading back with the Nextcloud account failed: {$a}';
$string['testconnection_readmismatch'] = 'The file read back differs from the uploaded file. Check the moderation folder setting.';
$string['testconnection_readok'] = 'Reading back with the Nextcloud account works.';
$string['testconnection_run'] = 'Run test';
$string['testconnection_uploadfailed'] = 'Upload failed: {$a}';
$string['testconnection_uploadok'] = 'Upload works. Test file: {$a}';
