# Growth block (block_growth)

A course progress block in which a plant represents the student. It starts as a
seed and grows into a sprout, a seedling, a sapling, a young tree and finally a
full tree in bloom as the student completes activities.

## What it shows

- **Students** see their own plant and a text alternative such as
  "You've grown: 7 of 12 activities complete" and "Stage: Sapling". The picture
  is decorative; the text carries the meaning, so nothing relies on colour or art.
- **Each completed section** (every tracked activity in it complete) adds a flower,
  up to eight.
- **Completing the course** shows a small, dismissible celebration with falling
  petals. The petals, and the grow-in animation, are off for users who ask for
  reduced motion.
- **Teachers** (capability `block/growth:viewoverview`) see how many students are at
  each stage, and a class overview page with every student's plant, honouring
  separate groups. Students never see other students' plants.
- **On the Dashboard** the block shows one small plant per enrolled course that
  tracks completion.
- **Courses without completion tracking** show teachers a message on how to enable
  it, and show students nothing.

## How progress is counted

Only activities with completion tracking enabled count, and only those the student
can see and open: hidden, stealth and restricted activities are left out of the
total, so they never count against the student. Stages are based on the percentage
of tracked activities complete. A student who has completed the course (by its
course completion criteria) is a full tree.

The plant updates straight away: a manual completion toggle on the course page
re-renders it, and the cached progress is cleared on every
`course_module_completion_updated` and `course_completed` event.

## Settings

A course has one set of settings: those of the first Growth block added to the course
(the course-context block with the lowest id). The same settings on any other Growth
block in that course are ignored.

- Custom label (block title; per block).
- Theme, one of eight:
  - **Tree**: seed, sprout, seedling, sapling, young tree, full tree in bloom.
  - **Barnyard**: egg, hatching egg, chick, young chicken, full-grown chicken.
  - **Butterfly meadow**: butterfly egg, caterpillar, fat caterpillar, chrysalis, butterfly.
  - **Coral reef**: polyp, coral bud, branching coral, coral with fish, reef with sea turtle.
  - **City skyline**: empty plot, foundations, small house, apartment block, skyscraper.
  - **Dragon's nest**: dragon egg, cracking egg, hatchling, young dragon, grown dragon.
  - **Space colony**: bare rock, landing pod, dome, domes and rover, glowing colony.
  - **Snowman**: snowball, two snowballs, snowman, snowman with hat and scarf, snow family.
- Stage thresholds: the percentage of tracked activities at which each middle stage
  is reached (tree: 25, 50, 75; every other theme: 34, 67).
- Flowers for completed sections (on).
- Gentle wilting (off): a growing student who has completed nothing for a number of
  days (14) lapses a little, and a little more after twice as many days. The tree's
  leaves turn yellow, then brown, and fall; the chicken turns into a goose, then a
  turkey. Growth is never lost, and the next completion brings them back.

## Theme packs

A pack is data plus templates, so a new one needs no code:

- `packs/<id>/pack.json`: name, ordered stages (`key`, `name`), default thresholds
  for every stage except the first two and the last, `haslapsed`, and `scene.slots`
  (normalised bottom-centre positions `x`, `y` and a `scale`, back to front);
- `templates/packs/<id>/plant.mustache`: one student, a decorative SVG (viewBox
  0 0 120 140);
- `templates/packs/<id>/scene.mustache`: a shared background, a decorative SVG;
- optionally the language strings `pack_<id>`, `stage_<key>`, `celebration_<id>`,
  `lapsedtext_<id>`, `lapsedtextother_<id>`, `lapsedmoretext_<id>` and
  `lapsedmoretextother_<id>`.

Stage keys must be unique across packs.

## API for other plugins

`\block_growth\api` is the stable interface. Everything under `\block_growth\local` is internal.

- `is_configured(int $courseid): bool`: the course has a Growth block and completion tracking.
- `get_course_pack(int $courseid): \block_growth\local\pack`: `id`, `name`, `stages`
  (`[['key', 'name'], ...]`), `haslapsed`, `template` (plant template, context as in
  `\block_growth\output\plant::art_context()`: `lapsed` for level 1 or more,
  `lapsedmore` for level 2), `scene` (`template`, context `width`
  and `height`; `slots`).
- `get_user_stage(int $courseid, int $userid): ?array` and
  `get_course_stages(int $courseid, ?array $userids = null): array` (userid => stage):
  `stage`, `stagekey`, `stagename`, `lapsed` (bool), `lapselevel` (0 active, 1 lapsed,
  2 lapsed for twice the wilting days), `percent`, `completed`, `total`. Null or
  omitted for users completion does not track.

Results come from the per-user progress cache, which every completion event clears.

## Privacy

The plant is computed from core's completion data. The plugin stores one user
preference per course, `block_growth_celebrated_<courseid>`, when a student
dismisses the celebration (declared and exported by the privacy provider). Computed
progress, including the time of the last completion used for wilting, is held only
in a MUC cache that expires on its own.

## Requirements

Moodle 5.0 to 5.3. Works with Boost and Classic.

## Licence

GNU GPL v3 or later. Copyright 2026 Adam Jenkins <adam@wisecat.net>.
