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

use local_courseupload\local\options;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form for approving a submission in review: target category, course tags and visibility of the course.
 *
 * Custom data: title (string), the submission title shown for orientation; courseid (int), the
 * course restored for review.
 *
 * @package    local_courseupload
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class approve_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $component = 'local_courseupload';

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'action', 'approve');
        $mform->setType('action', PARAM_ALPHA);

        $mform->addElement('static', 'coursetitle', get_string('field_title', $component), s($this->_customdata['title'] ?? ''));
        if (!empty($this->_customdata['courseid'])) {
            $mform->addElement('static', 'reviewcourse', get_string('reviewcourse', $component), \html_writer::link(
                new \moodle_url('/course/view.php', ['id' => (int) $this->_customdata['courseid']]),
                get_string('restore_review', $component),
                ['target' => '_blank']
            ));
            $mform->addHelpButton('reviewcourse', 'reviewcourse', $component);
        }

        $choices = ['' => get_string('choosedots')] + options::get_target_categories();
        $mform->addElement('select', 'categoryid', get_string('field_category', $component), $choices);
        $mform->setType('categoryid', PARAM_INT);
        $mform->addRule('categoryid', null, 'required', null, 'client');
        $mform->addHelpButton('categoryid', 'field_category', $component);

        $mform->addElement('text', 'tags', get_string('field_tags', $component), ['size' => 60]);
        $mform->setType('tags', PARAM_TAGLIST);
        $mform->addHelpButton('tags', 'field_approvetags', $component);

        $mform->addElement('advcheckbox', 'visible', get_string('field_visible', $component));
        $mform->setType('visible', PARAM_BOOL);
        $mform->setDefault('visible', 1);
        $mform->addHelpButton('visible', 'field_visible', $component);

        $this->add_action_buttons(true, get_string('action_approvemove', $component));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!array_key_exists((int) ($data['categoryid'] ?? 0), options::get_target_categories())) {
            $errors['categoryid'] = get_string('error_invalidcategory', 'local_courseupload');
        }
        $tagerror = options::validate_tags((string) ($data['tags'] ?? ''));
        if ($tagerror !== null) {
            $errors['tags'] = $tagerror;
        }
        return $errors;
    }
}
