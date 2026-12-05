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
 * Turns the outcome of a WebDAV transfer into a reason people can act on.
 *
 * The reason never contains the URL, the share token or credentials.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class transfer_error {
    /** @var int[] HTTP codes that count as success for a WebDAV PUT. */
    public const PUT_OK = [200, 201, 204];

    /** @var int cURL error: host name not resolved. */
    private const CURL_DNS = 6;

    /** @var int cURL error: connection refused or unreachable. */
    private const CURL_CONNECT = 7;

    /** @var int cURL error: operation timed out. */
    private const CURL_TIMEOUT = 28;

    /** @var int[] cURL errors of the TLS handshake and certificate check. */
    private const CURL_TLS = [35, 51, 58, 60];

    /**
     * Returns the language string key of the reason for a failed transfer.
     *
     * @param int $httpcode HTTP status, 0 if no response arrived
     * @param int $errno cURL error number, 0 if none
     * @param bool $blocked Whether Moodle's cURL security blocked the address
     * @param bool $read Whether the transfer read from the moderation folder with the Nextcloud account
     * @return string Key below local_courseupload, starting with reason_
     */
    public static function reason_key(int $httpcode, int $errno, bool $blocked, bool $read = false): string {
        if ($blocked) {
            return 'reason_blocked';
        }
        if ($read && $errno === 0 && in_array($httpcode, [401, 403, 404], true)) {
            // Reading uses the Nextcloud account, not the file drop link, so other causes apply.
            return $httpcode === 404 ? 'reason_readnotfound' : 'reason_readdenied';
        }
        return match (true) {
            $errno === self::CURL_DNS => 'reason_dns',
            $errno === self::CURL_CONNECT => 'reason_connect',
            $errno === self::CURL_TIMEOUT => 'reason_timeout',
            in_array($errno, self::CURL_TLS, true) => 'reason_tls',
            $errno !== 0 => 'reason_network',
            $httpcode === 400 => 'reason_badrequest',
            in_array($httpcode, [401, 403], true) => 'reason_denied',
            $httpcode === 404 => 'reason_notfound',
            $httpcode === 409 => 'reason_conflict',
            $httpcode === 413 => 'reason_toolarge',
            $httpcode === 429 => 'reason_throttled',
            $httpcode === 507 => 'reason_storagefull',
            $httpcode >= 500 => 'reason_servererror',
            default => 'reason_unknown',
        };
    }

    /**
     * Builds the technical details for logs and debug output.
     *
     * @param int $httpcode HTTP status, 0 if no response arrived
     * @param int $errno cURL error number, 0 if none
     * @param bool $blocked Whether Moodle's cURL security blocked the address
     * @return string
     */
    public static function details(int $httpcode, int $errno, bool $blocked): string {
        return 'HTTP ' . $httpcode . ', cURL error ' . $errno . ($blocked ? ', blocked by Moodle cURL security' : '');
    }

    /**
     * Reads status, error number and block state from a finished request.
     *
     * Moodle's cURL class reports a blocked address with neither HTTP status nor cURL error,
     * but returns a message instead of the response.
     *
     * @param \curl $curl The cURL object after the request
     * @return array{0: int, 1: int, 2: bool} HTTP status, cURL error number, blocked
     */
    public static function inspect(\curl $curl): array {
        $info = $curl->get_info();
        $httpcode = (int) ($info['http_code'] ?? 0);
        $errno = (int) $curl->get_errno();
        $blocked = $httpcode === 0 && $errno === 0 && (string) $curl->error !== '';
        return [$httpcode, $errno, $blocked];
    }
}
