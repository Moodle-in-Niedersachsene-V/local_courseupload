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

namespace local_courseupload\admin;

use local_courseupload\local\drop_link;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');

/**
 * Admin setting for the Nextcloud file drop link.
 *
 * The link carries the share token, so it is masked like a password. Only HTTPS share links are accepted.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_dropurl extends \admin_setting_configpasswordunmask {
    #[\Override]
    public function validate($data) {
        if ($data === '') {
            return true;
        }
        try {
            drop_link::parse($data);
        } catch (\moodle_exception $e) {
            return $e->getMessage();
        }
        return true;
    }
}
