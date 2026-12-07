# Changelog

All notable changes to this plugin are documented here. Format based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), versions follow
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Deleted characters: button **Add all names** adds every unmapped name at once, without main account
  and player name.

### Fixed
- Explanation text on the overview page: deleted characters do not need an assigned account to count.

## [1.0.0] – 2026-12-03

First public release.

### Added
- Any number of rankings, managed in Admin CP → Tools & Maintenance → Posting Ranking: title,
  description (MyCode), forums (exact forums, no automatic sub forums), counted groups (primary or
  additional group), excluded accounts, visibility per group, display order, active flag.
- Two modes: per character, or per person (all characters of an Enhanced Account Switcher main
  account in one row, with a stacked share bar and a collapsible character list).
- Periods: calendar year and calendar month (reset automatically, past periods selectable on the
  ranking page), fixed period and all time. Boundaries in board time.
- Four counting methods per ranking: with or without HTML/MyCode, with or without spaces.
- Ranking page `postranking.php` with an overview (editable explanation text), a tab bar, competition
  ranks (1, 2, 2, 4), pagination and an "Achieved together" box with the totals of the ranking.
- Overall statistics on the overview page: board start, character names, posts, characters typed and
  words, with a comparison in novels; settings for its forums and a fixed board start.
- Index widget with the top X entries per ranking, header link variable `{$postranking_link}`.
- Per-post character cache with self-healing: posts without cache row or with changed text are
  recounted before a ranking is computed; ACP tool to rebuild the cache in batches.
- Deleted characters: captured automatically when an account with posts is deleted (name, groups,
  main account, player name from a profile field), editable list in the ACP with unmapped names,
  post periods for names that were played by different people over time.
- Public function `postranking_get_ranking()` and hook `postranking_rows` for other plugins.
- English and German (du) language files, admin log entries, ACP permission.

### Fixed
- The table for deleted characters takes the character set and collation of `posts.username`;
  before, the join failed on MySQL 8 with "Illegal mix of collations".
- Month names for the fixed board start are loaded when the global language file is not loaded yet.
- CLI self test: fixture forums used IDs above 65535, which MySQL silently cut to 65535 (`fid` is
  `smallint unsigned`).
- CLI self test: deleting fixture accounts no longer triggers delete hooks of other plugins, and the
  awaiting-activation cache is rebuilt after cleaning up.
- CLI self test: expectations for the unknown-person label and the post count per deleted entry
  match the current behaviour again.
- The period label in a box header (e.g. on the index widget) follows the header's text colour
  instead of grey on the header background.
- The column for the post period of a deleted character is labelled "Post period" instead of a
  second "Posts".

### Changed (review)
- Plugin website in `postranking_info()` points to `pand0rica/mybb-postranking`.
- `PLUGIN_POST.html` is no longer ignored by Git (it is versioned with README and CHANGELOG).
- The index widget keeps its rows in the datacache for five minutes; the cache is cleared when posts,
  rankings or deleted characters change.
- The note above unmapped names in the Admin CP is a table row instead of raw HTML.
- Screenshots in `docs/screenshots/`.
- The headings of the overall statistics and the "Achieved together" box use the theme's native
  `h2` style instead of an own reset class.
