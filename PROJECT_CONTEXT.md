# Posting Ranking – Project Context

## Identität
- **Name:** Posting Ranking (Posting-Rangliste)
- **Codename / Dateiname:** `postranking` (Präfix: `postranking_`)
- **Version:** 1.0.0
- **Entwickelt von:** pand0rica
- **Kurzbeschreibung:** Ranglisten, die zeigen, wie viele Zeichen Accounts in ausgewählten Foren (z. B. Inplay) geschrieben haben – pro Chara oder pro Person zusammengefasst, mit frei wählbarem Zeitraum, Foren, Accounts und Zählweise.
- **MyBB:** 1.8.x (Core-Fakten geprüft gegen 1.8.41) · **PHP:** 7.4 + 8.x

## Zweck & Zielgruppe
RPG-Foren wollen sichtbar machen, wer wie viel im Inplay schreibt. Die Forenleitung legt im ACP beliebig viele Ranglisten an. Jede Rangliste zählt die **Zeichen** der sichtbaren Beiträge in den gewählten Foren im gewählten Zeitraum und zeigt die Accounts absteigend sortiert. Eine Rangliste zählt entweder **pro Chara** (jeder Account einzeln) oder **pro Person** (alle Charas einer Person über den EnhancedAccountSwitcher zusammengefasst). Zeiträume wie „Kalenderjahr“ setzen sich automatisch zurück, vergangene Jahre/Monate bleiben im Frontend abrufbar.

## Architektur
- **Variante:** prozedural-modular (mehrere Fachbereiche: Zählung/Cache, Zeitraum, Aggregation, Hooks, ACP – eine Datei wäre zu groß, Klassen sind nicht nötig).
- **Dateilayout:**
  ```
  postranking.php                                   # Frontend-Seite (MyBB-Root)
  inc/plugins/postranking.php                       # info, Lifecycle, Hook-Registrierung, require der core-Dateien
  inc/plugins/postranking/core/counter.php          # Markup entfernen, Zeichen zählen, Cache-Pflege, Selbstheilung
  inc/plugins/postranking/core/period.php           # Zeitraum-Grenzen (Board-Zeitzone), Archiv-Optionen
  inc/plugins/postranking/core/ranking.php          # Ranglisten-CRUD, Sichtbarkeit, Aggregation, Platzierung
  inc/plugins/postranking/core/hooks.php            # Hook-Handler (Post-Hooks, Header-Link, Index-Widget, ACP-Menü)
  inc/plugins/postranking/core/deleted.php          # Gelöschte Charas: Tabelle, CRUD, Erfassung beim Löschen, ungemappte Namen
  inc/plugins/postranking/templates/*.tpl           # Frontend-Templates
  inc/plugins/postranking/assets/postranking.css    # Stylesheet
  admin/modules/tools/postranking.php               # ACP-Modul
  inc/languages/english/postranking.lang.php
  inc/languages/english/admin/postranking.lang.php
  inc/languages/deutsch_du/postranking.lang.php
  inc/languages/deutsch_du/admin/postranking.lang.php
  tests/cli-plugin.php, tests/cli-selftest.php
  ```
  Kanonisches Layout: Dev-Kit `standards/conventions.md` §1.

## Datenbank-Tabellen
| Tabelle (`TABLE_PREFIX .`) | Zweck | Wichtige Spalten |
|---|---|---|
| `postranking_rankings` | Eine Zeile je Rangliste (Konfiguration) | `id` INT AI PK · `title` VARCHAR(255) · `description` TEXT · `mode` VARCHAR(10) `chara`/`player` · `period_type` VARCHAR(10) `year`/`month`/`custom`/`all` · `period_start` INT, `period_end` INT (Unix-Time, nur `custom`; `period_end` = Ende des Tages inkl.) · `forums` TEXT (CSV fids) · `groups` TEXT (CSV gids, `-1` = alle) · `exclude_uids` TEXT (CSV uids) · `count_markup` TINYINT(1) DEFAULT 0 · `count_whitespace` TINYINT(1) DEFAULT 1 · `view_groups` TEXT (CSV gids, `-1` = alle inkl. Gäste) · `index_limit` INT DEFAULT 0 (0 = kein Index-Widget) · `active` TINYINT(1) DEFAULT 1 · `disporder` INT DEFAULT 0 · `include_deleted` TINYINT(1) DEFAULT 1 (gelöschte Charas mitzählen) |
| `postranking_chars` | Zeichen-Cache **je Beitrag** | `pid` INT PK (kein AI) · `msg_len` INT (`CHAR_LENGTH(p.message)` laut MySQL zum Berechnungszeitpunkt) · `chars_markup_ws` · `chars_markup_nows` · `chars_plain_ws` · `chars_plain_nows` (alle INT UNSIGNED DEFAULT 0) · `words` INT UNSIGNED NULL (Wörter des Texts ohne Markup; NULL = noch nicht gezählt, Gesamtstatistik füllt schrittweise nach) |
| `postranking_deleted` | Gelöschte Charas: Name → Hauptaccount | `id` INT AI PK · `username` VARCHAR(120) (Name wie in `posts.username`; eindeutig zusammen mit `post_from`, Index `username_period`) · `old_uid` INT (ehemalige uid, 0 = unbekannt) · `main_uid` INT (Hauptaccount, 0 = eigene Person) · `player_name` VARCHAR(120) (Spielname der Person, '' = unbekannt; Migration `postranking_migrate_deleted_player_name()`) · `usergroup` INT, `additionalgroups` VARCHAR(255) (Gruppen beim Löschen; `usergroup` = 0 bei Handeinträgen) · `post_from` INT (erster zugehöriger Beitrag inkl., 0 = offen) · `post_to` INT (Ende exkl., 0 = offen; Migration `postranking_migrate_deleted_periods()`) · `deleted_at` INT · `source` VARCHAR(10) `auto`/`manual`/`tool` (`tool` = von einem Wiederherstellungs-Skript geschrieben, z. B. dem Einmal-Tool im Branch `h4w`). Zeichensatz/Kollation werden von `posts.username` übernommen (`SHOW FULL COLUMNS`, `postranking_username_collation()`), bei bestehender Tabelle per `CONVERT TO` angeglichen – sonst bricht der JOIN mit „Illegal mix of collations“ ab (MySQL 8: Spalten oft `utf8mb4_0900_ai_ci`, `build_create_table_collation()` liefert `utf8mb4_general_ci`). |

Schema-Konventionen: `conventions.md` §4 (InnoDB, utf8, `TABLE_PREFIX`).

### Cache-Konzept (Kern der Architektur)
- Der Cache speichert **nur** die vier Zeichenzahlen pro `pid`. Forum, Autor\*in, Datum und Sichtbarkeit werden bei jeder Aggregation **live** per JOIN aus `posts`/`threads`/`users` gelesen. Dadurch brauchen Verschieben (z. B. Thread ins Inplay-Archiv), Löschen, Soft-Delete, (Un-)Approve und Thread-Merge **keine** eigenen Hooks.
- **Selbstheilung:** Vor jeder Aggregation werden alle Kandidaten-Posts (gleiche WHERE-Bedingungen wie die Rangliste) gesucht, die keine Cache-Zeile haben **oder** bei denen `c.msg_len <> CHAR_LENGTH(p.message)` ist. Diese werden in PHP chunkweise (z. B. 200 Posts) neu berechnet und per `REPLACE INTO` geschrieben. So werden auch Edits durch fremde Plugins, Merges oder direkte DB-Änderungen erkannt.
- **Eager-Füllung** über Post-Hooks (siehe unten), damit die Seite im Normalfall nichts nachrechnen muss.
- **ACP „Neu aufbauen“:** leert den Cache, berechnet alle Posts batchweise neu (Auto-Weiter-Formular) und löscht dabei verwaiste Cache-Zeilen (`pid` existiert nicht mehr). Verwaiste Zeilen sind harmlos (INNER JOIN), werden aber hier aufgeräumt.

### Zählregeln
Ein Beitrag zählt für eine Rangliste, wenn **alle** Bedingungen gelten:
- `p.visible = 1` **und** `t.visible = 1` (keine unbestätigten/soft-gelöschten Beiträge/Themen),
- `p.uid > 0` (keine Gäste/gelöschten Accounts),
- `p.fid IN (forums)` – **nur exakt die gewählten Foren, keine automatische Unterforen-Vererbung**,
- `p.dateline` im aktiven Zeitraum (siehe unten),
- schreibender Account hat Haupt- **oder** Zusatzgruppe in `groups` (oder `groups` = `-1`) – maßgeblich ist der **aktuelle** Gruppenstand, nicht der zum Postzeitpunkt,
- schreibender Account steht nicht in `exclude_uids`.

### Gelöschte Charas
MyBB setzt beim Löschen eines Accounts ohne Inhalts-Löschung `posts.uid = 0` und lässt `posts.username` stehen (`UserDataHandler::delete_user()`). Ist `include_deleted` an, zählen zusätzlich Beiträge mit `p.uid = 0`, deren `p.username` in `postranking_deleted` steht (gleiche Foren-, Sichtbarkeits- und Zeitraumbedingungen). Ein Name kann mehrere Einträge mit getrennten Beitragszeiträumen haben (z. B. Canon-Charas, die nacheinander verschiedene Personen gespielt haben); die JOIN-Bedingung liefert `postranking_deleted_join()` (`d.username = p.username AND p.dateline >= d.post_from AND (d.post_to = 0 OR p.dateline < d.post_to)`, ohne Zeitraumspalten nur der Name), genutzt in Rangliste, Zähler und ungemappten Namen:
- **Automatische Erfassung:** Hook `datahandler_user_delete_start` (dort ist `$handler->delete_uids` noch ein Array, die Accounts existieren noch). Erfasst werden nur Accounts mit mindestens einem Beitrag: Name, uid, Gruppen, `as_uid` als `main_uid` (`source = auto`). Gibt es zum Namen einen offenen Eintrag eines anderen Accounts mit früherem `post_from` als dem ersten Beitrag des gelöschten Accounts, wird dieser bei diesem Beitrag geschlossen (`post_to`) und ein neuer Eintrag ab dort angelegt. Sonst wird der Eintrag aktualisiert; ein bekannter Hauptaccount und Spielname bleiben erhalten, wenn der Account keine neuen liefert. Ist `postranking_player_field` gesetzt, wird der Spielname aus diesem Profilfeld gespeichert (Hauptaccount zuerst, sonst der Account selbst). Wird ein Hauptaccount gelöscht, bekommen früher gelöschte Charas mit `main_uid` = dieser uid und leerem Spielnamen seinen Spielnamen.
- **Handeinträge im ACP** (`source = manual`) für Löschungen vor der Installation; sie tragen keine Gruppen und zählen deshalb **immer**.
- **Gruppenfilter:** automatisch erfasste Einträge mit den **gespeicherten** Gruppen (`d.usergroup` / `d.additionalgroups`), Handeinträge (`d.usergroup = 0`) immer. **Ausschlussliste** greift über `d.old_uid`.
- **Modus `player`:** Zugehöriger Account = `main_uid`, sonst `old_uid`. Existiert er, Gruppierung darunter. Sonst Gruppierung nach Spielname (`d.player_name`, für noch bestehende Charas mit gelöschtem Hauptaccount der Spielname aus dessen Eintrag über `old_uid`), angezeigt als Name ohne Link mit Badge „gelöscht“; ohne Spielname nach der verschwundenen uid, ganz ohne Bezug als eigene Zeile. Besteht eine solche Gruppe nur aus gelöschten Charas, heißt die Zeile „User*in unbekannt“ (`postranking_unknown_user`, ohne Link und Badge, `unknown = true`) und die Charas stehen darunter; sonst trägt sie den stärksten Chara. **Modus `chara`:** eigene Zeile mit dem gespeicherten Namen (ohne Profillink) und Badge „gelöscht“.

Zeichenvarianten (`postranking_count_chars(string $message): array`):
| Spalte | Markup | Leerzeichen |
|---|---|---|
| `chars_markup_ws` | Rohtext (HTML + MyCode zählen mit) | inkl. Whitespace |
| `chars_markup_nows` | Rohtext | ohne Whitespace |
| `chars_plain_ws` | ohne Markup | inkl. Whitespace |
| `chars_plain_nows` | ohne Markup | ohne Whitespace |

- **Markup entfernen** (`postranking_strip_markup()`, eigener Helper, weil `postParser::text_parse_message()` nur Standard-MyCode kennt und RPG-Foren eigene MyCodes + HTML nutzen): (1) `<style>…</style>` und `<script>…</script>` samt Inhalt entfernen, (2) `[img…]…[/img]` samt URL entfernen, (3) generisch alle MyCode-Tags `\[/?[a-z][a-z0-9_*-]*(=[^\]\r\n]*)?\]` (case-insensitive) entfernen – der Text zwischen den Tags bleibt, (4) `strip_tags()`, (5) `html_entity_decode(…, ENT_QUOTES | ENT_HTML5, 'UTF-8')`.
- **Whitespace entfernen:** `preg_replace('/\s+/u', '', …)` (inkl. Zeilenumbrüche, geschützte Leerzeichen nach Entity-Decode).
- **Zählen** mit `my_strlen()` (MyBB, multibyte-sicher; Umlaute/Emoji = 1 Zeichen).
- Die Spalte, die eine Rangliste summiert, ergibt sich aus `count_markup` × `count_whitespace`.

### Modus `chara` / `player`
- `chara`: Gruppierung nach `p.uid`.
- `player`: Gruppierung nach Hauptaccount = `u.as_uid > 0 ? u.as_uid : u.uid` (EnhancedAccountSwitcher). Angezeigt werden Name/Link des Hauptaccounts (`build_profile_link(format_name(…))`), darunter die beitragenden Charas (nach Zeichen absteigend). Darstellung (`postranking_render_charas()`): ein einziger Chara, der nicht der Hauptaccount ist → Zeile „geschrieben als …“; ab zwei Charas ein aufklappbares `<details>` (ohne JS) mit gestapeltem Anteilsbalken (Segmentbreite per Inline-Custom-Property `--postranking-share`, gelöschte Charas schraffiert) und Liste aus Punkt · Name · Zeichen · Anteil · Beiträge. Gruppen-/Ausschlussfilter gelten für die **schreibenden** Accounts, nicht für den Hauptaccount.
- Fehlt die Spalte `users.as_uid` (`$db->field_exists('as_uid', 'users')`), verhält sich `player` wie `chara`; das ACP-Formular zeigt dazu einen Hinweis.

### Platzierung & Spalten
- Spalten: Platz · Name · Zeichen · Beiträge · Ø Zeichen/Beitrag (gerundet, `my_number_format()`); im Modus `player` zusätzlich die Chara-Liste unter dem Namen.
- Sortierung Zeichen DESC, bei Gleichstand Name ASC. **Wettkampf-Rang** (1, 2, 2, 4).
- Accounts mit 0 Zeichen im Zeitraum erscheinen nicht.

### Zeitraum
- `year`: 1. Jan 00:00 bis 31. Dez 23:59:59 des gewählten Jahres; Standard = aktuelles Jahr.
- `month`: Monatserster 00:00 bis Monatsletzter 23:59:59; Standard = aktueller Monat.
- `custom`: fester Zeitraum `period_start`–`period_end` (ACP-Eingabe per Datumsauswahl), keine Archivauswahl.
- `all`: keine Zeitgrenze, keine Archivauswahl.
- Grenzen werden in **Board-Zeit** berechnet (`$mybb->settings['timezoneoffset']`, Stunden als float) und als Unix-Zeit verglichen (`gmmktime(...) - offset * 3600`). DST wird nicht gesondert berücksichtigt (wie MyBB-Board-Offset).
- **Archiv:** GET-Parameter `period` (`2026` bzw. `2026-03`, streng per Regex validiert, sonst Standard). Auswahlliste vom frühesten zählbaren Beitrag der Rangliste (MIN(dateline) mit denselben Forenbedingungen) bis heute, neueste zuerst.

## Settings (settinggroup `postranking`)
Angelegt in `install()`, entfernt in `uninstall()` (nicht in activate/deactivate – Kit `AGENTS.md` Regel 1).

| Setting | optionscode | Zweck |
|---|---|---|
| `postranking_enabled` | yesno | Frontend-Seite, Header-Link und Index-Widget an/aus (Default Ja) |
| `postranking_perpage` | numeric | Einträge pro Seite auf `postranking.php`, `0` = alle (Default 50); Pagination per `multipage()` |
| `postranking_stats` | yesno | Gesamtstatistik auf der Startseite (Default Ja) |
| `postranking_stats_forums` | forumselect | Foren der Gesamtstatistik; nichts gewählt = Foren aller aktiven Ranglisten, `-1` = alle Foren |
| `postranking_stats_since` | text | Fester Forenbeginn für „Gemeinsam seit“ (`JJJJ-MM-TT` oder `JJJJ-MM` = nur Monat + Jahr); leer/ungültig = Datum des ersten Beitrags in den Statistik-Foren |
| `postranking_player_field` | numeric | ID des Profilfelds mit dem Spielnamen (`fidN`), `0` = aus. Wird beim Löschen in `postranking_deleted.player_name` gespeichert |
| `postranking_intro` | textarea | Erklärtext der Startseite (MyCode, kein HTML); leer = mitgelieferter Text `postranking_intro_default` aus der Sprachdatei |

Alle übrigen Optionen sind **pro Rangliste** in `postranking_rankings` gespeichert.

## Hooks
| Hook | Handler | Zweck |
|---|---|---|
| `datahandler_post_insert_post_end` | `postranking_handle_post_insert` | Cache für neue Antwort (`$handler->return_values['pid']`) |
| `datahandler_post_insert_thread_end` | `postranking_handle_post_insert` | Cache für ersten Beitrag eines neuen Themas |
| `datahandler_post_insert_merge` | `postranking_handle_post_insert` | Doppelpost wurde in bestehenden Beitrag gemergt (`return_values['pid']` = Zielpost) → neu berechnen |
| `datahandler_post_update_end` | `postranking_handle_post_update` | Cache nach Bearbeitung (`$handler->data['pid']`) |
| `class_moderation_merge_posts` | `postranking_handle_merge_posts` | `$arguments['pids']` neu berechnen (Ziel-Post hat neuen Text, andere sind gelöscht) |
| `class_moderation_delete_post` | `postranking_handle_delete_post` | Cache-Zeile der `pid` löschen (optional, Aufräumen) |
| `datahandler_user_delete_start` | `postranking_handle_user_delete` | Zu löschende Accounts mit Beiträgen in `postranking_deleted` erfassen (global registriert, läuft auch im ACP) |
| `global_intermediate` | `postranking_handle_header` | `{$postranking_link}` bereitstellen, nur wenn Plugin aktiv und mind. eine Rangliste sichtbar |
| `index_end` | `postranking_handle_index` | `{$postranking_index}` füllen: je aktive, sichtbare Rangliste mit `index_limit > 0` eine Box mit Top X (Standardzeitraum) |
| `admin_tools_menu` | `postranking_admin_menu` | Menüeintrag unter Tools & Wartung |
| `admin_tools_action_handler` | `postranking_admin_action_handler` | ACP-Modul registrieren |
| `admin_tools_permissions` | `postranking_admin_permissions` | ACP-Berechtigung |

Hook-Handler, die Posts neu berechnen, laufen über `postranking_cache_posts(array $pids)` (liest `message` + `CHAR_LENGTH(message)` per Query, schreibt per `REPLACE INTO`). Alle Hook-Handler sind defensiv: Fehler/fehlende pids → still nichts tun, nie die Seite brechen.

Template-Injection: `{$postranking_index}` wird in `activate()` per `find_replace_templatesets('index', '#' . preg_quote('{$forums}') . '#', "{\$forums}\n{\$postranking_index}")` eingefügt (Guard: nur wenn noch nicht vorhanden) und in `deactivate()` wieder entfernt. `{$postranking_link}` wird **nicht** automatisch eingefügt – README erklärt, wo man es ins `header`-Template setzt.

## Frontend-Seite `postranking.php`
- `define('IN_MYBB', 1); define('THIS_SCRIPT', 'postranking.php');` + `templatelist`, `global.php`; Breadcrumb über `add_breadcrumb()`.
- Plugin deaktiviert (`postranking_enabled` = 0) → `error_no_permission()`.
- Parameter: `id` (INT, Rangliste), `period` (STRING, validiert), `page` (INT).
- **Ohne `id`: Startseite** (`postranking_overview`), Reihenfolge: Tabelle mit `thead` „Posting-Rangliste“ und darunter der Erklärtext (Setting `postranking_intro` bzw. Standardtext), dann Gesamtstatistik. Keine Ranglisten-Karten: die Ranglisten erreicht man über die Tab-Leiste. Texte laufen über die volle Breite (keine Zeilenlängen-Begrenzung). Die Startseite berechnet **keine** Rangliste. Keine sichtbar → `error_no_permission()`. `id` nicht sichtbar/inaktiv → `error_no_permission()`.
- Oben: Tab-Leiste (`postranking_render_nav()`, immer sichtbar) mit „Übersicht“ als erstem Tab und allen sichtbaren Ranglisten (Links – Navigation, kein Aktions-Button, `conventions.md` §9) und bei `year`/`month` ein GET-Formular mit Zeitraum-Select + `<input type="submit" class="button">`.
- Beschreibung der Rangliste (Ausgabe über `postParser` mit `allow_mycode`, HTML aus), Zeitraum-Angabe in Klartext (`my_date()`), Hinweis auf Zählweise (mit/ohne Markup, mit/ohne Leerzeichen).
- Tabelle (`tborder`, `thead`, `tcat`, `trow1/2`), Leerzustand-Template.
- Nur lesend – kein POST, kein Schreibzugriff (außer Selbstheilung des Caches).

### Gesamtstatistik (Startseite, `core/stats.php`)
„Was wir gemeinsam geschrieben haben“: alle sichtbaren Beiträge (`p.visible = 1`, `t.visible = 1`) in den Statistik-Foren seit dem ersten Beitrag, **unabhängig von Account, Gruppe oder Löschung** – Beiträge, Zeichen (`chars_plain_ws`), Wörter (`words`), verschiedene Autor*innen-Namen, erster Beitrag. Steht auf der Startseite unter dem Erklärtext: h2, kurzer Einleitungstext, dann die Zahlen als `<dl>` in einer Zeile mit feinen Trennlinien (große Zahl, kleines Label darunter in normaler Schreibweise, mobil zweispaltig: Gemeinsam seit · Charas · Beiträge · Zeichen · Wörter; `postranking_stats`, `postranking_stats_tile`), ab zwei „Romanen“ (80.000 Wörter ≈ 300 Seiten) ein Vergleichssatz (`postranking_stats_number`). Ergebnis 10 Minuten im Datacache `postranking_stats` (Schlüssel = md5 der WHERE-Bedingung), aber nur, wenn vollständig. Fehlende/alte Cache-Zeilen oder `words IS NULL` werden pro Aufruf **höchstens 2000** nachgezählt (Seite bleibt schnell); bis dahin Hinweis „wird noch ausgezählt“. ACP „Neu aufbauen“ füllt alles auf einmal. Wörter: `[\p{L}\p{N}]+` mit Apostroph/Bindestrich verbunden.

### „Gemeinsam geschafft“ (jede Ranglisten-Seite, `core/stats.php`)
Oberhalb der Tabelle jeder Rangliste: die Summen **aller** Zeilen der Rangliste (nicht nur der aktuellen Seite) im gewählten Zeitraum, also mit genau ihren Kriterien (Foren, Gruppen, Ausschlüsse, gelöschte Charas, Zählweise der Zeichen). Gleiche Optik wie die Gesamtstatistik (`postranking_summary` + `postranking_stats_tile`). Kacheln: im Personen-Modus Personen · Charas · Beiträge · Zeichen · Wörter, sonst Charas · Beiträge · Zeichen · Wörter · Ø Zeichen pro Beitrag. Vergleichssatz ab zwei Romanen, darunter in Buchseiten (≈ 250 Wörter). Summen kommen aus `postranking_summarize_rows()`; die Aggregation liefert dafür je Zeile `words` und `words_missing`. Wörter mit `words IS NULL` zählt die Rangliste selbst nach (`postranking_heal_words()`, höchstens 2000 pro Aufruf), bis dahin Hinweis. Leere Rangliste = kein Block.

## Templates (`inc/plugins/postranking/templates/`)
`postranking_page`, `postranking_summary`, `postranking_overview`, `postranking_stats`, `postranking_stats_number`, `postranking_nav`, `postranking_nav_item`, `postranking_period_select`, `postranking_table`, `postranking_row`, `postranking_row_charas`, `postranking_row_alias`, `postranking_bar_segment`, `postranking_chara_item`, `postranking_deleted_badge`, `postranking_empty`, `postranking_header_link`, `postranking_index`, `postranking_index_box`, `postranking_index_row`.

## ACP-Modul (Tools & Wartung → Posting Ranking)
Tabs über `postranking_acp_nav_tabs(string $active): void` mit `$page->output_nav_tabs()`, jede `description` nicht leer:
1. **Ranglisten** (`list`): `Table` mit Titel, Modus, Zeitraum, Anzahl Foren, Index-Top-X, aktiv, Sortierung; `PopupMenu` mit Bearbeiten, Frontend ansehen, Löschen (Löschen per GET → `$page->output_confirm_action()`, schreibend erst beim POST).
2. **Hinzufügen** (`add`) / **Bearbeiten** (`edit`, `id`): `Form`/`FormContainer`:
   - Titel (Pflicht), Beschreibung (Textarea, MyCode erlaubt)
   - Modus `chara`/`player` (`generate_radio_button`), Hinweis wenn `as_uid` fehlt
   - Zeitraum-Typ (`generate_select_box`), Start/Ende über die native `$form->generate_date_select('period_start', $d, $m, $y)` bzw. `'period_end'` (liefert Felder `<name>_day`, `<name>_month`, `<name>_year`; Werte mit `checkdate()` prüfen; Pflicht + Start ≤ Ende nur bei `custom`; Umrechnung in Board-Zeit, Ende = 23:59:59)
   - Foren (`generate_forum_select('forums[]', $selected, ['multiple' => true, 'size' => 10])`, mind. eins Pflicht)
   - Gruppen als Groupselect wie bei MyBB-Settings (`postranking_acp_group_choice()`): Radio „Alle Gruppen“ (`groups_all` = 1 → `-1`) / „Ausgewählte Gruppen“ (0); die Mehrfachauswahl `generate_group_select('groups[]', …)` wird per jQuery nur bei „Ausgewählte Gruppen“ eingeblendet
   - Ausgeschlossene Accounts (Textarea, Usernamen kommagetrennt → beim Speichern in uids aufgelöst; unbekannte Namen → Fehlermeldung mit den Namen; beim Bearbeiten werden uids wieder als Namen angezeigt)
   - HTML/MyCode mitzählen (`generate_yes_no_radio`), Leerzeichen mitzählen (`generate_yes_no_radio`)
   - Sichtbar für (gleiches Groupselect, `view_all` / `view_groups[]`, „alle“ → `-1`)
   - Gelöschte Charas einbeziehen (`generate_yes_no_radio`, Default Ja)
   - Index-Widget Top X (`generate_numeric_field`, 0 = aus), aktiv (yes/no), Sortierung (numeric)
   - Speichern nur bei `$mybb->request_method === 'post'`; Validierungsfehler über `$page->output_inline_error()`; Erfolg `flash_message()` + `admin_redirect()`; `log_admin_action()`.
3. **Gelöschte Charas** (`deleted`): `Table` der Einträge (Name, Hauptaccount, Beiträge, Herkunft auto/von Hand mit Datum, PopupMenu Bearbeiten/Entfernen – Entfernen per GET → `output_confirm_action()`, schreibend erst beim POST) und darunter eine `Table` der **ungemappten Namen** (`p.uid = 0` ohne Eintrag, nur in Foren aller Ranglisten, meiste Beiträge zuerst) mit Link „Zuordnen“ → `deleted_add&username=…`; darunter (wenn es eine Rangliste gibt) der Knopf „Alle Namen übernehmen“ → `deleted_add_all` (POST, Rückfrage, dann `confirm=1`): je Name ein Eintrag wie von Hand ohne Hauptaccount, Spielname und Zeitraum; Namen mit vorhandenem Eintrag werden ausgelassen. Kontext-Tabs `deleted_add` / `deleted_edit`: Name (Pflicht, ≤ 120), Hauptaccount als Username (leer = eigene Person, unbekannter Name → Fehler; ein gespeicherter, nicht mehr existierender Hauptaccount bleibt beim Bearbeiten mit leerem Feld erhalten) und Spielname (≤ 120) sowie Beiträge von – bis (JJJJ-MM-TT, UTC, „bis“ inklusive → gespeichert als Beginn des Folgetags; unveränderte Felder behalten die exakt gespeicherten Grenzen). Statt Eindeutigkeit des Namens gilt: Einträge desselben Namens dürfen sich zeitlich nicht überschneiden. Die Liste zeigt zusätzlich Spielname und Zeitraum, Beitragszahlen je Eintrag, Herkunft auto/wiederhergestellt/von Hand. Speichern nur per POST + `log_admin_action()`. Fehlt die Tabelle (Dateien aktualisiert, Plugin noch nicht neu aktiviert) → Hinweis statt Fehler.
4. **Neu aufbauen** (`rebuild`): Erklärung + Formular „Zeichen-Cache neu aufbauen“ (POST). Batchweise (z. B. 500 Posts je Durchlauf nach `pid` aufsteigend, `start`-Parameter), danach Auto-Weiter-Formular (POST, mit Fortschritt) bis fertig; im ersten Batch `TRUNCATE`, im letzten verwaiste Zeilen löschen. Erfolg per `flash_message()`.
Einstellungen (enabled, perpage) liegen in ACP → Konfiguration → Einstellungen → Posting Ranking.

## Eigene Hooks / API
- Öffentliche Funktion `postranking_get_ranking(int $id, string $period = ''): array` (Zeilen der Rangliste, ungeescaped) – damit andere Plugins/Templates die Daten nutzen können.
- Eigener Hook `postranking_rows` (Argument per Referenz: `['ranking' => $ranking, 'rows' => &$rows]`) nach der Aggregation, vor dem Rendern. In README dokumentieren.

## Abhängigkeiten
Keine Pflicht-Abhängigkeiten. **Optional:** EnhancedAccountSwitcher (Spalte `users.as_uid`) für den Modus `player`; Erkennung über `$db->field_exists('as_uid', 'users')` (Muster wie Anschlusssuche `AccountResolver`).

## Berechtigungen
- **Rangliste ansehen:** Haupt-/Zusatzgruppe des betrachtenden Accounts (Gäste = Gruppe 1) in `view_groups` oder `view_groups` = `-1`; Rangliste `active = 1`; Setting `postranking_enabled`.
- **Index-Widget / Header-Link:** gleiche Sichtbarkeitsprüfung (`postranking_user_can_view(array $ranking): bool`).
- **ACP:** Berechtigung über `admin_tools_permissions`.
- Keine schreibenden Frontend-Aktionen.

## Branches (`conventions.md` §12)
- **`main`:** generisch. CSS mit plugin-eigenen Variablen `--postranking-*` (im Plugin-CSS selbst auf `:root` bzw. `.postranking` definiert), Stylesheet nach `boilerplate.md` §6 in alle Themes, Standard-MyBB-Klassen.
- **`h4w`:** nach Fertigstellung von `main` abgezweigt, danach nur noch `main` → `h4w` mergen. Anpassungen nach Style-Kit `docs/plugin-integration.md`: Farben als `var(--h4w-…, #fallback)`, Index-Widget als `.h4w-card` (`__title`, `__meta`), Tabelle in `.h4w-table-scroll`, Chara-Liste/Zählweise als `.h4w-badge`/`.h4w-muted`, Media Queries 768/480 px am Dateiende, keine festen Breiten > 300 px. Stylesheet nur im Master-Style (tid 1) mit `attachedto` = `postranking.php|index.php`. Index-Injection gegen das Index-Template des Style-Kits prüfen. Jede Anpassung in `H4W.md` (nur auf `h4w`) dokumentieren.

## What NOT to change
- Cache **nur pro `pid`**; Forum/Datum/Autor\*in/Sichtbarkeit **immer live per JOIN** – keine fid/uid/dateline-Spalten in `postranking_chars`, keine Summentabelle pro Account/Zeitraum.
- Selbstheilung über `msg_len` (MySQL `CHAR_LENGTH`) **nicht** durch einen Vergleich mit PHP-Längen ersetzen (Zeichensatz-Abweichungen würden Endlos-Neuberechnung auslösen).
- Eigener Markup-Strip-Helper ist Absicht (`text_parse_message()` reicht für eigene MyCodes/HTML nicht).
- **Keine** automatische Unterforen-Vererbung – nur exakt gewählte Foren zählen.
- Gruppenfilter beachtet Haupt- **und** Zusatzgruppen, aktueller Stand.
- Settings in `install()`/`uninstall()`, Templates/Stylesheet/Index-Injection in `activate()`/`deactivate()`.
- Schema-Ergänzungen (`include_deleted`, `postranking_deleted`) laufen über `postranking_migrate()` am Anfang von `activate()` mit `field_exists`/`table_exists`-Guards – bestehende Installationen brauchen nur Deaktivieren/Aktivieren.
- Gelöschte Charas werden über `posts.username` gemappt; die Erfassung **muss** in `datahandler_user_delete_start` laufen (danach sind die Accounts weg).
- `h4w`-Spezifisches (`--h4w-*`, `.h4w-*`-Klassen) nie auf `main`.
