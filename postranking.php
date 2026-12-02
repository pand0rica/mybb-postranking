<?php
/**
 * Posting Ranking - frontend page (read only).
 */
define('IN_MYBB', 1);
define('THIS_SCRIPT', 'postranking.php');

$templatelist = 'postranking_page,postranking_summary,postranking_overview,postranking_overview_card,postranking_stats,postranking_stats_tile,postranking_stats_number,postranking_nav,postranking_nav_item,postranking_period_select,postranking_table,'
    . 'postranking_row,postranking_row_charas,postranking_row_alias,postranking_bar_segment,postranking_chara_item,'
    . 'postranking_deleted_badge,postranking_empty,multipage,multipage_end,multipage_jump_page,'
    . 'multipage_nextpage,multipage_page,multipage_page_current,multipage_page_link_current,multipage_prevpage,multipage_start';

require_once './global.php';

if (!function_exists('postranking_get_visible_rankings')) {
    // Plugin not active.
    error_no_permission();
}

$lang->load('postranking');

if (empty($mybb->settings['postranking_enabled'])) {
    error_no_permission();
}

$visible = postranking_get_visible_rankings();
if (empty($visible)) {
    error_no_permission();
}

$id = $mybb->get_input('id', MyBB::INPUT_INT);

// Start page: explanation (ACP setting, built-in text as fallback) and one card per ranking.
if ($id <= 0) {
    $intro_text = trim((string)($mybb->settings['postranking_intro'] ?? ''));
    $postranking_intro = postranking_format_text($intro_text !== '' ? $intro_text : $lang->postranking_intro_default);
    $postranking_cards = postranking_render_cards($visible);
    $postranking_stats = postranking_render_stats();
    $postranking_nav = postranking_render_nav($visible, 0);
    $page_title = htmlspecialchars_uni($lang->postranking_title);
    add_breadcrumb($lang->postranking_title, 'postranking.php');

    eval('$page = "' . $templates->get('postranking_overview') . '";');
    output_page($page);
    exit;
}

// Ranking page: the requested ranking must be visible.
$ranking = null;
foreach ($visible as $candidate) {
    if ((int)$candidate['id'] === $id) {
        $ranking = $candidate;
        break;
    }
}
if ($ranking === null) {
    error_no_permission();
}

// Computation (period is validated strictly inside, invalid input falls back to the default).
$result = postranking_aggregate_ranking($ranking, $mybb->get_input('period'));
$bounds = $result['period'];
$period_key = (string)($bounds['key'] ?? '');

$ranking_title = htmlspecialchars_uni($ranking['title']);
$page_title = htmlspecialchars_uni($lang->postranking_title . ' - ' . $ranking['title']);
add_breadcrumb($lang->postranking_title, 'postranking.php');
add_breadcrumb(htmlspecialchars_uni($ranking['title']), 'postranking.php?id=' . (int)$ranking['id']);

// Tab bar: overview + all visible rankings.
$postranking_nav = postranking_render_nav($visible, (int)$ranking['id']);

// Description (MyCode on, HTML off).
$ranking_description = '';
$description_html = postranking_format_text((string)$ranking['description']);
if ($description_html !== '') {
    $ranking_description = '<div class="postranking_description">' . $description_html . '</div>';
}

$period_label = htmlspecialchars_uni((string)($bounds['label'] ?? ''));
$count_note = postranking_count_note($ranking);

// Archive selection (only for year / month rankings).
$postranking_period_select = '';
$options = postranking_period_options($ranking);
if (!empty($options)) {
    $ranking_id = (int)$ranking['id'];
    $period_options = '';
    foreach ($options as $option) {
        $selected = ($option['key'] === $period_key) ? ' selected="selected"' : '';
        $period_options .= '<option value="' . htmlspecialchars_uni($option['key']) . '"' . $selected . '>'
            . htmlspecialchars_uni($option['label']) . '</option>' . "\n";
    }
    eval('$postranking_period_select = "' . $templates->get('postranking_period_select') . '";');
}

// Totals of the whole ranking in the selected period ("achieved together").
$rows_all = $result['rows'];
$postranking_summary = postranking_render_summary($ranking, $rows_all, $period_label);

// Pagination.
$total = count($rows_all);
$perpage = max(0, (int)($mybb->settings['postranking_perpage'] ?? 50));
$multipage = '';
if ($perpage > 0 && $total > $perpage) {
    $page = max(1, $mybb->get_input('page', MyBB::INPUT_INT));
    $pages = (int)ceil($total / $perpage);
    if ($page > $pages) {
        $page = $pages;
    }
    $page_url = 'postranking.php?id=' . (int)$ranking['id'] . ($period_key !== '' ? '&period=' . $period_key : '');
    $multipage = multipage($total, $perpage, $page, $page_url);
    $rows_page = array_slice($rows_all, ($page - 1) * $perpage, $perpage);
} else {
    $rows_page = $rows_all;
}

if (empty($rows_page)) {
    $colspan = 5;
    $rows = '';
    eval('$rows = "' . $templates->get('postranking_empty') . '";');
} else {
    $rows = postranking_render_rows($rows_page);
}
eval('$postranking_table = "' . $templates->get('postranking_table') . '";');

eval('$page = "' . $templates->get('postranking_page') . '";');
output_page($page);
