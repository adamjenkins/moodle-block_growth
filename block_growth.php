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

use block_growth\api;
use block_growth\local\celebration;
use block_growth\local\overview;
use block_growth\local\progress;
use block_growth\local\stages;
use block_growth\output\plant;

/**
 * Growth block: a plant that grows with the student's activity completion.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class block_growth extends block_base {
    /**
     * Initialise the block.
     */
    public function init() {
        $this->title = get_string('defaulttitle', 'block_growth');
    }

    /**
     * Apply the custom label.
     */
    public function specialization() {
        if (!empty($this->config->title)) {
            $this->title = format_string($this->config->title, true, ['context' => $this->context]);
        }
    }

    /**
     * Where the block can be added.
     *
     * @return array
     */
    public function applicable_formats() {
        return ['course-view' => true, 'my' => true, 'site' => false, 'mod' => false];
    }

    /**
     * One plant per page is enough.
     *
     * @return bool
     */
    public function instance_allow_multiple() {
        return false;
    }

    /**
     * Build the block content.
     *
     * @return stdClass
     */
    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }
        $this->content = (object)['text' => '', 'footer' => ''];
        if (empty($this->instance) || !isloggedin() || isguestuser()) {
            return $this->content;
        }

        $settings = stages::settings($this->config ?? null);
        $course = $this->page->course;
        if ($course->id != SITEID) {
            // One set of settings per course: those of its first Growth block.
            $this->content->text = $this->course_content($course, api::course_settings((int)$course->id));
        } else if (strpos($this->page->pagetype, 'my-') === 0) {
            $this->content->text = $this->dashboard_content($settings);
        }
        return $this->content;
    }

    /**
     * Content on a course page: the viewer's own plant, and the class summary for teachers.
     *
     * @param stdClass $course
     * @param array $settings
     * @return string HTML
     */
    protected function course_content(stdClass $course, array $settings): string {
        global $USER;
        $context = context_course::instance($course->id);
        $output = $this->page->get_renderer('block_growth');
        $canoverview = has_capability('block/growth:viewoverview', $context);
        $canedit = has_capability('moodle/course:update', $context);

        if (!progress::course_has_tracking($course)) {
            // Students see nothing (an empty block is not shown); teachers learn how to turn it on.
            if (!$canoverview && !$canedit) {
                return '';
            }
            $editurl = $canedit ? (new moodle_url('/course/edit.php', ['id' => $course->id]))->out(false) : '';
            return $output->render_from_template('block_growth/notracking', [
                'enabledsite' => completion_info::is_enabled_for_site(),
                'editurl' => $editurl,
            ]);
        }

        $html = '';
        $progress = progress::for_user($course, (int)$USER->id);
        if ($progress && $progress->total > 0) {
            $html .= $output->render_from_template('block_growth/live', [
                'contextid' => $this->context->id,
                'plant' => self::render_own_plant($output, $progress, $settings, (int)$course->id, (int)$USER->id),
            ]);
            $this->page->requires->js_call_amd('block_growth/growth', 'init', [$this->context->id]);
        }

        if ($canoverview) {
            $groupid = overview::group($course);
            $count = overview::count_students($course, $groupid);
            $counts = $count && $count <= overview::BLOCKSUMMARYLIMIT
                ? overview::counts_for_template(overview::stage_counts($course, $settings, $groupid), $settings) : [];
            $html .= $output->render_from_template('block_growth/summary', [
                'students' => $count,
                'counts' => $counts,
                'hascounts' => !empty($counts),
                'url' => (new moodle_url('/blocks/growth/overview.php', ['id' => $this->instance->id]))->out(false),
            ]);
        }
        return $html;
    }

    /**
     * Content on the Dashboard: one small plant per enrolled course with completion tracking.
     *
     * @param array $settings
     * @return string HTML
     */
    protected function dashboard_content(array $settings): string {
        global $USER;
        $output = $this->page->get_renderer('block_growth');
        $plants = [];
        foreach (enrol_get_my_courses(['enablecompletion']) as $mycourse) {
            if (empty($mycourse->enablecompletion)) {
                continue;
            }
            $course = get_course($mycourse->id);
            // A course with its own Growth block shows its own theme; others use this block's settings.
            $coursesettings = api::primary_instance((int)$course->id) ? api::course_settings((int)$course->id) : $settings;
            $progress = progress::for_user($course, (int)$USER->id);
            if (!$progress || $progress->total === 0) {
                continue;
            }
            $name = format_string($course->fullname, true, ['context' => context_course::instance($course->id)]);
            $plant = new plant(
                $progress,
                $coursesettings,
                (int)$course->id,
                html_entity_decode($name, ENT_QUOTES, 'UTF-8'),
                course_get_url($course)
            );
            $plants[] = ['plant' => $output->render($plant)];
        }
        if (!$plants) {
            return $output->render_from_template('block_growth/dashboard', ['empty' => true, 'plants' => []]);
        }
        return $output->render_from_template('block_growth/dashboard', ['empty' => false, 'plants' => $plants]);
    }

    /**
     * Render the viewer's own plant in a course (also used by the live-refresh fragment).
     *
     * @param \block_growth\output\renderer $output
     * @param progress $progress
     * @param array $settings
     * @param int $courseid
     * @param int $userid
     * @return string HTML
     */
    public static function render_own_plant(
        $output,
        progress $progress,
        array $settings,
        int $courseid,
        int $userid
    ): string {
        $celebrate = $progress->coursecomplete && !celebration::dismissed($courseid, $userid);
        return $output->render(new plant($progress, $settings, $courseid, null, null, $celebrate));
    }
}
