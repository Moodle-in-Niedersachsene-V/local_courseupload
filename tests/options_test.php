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

use local_courseupload\local\options;

/**
 * Tests for parsing and checking tag lists.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(options::class)]
final class options_test extends \advanced_testcase {
    /**
     * Tags are trimmed, cleaned and de-duplicated regardless of case; empty entries vanish.
     */
    public function test_parse_tags_cleans_and_deduplicates(): void {
        $this->assertSame(
            ['Bruchrechnung', 'Zahlenstrahl', 'Klasse 6', 'b'],
            options::parse_tags(' Bruchrechnung,,Zahlenstrahl ,zahlenstrahl, bruchrechnung, Klasse   6, <b>')
        );
        $this->assertSame([], options::parse_tags(' , '));
    }

    /**
     * Ten tags of up to fifty characters pass; more or longer tags are refused.
     */
    public function test_validate_tags_enforces_limits(): void {
        $this->assertNull(options::validate_tags(implode(',', range(1, 10))));
        $this->assertNull(options::validate_tags(str_repeat('a', 50)));
        $this->assertSame(
            get_string('error_toomanytags', 'local_courseupload', 10),
            options::validate_tags(implode(',', range(1, 11)))
        );
        $this->assertSame(
            get_string('error_tagtoolong', 'local_courseupload', 50),
            options::validate_tags(str_repeat('a', 51))
        );
    }

    /**
     * Addresses in .invalid and in the configured pool domains are placeholders; real addresses are not.
     */
    public function test_placeholder_emails_are_recognised(): void {
        $this->resetAfterTest();
        set_config('pooldomains', 'kursfilter.invalid, pool.example.org', 'local_courseupload');

        $this->assertTrue(options::is_placeholder_email('kursfilter_guest01@kursfilter.invalid'));
        $this->assertTrue(options::is_placeholder_email('someone@other.INVALID'));
        $this->assertTrue(options::is_placeholder_email('guest@Pool.Example.org'));
        $this->assertFalse(options::is_placeholder_email('erika.muster@example.org'));
        $this->assertFalse(options::is_placeholder_email('invalid@example.org'));

        $pool = $this->getDataGenerator()->create_user(['email' => 'kursfilter_guest01@kursfilter.invalid']);
        $teacher = $this->getDataGenerator()->create_user(['email' => 'teacher@example.org']);
        $this->assertTrue(options::is_pool_user($pool));
        $this->assertFalse(options::is_pool_user($teacher));
    }
}
