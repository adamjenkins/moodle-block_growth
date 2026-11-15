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

/**
 * The course-completion celebration and the preference that dismisses it.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class celebration {
    /** @var string Preference name prefix; the course id follows. */
    const PREFIX = 'block_growth_celebrated_';

    /**
     * Preference name for a course.
     *
     * @param int $courseid
     * @return string
     */
    public static function preference(int $courseid): string {
        return self::PREFIX . $courseid;
    }

    /**
     * Whether the user has dismissed the celebration for a course.
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function dismissed(int $courseid, int $userid): bool {
        return (bool)get_user_preferences(self::preference($courseid), 0, $userid);
    }

    /**
     * Delete every user's dismissal for one course, so a reset course can be celebrated again.
     *
     * @param int $courseid
     */
    public static function delete_course_preferences(int $courseid): void {
        global $DB;
        $name = self::preference($courseid);
        $userids = $DB->get_fieldset_select('user_preferences', 'userid', 'name = :name', ['name' => $name]);
        $DB->delete_records('user_preferences', ['name' => $name]);
        foreach ($userids as $userid) {
            mark_user_preferences_changed($userid);
        }
    }

    /**
     * Delete every dismissal, for uninstall.
     */
    public static function delete_all_preferences(): void {
        global $DB;
        $select = $DB->sql_like('name', ':name');
        $params = ['name' => $DB->sql_like_escape(self::PREFIX) . '%'];
        $userids = array_unique($DB->get_fieldset_select('user_preferences', 'userid', $select, $params));
        $DB->delete_records_select('user_preferences', $select, $params);
        foreach ($userids as $userid) {
            mark_user_preferences_changed($userid);
        }
    }
}
