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
 * A Nextcloud file drop share link, split into WebDAV endpoint and share token.
 *
 * Accepts links such as https://cloud.example.org/s/AbCd1234 or
 * https://cloud.example.org/nextcloud/index.php/s/AbCd1234.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class drop_link {
    /** @var string Pattern of a share link; group 1 is the base URL, group 2 the token. */
    private const PATTERN = '#^(https://[A-Za-z0-9.\-]+(?::\d{1,5})?(?:/[A-Za-z0-9._\-~]+)*?)' .
        '(?:/index\.php)?/s/([A-Za-z0-9]{8,64})/?$#';

    /**
     * Constructor, use {@see self::parse()}.
     *
     * @param string $baseurl Nextcloud base URL without trailing slash
     * @param string $sharetoken Share token
     */
    private function __construct(
        /** @var string Nextcloud base URL without trailing slash */
        private readonly string $baseurl,
        /** @var string Share token */
        private readonly string $sharetoken
    ) {
    }

    /**
     * Parses a share link.
     *
     * @param string $url Share link as copied from Nextcloud
     * @return self
     * @throws moodle_exception If the link is not an HTTPS Nextcloud share link
     */
    public static function parse(string $url): self {
        if (!preg_match(self::PATTERN, trim($url), $matches)) {
            throw new moodle_exception('error_invaliddroplink', 'local_courseupload');
        }
        return new self($matches[1], $matches[2]);
    }

    /**
     * Reads the share link from the plugin settings.
     *
     * @return self
     * @throws moodle_exception If no valid link is configured
     */
    public static function from_config(): self {
        $url = (string) get_config('local_courseupload', 'dropurl');
        if ($url === '') {
            throw new moodle_exception('error_notconfigured', 'local_courseupload');
        }
        return self::parse($url);
    }

    /**
     * Returns the WebDAV URL of the public share endpoint (Nextcloud 29 and later).
     *
     * The share token is part of the path; no authentication header is needed.
     * The URL therefore counts as a secret and must not appear in messages.
     *
     * @param string $filename Target file name, without path
     * @return string
     */
    public function get_upload_url(string $filename): string {
        return $this->baseurl . '/public.php/dav/files/' . $this->sharetoken . '/' . rawurlencode($filename);
    }

    /**
     * Returns the legacy WebDAV URL, used with the share token as basic auth user.
     *
     * Needed for Nextcloud before version 29, which lacks the public dav endpoint.
     * Nextcloud 32.0.1 and later answer uploads there with HTTP 409.
     *
     * @param string $filename Target file name, without path
     * @return string
     */
    public function get_legacy_upload_url(string $filename): string {
        return $this->baseurl . '/public.php/webdav/' . rawurlencode($filename);
    }

    /**
     * Returns the Nextcloud base URL without trailing slash.
     *
     * @return string
     */
    public function get_base_url(): string {
        return $this->baseurl;
    }

    /**
     * Returns the share token, used as the basic auth user name.
     *
     * @return string
     */
    public function get_share_token(): string {
        return $this->sharetoken;
    }
}
