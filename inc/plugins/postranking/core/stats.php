<?php
/**
 * Posting Ranking - overall statistics for the start page ("what we wrote together").
 *
 * Counts every visible post in the statistics forums since the first post, of existing and
 * deleted accounts alike: posts, characters (without markup, with spaces), words and the number
 * of distinct author names. The result is kept in the datacache for a few minutes.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

/** Seconds a complete result stays in the datacache. */
const POSTRANKING_STATS_TTL = 600;

/** Posts counted per request while the cache still has gaps (keeps the start page fast). */
const POSTRANKING_STATS_HEAL_LIMIT = 2000;

/**
 * Forums of the overall statistics: setting postranking_stats_forums (forumselect: -1 = all forums,
 * list of fids) or, when nothing is selected, the forums of all active rankings.
 *
 * @return array|null List of fids, null = all forums.
 */
function postranking_stats_forums(): ?array
{
    global $mybb;

    $setting = trim((string)($mybb->settings['postranking_stats_forums'] ?? ''));
    if ($setting === '-1') {
        return null;
    }

    $forums = [];
    foreach (postranking_csv_to_ints($setting) as $fid) {
        if ($fid > 0) {
            $forums[$fid] = $fid;
        }
    }
    if (empty($forums)) {
        foreach (postranking_db_get_rankings(true) as $ranking) {
            foreach ($ranking['forums'] as $fid) {
                if ((int)$fid > 0) {
                    $forums[(int)$fid] = (int)$fid;
                }
            }
        }
    }
    ksort($forums);

    return array_values($forums);
}

/**
 * WHERE condition of the statistics (aliases p = posts, t = threads), '' if there is nothing to count.
 *
 * @param array|null $forums Result of postranking_stats_forums().
 * @return string
 */
function postranking_stats_where(?array $forums): string
{
    $where = 'p.visible = 1 AND t.visible = 1';
    if ($forums === null) {
        return $where;
    }
    if (empty($forums)) {
        return '';
    }

    return $where . ' AND p.fid IN (' . implode(',', array_map('intval', $forums)) . ')';
}

/**
 * Counts up to $limit posts of the statistics that have no cache row, an outdated one or no word count yet.
 *
 * @param string $where Result of postranking_stats_where().
 * @param int    $limit Maximum number of posts.
 * @return bool True if posts are still missing afterwards.
 */
function postranking_stats_heal(string $where, int $limit): bool
{
    global $db;

    $pids = [];
    $query = $db->query(
        'SELECT p.pid FROM ' . TABLE_PREFIX . 'posts p
         INNER JOIN ' . TABLE_PREFIX . 'threads t ON (t.tid = p.tid)
         LEFT JOIN ' . TABLE_PREFIX . 'postranking_chars c ON (c.pid = p.pid)
         WHERE ' . $where . ' AND (c.pid IS NULL OR c.words IS NULL OR c.msg_len <> CHAR_LENGTH(p.message))
         LIMIT ' . (max(1, $limit) + 1)
    );
    while ($row = $db->fetch_array($query)) {
        $pids[] = (int)$row['pid'];
    }

    $more = count($pids) > $limit;
    if ($more) {
        array_pop($pids);
    }
    if (!empty($pids)) {
        postranking_cache_posts($pids);
    }

    return $more;
}

/**
 * Overall statistics, from the datacache when fresh.
 *
 * @param bool $fresh Ignore the datacache.
 * @return array posts, chars, words, writers, first (timestamp, 0 = no post), complete (bool)
 */
function postranking_get_total_stats(bool $fresh = false): array
{
    global $db, $cache;

    $empty = ['posts' => 0, 'chars' => 0, 'words' => 0, 'writers' => 0, 'first' => 0, 'complete' => true];

    $forums = postranking_stats_forums();
    $where = postranking_stats_where($forums);
    if ($where === '' || !$db->field_exists('words', 'postranking_chars')) {
        return $empty;
    }

    $key = md5($where);
    if (!$fresh) {
        $cached = $cache->read('postranking_stats');
        if (is_array($cached) && ($cached['key'] ?? '') === $key
            && (int)($cached['time'] ?? 0) > TIME_NOW - POSTRANKING_STATS_TTL && is_array($cached['data'] ?? null)) {
            return $cached['data'];
        }
    }

    $incomplete = postranking_stats_heal($where, POSTRANKING_STATS_HEAL_LIMIT);

    $row = $db->fetch_array($db->query(
        'SELECT COUNT(*) AS posts, COALESCE(SUM(c.chars_plain_ws), 0) AS chars, COALESCE(SUM(c.words), 0) AS words,
                COUNT(DISTINCT p.username) AS writers, COALESCE(MIN(p.dateline), 0) AS first
         FROM ' . TABLE_PREFIX . 'posts p
         INNER JOIN ' . TABLE_PREFIX . 'threads t ON (t.tid = p.tid)
         LEFT JOIN ' . TABLE_PREFIX . 'postranking_chars c ON (c.pid = p.pid)
         WHERE ' . $where
    ));

    $data = [
        'posts'    => (int)($row['posts'] ?? 0),
        'chars'    => (int)($row['chars'] ?? 0),
        'words'    => (int)($row['words'] ?? 0),
        'writers'  => (int)($row['writers'] ?? 0),
        'first'    => (int)($row['first'] ?? 0),
        'complete' => !$incomplete,
    ];

    // Only complete numbers are cached, so the gaps keep closing on the next page views.
    if ($data['complete']) {
        $cache->update('postranking_stats', ['key' => $key, 'time' => TIME_NOW, 'data' => $data]);
    }

    return $data;
}

/**
 * Renders the statistics block of the start page ('' if disabled or nothing to show).
 *
 * @return string HTML
 */
function postranking_render_stats(): string
{
    global $mybb, $templates, $lang;

    if (empty($mybb->settings['postranking_stats'])) {
        return '';
    }
    $stats = postranking_get_total_stats();
    if ($stats['posts'] === 0) {
        return '';
    }

    $number = function (string $value) use ($templates): string {
        $stat_value = $value;
        $html = '';
        eval('$html = "' . $templates->get('postranking_stats_number') . '";');

        return $html;
    };

    $stats_sentence = $lang->sprintf(
        $lang->postranking_stats_sentence,
        $number(htmlspecialchars_uni(my_date((string)$mybb->settings['dateformat'], $stats['first']))),
        $number(my_number_format($stats['writers'])),
        $number(my_number_format($stats['posts'])),
        $number(my_number_format($stats['chars'])),
        $number(my_number_format($stats['words']))
    );

    // Novels of about 80,000 words: only worth mentioning from two on.
    $stats_compare = '';
    $novels = (int)floor($stats['words'] / 80000);
    if ($novels >= 2) {
        $stats_compare = $lang->sprintf($lang->postranking_stats_novels, $number(my_number_format($novels)));
    }

    $stats_note = $lang->postranking_stats_note;
    if (!$stats['complete']) {
        $stats_note .= ' ' . $lang->postranking_stats_pending;
    }

    $postranking_stats = '';
    eval('$postranking_stats = "' . $templates->get('postranking_stats') . '";');

    return $postranking_stats;
}
