# Posting Ranking

Posting Ranking shows how much is written on your board. You create as many rankings as you like in
the Admin CP; each one counts the **characters** of all visible posts in the forums you pick (for
example the in-character area) and lists the accounts by the amount they wrote. A ranking counts
either every account on its own or all characters of one person together (with the Enhanced Account
Switcher). Calendar-year and calendar-month rankings reset automatically, while past years and months
stay available. Made for roleplay boards, but it works on any MyBB 1.8 board.

## Requirements
- MyBB 1.8.x
- PHP 7.4 or 8.x
- Dependencies: no required plugins. Optional: **Enhanced Account Switcher** (column `users.as_uid`)
  for rankings per person. Without it, "per person" rankings work like "per character".

## Installation
1. Upload `postranking.php`, the folder `inc/` and the folder `admin/` into your MyBB root directory
   (keep the folder structure). The folders `tests/`, `tools/`, `docs/` and the Markdown files are
   not needed on the server.
2. Open the Admin CP (`/admin/` on your board) → **Configuration** → **Plugins** → **Posting Ranking**
   → **Install & Activate**.
3. Admin CP → **Configuration** → **Settings** → **Posting Ranking** → check the settings (see
   [Configuration](#configuration)).
4. Optional, recommended on a board with many existing posts: Admin CP → **Tools & Maintenance** →
   **Posting Ranking** → **Rebuild cache** → **Rebuild cache**. This counts all existing posts once,
   so the first visit of a ranking page is not slow.
5. Optional: add the header link (see [Header link](#header-link)).

### Update from an earlier version
Upload the new files and overwrite the old ones, then Admin CP → **Configuration** → **Plugins** →
**Posting Ranking** → **Deactivate** and **Activate** again. Templates and the stylesheet are
reloaded, missing database columns and new settings are added. Your rankings, settings and mapped
deleted characters are kept.

## Usage

### First steps after activation
1. Admin CP → **Tools & Maintenance** → **Posting Ranking** → tab **Add ranking**.
2. Enter a title, pick the forums whose posts count and save. The ranking is active and visible to
   everyone right away.
3. Open `postranking.php` on your board (or use **View on forum** in the ranking's options menu).

![Ranking page](docs/screenshots/ranking-page.png)

### Managing rankings (admins)
Admin CP → **Tools & Maintenance** → **Posting Ranking** → tab **Rankings** lists all rankings with
mode, period, number of forums, index widget size, active state and display order. The **Options**
menu of each row offers **Edit**, **View on forum** and **Delete** (with a confirmation; the stored
character counts are kept).

![Rankings in the Admin CP](docs/screenshots/acp-rankings.png)

Fields of **Add ranking** / **Edit ranking**:

| Field | What it does |
|---|---|
| **Title** | Heading of the ranking and name of its tab on the ranking page. Required. |
| **Description** | Optional text above the table. MyCode is allowed, HTML is not. |
| **Mode** | *Per character*: every account is its own row. *Per person*: all characters of a person (Enhanced Account Switcher main account) form one row; below the name a bar shows the share of each character and opens a list. |
| **Period** | *Calendar year* or *calendar month*: resets automatically, visitors can select earlier years or months. *Fixed period*: the start and end date below (the whole end day is included). *All time*: no limit. |
| **Start date / End date** | Only used for a fixed period. |
| **Forums** | Only posts in exactly these forums count. Sub forums are **not** included automatically – select them as well. |
| **Counted groups** | *All groups* or *Selected groups*. An account counts if its primary or additional group (current state) is selected. |
| **Excluded accounts** | User names separated by commas; these accounts never count (e.g. team or NPC accounts). Unknown names are reported when saving. |
| **Count HTML and MyCode** | *Yes* counts the raw post text including tags, *No* only the visible text. |
| **Count spaces** | *Yes* counts spaces and line breaks as characters. |
| **Include deleted characters** | *Yes* also counts posts of deleted accounts that are listed under **Deleted characters** (see below). |
| **Visible for** | *All groups* (including guests) or selected groups that may see the ranking. |
| **Index widget: top X** | Number of entries shown in a box on the forum index. `0` = no box. |
| **Active** | Inactive rankings are hidden on the board. |
| **Display order** | Order of the tabs and index boxes, lowest first. |

![Ranking form in the Admin CP](docs/screenshots/acp-ranking-form.png)

### The ranking page (members and guests)
`postranking.php` starts with an **overview**: an explanation text (setting *Text on the start page*,
or a built-in text) and the overall statistics. A tab bar leads to every ranking the visitor may see.

Each ranking page shows:
- the description, the period and how characters are counted,
- a period selection for calendar-year and calendar-month rankings (from the first post in the
  ranking's forums up to today),
- the box **Achieved together** with the totals of the whole ranking in the selected period
  (per-person rankings: people, characters, posts, characters typed, words; per-character rankings:
  characters, posts, characters typed, words, average per post; from two novels on also a comparison
  in novels and book pages),
- the table: rank, name, characters, posts, average characters per post. Ties share a rank
  (1, 2, 2, 4); accounts without characters in the period are not listed. Long rankings are split
  into pages (setting *Entries per page*).

### Overall statistics
The start page shows "What we have written together": since when the board exists, how many
different character names wrote, posts, characters typed and words – all visible posts in the
statistics forums, regardless of account, group or deletion. The numbers are cached for 10 minutes.
On a large board, old posts are counted step by step (up to 2,000 per page view) – until then a note
says the numbers are still growing. **Rebuild cache** counts everything at once.

![Overall statistics](docs/screenshots/start-page.png)

### Index widget
Every active ranking with *Index widget: top X* greater than 0 adds a box with its current top
entries below the forum list on the index page (only for visitors who may see the ranking). The
placeholder `{$postranking_index}` is inserted into the `index` template automatically on activation
and removed on deactivation.

![Index widget](docs/screenshots/index-widget.png)

### Header link
The link to the ranking page is **not** inserted automatically, because header templates differ a
lot between themes. Admin CP → **Templates & Style** → **Templates** → your template set →
**Header Templates** → `header`, and put `{$postranking_link}` inside the list of top links, e.g.
right after `{$menu_calendar}`. The variable outputs a list item (`<li>…</li>`) and stays empty if
the plugin is disabled or the visitor cannot see any ranking.

### Deleted characters
When MyBB deletes an account without its posts, the posts keep the old name but lose the account
(`uid = 0`). Posting Ranking can still count them:

- **Automatically:** when an account with posts is deleted (Admin CP, bulk, merge or anywhere else),
  its name, groups and main account are stored. If *Profile field for the player name* is set, the
  player name is stored as well.
- **By hand:** Admin CP → **Tools & Maintenance** → **Posting Ranking** → tab **Deleted characters**.
  The upper table lists all entries (name, main account, player name, post period, posts, origin)
  with **Edit** and **Delete** in the options menu. The lower table lists names of deleted accounts
  in your ranking forums that have no entry yet – **Assign** opens the form with the name filled in.
- **All at once:** the button **Add all names** below the lower table (shown once a ranking exists)
  adds every listed name without main account and player name, after a confirmation. Use this after
  installing on a board that already has deleted accounts. Names of guests are included. Names that
  already have an entry with a limited post period are left out.

Fields of a deleted character: **Name** (exactly as shown as author of the old posts), **Main account**
(user name; empty = the character counts as a person of its own), **Player name** (shown in rankings
per person when the main account is gone) and **Posts from – until** (optional, `YYYY-MM-DD`; use
several entries with different periods if different people played the same name over time).

Deleted characters appear with a "deleted" badge and without a profile link. Entries added by hand
always pass the group filter; automatically captured ones use the groups they had when they were
deleted. A person whose accounts are all gone and who has no player name is shown as "Unknown user".

![Deleted characters](docs/screenshots/acp-deleted.png)

### Character cache
Every post's character counts are stored once per post. Moving, deleting, approving or merging
threads needs no extra work because forum, author, date and visibility are always read live. Edited
posts are recounted automatically, also when another plugin changed the text. **Rebuild cache** is
only needed after installing the plugin on an existing board or if you want to clean up.

### Permissions
Admin CP → **Users & Groups** → **Admin Permissions** → **Tools & Maintenance** → *Can manage
Posting Ranking?* controls access to the ACP module. Who sees a ranking on the board is set per
ranking (*Visible for*).

### For developers
- `postranking_get_ranking(int $id, string $period = ''): array` returns `ranking`, `period` and the
  raw, unescaped `rows` of a ranking. It does not check visibility – call
  `postranking_user_can_view($ranking)` yourself.
- Hook `postranking_rows`: runs after the aggregation and before rendering with
  `['ranking' => $ranking, 'rows' => &$rows]`; change the rows by reference.

### Tips & Tricks
- Sub forums are never included automatically – this way archive forums can be counted or left out
  on purpose.
- Groups are checked with the **current** state: moving an account into a group that is not counted
  removes all its posts from the ranking, also the old ones.
- Exclude team, NPC or test accounts with *Excluded accounts* instead of creating a separate group.
- The player name field makes per-person rankings survive the deletion of a main account.

## Configuration
Admin CP → **Configuration** → **Settings** → **Posting Ranking**:

- **Enable Posting Ranking** – turns the ranking page, the header link and the index widgets on or
  off. Default: Yes.
- **Entries per page** – rows per page on a ranking page; `0` shows all. Default: 50.
- **Text on the start page** – explanation on the overview page; MyCode allowed, no HTML. Empty
  shows the built-in text. Default: empty.
- **Show overall statistics** – shows the "What we have written together" block on the overview
  page. Default: Yes.
- **Forums of the overall statistics** – forums counted by the overall statistics. None selected =
  the forums of all active rankings; *All forums* counts every forum. Default: none.
- **Fixed forum start** – date shown as "Together since", as `YYYY-MM-DD` or `YYYY-MM` (month and
  year only). Empty = date of the first post in the statistics forums. Default: empty.
- **Profile field for the player name** – ID of the custom profile field that holds the name of the
  person behind the accounts (e.g. `5` for `fid5`). Stored when an account is deleted. `0` turns it
  off. Default: 0.

All other options are set per ranking.

## Uninstallation
Admin CP → **Configuration** → **Plugins** → **Posting Ranking** → **Deactivate**, then
**Uninstall**. Deactivating removes the templates, the stylesheet and the index placeholder and
keeps your data. Uninstalling also drops the tables (rankings, character cache, deleted characters),
the settings and the statistics cache. Remove `{$postranking_link}` from your `header` template by
hand if you added it, then delete the uploaded files.

## Changelog
See [CHANGELOG.md](CHANGELOG.md).
