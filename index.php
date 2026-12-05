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
 * Submission page: form for a new course backup and the user's own submissions.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_courseupload\form\submission_form;
use local_courseupload\local\drop_link;
use local_courseupload\local\nextcloud_uploader;
use local_courseupload\local\notifier;
use local_courseupload\local\options;
use local_courseupload\local\submission_manager;

require_login(null, false);
$context = context_system::instance();
require_capability('local/courseupload:submit', $context);

$url = new moodle_url('/local/courseupload/index.php');
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('submitcourse', 'local_courseupload'));
$PAGE->set_heading(get_string('submitcourse', 'local_courseupload'));

if (!get_config('local_courseupload', 'enabled') || !get_config('local_courseupload', 'dropurl')) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('disabled', 'local_courseupload'), 'info');
    echo $OUTPUT->footer();
    exit;
}

// Shared pool accounts carry no personal data, so their submitters must type in their own details.
$ispooluser = options::is_pool_user($USER);
$mform = new submission_form($url, ['poolname' => $ispooluser ? fullname($USER) : '']);
if (!$ispooluser) {
    $mform->set_data([
        'contactname' => fullname($USER),
        'contactemail' => $USER->email,
        'school' => $USER->institution ?? '',
    ]);
}

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/'));
} else if ($data = $mform->get_data()) {
    require_capability('local/courseupload:submit', $context);
    $uploader = new nextcloud_uploader(drop_link::from_config());
    $id = (new submission_manager())->submit($data, $mform->get_backup_file(), (int) $USER->id, $uploader);

    $submission = $DB->get_record(submission_manager::TABLE, ['id' => $id], '*', MUST_EXIST);
    if ((new notifier())->notify_moderators($submission, $USER)) {
        redirect($url, get_string('submitted', 'local_courseupload'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    redirect($url, get_string('submittednomail', 'local_courseupload'), null, \core\output\notification::NOTIFY_WARNING);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('submitcourse', 'local_courseupload') . $OUTPUT->help_icon('submitcourse', 'local_courseupload'));
echo html_writer::tag('p', get_string('intro', 'local_courseupload', display_size(options::get_max_bytes())));
if ($ispooluser) {
    echo $OUTPUT->notification(get_string('poolaccountnotice', 'local_courseupload'), 'info', false);
}
$mform->display();

// Several people share a pool account, so its submission list would show other people's submissions.
if ($ispooluser) {
    echo $OUTPUT->footer();
    exit;
}

$own = $DB->get_records(submission_manager::TABLE, ['userid' => $USER->id], 'timecreated DESC');
echo $OUTPUT->heading(get_string('mysubmissions', 'local_courseupload') .
    $OUTPUT->help_icon('mysubmissions', 'local_courseupload'), 3);
if (!$own) {
    echo html_writer::tag('p', get_string('nosubmissions', 'local_courseupload'));
} else {
    $table = new html_table();
    $table->head = [
        get_string('date'),
        get_string('field_title', 'local_courseupload'),
        get_string('field_subject', 'local_courseupload'),
        get_string('status'),
    ];
    foreach ($own as $submission) {
        $table->data[] = [
            userdate($submission->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            s($submission->title),
            s(options::display_values($submission->subject)),
            get_string('status_' . $submission->status, 'local_courseupload'),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
