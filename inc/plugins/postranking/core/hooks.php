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
    }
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

        $result = postranking_aggregate_ranking($ranking, '');
        $rows = array_slice($result['rows'], 0, (int)$ranking['index_limit']);

        $box_title = htmlspecialchars_uni($ranking['title']);
        $box_link = $mybb->settings['bburl'] . '/postranking.php?id=' . (int)$ranking['id'];
        $box_period = htmlspecialchars_uni((string)($result['period']['label'] ?? ''));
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

/**
 * Profile link with group formatting; the name is escaped here.
 *
 * @param array $user uid, username, usergroup, displaygroup.
 * @return string HTML
 */
function postranking_get_user_link(array $user): string
{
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

        $charas = '';
        if (!empty($row['charas']) && is_array($row['charas'])) {
            $items = [];
            foreach ($row['charas'] as $chara) {
                $items[] = postranking_get_user_link($chara) . ' <span class="h4w-badge h4w-badge--muted">'
                    . my_number_format((int)$chara['chars']) . '</span>';
            }
            $charas_list = implode(', ', $items);
            eval('$charas = "' . $templates->get('postranking_row_charas') . '";');
        }

        eval('$html .= "' . $templates->get('postranking_row') . '";');
    }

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
