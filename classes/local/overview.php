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

namespace block_growth\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');

/**
 * The teacher's class overview: which students a viewer may see, and their stages.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overview {
    /** @var int Above this many students the block shows only a link, not the stage counts. */
    const BLOCKSUMMARYLIMIT = 200;

    /** @var int Sentinel group id: the viewer may see no students (separate groups, no group of theirs). */
    const NOGROUP = -1;

    /**
     * The group the viewer is limited to, honouring separate groups.
     *
     * @param \stdClass $course
     * @param bool $update Whether to take a group choice from the request (the overview page's menu).
     * @return int Group id, 0 for all students, or NOGROUP.
     */
    public static function group(\stdClass $course, bool $update = false): int {
        $groupid = (int)groups_get_course_group($course, $update);
        $context = \context_course::instance($course->id);
        if (
            !$groupid && groups_get_course_groupmode($course) == SEPARATEGROUPS
                && !has_capability('moodle/site:accessallgroups', $context)
        ) {
            return self::NOGROUP;
        }
        return $groupid;
    }

    /**
     * How many students completion tracks in the group.
     *
     * @param \stdClass $course
     * @param int $groupid From {@see group()}.
     * @return int
     */
    public static function count_students(\stdClass $course, int $groupid): int {
        if ($groupid === self::NOGROUP) {
            return 0;
        }
        return (new \completion_info($course))->get_num_tracked_users('', [], $groupid);
    }

    /**
     * Students completion tracks in the group, sorted by name.
     *
     * @param \stdClass $course
     * @param int $groupid From {@see group()}.
     * @param int $from
     * @param int $num 0 for all.
     * @return \stdClass[] User records with name fields.
     */
    public static function students(\stdClass $course, int $groupid, int $from = 0, int $num = 0): array {
        if ($groupid === self::NOGROUP) {
            return [];
        }
        return (new \completion_info($course))->get_tracked_users(
            '',
            [],
            $groupid,
            'u.lastname ASC, u.firstname ASC, u.id ASC',
            $from,
            $num
        );
    }

    /**
     * Number of students at each stage.
     *
     * @param \stdClass $course
     * @param array $settings From stages::settings().
     * @param int $groupid From {@see group()}.
     * @return int[] Stage index => count, for every stage.
     */
    public static function stage_counts(\stdClass $course, array $settings, int $groupid): array {
        $counts = array_fill(0, count(pack::get($settings['pack'])->stages), 0);
        $userids = array_column(self::students($course, $groupid), 'id');
        foreach (progress::for_users($course, $userids) as $progress) {
            if ($progress && $progress->total > 0) {
                $counts[stages::stage($progress, $settings)]++;
            }
        }
        return $counts;
    }

    /**
     * Stage counts as template data.
     *
     * @param int[] $counts From {@see stage_counts()}.
     * @param array $settings From stages::settings().
     * @return array[]
     */
    public static function counts_for_template(array $counts, array $settings): array {
        $pack = pack::get($settings['pack']);
        $rows = [];
        foreach ($counts as $stage => $count) {
            $rows[] = [
                'stagekey' => $pack->stages[$stage]['key'],
                'name' => $pack->stages[$stage]['name'],
                'count' => $count,
            ];
        }
        return $rows;
    }
}
