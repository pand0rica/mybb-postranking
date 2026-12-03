<?php
/**
 * Posting Ranking - hook handlers (post hooks, header link, index widget, ACP menu)
 * and the shared frontend rendering helpers.
 *
 * All handlers are defensive: missing or invalid data means "do nothing", never break the page.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

/**
 * New post, new thread (first post) or double post merged into an existing post.
 *
 * @param object $handler PostDataHandler.
 */
function postranking_handle_post_insert(&$handler): void
{
    if (!is_object($handler) || !isset($handler->return_values) || !is_array($handler->return_values)) {
        return;
    }

    $pid = (int)($handler->return_values['pid'] ?? 0);
    if ($pid > 0) {
        postranking_cache_posts([$pid]);
        postranking_clear_index_cache();
    }
}

/**
 * Post edited.
 *
 * @param object $handler PostDataHandler.
 */
function postranking_handle_post_update(&$handler): void
{
    if (!is_object($handler) || !isset($handler->data) || !is_array($handler->data)) {
        return;
    }

    $pid = (int)($handler->data['pid'] ?? 0);
    if ($pid > 0) {
        postranking_cache_posts([$pid]);
        postranking_clear_index_cache();
    }
}

/**
 * Posts merged by moderation: the target post has a new text, the others are gone.
 *
 * @param array $arguments pids, tid.
 */
function postranking_handle_merge_posts(&$arguments): void
{
    if (!is_array($arguments) || empty($arguments['pids']) || !is_array($arguments['pids'])) {
        return;
    }

    // Delete first so rows of removed posts disappear, then re-add the surviving ones.
    postranking_delete_cache($arguments['pids']);
    postranking_cache_posts($arguments['pids']);
    postranking_clear_index_cache();
}

/**
 * Post deleted: tidy up the cache row (optional, orphans are harmless).
 *
 * @param int $pid Post ID.
 */
function postranking_handle_delete_post($pid): void
{
    $pid = (int)$pid;
    if ($pid > 0) {
        postranking_delete_cache([$pid]);
        postranking_clear_index_cache();
    }
}

/**
 * Account deletion starts: remember deleted characters (name + owner) before MyBB sets
 * their posts to uid = 0. delete_uids is still an array at this point.
 *
 * @param UserDataHandler $handler
 */
function postranking_handle_user_delete($handler): void
{
    if (!is_object($handler) || empty($handler->delete_uids) || !is_array($handler->delete_uids)) {
        return;
    }

    postranking_capture_deleted_users($handler->delete_uids);
    postranking_clear_index_cache();
}

/**
 * Provides {$postranking_link} for the header template.
 */
function postranking_handle_header(): void
{
    global $mybb, $lang, $templates, $postranking_link;

    $postranking_link = '';

    if (empty($mybb->settings['postranking_enabled'])) {
        return;
    }
    if (empty(postranking_get_visible_rankings())) {
        return;
    }

    $lang->load('postranking');
    eval('$postranking_link = "' . $templates->get('postranking_header_link') . '";');
}

/**
 * Fills {$postranking_index}: one box with the top X per visible ranking that has index_limit > 0.
 */
function postranking_handle_index(): void
{
    global $mybb, $lang, $templates, $theme, $postranking_index;

    $postranking_index = '';

    if (empty($mybb->settings['postranking_enabled'])) {
        return;
    }

    $boxes = '';
    $loaded = false;
    foreach (postranking_get_visible_rankings() as $ranking) {
        if ($ranking['index_limit'] < 1) {
            continue;
        }
        if (!$loaded) {
            $lang->load('postranking');
            $loaded = true;
        }

        $bounds = postranking_period_bounds($ranking, '');
        $rows = postranking_get_index_rows($ranking, $bounds);

        $box_title = htmlspecialchars_uni($ranking['title']);
        $box_link = $mybb->settings['bburl'] . '/postranking.php?id=' . (int)$ranking['id'];
        $box_period = htmlspecialchars_uni((string)($bounds['label'] ?? ''));
        $index_rows = '';
        if (empty($rows)) {
            $colspan = 3;
            eval('$index_rows = "' . $templates->get('postranking_empty') . '";');
        } else {
            foreach ($rows as $row) {
                $trow = alt_trow();
                $rank = (int)$row['rank'];
                $name = postranking_get_user_link($row);
                $chars = my_number_format((int)$row['chars']);
                eval('$index_rows .= "' . $templates->get('postranking_index_row') . '";');
            }
        }
        eval('$boxes .= "' . $templates->get('postranking_index_box') . '";');
    }

    if ($boxes !== '') {
        eval('$postranking_index = "' . $templates->get('postranking_index') . '";');
    }
}

/** Seconds the top rows of an index widget stay in the datacache. */
const POSTRANKING_INDEX_TTL = 300;

/**
 * Top rows of a ranking for the index widget. The rows are the same for every visitor (visibility
 * is checked before), so they are kept in the datacache "postranking_index" instead of computing
 * the ranking on every index view. An entry is valid for POSTRANKING_INDEX_TTL seconds and only for
 * the same ranking configuration and default period; new, edited or deleted posts and deleted
 * accounts clear the whole cache (postranking_clear_index_cache()).
 *
 * @param array $ranking Normalized ranking with index_limit > 0.
 * @param array $bounds  Default period of the ranking (postranking_period_bounds()).
 * @return array Rows with rank, uid, username, usergroup, displaygroup, deleted, unknown, chars.
 */
function postranking_get_index_rows(array $ranking, array $bounds): array
{
    global $cache;

    $id = (int)$ranking['id'];
    $key = md5(serialize($ranking) . '|' . (string)($bounds['key'] ?? ''));

    $stored = $cache->read('postranking_index');
    if (!is_array($stored)) {
        $stored = [];
    }
    $entry = $stored[$id] ?? null;
    if (is_array($entry) && ($entry['key'] ?? '') === $key
        && (int)($entry['time'] ?? 0) > TIME_NOW - POSTRANKING_INDEX_TTL && is_array($entry['rows'] ?? null)) {
        return $entry['rows'];
    }

    $result = postranking_aggregate_ranking($ranking, '');
    $rows = [];
    foreach (array_slice($result['rows'], 0, max(0, (int)$ranking['index_limit'])) as $row) {
        // Only what the widget shows: keeps the cache small (no character lists).
        $rows[] = [
            'rank'         => (int)($row['rank'] ?? 0),
            'uid'          => (int)($row['uid'] ?? 0),
            'username'     => (string)($row['username'] ?? ''),
            'usergroup'    => (int)($row['usergroup'] ?? 0),
            'displaygroup' => (int)($row['displaygroup'] ?? 0),
            'deleted'      => !empty($row['deleted']),
            'unknown'      => !empty($row['unknown']),
            'chars'        => (int)($row['chars'] ?? 0),
        ];
    }

    $stored[$id] = ['key' => $key, 'time' => TIME_NOW, 'rows' => $rows];
    $cache->update('postranking_index', $stored);

    return $rows;
}

/**
 * Empties the index widget cache (posts or rankings changed).
 */
function postranking_clear_index_cache(): void
{
    global $cache;

    if (is_object($cache)) {
        $cache->delete('postranking_index');
    }
}

/**
 * Profile link with group formatting; the name is escaped here. Deleted characters have no
 * profile any more: plain name plus a "deleted" badge.
 *
 * @param array $user uid, username, usergroup, displaygroup, deleted (optional).
 * @return string HTML
 */
function postranking_get_user_link(array $user): string
{
    global $templates, $lang;

    if (!empty($user['unknown'])) {
        // Unknown person: no badge here, its deleted characters carry it in the list below.
        return '<span class="postranking_name_deleted">' . htmlspecialchars_uni((string)$user['username']) . '</span>';
    }
    if (!empty($user['deleted'])) {
        $deleted_name = htmlspecialchars_uni((string)$user['username']);
        $badge = '';
        eval('$badge = "' . $templates->get('postranking_deleted_badge') . '";');

        return '<span class="postranking_name_deleted">' . $deleted_name . '</span>' . $badge;
    }

    return build_profile_link(
        format_name(
            htmlspecialchars_uni((string)$user['username']),
            (int)$user['usergroup'],
            (int)$user['displaygroup']
        ),
        (int)$user['uid']
    );
}

/**
 * Parses a user-written text (ranking description, start page text): MyCode on, HTML off.
 *
 * @param string $text Raw text.
 * @return string HTML ('' for empty input)
 */
function postranking_format_text(string $text): string
{
    global $parser;

    if (trim($text) === '') {
        return '';
    }
    if (!is_object($parser) || !($parser instanceof postParser)) {
        require_once MYBB_ROOT . 'inc/class_parser.php';
        $parser = new postParser();
    }

    return $parser->parse_message($text, [
        'allow_html'      => 0,
        'allow_mycode'    => 1,
        'allow_smilies'   => 0,
        'allow_imgcode'   => 0,
        'allow_videocode' => 0,
        'filter_badwords' => 1,
        'nl2br'           => 1,
    ]);
}

/**
 * Tab bar of the frontend page: overview first, then every visible ranking.
 *
 * @param array $visible   Visible rankings.
 * @param int   $active_id Active ranking ID, 0 = overview.
 * @return string HTML
 */
function postranking_render_nav(array $visible, int $active_id): string
{
    global $templates, $lang;

    $nav_items = '';

    $nav_url = 'postranking.php';
    $nav_title = htmlspecialchars_uni($lang->postranking_overview);
    $nav_active = $active_id === 0 ? ' postranking_tab_active' : '';
    eval('$nav_items .= "' . $templates->get('postranking_nav_item') . '";');

    foreach ($visible as $item) {
        $nav_url = 'postranking.php?id=' . (int)$item['id'];
        $nav_title = htmlspecialchars_uni($item['title']);
        $nav_active = ((int)$item['id'] === $active_id) ? ' postranking_tab_active' : '';
        eval('$nav_items .= "' . $templates->get('postranking_nav_item') . '";');
    }

    $postranking_nav = '';
    eval('$postranking_nav = "' . $templates->get('postranking_nav') . '";');

    return $postranking_nav;
}

/**
 * Counting note of a ranking ("Counting: without HTML and MyCode, including spaces.").
 *
 * @param array $ranking Normalized ranking.
 * @return string Escaped text
 */
function postranking_count_note(array $ranking): string
{
    global $lang;

    return htmlspecialchars_uni($lang->sprintf(
        $lang->postranking_count_note,
        $ranking['count_markup'] ? $lang->postranking_count_markup_yes : $lang->postranking_count_markup_no,
        $ranking['count_whitespace'] ? $lang->postranking_count_ws_yes : $lang->postranking_count_ws_no
    ));
}

/**
 * Renders the table rows of the ranking page.
 *
 * @param array $rows Rows of postranking_aggregate_ranking() (already sliced for the page).
 * @return string HTML
 */
function postranking_render_rows(array $rows): string
{
    global $templates, $lang;

    $html = '';
    foreach ($rows as $row) {
        $trow = alt_trow();
        $rank = (int)$row['rank'];
        $name = postranking_get_user_link($row);
        $chars = my_number_format((int)$row['chars']);
        $posts = my_number_format((int)$row['posts']);
        $avg = my_number_format((int)($row['avg'] ?? 0));
        $charas = postranking_render_charas($row);

        eval('$html .= "' . $templates->get('postranking_row') . '";');
    }

    return $html;
}

/**
 * Character breakdown below a person row (mode "player").
 *
 * One character other than the main account: a short "written as" line. Two or more: a
 * collapsible block whose summary shows a stacked share bar (one segment per character,
 * strongest first) and the number of characters; the list shows characters, share and posts.
 * Native <details>, no JavaScript.
 *
 * @param array $row Person row with charas (sorted by characters descending).
 * @return string HTML
 */
function postranking_render_charas(array $row): string
{
    global $templates, $lang;

    $charas = (!empty($row['charas']) && is_array($row['charas'])) ? array_values($row['charas']) : [];
    $count = count($charas);
    if ($count === 0) {
        return '';
    }

    $html = '';
    if ($count === 1) {
        $only = $charas[0];
        // The main account wrote under its own name only: nothing to add.
        if (empty($only['deleted']) && (int)$only['uid'] === (int)$row['uid']) {
            return '';
        }
        $alias_text = $lang->sprintf($lang->postranking_written_as, postranking_get_user_link($only));
        eval('$html = "' . $templates->get('postranking_row_alias') . '";');

        return $html;
    }

    $total = max(1, (int)$row['chars']);
    $bar_segments = '';
    $chara_items = '';
    foreach ($charas as $chara) {
        $share = ((int)$chara['chars'] / $total) * 100;

        // Segment weight (flex-grow), always a plain decimal number for CSS.
        $share_css = sprintf('%.3F', $share);
        $segment_class = !empty($chara['deleted']) ? ' postranking_bar_segment_deleted' : '';
        $chara_chars = $lang->sprintf($lang->postranking_chara_chars, my_number_format((int)$chara['chars']));
        $segment_title = htmlspecialchars_uni((string)$chara['username'] . ': ' . $chara_chars);
        eval('$bar_segments .= "' . $templates->get('postranking_bar_segment') . '";');

        $chara_name = postranking_get_user_link($chara);
        $chara_class = !empty($chara['deleted']) ? ' postranking_chara_deleted' : '';
        $chara_posts = ((int)$chara['posts'] === 1)
            ? $lang->postranking_chara_posts_one
            : $lang->sprintf($lang->postranking_chara_posts, my_number_format((int)$chara['posts']));
        $chara_share = ($share > 0 && $share < 1)
            ? $lang->postranking_chara_share_below_one
            : $lang->sprintf($lang->postranking_chara_share, (int)round($share));
        eval('$chara_items .= "' . $templates->get('postranking_chara_item') . '";');
    }

    $charas_summary = $lang->sprintf($lang->postranking_charas_count, my_number_format($count));
    eval('$html = "' . $templates->get('postranking_row_charas') . '";');

    return $html;
}

/**
 * ACP: menu entry under Tools & Maintenance.
 *
 * @param array $sub_menu Sub menu items.
 */
function postranking_admin_menu(&$sub_menu): void
{
    global $lang;

    $lang->load('postranking');

    $sub_menu[] = [
        'id'    => 'postranking',
        'title' => $lang->postranking,
        'link'  => 'index.php?module=tools-postranking',
    ];
}

/**
 * ACP: registers the module so that tools-postranking resolves.
 *
 * @param array $actions Action map.
 */
function postranking_admin_action_handler(&$actions): void
{
    $actions['postranking'] = ['active' => 'postranking', 'file' => 'postranking.php'];
}

/**
 * ACP: permission entry.
 *
 * @param array $permissions Permission map.
 */
function postranking_admin_permissions(&$permissions): void
{
    global $lang;

    $lang->load('postranking');

    $permissions['postranking'] = $lang->postranking_can_manage;
}

/**
 * ACP settings page: load the admin language file so translated setting titles are used.
 */
function postranking_admin_load_lang(): void
{
    global $lang;

    $lang->load('postranking');
}
