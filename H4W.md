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
| `inc/plugins/postranking/templates/postranking_empty.tpl` | Empty state uses `.h4w-muted`. | `postranking_empty` |
| `inc/plugins/postranking/templates/postranking_page.tpl` | Counting note uses `.h4w-muted`. | `postranking_page` |
| `inc/plugins/postranking/templates/postranking_summary.tpl` | Font Awesome 6 icon `fa-solid fa-ranking-star` before "Achieved together" (the board loads Font Awesome 6). | `postranking_summary` |
| `inc/plugins/postranking/templates/postranking_stats.tpl` | Same icon before "What we have written together" on the overview page. | `postranking_stats` |
| `inc/languages/*/postranking.lang.php` (`postranking_intro_default`) | Shorter sentence about deleted characters: on this board all of them are listed and every ranking includes them. | - |

## Index injection

`{$postranking_index}` is injected behind `{$forums}` in the `index` template. The Style-Kit
index template contains `{$logbookAccept}{$forums}` followed by `{$boardstats}`, so the
injection pattern matches unchanged.

## Inline custom property in `postranking_bar_segment`

Each bar segment carries `style="--postranking-share: N"` (a unitless share used as `flex-grow`).
It is neither a color nor a pixel width, so it does not conflict with the Style-Kit rule
against inline colors and widths; colors still come from the tokens above.

## One-off tool: `tools/map-deleted-characters.php`

Restores owner (`main_uid`), player name (`player_name`) and post period (`post_from` / `post_to`) of
characters deleted before the plugin captured deletions, from everything the board still knows. Not
part of the plugin upload and **not in the repository** (it holds board-specific names): it stays
local, `.gitignore` lists it. Run it via CLI from the MyBB root or a sub directory. Default is a dry
run, `--write` applies. `--field=N` picks the player name profile field (default: setting
`postranking_player_field`), `--person-gap=N` the months without activity after which the same
player name counts as another person (default 12), `--all-forums` also handles names without posts
in a ranking forum, `--no-sheets` ignores the character sheets. `--corrections=FILE` reads known assignments
(default: `tools/map-deleted-characters.corrections.txt`, kept out of git via `.gitignore`
because it holds player names). One per line: `Name [YYYY-MM-DD] -> #uid` (owner) or
`Name [YYYY-MM-DD] -> Player`; the optional date picks the period containing it. Corrections win
over everything, also over owners of kept entries. A player name with years ("Player A (2018)") is
taken as written; a plain one ("Player B") joins the person with that name closest in time. Alias lines
`Old = New` rename a player name everywhere (sheets, profile field, corrections), e.g. a player who
changed their nickname ("Old Nick = New Nick"). Lines starting with `#` are comments. Needs the
`player_name` and period columns (deactivate/activate the plugin once).

Sources: the Character Archive (`rpg_char_archive`: owner chain, registration date, archived profile
fields), the player name profile field of existing accounts and old character sheets (first posts
of all threads). A sheet counts for its author and the character in its subject (also with middle
names: "First Middle Last" -> First Last). Recognized player entries:
- "Name:" below "Über den Spieler" / "SPIELER", also with markup ("Name:</b> <i>lovely</i> Player"),
  sentences ("Auf meinem Namensschild steht NAME", "Mein Name ist immernoch name") and
  "nicht X oder Y, sondern Z"; struck-through former players are ignored;
- "Spieler: ...", "Avatarperson ... Spieler Name", "NAME | Name ALTER | 24";
- short blocks like "Name ● 26 ● 1992" or "›Name ›1994", only if the name is a known player name.
Filler words are reduced to a known player name ("Der Name wieder" -> Name); a sheet that only
says "Immernoch" is ignored. Signatures like "*by <team member>*" or "Gesehen von <team member>" are the team
checking the sheet and never count. The "Zweitcharaktere" list of a sheet gives its player to the
listed characters, but only to names without a sheet of their own (lists also name relatives).
Open names show hints: characters listed together, and sheets posted by another account (often
the main account, sometimes the team, so never applied automatically).

Periods: sorted by date, every change of player in the sheets of a name starts a new period (canon
characters were often played by several people). An archived account only owns the posts since its
registration; earlier posts of the name are split off. Entries captured on deletion (`auto`) or set
in the ACP (`manual`) are kept; only empty fields and the period they do not cover are filled.
Entries written by the tool (`source = tool`) are recalculated on every run; a second run without
new data changes nothing. A known owner is never replaced.

People: every known main account (existing or deleted) is an anchor. A period without owner joins
the anchor or group with the same player name whose activity is closest in time (at most
`--person-gap`), otherwise it starts a person of its own. Joining an existing main account sets it
as owner. Several people with the same player name get year labels, e.g. "Player A (2023-2025)"
(stored in `player_name`, stripped again before comparing).

Periods without owner and player name are listed as open. They get an entry without owner and
player name, so they count and show as "User*in unbekannt" in rankings per person until an owner
is set in the ACP. New entries carry no groups (like manual ACP entries) and count in every ranking
that includes deleted characters.
