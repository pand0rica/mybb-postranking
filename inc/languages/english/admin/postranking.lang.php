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

// Admin log
$l['admin_log_tools_postranking_add'] = "Created ranking \"{1}\" (#{2})";
$l['admin_log_tools_postranking_edit'] = "Edited ranking \"{1}\" (#{2})";
$l['admin_log_tools_postranking_delete'] = "Deleted ranking \"{1}\" (#{2})";
$l['admin_log_tools_postranking_rebuild'] = "Rebuilt the character cache ({1} posts)";

// Tabs
$l['postranking_tab_list'] = "Rankings";
$l['postranking_tab_desc_list'] = "All rankings with their period, mode and visibility.";
$l['postranking_tab_add'] = "Add ranking";
$l['postranking_tab_desc_add'] = "Create a new ranking.";
$l['postranking_tab_edit'] = "Edit ranking";
$l['postranking_tab_desc_edit'] = "Change the settings of this ranking.";
$l['postranking_tab_rebuild'] = "Rebuild cache";
$l['postranking_tab_desc_rebuild'] = "Recalculate the stored character counts of all posts.";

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
$l['postranking_error_groups'] = "Please select at least one group to count, or tick all groups.";
$l['postranking_error_view_groups'] = "Please select at least one group that may see the ranking, or tick all groups.";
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
$l['postranking_form_exclude'] = "Excluded accounts";
$l['postranking_form_exclude_desc'] = "User names separated by commas. These accounts are never counted.";
$l['postranking_form_count_markup'] = "Count HTML and MyCode";
$l['postranking_form_count_markup_desc'] = "Yes counts the raw text including tags, no counts only the visible text.";
$l['postranking_form_count_whitespace'] = "Count spaces";
$l['postranking_form_count_whitespace_desc'] = "Yes counts spaces and line breaks as characters.";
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
