# H4W adjustments (branch `h4w` only)

Documents every difference between `main` (generic plugin) and `h4w` (Style-Kit integration,
see the Style-Kit `docs/plugin-integration.md`). Only `main` is merged into `h4w`, never the
other way round.

| File | Purpose | Template |
|---|---|---|
| `inc/plugins/postranking/assets/postranking.css` | Colors, spacing and radius via `var(--h4w-..., #fallback)`; the plugin variables `--postranking-*` map to Style-Kit tokens. Styles for the index card table. The character share bar and list use the same tokens (accent `--h4w-highlight-1`, track `--h4w-border-light`, muted `--h4w-text-muted`); the deleted badge only keeps its spacing because `.h4w-badge` styles it. The overall statistics block on the start page uses `--h4w-surface-1` as background and spacing/radius tokens. Media queries (768 / 480 px) stay at the end of the file. | - |
| `inc/plugins/postranking.php` (`postranking_activate()`) | Stylesheet is written only into the master style (tid 1), all themes inherit it; copies in other themes are removed so they cannot hide the master version. `attachedto` stays `postranking.php\|index.php`. `postranking_deactivate()` is unchanged (removes the stylesheet from all themes). | - |
| `inc/plugins/postranking/templates/postranking_index.tpl` | Wrapper becomes `.h4w-grid` (responsive card grid). | `postranking_index` |
| `inc/plugins/postranking/templates/postranking_index_box.tpl` | Index widget as `.h4w-card` with `__title` and `__meta`, rows in `.h4w-table-scroll`. | `postranking_index_box` |
| `inc/plugins/postranking/templates/postranking_index_row.tpl` | Plain cells inside the card (no `trow` classes). | `postranking_index_row` |
| `inc/plugins/postranking/templates/postranking_table.tpl` | Ranking table wrapped in `.h4w-table-scroll`. | `postranking_table` |
| `inc/plugins/postranking/templates/postranking_deleted_badge.tpl` | Badge for deleted characters as `.h4w-badge.h4w-badge--muted`. | `postranking_deleted_badge` |
| `inc/plugins/postranking/templates/postranking_overview.tpl` | Card container of the start page becomes `.h4w-grid` (main uses its own CSS grid `.postranking_cards`, which is not needed here). | `postranking_overview` |
| `inc/plugins/postranking/templates/postranking_overview_card.tpl` | Start page card as `.h4w-card` with `__title` and `__meta` (period); counting note uses `.h4w-muted`. | `postranking_overview_card` |
| `inc/plugins/postranking/templates/postranking_empty.tpl` | Empty state uses `.h4w-muted`. | `postranking_empty` |
| `inc/plugins/postranking/templates/postranking_page.tpl` | Counting note uses `.h4w-muted`. | `postranking_page` |

## Index injection

`{$postranking_index}` is injected behind `{$forums}` in the `index` template. The Style-Kit
index template contains `{$logbookAccept}{$forums}` followed by `{$boardstats}`, so the
injection pattern matches unchanged.

## Inline custom property in `postranking_bar_segment`

Each bar segment carries `style="--postranking-share: N"` (a unitless share used as `flex-grow`).
It is neither a color nor a pixel width, so it does not conflict with the Style-Kit rule
against inline colors and widths; colors still come from the tokens above.

## One-off tool: `tools/map-deleted-characters.php`

Maps characters deleted before the plugin captured deletions to their main account, using the
Character Archive plugin (`rpg_char_archive`). Not part of the plugin upload; run it via CLI from the
MyBB root or a sub directory. Default is a dry run, `--write` applies, `--overwrite` also replaces
entries that name another owner. Recovered characters are skipped, names without posts of deleted
accounts are not written, names archived for several owners are reported and skipped. New entries
carry no groups (like manual ACP entries) and count in every ranking that includes deleted characters.
