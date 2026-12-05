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
 * Moderation page: lists submissions by status, restores them for review, approves or rejects them.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/user/lib.php');

use local_courseupload\form\approve_form;
use local_courseupload\local\options;
use local_courseupload\local\submission_manager;

$filter = optional_param('filter', 'pending', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

require_login(null, false);
$context = context_system::instance();
require_capability('local/courseupload:moderate', $context);

if (!in_array($filter, options::STATUSES, true)) {
    $filter = 'pending';
}
$url = new moodle_url('/local/courseupload/moderate.php', ['filter' => $filter]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('moderate', 'local_courseupload'));
$PAGE->set_heading(get_string('moderate', 'local_courseupload'));

if ($action === 'approve' && $id > 0) {
    $submission = $DB->get_record(submission_manager::TABLE, ['id' => $id], '*', MUST_EXIST);
    if ($submission->status !== 'review') {
        throw new moodle_exception('error_cannotapprove', 'local_courseupload');
    }
    $form = new approve_form(
        new moodle_url('/local/courseupload/moderate.php', ['filter' => $filter]),
        ['title' => $submission->title, 'courseid' => (int) $submission->courseid]
    );
    $form->set_data([
        'id' => $id,
        'action' => 'approve',
        'tags' => (string) $submission->tags,
    ]);
    if ($form->is_cancelled()) {
        redirect($url);
    } else if ($data = $form->get_data()) {
        require_capability('local/courseupload:moderate', $context);
        (new submission_manager())->approve($id, (int) $data->categoryid, (bool) $data->visible, (string) $data->tags);
        redirect(
            new moodle_url('/local/courseupload/moderate.php', ['filter' => 'approved']),
            get_string('approved', 'local_courseupload'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('action_approve', 'local_courseupload') .
        $OUTPUT->help_icon('approve', 'local_courseupload'));
    if (!options::get_target_categories()) {
        echo $OUTPUT->notification(get_string('error_nocategories', 'local_courseupload'), 'error');
    } else {
        $form->display();
    }
    echo $OUTPUT->footer();
    exit;
}

if ($action !== '' && $id > 0 && data_submitted()) {
    require_sesskey();
    require_capability('local/courseupload:moderate', $context);
    $manager = new submission_manager();
    if ($action === 'restore') {
        $manager->queue_restore($id, (int) $USER->id);
        redirect($url, get_string('restorequeued', 'local_courseupload'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $statusbyaction = ['reject' => 'rejected', 'reset' => 'pending'];
    if (!isset($statusbyaction[$action])) {
        throw new moodle_exception('invalidaction', 'local_courseupload');
    }
    $manager->set_status($id, $statusbyaction[$action]);
    redirect($url, get_string('statusupdated', 'local_courseupload'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$submissions = $DB->get_records(submission_manager::TABLE, ['status' => $filter], 'timecreated DESC');
$users = $submissions ? user_get_users_by_id(array_unique(array_column($submissions, 'userid'))) : [];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('moderate', 'local_courseupload') . $OUTPUT->help_icon('moderate', 'local_courseupload'));

$tabs = [];
foreach (options::STATUSES as $status) {
    $tabs[] = new tabobject(
        $status,
        new moodle_url('/local/courseupload/moderate.php', ['filter' => $status]),
        get_string('status_' . $status, 'local_courseupload')
    );
}
echo $OUTPUT->tabtree($tabs, $filter);

if ($filter === 'review') {
    try {
        $reviewcontext = context_coursecat::instance(options::get_review_category());
        if (!has_all_capabilities(['moodle/course:view', 'moodle/course:viewhiddencourses'], $reviewcontext)) {
            echo $OUTPUT->notification(get_string('reviewnoaccess', 'local_courseupload'), 'warning');
        }
    } catch (moodle_exception $e) {
        echo $OUTPUT->notification($e->getMessage(), 'error');
    }
}

if (!$submissions) {
    echo html_writer::tag('p', get_string('nosubmissions', 'local_courseupload'));
    echo $OUTPUT->footer();
    exit;
}

$categories = core_course_category::make_categories_list();
$courseids = array_filter(array_map('intval', array_column($submissions, 'courseid')));
$courses = $courseids ? $DB->get_records_list('course', 'id', $courseids, '', 'id') : [];

$table = new html_table();
$table->head = [
    get_string('date'),
    get_string('field_title', 'local_courseupload'),
    get_string('field_subject', 'local_courseupload'),
    get_string('field_schooltype', 'local_courseupload'),
    get_string('field_gradelevel', 'local_courseupload'),
    get_string('field_license', 'local_courseupload'),
    get_string('submitter', 'local_courseupload'),
    get_string('ncfilename', 'local_courseupload'),
    get_string('restore', 'local_courseupload'),
    get_string('actions'),
];
foreach ($submissions as $submission) {
    $user = $users[$submission->userid] ?? null;
    $licensekey = options::LICENSES[$submission->license] ?? null;
    $titlecell = html_writer::tag('strong', s($submission->title));
    if ((string) $submission->description !== '') {
        $titlecell .= html_writer::div(nl2br(s($submission->description)), 'small text-muted');
    }
    if ((string) $submission->tags !== '') {
        $badges = array_map(
            fn($tag) => html_writer::span(s($tag), 'badge bg-secondary me-1'),
            options::parse_tags($submission->tags)
        );
        $titlecell .= html_writer::div(implode('', $badges), 'mt-1');
    }
    if (!empty($submission->contactcleared)) {
        $clearedon = userdate($submission->contactcleared, get_string('strftimedatetimeshort', 'langconfig'));
        $submittercell = html_writer::div(get_string('contactclearedon', 'local_courseupload', $clearedon), 'small text-muted');
    } else if ((string) $submission->contactname !== '') {
        $submittercell = s($submission->contactname) .
            html_writer::div(s($submission->contactemail), 'small') .
            html_writer::div(s($submission->school), 'small');
        if ($user && fullname($user) !== $submission->contactname) {
            $submittercell .= html_writer::div(get_string('account', 'local_courseupload', s(fullname($user))), 'small text-muted');
        }
    } else {
        $submittercell = $user ? s(fullname($user)) . html_writer::div(s($user->email), 'small') : get_string('unknownuser');
    }
    if (options::requires_attribution((string) $submission->license)) {
        $submittercell .= html_writer::div(
            get_string(empty($submission->namecredit) ? 'namecredit_no' : 'namecredit_yes', 'local_courseupload'),
            'small'
        );
    }
    if (!empty($submission->copyrightconfirmed)) {
        $confirmedon = userdate($submission->copyrightconfirmed, get_string('strftimedatetimeshort', 'langconfig'));
        $submittercell .= html_writer::div(
            get_string('copyrightconfirmedon', 'local_courseupload', $confirmedon),
            'small text-success'
        );
    }
    $restorecell = '';
    $buttonactions = [];
    $courselink = !empty($submission->courseid) && isset($courses[$submission->courseid])
        ? html_writer::link(
            new moodle_url('/course/view.php', ['id' => $submission->courseid]),
            get_string($submission->status === 'review' ? 'restore_review' : 'restore_done', 'local_courseupload'),
            ['target' => '_blank']
        )
        : '';
    if ($submission->status === 'pending') {
        if ($submission->restorestatus === 'queued') {
            $restorecell = get_string('restore_queued', 'local_courseupload');
        } else {
            if ($submission->restorestatus === 'failed') {
                $restorecell = html_writer::div(get_string('restore_failed', 'local_courseupload'), 'text-danger') .
                    html_writer::div(s((string) $submission->restoreerror), 'small text-muted');
            } else {
                $restorecell = get_string('restore_none', 'local_courseupload');
            }
            $buttonactions = ['restore', 'reject'];
        }
    } else if ($submission->status === 'review') {
        $restorecell = $courselink ?: html_writer::div(get_string('restore_missing', 'local_courseupload'), 'text-danger');
        $buttonactions = $courselink ? ['approve', 'reject'] : ['reject'];
    } else if ($submission->status === 'approved') {
        $restorecell = html_writer::div(s($categories[$submission->categoryid] ?? ''), 'small') . $courselink;
    } else {
        $buttonactions = ['reset'];
    }
    $buttons = '';
    foreach ($buttonactions as $buttonaction) {
        $isform = $buttonaction === 'approve';
        $button = new single_button(
            new moodle_url('/local/courseupload/moderate.php', [
                'filter' => $filter,
                'action' => $buttonaction,
                'id' => $submission->id,
            ]),
            get_string('action_' . $buttonaction, 'local_courseupload'),
            $isform ? 'get' : 'post',
            in_array($buttonaction, ['approve', 'restore'], true) ? single_button::BUTTON_PRIMARY : single_button::BUTTON_SECONDARY
        );
        if ($buttonaction === 'reject') {
            $button->add_confirm_action(get_string(
                $submission->status === 'review' ? 'confirmrejectreview' : 'confirmreject',
                'local_courseupload',
                format_string($submission->title)
            ));
        }
        $buttons .= $OUTPUT->render($button);
    }
    $table->data[] = [
        userdate($submission->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        $titlecell,
        s(options::display_values($submission->subject)),
        s(options::display_values($submission->schooltype)),
        s(options::display_values($submission->gradelevel)),
        $licensekey ? get_string($licensekey, 'local_courseupload') : s($submission->license),
        $submittercell,
        html_writer::tag('code', s($submission->ncfilename)),
        $restorecell,
        $buttons,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
