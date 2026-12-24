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
 * Computes (and caches) one user's activity completion progress in one course.
 *
 * Only activities with completion tracking enabled count, and only those the user
 * can actually see and open: hidden, stealth and restricted activities are left out
 * of the total, so they never count against the student.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progress {
    /** @var int Seconds a cached entry is trusted, to catch time- and group-based availability changes. */
    const MAXAGE = 600;

    /** @var int Users read from and written to the cache together by {@see for_users()}. */
    const CHUNK = 100;

    /** @var int Total tracked activities the user can see. */
    public $total = 0;

    /** @var int Tracked activities the user has completed. */
    public $completed = 0;

    /** @var int Sections in which every tracked activity is complete. */
    public $sectionscompleted = 0;

    /** @var int Time of the user's most recent activity completion, 0 for none. */
    public $lastcompletion = 0;

    /** @var bool Whether the user has completed the course (course completion, or every activity). */
    public $coursecomplete = false;

    /**
     * Whether completion tracking can produce a plant for this course at all.
     *
     * @param \stdClass $course
     * @return bool True if completion is enabled and at least one activity is tracked.
     */
    public static function course_has_tracking(\stdClass $course): bool {
        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return false;
        }
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            if ($cm->completion != COMPLETION_TRACKING_NONE && !$cm->deletioninprogress) {
                return true;
            }
        }
        return false;
    }

    /**
     * Progress for a user in a course, from the cache when it is still fresh.
     *
     * @param \stdClass $course
     * @param int $userid
     * @return progress|null Null when completion is off or the user is not tracked.
     */
    public static function for_user(\stdClass $course, int $userid): ?progress {
        return self::for_users($course, [$userid])[$userid];
    }

    /**
     * Progress for many users in a course, with one cache read and one cache write per {@see CHUNK} users.
     *
     * Chunks keep the time between computing an entry and storing it short: a completion in between
     * would clear the entry before it is written.
     *
     * @param \stdClass $course
     * @param int[] $userids
     * @return array userid => progress, or null for a user completion does not track; in the order given.
     */
    public static function for_users(\stdClass $course, array $userids): array {
        $cache = \cache::make('block_growth', 'progress');
        $rev = (int)($course->cacherev ?? 0);
        $result = [];
        foreach (array_chunk(array_unique(array_map('intval', $userids)), self::CHUNK) as $chunk) {
            $keys = [];
            foreach ($chunk as $userid) {
                $keys[$userid] = self::cache_key((int)$course->id, $userid);
            }
            $cached = $cache->get_many(array_values($keys));
            $new = [];
            foreach ($keys as $userid => $key) {
                $data = $cached[$key] ?? false;
                if (is_array($data) && $data['cacherev'] === $rev && $data['computed'] > time() - self::MAXAGE) {
                    $result[$userid] = $data['tracked'] ? self::from_array($data) : null;
                    continue;
                }
                $progress = self::compute($course, $userid);
                $data = $progress ? $progress->to_array() : [];
                $data['tracked'] = $progress !== null;
                $data['cacherev'] = $rev;
                $data['computed'] = time();
                $new[$key] = $data;
                $result[$userid] = $progress;
            }
            if ($new) {
                $cache->set_many($new);
            }
        }
        return $result;
    }

    /**
     * Forget a cached entry.
     *
     * @param int $courseid
     * @param int $userid
     */
    public static function invalidate(int $courseid, int $userid): void {
        \cache::make('block_growth', 'progress')->delete(self::cache_key($courseid, $userid));
    }

    /**
     * Compute progress without the cache.
     *
     * @param \stdClass $course
     * @param int $userid
     * @return progress|null Null when completion is off or the user is not tracked.
     */
    public static function compute(\stdClass $course, int $userid): ?progress {
        $completion = new \completion_info($course);
        if (!$completion->is_enabled() || !$completion->is_tracked_user($userid)) {
            return null;
        }

        $progress = new progress();
        $sections = [];
        $modinfo = get_fast_modinfo($course, $userid);
        foreach ($modinfo->get_cms() as $cm) {
            if ($cm->completion == COMPLETION_TRACKING_NONE || $cm->deletioninprogress) {
                continue;
            }
            if (!$cm->uservisible || !$cm->is_visible_on_course_page()) {
                continue;
            }
            $data = $completion->get_data($cm, true, $userid);
            $done = in_array((int)$data->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true);

            $progress->total++;
            $section = (int)$cm->sectionnum;
            $sections[$section] = ($sections[$section] ?? true) && $done;
            if ($done) {
                $progress->completed++;
                $progress->lastcompletion = max($progress->lastcompletion, (int)$data->timemodified);
            }
        }
        $progress->sectionscompleted = count(array_filter($sections));

        if ($completion->has_criteria() && $completion->is_course_complete($userid)) {
            $progress->coursecomplete = true;
        } else {
            $progress->coursecomplete = $progress->total > 0 && $progress->completed >= $progress->total;
        }
        return $progress;
    }

    /**
     * Completion as a percentage of tracked activities (100 once the course is complete).
     *
     * @return float
     */
    public function percentage(): float {
        if ($this->coursecomplete) {
            return 100.0;
        }
        return $this->total ? $this->completed * 100 / $this->total : 0.0;
    }

    /**
     * Cache key for a user and course.
     *
     * @param int $courseid
     * @param int $userid
     * @return string
     */
    protected static function cache_key(int $courseid, int $userid): string {
        return 'c' . $courseid . 'u' . $userid;
    }

    /**
     * Plain array form, for the cache.
     *
     * @return array
     */
    protected function to_array(): array {
        return [
            'total' => $this->total,
            'completed' => $this->completed,
            'sectionscompleted' => $this->sectionscompleted,
            'lastcompletion' => $this->lastcompletion,
            'coursecomplete' => $this->coursecomplete,
        ];
    }

    /**
     * Rebuild from the cached array form.
     *
     * @param array $data
     * @return progress
     */
    protected static function from_array(array $data): progress {
        $progress = new progress();
        $progress->total = (int)$data['total'];
        $progress->completed = (int)$data['completed'];
        $progress->sectionscompleted = (int)$data['sectionscompleted'];
        $progress->lastcompletion = (int)$data['lastcompletion'];
        $progress->coursecomplete = (bool)$data['coursecomplete'];
        return $progress;
    }
}
