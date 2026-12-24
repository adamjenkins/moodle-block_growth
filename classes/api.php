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
 * Public API for other plugins: a course's theme pack and its students' stages.
 *
 * This class is the stable contract; everything under \block_growth\local is internal.
 * One pack per course: the course-context Growth block with the lowest id holds the pack,
 * thresholds and wilting settings for the whole course. Results come from the per-user
 * progress cache, which the completion observers invalidate, so a call after a completion
 * is fresh.
 *
 * Stage arrays have the keys: stage (int index into the pack's stages), stagekey,
 * stagename, lapsed (bool), lapselevel (int: 0 active, 1 lapsed, 2 lapsed for twice the
 * wilting days; lapsed is lapselevel > 0), percent (int, floored), completed (int), total (int).
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api {
    /**
     * Whether the course has a Growth block and completion tracking to grow from.
     *
     * @param int $courseid
     * @return bool
     */
    public static function is_configured(int $courseid): bool {
        if (!self::primary_instance($courseid)) {
            return false;
        }
        return progress::course_has_tracking(get_course($courseid));
    }

    /**
     * The course's theme pack (the default pack when the course has no Growth block).
     *
     * @param int $courseid
     * @return pack
     */
    public static function get_course_pack(int $courseid): pack {
        return pack::get(self::course_settings($courseid)['pack']);
    }

    /**
     * One student's stage.
     *
     * @param int $courseid
     * @param int $userid
     * @return array|null Stage array, or null if the user is not tracked or has no visible tracked activity.
     */
    public static function get_user_stage(int $courseid, int $userid): ?array {
        $course = get_course($courseid);
        return self::stage_for(progress::for_user($course, $userid), self::course_settings($courseid));
    }

    /**
     * Stages for many students.
     *
     * @param int $courseid
     * @param int[]|null $userids Null for every user completion tracks in the course.
     * @return array[] userid => stage array; untracked users are left out.
     */
    public static function get_course_stages(int $courseid, ?array $userids = null): array {
        $course = get_course($courseid);
        $settings = self::course_settings($courseid);
        if ($userids === null) {
            $userids = array_keys((new \completion_info($course))->get_tracked_users());
        }
        $stages = [];
        foreach (progress::for_users($course, $userids) as $userid => $progress) {
            $stage = self::stage_for($progress, $settings);
            if ($stage !== null) {
                $stages[$userid] = $stage;
            }
        }
        return $stages;
    }

    /**
     * The settings that apply to a course: those of its primary Growth block, else the defaults.
     *
     * @param int $courseid
     * @return array From stages::settings().
     */
    public static function course_settings(int $courseid): array {
        $record = self::primary_instance($courseid);
        $config = null;
        if ($record && !empty($record->configdata)) {
            $decoded = unserialize_object(base64_decode($record->configdata));
            $config = $decoded instanceof \stdClass ? $decoded : null;
        }
        return stages::settings($config);
    }

    /**
     * The course-context Growth block with the lowest id.
     *
     * @param int $courseid
     * @return \stdClass|null block_instances record
     */
    public static function primary_instance(int $courseid): ?\stdClass {
        global $DB;
        if ($courseid == SITEID) {
            return null;
        }
        $context = \context_course::instance($courseid, IGNORE_MISSING);
        if (!$context) {
            return null;
        }
        $conditions = ['blockname' => 'growth', 'parentcontextid' => $context->id];
        $records = $DB->get_records('block_instances', $conditions, 'id ASC', '*', 0, 1);
        return $records ? reset($records) : null;
    }

    /**
     * Stage array for a user's progress.
     *
     * @param progress|null $progress Null for a user completion does not track.
     * @param array $settings
     * @return array|null
     */
    protected static function stage_for(?progress $progress, array $settings): ?array {
        if (!$progress || $progress->total === 0) {
            return null;
        }
        $pack = pack::get($settings['pack']);
        $stage = stages::stage($progress, $settings);
        $level = stages::lapse_level($progress, $settings);
        return [
            'stage' => $stage,
            'stagekey' => $pack->stages[$stage]['key'],
            'stagename' => $pack->stages[$stage]['name'],
            'lapsed' => $level > 0,
            'lapselevel' => $level,
            'percent' => (int)floor($progress->percentage()),
            'completed' => $progress->completed,
            'total' => $progress->total,
        ];
    }
}
