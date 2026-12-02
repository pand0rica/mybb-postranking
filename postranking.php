<?php
/**
 * Posting Ranking - frontend page (read only).
 */
define('IN_MYBB', 1);
define('THIS_SCRIPT', 'postranking.php');

$templatelist = 'postranking_page,postranking_nav,postranking_nav_item,postranking_period_select,postranking_table,'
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

// Ranking: requested id (must be visible) or the first visible one.
$id = $mybb->get_input('id', MyBB::INPUT_INT);
$ranking = null;
if ($id > 0) {
    foreach ($visible as $candidate) {
        if ((int)$candidate['id'] === $id) {
            $ranking = $candidate;
            break;
        }
    }
    if ($ranking === null) {
        error_no_permission();
    }
} else {
    $ranking = $visible[0];
}

// Computation (period is validated strictly inside, invalid input falls back to the default).
$result = postranking_aggregate_ranking($ranking, $mybb->get_input('period'));
$bounds = $result['period'];
$period_key = (string)($bounds['key'] ?? '');

$ranking_title = htmlspecialchars_uni($ranking['title']);
$page_title = htmlspecialchars_uni($lang->postranking_title . ' - ' . $ranking['title']);
add_breadcrumb($lang->postranking_title, 'postranking.php');
add_breadcrumb(htmlspecialchars_uni($ranking['title']), 'postranking.php?id=' . (int)$ranking['id']);

// Ranking navigation (tab bar with links; only useful with more than one ranking).
$postranking_nav = '';
if (count($visible) > 1) {
    $nav_items = '';
    foreach ($visible as $item) {
        $nav_url = 'postranking.php?id=' . (int)$item['id'];
        $nav_title = htmlspecialchars_uni($item['title']);
        $nav_active = ((int)$item['id'] === (int)$ranking['id']) ? ' postranking_tab_active' : '';
        eval('$nav_items .= "' . $templates->get('postranking_nav_item') . '";');
    }
    eval('$postranking_nav = "' . $templates->get('postranking_nav') . '";');
}

// Description (MyCode on, HTML off).
$ranking_description = '';
if (trim($ranking['description']) !== '') {
    require_once MYBB_ROOT . 'inc/class_parser.php';
    $parser = new postParser();
    $description_html = $parser->parse_message($ranking['description'], [
        'allow_html'      => 0,
        'allow_mycode'    => 1,
        'allow_smilies'   => 0,
        'allow_imgcode'   => 0,
        'allow_videocode' => 0,
        'filter_badwords' => 1,
        'nl2br'           => 1,
    ]);
    $ranking_description = '<div class="postranking_description">' . $description_html . '</div>';
}

$period_label = htmlspecialchars_uni((string)($bounds['label'] ?? ''));
$count_note = htmlspecialchars_uni($lang->sprintf(
    $lang->postranking_count_note,
    $ranking['count_markup'] ? $lang->postranking_count_markup_yes : $lang->postranking_count_markup_no,
    $ranking['count_whitespace'] ? $lang->postranking_count_ws_yes : $lang->postranking_count_ws_no
));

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

// Pagination.
$rows_all = $result['rows'];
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
