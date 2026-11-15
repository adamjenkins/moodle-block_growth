<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

use block_growth\local\pack;
use block_growth\local\stages;

/**
 * Per-instance settings for the Growth block.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_growth_edit_form extends block_edit_form {
    /**
     * Block-specific fields.
     *
     * @param MoodleQuickForm $mform
     */
    protected function specific_definition($mform) {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        $mform->addElement('text', 'config_title', get_string('configtitle', 'block_growth'));
        $mform->setType('config_title', PARAM_TEXT);
        $mform->addHelpButton('config_title', 'configtitle', 'block_growth');

        $mform->addElement('select', 'config_pack', get_string('configpack', 'block_growth'), pack::menu());
        $mform->setDefault('config_pack', pack::DEFAULT);
        $mform->addHelpButton('config_pack', 'configpack', 'block_growth');

        $mform->addElement('static', 'thresholdsinfo', '', get_string('configthresholds_desc', 'block_growth'));
        foreach (pack::all() as $pack) {
            foreach ($pack->thresholds as $key => $default) {
                $name = 'config_threshold' . $key;
                $stagename = $pack->stages[array_search($key, $pack->keys(), true)]['name'];
                $label = get_string('configthreshold', 'block_growth', $stagename);
                $mform->addElement('text', $name, $label, ['size' => 3]);
                $mform->setType($name, PARAM_INT);
                $mform->setDefault($name, $default);
                $mform->hideIf($name, 'config_pack', 'neq', $pack->id);
            }
        }

        $mform->addElement('selectyesno', 'config_sectionflowers', get_string('configsectionflowers', 'block_growth'));
        $mform->setDefault('config_sectionflowers', stages::DEFAULTS['sectionflowers']);
        $mform->addHelpButton('config_sectionflowers', 'configsectionflowers', 'block_growth');

        $mform->addElement('selectyesno', 'config_wilting', get_string('configwilting', 'block_growth'));
        $mform->setDefault('config_wilting', stages::DEFAULTS['wilting']);
        $mform->addHelpButton('config_wilting', 'configwilting', 'block_growth');

        $mform->addElement('text', 'config_wiltdays', get_string('configwiltdays', 'block_growth'), ['size' => 3]);
        $mform->setType('config_wiltdays', PARAM_INT);
        $mform->setDefault('config_wiltdays', stages::DEFAULTS['wiltdays']);
        $mform->hideIf('config_wiltdays', 'config_wilting', 'eq', 0);
    }

    /**
     * Thresholds must climb from 1 to 99; the wilting period must be at least a day.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $pack = pack::get($data['config_pack'] ?? null);
        $thresholds = [];
        foreach (array_keys($pack->thresholds) as $key) {
            $thresholds[] = $data['config_threshold' . $key] ?? 0;
        }
        if (!stages::valid_thresholds($thresholds)) {
            $keys = array_keys($pack->thresholds);
            $errors['config_threshold' . end($keys)] = get_string('errorthresholds', 'block_growth');
        }
        if (!empty($data['config_wilting']) && (int)($data['config_wiltdays'] ?? 0) < 1) {
            $errors['config_wiltdays'] = get_string('errorwiltdays', 'block_growth');
        }
        return $errors;
    }
}
