<?php
/**
 * Posting Ranking - ACP module (Tools & Maintenance -> Posting Ranking).
 *
 * Tabs: rankings list, add / edit, rebuild cache. CSRF: admin/index.php checks the post key of
 * every POST and downgrades the request to GET on mismatch, so all writing branches only run
 * under request_method === 'post'. Link actions (delete) show a confirmation first.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

$lang->load('postranking');

$page->add_breadcrumb_item($lang->postranking, 'index.php?module=tools-postranking');

/**
 * Sub navigation shared by all pages of the module.
 *
 * @param string $active Key of the active tab (list, add, edit, rebuild).
 */
function postranking_acp_nav_tabs(string $active): void
{
    global $page, $lang, $mybb;

    $tabs = [
        'list'    => [
            'title'       => $lang->postranking_tab_list,
            'link'        => 'index.php?module=tools-postranking',
            'description' => $lang->postranking_tab_desc_list,
        ],
        'add'     => [
            'title'       => $lang->postranking_tab_add,
            'link'        => 'index.php?module=tools-postranking&amp;action=add',
            'description' => $lang->postranking_tab_desc_add,
        ],
        'deleted' => [
            'title'       => $lang->postranking_tab_deleted,
            'link'        => 'index.php?module=tools-postranking&amp;action=deleted',
            'description' => $lang->postranking_tab_desc_deleted,
        ],
        'rebuild' => [
            'title'       => $lang->postranking_tab_rebuild,
            'link'        => 'index.php?module=tools-postranking&amp;action=rebuild',
            'description' => $lang->postranking_tab_desc_rebuild,
        ],
    ];

    // Context tabs, only visible while they are active.
    if ($active === 'edit') {
        $tabs['edit'] = [
            'title'       => $lang->postranking_tab_edit,
            'link'        => 'index.php?module=tools-postranking&amp;action=edit&amp;id=' . $mybb->get_input('id', MyBB::INPUT_INT),
            'description' => $lang->postranking_tab_desc_edit,
        ];
    }
    if ($active === 'deleted_add') {
        $tabs['deleted_add'] = [
            'title'       => $lang->postranking_tab_deleted_add,
            'link'        => 'index.php?module=tools-postranking&amp;action=deleted_add',
            'description' => $lang->postranking_tab_desc_deleted_add,
        ];
    }
    if ($active === 'deleted_edit') {
        $tabs['deleted_edit'] = [
            'title'       => $lang->postranking_tab_deleted_edit,
            'link'        => 'index.php?module=tools-postranking&amp;action=deleted_edit&amp;id=' . $mybb->get_input('id', MyBB::INPUT_INT),
            'description' => $lang->postranking_tab_desc_deleted_edit,
        ];
    }

    $page->output_nav_tabs($tabs, $active);
}

/**
 * Board-time calendar parts of a timestamp for the date select fields.
 *
 * @param int $timestamp Unix timestamp (0 = now).
 * @return array day, month, year
 */
function postranking_acp_date_parts(int $timestamp): array
{
    if ($timestamp <= 0) {
        $timestamp = TIME_NOW;
    }
    $board = $timestamp + (int)round(postranking_board_offset() * 3600);

    return ['day' => (int)gmdate('j', $board), 'month' => (int)gmdate('n', $board), 'year' => (int)gmdate('Y', $board)];
}

/**
 * Names of users for a list of uids (comma separated, for the exclusion textarea).
 *
 * @param array $uids User IDs.
 * @return string
 */
function postranking_acp_uids_to_names(array $uids): string
{
    global $db;

    $clean = [];
    foreach ($uids as $uid) {
        if ((int)$uid > 0) {
            $clean[] = (int)$uid;
        }
    }
    if (empty($clean)) {
        return '';
    }

    $names = [];
    $query = $db->simple_select('users', 'username', 'uid IN (' . implode(',', $clean) . ')', ['order_by' => 'username']);
    while ($user = $db->fetch_array($query)) {
        $names[] = $user['username'];
    }

    return implode(', ', $names);
}

/**
 * Default values of the form (add).
 *
 * @return array
 */
function postranking_acp_form_defaults(): array
{
    $date = postranking_acp_date_parts(0);

    return [
        'title'            => '',
        'description'      => '',
        'mode'             => 'chara',
        'period_type'      => 'year',
        'start_day'        => $date['day'],
        'start_month'      => $date['month'],
        'start_year'       => $date['year'],
        'end_day'          => $date['day'],
        'end_month'        => $date['month'],
        'end_year'         => $date['year'],
        'forums'           => [],
        'groups'           => [],
        'groups_all'       => true,
        'exclude_names'    => '',
        'count_markup'     => 0,
        'count_whitespace' => 1,
        'include_deleted'  => 1,
        'view_groups'      => [],
        'view_all'         => true,
        'index_limit'      => 0,
        'active'           => 1,
        'disporder'        => 0,
    ];
}

/**
 * Form values from a stored ranking (edit).
 *
 * @param array $ranking Normalized ranking.
 * @return array
 */
function postranking_acp_form_from_ranking(array $ranking): array
{
    $start = postranking_acp_date_parts((int)$ranking['period_start']);
    $end = postranking_acp_date_parts((int)$ranking['period_end']);

    return [
        'title'            => $ranking['title'],
        'description'      => $ranking['description'],
        'mode'             => $ranking['mode'],
        'period_type'      => $ranking['period_type'],
        'start_day'        => $start['day'],
        'start_month'      => $start['month'],
        'start_year'       => $start['year'],
        'end_day'          => $end['day'],
        'end_month'        => $end['month'],
        'end_year'         => $end['year'],
        'forums'           => $ranking['forums'],
        'groups'           => in_array(-1, $ranking['groups'], true) ? [] : $ranking['groups'],
        'groups_all'       => in_array(-1, $ranking['groups'], true),
        'exclude_names'    => postranking_acp_uids_to_names($ranking['exclude_uids']),
        'count_markup'     => $ranking['count_markup'],
        'count_whitespace' => $ranking['count_whitespace'],
        'include_deleted'  => $ranking['include_deleted'],
        'view_groups'      => in_array(-1, $ranking['view_groups'], true) ? [] : $ranking['view_groups'],
        'view_all'         => in_array(-1, $ranking['view_groups'], true),
        'index_limit'      => $ranking['index_limit'],
        'active'           => $ranking['active'],
        'disporder'        => $ranking['disporder'],
    ];
}

/**
 * Reads the submitted form (POST) into form values.
 *
 * @return array
 */
function postranking_acp_read_form(): array
{
    global $mybb;

    $int_list = function (string $name) use ($mybb): array {
        $result = [];
        foreach ($mybb->get_input($name, MyBB::INPUT_ARRAY) as $value) {
            if (is_scalar($value) && (int)$value > 0) {
                $result[(int)$value] = (int)$value;
            }
        }

        return array_values($result);
    };

    return [
        'title'            => trim($mybb->get_input('title')),
        'description'      => $mybb->get_input('description'),
        'mode'             => $mybb->get_input('mode') === 'player' ? 'player' : 'chara',
        'period_type'      => in_array($mybb->get_input('period_type'), ['year', 'month', 'custom', 'all'], true)
            ? $mybb->get_input('period_type') : 'year',
        'start_day'        => $mybb->get_input('period_start_day', MyBB::INPUT_INT),
        'start_month'      => $mybb->get_input('period_start_month', MyBB::INPUT_INT),
        'start_year'       => $mybb->get_input('period_start_year', MyBB::INPUT_INT),
        'end_day'          => $mybb->get_input('period_end_day', MyBB::INPUT_INT),
        'end_month'        => $mybb->get_input('period_end_month', MyBB::INPUT_INT),
        'end_year'         => $mybb->get_input('period_end_year', MyBB::INPUT_INT),
        'forums'           => $int_list('forums'),
        'groups'           => $int_list('groups'),
        'groups_all'       => $mybb->get_input('groups_all', MyBB::INPUT_INT) === 1,
        'exclude_names'    => $mybb->get_input('exclude_names'),
        'count_markup'     => $mybb->get_input('count_markup', MyBB::INPUT_INT) === 1 ? 1 : 0,
        'count_whitespace' => $mybb->get_input('count_whitespace', MyBB::INPUT_INT) === 1 ? 1 : 0,
        'include_deleted'  => $mybb->get_input('include_deleted', MyBB::INPUT_INT) === 1 ? 1 : 0,
        'view_groups'      => $int_list('view_groups'),
        'view_all'         => $mybb->get_input('view_all', MyBB::INPUT_INT) === 1,
        'index_limit'      => max(0, min(100, $mybb->get_input('index_limit', MyBB::INPUT_INT))),
        'active'           => $mybb->get_input('active', MyBB::INPUT_INT) === 1 ? 1 : 0,
        'disporder'        => $mybb->get_input('disporder', MyBB::INPUT_INT),
    ];
}

/**
 * Validates form values and converts them to ranking data.
 *
 * @param array $form   Form values from postranking_acp_read_form().
 * @param array $errors Receives error messages (plain text already escaped for HTML).
 * @return array Ranking data for postranking_db_save_ranking().
 */
function postranking_acp_validate(array $form, array &$errors): array
{
    global $lang, $cache;

    $data = [
        'title'            => my_substr($form['title'], 0, 255),
        'description'      => $form['description'],
        'mode'             => $form['mode'],
        'period_type'      => $form['period_type'],
        'period_start'     => 0,
        'period_end'       => 0,
        'forums'           => [],
        'groups'           => [],
        'exclude_uids'     => [],
        'count_markup'     => $form['count_markup'],
        'count_whitespace' => $form['count_whitespace'],
        'include_deleted'  => $form['include_deleted'],
        'view_groups'      => [],
        'index_limit'      => $form['index_limit'],
        'active'           => $form['active'],
        'disporder'        => $form['disporder'],
    ];

    if ($form['title'] === '') {
        $errors[] = $lang->postranking_error_title;
    }

    // Fixed period: valid calendar dates, start <= end, end = 23:59:59 of the end day.
    if ($form['period_type'] === 'custom') {
        $start_ok = checkdate($form['start_month'], $form['start_day'], $form['start_year']) && $form['start_year'] >= 1970;
        $end_ok = checkdate($form['end_month'], $form['end_day'], $form['end_year']) && $form['end_year'] >= 1970;
        if (!$start_ok || !$end_ok) {
            $errors[] = $lang->postranking_error_date;
        } else {
            $data['period_start'] = postranking_date_to_timestamp($form['start_year'], $form['start_month'], $form['start_day'], false);
            $data['period_end'] = postranking_date_to_timestamp($form['end_year'], $form['end_month'], $form['end_day'], true);
            if ($data['period_start'] > $data['period_end']) {
                $errors[] = $lang->postranking_error_date_order;
            }
        }
    }

    // Forums: at least one, only existing forums.
    $forums_cache = $cache->read('forums');
    foreach ($form['forums'] as $fid) {
        if (!is_array($forums_cache) || isset($forums_cache[$fid])) {
            $data['forums'][] = (int)$fid;
        }
    }
    if (empty($data['forums'])) {
        $errors[] = $lang->postranking_error_forums;
    }

    // Counted groups: "all" or a selection.
    if ($form['groups_all']) {
        $data['groups'] = [-1];
    } else {
        $data['groups'] = $form['groups'];
        if (empty($data['groups'])) {
            $errors[] = $lang->postranking_error_groups;
        }
    }

    // View groups: "all" or a selection.
    if ($form['view_all']) {
        $data['view_groups'] = [-1];
    } else {
        $data['view_groups'] = $form['view_groups'];
        if (empty($data['view_groups'])) {
            $errors[] = $lang->postranking_error_view_groups;
        }
    }

    // Excluded accounts: user names (comma separated) -> uids, unknown names are an error.
    $unknown = [];
    foreach (explode(',', $form['exclude_names']) as $name) {
        $name = trim($name);
        if ($name === '') {
            continue;
        }
        $user = get_user_by_username($name, ['fields' => 'uid']);
        if (is_array($user) && !empty($user['uid'])) {
            $data['exclude_uids'][] = (int)$user['uid'];
        } else {
            $unknown[] = htmlspecialchars_uni($name);
        }
    }
    if (!empty($unknown)) {
        $errors[] = $lang->sprintf($lang->postranking_error_unknown_users, implode(', ', $unknown));
    }

    return $data;
}

/**
 * Renders the add / edit form.
 *
 * @param array  $form   Form values.
 * @param string $url    Form action URL (HTML escaped).
 * @param string $button Submit button label.
 */
function postranking_acp_render_form(array $form, string $url, string $button): void
{
    global $lang;

    $html = new Form($url, 'post');

    $container = new FormContainer($lang->postranking_form_title);

    $container->output_row(
        $lang->postranking_form_name . ' <em>*</em>',
        $lang->postranking_form_name_desc,
        $html->generate_text_box('title', $form['title'], ['id' => 'title']),
        'title'
    );
    $container->output_row(
        $lang->postranking_form_description,
        $lang->postranking_form_description_desc,
        $html->generate_text_area('description', $form['description'], ['id' => 'description', 'rows' => 5, 'cols' => 60]),
        'description'
    );

    $mode_desc = $lang->postranking_form_mode_desc;
    if (!postranking_has_as_uid()) {
        $mode_desc .= '<br /><strong>' . $lang->postranking_form_mode_no_as_uid . '</strong>';
    }
    $container->output_row(
        $lang->postranking_form_mode,
        $mode_desc,
        $html->generate_radio_button('mode', 'chara', $lang->postranking_mode_chara, ['checked' => $form['mode'] === 'chara'])
        . '<br />'
        . $html->generate_radio_button('mode', 'player', $lang->postranking_mode_player, ['checked' => $form['mode'] === 'player'])
    );

    $container->output_row(
        $lang->postranking_form_period_type,
        $lang->postranking_form_period_type_desc,
        $html->generate_select_box('period_type', [
            'year'   => $lang->postranking_period_year,
            'month'  => $lang->postranking_period_month,
            'custom' => $lang->postranking_period_custom,
            'all'    => $lang->postranking_period_all,
        ], $form['period_type'], ['id' => 'period_type']),
        'period_type'
    );
    $container->output_row(
        $lang->postranking_form_period_start,
        $lang->postranking_form_period_start_desc,
        $html->generate_date_select('period_start', $form['start_day'], $form['start_month'], $form['start_year'])
    );
    $container->output_row(
        $lang->postranking_form_period_end,
        $lang->postranking_form_period_end_desc,
        $html->generate_date_select('period_end', $form['end_day'], $form['end_month'], $form['end_year'])
    );

    $container->output_row(
        $lang->postranking_form_forums . ' <em>*</em>',
        $lang->postranking_form_forums_desc,
        $html->generate_forum_select('forums[]', $form['forums'], ['multiple' => true, 'size' => 10, 'id' => 'forums'])
    );

    $container->output_row(
        $lang->postranking_form_groups,
        $lang->postranking_form_groups_desc,
        postranking_acp_group_choice($html, 'groups_all', 'groups', (bool)$form['groups_all'], $form['groups'])
    );

    $container->output_row(
        $lang->postranking_form_exclude,
        $lang->postranking_form_exclude_desc,
        $html->generate_text_area('exclude_names', $form['exclude_names'], ['id' => 'exclude_names', 'rows' => 3, 'cols' => 60]),
        'exclude_names'
    );

    $container->output_row(
        $lang->postranking_form_count_markup,
        $lang->postranking_form_count_markup_desc,
        $html->generate_yes_no_radio('count_markup', (string)$form['count_markup'])
    );
    $container->output_row(
        $lang->postranking_form_count_whitespace,
        $lang->postranking_form_count_whitespace_desc,
        $html->generate_yes_no_radio('count_whitespace', (string)$form['count_whitespace'])
    );
    $container->output_row(
        $lang->postranking_form_include_deleted,
        $lang->postranking_form_include_deleted_desc,
        $html->generate_yes_no_radio('include_deleted', (string)$form['include_deleted'])
    );

    $container->output_row(
        $lang->postranking_form_view_groups,
        $lang->postranking_form_view_groups_desc,
        postranking_acp_group_choice($html, 'view_all', 'view_groups', (bool)$form['view_all'], $form['view_groups'])
    );

    $container->output_row(
        $lang->postranking_form_index_limit,
        $lang->postranking_form_index_limit_desc,
        $html->generate_numeric_field('index_limit', $form['index_limit'], ['id' => 'index_limit', 'min' => 0, 'max' => 100]),
        'index_limit'
    );
    $container->output_row(
        $lang->postranking_form_active,
        $lang->postranking_form_active_desc,
        $html->generate_yes_no_radio('active', (string)$form['active'])
    );
    $container->output_row(
        $lang->postranking_form_disporder,
        $lang->postranking_form_disporder_desc,
        $html->generate_numeric_field('disporder', $form['disporder'], ['id' => 'disporder']),
        'disporder'
    );

    $container->end();

    $buttons = [$html->generate_submit_button($button)];
    $html->output_submit_wrapper($buttons);
    $html->end();

    // Show the group list only while "selected groups" is chosen (like MyBB's groupselect setting).
    echo '<script type="text/javascript">'
        . 'jQuery(function ($) {'
        . 'function postrankingToggle(name) {'
        . 'var all = $("input[name=\'" + name + "\']:checked").val() !== "0";'
        . '$("#" + name + "_custom").toggle(!all);'
        . '}'
        . '$("input.postranking_groupmode").on("change", function () { postrankingToggle(this.name); });'
        . 'postrankingToggle("groups_all");'
        . 'postrankingToggle("view_all");'
        . '});'
        . '</script>';
}

/**
 * Group choice in the style of MyBB's "groupselect" setting: "all groups" or "selected groups"
 * with a multi-select that is only shown for the latter. Submits $mode_name = 1 / 0 and $list_name[].
 *
 * @param Form   $html      Current form.
 * @param string $mode_name Radio name (1 = all groups, 0 = selection).
 * @param string $list_name Name of the group list (without []).
 * @param bool   $all       All groups chosen.
 * @param array  $selected  Selected group ids.
 * @return string HTML
 */
function postranking_acp_group_choice(Form $html, string $mode_name, string $list_name, bool $all, array $selected): string
{
    global $lang;

    $radio = function (string $value, string $label, bool $checked) use ($mode_name): string {
        $id = $mode_name . '_' . ($value === '1' ? 'all' : 'select');

        return '<dt><label for="' . $id . '"><input type="radio" name="' . $mode_name . '" value="' . $value . '" id="' . $id . '"'
            . ' class="radio_input postranking_groupmode"' . ($checked ? ' checked="checked"' : '') . ' /> <strong>'
            . $label . '</strong></label></dt>';
    };

    return '<dl class="postranking_groupselect">'
        . $radio('1', $lang->postranking_form_all_groups, $all)
        . $radio('0', $lang->postranking_form_select_groups, !$all)
        . '<dd id="' . $mode_name . '_custom"><br />'
        . $html->generate_group_select($list_name . '[]', $selected, ['multiple' => true, 'size' => 8, 'id' => $list_name])
        . '<br /><small>' . $lang->postranking_form_select_groups_hint . '</small>'
        . '</dd>'
        . '</dl>';
}

/**
 * Date of a post period bound for the form (Y-m-d, UTC), '' for 0 (open).
 *
 * @param int  $timestamp     Bound.
 * @param bool $inclusive_end True for post_to: the stored bound is exclusive, the form shows the last day.
 * @return string
 */
function postranking_acp_period_date(int $timestamp, bool $inclusive_end = false): string
{
    if ($timestamp <= 0) {
        return '';
    }

    return gmdate('Y-m-d', $inclusive_end ? $timestamp - 1 : $timestamp);
}

/**
 * Parses a period date from the form (YYYY-MM-DD).
 *
 * @param string $value         Input.
 * @param bool   $inclusive_end True for "until": returns the start of the following day (exclusive bound).
 * @return int|null Timestamp, 0 for empty input, null if invalid.
 */
function postranking_acp_parse_period_date(string $value, bool $inclusive_end = false): ?int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $match) || !checkdate((int)$match[2], (int)$match[3], (int)$match[1])) {
        return null;
    }
    $timestamp = gmmktime(0, 0, 0, (int)$match[2], (int)$match[3], (int)$match[1]);

    return $inclusive_end ? $timestamp + 86400 : $timestamp;
}

/**
 * Period of an entry for lists ("all posts", "from ...", "until ...", "... - ...").
 *
 * @param array $entry Normalized entry.
 * @return string HTML-safe text.
 */
function postranking_acp_period_label(array $entry): string
{
    global $lang;

    $from = postranking_acp_period_date($entry['post_from']);
    $to = postranking_acp_period_date($entry['post_to'], true);
    if ($from === '' && $to === '') {
        return $lang->postranking_deleted_period_all;
    }
    if ($to === '') {
        return $lang->sprintf($lang->postranking_deleted_period_from, $from);
    }
    if ($from === '') {
        return $lang->sprintf($lang->postranking_deleted_period_until, $to);
    }

    return $from . ' – ' . $to;
}

/**
 * Text for the source of an entry (automatically / restored / by hand) with date.
 *
 * @param array $entry Normalized entry.
 * @return string
 */
function postranking_acp_source_label(array $entry): string
{
    global $lang, $mybb;

    $texts = [
        'auto'   => $lang->postranking_deleted_info_auto,
        'tool'   => $lang->postranking_deleted_info_tool,
        'manual' => $lang->postranking_deleted_info_manual,
    ];

    return $lang->sprintf(
        $texts[$entry['source']] ?? $texts['manual'],
        my_date((string)($mybb->settings['dateformat'] ?? 'd.m.Y'), $entry['deleted_at'])
    );
}

/**
 * Renders the add / edit form for a deleted character.
 *
 * @param array      $form   username, owner (user name of the main account), player_name, post_from, post_to (Y-m-d).
 * @param string     $url    Form action URL (HTML escaped).
 * @param array|null $entry  Stored entry when editing (for the read-only info row).
 */
function postranking_acp_render_deleted_form(array $form, string $url, ?array $entry): void
{
    global $lang, $mybb;

    $html = new Form($url, 'post');
    $container = new FormContainer($lang->postranking_deleted_form_title);

    $container->output_row(
        $lang->postranking_deleted_form_name . ' <em>*</em>',
        $lang->postranking_deleted_form_name_desc,
        $html->generate_text_box('username', $form['username'], ['id' => 'username']),
        'username'
    );
    $container->output_row(
        $lang->postranking_deleted_form_owner,
        $lang->postranking_deleted_form_owner_desc,
        $html->generate_text_box('owner', $form['owner'], ['id' => 'owner']),
        'owner'
    );
    if (postranking_has_player_name_column()) {
        $container->output_row(
            $lang->postranking_deleted_form_player,
            $lang->postranking_deleted_form_player_desc,
            $html->generate_text_box('player_name', $form['player_name'], ['id' => 'player_name']),
            'player_name'
        );
    }
    if (postranking_has_deleted_periods()) {
        $container->output_row(
            $lang->postranking_deleted_form_period,
            $lang->postranking_deleted_form_period_desc,
            $html->generate_text_box('post_from', $form['post_from'], ['id' => 'post_from', 'style' => 'width: 8em']) . ' – '
                . $html->generate_text_box('post_to', $form['post_to'], ['id' => 'post_to', 'style' => 'width: 8em']),
            'post_from'
        );
    }

    if ($entry !== null) {
        $info = postranking_acp_source_label($entry);
        if ($entry['old_uid'] > 0) {
            $info .= '<br />' . $lang->sprintf($lang->postranking_deleted_info_old_uid, (int)$entry['old_uid']);
        }
        $container->output_row($lang->postranking_deleted_form_info, '', $info);
    }

    $container->end();
    $html->output_submit_wrapper([$html->generate_submit_button($lang->postranking_save)]);
    $html->end();
}

$action = $mybb->get_input('action');
$id = $mybb->get_input('id', MyBB::INPUT_INT);
$list_url = 'index.php?module=tools-postranking';
$deleted_url = 'index.php?module=tools-postranking&action=deleted';

// ---------------------------------------------------------------------------------------------
// Deleted characters: delete an entry (GET = confirmation, POST = delete)
// ---------------------------------------------------------------------------------------------
if ($action === 'deleted_delete') {
    $entry = postranking_db_get_deleted($id);
    if ($entry === null) {
        flash_message($lang->postranking_deleted_error_not_found, 'error');
        admin_redirect($deleted_url);
    }

    if ($mybb->get_input('no')) {
        admin_redirect($deleted_url);
    }

    if ($mybb->request_method === 'post') {
        postranking_db_delete_deleted($id);
        postranking_clear_index_cache();
        log_admin_action($entry['username'], $id);
        flash_message($lang->postranking_deleted_removed, 'success');
        admin_redirect($deleted_url);
    }

    $page->output_confirm_action(
        'index.php?module=tools-postranking&amp;action=deleted_delete&amp;id=' . $id,
        $lang->sprintf($lang->postranking_deleted_confirm_delete, htmlspecialchars_uni($entry['username']))
    );
    exit;
}

// ---------------------------------------------------------------------------------------------
// Deleted characters: add all unmapped names (first POST = confirmation, confirm=1 = add)
// ---------------------------------------------------------------------------------------------
if ($action === 'deleted_add_all') {
    // The ACP verifies the post key of every POST request.
    if ($mybb->request_method !== 'post' || $mybb->get_input('no') || !postranking_has_deleted_table()) {
        admin_redirect($deleted_url);
    }

    $bulk = postranking_get_bulk_names();
    if (empty($bulk['names'])) {
        flash_message($lang->postranking_deleted_add_all_none, 'error');
        admin_redirect($deleted_url);
    }

    if ($mybb->get_input('confirm', MyBB::INPUT_INT) === 1) {
        $added = postranking_add_unmapped_names($bulk['names']);
        postranking_clear_index_cache();
        log_admin_action($added);
        flash_message($lang->sprintf($lang->postranking_deleted_add_all_done, my_number_format($added)), 'success');
        admin_redirect($deleted_url);
    }

    $message = $lang->sprintf($lang->postranking_deleted_add_all_confirm, my_number_format(count($bulk['names'])));
    if ($bulk['skipped'] > 0) {
        $message .= ' ' . $lang->sprintf($lang->postranking_deleted_add_all_skipped, my_number_format($bulk['skipped']));
    }
    $page->output_confirm_action('index.php?module=tools-postranking&amp;action=deleted_add_all&amp;confirm=1', $message);
    exit;
}

// ---------------------------------------------------------------------------------------------
// Deleted characters: add / edit
// ---------------------------------------------------------------------------------------------
if ($action === 'deleted_add' || $action === 'deleted_edit') {
    $is_edit = ($action === 'deleted_edit');
    $entry = null;
    if ($is_edit) {
        $entry = postranking_db_get_deleted($id);
        if ($entry === null) {
            flash_message($lang->postranking_deleted_error_not_found, 'error');
            admin_redirect($deleted_url);
        }
    }

    $errors = [];
    if ($mybb->request_method === 'post') {
        $form = [
            'username' => trim($mybb->get_input('username')),
            'owner'    => trim($mybb->get_input('owner')),
            'player_name' => trim($mybb->get_input('player_name')),
            'post_from'   => trim($mybb->get_input('post_from')),
            'post_to'     => trim($mybb->get_input('post_to')),
        ];
        $post_from = postranking_acp_parse_period_date($form['post_from']);
        $post_to = postranking_acp_parse_period_date($form['post_to'], true);
        // Unchanged dates keep the exact stored bounds (entries restored by the tool use exact times).
        if ($is_edit && $form['post_from'] === postranking_acp_period_date($entry['post_from'])) {
            $post_from = $entry['post_from'];
        }
        if ($is_edit && $form['post_to'] === postranking_acp_period_date($entry['post_to'], true)) {
            $post_to = $entry['post_to'];
        }
        if ($post_from === null || $post_to === null) {
            $errors[] = $lang->postranking_deleted_error_period_date;
        } elseif ($post_to > 0 && $post_to <= $post_from) {
            $errors[] = $lang->postranking_deleted_error_period_order;
        }
        if (my_strlen($form['player_name']) > 120) {
            $form['player_name'] = my_substr($form['player_name'], 0, 120);
        }

        if ($form['username'] === '') {
            $errors[] = $lang->postranking_deleted_error_name;
        } elseif (my_strlen($form['username']) > 120) {
            $errors[] = $lang->postranking_deleted_error_name_length;
        } else {
            // The same name may have several entries, but their periods must not overlap.
            $from = (int)($post_from ?? 0);
            $to = (int)($post_to ?? 0);
            foreach (postranking_db_get_deleted_entries_by_name($form['username']) as $same) {
                if ($is_edit && $same['id'] === $id) {
                    continue;
                }
                if (($same['post_to'] === 0 || $from < $same['post_to']) && ($to === 0 || $same['post_from'] < $to)) {
                    $errors[] = $lang->sprintf($lang->postranking_deleted_error_duplicate, htmlspecialchars_uni($form['username']));
                    break;
                }
            }
        }

        $owner_uid = 0;
        if ($form['owner'] !== '') {
            $owner = get_user_by_username($form['owner'], ['fields' => 'uid']);
            if (is_array($owner) && !empty($owner['uid'])) {
                $owner_uid = (int)$owner['uid'];
            } else {
                $errors[] = $lang->sprintf($lang->postranking_deleted_error_owner, htmlspecialchars_uni($form['owner']));
            }
        }

        if (empty($errors)) {
            $data = $is_edit ? $entry : [
                'old_uid'          => 0,
                'usergroup'        => 0,
                'additionalgroups' => '',
                'deleted_at'       => TIME_NOW,
                'source'           => 'manual',
            ];
            $data['username'] = $form['username'];
            // An empty owner field keeps a stored main account that no longer exists (its group stays together).
            if ($owner_uid === 0 && $is_edit && $form['owner'] === '' && $entry['main_uid'] > 0 && !get_user($entry['main_uid'])) {
                $owner_uid = $entry['main_uid'];
            }
            $data['main_uid'] = $owner_uid;
            $data['player_name'] = $form['player_name'];
            $data['post_from'] = (int)$post_from;
            $data['post_to'] = (int)$post_to;
            $saved_id = postranking_db_save_deleted($data, $is_edit ? $id : 0);
            postranking_clear_index_cache();
            log_admin_action($form['username'], $saved_id);
            flash_message($is_edit ? $lang->postranking_deleted_updated : $lang->postranking_deleted_added, 'success');
            admin_redirect($deleted_url);
        }
    } elseif ($is_edit) {
        $owner_name = '';
        if ($entry['main_uid'] > 0) {
            $owner = get_user($entry['main_uid']);
            $owner_name = is_array($owner) ? (string)$owner['username'] : '';
        }
        $form = [
            'username'    => $entry['username'],
            'owner'       => $owner_name,
            'player_name' => $entry['player_name'],
            'post_from'   => postranking_acp_period_date($entry['post_from']),
            'post_to'     => postranking_acp_period_date($entry['post_to'], true),
        ];
    } else {
        // Prefilled from the list of unmapped names.
        $form = ['username' => trim($mybb->get_input('username')), 'owner' => '', 'player_name' => '', 'post_from' => '', 'post_to' => ''];
    }

    $page->add_breadcrumb_item($lang->postranking_tab_deleted, 'index.php?module=tools-postranking&amp;action=deleted');
    $page->add_breadcrumb_item($is_edit ? $lang->postranking_tab_deleted_edit : $lang->postranking_tab_deleted_add);
    $page->output_header($lang->postranking);
    postranking_acp_nav_tabs($is_edit ? 'deleted_edit' : 'deleted_add');

    if (!postranking_has_deleted_table()) {
        $page->output_error($lang->postranking_deleted_error_table);
        $page->output_footer();
        exit;
    }
    if (!empty($errors)) {
        $page->output_inline_error($errors);
    }

    postranking_acp_render_deleted_form(
        $form,
        'index.php?module=tools-postranking&amp;action=' . $action . ($is_edit ? '&amp;id=' . $id : ''),
        $entry
    );
    $page->output_footer();
    exit;
}

// ---------------------------------------------------------------------------------------------
// Deleted characters: overview + unmapped names
// ---------------------------------------------------------------------------------------------
if ($action === 'deleted') {
    $page->add_breadcrumb_item($lang->postranking_tab_deleted);
    $page->output_header($lang->postranking);
    postranking_acp_nav_tabs('deleted');

    if (!postranking_has_deleted_table()) {
        $page->output_error($lang->postranking_deleted_error_table);
        $page->output_footer();
        exit;
    }

    $date_format = (string)($mybb->settings['dateformat'] ?? 'd.m.Y');
    $entries = postranking_db_get_deleted_list();
    $post_counts = postranking_count_deleted_posts();

    // Owners in one query.
    $owner_uids = [];
    foreach ($entries as $entry) {
        if ($entry['main_uid'] > 0) {
            $owner_uids[$entry['main_uid']] = $entry['main_uid'];
        }
    }
    $owners = [];
    if (!empty($owner_uids)) {
        $query = $db->simple_select('users', 'uid, username', 'uid IN (' . implode(',', $owner_uids) . ')');
        while ($owner = $db->fetch_array($query)) {
            $owners[(int)$owner['uid']] = (string)$owner['username'];
        }
    }

    $table = new Table();
    $table->construct_header($lang->postranking_deleted_col_name);
    $table->construct_header($lang->postranking_deleted_col_owner);
    $table->construct_header($lang->postranking_deleted_col_player);
    $table->construct_header($lang->postranking_deleted_col_period);
    $table->construct_header($lang->postranking_deleted_col_posts, ['class' => 'align_center']);
    $table->construct_header($lang->postranking_deleted_col_source);
    $table->construct_header($lang->options, ['class' => 'align_center']);

    foreach ($entries as $entry) {
        $entry_id = (int)$entry['id'];
        if ($entry['main_uid'] <= 0) {
            $owner_html = '<em>' . $lang->postranking_deleted_no_owner . '</em>';
        } elseif (isset($owners[$entry['main_uid']])) {
            $owner_html = build_profile_link(htmlspecialchars_uni($owners[$entry['main_uid']]), $entry['main_uid']);
        } else {
            $owner_html = '<em>' . $lang->sprintf($lang->postranking_deleted_owner_missing, (int)$entry['main_uid']) . '</em>';
        }
        $source = postranking_acp_source_label($entry);

        $table->construct_cell('<strong>' . htmlspecialchars_uni($entry['username']) . '</strong>');
        $table->construct_cell($owner_html);
        $table->construct_cell($entry['player_name'] !== '' ? htmlspecialchars_uni($entry['player_name']) : '-');
        $table->construct_cell(postranking_acp_period_label($entry));
        $table->construct_cell(
            my_number_format($post_counts[$entry['id']] ?? 0),
            ['class' => 'align_center']
        );
        $table->construct_cell($source);

        $popup = new PopupMenu('postranking_deleted_' . $entry_id, $lang->options);
        $popup->add_item($lang->postranking_edit, 'index.php?module=tools-postranking&amp;action=deleted_edit&amp;id=' . $entry_id);
        $popup->add_item($lang->postranking_delete, 'index.php?module=tools-postranking&amp;action=deleted_delete&amp;id=' . $entry_id);
        $table->construct_cell($popup->fetch(), ['class' => 'align_center']);
        $table->construct_row();
    }
    if (empty($entries)) {
        $table->construct_cell($lang->postranking_deleted_none, ['colspan' => 7, 'class' => 'align_center']);
        $table->construct_row();
    }
    $table->output($lang->postranking_deleted_list_title);

    // Names from posts of deleted accounts that are not mapped yet.
    $table = new Table();
    $table->construct_header($lang->postranking_deleted_col_name);
    $table->construct_header($lang->postranking_deleted_col_posts, ['class' => 'align_center']);
    $table->construct_header($lang->postranking_deleted_col_lastpost);
    $table->construct_header($lang->options, ['class' => 'align_center']);

    $table->construct_cell($lang->postranking_deleted_unmapped_desc, ['colspan' => 4, 'class' => 'smalltext']);
    $table->construct_row();

    $unmapped = postranking_get_unmapped_names(100);
    foreach ($unmapped as $item) {
        $table->construct_cell(htmlspecialchars_uni($item['username']));
        $table->construct_cell(my_number_format($item['posts']), ['class' => 'align_center']);
        $table->construct_cell(my_date('relative', $item['lastpost']));
        $table->construct_cell(
            '<a href="index.php?module=tools-postranking&amp;action=deleted_add&amp;username='
            . urlencode($item['username']) . '">' . $lang->postranking_deleted_assign . '</a>',
            ['class' => 'align_center']
        );
        $table->construct_row();
    }
    if (empty($unmapped)) {
        $table->construct_cell($lang->postranking_deleted_unmapped_none, ['colspan' => 4, 'class' => 'align_center']);
        $table->construct_row();
    }
    $table->output($lang->postranking_deleted_unmapped_title);

    // Without a ranking the list covers all forums: no bulk action then.
    if (!empty($unmapped) && !empty(postranking_db_get_rankings(false))) {
        $form = new Form('index.php?module=tools-postranking&amp;action=deleted_add_all', 'post');
        $form->output_submit_wrapper([$form->generate_submit_button($lang->postranking_deleted_add_all)]);
        $form->end();
    }

    $page->output_footer();
    exit;
}

// ---------------------------------------------------------------------------------------------
// Delete (GET = confirmation, POST = delete)
// ---------------------------------------------------------------------------------------------
if ($action === 'delete') {
    $ranking = postranking_db_get_ranking($id);
    if ($ranking === null) {
        flash_message($lang->postranking_error_not_found, 'error');
        admin_redirect($list_url);
    }

    if ($mybb->get_input('no')) {
        admin_redirect($list_url);
    }

    if ($mybb->request_method === 'post') {
        postranking_db_delete_ranking($id);
        postranking_clear_index_cache();
        log_admin_action($ranking['title'], $id);
        flash_message($lang->postranking_deleted, 'success');
        admin_redirect($list_url);
    }

    $page->output_confirm_action(
        'index.php?module=tools-postranking&amp;action=delete&amp;id=' . $id,
        $lang->sprintf($lang->postranking_confirm_delete, htmlspecialchars_uni($ranking['title']))
    );
    exit;
}

// ---------------------------------------------------------------------------------------------
// Add / edit
// ---------------------------------------------------------------------------------------------
if ($action === 'add' || $action === 'edit') {
    $is_edit = ($action === 'edit');
    $ranking = null;
    if ($is_edit) {
        $ranking = postranking_db_get_ranking($id);
        if ($ranking === null) {
            flash_message($lang->postranking_error_not_found, 'error');
            admin_redirect($list_url);
        }
    }

    $errors = [];
    if ($mybb->request_method === 'post') {
        $form = postranking_acp_read_form();
        $data = postranking_acp_validate($form, $errors);
        if (empty($errors)) {
            $saved_id = postranking_db_save_ranking($data, $is_edit ? $id : 0);
            postranking_clear_index_cache();
            log_admin_action($data['title'], $saved_id);
            flash_message($is_edit ? $lang->postranking_updated : $lang->postranking_added, 'success');
            admin_redirect($list_url);
        }
    } else {
        $form = $is_edit ? postranking_acp_form_from_ranking($ranking) : postranking_acp_form_defaults();
    }

    $page->add_breadcrumb_item($is_edit ? $lang->postranking_tab_edit : $lang->postranking_tab_add);
    $page->output_header($lang->postranking);
    postranking_acp_nav_tabs($is_edit ? 'edit' : 'add');

    if (!empty($errors)) {
        $page->output_inline_error($errors);
    }

    postranking_acp_render_form(
        $form,
        'index.php?module=tools-postranking&amp;action=' . $action . ($is_edit ? '&amp;id=' . $id : ''),
        $lang->postranking_save
    );
    $page->output_footer();
    exit;
}

// ---------------------------------------------------------------------------------------------
// Rebuild cache (batch wise, auto-continue form)
// ---------------------------------------------------------------------------------------------
if ($action === 'rebuild') {
    if ($mybb->request_method === 'post') {
        $start = $mybb->get_input('start', MyBB::INPUT_INT);
        $done_before = $mybb->get_input('done', MyBB::INPUT_INT);
        $state = postranking_rebuild_batch($start, 500);

        if ($state['done']) {
            postranking_clear_index_cache();
            log_admin_action($done_before);
            flash_message($lang->sprintf($lang->postranking_rebuild_done, my_number_format($done_before)), 'success');
            admin_redirect($list_url);
        }

        $done = $done_before + $state['processed'];

        $page->add_breadcrumb_item($lang->postranking_tab_rebuild);
        $page->output_header($lang->postranking);
        postranking_acp_nav_tabs('rebuild');

        $html = new Form('index.php?module=tools-postranking&amp;action=rebuild', 'post', 'postranking_rebuild_form');
        echo $html->generate_hidden_field('start', (string)$state['next']);
        echo $html->generate_hidden_field('done', (string)$done);
        $container = new FormContainer($lang->postranking_rebuild_running);
        $container->output_cell($lang->sprintf(
            $lang->postranking_rebuild_progress,
            my_number_format($done),
            my_number_format((int)$state['total'])
        ));
        $container->construct_row();
        $container->end();
        $html->output_submit_wrapper([$html->generate_submit_button($lang->postranking_rebuild_continue)]);
        $html->end();
        echo '<script type="text/javascript">'
            . 'window.setTimeout(function () { document.getElementById("postranking_rebuild_form").submit(); }, 300);'
            . '</script>';

        $page->output_footer();
        exit;
    }

    $page->add_breadcrumb_item($lang->postranking_tab_rebuild);
    $page->output_header($lang->postranking);
    postranking_acp_nav_tabs('rebuild');

    $html = new Form('index.php?module=tools-postranking&amp;action=rebuild', 'post');
    $container = new FormContainer($lang->postranking_rebuild_title);
    $container->output_row(
        $lang->postranking_rebuild_title,
        $lang->postranking_rebuild_desc,
        ''
    );
    $container->end();
    $html->output_submit_wrapper([$html->generate_submit_button($lang->postranking_rebuild_button)]);
    $html->end();

    $page->output_footer();
    exit;
}

// ---------------------------------------------------------------------------------------------
// List (default)
// ---------------------------------------------------------------------------------------------
$page->output_header($lang->postranking);
postranking_acp_nav_tabs('list');

$table = new Table();
$table->construct_header($lang->postranking_col_title);
$table->construct_header($lang->postranking_col_mode, ['class' => 'align_center']);
$table->construct_header($lang->postranking_col_period);
$table->construct_header($lang->postranking_col_forums, ['class' => 'align_center']);
$table->construct_header($lang->postranking_col_index, ['class' => 'align_center']);
$table->construct_header($lang->postranking_col_active, ['class' => 'align_center']);
$table->construct_header($lang->postranking_col_order, ['class' => 'align_center']);
$table->construct_header($lang->options, ['class' => 'align_center']);

$rankings = postranking_db_get_rankings(false);
foreach ($rankings as $ranking) {
    $ranking_id = (int)$ranking['id'];

    switch ($ranking['period_type']) {
        case 'month':
            $period_text = $lang->postranking_period_month;
            break;
        case 'custom':
            $date_format = (string)($mybb->settings['dateformat'] ?? 'd.m.Y');
            $period_text = $lang->postranking_period_custom . ' (' . my_date($date_format, $ranking['period_start'])
                . ' - ' . my_date($date_format, $ranking['period_end']) . ')';
            break;
        case 'all':
            $period_text = $lang->postranking_period_all;
            break;
        default:
            $period_text = $lang->postranking_period_year;
    }

    $table->construct_cell('<strong>' . htmlspecialchars_uni($ranking['title']) . '</strong>');
    $table->construct_cell(
        $ranking['mode'] === 'player' ? $lang->postranking_mode_player_short : $lang->postranking_mode_chara_short,
        ['class' => 'align_center']
    );
    $table->construct_cell(htmlspecialchars_uni($period_text));
    $table->construct_cell((string)count($ranking['forums']), ['class' => 'align_center']);
    $table->construct_cell(
        $ranking['index_limit'] > 0 ? (string)$ranking['index_limit'] : '-',
        ['class' => 'align_center']
    );
    $table->construct_cell($ranking['active'] ? $lang->yes : $lang->no, ['class' => 'align_center']);
    $table->construct_cell((string)$ranking['disporder'], ['class' => 'align_center']);

    $popup = new PopupMenu('postranking_' . $ranking_id, $lang->options);
    $popup->add_item($lang->postranking_edit, 'index.php?module=tools-postranking&amp;action=edit&amp;id=' . $ranking_id);
    $popup->add_item($lang->postranking_view, $mybb->settings['bburl'] . '/postranking.php?id=' . $ranking_id);
    $popup->add_item($lang->postranking_delete, 'index.php?module=tools-postranking&amp;action=delete&amp;id=' . $ranking_id);
    $table->construct_cell($popup->fetch(), ['class' => 'align_center']);

    $table->construct_row();
}

if (empty($rankings)) {
    $table->construct_cell($lang->postranking_no_rankings, ['colspan' => 8, 'class' => 'align_center']);
    $table->construct_row();
}

$table->output($lang->postranking_list_title);

$page->output_footer();
