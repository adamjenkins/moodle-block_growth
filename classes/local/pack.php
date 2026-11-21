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
 * A theme pack: the stages a student grows through, how each is drawn, and a shared scene.
 *
 * A pack is data, not code. Adding one takes:
 * - packs/<id>/pack.json: name, ordered stages [{key, name}], default thresholds
 *   (percent) for every stage except the first two and the last, haslapsed, and
 *   scene.slots [{x, y, scale}] (normalised bottom-centre positions, back to front);
 * - templates/packs/<id>/plant.mustache: one student, as a decorative SVG;
 * - templates/packs/<id>/scene.mustache: the shared background, as a decorative SVG;
 * - optionally the lang strings pack_<id>, stage_<key>, celebration_<id>,
 *   lapsedtext_<id>, lapsedtextother_<id>, lapsedmoretext_<id> and lapsedmoretextother_<id>,
 *   which take precedence over the JSON names and the generic strings.
 * A pack with haslapsed draws "lapsed" (level 1) and "lapsedmore" (level 2) in its plant template.
 * Stage keys must be unique across all packs.
 *
 * @package    block_growth
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pack {
    /** @var string The pack used when none is set or the set one is missing. */
    const DEFAULT = 'tree';

    /** @var string Pack id, e.g. "tree". */
    public $id;

    /** @var string Display name. */
    public $name;

    /** @var array[] Ordered stages, each ['key' => string, 'name' => string]. */
    public $stages = [];

    /** @var bool Whether the pack draws a lapsed (inactive) state. */
    public $haslapsed = false;

    /** @var string Template drawing one student, e.g. "block_growth/packs/tree/plant". */
    public $template;

    /** @var array ['template' => string, 'slots' => [['x' => float, 'y' => float, 'scale' => float], ...]]. */
    public $scene = [];

    /** @var int[] Default thresholds, stage key => percent, for the stages that have one. */
    public $thresholds = [];

    /** @var pack[]|null Discovered packs, per request. */
    protected static $packs = null;

    /**
     * All valid packs, discovered from packs/<id>/pack.json.
     *
     * @return pack[] id => pack, sorted by id.
     */
    public static function all(): array {
        if (self::$packs !== null) {
            return self::$packs;
        }
        $root = dirname(__DIR__, 2);
        $packs = [];
        foreach (glob($root . '/packs/*/pack.json') ?: [] as $file) {
            $id = basename(dirname($file));
            if (!preg_match('/^[a-z][a-z0-9_]*$/', $id)) {
                continue;
            }
            $templates = "$root/templates/packs/$id";
            if (!is_readable("$templates/plant.mustache") || !is_readable("$templates/scene.mustache")) {
                continue;
            }
            $pack = self::from_json($id, json_decode((string)file_get_contents($file), true));
            if ($pack) {
                $packs[$id] = $pack;
            }
        }
        ksort($packs);
        self::$packs = $packs;
        return $packs;
    }

    /**
     * A pack by id, falling back to the default pack.
     *
     * @param string|null $id
     * @return pack
     */
    public static function get(?string $id): pack {
        $packs = self::all();
        return $packs[$id] ?? $packs[self::DEFAULT];
    }

    /**
     * Pack names for a select menu.
     *
     * @return string[] id => name
     */
    public static function menu(): array {
        return array_map(fn(pack $pack) => $pack->name, self::all());
    }

    /**
     * Stage keys in order.
     *
     * @return string[]
     */
    public function keys(): array {
        return array_column($this->stages, 'key');
    }

    /**
     * Index of the last (complete) stage.
     *
     * @return int
     */
    public function last(): int {
        return count($this->stages) - 1;
    }

    /**
     * A pack-specific string, else the generic one.
     *
     * @param string $identifier Generic identifier; the pack's is "<identifier>_<id>".
     * @param mixed $a
     * @return string
     */
    public function get_string(string $identifier, $a = null): string {
        $specific = $identifier . '_' . $this->id;
        if (get_string_manager()->string_exists($specific, 'block_growth')) {
            return get_string($specific, 'block_growth', $a);
        }
        return get_string($identifier, 'block_growth', $a);
    }

    /**
     * Build and check a pack from its decoded pack.json.
     *
     * @param string $id
     * @param mixed $data
     * @return pack|null Null if the definition is unusable.
     */
    protected static function from_json(string $id, $data): ?pack {
        if (!is_array($data) || empty($data['stages']) || !is_array($data['stages']) || count($data['stages']) < 3) {
            return null;
        }
        $sm = get_string_manager();
        $pack = new pack();
        $pack->id = $id;
        $pack->name = $sm->string_exists('pack_' . $id, 'block_growth')
            ? get_string('pack_' . $id, 'block_growth') : (string)($data['name'] ?? $id);
        foreach ($data['stages'] as $stage) {
            $key = (string)($stage['key'] ?? '');
            if (!preg_match('/^[a-z][a-z0-9]*$/', $key)) {
                return null;
            }
            $name = $sm->string_exists('stage_' . $key, 'block_growth')
                ? get_string('stage_' . $key, 'block_growth') : (string)($stage['name'] ?? $key);
            $pack->stages[] = ['key' => $key, 'name' => $name];
        }
        $keys = $pack->keys();
        foreach (array_slice($keys, 2, -1) as $key) {
            $pack->thresholds[$key] = (int)($data['thresholds'][$key] ?? 0);
        }
        if (!stages::valid_thresholds(array_values($pack->thresholds))) {
            return null;
        }
        $pack->haslapsed = !empty($data['haslapsed']);
        $pack->template = 'block_growth/packs/' . $id . '/plant';
        $slots = [];
        foreach ($data['scene']['slots'] ?? [] as $slot) {
            $slots[] = [
                'x' => min(1.0, max(0.0, (float)($slot['x'] ?? 0.5))),
                'y' => min(1.0, max(0.0, (float)($slot['y'] ?? 1.0))),
                'scale' => max(0.1, (float)($slot['scale'] ?? 1.0)),
            ];
        }
        $pack->scene = ['template' => 'block_growth/packs/' . $id . '/scene', 'slots' => $slots];
        return $pack;
    }
}
