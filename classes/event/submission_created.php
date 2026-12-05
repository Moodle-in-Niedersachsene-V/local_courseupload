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
 * Raised when a teacher submits a course backup.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submission_created extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_courseupload';
    }

    #[\Override]
    public static function get_name() {
        return get_string('event_submissioncreated', 'local_courseupload');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '{$this->userid}' submitted the course backup with id '{$this->objectid}'.";
    }

    #[\Override]
    public function get_url() {
        return new \moodle_url('/local/courseupload/moderate.php');
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'local_courseupload', 'restore' => self::NOT_MAPPED];
    }
}
