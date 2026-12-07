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
$l['setting_postranking_intro'] = "Text auf der Startseite";
$l['setting_postranking_intro_desc'] = "Erklärung oben auf der Startseite (postranking.php). MyCode ist erlaubt, HTML nicht. Leer lassen, um die mitgelieferte Erklärung anzuzeigen.";
$l['setting_postranking_stats'] = "Gesamtstatistik anzeigen";
$l['setting_postranking_stats_desc'] = "Zeigt auf der Startseite, wie viele Beiträge, Zeichen und Wörter seit dem ersten Beitrag gemeinsam geschrieben wurden.";
$l['setting_postranking_stats_forums'] = "Foren der Gesamtstatistik";
$l['setting_postranking_stats_forums_desc'] = "Foren, deren Beiträge in die Gesamtstatistik einfließen. Wählst du keins aus, zählen die Foren aller aktiven Ranglisten.";
$l['setting_postranking_stats_since'] = "Fester Forenbeginn";
$l['setting_postranking_stats_since_desc'] = "Datum, das in der Gesamtstatistik unter „Gemeinsam seit“ steht, als JJJJ-MM-TT oder JJJJ-MM (zeigt nur Monat und Jahr). Leer lassen, um das Datum des ersten Beitrags in den Statistik-Foren zu verwenden.";
$l['setting_postranking_player_field'] = "Profilfeld für den Spielnamen";
$l['setting_postranking_player_field_desc'] = "ID des Profilfelds, in dem der Name der Person hinter den Accounts steht (z. B. 5 für fid5). Beim Löschen eines Accounts wird der Spielname seines Hauptaccounts gespeichert, damit Ranglisten pro Person die Person auch dann noch nennen können, wenn alle ihre Accounts gelöscht sind. 0 schaltet das ab.";

// Admin-Log
$l['admin_log_tools_postranking_add'] = "Rangliste \"{1}\" (#{2}) angelegt";
$l['admin_log_tools_postranking_edit'] = "Rangliste \"{1}\" (#{2}) bearbeitet";
$l['admin_log_tools_postranking_delete'] = "Rangliste \"{1}\" (#{2}) gelöscht";
$l['admin_log_tools_postranking_rebuild'] = "Zeichen-Cache neu aufgebaut ({1} Beiträge)";
$l['admin_log_tools_postranking_deleted_add'] = "Gelöschten Chara \"{1}\" (#{2}) eingetragen";
$l['admin_log_tools_postranking_deleted_edit'] = "Gelöschten Chara \"{1}\" (#{2}) bearbeitet";
$l['admin_log_tools_postranking_deleted_delete'] = "Gelöschten Chara \"{1}\" (#{2}) entfernt";
$l['admin_log_tools_postranking_deleted_add_all'] = "{1} gelöschte Charas gesammelt eingetragen";

// Tabs
$l['postranking_tab_list'] = "Ranglisten";
$l['postranking_tab_desc_list'] = "Alle Ranglisten mit Zeitraum, Modus und Sichtbarkeit.";
$l['postranking_tab_add'] = "Rangliste hinzufügen";
$l['postranking_tab_desc_add'] = "Eine neue Rangliste anlegen.";
$l['postranking_tab_edit'] = "Rangliste bearbeiten";
$l['postranking_tab_desc_edit'] = "Die Einstellungen dieser Rangliste ändern.";
$l['postranking_tab_rebuild'] = "Cache neu aufbauen";
$l['postranking_tab_desc_rebuild'] = "Die gespeicherten Zeichenzahlen aller Beiträge neu berechnen.";
$l['postranking_tab_deleted'] = "Gelöschte Charas";
$l['postranking_tab_desc_deleted'] = "Beiträge gelöschter Accounts behalten ihren Namen. Ordne diese Namen einem Hauptaccount zu, damit die Beiträge weiter zählen.";
$l['postranking_tab_deleted_add'] = "Gelöschten Chara eintragen";
$l['postranking_tab_desc_deleted_add'] = "Den Namen eines gelöschten Charas dem Hauptaccount zuordnen, zu dem er gehörte.";
$l['postranking_tab_deleted_edit'] = "Gelöschten Chara bearbeiten";
$l['postranking_tab_desc_deleted_edit'] = "Name oder Hauptaccount dieses gelöschten Charas ändern.";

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
$l['postranking_error_groups'] = "Bitte wähle mindestens eine Gruppe aus, die gezählt wird, oder stelle auf „Alle Gruppen“ um.";
$l['postranking_error_view_groups'] = "Bitte wähle mindestens eine Gruppe aus, die die Rangliste sehen darf, oder stelle auf „Alle Gruppen“ um.";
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
$l['postranking_form_select_groups'] = "Ausgewählte Gruppen";
$l['postranking_form_select_groups_hint'] = "Mehrere Gruppen wählst du mit gedrückter Strg-Taste (Mac: Cmd) aus.";
$l['postranking_form_exclude'] = "Ausgeschlossene Accounts";
$l['postranking_form_exclude_desc'] = "Usernamen, durch Kommas getrennt. Diese Accounts werden nie gezählt.";
$l['postranking_form_count_markup'] = "HTML und MyCode mitzählen";
$l['postranking_form_count_markup_desc'] = "Ja zählt den Rohtext samt Tags, Nein zählt nur den sichtbaren Text.";
$l['postranking_form_count_whitespace'] = "Leerzeichen mitzählen";
$l['postranking_form_count_whitespace_desc'] = "Ja zählt Leerzeichen und Zeilenumbrüche als Zeichen.";
$l['postranking_form_include_deleted'] = "Gelöschte Charas einbeziehen";
$l['postranking_form_include_deleted_desc'] = "Ja zählt auch die Beiträge gelöschter Charas, die unter Gelöschte Charas eingetragen sind. Automatisch erfasste Charas werden mit den Gruppen geprüft, die sie beim Löschen hatten; von Hand eingetragene zählen immer.";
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

// Gelöschte Charas
$l['postranking_deleted_list_title'] = "Gelöschte Charas";
$l['postranking_deleted_col_name'] = "Name";
$l['postranking_deleted_col_owner'] = "Hauptaccount";
$l['postranking_deleted_col_posts'] = "Beiträge";
$l['postranking_deleted_col_source'] = "Eingetragen";
$l['postranking_deleted_col_lastpost'] = "Letzter Beitrag";
$l['postranking_deleted_no_owner'] = "keiner (zählt als eigene Person)";
$l['postranking_deleted_owner_missing'] = "Account #{1} existiert nicht mehr";
$l['postranking_deleted_none'] = "Noch keine gelöschten Charas. Accounts mit Beiträgen landen hier automatisch, sobald sie gelöscht werden.";
$l['postranking_deleted_info_auto'] = "automatisch am {1}";
$l['postranking_deleted_info_manual'] = "von Hand am {1}";
$l['postranking_deleted_info_old_uid'] = "Ehemalige User-ID: {1}";
$l['postranking_deleted_unmapped_title'] = "Namen gelöschter Accounts ohne Eintrag";
$l['postranking_deleted_unmapped_desc'] = "Beiträge gelöschter Accounts (User-ID 0) in den Foren deiner Ranglisten, deren Name noch keinen Eintrag hat, die meisten Beiträge zuerst. Mit Zuordnen trägst du einen Namen samt Hauptaccount ein, mit dem Knopf unter der Tabelle alle Namen auf einmal ohne Zuordnung.";
$l['postranking_deleted_unmapped_none'] = "Alle Namen gelöschter Accounts in den Foren deiner Ranglisten sind zugeordnet.";
$l['postranking_deleted_assign'] = "Zuordnen";
$l['postranking_deleted_add_all'] = "Alle Namen übernehmen";
$l['postranking_deleted_add_all_confirm'] = "{1} Namen ohne Hauptaccount und Spielname eintragen? Ihre Beiträge zählen dann in den Ranglisten mit, die gelöschte Charas einbeziehen. Darunter können auch Namen von Gästen sein. Rückgängig machen kannst du das nur, indem du die Einträge einzeln entfernst.";
$l['postranking_deleted_add_all_skipped'] = "{1} Namen haben schon einen Eintrag mit begrenztem Zeitraum und werden ausgelassen; ordne sie einzeln zu.";
$l['postranking_deleted_add_all_done'] = "{1} Namen wurden eingetragen.";
$l['postranking_deleted_add_all_none'] = "Es gibt keinen Namen, der sich gesammelt übernehmen lässt. Ordne die verbliebenen Namen einzeln zu.";
$l['postranking_deleted_form_title'] = "Gelöschter Chara";
$l['postranking_deleted_form_name'] = "Name";
$l['postranking_deleted_form_name_desc'] = "Genau so, wie er bei den alten Beiträgen als Autor*in steht.";
$l['postranking_deleted_form_owner'] = "Hauptaccount";
$l['postranking_deleted_form_owner_desc'] = "Username des Hauptaccounts, zu dem der Chara gehörte. Leer lassen, dann steht der Chara in Ranglisten pro Person als eigene Zeile.";
$l['postranking_deleted_form_player'] = "Spielname";
$l['postranking_deleted_form_player_desc'] = "Name der Person, die den Chara gespielt hat. Ranglisten pro Person zeigen ihn, wenn der Hauptaccount nicht mehr existiert, und fassen gelöschte Charas mit gleichem Spielnamen zusammen.";
$l['postranking_deleted_col_player'] = "Spielname";
$l['postranking_deleted_col_period'] = "Beitragszeitraum";
$l['postranking_deleted_period_all'] = "alle";
$l['postranking_deleted_period_from'] = "ab {1}";
$l['postranking_deleted_period_until'] = "bis {1}";
$l['postranking_deleted_form_period'] = "Beiträge von – bis";
$l['postranking_deleted_form_period_desc'] = "Optional, als JJJJ-MM-TT. Nur Beiträge dieses Namens aus diesem Zeitraum gehören zu diesem Eintrag; beide Felder leer = alle Beiträge. Mehrere Einträge mit verschiedenen Zeiträumen anlegen, wenn verschiedene Personen einen Chara mit demselben Namen gespielt haben.";
$l['postranking_deleted_error_period_date'] = "Gib die Daten des Zeitraums als JJJJ-MM-TT an oder lass sie leer.";
$l['postranking_deleted_error_period_order'] = "Das Ende des Zeitraums muss nach seinem Beginn liegen.";
$l['postranking_deleted_info_tool'] = "aus alten Daten wiederhergestellt am {1}";
$l['postranking_deleted_form_info'] = "Eintrag";
$l['postranking_deleted_added'] = "Der gelöschte Chara wurde eingetragen.";
$l['postranking_deleted_updated'] = "Der gelöschte Chara wurde aktualisiert.";
$l['postranking_deleted_removed'] = "Der Eintrag wurde entfernt. Beiträge mit diesem Namen zählen nicht mehr.";
$l['postranking_deleted_confirm_delete'] = "Den Eintrag \"{1}\" wirklich entfernen? Beiträge mit diesem Namen zählen dann in keiner Rangliste mehr.";
$l['postranking_deleted_error_not_found'] = "Diesen Eintrag gibt es nicht.";
$l['postranking_deleted_error_name'] = "Bitte gib den Namen des gelöschten Charas ein.";
$l['postranking_deleted_error_name_length'] = "Der Name darf höchstens 120 Zeichen lang sein.";
$l['postranking_deleted_error_duplicate'] = "Für „{1}“ gibt es schon einen Eintrag mit überlappendem Zeitraum. Gib den Einträgen verschiedene Zeiträume.";
$l['postranking_deleted_error_owner'] = "Es gibt keinen Account mit dem Namen \"{1}\". Gib den Usernamen eines bestehenden Hauptaccounts ein oder lass das Feld leer.";
$l['postranking_deleted_error_table'] = "Die Tabelle für gelöschte Charas fehlt. Deaktiviere und aktiviere das Plugin einmal unter Konfiguration - Plugins.";
