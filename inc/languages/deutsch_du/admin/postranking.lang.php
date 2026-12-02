<?php
// Posting Ranking - Admin-Sprachdatei (Deutsch, Du-Form)

// Plugin-Name und Berechtigung
$l['postranking'] = "Posting-Rangliste";
$l['postranking_description'] = "Ranglisten darüber, wie viele Zeichen Accounts in ausgewählten Foren geschrieben haben.";
$l['postranking_can_manage'] = "Kann die Posting-Rangliste verwalten?";

// Settinggroup und Einstellungen
$l['setting_group_postranking'] = "Posting-Rangliste";
$l['setting_group_postranking_desc'] = "Einstellungen für das Plugin Posting-Rangliste.";
$l['setting_postranking_enabled'] = "Posting-Rangliste aktivieren";
$l['setting_postranking_enabled_desc'] = "Schaltet die Ranglisten-Seite, den Header-Link und die Index-Widgets ein oder aus.";
$l['setting_postranking_perpage'] = "Einträge pro Seite";
$l['setting_postranking_perpage_desc'] = "Anzahl der Einträge pro Seite auf der Ranglisten-Seite. 0 zeigt alle Einträge.";

// Admin-Log
$l['admin_log_tools_postranking_add'] = "Rangliste \"{1}\" (#{2}) angelegt";
$l['admin_log_tools_postranking_edit'] = "Rangliste \"{1}\" (#{2}) bearbeitet";
$l['admin_log_tools_postranking_delete'] = "Rangliste \"{1}\" (#{2}) gelöscht";
$l['admin_log_tools_postranking_rebuild'] = "Zeichen-Cache neu aufgebaut ({1} Beiträge)";

// Tabs
$l['postranking_tab_list'] = "Ranglisten";
$l['postranking_tab_desc_list'] = "Alle Ranglisten mit Zeitraum, Modus und Sichtbarkeit.";
$l['postranking_tab_add'] = "Rangliste hinzufügen";
$l['postranking_tab_desc_add'] = "Eine neue Rangliste anlegen.";
$l['postranking_tab_edit'] = "Rangliste bearbeiten";
$l['postranking_tab_desc_edit'] = "Die Einstellungen dieser Rangliste ändern.";
$l['postranking_tab_rebuild'] = "Cache neu aufbauen";
$l['postranking_tab_desc_rebuild'] = "Die gespeicherten Zeichenzahlen aller Beiträge neu berechnen.";

// Liste
$l['postranking_list_title'] = "Ranglisten";
$l['postranking_col_title'] = "Titel";
$l['postranking_col_mode'] = "Modus";
$l['postranking_col_period'] = "Zeitraum";
$l['postranking_col_forums'] = "Foren";
$l['postranking_col_index'] = "Index Top X";
$l['postranking_col_active'] = "Aktiv";
$l['postranking_col_order'] = "Sortierung";
$l['postranking_no_rankings'] = "Es gibt noch keine Ranglisten.";
$l['postranking_edit'] = "Bearbeiten";
$l['postranking_view'] = "Im Forum ansehen";
$l['postranking_delete'] = "Löschen";
$l['postranking_mode_chara'] = "Pro Chara (jeder Account einzeln)";
$l['postranking_mode_player'] = "Pro Person (alle Charas einer Person zusammengefasst)";
$l['postranking_mode_chara_short'] = "Chara";
$l['postranking_mode_player_short'] = "Person";
$l['postranking_period_year'] = "Kalenderjahr";
$l['postranking_period_month'] = "Kalendermonat";
$l['postranking_period_custom'] = "Fester Zeitraum";
$l['postranking_period_all'] = "Gesamter Zeitraum";

// Meldungen
$l['postranking_added'] = "Die Rangliste wurde angelegt.";
$l['postranking_updated'] = "Die Rangliste wurde aktualisiert.";
$l['postranking_deleted'] = "Die Rangliste wurde gelöscht.";
$l['postranking_confirm_delete'] = "Möchtest du die Rangliste \"{1}\" wirklich löschen? Die gespeicherten Zeichenzahlen bleiben erhalten.";
$l['postranking_error_not_found'] = "Diese Rangliste existiert nicht.";
$l['postranking_error_title'] = "Bitte gib einen Titel ein.";
$l['postranking_error_date'] = "Bitte gib für den festen Zeitraum gültige Start- und Enddaten ein.";
$l['postranking_error_date_order'] = "Das Startdatum darf nicht nach dem Enddatum liegen.";
$l['postranking_error_forums'] = "Bitte wähle mindestens ein Forum aus.";
$l['postranking_error_groups'] = "Bitte wähle mindestens eine Gruppe aus, die gezählt wird, oder setze den Haken bei allen Gruppen.";
$l['postranking_error_view_groups'] = "Bitte wähle mindestens eine Gruppe aus, die die Rangliste sehen darf, oder setze den Haken bei allen Gruppen.";
$l['postranking_error_unknown_users'] = "Diese auszuschließenden Accounts wurden nicht gefunden: {1}";
$l['postranking_save'] = "Speichern";

// Formular
$l['postranking_form_title'] = "Rangliste";
$l['postranking_form_name'] = "Titel";
$l['postranking_form_name_desc'] = "Wird als Überschrift und in der Ranglisten-Navigation angezeigt.";
$l['postranking_form_description'] = "Beschreibung";
$l['postranking_form_description_desc'] = "Optionaler Text über der Tabelle. MyCode ist erlaubt, HTML nicht.";
$l['postranking_form_mode'] = "Modus";
$l['postranking_form_mode_desc'] = "Pro Chara zählt jeden Account einzeln. Pro Person fasst alle Charas einer Person zusammen (benötigt den Enhanced Account Switcher).";
$l['postranking_form_mode_no_as_uid'] = "Der Enhanced Account Switcher wurde nicht gefunden. Solange er nicht installiert ist, verhält sich \"Pro Person\" wie \"Pro Chara\".";
$l['postranking_form_period_type'] = "Zeitraum";
$l['postranking_form_period_type_desc'] = "Kalenderjahr und Kalendermonat setzen sich automatisch zurück, vergangene Zeiträume bleiben auf der Ranglisten-Seite abrufbar. Ein fester Zeitraum nutzt die Daten darunter. Gesamter Zeitraum hat keine Begrenzung.";
$l['postranking_form_period_start'] = "Startdatum";
$l['postranking_form_period_start_desc'] = "Wird nur bei einem festen Zeitraum verwendet.";
$l['postranking_form_period_end'] = "Enddatum";
$l['postranking_form_period_end_desc'] = "Wird nur bei einem festen Zeitraum verwendet. Der gesamte Endtag zählt mit.";
$l['postranking_form_forums'] = "Foren";
$l['postranking_form_forums_desc'] = "Nur Beiträge in genau diesen Foren zählen. Unterforen werden nicht automatisch einbezogen.";
$l['postranking_form_groups'] = "Gezählte Gruppen";
$l['postranking_form_groups_desc'] = "Accounts mit einer dieser Gruppen (Haupt- oder Zusatzgruppe, aktueller Stand) werden gezählt.";
$l['postranking_form_all_groups'] = "Alle Gruppen";
$l['postranking_form_exclude'] = "Ausgeschlossene Accounts";
$l['postranking_form_exclude_desc'] = "Usernamen, durch Kommas getrennt. Diese Accounts werden nie gezählt.";
$l['postranking_form_count_markup'] = "HTML und MyCode mitzählen";
$l['postranking_form_count_markup_desc'] = "Ja zählt den Rohtext samt Tags, Nein zählt nur den sichtbaren Text.";
$l['postranking_form_count_whitespace'] = "Leerzeichen mitzählen";
$l['postranking_form_count_whitespace_desc'] = "Ja zählt Leerzeichen und Zeilenumbrüche als Zeichen.";
$l['postranking_form_view_groups'] = "Sichtbar für";
$l['postranking_form_view_groups_desc'] = "Gruppen, die diese Rangliste sehen dürfen (Gäste gehören zur Gruppe Gäste).";
$l['postranking_form_index_limit'] = "Index-Widget: Top X";
$l['postranking_form_index_limit_desc'] = "Anzahl der Einträge auf der Forenübersicht. 0 schaltet das Widget für diese Rangliste aus.";
$l['postranking_form_active'] = "Aktiv";
$l['postranking_form_active_desc'] = "Inaktive Ranglisten sind im Forum nicht sichtbar.";
$l['postranking_form_disporder'] = "Sortierung";
$l['postranking_form_disporder_desc'] = "Ranglisten werden nach dieser Zahl sortiert, die niedrigste zuerst.";

// Neu aufbauen
$l['postranking_rebuild_title'] = "Zeichen-Cache neu aufbauen";
$l['postranking_rebuild_desc'] = "Leert den Cache und berechnet die Zeichenzahlen aller Beiträge in Etappen neu. Normalerweise nicht nötig, der Cache hält sich selbst aktuell. Nutze es nach der Installation auf einem bestehenden Forum (damit der erste Seitenaufruf nicht lange dauert) oder nach einem Import von Beiträgen. Die Seite läuft automatisch weiter, bis alles fertig ist.";
$l['postranking_rebuild_button'] = "Cache neu aufbauen";
$l['postranking_rebuild_running'] = "Cache wird neu aufgebaut";
$l['postranking_rebuild_progress'] = "{1} von {2} Beiträgen verarbeitet. Die Seite läuft automatisch weiter.";
$l['postranking_rebuild_continue'] = "Weiter";
$l['postranking_rebuild_done'] = "Der Cache wurde neu aufgebaut ({1} Beiträge).";
