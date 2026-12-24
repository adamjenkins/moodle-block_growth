# Changes

## 0.1.0 (2026-12-24)

- First version: a plant that grows from seed to full tree with activity completion,
  section flowers, a dismissible course-completion celebration, optional gentle
  wilting, a teacher class overview, and a Dashboard view.
- Theme packs (Tree, Barnyard) with shared scenes, one theme per course, and a public
  API (`\block_growth\api`) for other plugins such as mod_sharedgarden.
- Wilting has two levels: after the set days the tree's leaves turn yellow and the
  chicken becomes a goose; after twice as long the leaves turn brown and fall and the
  goose becomes a turkey. The API adds `lapselevel` to each stage row.
- Five more themes, each with its own lapse pictures and shared scene: Butterfly meadow,
  City skyline, Dragon's nest, Space colony and Snowman.
- The class overview, and `\block_growth\api::get_course_stages()`, read and store the
  students' cached progress together (100 at a time) instead of one by one. The results
  are the same.
- Maturity is beta.
