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

/**
 * Public entry point for other plugins, such as block_kursfilter, to link to the submission page.
 *
 * Usage in another plugin:
 * <code>
 * if (class_exists(\local_courseupload\submit_link::class)
 *         && ($url = \local_courseupload\submit_link::get_url())) {
 *     echo $OUTPUT->single_button($url, get_string('submitcourse', 'local_courseupload'), 'get');
 * }
 * </code>
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class submit_link {
    /**
     * Returns the submission page URL, or null if the current user should not see a button.
     *
     * Null when the feature is off, no file drop link is set, the user is a guest or lacks
     * local/courseupload:submit. The submission page checks the same conditions again.
     *
     * @return \moodle_url|null
     */
    public static function get_url(): ?\moodle_url {
        if (!get_config('local_courseupload', 'enabled') || !get_config('local_courseupload', 'dropurl')) {
            return null;
        }
        if (!isloggedin() || isguestuser()) {
            return null;
        }
        if (!has_capability('local/courseupload:submit', \context_system::instance())) {
            return null;
        }
        return new \moodle_url('/local/courseupload/index.php');
    }
}
