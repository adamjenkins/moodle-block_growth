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

namespace block_growth\privacy;

use block_growth\local\celebration;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Privacy provider for block_growth.
 *
 * The plant is computed from core's completion data; the plugin stores only a
 * per-course "celebration dismissed" user preference. Computed progress is held
 * in a MUC cache, which is derived data and expires on its own.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the data used.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_subsystem_link('core_completion', [], 'privacy:metadata:core_completion');
        $collection->add_user_preference(celebration::PREFIX . '<courseid>', 'privacy:metadata:preference:celebrated');
        return $collection;
    }

    /**
     * Export the user's preferences.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid) {
        $preferences = get_user_preferences(null, null, $userid);
        foreach ($preferences as $name => $value) {
            if (strpos($name, celebration::PREFIX) !== 0) {
                continue;
            }
            writer::export_user_preference(
                'block_growth',
                $name,
                $value,
                get_string('privacy:metadata:preference:celebrated', 'block_growth')
            );
        }
    }
}
