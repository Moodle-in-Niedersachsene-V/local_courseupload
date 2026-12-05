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
 * Admin settings for local_courseupload.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_courseupload', new lang_string('pluginname', 'local_courseupload'));

    $settings->add(new admin_setting_configcheckbox(
        'local_courseupload/enabled',
        new lang_string('setting_enabled', 'local_courseupload'),
        new lang_string('setting_enabled_desc', 'local_courseupload'),
        0
    ));

    $settings->add(new \local_courseupload\admin\setting_dropurl(
        'local_courseupload/dropurl',
        new lang_string('setting_dropurl', 'local_courseupload'),
        new lang_string('setting_dropurl_desc', 'local_courseupload'),
        ''
    ));

    $settings->add(new admin_setting_description(
        'local_courseupload/testconnectionlink',
        '',
        html_writer::link(
            new moodle_url('/local/courseupload/testconnection.php'),
            get_string('testconnection', 'local_courseupload')
        )
    ));

    $settings->add(new \local_courseupload\admin\setting_emails(
        'local_courseupload/moderatoremails',
        new lang_string('setting_moderatoremails', 'local_courseupload'),
        new lang_string('setting_moderatoremails_desc', 'local_courseupload'),
        '',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtext(
        'local_courseupload/maxsizemb',
        new lang_string('setting_maxsizemb', 'local_courseupload'),
        new lang_string('setting_maxsizemb_desc', 'local_courseupload'),
        200,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_courseupload/pooldomains',
        new lang_string('setting_pooldomains', 'local_courseupload'),
        new lang_string('setting_pooldomains_desc', 'local_courseupload'),
        'kursfilter.invalid',
        PARAM_RAW_TRIMMED
    ));

    foreach (['subjects', 'schooltypes', 'gradelevels'] as $list) {
        $settings->add(new admin_setting_configtextarea(
            'local_courseupload/' . $list,
            new lang_string('setting_' . $list, 'local_courseupload'),
            new lang_string('setting_list_desc', 'local_courseupload'),
            get_string('default_' . $list, 'local_courseupload'),
            PARAM_TEXT
        ));
    }

    $settings->add(new admin_setting_heading(
        'local_courseupload/restoreheading',
        new lang_string('setting_restoreheading', 'local_courseupload'),
        new lang_string('setting_restoreheading_desc', 'local_courseupload')
    ));

    $settings->add(new admin_settings_coursecat_select(
        'local_courseupload/reviewcategory',
        new lang_string('setting_reviewcategory', 'local_courseupload'),
        new lang_string('setting_reviewcategory_desc', 'local_courseupload'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_courseupload/autorestore',
        new lang_string('setting_autorestore', 'local_courseupload'),
        new lang_string('setting_autorestore_desc', 'local_courseupload'),
        1
    ));

    $settings->add(new admin_settings_coursecat_select(
        'local_courseupload/parentcategory',
        new lang_string('setting_parentcategory', 'local_courseupload'),
        new lang_string('setting_parentcategory_desc', 'local_courseupload'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'local_courseupload/ncuser',
        new lang_string('setting_ncuser', 'local_courseupload'),
        new lang_string('setting_ncuser_desc', 'local_courseupload'),
        '',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_courseupload/ncapppassword',
        new lang_string('setting_ncapppassword', 'local_courseupload'),
        new lang_string('setting_ncapppassword_desc', 'local_courseupload'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_courseupload/ncfolder',
        new lang_string('setting_ncfolder', 'local_courseupload'),
        new lang_string('setting_ncfolder_desc', 'local_courseupload'),
        '',
        PARAM_PATH
    ));

    $ADMIN->add('localplugins', $settings);
}

$ADMIN->add('localplugins', new admin_externalpage(
    'local_courseupload_testconnection',
    new lang_string('testconnection', 'local_courseupload'),
    new moodle_url('/local/courseupload/testconnection.php'),
    'moodle/site:config'
));

$ADMIN->add('localplugins', new admin_externalpage(
    'local_courseupload_moderate',
    new lang_string('moderate', 'local_courseupload'),
    new moodle_url('/local/courseupload/moderate.php'),
    'local/courseupload:moderate'
));
