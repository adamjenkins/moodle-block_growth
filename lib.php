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

/**
 * Callbacks for block_growth.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_growth\local\progress;

/**
 * User preferences this plugin lets users set for themselves.
 *
 * @return array
 */
function block_growth_user_preferences() {
    return [
        '/^' . preg_quote(\block_growth\local\celebration::PREFIX, '/') . '\d+$/' => [
            'isregex' => true,
            'type' => PARAM_INT,
            'null' => NULL_NOT_ALLOWED,
            'default' => 0,
            'choices' => [0, 1],
        ],
    ];
}

/**
 * Fragment: the current user's plant for a Growth block on a course page, re-rendered after a completion change.
 *
 * @param array $args Fragment arguments; 'context' is the block context.
 * @return string HTML
 */
function block_growth_output_fragment_plant($args) {
    global $DB, $PAGE, $USER;

    $context = $args['context'];
    if (!$context instanceof \context_block) {
        throw new \coding_exception('Wrong context');
    }
    if (!$DB->record_exists('block_instances', ['id' => $context->instanceid, 'blockname' => 'growth'])) {
        throw new \coding_exception('Not a Growth block');
    }
    $coursecontext = $context->get_course_context(false);
    if (!$coursecontext || $coursecontext->instanceid == SITEID) {
        return '';
    }
    // The fragment web service has already checked login and course access (validate_context).
    $course = get_course($coursecontext->instanceid);
    $settings = \block_growth\api::course_settings((int)$course->id);
    $progress = progress::for_user($course, (int)$USER->id);
    if (!$progress || $progress->total === 0) {
        return '';
    }
    return block_growth::render_own_plant(
        $PAGE->get_renderer('block_growth'),
        $progress,
        $settings,
        (int)$course->id,
        (int)$USER->id
    );
}
