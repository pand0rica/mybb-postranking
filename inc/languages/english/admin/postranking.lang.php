<?php
// Posting Ranking - admin language file (English)

// Plugin name and permission
$l['postranking'] = "Posting Ranking";
$l['postranking_description'] = "Rankings of how many characters accounts wrote in selected forums.";
$l['postranking_can_manage'] = "Can manage Posting Ranking?";

// Setting group and settings
$l['setting_group_postranking'] = "Posting Ranking";
$l['setting_group_postranking_desc'] = "Settings for the Posting Ranking plugin.";
$l['setting_postranking_enabled'] = "Enable Posting Ranking";
$l['setting_postranking_enabled_desc'] = "Enables the ranking page, the header link and the index widgets.";
$l['setting_postranking_perpage'] = "Entries per page";
$l['setting_postranking_perpage_desc'] = "Number of entries per page on the ranking page. 0 shows all entries.";
$l['setting_postranking_intro'] = "Text on the start page";
$l['setting_postranking_intro_desc'] = "Explanation shown on the start page (postranking.php). MyCode is allowed, HTML is not. Leave empty to show the built-in explanation.";
$l['setting_postranking_stats'] = "Show overall statistics";
$l['setting_postranking_stats_desc'] = "Shows posts, characters and words written together since the first post on the start page.";
$l['setting_postranking_stats_forums'] = "Forums of the overall statistics";
$l['setting_postranking_stats_forums_desc'] = "Forums whose posts count for the overall statistics. Select none to use the forums of all active rankings.";
$l['setting_postranking_stats_since'] = "Fixed forum start";
$l['setting_postranking_stats_since_desc'] = "Date shown as \"Together since\" in the overall statistics, as YYYY-MM-DD or YYYY-MM (shows only month and year). Leave empty to use the date of the first post in the statistics forums.";
$l['setting_postranking_player_field'] = "Profile field for the player name";
$l['setting_postranking_player_field_desc'] = "ID of the profile field that holds the name of the person behind the accounts (e.g. 5 for fid5). When an account is deleted, the player name of its main account is stored, so rankings per person can still name the person once every account is gone. 0 turns this off.";

// Admin log
$l['admin_log_tools_postranking_add'] = "Created ranking \"{1}\" (#{2})";
$l['admin_log_tools_postranking_edit'] = "Edited ranking \"{1}\" (#{2})";
$l['admin_log_tools_postranking_delete'] = "Deleted ranking \"{1}\" (#{2})";
$l['admin_log_tools_postranking_rebuild'] = "Rebuilt the character cache ({1} posts)";
$l['admin_log_tools_postranking_deleted_add'] = "Added deleted character \"{1}\" (#{2})";
$l['admin_log_tools_postranking_deleted_edit'] = "Edited deleted character \"{1}\" (#{2})";
$l['admin_log_tools_postranking_deleted_delete'] = "Removed deleted character \"{1}\" (#{2})";
$l['admin_log_tools_postranking_deleted_add_all'] = "Added {1} deleted characters in bulk";

// Tabs
$l['postranking_tab_list'] = "Rankings";
$l['postranking_tab_desc_list'] = "All rankings with their period, mode and visibility.";
$l['postranking_tab_add'] = "Add ranking";
$l['postranking_tab_desc_add'] = "Create a new ranking.";
$l['postranking_tab_edit'] = "Edit ranking";
$l['postranking_tab_desc_edit'] = "Change the settings of this ranking.";
$l['postranking_tab_rebuild'] = "Rebuild cache";
$l['postranking_tab_desc_rebuild'] = "Recalculate the stored character counts of all posts.";
$l['postranking_tab_deleted'] = "Deleted characters";
$l['postranking_tab_desc_deleted'] = "Posts of deleted accounts keep their name. Assign those names to a main account so the posts still count.";
$l['postranking_tab_deleted_add'] = "Add deleted character";
$l['postranking_tab_desc_deleted_add'] = "Map the name of a deleted character to the main account it belonged to.";
$l['postranking_tab_deleted_edit'] = "Edit deleted character";
$l['postranking_tab_desc_deleted_edit'] = "Change the name or the main account of this deleted character.";

// List
$l['postranking_list_title'] = "Rankings";
$l['postranking_col_title'] = "Title";
$l['postranking_col_mode'] = "Mode";
$l['postranking_col_period'] = "Period";
$l['postranking_col_forums'] = "Forums";
$l['postranking_col_index'] = "Index top X";
$l['postranking_col_active'] = "Active";
$l['postranking_col_order'] = "Order";
$l['postranking_no_rankings'] = "There are no rankings yet.";
$l['postranking_edit'] = "Edit";
$l['postranking_view'] = "View on forum";
$l['postranking_delete'] = "Delete";
$l['postranking_mode_chara'] = "Per character (every account on its own)";
$l['postranking_mode_player'] = "Per person (all characters of a person combined)";
$l['postranking_mode_chara_short'] = "Character";
$l['postranking_mode_player_short'] = "Person";
$l['postranking_period_year'] = "Calendar year";
$l['postranking_period_month'] = "Calendar month";
$l['postranking_period_custom'] = "Fixed period";
$l['postranking_period_all'] = "All time";

// Messages
$l['postranking_added'] = "The ranking was created.";
$l['postranking_updated'] = "The ranking was updated.";
$l['postranking_deleted'] = "The ranking was deleted.";
$l['postranking_confirm_delete'] = "Do you really want to delete the ranking \"{1}\"? The stored character counts are kept.";
$l['postranking_error_not_found'] = "This ranking does not exist.";
$l['postranking_error_title'] = "Please enter a title.";
$l['postranking_error_date'] = "Please enter valid start and end dates for the fixed period.";
$l['postranking_error_date_order'] = "The start date must not be after the end date.";
$l['postranking_error_forums'] = "Please select at least one forum.";
$l['postranking_error_groups'] = "Please select at least one group to count, or switch to 'All groups'.";
$l['postranking_error_view_groups'] = "Please select at least one group that may see the ranking, or switch to 'All groups'.";
$l['postranking_error_unknown_users'] = "These accounts to exclude were not found: {1}";
$l['postranking_save'] = "Save";

// Form
$l['postranking_form_title'] = "Ranking";
$l['postranking_form_name'] = "Title";
$l['postranking_form_name_desc'] = "Shown as heading and in the ranking navigation.";
$l['postranking_form_description'] = "Description";
$l['postranking_form_description_desc'] = "Optional text above the table. MyCode is allowed, HTML is not.";
$l['postranking_form_mode'] = "Mode";
$l['postranking_form_mode_desc'] = "Per character counts every account on its own. Per person combines all characters of a person (requires the Enhanced Account Switcher).";
$l['postranking_form_mode_no_as_uid'] = "The Enhanced Account Switcher was not found. Until it is installed, \"per person\" works like \"per character\".";
$l['postranking_form_period_type'] = "Period";
$l['postranking_form_period_type_desc'] = "Calendar year and calendar month reset automatically, past periods stay available on the ranking page. A fixed period uses the dates below. All time has no limit.";
$l['postranking_form_period_start'] = "Start date";
$l['postranking_form_period_start_desc'] = "Only used for a fixed period.";
$l['postranking_form_period_end'] = "End date";
$l['postranking_form_period_end_desc'] = "Only used for a fixed period. The whole end day is included.";
$l['postranking_form_forums'] = "Forums";
$l['postranking_form_forums_desc'] = "Only posts in exactly these forums count. Sub forums are not included automatically.";
$l['postranking_form_groups'] = "Counted groups";
$l['postranking_form_groups_desc'] = "Accounts with one of these groups (primary or additional group, current state) are counted.";
$l['postranking_form_all_groups'] = "All groups";
$l['postranking_form_select_groups'] = "Selected groups";
$l['postranking_form_select_groups_hint'] = "Hold Ctrl (Mac: Cmd) to select several groups.";
$l['postranking_form_exclude'] = "Excluded accounts";
$l['postranking_form_exclude_desc'] = "User names separated by commas. These accounts are never counted.";
$l['postranking_form_count_markup'] = "Count HTML and MyCode";
$l['postranking_form_count_markup_desc'] = "Yes counts the raw text including tags, no counts only the visible text.";
$l['postranking_form_count_whitespace'] = "Count spaces";
$l['postranking_form_count_whitespace_desc'] = "Yes counts spaces and line breaks as characters.";
$l['postranking_form_include_deleted'] = "Include deleted characters";
$l['postranking_form_include_deleted_desc'] = "Yes also counts posts of deleted characters listed under Deleted characters. Characters captured automatically are checked against the groups they had when they were deleted; entries added by hand always count.";
$l['postranking_form_view_groups'] = "Visible for";
$l['postranking_form_view_groups_desc'] = "Groups that may see this ranking (guests are in the Guests group).";
$l['postranking_form_index_limit'] = "Index widget: top X";
$l['postranking_form_index_limit_desc'] = "Number of entries shown on the forum index. 0 disables the widget for this ranking.";
$l['postranking_form_active'] = "Active";
$l['postranking_form_active_desc'] = "Inactive rankings are hidden from the forum.";
$l['postranking_form_disporder'] = "Display order";
$l['postranking_form_disporder_desc'] = "Rankings are sorted by this number, lowest first.";

// Rebuild
$l['postranking_rebuild_title'] = "Rebuild character cache";
$l['postranking_rebuild_desc'] = "Empties the cache and recalculates the character counts of all posts in batches. Normally not needed, the cache keeps itself up to date. Use it after installing the plugin on an existing forum (to avoid a slow first page view) or after importing posts. The page continues automatically until it is finished.";
$l['postranking_rebuild_button'] = "Rebuild cache";
$l['postranking_rebuild_running'] = "Rebuilding the cache";
$l['postranking_rebuild_progress'] = "{1} of {2} posts processed. The page continues automatically.";
$l['postranking_rebuild_continue'] = "Continue";
$l['postranking_rebuild_done'] = "The cache was rebuilt ({1} posts).";

// Deleted characters
$l['postranking_deleted_list_title'] = "Deleted characters";
$l['postranking_deleted_col_name'] = "Name";
$l['postranking_deleted_col_owner'] = "Main account";
$l['postranking_deleted_col_posts'] = "Posts";
$l['postranking_deleted_col_source'] = "Added";
$l['postranking_deleted_col_lastpost'] = "Last post";
$l['postranking_deleted_no_owner'] = "none (counts as a person of its own)";
$l['postranking_deleted_owner_missing'] = "account #{1} no longer exists";
$l['postranking_deleted_none'] = "No deleted characters yet. Accounts with posts are added here automatically when they get deleted.";
$l['postranking_deleted_info_auto'] = "automatically on {1}";
$l['postranking_deleted_info_manual'] = "by hand on {1}";
$l['postranking_deleted_info_old_uid'] = "Former user ID: {1}";
$l['postranking_deleted_unmapped_title'] = "Names from deleted accounts without an entry";
$l['postranking_deleted_unmapped_desc'] = "Posts of deleted accounts (user ID 0) in the forums of your rankings whose name has no entry yet, most posts first. Use Assign to add a name with its main account, or the button below the table to add all names at once without assignment.";
$l['postranking_deleted_unmapped_none'] = "Every name from deleted accounts in your ranking forums is assigned.";
$l['postranking_deleted_assign'] = "Assign";
$l['postranking_deleted_add_all'] = "Add all names";
$l['postranking_deleted_add_all_confirm'] = "Add {1} names without main account and player name? Their posts will then count in every ranking that includes deleted characters. Names of guests may be among them. You can only undo this by deleting the entries one by one.";
$l['postranking_deleted_add_all_skipped'] = "{1} names already have an entry with a limited post period and are left out; assign them one by one.";
$l['postranking_deleted_add_all_done'] = "{1} names have been added.";
$l['postranking_deleted_add_all_none'] = "There is no name that can be added in bulk. Assign the remaining names one by one.";
$l['postranking_deleted_form_title'] = "Deleted character";
$l['postranking_deleted_form_name'] = "Name";
$l['postranking_deleted_form_name_desc'] = "Exactly as it appears as the author of the old posts.";
$l['postranking_deleted_form_owner'] = "Main account";
$l['postranking_deleted_form_owner_desc'] = "User name of the main account the character belonged to. Leave empty to list the character on its own in rankings per person.";
$l['postranking_deleted_form_player'] = "Player name";
$l['postranking_deleted_form_player_desc'] = "Name of the person who played the character. Rankings per person show it when the main account no longer exists, and group deleted characters with the same player name.";
$l['postranking_deleted_col_player'] = "Player name";
$l['postranking_deleted_col_period'] = "Post period";
$l['postranking_deleted_period_all'] = "all";
$l['postranking_deleted_period_from'] = "from {1}";
$l['postranking_deleted_period_until'] = "until {1}";
$l['postranking_deleted_form_period'] = "Posts from – until";
$l['postranking_deleted_form_period_desc'] = "Optional, as YYYY-MM-DD. Only posts of this name in this period belong to this entry; leave both empty for all posts. Use several entries with different periods when different people played a character with the same name.";
$l['postranking_deleted_error_period_date'] = "Enter the dates of the period as YYYY-MM-DD or leave them empty.";
$l['postranking_deleted_error_period_order'] = "The end of the period must be after its start.";
$l['postranking_deleted_info_tool'] = "restored from old data on {1}";
$l['postranking_deleted_form_info'] = "Entry";
$l['postranking_deleted_added'] = "The deleted character was added.";
$l['postranking_deleted_updated'] = "The deleted character was updated.";
$l['postranking_deleted_removed'] = "The entry was removed. Posts with this name no longer count.";
$l['postranking_deleted_confirm_delete'] = "Remove the entry \"{1}\"? Posts with this name will no longer count in any ranking.";
$l['postranking_deleted_error_not_found'] = "This entry does not exist.";
$l['postranking_deleted_error_name'] = "Enter the name of the deleted character.";
$l['postranking_deleted_error_name_length'] = "The name can be at most 120 characters long.";
$l['postranking_deleted_error_duplicate'] = "There already is an entry for \"{1}\" whose period overlaps. Give the entries different periods.";
$l['postranking_deleted_error_owner'] = "No account named \"{1}\" was found. Enter the user name of an existing main account or leave the field empty.";
$l['postranking_deleted_error_table'] = "The table for deleted characters is missing. Deactivate and activate the plugin once under Configuration - Plugins.";
