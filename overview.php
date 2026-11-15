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
 * Class overview: every student's plant in a course, for teachers.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_growth\local\overview;
use block_growth\local\progress;
use block_growth\output\plant;

require_once(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 48;

$instance = $DB->get_record('block_instances', ['id' => $id, 'blockname' => 'growth'], '*', MUST_EXIST);
$blockcontext = context_block::instance($instance->id);
$coursecontext = $blockcontext->get_course_context(false);
if (!$coursecontext || $coursecontext->instanceid == SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($coursecontext->instanceid);

require_login($course);
require_capability('block/growth:viewoverview', $coursecontext);

$url = new moodle_url('/blocks/growth/overview.php', ['id' => $instance->id]);
$PAGE->set_url($url);
$PAGE->set_context($coursecontext);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('overviewtitle', 'block_growth') . moodle_page::TITLE_SEPARATOR .
    format_string($course->fullname, true, ['context' => $coursecontext]));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $coursecontext]));

$settings = \block_growth\api::course_settings((int)$course->id);
$output = $PAGE->get_renderer('block_growth');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('overviewtitle', 'block_growth'));

if (!progress::course_has_tracking($course)) {
    $canedit = has_capability('moodle/course:update', $coursecontext);
    echo $output->render_from_template('block_growth/notracking', [
        'enabledsite' => completion_info::is_enabled_for_site(),
        'editurl' => $canedit ? (new moodle_url('/course/edit.php', ['id' => $course->id]))->out(false) : '',
    ]);
    echo $OUTPUT->footer();
    exit;
}

groups_print_course_menu($course, $url);
$groupid = overview::group($course, true);
$total = overview::count_students($course, $groupid);

$plants = [];
foreach (overview::students($course, $groupid, $page * $perpage, $perpage) as $student) {
    $progress = progress::for_user($course, (int)$student->id);
    if (!$progress) {
        continue;
    }
    $plants[] = ['plant' => $output->render(new plant($progress, $settings, (int)$course->id, fullname($student)))];
}

echo $output->render_from_template('block_growth/overview', [
    'students' => $total,
    'counts' => overview::counts_for_template(overview::stage_counts($course, $settings, $groupid), $settings),
    'plants' => $plants,
    'hasplants' => !empty($plants),
]);
echo $OUTPUT->paging_bar($total, $page, $perpage, $url);
echo $OUTPUT->footer();
