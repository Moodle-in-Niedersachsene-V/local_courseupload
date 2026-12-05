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

/**
 * Tests for parsing Nextcloud file drop links.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(drop_link::class)]
final class drop_link_test extends \basic_testcase {
    /**
     * Valid share links and the upload URL and token they yield.
     *
     * @return array
     */
    public static function valid_links_provider(): array {
        return [
            'root install' => [
                'https://cloud.example.org/s/AbCd1234EfGh',
                'https://cloud.example.org/public.php/dav/files/AbCd1234EfGh/a%20b.mbz',
                'AbCd1234EfGh',
            ],
            'subdirectory with index.php' => [
                'https://example.org/nextcloud/index.php/s/XyZ98765/',
                'https://example.org/nextcloud/public.php/dav/files/XyZ98765/a%20b.mbz',
                'XyZ98765',
            ],
            'port' => [
                ' https://cloud.example.org:8443/s/Token1234 ',
                'https://cloud.example.org:8443/public.php/dav/files/Token1234/a%20b.mbz',
                'Token1234',
            ],
        ];
    }

    /**
     * A valid share link is split into WebDAV endpoint and token.
     *
     * @param string $link Share link
     * @param string $expectedurl Expected upload URL for "a b.mbz" on the public dav endpoint
     * @param string $expectedtoken Expected token
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('valid_links_provider')]
    public function test_valid_link_yields_endpoint_and_token(string $link, string $expectedurl, string $expectedtoken): void {
        $parsed = drop_link::parse($link);
        $this->assertSame($expectedurl, $parsed->get_upload_url('a b.mbz'));
        $this->assertSame(
            str_replace('/public.php/dav/files/' . $expectedtoken . '/', '/public.php/webdav/', $expectedurl),
            $parsed->get_legacy_upload_url('a b.mbz')
        );
        $this->assertSame($expectedtoken, $parsed->get_share_token());
    }

    /**
     * Invalid share links.
     *
     * @return array
     */
    public static function invalid_links_provider(): array {
        return [
            'plain http' => ['http://cloud.example.org/s/AbCd1234'],
            'no share path' => ['https://cloud.example.org/apps/files/'],
            'token too short' => ['https://cloud.example.org/s/abc'],
            'token with path' => ['https://cloud.example.org/s/AbCd1234/download'],
            'credentials in url' => ['https://user:pw@cloud.example.org/s/AbCd1234'],
        ];
    }

    /**
     * An invalid share link is refused with a user-facing error.
     *
     * @param string $link Share link
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_links_provider')]
    public function test_invalid_link_is_refused(string $link): void {
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error_invaliddroplink', 'local_courseupload'));
        drop_link::parse($link);
    }
}
