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

use block_growth\local\pack;
use block_growth\output\plant;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');

/**
 * Tests for the public API other plugins use, and for every pack's templates.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_growth\api
 * @covers     \block_growth\local\pack
 */
final class api_test extends \advanced_testcase {
    /**
     * A tracked course with three manual pages and two students.
     *
     * @return array [course, cms, student1, student2]
     */
    private function tracked_course(): array {
        global $CFG;
        $CFG->enablecompletion = 1;
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1, 'summary' => '']);
        $cms = [];
        foreach ([1, 2, 3] as $i) {
            $page = $gen->create_module('page', [
                'course' => $course->id,
                'name' => 'Page ' . $i,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
            $cms[] = get_fast_modinfo($course)->get_cm($page->cmid);
        }
        $s1 = $gen->create_and_enrol($course, 'student');
        $s2 = $gen->create_and_enrol($course, 'student');
        return [get_course($course->id), $cms, $s1, $s2];
    }

    /**
     * Add a course-context Growth block with the given config.
     *
     * @param \stdClass $course
     * @param array $config
     * @return \stdClass block_instances record
     */
    private function add_block(\stdClass $course, array $config = []): \stdClass {
        global $DB;
        $record = $this->getDataGenerator()->create_block('growth', [
            'parentcontextid' => \context_course::instance($course->id)->id,
            'pagetypepattern' => 'course-view-*',
        ]);
        if ($config) {
            $DB->set_field('block_instances', 'configdata', base64_encode(serialize((object)$config)), ['id' => $record->id]);
        }
        return $DB->get_record('block_instances', ['id' => $record->id]);
    }

    public function test_is_configured(): void {
        $this->resetAfterTest();
        [$course] = $this->tracked_course();
        $this->assertFalse(api::is_configured((int)$course->id), 'no block yet');
        $this->add_block($course);
        $this->assertTrue(api::is_configured((int)$course->id));

        $untracked = $this->getDataGenerator()->create_course(['enablecompletion' => 0, 'summary' => '']);
        $this->add_block($untracked);
        $this->assertFalse(api::is_configured((int)$untracked->id), 'block but no completion tracking');
    }

    public function test_course_pack_comes_from_the_first_block(): void {
        $this->resetAfterTest();
        [$course] = $this->tracked_course();
        $this->assertSame('tree', api::get_course_pack((int)$course->id)->id, 'default without a block');

        $this->add_block($course, ['pack' => 'barnyard']);
        $this->add_block($course, ['pack' => 'tree']);
        $pack = api::get_course_pack((int)$course->id);
        $this->assertSame('barnyard', $pack->id);
        $this->assertSame('Barnyard', $pack->name);
        $this->assertTrue($pack->haslapsed);
        $this->assertSame('block_growth/packs/barnyard/plant', $pack->template);
        $this->assertSame('block_growth/packs/barnyard/scene', $pack->scene['template']);
        $this->assertCount(5, $pack->stages);
        $this->assertSame(['key' => 'egg', 'name' => 'Egg'], $pack->stages[0]);
        $this->assertNotEmpty($pack->scene['slots']);
        foreach ($pack->scene['slots'] as $slot) {
            $this->assertSame(['x', 'y', 'scale'], array_keys($slot));
            $this->assertGreaterThanOrEqual(0, $slot['x']);
            $this->assertLessThanOrEqual(1, $slot['y']);
        }
    }

    public function test_user_and_course_stages(): void {
        $this->resetAfterTest();
        [$course, $cms, $s1, $s2] = $this->tracked_course();
        $this->add_block($course, ['pack' => 'barnyard', 'wilting' => 1, 'wiltdays' => 3]);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $completion = new \completion_info($course);
        $completion->update_state($cms[0], COMPLETION_COMPLETE, $s1->id);
        $completion->update_state($cms[1], COMPLETION_COMPLETE, $s1->id);

        $stage = api::get_user_stage((int)$course->id, (int)$s1->id);
        // 2 of 3 = 66%: under the 67% young chicken threshold, so a chick.
        $this->assertSame([
            'stage' => 2, 'stagekey' => 'chick', 'stagename' => 'Chick', 'lapsed' => false, 'lapselevel' => 0,
            'percent' => 66, 'completed' => 2, 'total' => 3,
        ], $stage);
        $this->assertNull(api::get_user_stage((int)$course->id, (int)$teacher->id), 'teachers are not tracked');

        $all = api::get_course_stages((int)$course->id);
        $this->assertEqualsCanonicalizing([(int)$s1->id, (int)$s2->id], array_keys($all));
        $this->assertSame('egg', $all[(int)$s2->id]['stagekey']);

        $some = api::get_course_stages((int)$course->id, [(int)$s2->id, (int)$teacher->id]);
        $this->assertSame([(int)$s2->id], array_keys($some));

        // The next completion is seen straight away (the observer clears the cache).
        $completion->update_state($cms[0], COMPLETION_COMPLETE, $s2->id);
        $this->assertSame('hatching', api::get_course_stages((int)$course->id, [(int)$s2->id])[(int)$s2->id]['stagekey']);
    }

    public function test_lapsed_after_inactivity(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $cms, $s1] = $this->tracked_course();
        $this->add_block($course, ['pack' => 'barnyard', 'wilting' => 1, 'wiltdays' => 3]);
        (new \completion_info($course))->update_state($cms[0], COMPLETION_COMPLETE, $s1->id);
        $DB->set_field('course_modules_completion', 'timemodified', time() - 5 * DAYSECS, ['userid' => $s1->id]);
        \cache::make('core', 'completion')->purge();
        \block_growth\local\progress::invalidate((int)$course->id, (int)$s1->id);
        $stage = api::get_user_stage((int)$course->id, (int)$s1->id);
        $this->assertTrue($stage['lapsed']);
        $this->assertSame(1, $stage['lapselevel'], '5 days: past 3, not past 6');
        $this->assertSame('hatching', $stage['stagekey'], 'lapsing never takes growth away');

        $DB->set_field('course_modules_completion', 'timemodified', time() - 7 * DAYSECS, ['userid' => $s1->id]);
        \cache::make('core', 'completion')->purge();
        \block_growth\local\progress::invalidate((int)$course->id, (int)$s1->id);
        $stage = api::get_user_stage((int)$course->id, (int)$s1->id);
        $this->assertTrue($stage['lapsed']);
        $this->assertSame(2, $stage['lapselevel'], '7 days: past twice 3');
        $this->assertSame('hatching', $stage['stagekey']);
    }

    public function test_every_pack_template_renders(): void {
        $this->resetAfterTest();
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $output = $page->get_renderer('block_growth');
        foreach (pack::all() as $pack) {
            foreach (array_keys($pack->stages) as $stage) {
                foreach ([0, 1, 2] as $level) {
                    $html = $output->render_from_template($pack->template, plant::art_context($pack, $stage, $level, 2));
                    $this->assertStringContainsString('<svg', $html, "$pack->id $stage");
                    $this->assertStringContainsString('aria-hidden="true"', $html);
                    $this->assertStringNotContainsString('[[', $html);
                    $this->assertSame($level > 0, strpos($html, 'block-growth-lapsed') !== false);
                    $this->assertSame($level > 1, strpos($html, 'block-growth-lapsedmore') !== false);
                }
            }
            $scene = $output->render_from_template($pack->scene['template'], ['width' => 640, 'height' => 320]);
            $this->assertStringContainsString('width="640"', $scene);
            $this->assertStringNotContainsString(' id="', $scene, 'scenes use no ids');
        }
        // The barnyard draws a goose for a lapsed chick, a turkey after twice as long, and neither otherwise.
        $barnyard = pack::get('barnyard');
        $draw = fn(int $level) => $output->render_from_template($barnyard->template, plant::art_context($barnyard, 2, $level));
        $this->assertStringNotContainsString('block-growth-goose', $draw(0));
        $this->assertStringNotContainsString('block-growth-turkey', $draw(0));
        $this->assertStringContainsString('block-growth-goose', $draw(1));
        $this->assertStringNotContainsString('block-growth-turkey', $draw(1));
        $this->assertStringContainsString('block-growth-turkey', $draw(2));
        $this->assertStringNotContainsString('block-growth-goose', $draw(2));
        // The tree's leaves fall only at the deeper lapse.
        $tree = pack::get('tree');
        $this->assertStringNotContainsString(
            'block-growth-falling',
            $output->render_from_template($tree->template, plant::art_context($tree, 3, 1))
        );
        $this->assertStringContainsString(
            'block-growth-falling',
            $output->render_from_template($tree->template, plant::art_context($tree, 3, 2))
        );
    }
}
