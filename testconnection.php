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
 * Connection test for administrators: uploads a small file to the file drop and reads it back.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_courseupload\local\drop_link;
use local_courseupload\local\nextcloud_downloader;
use local_courseupload\local\nextcloud_uploader;

/**
 * Returns the message of a failed test step with its technical details, each only once.
 *
 * With developer debugging the exception message already contains the debug info.
 *
 * @param moodle_exception $e The failure
 * @return string
 */
function local_courseupload_test_message(moodle_exception $e): string {
    $message = $e->getMessage();
    if ($e->debuginfo && !str_contains($message, $e->debuginfo)) {
        $message .= ' (' . $e->debuginfo . ')';
    }
    return $message;
}

$run = optional_param('run', 0, PARAM_BOOL);

require_admin();
admin_externalpage_setup('local_courseupload_testconnection');
$url = new moodle_url('/local/courseupload/testconnection.php');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('testconnection', 'local_courseupload') .
    $OUTPUT->help_icon('testconnection', 'local_courseupload'));
echo html_writer::tag('p', get_string('testconnection_intro', 'local_courseupload'));

if ($run && data_submitted()) {
    require_sesskey();
    $remotename = '_verbindungstest_' . date('Ymd-His') . '_' . random_string(6) . '.txt';
    $content = 'local_courseupload connection test ' . userdate(time()) . "\n";
    $source = make_request_directory() . '/test.txt';
    file_put_contents($source, $content);

    $results = [];
    try {
        (new nextcloud_uploader(drop_link::from_config()))->upload($source, $remotename);
        $results[] = [get_string('testconnection_uploadok', 'local_courseupload', s($remotename)), 'success'];
        try {
            $target = make_request_directory() . '/back.txt';
            nextcloud_downloader::from_config()->download($remotename, $target);
            $same = file_get_contents($target) === $content;
            $results[] = $same
                ? [get_string('testconnection_readok', 'local_courseupload'), 'success']
                : [get_string('testconnection_readmismatch', 'local_courseupload'), 'error'];
        } catch (moodle_exception $e) {
            $message = local_courseupload_test_message($e);
            $results[] = [get_string('testconnection_readfailed', 'local_courseupload', $message), 'error'];
        }
    } catch (moodle_exception $e) {
        $message = local_courseupload_test_message($e);
        $results[] = [get_string('testconnection_uploadfailed', 'local_courseupload', $message), 'error'];
    }
    foreach ($results as [$message, $type]) {
        echo $OUTPUT->notification(s($message), $type, false);
    }
}

echo $OUTPUT->single_button(new moodle_url($url, ['run' => 1]), get_string('testconnection_run', 'local_courseupload'), 'post');
echo $OUTPUT->footer();
