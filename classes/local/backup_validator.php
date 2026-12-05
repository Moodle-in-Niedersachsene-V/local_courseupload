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

use moodle_exception;

/**
 * Checks that a file is a Moodle course backup (.mbz) before it leaves the server.
 *
 * Moodle writes .mbz files either as ZIP or, by default, as gzip-compressed tar.
 * Both are accepted. The archive must hold moodle_backup.xml at its root, and the
 * backup type recorded there must be "course".
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class backup_validator {
    /** @var string Name of the backup descriptor in the archive root. */
    private const DESCRIPTOR = 'moodle_backup.xml';

    /** @var string Magic bytes of a ZIP file. */
    private const MAGIC_ZIP = "PK\x03\x04";

    /** @var string Magic bytes of a gzip file. */
    private const MAGIC_GZIP = "\x1f\x8b";

    /**
     * Validates the file.
     *
     * @param string $path Path of the local file
     * @param int $maxbytes Largest accepted size in bytes, 0 for no limit
     * @return void
     * @throws moodle_exception With a user-facing message naming the failed check
     */
    public function validate(string $path, int $maxbytes): void {
        if (!is_readable($path) || filesize($path) === 0) {
            throw new moodle_exception('error_emptyfile', 'local_courseupload');
        }
        if ($maxbytes > 0 && filesize($path) > $maxbytes) {
            throw new moodle_exception('error_toolarge', 'local_courseupload', '', display_size($maxbytes));
        }

        $packer = $this->get_packer($path);
        $files = $packer->list_files($path);
        $names = is_array($files) ? array_column($files, 'pathname') : [];
        if (!in_array(self::DESCRIPTOR, $names, true)) {
            throw new moodle_exception('error_nodescriptor', 'local_courseupload');
        }

        if ($this->read_backup_type($packer, $path) !== 'course') {
            throw new moodle_exception('error_notcoursebackup', 'local_courseupload');
        }
    }

    /**
     * Selects the packer by the file's magic bytes, not by its name.
     *
     * @param string $path Path of the local file
     * @return \file_packer
     * @throws moodle_exception If the file is neither ZIP nor gzip
     */
    private function get_packer(string $path): \file_packer {
        $handle = fopen($path, 'rb');
        $magic = $handle ? (string) fread($handle, 4) : '';
        if ($handle) {
            fclose($handle);
        }
        if ($magic === self::MAGIC_ZIP) {
            return get_file_packer('application/zip');
        }
        if (str_starts_with($magic, self::MAGIC_GZIP)) {
            return get_file_packer('application/x-gzip');
        }
        throw new moodle_exception('error_notarchive', 'local_courseupload');
    }

    /**
     * Extracts only the descriptor and reads the backup type from it.
     *
     * @param \file_packer $packer Packer matching the archive
     * @param string $path Path of the archive
     * @return string Backup type, empty if it cannot be read
     */
    private function read_backup_type(\file_packer $packer, string $path): string {
        $dir = make_request_directory();
        $packer->extract_to_pathname($path, $dir, [self::DESCRIPTOR]);
        $xmlpath = $dir . '/' . self::DESCRIPTOR;
        if (!is_readable($xmlpath)) {
            return '';
        }

        $previous = libxml_use_internal_errors(true);
        // LIBXML_NONET keeps the parser from fetching external resources.
        $xml = simplexml_load_file($xmlpath, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($xml === false) {
            return '';
        }
        return trim((string) ($xml->information->details->detail->type ?? ''));
    }
}
