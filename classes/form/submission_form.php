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

namespace local_courseupload\form;

use local_courseupload\local\backup_validator;
use local_courseupload\local\options;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form for submitting a course backup.
 *
 * Custom data: poolname (string), full name of the shared pool account the user is logged in with,
 * or empty for personal accounts. The contact name must then differ from it.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submission_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $component = 'local_courseupload';

        $mform->addElement('text', 'title', get_string('field_title', $component), ['size' => 60, 'maxlength' => 255]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('title', 'field_title', $component);

        foreach (options::LIST_FIELDS as $field => $setting) {
            $mform->addElement('autocomplete', $field, get_string('field_' . $field, $component), options::get_list($setting), [
                'multiple' => true,
                'noselectionstring' => get_string('choosedots'),
            ]);
            $mform->setType($field, PARAM_TEXT);
            $mform->addRule($field, null, 'required', null, 'client');
            $mform->addHelpButton($field, 'field_' . $field, $component);
        }

        $mform->addElement('textarea', 'description', get_string('field_description', $component), ['rows' => 5, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);
        $mform->addHelpButton('description', 'field_description', $component);

        $mform->addElement('text', 'tags', get_string('field_tags', $component), ['size' => 60]);
        $mform->setType('tags', PARAM_TAGLIST);
        $mform->addHelpButton('tags', 'field_tags', $component);

        $radios = [];
        foreach (options::LICENSES as $shortname => $stringkey) {
            $radios[] = $mform->createElement('radio', 'license', '', get_string($stringkey, $component), $shortname);
        }
        $mform->addGroup($radios, 'licensegroup', get_string('field_license', $component), '<br>', false);
        $mform->setType('license', PARAM_TEXT);
        // A required rule on a radio group without name prefix always fails server-side; validation() checks it.
        $mform->addHelpButton('licensegroup', 'field_license', $component);

        $mform->addElement('filepicker', 'backupfile', get_string('field_backupfile', $component), null, [
            'accepted_types' => ['.mbz'],
            'maxbytes' => options::get_max_bytes(),
        ]);
        $mform->addRule('backupfile', null, 'required', null, 'client');
        $mform->addHelpButton('backupfile', 'field_backupfile', $component);

        $mform->addElement('header', 'contactheader', get_string('contactheader', $component));
        $mform->setExpanded('contactheader');

        $attributes = ['size' => 40, 'maxlength' => 255];
        $mform->addElement('text', 'contactname', get_string('field_contactname', $component), $attributes);
        $mform->setType('contactname', PARAM_TEXT);
        $mform->addRule('contactname', null, 'required', null, 'client');
        $mform->addHelpButton('contactname', 'field_contactname', $component);

        $emailattributes = ['size' => 40, 'maxlength' => 100];
        $mform->addElement('text', 'contactemail', get_string('field_contactemail', $component), $emailattributes);
        $mform->setType('contactemail', PARAM_EMAIL);
        $mform->addRule('contactemail', null, 'required', null, 'client');
        $mform->addRule('contactemail', get_string('invalidemail'), 'email', null, 'client');
        $mform->addHelpButton('contactemail', 'field_contactemail', $component);

        $mform->addElement('text', 'school', get_string('field_school', $component), $attributes);
        $mform->setType('school', PARAM_TEXT);
        $mform->addRule('school', null, 'required', null, 'client');
        $mform->addHelpButton('school', 'field_school', $component);

        $mform->addElement(
            'checkbox',
            'copyright',
            get_string('field_copyright', $component),
            get_string('copyrightstatement', $component)
        );
        $mform->addRule('copyright', null, 'required', null, 'client');
        $mform->addHelpButton('copyright', 'field_copyright', $component);

        $mform->addElement(
            'checkbox',
            'namecredit',
            get_string('field_namecredit', $component),
            get_string('namecreditstatement', $component)
        );
        $mform->addHelpButton('namecredit', 'field_namecredit', $component);
        // CC0 needs no attribution, so the consent is only asked for the other licenses.
        $mform->hideIf('namecredit', 'license', 'eq', 'public');

        $this->add_action_buttons(true, get_string('submitcourse', $component));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $component = 'local_courseupload';

        if (trim((string) ($data['title'] ?? '')) === '') {
            $errors['title'] = get_string('required');
        }
        foreach (options::LIST_FIELDS as $field => $setting) {
            $chosen = array_filter(array_map('strval', (array) ($data[$field] ?? [])), 'strlen');
            if (!$chosen || array_diff($chosen, array_keys(options::get_list($setting)))) {
                $errors[$field] = get_string('required');
            }
        }
        if (!array_key_exists((string) ($data['license'] ?? ''), options::LICENSES)) {
            $errors['licensegroup'] = get_string('required');
        }
        $tagerror = options::validate_tags((string) ($data['tags'] ?? ''));
        if ($tagerror !== null) {
            $errors['tags'] = $tagerror;
        }
        foreach (['contactname', 'school'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                $errors[$field] = get_string('required');
            }
        }
        $contactemail = trim((string) ($data['contactemail'] ?? ''));
        if (!validate_email($contactemail)) {
            $errors['contactemail'] = get_string('invalidemail');
        } else if (options::is_placeholder_email($contactemail)) {
            $errors['contactemail'] = get_string('error_placeholderemail', $component);
        }
        $poolname = (string) ($this->_customdata['poolname'] ?? '');
        $contactname = trim((string) ($data['contactname'] ?? ''));
        if ($poolname !== '' && \core_text::strtolower($contactname) === \core_text::strtolower(trim($poolname))) {
            $errors['contactname'] = get_string('error_poolname', $component);
        }
        if (empty($data['copyright'])) {
            $errors['copyright'] = get_string('error_copyright', $component);
        }
        if (options::requires_attribution((string) ($data['license'] ?? 'public')) && empty($data['namecredit'])) {
            $errors['namecredit'] = get_string('error_namecredit', $component);
        }

        $draftfiles = $this->get_draft_files('backupfile');
        $file = $draftfiles ? reset($draftfiles) : null;
        if (!$file) {
            $errors['backupfile'] = get_string('required');
            return $errors;
        }
        $temppath = $file->copy_content_to_temp($component, 'validate_');
        if ($temppath === false) {
            $errors['backupfile'] = get_string('error_tempcopy', $component);
            return $errors;
        }
        try {
            (new backup_validator())->validate($temppath, options::get_max_bytes());
        } catch (\moodle_exception $e) {
            $errors['backupfile'] = $e->getMessage();
        } finally {
            if (file_exists($temppath)) {
                unlink($temppath);
            }
        }
        return $errors;
    }

    /**
     * Returns the uploaded backup file after successful validation.
     *
     * @return \stored_file|null
     */
    public function get_backup_file(): ?\stored_file {
        $draftfiles = $this->get_draft_files('backupfile');
        return $draftfiles ? reset($draftfiles) : null;
    }
}
