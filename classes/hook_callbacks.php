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

use core\hook\navigation\primary_extend;
use local_courseupload\local\submission_manager;

/**
 * Callbacks for Moodle hooks.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Adds a link to the moderation page to the primary navigation in the page header.
     *
     * Shown only to users with local/courseupload:moderate in the system context, which includes
     * site administrators. The number of submissions waiting for moderators (pending or in review)
     * is shown in the link text.
     *
     * @param primary_extend $hook The hook
     * @return void
     */
    public static function extend_primary_navigation(primary_extend $hook): void {
        global $DB;

        if (!isloggedin() || isguestuser() || !has_capability('local/courseupload:moderate', \context_system::instance())) {
            return;
        }
        $pending = $DB->count_records_select(submission_manager::TABLE, 'status IN (?, ?)', ['pending', 'review']);
        $text = $pending > 0
            ? get_string('navlinkpending', 'local_courseupload', $pending)
            : get_string('navlink', 'local_courseupload');
        $hook->get_primaryview()->add(
            $text,
            new \moodle_url('/local/courseupload/moderate.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_courseupload_moderate',
            new \pix_icon('i/checked', '')
        );
    }
}
