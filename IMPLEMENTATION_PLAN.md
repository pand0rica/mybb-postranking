<!--
  Nummerierte, in sich geschlossene Arbeitsschritte für Phase 2.
  Jeder Schritt: Ziel · Dateien · Vorlage (kit-relativer Pfad) · Abnahme/Test.
  Schritt nach Erledigung auf `- [x]` setzen.
  KEINE Secrets/Verbindungsdaten in dieser Datei (conventions.md §8).
-->
# Posting Ranking – Implementation Plan

**Umsetzung:** folge `<Dev-Kit>/workflows/2-implement.md`. Schritte der Reihe nach. Fachliche
Details (Tabellen, Zählregeln, Hooks, ACP-Felder) stehen in `PROJECT_CONTEXT.md` – dort nachlesen,
nicht neu erfinden. Bei Unklarheit gezielt nachfragen, aber nicht umplanen.

Alle Kit-Pfade relativ zu `<Dev-Kit>`.

---

## Schritt 1 – Repo & Grundgerüst
- [x] **Ziel:** `git init` mit Branch `main` (falls noch kein Repo), `.gitignore`/`.claudeignore` aus
      `templates/repo-files/`. Hauptdatei mit Zugriffsschutz, `postranking_info()` (Name „Posting Ranking“,
      Autor pand0rica, Version 1.0.0, `compatibility` `18*`, `codename` `postranking`), `require_once` der
      vier `core/*.php`-Dateien (jeweils mit `IN_MYBB`-Guard), Hook-Registrierung laut `PROJECT_CONTEXT.md`
      „Hooks“ (Frontend-Hooks nur außerhalb `IN_ADMINCP`, ACP-Hooks nur innerhalb – Post-Hooks in beiden,
      weil das ACP ebenfalls Posts bearbeiten kann).
- **Dateien:** `inc/plugins/postranking.php`, `inc/plugins/postranking/core/{counter,period,ranking,hooks}.php` (leere Gerüste mit PHPDoc)
- **Vorlage:** `standards/boilerplate.md` §1, §2 · `standards/conventions.md` §1–§3
- **Abnahme:** `php -l` auf allen Dateien sauber; Plugin erscheint in der ACP-Pluginliste.

## Schritt 2 – install()/is_installed()/uninstall() (Tabellen + Settings)
- [x] **Ziel:** Tabellen `postranking_rankings` und `postranking_chars` exakt nach `PROJECT_CONTEXT.md`
      anlegen (`postranking_chars.pid` als PRIMARY KEY ohne AUTO_INCREMENT). settinggroup `postranking` mit
      `postranking_enabled` (yesno, 1) und `postranking_perpage` (numeric, 50). `is_installed()` prüft
      die Tabelle `postranking_rankings`. `uninstall()` droppt beide Tabellen, löscht Settings + Gruppe,
      `rebuild_settings()`.
- **Dateien:** `inc/plugins/postranking.php`
- **Vorlage:** `standards/boilerplate.md` §3, §4 · `standards/conventions.md` §4
- **Abnahme:** CLI-Lifecycle `install` legt Tabellen + 2 Settings an, `uninstall` entfernt alles (`standards/testing.md` §3).

## Schritt 3 – activate()/deactivate() (Templates, Stylesheet, Index-Injection)
- [x] **Ziel:** Templates aus `.tpl` laden (Liste der 12 Templates in `PROJECT_CONTEXT.md` „Templates“,
      zunächst als funktionierende Grundversion, Feinschliff in Schritt 8), Stylesheet
      `postranking.css` in alle Themes (`attachedto` = `postranking.php|index.php`),
      `{$postranking_index}` per `find_replace_templatesets()` hinter `{$forums}` im `index`-Template
      einfügen (idempotent). `deactivate()` als exaktes Spiegelbild (Templates `LIKE 'postranking%'`,
      Stylesheet, Injection entfernen) – Settings bleiben.
- **Dateien:** `inc/plugins/postranking.php`, `inc/plugins/postranking/templates/*.tpl`,
  `inc/plugins/postranking/assets/postranking.css`
- **Vorlage:** `standards/boilerplate.md` §5, §6, §8, §9 · `standards/debugging.md` (Punkt 21)
- **Abnahme:** CLI `install`→`activate`→`deactivate`→`uninstall` → alle Zähler 0 (Templates, Stylesheets,
  Settings, Tabellen, `{$postranking_index}` nicht mehr im `index`-Template).

## Schritt 4 – Zeichenzählung & Cache (`core/counter.php`)
- [x] **Ziel:**
  - `postranking_strip_markup(string $message): string` – Reihenfolge laut `PROJECT_CONTEXT.md` „Zählregeln“.
  - `postranking_count_chars(string $message): array` – liefert die vier Werte
    `chars_markup_ws`, `chars_markup_nows`, `chars_plain_ws`, `chars_plain_nows` (`my_strlen()`).
  - `postranking_cache_posts(array $pids): void` – pids `(int)`, leere/0 verwerfen, in Chunks à 200
    `SELECT pid, message, CHAR_LENGTH(message) AS msg_len FROM posts WHERE pid IN (…)`, Ergebnis per
    `REPLACE INTO postranking_chars` schreiben.
  - `postranking_delete_cache(array $pids): void`.
  - `postranking_count_column(array $ranking): string` – Whitelist-Mapping `count_markup` × `count_whitespace`
    → Spaltenname (nie Benutzereingabe in SQL).
- **Dateien:** `inc/plugins/postranking/core/counter.php`
- **Vorlage:** `standards/conventions.md` §3, §4, §11 · `standards/php8-compliance.md`
- **Abnahme:** CLI-Selbsttest (`standards/testing.md` §4) mit Fällen: reiner Text; Umlaute + Emoji
  (1 Zeichen je Glyphe); `[b]Hallo[/b]` → plain 5; eigener MyCode `[mytag=x]Text[/mytag]` → plain 4;
  `<div style="…">Text</div>` → plain 4; `<style>.a{}</style>Text` → plain 4; `[img]https://…[/img]Text` → plain 4;
  `&amp;` → plain 1; Zeilenumbrüche/Leerzeichen in `_nows` nicht gezählt.

## Schritt 5 – Zeitraum (`core/period.php`)
- [x] **Ziel:**
  - `postranking_board_offset(): float` aus `$mybb->settings['timezoneoffset']`.
  - `postranking_period_bounds(array $ranking, string $period): array` → `['start' => int|null, 'end' => int|null, 'key' => string, 'label' => string]`
    für `year`/`month`/`custom`/`all` (Standard = aktuelles Jahr/Monat in Board-Zeit; `period` per Regex
    `^\d{4}$` bzw. `^\d{4}-(0[1-9]|1[0-2])$` validiert, ungültig → Standard).
  - `postranking_period_options(array $ranking): array` – Archivliste vom frühesten zählbaren Beitrag
    (MIN(dateline) mit den Forenbedingungen der Rangliste) bis heute, neueste zuerst; leer bei `custom`/`all`.
  - `postranking_date_to_timestamp(int $y, int $m, int $d, bool $end_of_day): int` (für ACP).
- **Dateien:** `inc/plugins/postranking/core/period.php`
- **Vorlage:** `standards/conventions.md` §3 · `standards/php8-compliance.md`
- **Abnahme:** Selbsttest: Jahr 2026 bei Offset +1 → Start = `gmmktime(0,0,0,1,1,2026) - 3600`, Ende =
  `gmmktime(0,0,0,1,1,2027) - 3600 - 1`; Monat Feb in Schaltjahr; ungültiger `period` → Standard.

## Schritt 6 – Ranglisten-Logik (`core/ranking.php`)
- [x] **Ziel:**
  - CRUD: `postranking_db_get_ranking(int $id): ?array`, `postranking_db_get_rankings(bool $only_active): array`
    (Sortierung `disporder`, `title`), `postranking_db_save_ranking(array $data, int $id = 0): int`,
    `postranking_db_delete_ranking(int $id): void`. CSV-Felder beim Lesen in int-Arrays wandeln
    (`postranking_csv_to_ints()`), beim Schreiben aus int-Arrays bauen.
  - Sichtbarkeit: `postranking_user_can_view(array $ranking): bool` (Haupt- + Zusatzgruppen, Gäste = 1, `-1` = alle, `active`, Setting `postranking_enabled`); `postranking_get_visible_rankings(): array`.
  - Aggregation `postranking_get_ranking(int $id, string $period = ''): array`:
    1. Zeitraum bestimmen (Schritt 5).
    2. Gemeinsame WHERE-Bedingung bauen (`postranking_build_where()`): fids `(int)`/`implode`, Zeitgrenzen,
       `p.visible = 1`, `t.visible = 1`, `p.uid > 0`, Gruppenfilter (`u.usergroup IN (…)` OR
       `CONCAT(',', u.additionalgroups, ',') LIKE '%,<gid>,%'` je Gruppe, entfällt bei `-1`),
       `p.uid NOT IN (exclude)`. Leere Forenliste → leeres Ergebnis ohne Query.
    3. Selbstheilung: pids mit fehlender oder veralteter Cache-Zeile (`c.pid IS NULL OR c.msg_len <> CHAR_LENGTH(p.message)`) → `postranking_cache_posts()`.
    4. `SELECT p.uid, SUM(c.<spalte>) AS chars, COUNT(*) AS posts … GROUP BY p.uid` (INNER JOIN `threads`, `users`, `postranking_chars`).
    5. Modus `player` (nur wenn `as_uid` existiert): pro uid den Hauptaccount bestimmen, Summen zusammenführen,
       Charas je Hauptaccount mit eigenen Werten merken; Benutzerdaten des Hauptaccounts nachladen.
    6. Ø berechnen, Sortierung Zeichen DESC / Name ASC, Wettkampf-Rang vergeben, Zeilen mit 0 Zeichen entfernen.
    7. Hook `postranking_rows` ausführen (Args per Referenz, siehe `PROJECT_CONTEXT.md` „Eigene Hooks“).
    Rückgabe: `['ranking' => …, 'period' => …, 'rows' => [['rank','uid','username','usergroup','displaygroup','chars','posts','avg','charas' => [...]], …]]` – Rohdaten, Escaping erst beim Rendern.
- **Dateien:** `inc/plugins/postranking/core/ranking.php`
- **Vorlage:** `standards/conventions.md` §3, §4, §6, §7 (EnhancedAccountSwitcher)
- **Abnahme:** CLI-Selbsttest mit Fixtures (`standards/testing.md` §4, §7): 2 Foren (eines gewählt), 3 Accounts
  (zwei davon Charas desselben Hauptaccounts über `as_uid`), Beiträge innerhalb/außerhalb des Zeitraums,
  ein soft-gelöschter Beitrag, ein ausgeschlossener Account → Erwartungswerte für `chara` und `player`, Gleichstand → gleicher Rang. Fixtures danach vollständig entfernen.

## Schritt 7 – Post-Hooks (`core/hooks.php`)
- [x] **Ziel:** Handler laut `PROJECT_CONTEXT.md` „Hooks“: `postranking_handle_post_insert` (insert_post_end,
      insert_thread_end, insert_merge → `return_values['pid']`), `postranking_handle_post_update`
      (`data['pid']`), `postranking_handle_merge_posts` (`$arguments['pids']`),
      `postranking_handle_delete_post`. Defensiv: fehlende/0-pids → nichts tun.
- **Dateien:** `inc/plugins/postranking/core/hooks.php`, Registrierung in `inc/plugins/postranking.php`
- **Vorlage:** `standards/conventions.md` §5 · Hook-Signaturen (Datahandler-Objekt per Referenz) wie in `PROJECT_CONTEXT.md`
- **Abnahme:** Auf dem Testforum Antwort schreiben, bearbeiten, löschen → Cache-Zeile entsteht / wird
  aktualisiert / verschwindet (per SQL prüfen, `standards/testing.md` §1, §2).

## Schritt 8 – Frontend: Seite, Header-Link, Index-Widget
- [x] **Ziel:**
  - `postranking.php` laut `PROJECT_CONTEXT.md` „Frontend-Seite“ (Ranglisten-Navigation, Zeitraum-GET-Formular,
    Beschreibung, Zählweise-Hinweis, Tabelle mit `multipage()` bei `postranking_perpage > 0`, Leerzustand).
  - `postranking_handle_header` → `$postranking_link` (Template `postranking_header_link`).
  - `postranking_handle_index` → `$postranking_index` (Templates `postranking_index`, `postranking_index_box`,
    `postranking_index_row`; Link „ganze Rangliste“).
  - Ausgabe: Namen über `build_profile_link(format_name(htmlspecialchars_uni(...)))`, Zahlen über
    `my_number_format()`, Beschreibung über `postParser` (MyCode an, HTML aus), Titel `htmlspecialchars_uni()`.
  - Templates final ausgestalten; CSS auf `main` mit `--postranking-*`-Variablen, responsiv
    (Media Queries 768/480 px am Dateiende, keine festen Breiten > 300 px).
- **Dateien:** `postranking.php`, `inc/plugins/postranking/core/hooks.php`, `inc/plugins/postranking/templates/*.tpl`, `inc/plugins/postranking/assets/postranking.css`
- **Vorlage:** `standards/boilerplate.md` §11 · `standards/conventions.md` §5, §6, §9
- **Abnahme:** curl auf `postranking.php`, `postranking.php?id=<id>&period=<jahr>`, ungültiger `period`,
  nicht sichtbare `id` (→ Keine-Berechtigung-Seite) – `standards/testing.md` §5; Index zeigt Widget nur bei `index_limit > 0`.

## Schritt 9 – ACP-Modul
- [x] **Ziel:** Modul laut `PROJECT_CONTEXT.md` „ACP-Modul“: Tabs (`postranking_acp_nav_tabs()`), Liste mit
      `PopupMenu`, Hinzufügen/Bearbeiten mit `Form`/`FormContainer` (inkl. `generate_forum_select` multiple,
      `generate_group_select` multiple, `generate_date_select`, Usernamen-Ausschluss mit Auflösung, Hinweis bei
      fehlendem `as_uid`), Löschen über `output_confirm_action()`, Cache-Neuaufbau batchweise mit
      Auto-Weiter-POST-Formular. Schreibend nur bei `request_method === 'post'`, kein eigener Key-Check
      (`debugging.md` Punkt 23). `log_admin_action()` bei Speichern/Löschen/Neuaufbau.
- **Dateien:** `admin/modules/tools/postranking.php`, ACP-Hooks in `core/hooks.php`
- **Vorlage:** `standards/boilerplate.md` §12 · `standards/conventions.md` §6, §11
- **Abnahme:** `php -l`; Methoden-Abgleich gegen ein Referenzmodul; **manueller Klicktest an Nutzer\*in übergeben** (`standards/testing.md` §8): Rangliste anlegen (jeder Zeitraum-Typ), bearbeiten, Validierungsfehler (keine Foren, unbekannter Username, Start > Ende), löschen, Cache neu aufbauen.

## Schritt 10 – Sprachdateien
- [x] **Ziel:** alle genutzten Keys `postranking_*` definieren, Frontend- und Admin-Set strikt getrennt;
      englisch + deutsch_du; geschlechtergerecht (`standards/conventions.md` §10). Settings-Titel/-Beschreibungen
      in der Admin-Sprachdatei (`setting_postranking_*`, `setting_group_postranking*`).
- **Dateien:** `inc/languages/english/postranking.lang.php`, `inc/languages/english/admin/postranking.lang.php`,
  `inc/languages/deutsch_du/postranking.lang.php`, `inc/languages/deutsch_du/admin/postranking.lang.php`
- **Vorlage:** `standards/boilerplate.md` §13 · `standards/testing.md` §6
- **Abnahme:** `scripts/lang_check.py` ohne fehlende Keys.

## Schritt 11 – Selbsttests finalisieren
- [x] **Ziel:** `tests/cli-plugin.php` (Lifecycle inkl. Index-Injection-Rückbau) und `tests/cli-selftest.php`
      (Zählung Schritt 4, Zeitraum Schritt 5, Aggregation Schritt 6).
- **Vorlage:** `standards/testing.md` §3, §4, §7
- **Abnahme:** Lifecycle grün, Selbsttest 0 failed, keine Fixture-Reste.

## Schritt 12 – Branch `h4w`
- [x] **Ziel:** Erst wenn `main` fertig und committet ist: Branch `h4w` von `main` anlegen. Anpassungen laut
      `PROJECT_CONTEXT.md` „Branches“ nach Style-Kit `docs/plugin-integration.md`:
      CSS-Farben als `var(--h4w-…, #fallback)`, Index-Widget als `.h4w-card`, Tabelle in `.h4w-table-scroll`,
      Badges/Text-Helfer, Stylesheet nur im Master-Style (tid 1). Index-Injection gegen das Index-Template
      des Style-Kits prüfen (`debugging.md` Punkt 30). Alle Anpassungen in `H4W.md` (Datei · Zweck · Template).
- **Dateien:** `inc/plugins/postranking/assets/postranking.css`, betroffene `.tpl`, `inc/plugins/postranking.php` (Stylesheet-Installation), `H4W.md`
- **Vorlage:** `standards/conventions.md` §12 · `standards/debugging.md` Punkte 30–32
- **Abnahme:** Auf `main`: `git grep -n -I -E "h4w|--h4w"` findet nichts. Auf `h4w`: Testforum im Master-Design
  **und** einem dunklen Child-Design, mobil 375 px ohne seitliches Scrollen.

## Schritt 13 – Chara-Ansicht im Modus `player` (Redesign)
- [x] **Ziel:** Statt einer Fließtext-Liste: ein Chara, der nicht der Hauptaccount ist → „geschrieben als …“
      (`postranking_row_alias`); ab zwei Charas `<details>`/`<summary>` (ohne JS) mit gestapeltem Anteilsbalken
      (`postranking_bar_segment`, Breite über `--postranking-share`) und Liste (`postranking_chara_item`:
      Punkt · Name · Zeichen · Anteil · Beiträge). Abstufung per `nth-child(5n+k)`, `tabular-nums`,
      `:focus-visible`, `prefers-reduced-motion`, Media Queries 768/480 am Dateiende.
- **Dateien:** `core/hooks.php` (`postranking_render_charas()`), Templates `postranking_row_charas`, `postranking_row_alias`,
  `postranking_bar_segment`, `postranking_chara_item`, `assets/postranking.css`, Frontend-Sprachdateien
- **Abnahme:** Selbsttest „render“; Sichtprüfung Desktop + 375 px.

## Schritt 14 – Gelöschte Charas
- [x] **Ziel:** Tabelle `postranking_deleted` (Name → Hauptaccount), Spalte `include_deleted` je Rangliste,
      Migration in `activate()`, automatische Erfassung über `datahandler_user_delete_start`, Aggregation über
      `p.uid = 0 AND d.username = p.username` (Gruppen gespeichert bzw. Handeintrag immer), ACP-Tab
      „Gelöschte Charas“ mit Liste, Hinzufügen/Bearbeiten/Entfernen und Liste ungemappter Namen.
- **Dateien:** `core/deleted.php`, `core/ranking.php`, `core/counter.php`, `core/hooks.php`, `inc/plugins/postranking.php`,
  `admin/modules/tools/postranking.php`, Sprachdateien, Template `postranking_deleted_badge`
- **Vorlage:** `standards/boilerplate.md` §7 (Migration) · `standards/debugging.md` Punkt 28 (Escaping bei insert/update_query)
- **Abnahme:** `php tests/cli-plugin.php migrate` legt Spalte + Tabelle an; Selbsttest „deleted characters“
  (chara/player, `include_deleted = 0`, Gruppen, Ausschluss, echte Löschung per `UserDataHandler`) 0 failed;
  **manueller Klicktest** des ACP-Tabs an Nutzer\*in übergeben.

## Schritt 15 – Startseite `postranking.php`
- [x] **Ziel:** Ohne `id` eine Übersicht statt der ersten Rangliste: Erklärtext (Setting `postranking_intro`, Textarea,
      MyCode; leer = Standardtext aus der Sprachdatei) und je sichtbarer Rangliste eine Karte mit Titel, Beschreibung,
      Zeitraum, Wertung, Zählweise und Link – ohne Berechnung. Tab „Übersicht“ als erster Tab, Tab-Leiste immer sichtbar.
- **Dateien:** `postranking.php`, `core/hooks.php` (`postranking_format_text()`, `postranking_render_nav()`,
  `postranking_count_note()`, `postranking_render_cards()`), Templates `postranking_overview`, `postranking_overview_card`,
  `assets/postranking.css`, Sprachdateien, Setting in `postranking_install_settings()` (läuft auch in `activate()`)
- **Abnahme:** Selbsttest „start page“; Sichtprüfung Desktop + 375 px; Setting erscheint nach Deaktivieren/Aktivieren.

## Schritt 16 – Gesamtstatistik auf der Startseite
- [x] **Ziel:** Beiträge, Zeichen und Wörter aller sichtbaren Beiträge in den Statistik-Foren seit Forenbeginn als Satz
      („Was wir gemeinsam geschrieben haben“), Cache-Spalte `words` (Migration, NULL = ungezählt), begrenztes Nachzählen,
      Datacache 10 min, Settings `postranking_stats` / `postranking_stats_forums` / `postranking_stats_since` (fester Forenbeginn, sonst erster Beitrag).
- **Dateien:** `core/stats.php`, `core/counter.php` (`postranking_count_words()`), `inc/plugins/postranking.php`,
  `postranking.php`, Templates `postranking_stats`, `postranking_stats_number`, CSS, Sprachdateien
- **Abnahme:** Selbsttest „overall statistics“ + Wortzählung; Testforum: Cache neu aufbauen, Zahlen plausibel, Seite < 1 s.

---

Begleitdateien (README, PLUGIN_POST.html, CHANGELOG, LICENSE, FUNDING) macht Phase 3 (Review).
