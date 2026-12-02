# Posting Ranking – Agent Instructions

Dieses Repo wird mit dem **MyBB Plugin Dev Kit** entwickelt. Bevor du hier etwas tust:

1. Lies zuerst das Dev-Kit: **`<Dev-Kit>/AGENTS.md`** und halte dich an alle dort
   verlinkten Standards. Das Kit ist die kanonische Quelle für Konventionen, Boilerplate,
   Debugging und Testing.
2. Lies dann in diesem Repo: `PROJECT_CONTEXT.md` (Kontext) und – in der Umsetzungsphase –
   `IMPLEMENTATION_PLAN.md` (die Arbeitsschritte).

Das Dev-Kit wird **nicht** in dieses Repo kopiert, sondern referenziert. `<Dev-Kit>` ist der
Ort, an dem das Kit in deiner Umgebung liegt (nennt der Startprompt der Sitzung bzw. die
Person im Chat). Liegt es nicht vor, frag danach, statt zu raten.

## Kurz-Kontext
Posting Ranking (`postranking`, Präfix `postranking_`) zählt die Zeichen sichtbarer Beiträge in
ausgewählten Foren und zeigt im ACP konfigurierte Ranglisten (pro Chara oder pro Person über
EnhancedAccountSwitcher `as_uid`, Zeitraum Jahr/Monat/fest/gesamt, Gruppen + Ausschlussliste,
Zählweise mit/ohne Markup und Leerzeichen). Zeichen-Cache nur pro `pid`, alles andere live per JOIN.
Branches: `main` (generisch) und `h4w` (Style-Kit-Anpassungen, nur `main` → `h4w` mergen).

## Sprache
Antworten Deutsch, Code/Bezeichner Englisch. PHP 7.4 + 8.x. Keine externen Libraries.
Alle Texte (Begleitdateien, Sprachdateien, Templates, Settings) geschlechtergerecht:
genderneutral, sonst Gender-Sternchen; Englisch neutral (Kit `standards/conventions.md` §10).

## Phasen (werden einzeln ausgelöst)

| Eingabe | Phase | Folge dieser Kit-Datei |
|---|---|---|
| „umsetzen / implementieren" | Umsetzung | `<Dev-Kit>/workflows/2-implement.md` + `IMPLEMENTATION_PLAN.md` |
| „reviewe das Projekt" | Review | `<Dev-Kit>/workflows/3-review.md` |
| „release das Projekt" | Release | `<Dev-Kit>/workflows/4-release.md` |

## Die 5 goldenen Regeln (Kurzform, Details im Kit)
Keine Core-Edits · `TABLE_PREFIX` · `$mybb->get_input()` · POST + `verify_post_check()` ·
alles mit Präfix `postranking_`. Ausgabe `htmlspecialchars_uni()`, SQL `escape_string()`/`(int)`.
