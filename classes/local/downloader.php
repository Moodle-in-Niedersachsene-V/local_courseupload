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

/**
 * Port to the external storage from which approved course backups are fetched.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface downloader {
    /**
     * Downloads a file of the moderation folder to a local path.
     *
     * @param string $remotename File name in the moderation folder
     * @param string $localpath Path the file is written to
     * @return void
     * @throws \moodle_exception If the download fails
     */
    public function download(string $remotename, string $localpath): void;
}
