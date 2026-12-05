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

namespace local_courseupload\event;

/**
 * Raised when a course backup could not be uploaded to the moderation folder.
 *
 * Lets administrators see the technical cause in the logs, also for shared pool accounts
 * that never see debug output.
 *
 * @property-read array $other {
 *      - int httpcode: HTTP status, 0 if no response arrived
 *      - int curlerrno: cURL error number, 0 if none
 *      - bool blocked: whether Moodle's cURL security blocked the address
 *      - string reason: language string key of the reason
 * }
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class upload_failed extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    #[\Override]
    public static function get_name() {
        return get_string('event_uploadfailed', 'local_courseupload');
    }

    #[\Override]
    public function get_description() {
        $details = \local_courseupload\local\transfer_error::details(
            (int) $this->other['httpcode'],
            (int) $this->other['curlerrno'],
            !empty($this->other['blocked'])
        );
        return "The upload of a course backup by the user with id '{$this->userid}' to the moderation folder failed " .
            "({$details}; reason '{$this->other['reason']}').";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/local/courseupload/index.php');
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        foreach (['httpcode', 'curlerrno', 'blocked', 'reason'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
