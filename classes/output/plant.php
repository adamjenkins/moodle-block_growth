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

namespace block_growth\output;

use block_growth\local\pack;
use block_growth\local\progress;
use block_growth\local\stages;
use renderer_base;

/**
 * One plant: the layered SVG art plus the text that states the progress it shows.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plant implements \renderable, \templatable {
    /** @var progress */
    protected $progress;

    /** @var array Settings from stages::settings(). */
    protected $settings;

    /** @var string|null Whose or which plant it is, for plants shown in a list; null for "your" plant. */
    protected $label;

    /** @var \moodle_url|null Link for the label. */
    protected $url;

    /** @var bool Whether to show the course-completion celebration. */
    protected $celebrate;

    /** @var int Course id, for the celebration preference. */
    protected $courseid;

    /**
     * Constructor.
     *
     * @param progress $progress
     * @param array $settings From stages::settings().
     * @param int $courseid
     * @param string|null $label Plain-text name (a student or a course) when the plant is one of several.
     * @param \moodle_url|null $url Link for the label.
     * @param bool $celebrate Show the dismissible celebration.
     */
    public function __construct(
        progress $progress,
        array $settings,
        int $courseid,
        ?string $label = null,
        ?\moodle_url $url = null,
        bool $celebrate = false
    ) {
        $this->progress = $progress;
        $this->settings = $settings;
        $this->courseid = $courseid;
        $this->label = $label;
        $this->url = $url;
        $this->celebrate = $celebrate;
    }

    /**
     * Context for block_growth/plant.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $pack = pack::get($this->settings['pack']);
        $stage = stages::stage($this->progress, $this->settings);
        $key = $pack->stages[$stage]['key'];
        $level = stages::lapse_level($this->progress, $this->settings);
        $lapsed = $level > 0;
        $wiltkey = ($level > 1 ? 'lapsedmoretext' : 'lapsedtext') . ($this->label === null ? '' : 'other');
        $flowers = $this->settings['sectionflowers'] ? min($this->progress->sectionscompleted, stages::MAXFLOWERS) : 0;
        $self = $this->label === null;

        $a = (object)['completed' => $this->progress->completed, 'total' => $this->progress->total];
        $text = get_string($self ? 'progresstext' : 'progresstextother', 'block_growth', $a);

        return [
            'stage' => $stage,
            'stagekey' => $key,
            'pack' => $pack->id,
            'text' => $text,
            'stagetext' => get_string('stagetext', 'block_growth', $pack->stages[$stage]['name']),
            'sectionstext' => $flowers ? get_string('sectionstext', 'block_growth', $this->progress->sectionscompleted) : '',
            'wilted' => $lapsed,
            'lapselevel' => $level,
            'wiltedtext' => $lapsed ? $pack->get_string($wiltkey) : '',
            'label' => $this->label,
            'url' => $this->url ? $this->url->out(false) : '',
            'compact' => !$self,
            'celebrate' => $this->celebrate,
            'celebrationtext' => $this->celebrate ? $pack->get_string('celebration') : '',
            'preference' => \block_growth\local\celebration::preference($this->courseid),
            'art' => $output->render_from_template($pack->template, self::art_context($pack, $stage, $level, $flowers)),
        ];
    }

    /**
     * Context for a pack's plant template (also the contract for other plugins drawing a student).
     *
     * @param pack $pack
     * @param int $stage
     * @param int $lapselevel 0 active, 1 lapsed, 2 lapsed for twice as long (stages::lapse_level()).
     * @param int $flowers Completed-section flowers to draw, 0 to MAXFLOWERS.
     * @return array
     */
    public static function art_context(pack $pack, int $stage, int $lapselevel, int $flowers = 0): array {
        $art = [
            'plantid' => \html_writer::random_id('block-growth-art'),
            'stage' => $stage,
            'stagekey' => $pack->stages[$stage]['key'],
            'lapsed' => $lapselevel > 0,
            'lapsedmore' => $lapselevel > 1,
        ];
        foreach ($pack->keys() as $i => $k) {
            $art['is' . $k] = $stage === $i;
            $art['atleast' . $k] = $stage >= $i;
        }
        for ($i = 1; $i <= stages::MAXFLOWERS; $i++) {
            $art['flower' . $i] = $flowers >= $i;
        }
        return $art;
    }
}
