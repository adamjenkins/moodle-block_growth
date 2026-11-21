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

/**
 * English strings for block_growth.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cachedef_progress'] = 'Computed activity completion progress per user per course';
$string['celebration'] = 'You have completed this course!';
$string['celebration_barnyard'] = 'Cock-a-doodle-doo! You have completed this course!';
$string['celebration_tree'] = 'Your tree is in full bloom: you have completed this course!';
$string['classsummary'] = 'Class growth';
$string['configpack'] = 'Theme';
$string['configpack_help'] = 'How students are drawn as they grow: a tree, or a bird in the barnyard. A course has one theme. The first Growth block added to the course sets the theme, the stage thresholds and wilting for every Growth block in the course and for other plugins that show this course\'s students; the same settings on any other Growth block in the course are ignored.';
$string['configsectionflowers'] = 'Flowers for completed sections';
$string['configsectionflowers_help'] = 'Each course section whose tracked activities are all complete adds a flower to the plant (up to eight).';
$string['configthreshold'] = '{$a} from (%)';
$string['configthresholds_desc'] = 'A student starts at the first stage and reaches the second with the first completed activity. Set the percentage of tracked activities at which they reach each later stage. They reach the last stage when every activity, or the course, is complete.';
$string['configtitle'] = 'Custom label';
$string['configtitle_help'] = 'A title for this block in place of "My growth". Leave empty for the default.';
$string['configwiltdays'] = 'Start wilting after this many days without a completion';
$string['configwilting'] = 'Gentle wilting';
$string['configwilting_help'] = 'If enabled, a growing student lapses a little when they have completed nothing for the set number of days, and a little more after twice as many days. The tree\'s leaves turn yellow, then brown and start to fall; the chicken turns into a goose, then a turkey. Growth already earned is never lost, and the next completion brings them straight back.';
$string['defaulttitle'] = 'My growth';
$string['dismiss'] = 'Dismiss';
$string['editcoursesettings'] = 'Edit course settings';
$string['errorthresholds'] = 'Thresholds must be whole numbers from 1 to 99, each higher than the one before.';
$string['errorwiltdays'] = 'Enter at least 1 day.';
$string['growth:addinstance'] = 'Add a new Growth block';
$string['growth:myaddinstance'] = 'Add a new Growth block to the Dashboard';
$string['growth:viewoverview'] = 'View the class overview of students\' plants';
$string['lapsedmoretext'] = 'You have not completed anything for a long while. Complete an activity to get growing again.';
$string['lapsedmoretext_barnyard'] = 'Gobble! Your goose has turned into a turkey. Complete an activity to get your chicken back.';
$string['lapsedmoretext_tree'] = 'Your tree is losing its leaves. Complete an activity to bring it back to life.';
$string['lapsedmoretextother'] = 'Lapsed for a long while: nothing completed for some time.';
$string['lapsedmoretextother_barnyard'] = 'Turned into a turkey: nothing completed for a long while.';
$string['lapsedmoretextother_tree'] = 'Losing its leaves: nothing completed for a long while.';
$string['lapsedtext'] = 'You have not completed anything for a while. Complete an activity to get growing again.';
$string['lapsedtext_barnyard'] = 'Honk! Your chicken has turned into a goose. Complete an activity to turn it back.';
$string['lapsedtext_tree'] = 'Your tree\'s leaves are turning yellow. Complete an activity to perk it up.';
$string['lapsedtextother'] = 'Lapsed: nothing completed recently.';
$string['lapsedtextother_barnyard'] = 'Turned into a goose: nothing completed recently.';
$string['lapsedtextother_tree'] = 'Yellow leaves: nothing completed recently.';
$string['nocourses'] = 'None of your courses tracks activity completion yet, so there is nothing to grow from.';
$string['nostudents'] = 'No students to show.';
$string['notracking'] = 'This plant grows as students complete activities, but this course has no activity completion tracking, so students see nothing here.';
$string['notracking_howto'] = 'To use it, enable completion tracking in the course settings (Completion tracking section), then set completion conditions on the activities that should count.';
$string['notracking_site'] = 'Completion tracking is disabled for the whole site. A site administrator can enable it in Site administration > Advanced features.';
$string['overviewintro'] = 'Each student\'s plant grows as they complete tracked activities. Students only ever see their own plant.';
$string['overviewtitle'] = 'Class growth overview';
$string['pack_barnyard'] = 'Barnyard';
$string['pack_tree'] = 'Tree';
$string['pluginname'] = 'Growth';
$string['privacy:metadata:core_completion'] = 'The plant is computed from the activity and course completion data that core stores.';
$string['privacy:metadata:preference:celebrated'] = 'Whether the user has dismissed the course-completion celebration in a course (one preference per course).';
$string['progresstext'] = 'You\'ve grown: {$a->completed} of {$a->total} activities complete';
$string['progresstextother'] = '{$a->completed} of {$a->total} activities complete';
$string['sectionstext'] = 'Sections complete: {$a}';
$string['stage'] = 'Stage';
$string['stage_chick'] = 'Chick';
$string['stage_chicken'] = 'Full-grown chicken';
$string['stage_egg'] = 'Egg';
$string['stage_fulltree'] = 'Full tree in bloom';
$string['stage_hatching'] = 'Hatching egg';
$string['stage_sapling'] = 'Sapling';
$string['stage_seed'] = 'Seed';
$string['stage_seedling'] = 'Seedling';
$string['stage_sprout'] = 'Sprout';
$string['stage_youngchicken'] = 'Young chicken';
$string['stage_youngtree'] = 'Young tree';
$string['stagetext'] = 'Stage: {$a}';
$string['studentplants'] = 'Students\' plants';
$string['students'] = 'Students';
$string['viewoverview'] = 'View class overview';
