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
 * Growth stages and the per-course settings that shape them.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class stages {
    /** @var int Most section flowers a plant shows. */
    const MAXFLOWERS = 8;

    /** @var int Deepest lapse level, reached after this many times the wilting days. */
    const MAXLAPSE = 2;

    /** @var array Default settings (thresholds come from the pack). */
    const DEFAULTS = [
        'title' => '',
        'pack' => pack::DEFAULT,
        'sectionflowers' => 1,
        'wilting' => 0,
        'wiltdays' => 14,
    ];

    /**
     * Block instance config merged over the defaults, with the pack and thresholds made safe.
     *
     * Thresholds are read from config "threshold<stagekey>" for the chosen pack's stages;
     * any missing or out-of-order set falls back to the pack's defaults.
     *
     * @param \stdClass|null $config Block instance config.
     * @return array title, pack (id), thresholds (stage key => percent), sectionflowers, wilting, wiltdays.
     */
    public static function settings(?\stdClass $config): array {
        $settings = self::DEFAULTS;
        foreach (array_keys(self::DEFAULTS) as $name) {
            if ($config !== null && isset($config->$name) && $config->$name !== '') {
                $settings[$name] = $config->$name;
            }
        }
        foreach (['sectionflowers', 'wilting', 'wiltdays'] as $name) {
            $settings[$name] = (int)$settings[$name];
        }
        if ($settings['wiltdays'] < 1) {
            $settings['wiltdays'] = self::DEFAULTS['wiltdays'];
        }
        $pack = pack::get((string)$settings['pack']);
        $settings['pack'] = $pack->id;

        $thresholds = [];
        foreach ($pack->thresholds as $key => $default) {
            $name = 'threshold' . $key;
            $thresholds[$key] = ($config !== null && isset($config->$name) && $config->$name !== '')
                ? (int)$config->$name : $default;
        }
        $settings['thresholds'] = self::valid_thresholds(array_values($thresholds)) ? $thresholds : $pack->thresholds;
        return $settings;
    }

    /**
     * Whether thresholds are whole percentages from 1 to 99, strictly ascending.
     *
     * @param int[] $thresholds In stage order.
     * @return bool
     */
    public static function valid_thresholds(array $thresholds): bool {
        $previous = 0;
        foreach ($thresholds as $value) {
            if ((int)$value <= $previous || (int)$value > 99) {
                return false;
            }
            $previous = (int)$value;
        }
        return true;
    }

    /**
     * The stage a user has reached.
     *
     * Stage 0 until the first completion, stage 1 after it, the last stage once
     * every activity (or the course) is complete, and the stages between by threshold.
     *
     * @param progress $progress
     * @param array $settings From {@see settings()}.
     * @return int Index into the pack's stages.
     */
    public static function stage(progress $progress, array $settings): int {
        $pack = pack::get($settings['pack']);
        if ($progress->coursecomplete) {
            return $pack->last();
        }
        if ($progress->completed <= 0 || $progress->total <= 0) {
            return 0;
        }
        $percent = $progress->percentage();
        $stage = 1;
        foreach ($pack->keys() as $index => $key) {
            if (isset($settings['thresholds'][$key]) && $percent >= $settings['thresholds'][$key]) {
                $stage = $index;
            }
        }
        return min($stage, $pack->last() - 1);
    }

    /**
     * How far the student has lapsed: 0 active, 1 nothing completed for the set number of
     * days, 2 nothing completed for twice that.
     *
     * Only a growing plant lapses: the first stage has nothing to lose and the last is done.
     * Earned growth is never taken away; the next completion ends the lapse.
     *
     * @param progress $progress
     * @param array $settings From {@see settings()}.
     * @param int|null $now Current time, for tests.
     * @return int 0, 1 or 2 (MAXLAPSE).
     */
    public static function lapse_level(progress $progress, array $settings, ?int $now = null): int {
        if (empty($settings['wilting']) || !$progress->lastcompletion || !pack::get($settings['pack'])->haslapsed) {
            return 0;
        }
        $stage = self::stage($progress, $settings);
        if ($stage === 0 || $stage === pack::get($settings['pack'])->last()) {
            return 0;
        }
        $idle = ($now ?? time()) - $progress->lastcompletion;
        $days = $settings['wiltdays'] * DAYSECS;
        if ($idle > self::MAXLAPSE * $days) {
            return self::MAXLAPSE;
        }
        return $idle > $days ? 1 : 0;
    }

    /**
     * Whether the student has lapsed at all.
     *
     * @param progress $progress
     * @param array $settings From {@see settings()}.
     * @param int|null $now Current time, for tests.
     * @return bool
     */
    public static function wilted(progress $progress, array $settings, ?int $now = null): bool {
        return self::lapse_level($progress, $settings, $now) > 0;
    }
}
