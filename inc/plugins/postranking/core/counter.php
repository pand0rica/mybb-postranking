<?php
/**
 * Posting Ranking - character counting and per-post cache.
 *
 * The cache stores only the four character counts per pid. Forum, author, date and
 * visibility are always read live by the aggregation (see ranking.php).
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

/**
 * Removes markup from a raw post message and returns the visible text.
 *
 * Own helper on purpose: postParser::text_parse_message() only knows the standard MyCodes,
 * RPG forums use custom MyCodes and HTML.
 *
 * @param string $message Raw message from the posts table.
 * @return string
 */
function postranking_strip_markup(string $message): string
{
    $text = $message;

    // (1) <style> and <script> including their content.
    $step = preg_replace('#<(style|script)\b[^>]*>.*?</\1\s*>#is', '', $text);
    if (is_string($step)) {
        $text = $step;
    }

    // (2) [img...]...[/img] including the URL.
    $step = preg_replace('#\[img\b[^\]]*\].*?\[/img\]#is', '', $text);
    if (is_string($step)) {
        $text = $step;
    }

    // (3) every MyCode tag, the text in between stays.
    $step = preg_replace('#\[/?[a-z][a-z0-9_*-]*(=[^\]\r\n]*)?\]#i', '', $text);
    if (is_string($step)) {
        $text = $step;
    }

    // (4) HTML tags.
    $text = strip_tags($text);

    // (5) HTML entities to real characters.
    return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Removes all whitespace (line breaks, tabs, spaces, no-break spaces).
 *
 * @param string $text
 * @return string
 */
function postranking_remove_whitespace(string $text): string
{
    $result = preg_replace('/\s+/u', '', $text);
    if (!is_string($result)) {
        // Invalid UTF-8: fall back to the byte-wise pattern.
        $result = preg_replace('/\s+/', '', $text);
    }

    return is_string($result) ? $result : $text;
}

/**
 * Counts the characters of a message in all four variants plus the words of the plain text.
 *
 * @param string $message Raw message.
 * @return array chars_markup_ws, chars_markup_nows, chars_plain_ws, chars_plain_nows, words
 */
function postranking_count_chars(string $message): array
{
    $plain = postranking_strip_markup($message);

    return [
        'chars_markup_ws'   => (int)my_strlen($message),
        'chars_markup_nows' => (int)my_strlen(postranking_remove_whitespace($message)),
        'chars_plain_ws'    => (int)my_strlen($plain),
        'chars_plain_nows'  => (int)my_strlen(postranking_remove_whitespace($plain)),
        'words'             => postranking_count_words($plain),
    ];
}

/**
 * Counts words of a plain text: runs of letters/digits, joined by apostrophes or hyphens
 * ("geht's", "Jean-Luc" = one word). Punctuation and symbols alone are no words.
 *
 * @param string $plain Text without markup.
 * @return int
 */
function postranking_count_words(string $plain): int
{
    $count = preg_match_all("/[\\p{L}\\p{N}]+(?:['\u{2019}-][\\p{L}\\p{N}]+)*/u", $plain);
    if ($count === false) {
        // Invalid UTF-8: byte-wise fallback.
        $count = preg_match_all("/[A-Za-z0-9]+(?:['-][A-Za-z0-9]+)*/", $plain);
    }

    return (int)$count;
}

/**
 * Calculates and stores the cache rows for the given posts.
 *
 * @param array $pids Post IDs; invalid values are dropped.
 */
function postranking_cache_posts(array $pids): void
{
    global $db;

    $clean = [];
    foreach ($pids as $pid) {
        $pid = (int)$pid;
        if ($pid > 0) {
            $clean[$pid] = $pid;
        }
    }
    if (empty($clean)) {
        return;
    }

    foreach (array_chunk(array_values($clean), 200) as $chunk) {
        $query = $db->query(
            'SELECT pid, message, CHAR_LENGTH(message) AS msg_len FROM ' . TABLE_PREFIX . 'posts
             WHERE pid IN (' . implode(',', $chunk) . ')'
        );

        $values = [];
        while ($post = $db->fetch_array($query)) {
            $counts = postranking_count_chars((string)($post['message'] ?? ''));
            $values[] = '(' . (int)$post['pid'] . ',' . (int)$post['msg_len'] . ','
                . $counts['chars_markup_ws'] . ',' . $counts['chars_markup_nows'] . ','
                . $counts['chars_plain_ws'] . ',' . $counts['chars_plain_nows'] . ',' . $counts['words'] . ')';
        }

        if (!empty($values)) {
            // One bulk REPLACE per chunk instead of one replace_query() per post (all values are integers).
            $db->write_query(
                'REPLACE INTO ' . TABLE_PREFIX . 'postranking_chars
                 (pid, msg_len, chars_markup_ws, chars_markup_nows, chars_plain_ws, chars_plain_nows, words)
                 VALUES ' . implode(',', $values)
            );
        }
    }
}

/**
 * Deletes cache rows.
 *
 * @param array $pids Post IDs.
 */
function postranking_delete_cache(array $pids): void
{
    global $db;

    $clean = [];
    foreach ($pids as $pid) {
        $pid = (int)$pid;
        if ($pid > 0) {
            $clean[$pid] = $pid;
        }
    }
    if (empty($clean)) {
        return;
    }

    foreach (array_chunk(array_values($clean), 500) as $chunk) {
        $db->delete_query('postranking_chars', 'pid IN (' . implode(',', $chunk) . ')');
    }
}

/**
 * Returns the cache column a ranking sums up (whitelist, never user input).
 *
 * @param array $ranking Ranking row with count_markup and count_whitespace.
 * @return string
 */
function postranking_count_column(array $ranking): string
{
    $markup = !empty($ranking['count_markup']);
    $whitespace = !empty($ranking['count_whitespace']);

    if ($markup) {
        return $whitespace ? 'chars_markup_ws' : 'chars_markup_nows';
    }

    return $whitespace ? 'chars_plain_ws' : 'chars_plain_nows';
}

/**
 * Self-healing: recalculates all candidate posts without a cache row or whose stored
 * msg_len differs from the current CHAR_LENGTH(message) (MySQL value, never a PHP length).
 *
 * @param string $where   Condition built by postranking_build_where(): aliases p (posts), t (threads)
 *                        and u (users) - or d (postranking_deleted) when $deleted is true.
 * @param bool   $deleted Join the deleted-characters table instead of users.
 * @return int Number of recalculated posts.
 */
function postranking_heal_cache(string $where, bool $deleted = false): int
{
    global $db;

    $join = $deleted
        ? 'INNER JOIN ' . TABLE_PREFIX . 'postranking_deleted d ON (' . postranking_deleted_join() . ')'
        : 'INNER JOIN ' . TABLE_PREFIX . 'users u ON (u.uid = p.uid)';

    $pids = [];
    $query = $db->query(
        'SELECT p.pid FROM ' . TABLE_PREFIX . 'posts p
         INNER JOIN ' . TABLE_PREFIX . 'threads t ON (t.tid = p.tid)
         ' . $join . '
         LEFT JOIN ' . TABLE_PREFIX . 'postranking_chars c ON (c.pid = p.pid)
         WHERE ' . $where . ' AND (c.pid IS NULL OR c.msg_len <> CHAR_LENGTH(p.message))'
    );
    while ($row = $db->fetch_array($query)) {
        $pids[] = (int)$row['pid'];
    }

    if (!empty($pids)) {
        postranking_cache_posts($pids);
    }

    return count($pids);
}

/** Posts per request whose missing word count is filled in while viewing a ranking. */
const POSTRANKING_WORDS_HEAL_LIMIT = 2000;

/**
 * Fills in the word count of cached posts that were counted before words existed (words IS NULL).
 * Limited per request, so a ranking page stays fast; the rest follows on the next views.
 *
 * @param string $where   Condition built by postranking_build_where() (see postranking_heal_cache()).
 * @param bool   $deleted Join the deleted-characters table instead of users.
 * @param int    $limit   Maximum number of posts.
 * @return int Number of recalculated posts.
 */
function postranking_heal_words(string $where, bool $deleted = false, int $limit = POSTRANKING_WORDS_HEAL_LIMIT): int
{
    global $db;

    static $has_words = null;
    if ($has_words === null) {
        $has_words = (bool)$db->field_exists('words', 'postranking_chars');
    }
    if (!$has_words) {
        return 0;
    }

    $join = $deleted
        ? 'INNER JOIN ' . TABLE_PREFIX . 'postranking_deleted d ON (' . postranking_deleted_join() . ')'
        : 'INNER JOIN ' . TABLE_PREFIX . 'users u ON (u.uid = p.uid)';

    $pids = [];
    $query = $db->query(
        'SELECT p.pid FROM ' . TABLE_PREFIX . 'posts p
         INNER JOIN ' . TABLE_PREFIX . 'threads t ON (t.tid = p.tid)
         ' . $join . '
         INNER JOIN ' . TABLE_PREFIX . 'postranking_chars c ON (c.pid = p.pid)
         WHERE ' . $where . ' AND c.words IS NULL
         LIMIT ' . max(1, $limit)
    );
    while ($row = $db->fetch_array($query)) {
        $pids[] = (int)$row['pid'];
    }

    if (!empty($pids)) {
        postranking_cache_posts($pids);
    }

    return count($pids);
}

/**
 * One batch of the full cache rebuild (ACP). Posts are processed by ascending pid.
 *
 * @param int $start First pid to look at (exclusive lower bound is start - 1, i.e. pid >= start).
 * @param int $limit Posts per batch.
 * @return array next (int, pid to continue with), processed (int), done (bool), total (int, posts overall)
 */
function postranking_rebuild_batch(int $start, int $limit = 500): array
{
    global $db;

    $start = max(0, $start);
    $limit = max(1, $limit);

    if ($start === 0) {
        // First batch: start from an empty cache.
        $db->write_query('TRUNCATE TABLE ' . TABLE_PREFIX . 'postranking_chars');
    }

    $pids = [];
    $query = $db->simple_select('posts', 'pid', 'pid >= ' . $start, [
        'order_by'  => 'pid',
        'order_dir' => 'ASC',
        'limit'     => $limit,
    ]);
    while ($row = $db->fetch_array($query)) {
        $pids[] = (int)$row['pid'];
    }

    $total = (int)$db->fetch_field($db->simple_select('posts', 'COUNT(*) AS n'), 'n');

    if (empty($pids)) {
        // Last batch: drop orphaned cache rows (post no longer exists).
        $db->write_query(
            'DELETE c FROM ' . TABLE_PREFIX . 'postranking_chars c
             LEFT JOIN ' . TABLE_PREFIX . 'posts p ON (p.pid = c.pid)
             WHERE p.pid IS NULL'
        );

        return ['next' => 0, 'processed' => 0, 'done' => true, 'total' => $total];
    }

    postranking_cache_posts($pids);

    return [
        'next'      => max($pids) + 1,
        'processed' => count($pids),
        'done'      => false,
        'total'     => $total,
    ];
}
