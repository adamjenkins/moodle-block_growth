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

namespace block_growth;

use block_growth\local\celebration;
use block_growth\local\overview;
use block_growth\local\pack;
use block_growth\local\progress;
use block_growth\local\stages;
use block_growth\output\plant;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/blocks/moodleblock.class.php');
require_once($CFG->dirroot . '/blocks/growth/block_growth.php');
require_once($CFG->dirroot . '/blocks/growth/lib.php');

/**
 * Tests for the block content, the rendered templates, the overview and the lifecycle hooks.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_growth
 * @covers     \block_growth\output\plant
 * @covers     \block_growth\local\overview
 * @covers     \block_growth\local\celebration
 */
final class block_test extends \advanced_testcase {
    /**
     * Add a Growth block to a course page and return it, loaded for the current user.
     *
     * @param \stdClass $course
     * @return \block_growth
     */
    private function block_on_course(\stdClass $course): \block_growth {
        $page = new \moodle_page();
        $page->set_course($course);
        $page->set_pagetype('course-view-topics');
        $page->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));
        $record = $this->getDataGenerator()->create_block('growth', [
            'parentcontextid' => \context_course::instance($course->id)->id,
            'pagetypepattern' => 'course-view-*',
        ]);
        $block = block_instance('growth', $record, $page);
        return $block;
    }

    /**
     * A tracked course with two manual pages, a student and a teacher.
     *
     * @return array [course, cms, student, teacher]
     */
    private function tracked_course(): array {
        global $CFG;
        $CFG->enablecompletion = 1;
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1, 'summary' => '']);
        $cms = [];
        foreach ([1, 2] as $i) {
            $page = $gen->create_module('page', [
                'course' => $course->id,
                'name' => 'Page ' . $i,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
            $cms[] = get_fast_modinfo($course)->get_cm($page->cmid);
        }
        $student = $gen->create_and_enrol($course, 'student', ['firstname' => 'Ivy', 'lastname' => 'Fern']);
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        return [get_course($course->id), $cms, $student, $teacher];
    }

    public function test_student_sees_seed_and_progress_text(): void {
        $this->resetAfterTest();
        [$course, , $student] = $this->tracked_course();
        $this->setUser($student);
        $html = $this->block_on_course($course)->get_content()->text;
        $this->assertStringContainsString("You've grown: 0 of 2 activities complete", html_entity_decode($html, ENT_QUOTES));
        $this->assertStringContainsString('block-growth-stage-seed', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringNotContainsString('[[', $html);
        // Students never get the class summary.
        $this->assertStringNotContainsString('overview.php', $html);
    }

    public function test_teacher_sees_summary_not_own_plant(): void {
        $this->resetAfterTest();
        [$course, $cms, $student, $teacher] = $this->tracked_course();
        (new \completion_info($course))->update_state($cms[0], COMPLETION_COMPLETE, $student->id);
        $this->setUser($teacher);
        $html = $this->block_on_course($course)->get_content()->text;
        $this->assertStringContainsString('overview.php', $html);
        $this->assertStringContainsString('Sapling: <strong>1</strong>', $html);
        $this->assertStringNotContainsString("You've grown", html_entity_decode($html, ENT_QUOTES));
        $this->assertStringNotContainsString('[[', $html);
    }

    public function test_no_tracking_message_for_teachers_only(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 0, 'summary' => '']);
        $student = $gen->create_and_enrol($course, 'student');
        $teacher = $gen->create_and_enrol($course, 'editingteacher');

        $this->setUser($student);
        $this->assertSame('', $this->block_on_course($course)->get_content()->text);

        $this->setUser($teacher);
        $html = $this->block_on_course($course)->get_content()->text;
        $this->assertStringContainsString('no activity completion tracking', $html);
        $this->assertStringContainsString('course/edit.php', $html);
        $this->assertStringNotContainsString('[[', $html);
    }

    public function test_celebration_until_dismissed(): void {
        $this->resetAfterTest();
        [$course, $cms, $student] = $this->tracked_course();
        $completion = new \completion_info($course);
        foreach ($cms as $cm) {
            $completion->update_state($cm, COMPLETION_COMPLETE, $student->id);
        }
        $this->setUser($student);
        $html = $this->block_on_course($course)->get_content()->text;
        $this->assertStringContainsString('block-growth-stage-fulltree', $html);
        $this->assertStringContainsString('data-region="block_growth-celebration"', $html);
        $this->assertStringContainsString(celebration::preference((int)$course->id), $html);

        // The preference is settable by the user through core's preference API.
        $definition = \core_user::get_preference_definition(celebration::preference((int)$course->id));
        $this->assertSame(PARAM_INT, $definition['type']);
        set_user_preference(celebration::preference((int)$course->id), 1);
        $html = $this->block_on_course($course)->get_content()->text;
        $this->assertStringNotContainsString('data-region="block_growth-celebration"', $html);
        $this->assertStringContainsString('block-growth-stage-fulltree', $html);
    }

    public function test_fragment_renders_current_plant(): void {
        $this->resetAfterTest();
        [$course, $cms, $student] = $this->tracked_course();
        $this->setUser($student);
        $block = $this->block_on_course($course);
        (new \completion_info($course))->update_state($cms[0], COMPLETION_COMPLETE, $student->id);
        $html = block_growth_output_fragment_plant(['context' => $block->context]);
        $this->assertStringContainsString('1 of 2 activities complete', $html);
        $this->assertStringContainsString('block-growth-stage-sapling', $html);
    }

    public function test_plant_template_renders_every_stage(): void {
        $this->resetAfterTest();
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $output = $page->get_renderer('block_growth');
        $settings = stages::settings((object)['wilting' => 1]);
        foreach ([0, 1, 3, 6, 9, 10] as $i => $completed) {
            $progress = new progress();
            $progress->total = 10;
            $progress->completed = $completed;
            $progress->coursecomplete = $completed === 10;
            $progress->sectionscompleted = 3;
            $progress->lastcompletion = $completed ? time() - 30 * DAYSECS : 0;
            $html = $output->render(new plant($progress, $settings, 2, 'A <b>name</b>'));
            $this->assertStringContainsString('block-growth-stage-' . pack::get('tree')->keys()[$i], $html);
            $this->assertStringContainsString('<svg', $html);
            $this->assertStringContainsString('A &lt;b&gt;name&lt;/b&gt;', $html);
            $this->assertStringNotContainsString('[[', $html);
            $this->assertSame(in_array($i, [1, 2, 3, 4], true), strpos($html, 'block-growth-wilted') !== false, "stage $i");
            // 30 days is past twice the default 14: the deeper lapse and its text.
            $this->assertSame(
                in_array($i, [1, 2, 3, 4], true),
                strpos($html, get_string('lapsedmoretextother_tree', 'block_growth')) !== false,
                "stage $i text"
            );
            $this->assertSame(3, substr_count($html, '-flower" x='), "stage $i flowers");
        }
    }

    public function test_overview_respects_separate_groups(): void {
        $this->resetAfterTest();
        [$course, , $student] = $this->tracked_course();
        $gen = $this->getDataGenerator();
        $other = $gen->create_and_enrol($course, 'student');
        $teacher = $gen->create_and_enrol($course, 'teacher');
        $group = $gen->create_group(['courseid' => $course->id]);
        $gen->create_group_member(['groupid' => $group->id, 'userid' => $student->id]);
        $gen->create_group_member(['groupid' => $group->id, 'userid' => $teacher->id]);
        $course->groupmode = SEPARATEGROUPS;
        $course->groupmodeforce = 1;
        update_course($course);
        $course = get_course($course->id);

        $this->setUser($teacher);
        $groupid = overview::group($course);
        $this->assertSame((int)$group->id, $groupid);
        $ids = array_map('intval', array_keys(overview::students($course, $groupid)));
        $this->assertSame([(int)$student->id], $ids);
        $this->assertNotContains((int)$other->id, $ids);
        $counts = overview::stage_counts($course, stages::settings(null), $groupid);
        $this->assertSame(1, array_sum($counts));
    }

    public function test_reset_and_delete_clear_celebration_preferences(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, , $student] = $this->tracked_course();
        set_user_preference(celebration::preference((int)$course->id), 1, $student);
        set_user_preference('block_growth_celebrated_999999', 1, $student);

        observer::course_reset(\core\event\course_reset_ended::create([
            'courseid' => $course->id, 'context' => \context_course::instance($course->id),
            'other' => ['reset_options' => []],
        ]));
        $this->assertFalse($DB->record_exists('user_preferences', ['name' => celebration::preference((int)$course->id)]));
        $this->assertTrue($DB->record_exists('user_preferences', ['name' => 'block_growth_celebrated_999999']));

        celebration::delete_all_preferences();
        $this->assertFalse($DB->record_exists('user_preferences', ['name' => 'block_growth_celebrated_999999']));
    }
}
