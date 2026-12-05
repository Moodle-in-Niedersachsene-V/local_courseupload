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
 * A failed WebDAV transfer, carrying the technical outcome for logging.
 *
 * The message names the reason in plain words; the details never contain URL or credentials.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class transfer_exception extends \moodle_exception {
    /**
     * Constructor.
     *
     * @param string $errorcode error_uploadfailed or error_downloadfailed
     * @param int $httpcode HTTP status, 0 if no response arrived
     * @param int $curlerrno cURL error number, 0 if none
     * @param bool $blocked Whether Moodle's cURL security blocked the address
     */
    public function __construct(
        string $errorcode,
        /** @var int HTTP status, 0 if no response arrived */
        public readonly int $httpcode,
        /** @var int cURL error number, 0 if none */
        public readonly int $curlerrno,
        /** @var bool Whether Moodle's cURL security blocked the address */
        public readonly bool $blocked
    ) {
        parent::__construct(
            $errorcode,
            'local_courseupload',
            '',
            get_string(
                transfer_error::reason_key($httpcode, $curlerrno, $blocked, $errorcode === 'error_downloadfailed'),
                'local_courseupload'
            ),
            transfer_error::details($httpcode, $curlerrno, $blocked)
        );
    }

    /**
     * Returns the language string key of the reason.
     *
     * @return string
     */
    public function get_reason_key(): string {
        $read = $this->errorcode === 'error_downloadfailed';
        return transfer_error::reason_key($this->httpcode, $this->curlerrno, $this->blocked, $read);
    }
}
