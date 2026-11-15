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
 * Privacy provider tests for block_growth.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_growth\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('block_growth'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertContains('core_completion', $names);
        $this->assertContains(celebration::PREFIX . '<courseid>', $names);
    }

    public function test_export_user_preferences(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        set_user_preference(celebration::preference(12), 1, $user);
        set_user_preference(celebration::preference(13), 1, $other);
        set_user_preference('some_other_pref', 'x', $user);

        provider::export_user_preferences((int)$user->id);
        $prefs = writer::with_context(\context_system::instance())->get_user_preferences('block_growth');
        $this->assertObjectHasProperty(celebration::preference(12), $prefs);
        $this->assertObjectNotHasProperty(celebration::preference(13), $prefs);
        $this->assertObjectNotHasProperty('some_other_pref', $prefs);
        $this->assertEquals(1, $prefs->{celebration::preference(12)}->value);
    }
}
