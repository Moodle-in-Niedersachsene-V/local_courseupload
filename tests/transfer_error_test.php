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

use local_courseupload\local\drop_link;
use local_courseupload\local\nextcloud_uploader;
use local_courseupload\local\transfer_error;
use local_courseupload\local\transfer_exception;

/**
 * Tests for explaining failed WebDAV transfers.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(transfer_error::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(transfer_exception::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(nextcloud_uploader::class)]
final class transfer_error_test extends \advanced_testcase {
    /**
     * Transfer outcomes and the reason each must yield.
     *
     * @return array
     */
    public static function outcomes_provider(): array {
        return [
            'blocked by Moodle' => [0, 0, true, 'reason_blocked'],
            'dns' => [0, 6, false, 'reason_dns'],
            'refused' => [0, 7, false, 'reason_connect'],
            'timeout' => [0, 28, false, 'reason_timeout'],
            'certificate' => [0, 60, false, 'reason_tls'],
            'other network' => [0, 56, false, 'reason_network'],
            'bad request' => [400, 0, false, 'reason_badrequest'],
            'unauthorised' => [401, 0, false, 'reason_denied'],
            'forbidden' => [403, 0, false, 'reason_denied'],
            'gone' => [404, 0, false, 'reason_notfound'],
            'conflict' => [409, 0, false, 'reason_conflict'],
            'too large' => [413, 0, false, 'reason_toolarge'],
            'throttled' => [429, 0, false, 'reason_throttled'],
            'quota' => [507, 0, false, 'reason_storagefull'],
            'server' => [502, 0, false, 'reason_servererror'],
            'odd' => [302, 0, false, 'reason_unknown'],
        ];
    }

    /**
     * Each outcome maps to its reason.
     *
     * @param int $httpcode HTTP status
     * @param int $errno cURL error number
     * @param bool $blocked Blocked by Moodle
     * @param string $expected Expected reason key
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('outcomes_provider')]
    public function test_reason_key(int $httpcode, int $errno, bool $blocked, string $expected): void {
        $this->assertSame($expected, transfer_error::reason_key($httpcode, $errno, $blocked));
    }

    /**
     * Reading with the Nextcloud account names the account settings, not the file drop link.
     */
    public function test_read_failures_point_to_account_settings(): void {
        $this->assertSame('reason_readdenied', transfer_error::reason_key(401, 0, false, true));
        $this->assertSame('reason_readdenied', transfer_error::reason_key(403, 0, false, true));
        $this->assertSame('reason_readnotfound', transfer_error::reason_key(404, 0, false, true));
        $this->assertSame('reason_servererror', transfer_error::reason_key(502, 0, false, true));

        $e = new transfer_exception('error_downloadfailed', 401, 0, false);
        $this->assertSame('reason_readdenied', $e->get_reason_key());
        $this->assertStringContainsString(get_string('reason_readdenied', 'local_courseupload'), $e->getMessage());
    }

    /**
     * The exception names the reason in its message and keeps the codes for the log, without any URL.
     */
    public function test_exception_carries_reason_and_details(): void {
        $e = new transfer_exception('error_uploadfailed', 413, 0, false);

        $this->assertStringContainsString(get_string('reason_toolarge', 'local_courseupload'), $e->getMessage());
        $this->assertSame('HTTP 413, cURL error 0', $e->debuginfo);
        $this->assertSame('reason_toolarge', $e->get_reason_key());
    }

    /**
     * An address blocked by Moodle's cURL security is reported as blocked, without network access.
     */
    public function test_upload_to_blocked_host_is_reported_as_blocked(): void {
        $this->resetAfterTest();
        set_config('curlsecurityblockedhosts', 'cloud.blocked.example');
        $source = make_request_directory() . '/x.mbz';
        file_put_contents($source, 'x');
        $uploader = new nextcloud_uploader(drop_link::parse('https://cloud.blocked.example/s/AbCd12345678'));

        try {
            $uploader->upload($source, 'x.mbz');
            $this->fail('Expected the blocked host to be refused.');
        } catch (transfer_exception $e) {
            // Core reports every blocked URL through debugging().
            $this->assertDebuggingCalled();
            $this->assertTrue($e->blocked);
            $this->assertSame('reason_blocked', $e->get_reason_key());
            $this->assertStringNotContainsString('AbCd12345678', $e->getMessage() . $e->debuginfo);
        }
    }

    /**
     * Returns an uploader whose requests answer with the given HTTP codes in turn, recording each call.
     *
     * @param int[] $answers HTTP status per request
     * @return nextcloud_uploader
     */
    private function scripted_uploader(array $answers): nextcloud_uploader {
        return new class (drop_link::parse('https://cloud.example.org/s/AbCd12345678'), $answers) extends nextcloud_uploader {
            /** @var array Requests as [url, with share token auth] */
            public array $calls = [];

            /**
             * Constructor.
             *
             * @param drop_link $link Target share
             * @param int[] $answers HTTP status per request
             */
            public function __construct(drop_link $link, /** @var int[] HTTP status per request */ private array $answers) {
                parent::__construct($link);
            }

            #[\Override]
            protected function put(string $url, string $localpath, bool $sharetokenauth): array {
                $this->calls[] = [$url, $sharetokenauth];
                return [array_shift($this->answers), 0, false];
            }
        };
    }

    /**
     * The upload uses the public dav endpoint without authentication header and stops there on success.
     */
    public function test_upload_uses_public_dav_endpoint(): void {
        $uploader = $this->scripted_uploader([201]);

        $uploader->upload('/tmp/x', 'a.mbz');

        $this->assertSame([['https://cloud.example.org/public.php/dav/files/AbCd12345678/a.mbz', false]], $uploader->calls);
    }

    /**
     * Without the public dav endpoint (404 or 405) the upload is repeated on the legacy endpoint with token auth.
     */
    public function test_upload_falls_back_to_legacy_endpoint(): void {
        foreach ([404, 405] as $missing) {
            $uploader = $this->scripted_uploader([$missing, 201]);

            $uploader->upload('/tmp/x', 'a.mbz');

            $this->assertSame('https://cloud.example.org/public.php/webdav/a.mbz', $uploader->calls[1][0]);
            $this->assertTrue($uploader->calls[1][1]);
        }
    }

    /**
     * Other failures of the public dav endpoint are reported without trying the legacy endpoint.
     */
    public function test_upload_failure_is_reported_without_fallback(): void {
        $uploader = $this->scripted_uploader([409]);

        try {
            $uploader->upload('/tmp/x', 'a.mbz');
            $this->fail('Expected the conflict to be reported.');
        } catch (transfer_exception $e) {
            $this->assertSame('reason_conflict', $e->get_reason_key());
            $this->assertCount(1, $uploader->calls);
        }
    }
}
