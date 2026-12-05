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

/**
 * Upgrade steps for local_courseupload.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Runs the upgrade steps.
 *
 * @param int $oldversion Installed version
 * @return bool
 */
function xmldb_local_courseupload_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026101602) {
        $table = new xmldb_table('local_courseupload');
        $fields = [
            new xmldb_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'status'),
            new xmldb_field('restorestatus', XMLDB_TYPE_CHAR, '10', null, null, null, null, 'categoryid'),
            new xmldb_field('courseid', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'restorestatus'),
            new xmldb_field('restoreerror', XMLDB_TYPE_TEXT, null, null, null, null, null, 'courseid'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 2026101602, 'local', 'courseupload');
    }

    if ($oldversion < 2026101604) {
        $table = new xmldb_table('local_courseupload');
        $fields = [
            new xmldb_field('tags', XMLDB_TYPE_TEXT, null, null, null, null, null, 'license'),
            new xmldb_field('contactname', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'tags'),
            new xmldb_field('contactemail', XMLDB_TYPE_CHAR, '100', null, null, null, null, 'contactname'),
            new xmldb_field('school', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'contactemail'),
            new xmldb_field('copyrightconfirmed', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'school'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 2026101604, 'local', 'courseupload');
    }

    if ($oldversion < 2026101608) {
        $table = new xmldb_table('local_courseupload');
        // Multiple choice: the list fields hold one value per line and need more room.
        foreach (['subject' => 'license', 'schooltype' => 'subject', 'gradelevel' => 'schooltype'] as $name => $previous) {
            $field = new xmldb_field($name, XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null, $previous);
            $dbman->change_field_type($table, $field);
        }
        $fields = [
            new xmldb_field('namecredit', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'copyrightconfirmed'),
            new xmldb_field('contactcleared', XMLDB_TYPE_INTEGER, '10', null, null, null, null, 'namecredit'),
        ];
        foreach ($fields as $field) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        upgrade_plugin_savepoint(true, 2026101608, 'local', 'courseupload');
    }

    if ($oldversion < 2026101611) {
        // Approved now means published. Submissions approved under the old flow without a restored
        // course go back to pending; their restore now leads into the review category.
        $DB->execute(
            "UPDATE {local_courseupload} SET status = 'pending', categoryid = NULL
              WHERE status = 'approved' AND (restorestatus IS NULL OR restorestatus <> 'done')"
        );
        upgrade_plugin_savepoint(true, 2026101611, 'local', 'courseupload');
    }

    return true;
}
