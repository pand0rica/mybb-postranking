<?php
/**
 * Posting Ranking - ranking CRUD, visibility, aggregation and placement.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

/**
 * Converts a comma separated list into unique integers (keeps -1 = "all").
 *
 * @param string $csv
 * @return array
 */
function postranking_csv_to_ints(string $csv): array
{
    $result = [];
    foreach (explode(',', $csv) as $part) {
        $part = trim($part);
        if ($part === '' || !preg_match('/^-?\d+$/', $part)) {
            continue;
        }
        $result[(int)$part] = (int)$part;
    }

    return array_values($result);
}

/**
 * Builds a comma separated list from integers.
 *
 * @param array $values
 * @return string
 */
function postranking_ints_to_csv(array $values): string
{
    $result = [];
    foreach ($values as $value) {
        if (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', trim($value)))) {
            $result[(int)$value] = (int)$value;
        }
    }

    return implode(',', array_values($result));
}

/**
 * Accepts either a CSV string (database row) or an array (form data) and returns unique integers.
 *
 * @param mixed $value
 * @return array
 */
function postranking_to_int_list($value): array
{
    if (is_array($value)) {
        return postranking_csv_to_ints(postranking_ints_to_csv($value));
    }

    return postranking_csv_to_ints((string)$value);
}

/**
 * Casts a raw ranking row: CSV columns become integer arrays, numbers become integers.
 *
 * @param array $row Row from postranking_rankings.
 * @return array
 */
function postranking_normalize_ranking(array $row): array
{
    return [
        'id'               => (int)($row['id'] ?? 0),
        'title'            => (string)($row['title'] ?? ''),
        'description'      => (string)($row['description'] ?? ''),
        'mode'             => (($row['mode'] ?? '') === 'player') ? 'player' : 'chara',
        'period_type'      => in_array(($row['period_type'] ?? ''), ['year', 'month', 'custom', 'all'], true)
            ? (string)$row['period_type'] : 'year',
        'period_start'     => (int)($row['period_start'] ?? 0),
        'period_end'       => (int)($row['period_end'] ?? 0),
        'forums'           => postranking_to_int_list($row['forums'] ?? ''),
        'groups'           => postranking_to_int_list($row['groups'] ?? ''),
        'exclude_uids'     => postranking_to_int_list($row['exclude_uids'] ?? ''),
        'count_markup'     => (int)($row['count_markup'] ?? 0),
        'count_whitespace' => (int)($row['count_whitespace'] ?? 1),
        'view_groups'      => postranking_to_int_list($row['view_groups'] ?? ''),
        'index_limit'      => (int)($row['index_limit'] ?? 0),
        'active'           => (int)($row['active'] ?? 1),
        'disporder'        => (int)($row['disporder'] ?? 0),
    ];
}

/**
 * @param int $id Ranking ID.
 * @return array|null Normalized ranking or null.
 */
function postranking_db_get_ranking(int $id): ?array
{
    global $db;

    $row = $db->fetch_array($db->simple_select('postranking_rankings', '*', 'id = ' . (int)$id));

    return is_array($row) ? postranking_normalize_ranking($row) : null;
}

/**
 * @param bool $only_active Only rankings with active = 1.
 * @return array List of normalized rankings ordered by disporder, title.
 */
function postranking_db_get_rankings(bool $only_active = false): array
{
    global $db;

    $rankings = [];
    $query = $db->simple_select(
        'postranking_rankings',
        '*',
        $only_active ? 'active = 1' : '',
        ['order_by' => 'disporder ASC, title ASC, id ASC']
    );
    while ($row = $db->fetch_array($query)) {
        $rankings[] = postranking_normalize_ranking($row);
    }

    return $rankings;
}

/**
 * Inserts (id = 0) or updates a ranking. Arrays are stored as CSV, strings are escaped here.
 *
 * @param array $data Ranking data (same keys as a normalized ranking).
 * @param int   $id   0 = insert.
 * @return int Ranking ID.
 */
function postranking_db_save_ranking(array $data, int $id = 0): int
{
    global $db;

    $normalized = postranking_normalize_ranking($data);

    $row = [
        'title'            => $db->escape_string($normalized['title']),
        'description'      => $db->escape_string($normalized['description']),
        'mode'             => $db->escape_string($normalized['mode']),
        'period_type'      => $db->escape_string($normalized['period_type']),
        'period_start'     => $normalized['period_start'],
        'period_end'       => $normalized['period_end'],
        'forums'           => $db->escape_string(postranking_ints_to_csv($normalized['forums'])),
        'groups'           => $db->escape_string(postranking_ints_to_csv($normalized['groups'])),
        'exclude_uids'     => $db->escape_string(postranking_ints_to_csv($normalized['exclude_uids'])),
        'count_markup'     => $normalized['count_markup'] ? 1 : 0,
        'count_whitespace' => $normalized['count_whitespace'] ? 1 : 0,
        'view_groups'      => $db->escape_string(postranking_ints_to_csv($normalized['view_groups'])),
        'index_limit'      => max(0, $normalized['index_limit']),
        'active'           => $normalized['active'] ? 1 : 0,
        'disporder'        => $normalized['disporder'],
    ];

    if ($id > 0) {
        $db->update_query('postranking_rankings', $row, 'id = ' . (int)$id);

        return $id;
    }

    return (int)$db->insert_query('postranking_rankings', $row);
}

/**
 * Deletes a ranking. The per-post cache is independent and stays untouched.
 *
 * @param int $id Ranking ID.
 */
function postranking_db_delete_ranking(int $id): void
{
    global $db;

    $db->delete_query('postranking_rankings', 'id = ' . (int)$id);
}

/**
 * Whether the current visitor may see a ranking (setting, active flag, view groups).
 *
 * @param array $ranking Normalized ranking.
 * @return bool
 */
function postranking_user_can_view(array $ranking): bool
{
    global $mybb;

    if (empty($mybb->settings['postranking_enabled'])) {
        return false;
    }
    if (empty($ranking['active'])) {
        return false;
    }

    $view_groups = $ranking['view_groups'] ?? [];
    if (!is_array($view_groups)) {
        $view_groups = postranking_csv_to_ints((string)$view_groups);
    }
    if (in_array(-1, $view_groups, true)) {
        return true;
    }

    // Guests belong to group 1.
    $user_groups = [(int)($mybb->user['usergroup'] ?? 1)];
    foreach (explode(',', (string)($mybb->user['additionalgroups'] ?? '')) as $gid) {
        if ((int)$gid > 0) {
            $user_groups[] = (int)$gid;
        }
    }

    return count(array_intersect($user_groups, $view_groups)) > 0;
}

/**
 * Active rankings the current visitor may see (cached per request).
 *
 * @param bool $refresh Ignore the per-request cache.
 * @return array
 */
function postranking_get_visible_rankings(bool $refresh = false): array
{
    static $active = null;

    if ($active === null || $refresh) {
        $active = postranking_db_get_rankings(true);
    }

    $visible = [];
    foreach ($active as $ranking) {
        if (postranking_user_can_view($ranking)) {
            $visible[] = $ranking;
        }
    }

    return $visible;
}

/**
 * Whether users.as_uid exists (EnhancedAccountSwitcher installed).
 *
 * @return bool
 */
function postranking_has_as_uid(): bool
{
    global $db;

    static $has = null;
    if ($has === null) {
        $has = (bool)$db->field_exists('as_uid', 'users');
    }

    return $has;
}

/**
 * Builds the shared WHERE condition (aliases p = posts, t = threads, u = users).
 *
 * @param array    $ranking Normalized ranking.
 * @param int|null $start   Start timestamp or null.
 * @param int|null $end     End timestamp or null.
 * @return string Empty string when no forum is selected (= nothing can match).
 */
function postranking_build_where(array $ranking, ?int $start, ?int $end): string
{
    $forums = [];
    foreach ((array)($ranking['forums'] ?? []) as $fid) {
        if ((int)$fid > 0) {
            $forums[(int)$fid] = (int)$fid;
        }
    }
    if (empty($forums)) {
        return '';
    }

    $where = [
        'p.visible = 1',
        't.visible = 1',
        'p.uid > 0',
        'p.fid IN (' . implode(',', $forums) . ')',
    ];

    if ($start !== null) {
        $where[] = 'p.dateline >= ' . (int)$start;
    }
    if ($end !== null) {
        $where[] = 'p.dateline <= ' . (int)$end;
    }

    // Group filter: current primary or additional group of the writing account.
    $groups = (array)($ranking['groups'] ?? []);
    if (!in_array(-1, $groups, true)) {
        $conditions = [];
        foreach ($groups as $gid) {
            $gid = (int)$gid;
            if ($gid > 0) {
                $conditions[] = 'u.usergroup = ' . $gid;
                $conditions[] = "CONCAT(',', u.additionalgroups, ',') LIKE '%," . $gid . ",%'";
            }
        }
        $where[] = !empty($conditions) ? '(' . implode(' OR ', $conditions) . ')' : '1 = 0';
    }

    $excluded = [];
    foreach ((array)($ranking['exclude_uids'] ?? []) as $uid) {
        if ((int)$uid > 0) {
            $excluded[(int)$uid] = (int)$uid;
        }
    }
    if (!empty($excluded)) {
        $where[] = 'p.uid NOT IN (' . implode(',', $excluded) . ')';
    }

    return implode(' AND ', $where);
}

/**
 * Computes a ranking: period, self-healing, aggregation, mode merge, sorting, placement.
 *
 * @param array  $ranking Normalized ranking.
 * @param string $period  Archive period ("2026" / "2026-03") or empty for the default.
 * @return array ranking, period (bounds), rows (raw data, escaping happens when rendering)
 */
function postranking_aggregate_ranking(array $ranking, string $period = ''): array
{
    global $db, $plugins;

    $bounds = postranking_period_bounds($ranking, $period);
    $rows = [];

    $where = postranking_build_where($ranking, $bounds['start'], $bounds['end']);
    if ($where === '') {
        return ['ranking' => $ranking, 'period' => $bounds, 'rows' => []];
    }

    // Self-healing before reading the cache.
    postranking_heal_cache($where);

    $column = postranking_count_column($ranking);
    $has_as_uid = postranking_has_as_uid();
    $player_mode = ($ranking['mode'] === 'player' && $has_as_uid);

    $extra_select = $has_as_uid ? ', u.as_uid' : '';
    $extra_group = $has_as_uid ? ', u.as_uid' : '';

    $query = $db->query(
        'SELECT p.uid, u.username, u.usergroup, u.displaygroup' . $extra_select . ',
                SUM(c.' . $column . ') AS chars, COUNT(*) AS posts
         FROM ' . TABLE_PREFIX . 'posts p
         INNER JOIN ' . TABLE_PREFIX . 'threads t ON (t.tid = p.tid)
         INNER JOIN ' . TABLE_PREFIX . 'users u ON (u.uid = p.uid)
         INNER JOIN ' . TABLE_PREFIX . 'postranking_chars c ON (c.pid = p.pid)
         WHERE ' . $where . '
         GROUP BY p.uid, u.username, u.usergroup, u.displaygroup' . $extra_group
    );

    $writers = [];
    while ($row = $db->fetch_array($query)) {
        $writers[] = [
            'uid'          => (int)$row['uid'],
            'username'     => (string)$row['username'],
            'usergroup'    => (int)$row['usergroup'],
            'displaygroup' => (int)$row['displaygroup'],
            'as_uid'       => (int)($row['as_uid'] ?? 0),
            'chars'        => (int)$row['chars'],
            'posts'        => (int)$row['posts'],
        ];
    }

    if (!$player_mode) {
        foreach ($writers as $writer) {
            $rows[] = [
                'uid'          => $writer['uid'],
                'username'     => $writer['username'],
                'usergroup'    => $writer['usergroup'],
                'displaygroup' => $writer['displaygroup'],
                'chars'        => $writer['chars'],
                'posts'        => $writer['posts'],
                'charas'       => [],
            ];
        }
    } else {
        // Group the writing accounts by their main account.
        $groups = [];
        foreach ($writers as $writer) {
            $main_uid = $writer['as_uid'] > 0 ? $writer['as_uid'] : $writer['uid'];
            if (!isset($groups[$main_uid])) {
                $groups[$main_uid] = ['chars' => 0, 'posts' => 0, 'charas' => []];
            }
            $groups[$main_uid]['chars'] += $writer['chars'];
            $groups[$main_uid]['posts'] += $writer['posts'];
            $groups[$main_uid]['charas'][] = [
                'uid'          => $writer['uid'],
                'username'     => $writer['username'],
                'usergroup'    => $writer['usergroup'],
                'displaygroup' => $writer['displaygroup'],
                'chars'        => $writer['chars'],
                'posts'        => $writer['posts'],
            ];
        }

        // Load the main account data.
        $mains = [];
        if (!empty($groups)) {
            $main_query = $db->simple_select(
                'users',
                'uid, username, usergroup, displaygroup',
                'uid IN (' . implode(',', array_map('intval', array_keys($groups))) . ')'
            );
            while ($main = $db->fetch_array($main_query)) {
                $mains[(int)$main['uid']] = $main;
            }
        }

        foreach ($groups as $main_uid => $group) {
            usort($group['charas'], 'postranking_compare_rows');
            if (isset($mains[$main_uid])) {
                $main = $mains[$main_uid];
                $name = (string)$main['username'];
                $usergroup = (int)$main['usergroup'];
                $displaygroup = (int)$main['displaygroup'];
            } else {
                // Main account is gone: show the strongest writing account instead.
                $name = $group['charas'][0]['username'];
                $usergroup = $group['charas'][0]['usergroup'];
                $displaygroup = $group['charas'][0]['displaygroup'];
                $main_uid = $group['charas'][0]['uid'];
            }
            $rows[] = [
                'uid'          => (int)$main_uid,
                'username'     => $name,
                'usergroup'    => $usergroup,
                'displaygroup' => $displaygroup,
                'chars'        => $group['chars'],
                'posts'        => $group['posts'],
                'charas'       => $group['charas'],
            ];
        }
    }

    // Remove empty rows, calculate the average, sort, assign competition ranks.
    $filtered = [];
    foreach ($rows as $row) {
        if ($row['chars'] <= 0) {
            continue;
        }
        $row['avg'] = $row['posts'] > 0 ? (int)round($row['chars'] / $row['posts']) : 0;
        $filtered[] = $row;
    }
    $rows = $filtered;
    usort($rows, 'postranking_compare_rows');

    $rank = 0;
    $previous = null;
    foreach ($rows as $index => $row) {
        if ($previous === null || $row['chars'] !== $previous) {
            $rank = $index + 1;
        }
        $rows[$index]['rank'] = $rank;
        $previous = $row['chars'];
    }

    // Own hook: other plugins may adjust the rows (by reference).
    $hook_args = ['ranking' => $ranking, 'rows' => &$rows];
    $plugins->run_hooks('postranking_rows', $hook_args);
    unset($hook_args);
    $rows = is_array($rows) ? array_values($rows) : [];

    return ['ranking' => $ranking, 'period' => $bounds, 'rows' => $rows];
}

/**
 * Sort callback: characters descending, then name ascending.
 *
 * @param array $a
 * @param array $b
 * @return int
 */
function postranking_compare_rows(array $a, array $b): int
{
    if ($a['chars'] !== $b['chars']) {
        return $b['chars'] <=> $a['chars'];
    }

    return strcasecmp((string)$a['username'], (string)$b['username']);
}

/**
 * Public API: rows of a ranking (raw, unescaped). No visibility check - callers check
 * postranking_user_can_view() themselves.
 *
 * @param int    $id     Ranking ID.
 * @param string $period Archive period or empty for the default.
 * @return array ranking, period, rows (ranking = null if the ID does not exist)
 */
function postranking_get_ranking(int $id, string $period = ''): array
{
    $ranking = postranking_db_get_ranking($id);
    if ($ranking === null) {
        return ['ranking' => null, 'period' => [], 'rows' => []];
    }

    return postranking_aggregate_ranking($ranking, $period);
}
