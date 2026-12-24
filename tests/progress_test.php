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
use block_growth\local\progress;
use block_growth\local\stages;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');

/**
 * Tests for progress computation, caching, stages and wilting.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_growth\local\progress
 * @covers     \block_growth\local\stages
 * @covers     \block_growth\observer
 */
final class progress_test extends \advanced_testcase {
    /**
     * A course with completion enabled and $count manually completable pages, the first two in section 1.
     *
     * @param int $count
     * @return array [course, cms, student]
     */
    private function make_course(int $count = 4): array {
        global $CFG;
        $CFG->enablecompletion = 1;
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1, 'numsections' => 3, 'summary' => '']);
        $cms = [];
        for ($i = 0; $i < $count; $i++) {
            $page = $gen->create_module('page', [
                'course' => $course->id,
                'section' => $i < 2 ? 1 : 2,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
            $cms[] = get_fast_modinfo($course)->get_cm($page->cmid);
        }
        $student = $gen->create_and_enrol($course, 'student');
        return [get_course($course->id), $cms, $student];
    }

    /**
     * Mark an activity complete for a user through the completion API (fires the event).
     *
     * @param \stdClass $course
     * @param \cm_info $cm
     * @param \stdClass $user
     */
    private function complete(\stdClass $course, \cm_info $cm, \stdClass $user): void {
        (new \completion_info($course))->update_state($cm, COMPLETION_COMPLETE, $user->id);
    }

    public function test_seed_then_growth_through_stages(): void {
        $this->resetAfterTest();
        [$course, $cms, $student] = $this->make_course(4);
        $settings = stages::settings(null);

        $progress = progress::for_user($course, (int)$student->id);
        $this->assertSame(4, $progress->total);
        $this->assertSame(0, $progress->completed);
        $keys = pack::get('tree')->keys();
        $this->assertSame('seed', $keys[stages::stage($progress, $settings)]);

        $expected = ['seedling', 'sapling', 'youngtree', 'fulltree'];
        foreach ($cms as $i => $cm) {
            $this->complete($course, $cm, $student);
            // Read through the cache: the completion observer must have invalidated it.
            $progress = progress::for_user($course, (int)$student->id);
            $this->assertSame($i + 1, $progress->completed);
            $this->assertSame($expected[$i], $keys[stages::stage($progress, $settings)], "after " . ($i + 1));
        }
        $this->assertTrue($progress->coursecomplete);
        $this->assertSame(2, $progress->sectionscompleted);
    }

    public function test_sprout_below_first_threshold(): void {
        $this->resetAfterTest();
        [$course, $cms, $student] = $this->make_course(5);
        $this->complete($course, $cms[0], $student);
        $progress = progress::for_user($course, (int)$student->id);
        // 1 of 5 = 20%, under the default 25% seedling threshold.
        $this->assertSame('sprout', pack::get('tree')->keys()[stages::stage($progress, stages::settings(null))]);
        // A section with only some activities complete is no milestone.
        $this->assertSame(0, $progress->sectionscompleted);
    }

    public function test_custom_thresholds(): void {
        $progress = new progress();
        $progress->total = 10;
        $progress->completed = 3;
        $settings = stages::settings((object)['thresholdseedling' => 10, 'thresholdsapling' => 20, 'thresholdyoungtree' => 30]);
        $this->assertSame(4, stages::stage($progress, $settings));

        // Invalid (descending) thresholds fall back to the defaults: 30% is a seedling.
        $settings = stages::settings((object)['thresholdseedling' => 60, 'thresholdsapling' => 20, 'thresholdyoungtree' => 30]);
        $this->assertSame(25, $settings['thresholds']['seedling']);
        $this->assertSame(2, stages::stage($progress, $settings));

        $this->assertTrue(stages::valid_thresholds([1, 2, 99]));
        $this->assertFalse(stages::valid_thresholds([0, 50, 75]));
        $this->assertFalse(stages::valid_thresholds([25, 25, 75]));
        $this->assertFalse(stages::valid_thresholds([25, 50, 100]));
    }

    public function test_hidden_and_restricted_activities_do_not_count(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $cms, $student] = $this->make_course(3);
        set_coursemodule_visible($cms[0]->id, 0);
        $availability = json_encode(\core_availability\tree::get_root_json(
            [\availability_date\condition::get_json('>=', time() + WEEKSECS)],
            \core_availability\tree::OP_AND,
            false
        ));
        $DB->set_field('course_modules', 'availability', $availability, ['id' => $cms[1]->id]);
        rebuild_course_cache($course->id, true);
        $course = get_course($course->id);

        $progress = progress::for_user($course, (int)$student->id);
        $this->assertSame(1, $progress->total);
    }

    public function test_no_completion_tracking(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 0, 'summary' => '']);
        $gen->create_module('page', ['course' => $course->id]);
        $student = $gen->create_and_enrol($course, 'student');
        $this->assertFalse(progress::course_has_tracking($course));
        $this->assertNull(progress::for_user($course, (int)$student->id));

        // Completion enabled but no activity tracked.
        $course2 = $gen->create_course(['enablecompletion' => 1, 'summary' => '']);
        $gen->create_module('page', ['course' => $course2->id, 'completion' => COMPLETION_TRACKING_NONE]);
        $this->assertFalse(progress::course_has_tracking($course2));
    }

    public function test_untracked_user_gets_nothing(): void {
        $this->resetAfterTest();
        [$course] = $this->make_course(1);
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->assertNull(progress::for_user($course, (int)$teacher->id));
    }

    public function test_wilting_is_gentle(): void {
        $progress = new progress();
        $progress->total = 4;
        $progress->completed = 2;
        $progress->lastcompletion = 1000000;
        $now = 1000000 + 15 * DAYSECS;

        $off = stages::settings(null);
        $this->assertFalse(stages::wilted($progress, $off, $now), 'off by default');

        $on = stages::settings((object)['wilting' => 1, 'wiltdays' => 14]);
        $this->assertTrue(stages::wilted($progress, $on, $now));
        $this->assertFalse(stages::wilted($progress, $on, 1000000 + 13 * DAYSECS), 'recent completion');
        $this->assertSame(0, stages::lapse_level($progress, $on, 1000000 + 13 * DAYSECS));
        $this->assertSame(1, stages::lapse_level($progress, $on, $now));
        $this->assertSame(1, stages::lapse_level($progress, $on, 1000000 + 28 * DAYSECS), 'level 2 only after twice the days');
        $this->assertSame(2, stages::lapse_level($progress, $on, 1000000 + 29 * DAYSECS));
        $this->assertSame(2, stages::lapse_level($progress, $on, 1000000 + 400 * DAYSECS), 'never deeper than 2');
        // Wilting never changes the stage.
        $this->assertSame(stages::stage($progress, $off), stages::stage($progress, $on));

        $progress->completed = 4;
        $progress->coursecomplete = true;
        $this->assertFalse(stages::wilted($progress, $on, $now), 'a full tree does not wilt');
    }

    public function test_cache_reused_until_invalidated(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $cms, $student] = $this->make_course(2);
        progress::for_user($course, (int)$student->id);

        // A completion written behind the API's back is not seen while the cache is fresh...
        $DB->insert_record('course_modules_completion', (object)[
            'coursemoduleid' => $cms[0]->id, 'userid' => $student->id,
            'completionstate' => COMPLETION_COMPLETE, 'timemodified' => time(),
        ]);
        \cache::make('core', 'completion')->purge();
        $this->assertSame(0, progress::for_user($course, (int)$student->id)->completed);
        // ...and is after invalidation.
        progress::invalidate((int)$course->id, (int)$student->id);
        $this->assertSame(1, progress::for_user($course, (int)$student->id)->completed);
    }

    public function test_many_users_match_one_by_one(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $cms, $first] = $this->make_course(4);
        $gen = $this->getDataGenerator();
        $second = $gen->create_and_enrol($course, 'student');
        $third = $gen->create_and_enrol($course, 'student');
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $this->complete($course, $cms[0], $first);
        $this->complete($course, $cms[1], $first);
        $this->complete($course, $cms[2], $second);

        // Two are cached already: a student and an untracked user.
        progress::for_user($course, (int)$first->id);
        progress::for_user($course, (int)$teacher->id);
        $ids = [(int)$third->id, (int)$first->id, (int)$teacher->id, (int)$second->id];
        $many = progress::for_users($course, array_merge($ids, [(string)$first->id]));
        $this->assertSame($ids, array_keys($many), 'Everyone once, in the order asked for.');
        $this->assertSame(0, $many[$third->id]->completed);
        $this->assertSame(2, $many[$first->id]->completed);
        $this->assertSame(1, $many[$first->id]->sectionscompleted);
        $this->assertNull($many[$teacher->id]);
        $this->assertSame(1, $many[$second->id]->completed);
        foreach ($ids as $id) {
            $this->assertEquals(progress::compute($course, $id), $many[$id]);
            $this->assertEquals(progress::for_user($course, $id), $many[$id]);
        }

        // Every answer was stored: a completion written behind the API's back stays unseen until invalidated.
        $DB->insert_record('course_modules_completion', (object)[
            'coursemoduleid' => $cms[0]->id, 'userid' => $third->id,
            'completionstate' => COMPLETION_COMPLETE, 'timemodified' => time(),
        ]);
        \cache::make('core', 'completion')->purge();
        $this->assertSame(0, progress::for_users($course, $ids)[$third->id]->completed);
        progress::invalidate((int)$course->id, (int)$third->id);
        $this->assertSame(1, progress::for_users($course, $ids)[$third->id]->completed);

        $this->assertSame([], progress::for_users($course, []));
    }

    public function test_more_users_than_one_chunk(): void {
        $this->resetAfterTest();
        [$course] = $this->make_course(1);
        $ids = [];
        for ($i = 0; $i <= progress::CHUNK; $i++) {
            $ids[] = (int)$this->getDataGenerator()->create_and_enrol($course, 'student')->id;
        }
        $many = progress::for_users($course, $ids);
        $this->assertSame($ids, array_keys($many));
        $this->assertCount(progress::CHUNK + 1, array_filter($many));
    }

    public function test_packs_discovered(): void {
        $packs = pack::all();
        $this->assertSame(['barnyard', 'butterfly', 'city', 'dragon', 'snowman', 'space', 'tree'], array_keys($packs));
        // A removed or unknown pack id (reef was removed) falls back to the default.
        $this->assertSame('tree', pack::get('reef')->id);
        // Stage keys are unique across packs, and every pack has all its own strings.
        $keys = array_merge(...array_map(fn(pack $p) => $p->keys(), array_values($packs)));
        $this->assertSame(count($keys), count(array_unique($keys)));
        $sm = get_string_manager();
        foreach ($packs as $id => $p) {
            $this->assertTrue($p->haslapsed, $id);
            $names = ['pack_', 'celebration_', 'lapsedtext_', 'lapsedtextother_', 'lapsedmoretext_', 'lapsedmoretextother_'];
            foreach ($names as $prefix) {
                $this->assertTrue($sm->string_exists($prefix . $id, 'block_growth'), $prefix . $id);
            }
            foreach ($p->keys() as $key) {
                $this->assertTrue($sm->string_exists('stage_' . $key, 'block_growth'), 'stage_' . $key);
            }
        }
        $this->assertSame(['egg', 'hatching', 'chick', 'youngchicken', 'chicken'], $packs['barnyard']->keys());
        $this->assertSame(['chick' => 34, 'youngchicken' => 67], $packs['barnyard']->thresholds);
        $this->assertSame('tree', stages::settings((object)['pack' => 'nosuchpack'])['pack']);
        $this->assertSame('Hatching egg', $packs['barnyard']->stages[1]['name']);
    }

    public function test_barnyard_stages_and_thresholds(): void {
        $progress = new progress();
        $progress->total = 10;
        $settings = stages::settings((object)['pack' => 'barnyard']);
        $expected = [0 => 0, 1 => 1, 3 => 1, 4 => 2, 6 => 2, 7 => 3, 9 => 3];
        foreach ($expected as $completed => $stage) {
            $progress->completed = $completed;
            $this->assertSame($stage, stages::stage($progress, $settings), "$completed of 10");
        }
        $progress->completed = 10;
        $progress->coursecomplete = true;
        $this->assertSame(4, stages::stage($progress, $settings));

        // Custom barnyard thresholds; tree thresholds in the same config are ignored.
        $settings = stages::settings((object)['pack' => 'barnyard', 'thresholdchick' => 10, 'thresholdyoungchicken' => 20,
            'thresholdseedling' => 90]);
        $progress->coursecomplete = false;
        $progress->completed = 2;
        $this->assertSame(3, stages::stage($progress, $settings));
    }
}
