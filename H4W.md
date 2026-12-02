# H4W adjustments (branch `h4w` only)

Documents every difference between `main` (generic plugin) and `h4w` (Style-Kit integration,
see the Style-Kit `docs/plugin-integration.md`). Only `main` is merged into `h4w`, never the
other way round.

| File | Purpose | Template |
|---|---|---|
| `inc/plugins/postranking/assets/postranking.css` | Colors, spacing and radius via `var(--h4w-..., #fallback)`; the plugin variables `--postranking-*` map to Style-Kit tokens. Styles for the index card table. Media queries (768 / 480 px) stay at the end of the file. | - |
| `inc/plugins/postranking.php` (`postranking_activate()`) | Stylesheet is written only into the master style (tid 1), all themes inherit it; copies in other themes are removed so they cannot hide the master version. `attachedto` stays `postranking.php\|index.php`. `postranking_deactivate()` is unchanged (removes the stylesheet from all themes). | - |
| `inc/plugins/postranking/templates/postranking_index.tpl` | Wrapper becomes `.h4w-grid` (responsive card grid). | `postranking_index` |
| `inc/plugins/postranking/templates/postranking_index_box.tpl` | Index widget as `.h4w-card` with `__title` and `__meta`, rows in `.h4w-table-scroll`. | `postranking_index_box` |
| `inc/plugins/postranking/templates/postranking_index_row.tpl` | Plain cells inside the card (no `trow` classes). | `postranking_index_row` |
| `inc/plugins/postranking/templates/postranking_table.tpl` | Ranking table wrapped in `.h4w-table-scroll`. | `postranking_table` |
| `inc/plugins/postranking/templates/postranking_row_charas.tpl` | Character list line uses `.h4w-muted`. | `postranking_row_charas` |
| `inc/plugins/postranking/templates/postranking_empty.tpl` | Empty state uses `.h4w-muted`. | `postranking_empty` |
| `inc/plugins/postranking/templates/postranking_page.tpl` | Counting note uses `.h4w-muted`. | `postranking_page` |
| `inc/plugins/postranking/core/hooks.php` (`postranking_render_rows()`) | Character counts in the person ranking are rendered as `.h4w-badge.h4w-badge--muted`. | `postranking_row_charas` (items built in PHP) |

## Index injection

`{$postranking_index}` is injected behind `{$forums}` in the `index` template. The Style-Kit
index template contains `{$logbookAccept}{$forums}` followed by `{$boardstats}`, so the
injection pattern matches unchanged.
