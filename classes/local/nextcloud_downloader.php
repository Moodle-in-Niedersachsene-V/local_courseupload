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
 * Reads files from the moderation folder through the WebDAV interface of a Nextcloud account.
 *
 * The file drop share only accepts uploads, so reading needs its own account: user name and
 * app password of the account that owns (or has been shared) the moderation folder.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class nextcloud_downloader implements downloader {
    /** @var int Seconds to wait for the connection. */
    private const CONNECT_TIMEOUT = 20;

    /** @var int Seconds the whole transfer may take. */
    private const TRANSFER_TIMEOUT = 1800;

    /**
     * Constructor.
     *
     * @param string $baseurl Nextcloud base URL without trailing slash
     * @param string $username Nextcloud user name
     * @param string $apppassword App password of that user
     * @param string $folder Moderation folder as seen by that user, e.g. /Moderation/Courses
     */
    public function __construct(
        /** @var string Nextcloud base URL without trailing slash */
        private readonly string $baseurl,
        /** @var string Nextcloud user name */
        private readonly string $username,
        /** @var string App password of that user */
        private readonly string $apppassword,
        /** @var string Moderation folder as seen by that user */
        private readonly string $folder
    ) {
    }

    /**
     * Builds the downloader from the plugin settings; the server is the one of the file drop link.
     *
     * @return self
     * @throws moodle_exception If read access is not configured
     */
    public static function from_config(): self {
        $config = get_config('local_courseupload');
        if (empty($config->ncuser) || empty($config->ncapppassword)) {
            throw new moodle_exception('error_noreadaccess', 'local_courseupload');
        }
        return new self(
            drop_link::from_config()->get_base_url(),
            (string) $config->ncuser,
            (string) $config->ncapppassword,
            (string) ($config->ncfolder ?? '')
        );
    }

    /**
     * Returns the WebDAV URL of a file in the moderation folder.
     *
     * @param string $remotename File name in the moderation folder
     * @return string
     */
    public function get_file_url(string $remotename): string {
        $segments = array_filter(explode('/', $this->folder), 'strlen');
        $segments[] = $remotename;
        return $this->baseurl . '/remote.php/dav/files/' . rawurlencode($this->username) . '/' .
            implode('/', array_map('rawurlencode', $segments));
    }

    #[\Override]
    public function download(string $remotename, string $localpath): void {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $curl = new \curl();
        $curl->setopt([
            'CURLOPT_HTTPAUTH' => CURLAUTH_BASIC,
            'CURLOPT_USERPWD' => $this->username . ':' . $this->apppassword,
            'CURLOPT_CONNECTTIMEOUT' => self::CONNECT_TIMEOUT,
        ]);
        $result = $curl->download_one($this->get_file_url($remotename), null, [
            'filepath' => $localpath,
            'timeout' => self::TRANSFER_TIMEOUT,
        ]);

        [$httpcode, $errno, $blocked] = transfer_error::inspect($curl);
        if ($result !== true || $blocked || $errno !== 0 || $httpcode !== 200) {
            if (file_exists($localpath)) {
                unlink($localpath);
            }
            throw new transfer_exception('error_downloadfailed', $httpcode, $errno, $blocked);
        }
    }
}
