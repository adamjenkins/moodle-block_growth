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
use block_growth\local\progress;

/**
 * Event observers: keep the cached progress in step with completion changes.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * An activity or the course was completed (or un-completed): forget that user's cached progress.
     *
     * @param \core\event\base $event course_module_completion_updated or course_completed.
     */
    public static function completion_updated(\core\event\base $event): void {
        if ($event->courseid && $event->relateduserid) {
            progress::invalidate((int)$event->courseid, (int)$event->relateduserid);
        }
    }

    /**
     * A course was reset: completion may be gone, so rebuild the course cache (bumping the
     * revision every cached entry is checked against) and allow the celebration again.
     *
     * @param \core\event\course_reset_ended $event
     */
    public static function course_reset(\core\event\course_reset_ended $event): void {
        rebuild_course_cache((int)$event->courseid, true);
        celebration::delete_course_preferences((int)$event->courseid);
    }

    /**
     * A course was deleted: drop its celebration preferences.
     *
     * @param \core\event\course_deleted $event
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        celebration::delete_course_preferences((int)$event->objectid);
    }
}
