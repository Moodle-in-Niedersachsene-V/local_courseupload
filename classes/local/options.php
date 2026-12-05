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
 * Choice lists of the submission form, read from the plugin settings.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class options {
    /** @var string[] Offered licenses: Moodle core license shortname => language string key. */
    public const LICENSES = [
        'public' => 'license_cc0',
        'cc-4.0' => 'license_ccby',
        'cc-sa-4.0' => 'license_ccbysa',
        'cc-nc-4.0' => 'license_ccbync',
    ];

    /** @var int Most tags a submission may carry. */
    public const MAX_TAGS = 10;

    /** @var int Longest accepted tag in characters. */
    public const MAX_TAG_LENGTH = 50;

    /** @var string[] Multiple choice fields of the submission form and the setting holding their choices. */
    public const LIST_FIELDS = [
        'subject' => 'subjects',
        'schooltype' => 'schooltypes',
        'gradelevel' => 'gradelevels',
    ];

    /** @var string[] Submission states: submitted, restored for review, published, rejected. */
    public const STATUSES = ['pending', 'review', 'approved', 'rejected'];

    /**
     * Returns the choices of a list setting, one per line, value equals label.
     *
     * @param string $setting One of subjects, schooltypes, gradelevels
     * @return string[]
     */
    public static function get_list(string $setting): array {
        $lines = preg_split('/\R/', (string) get_config('local_courseupload', $setting));
        $values = array_values(array_unique(array_filter(array_map('trim', $lines), 'strlen')));
        return array_combine($values, $values);
    }

    /**
     * Stores the chosen values of a multiple choice field, one per line.
     *
     * @param string|array $values Chosen values
     * @return string
     */
    public static function join_values($values): string {
        $values = array_map('trim', array_map('strval', (array) $values));
        return implode("\n", array_values(array_unique(array_filter($values, 'strlen'))));
    }

    /**
     * Returns the stored values of a multiple choice field.
     *
     * @param string|null $stored Stored value, one choice per line
     * @return string[]
     */
    public static function split_values(?string $stored): array {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $stored)), 'strlen'));
    }

    /**
     * Returns the stored values of a multiple choice field for display, comma-separated.
     *
     * @param string|null $stored Stored value, one choice per line
     * @return string
     */
    public static function display_values(?string $stored): string {
        return implode(', ', self::split_values($stored));
    }

    /**
     * Tells whether a license requires naming the author.
     *
     * @param string $license Moodle license shortname
     * @return bool
     */
    public static function requires_attribution(string $license): bool {
        return $license !== 'public';
    }

    /**
     * Splits a comma-separated tag list into cleaned, unique tags.
     *
     * Each tag is cleaned like PARAM_TAG; duplicates are dropped regardless of case.
     *
     * @param string $taglist Comma-separated tags as typed
     * @return string[] Tags in input order
     */
    public static function parse_tags(string $taglist): array {
        $cleaned = clean_param($taglist, PARAM_TAGLIST);
        $result = [];
        foreach ($cleaned === '' ? [] : explode(',', $cleaned) as $tag) {
            $key = \core_text::strtolower($tag);
            if (!isset($result[$key])) {
                $result[$key] = $tag;
            }
        }
        return array_values($result);
    }

    /**
     * Checks a tag list against the limits.
     *
     * @param string $taglist Comma-separated tags as typed
     * @return string|null Error message, null if the list is acceptable
     */
    public static function validate_tags(string $taglist): ?string {
        $tags = self::parse_tags($taglist);
        if (count($tags) > self::MAX_TAGS) {
            return get_string('error_toomanytags', 'local_courseupload', self::MAX_TAGS);
        }
        foreach ($tags as $tag) {
            if (\core_text::strlen($tag) > self::MAX_TAG_LENGTH) {
                return get_string('error_tagtoolong', 'local_courseupload', self::MAX_TAG_LENGTH);
            }
        }
        return null;
    }

    /**
     * Tells whether an email address is a placeholder that cannot receive mail.
     *
     * Placeholders are addresses in the reserved top-level domain .invalid (RFC 2606) and in the
     * domains configured for pool accounts, such as kursfilter.invalid of block_kursfilter.
     *
     * @param string $email Email address
     * @return bool
     */
    public static function is_placeholder_email(string $email): bool {
        $at = strrpos($email, '@');
        if ($at === false) {
            return false;
        }
        $domain = \core_text::strtolower(trim(substr($email, $at + 1)));
        if ($domain === 'invalid' || str_ends_with($domain, '.invalid')) {
            return true;
        }
        $pooldomains = explode(',', \core_text::strtolower((string) get_config('local_courseupload', 'pooldomains')));
        return in_array($domain, array_filter(array_map('trim', $pooldomains), 'strlen'), true);
    }

    /**
     * Tells whether a user is a shared pool account rather than a real person.
     *
     * @param \stdClass $user User record
     * @return bool
     */
    public static function is_pool_user(\stdClass $user): bool {
        return self::is_placeholder_email((string) ($user->email ?? ''));
    }

    /**
     * Returns the course category that submissions are restored into for review.
     *
     * @return int Category id
     * @throws \moodle_exception If no existing category is configured
     */
    public static function get_review_category(): int {
        $id = (int) get_config('local_courseupload', 'reviewcategory');
        if (!$id || !\core_course_category::get($id, IGNORE_MISSING, true)) {
            throw new \moodle_exception('error_noreviewcategory', 'local_courseupload');
        }
        return $id;
    }

    /**
     * Tells whether new submissions are restored into the review category on their own.
     *
     * Needs the setting and the read access to the moderation folder.
     *
     * @return bool
     */
    public static function is_autorestore_enabled(): bool {
        $config = get_config('local_courseupload');
        return !empty($config->autorestore) && !empty($config->ncuser) && !empty($config->ncapppassword)
            && !empty($config->reviewcategory);
    }

    /**
     * Returns the course categories a moderator may move an approved course into.
     *
     * These are the configured parent category and all categories below it, without the review
     * category, limited to those where the current user may create and restore courses.
     *
     * @return string[] Category id => path name, e.g. "Courses / Mathematics"
     */
    public static function get_target_categories(): array {
        $parentid = (int) get_config('local_courseupload', 'parentcategory');
        $parent = $parentid ? \core_course_category::get($parentid, IGNORE_MISSING, true) : null;
        if (!$parent) {
            return [];
        }
        $allowed = array_merge([$parent->id], $parent->get_all_children_ids());
        $allowed = array_diff($allowed, [(int) get_config('local_courseupload', 'reviewcategory')]);
        $list = \core_course_category::make_categories_list('moodle/course:create');
        $result = [];
        foreach ($allowed as $id) {
            if (isset($list[$id]) && has_capability('moodle/restore:restorecourse', \context_coursecat::instance($id))) {
                $result[$id] = $list[$id];
            }
        }
        \core_collator::asort($result);
        return $result;
    }

    /**
     * Returns the largest accepted upload size in bytes.
     *
     * The plugin setting is capped by the PHP and site upload limits.
     *
     * @return int
     */
    public static function get_max_bytes(): int {
        global $CFG;
        $configured = max(1, (int) get_config('local_courseupload', 'maxsizemb')) * 1024 * 1024;
        return (int) get_max_upload_file_size($CFG->maxbytes, $configured);
    }

    /**
     * Returns the moderator email addresses from the settings.
     *
     * @return string[]
     */
    public static function get_moderator_emails(): array {
        $raw = (string) get_config('local_courseupload', 'moderatoremails');
        return array_values(array_filter(array_map('trim', explode(',', $raw)), 'strlen'));
    }
}
