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
 * Uploads files into a Nextcloud file drop share by WebDAV PUT.
 *
 * Uses the public dav endpoint public.php/dav/files/TOKEN/ of Nextcloud 29 and later; the legacy
 * endpoint public.php/webdav/ fails for uploads since Nextcloud 32.0.1 (HTTP 409). Nextcloud
 * versions without the new endpoint answer 404 or 405 there, and the upload is repeated on the
 * legacy endpoint with the share token as basic auth user.
 *
 * Uses Moodle's curl class, so proxy settings and the blocked hosts list apply.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class nextcloud_uploader implements uploader {
    /** @var int[] Answers of a Nextcloud that has no public dav endpoint yet. */
    private const NO_PUBLIC_DAV = [404, 405];

    /** @var int Seconds to wait for the connection. */
    private const CONNECT_TIMEOUT = 20;

    /** @var int Seconds the whole transfer may take; large backups need a generous limit. */
    private const TRANSFER_TIMEOUT = 1800;

    /**
     * Constructor.
     *
     * @param drop_link $link Target share
     */
    public function __construct(
        /** @var drop_link Target share */
        private readonly drop_link $link
    ) {
    }

    #[\Override]
    public function upload(string $localpath, string $remotename): void {
        [$httpcode, $errno, $blocked] = $this->put($this->link->get_upload_url($remotename), $localpath, false);
        if (!$blocked && $errno === 0 && in_array($httpcode, self::NO_PUBLIC_DAV, true)) {
            // Older Nextcloud without the public dav endpoint: use the legacy endpoint.
            [$httpcode, $errno, $blocked] = $this->put($this->link->get_legacy_upload_url($remotename), $localpath, true);
        }
        if ($blocked || $errno !== 0 || !in_array($httpcode, transfer_error::PUT_OK, true)) {
            throw new transfer_exception('error_uploadfailed', $httpcode, $errno, $blocked);
        }
    }

    /**
     * Sends one WebDAV PUT.
     *
     * @param string $url Target URL
     * @param string $localpath Path of the local file
     * @param bool $sharetokenauth Whether to send the share token as basic auth user (legacy endpoint)
     * @return array{0: int, 1: int, 2: bool} HTTP status, cURL error number, blocked
     */
    protected function put(string $url, string $localpath, bool $sharetokenauth): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $curl = new \curl();
        $options = [
            'CURLOPT_CONNECTTIMEOUT' => self::CONNECT_TIMEOUT,
            'CURLOPT_TIMEOUT' => self::TRANSFER_TIMEOUT,
        ];
        if ($sharetokenauth) {
            $options['CURLOPT_HTTPAUTH'] = CURLAUTH_BASIC;
            $options['CURLOPT_USERPWD'] = $this->link->get_share_token() . ':';
        }
        $curl->setopt($options);
        $curl->setHeader('X-Requested-With: XMLHttpRequest');
        // Without share token auth, false stops Moodle from sending its default "anonymous" login,
        // which Nextcloud would count as a failed login on the public dav endpoint.
        $curl->put($url, ['file' => $localpath], $sharetokenauth ? [] : ['CURLOPT_USERPWD' => false]);
        return transfer_error::inspect($curl);
    }
}
