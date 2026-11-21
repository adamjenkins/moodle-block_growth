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
$string['celebration_butterfly'] = 'Your butterfly has spread its wings! You\'ve completed the course.';
$string['celebration_city'] = 'Your skyscraper is finished! You\'ve completed the course.';
$string['celebration_dragon'] = 'Your dragon is fully grown and spreading its wings! You\'ve completed the course.';
$string['celebration_reef'] = 'Your reef is thriving and a sea turtle has come to visit! You\'ve completed the course.';
$string['celebration_snowman'] = 'Your snow family is complete! You\'ve completed the course.';
$string['celebration_space'] = 'Your colony is glowing with light! You\'ve completed the course.';
$string['celebration_tree'] = 'Your tree is in full bloom: you have completed this course!';
$string['classsummary'] = 'Class growth';
$string['configpack'] = 'Theme';
$string['configpack_help'] = 'How students are drawn as they grow: a tree, a bird in the barnyard, a butterfly, a coral reef, a building in the city, a dragon, a space colony or a snowman. A course has one theme. The first Growth block added to the course sets the theme, the stage thresholds and wilting for every Growth block in the course and for other plugins that show this course\'s students; the same settings on any other Growth block in the course are ignored.';
$string['configsectionflowers'] = 'Flowers for completed sections';
$string['configsectionflowers_help'] = 'Each course section whose tracked activities are all complete adds a flower to the plant (up to eight).';
$string['configthreshold'] = '{$a} from (%)';
$string['configthresholds_desc'] = 'A student starts at the first stage and reaches the second with the first completed activity. Set the percentage of tracked activities at which they reach each later stage. They reach the last stage when every activity, or the course, is complete.';
$string['configtitle'] = 'Custom label';
$string['configtitle_help'] = 'A title for this block in place of "My growth". Leave empty for the default.';
$string['configwiltdays'] = 'Start wilting after this many days without a completion';
$string['configwilting'] = 'Gentle wilting';
$string['configwilting_help'] = 'If enabled, a growing student lapses a little when they have completed nothing for the set number of days, and a little more after twice as many days. Each theme shows it its own way: for example, the tree\'s leaves turn yellow, then brown and start to fall, and the chicken turns into a goose, then a turkey. The text under the picture always says so too. Growth already earned is never lost, and the next completion brings them straight back.';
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
$string['lapsedmoretext_butterfly'] = 'Your butterfly-to-be has stopped to rest. Complete an activity to get it growing again.';
$string['lapsedmoretext_city'] = 'Your building has been boarded up. Complete an activity to reopen it.';
$string['lapsedmoretext_dragon'] = 'Your dragon has curled up and fallen fast asleep. Complete an activity to wake it up.';
$string['lapsedmoretext_reef'] = 'Your coral has turned white and is crumbling. Complete an activity to help it recover.';
$string['lapsedmoretext_snowman'] = 'Your snowman has melted into a puddle. Complete an activity to build it again.';
$string['lapsedmoretext_space'] = 'Your colony has gone dark and dusty. Complete an activity to switch the lights back on.';
$string['lapsedmoretext_tree'] = 'Your tree is losing its leaves. Complete an activity to bring it back to life.';
$string['lapsedmoretextother'] = 'Lapsed for a long while: nothing completed for some time.';
$string['lapsedmoretextother_barnyard'] = 'Turned into a turkey: nothing completed for a long while.';
$string['lapsedmoretextother_butterfly'] = 'Resting: nothing completed for a long while.';
$string['lapsedmoretextother_city'] = 'Boarded up: nothing completed for a long while.';
$string['lapsedmoretextother_dragon'] = 'Fast asleep: nothing completed for a long while.';
$string['lapsedmoretextother_reef'] = 'White, crumbling coral: nothing completed for a long while.';
$string['lapsedmoretextother_snowman'] = 'Melted: nothing completed for a long while.';
$string['lapsedmoretextother_space'] = 'Dark and dusty: nothing completed for a long while.';
$string['lapsedmoretextother_tree'] = 'Losing its leaves: nothing completed for a long while.';
$string['lapsedtext'] = 'You have not completed anything for a while. Complete an activity to get growing again.';
$string['lapsedtext_barnyard'] = 'Honk! Your chicken has turned into a goose. Complete an activity to turn it back.';
$string['lapsedtext_butterfly'] = 'Your butterfly-to-be is fading. Complete an activity to brighten it up.';
$string['lapsedtext_city'] = 'Building work has stopped on your site. Complete an activity to get it going again.';
$string['lapsedtext_dragon'] = 'Your dragon is getting sleepy. Complete an activity to wake it up.';
$string['lapsedtext_reef'] = 'Your coral is turning pale. Complete an activity to bring its colour back.';
$string['lapsedtext_snowman'] = 'Your snowman is starting to melt. Complete an activity to cool it down.';
$string['lapsedtext_space'] = 'The lights in your colony are flickering. Complete an activity to power it back up.';
$string['lapsedtext_tree'] = 'Your tree\'s leaves are turning yellow. Complete an activity to perk it up.';
$string['lapsedtextother'] = 'Lapsed: nothing completed recently.';
$string['lapsedtextother_barnyard'] = 'Turned into a goose: nothing completed recently.';
$string['lapsedtextother_butterfly'] = 'Fading: nothing completed recently.';
$string['lapsedtextother_city'] = 'Work stopped: nothing completed recently.';
$string['lapsedtextother_dragon'] = 'Sleepy: nothing completed recently.';
$string['lapsedtextother_reef'] = 'Pale coral: nothing completed recently.';
$string['lapsedtextother_snowman'] = 'Dripping: nothing completed recently.';
$string['lapsedtextother_space'] = 'Flickering lights: nothing completed recently.';
$string['lapsedtextother_tree'] = 'Yellow leaves: nothing completed recently.';
$string['nocourses'] = 'None of your courses tracks activity completion yet, so there is nothing to grow from.';
$string['nostudents'] = 'No students to show.';
$string['notracking'] = 'This plant grows as students complete activities, but this course has no activity completion tracking, so students see nothing here.';
$string['notracking_howto'] = 'To use it, enable completion tracking in the course settings (Completion tracking section), then set completion conditions on the activities that should count.';
$string['notracking_site'] = 'Completion tracking is disabled for the whole site. A site administrator can enable it in Site administration > Advanced features.';
$string['overviewintro'] = 'Each student\'s plant grows as they complete tracked activities. Students only ever see their own plant.';
$string['overviewtitle'] = 'Class growth overview';
$string['pack_barnyard'] = 'Barnyard';
$string['pack_butterfly'] = 'Butterfly meadow';
$string['pack_city'] = 'City skyline';
$string['pack_dragon'] = 'Dragon\'s nest';
$string['pack_reef'] = 'Coral reef';
$string['pack_snowman'] = 'Snowman';
$string['pack_space'] = 'Space colony';
$string['pack_tree'] = 'Tree';
$string['pluginname'] = 'Growth';
$string['privacy:metadata:core_completion'] = 'The plant is computed from the activity and course completion data that core stores.';
$string['privacy:metadata:preference:celebrated'] = 'Whether the user has dismissed the course-completion celebration in a course (one preference per course).';
$string['progresstext'] = 'You\'ve grown: {$a->completed} of {$a->total} activities complete';
$string['progresstextother'] = '{$a->completed} of {$a->total} activities complete';
$string['sectionstext'] = 'Sections complete: {$a}';
$string['stage'] = 'Stage';
$string['stage_apartments'] = 'Apartment block';
$string['stage_asteroid'] = 'Bare rock';
$string['stage_branchingcoral'] = 'Branching coral';
$string['stage_butterfly'] = 'Butterfly';
$string['stage_butterflyegg'] = 'Butterfly egg';
$string['stage_caterpillar'] = 'Caterpillar';
$string['stage_chick'] = 'Chick';
$string['stage_chicken'] = 'Full-grown chicken';
$string['stage_chrysalis'] = 'Chrysalis';
$string['stage_colony'] = 'Glowing colony';
$string['stage_coralbud'] = 'Coral bud';
$string['stage_coralfish'] = 'Coral with fish';
$string['stage_crackingegg'] = 'Cracking egg';
$string['stage_dome'] = 'Dome';
$string['stage_domerover'] = 'Domes and rover';
$string['stage_dragon'] = 'Grown dragon';
$string['stage_dragonegg'] = 'Dragon egg';
$string['stage_egg'] = 'Egg';
$string['stage_fatcaterpillar'] = 'Fat caterpillar';
$string['stage_foundations'] = 'Foundations';
$string['stage_fulltree'] = 'Full tree in bloom';
$string['stage_hatching'] = 'Hatching egg';
$string['stage_hatchling'] = 'Hatchling';
$string['stage_house'] = 'Small house';
$string['stage_landingpod'] = 'Landing pod';
$string['stage_plot'] = 'Empty plot';
$string['stage_polyp'] = 'Polyp';
$string['stage_reef'] = 'Reef with sea turtle';
$string['stage_sapling'] = 'Sapling';
$string['stage_seed'] = 'Seed';
$string['stage_seedling'] = 'Seedling';
$string['stage_skyscraper'] = 'Skyscraper';
$string['stage_snowball'] = 'Snowball';
$string['stage_snowfamily'] = 'Snow family';
$string['stage_snowfigure'] = 'Snowman';
$string['stage_snowmanhat'] = 'Snowman with hat and scarf';
$string['stage_snowstack'] = 'Two snowballs';
$string['stage_sprout'] = 'Sprout';
$string['stage_youngchicken'] = 'Young chicken';
$string['stage_youngdragon'] = 'Young dragon';
$string['stage_youngtree'] = 'Young tree';
$string['stagetext'] = 'Stage: {$a}';
$string['studentplants'] = 'Students\' plants';
$string['students'] = 'Students';
$string['viewoverview'] = 'View class overview';
