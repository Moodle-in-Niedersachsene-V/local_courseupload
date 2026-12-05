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

namespace local_courseupload\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_courseupload\local\options;

/**
 * Privacy provider: submissions are stored per user in the system context.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Database table. */
    private const TABLE = 'local_courseupload';

    #[\Override]
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(self::TABLE, [
            'userid' => 'privacy:metadata:table:userid',
            'title' => 'privacy:metadata:table:title',
            'subject' => 'privacy:metadata:table:subject',
            'schooltype' => 'privacy:metadata:table:schooltype',
            'gradelevel' => 'privacy:metadata:table:gradelevel',
            'description' => 'privacy:metadata:table:description',
            'license' => 'privacy:metadata:table:license',
            'tags' => 'privacy:metadata:table:tags',
            'contactname' => 'privacy:metadata:table:contactname',
            'contactemail' => 'privacy:metadata:table:contactemail',
            'school' => 'privacy:metadata:table:school',
            'copyrightconfirmed' => 'privacy:metadata:table:copyrightconfirmed',
            'namecredit' => 'privacy:metadata:table:namecredit',
            'contactcleared' => 'privacy:metadata:table:contactcleared',
            'ncfilename' => 'privacy:metadata:table:ncfilename',
            'status' => 'privacy:metadata:table:status',
            'timecreated' => 'privacy:metadata:table:timecreated',
            'timemodified' => 'privacy:metadata:table:timemodified',
        ], 'privacy:metadata:table');

        $collection->add_external_location_link('nextcloud', [
            'backupfile' => 'privacy:metadata:nextcloud:backupfile',
            'ncfilename' => 'privacy:metadata:nextcloud:ncfilename',
        ], 'privacy:metadata:nextcloud');

        $collection->add_external_location_link('moderatoremail', [
            'fullname' => 'privacy:metadata:moderatoremail:fullname',
            'email' => 'privacy:metadata:moderatoremail:email',
            'school' => 'privacy:metadata:moderatoremail:school',
            'title' => 'privacy:metadata:moderatoremail:title',
        ], 'privacy:metadata:moderatoremail');

        return $collection;
    }

    #[\Override]
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        if ($DB->record_exists(self::TABLE, ['userid' => $userid])) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    #[\Override]
    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_courseupload}', []);
    }

    #[\Override]
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $records = $DB->get_records(self::TABLE, ['userid' => $userid], 'timecreated ASC');
            $export = [];
            foreach ($records as $record) {
                $export[] = (object) [
                    'title' => $record->title,
                    'subject' => options::display_values($record->subject),
                    'schooltype' => options::display_values($record->schooltype),
                    'gradelevel' => options::display_values($record->gradelevel),
                    'description' => $record->description,
                    'license' => $record->license,
                    'tags' => $record->tags,
                    'contactname' => $record->contactname,
                    'contactemail' => $record->contactemail,
                    'school' => $record->school,
                    'copyrightconfirmed' => $record->copyrightconfirmed ? transform::datetime($record->copyrightconfirmed) : null,
                    'namecredit' => $record->namecredit ? transform::datetime($record->namecredit) : null,
                    'contactcleared' => $record->contactcleared ? transform::datetime($record->contactcleared) : null,
                    'ncfilename' => $record->ncfilename,
                    'status' => $record->status,
                    'timecreated' => transform::datetime($record->timecreated),
                    'timemodified' => transform::datetime($record->timemodified),
                ];
            }
            if ($export) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'local_courseupload')],
                    (object) ['submissions' => $export]
                );
            }
        }
    }

    #[\Override]
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records(self::TABLE);
        }
    }

    #[\Override]
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel === CONTEXT_SYSTEM) {
                $DB->delete_records(self::TABLE, ['userid' => $contextlist->get_user()->id]);
            }
        }
    }

    #[\Override]
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $DB->delete_records_select(self::TABLE, 'userid ' . $insql, $params);
    }
}
