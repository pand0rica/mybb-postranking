<?php
/**
 * Posting Ranking - deleted characters.
 *
 * When MyBB deletes an account without pruning its content, the posts stay with uid = 0 and keep
 * the old name in posts.username (UserDataHandler::delete_user()). This file keeps a mapping
 * "deleted name -> owning main account" so such posts can still be counted.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

/**
 * Charset and collation of posts.username. The deleted table must use exactly these, otherwise
 * MySQL refuses the JOIN on the name ("Illegal mix of collations"). The board default from
 * build_create_table_collation() is not enough: older tables often differ from it
 * (e.g. utf8mb4_0900_ai_ci columns vs. utf8mb4_general_ci default on MySQL 8).
 *
 * @return array{charset: string, collation: string}|null Null if unknown (non-MySQL or no access).
 */
function postranking_username_collation(): ?array
{
    global $db;

    if (strpos((string)$db->type, 'mysql') !== 0) {
        return null;
    }
    $row = $db->fetch_array($db->query("SHOW FULL COLUMNS FROM `" . TABLE_PREFIX . "posts` LIKE 'username'"));
    $collation = is_array($row) ? (string)($row['Collation'] ?? '') : '';
    if (!preg_match('/^([a-z0-9]+)_[a-z0-9_]+$/', $collation, $match)) {
        return null;
    }

    return ['charset' => $match[1], 'collation' => $collation];
}

/**
 * Creates the table for deleted characters if it is missing (install() and activate() migration)
 * and keeps its collation in line with posts.username, so the JOIN on the name always works.
 */
function postranking_create_deleted_table(): void
{
    global $db;

    $target = postranking_username_collation();

    if ($db->table_exists('postranking_deleted')) {
        if ($target === null) {
            return;
        }
        $row = $db->fetch_array($db->query("SHOW FULL COLUMNS FROM `" . TABLE_PREFIX . "postranking_deleted` LIKE 'username'"));
        if (is_array($row) && (string)($row['Collation'] ?? '') !== $target['collation']) {
            $db->write_query("ALTER TABLE `" . TABLE_PREFIX . "postranking_deleted`
                CONVERT TO CHARACTER SET " . $target['charset'] . " COLLATE " . $target['collation']);
        }

        return;
    }

    $table_collation = $target !== null
        ? ' CHARACTER SET ' . $target['charset'] . ' COLLATE ' . $target['collation']
        : $db->build_create_table_collation();

    $db->write_query("CREATE TABLE `" . TABLE_PREFIX . "postranking_deleted` (
        `id`               INT(11) NOT NULL AUTO_INCREMENT,
        `username`         VARCHAR(120) NOT NULL DEFAULT '',
        `old_uid`          INT(11) NOT NULL DEFAULT 0,
        `main_uid`         INT(11) NOT NULL DEFAULT 0,
        `player_name`      VARCHAR(120) NOT NULL DEFAULT '',
        `post_from`        INT(11) NOT NULL DEFAULT 0,
        `post_to`          INT(11) NOT NULL DEFAULT 0,
        `usergroup`        INT(11) NOT NULL DEFAULT 0,
        `additionalgroups` VARCHAR(255) NOT NULL DEFAULT '',
        `deleted_at`       INT(11) NOT NULL DEFAULT 0,
        `source`           VARCHAR(10) NOT NULL DEFAULT 'manual',
        PRIMARY KEY (`id`),
        UNIQUE KEY `username_period` (`username`, `post_from`),
        KEY `main_uid` (`main_uid`)
    ) ENGINE=InnoDB" . $table_collation . ";");
}

/**
 * Whether the deleted-characters table exists (cached per request; files may be updated
 * before the plugin is reactivated).
 *
 * @return bool
 */
function postranking_has_deleted_table(): bool
{
    global $db;
    static $has = null;

    if ($has === null) {
        $has = (bool)$db->table_exists('postranking_deleted');
    }

    return $has;
}

/**
 * Adds the player_name column to existing installations (activate() migration).
 */
function postranking_migrate_deleted_player_name(): void
{
    global $db;

    if ($db->table_exists('postranking_deleted') && !$db->field_exists('player_name', 'postranking_deleted')) {
        $db->write_query("ALTER TABLE `" . TABLE_PREFIX . "postranking_deleted`
            ADD COLUMN `player_name` VARCHAR(120) NOT NULL DEFAULT '' AFTER `main_uid`");
    }
}

/**
 * Adds the post period (post_from / post_to) to existing installations and replaces the unique
 * name index by name + period start (activate() migration). The same name can then have several
 * entries for different periods, e.g. a canon character played by different people over the years.
 */
function postranking_migrate_deleted_periods(): void
{
    global $db;

    if (!$db->table_exists('postranking_deleted')) {
        return;
    }
    if (!$db->field_exists('post_from', 'postranking_deleted')) {
        $db->write_query("ALTER TABLE `" . TABLE_PREFIX . "postranking_deleted`
            ADD COLUMN `post_from` INT(11) NOT NULL DEFAULT 0 AFTER `player_name`,
            ADD COLUMN `post_to` INT(11) NOT NULL DEFAULT 0 AFTER `post_from`");
    }
    if ($db->index_exists('postranking_deleted', 'username')) {
        $db->drop_index('postranking_deleted', 'username');
    }
    if (!$db->index_exists('postranking_deleted', 'username_period')) {
        $db->write_query("ALTER TABLE `" . TABLE_PREFIX . "postranking_deleted`
            ADD UNIQUE KEY `username_period` (`username`, `post_from`)");
    }
}

/**
 * Whether postranking_deleted has the post period columns (cached per request).
 *
 * @return bool
 */
function postranking_has_deleted_periods(): bool
{
    global $db;
    static $has = null;

    if ($has === null) {
        $has = postranking_has_deleted_table() && (bool)$db->field_exists('post_from', 'postranking_deleted');
    }

    return $has;
}

/**
 * JOIN condition between postranking_deleted (alias d) and posts (alias p): same name and the post
 * lies in the period of the entry (post_from inclusive, post_to exclusive, 0 = open).
 *
 * @return string SQL condition without parentheses.
 */
function postranking_deleted_join(): string
{
    $condition = 'd.username = p.username';
    if (postranking_has_deleted_periods()) {
        $condition .= ' AND p.dateline >= d.post_from AND (d.post_to = 0 OR p.dateline < d.post_to)';
    }

    return $condition;
}

/**
 * Whether postranking_deleted has the player_name column (cached per request; files may be
 * updated before the plugin is reactivated).
 *
 * @return bool
 */
function postranking_has_player_name_column(): bool
{
    global $db;
    static $has = null;

    if ($has === null) {
        $has = postranking_has_deleted_table() && (bool)$db->field_exists('player_name', 'postranking_deleted');
    }

    return $has;
}

/**
 * Profile field that holds the player name (setting postranking_player_field).
 *
 * @return int Field ID (fid), 0 if the setting is off or the field does not exist.
 */
function postranking_player_field(): int
{
    global $db, $mybb;
    static $fid = null;

    if ($fid === null) {
        $fid = (int)($mybb->settings['postranking_player_field'] ?? 0);
        if ($fid > 0 && !$db->field_exists('fid' . $fid, 'userfields')) {
            $fid = 0;
        }
    }

    return $fid;
}

/**
 * Player names from the profile field of the given accounts.
 *
 * @param array $uids User IDs.
 * @return array uid => player name (only non-empty values)
 */
function postranking_get_player_names(array $uids): array
{
    global $db;

    $names = [];
    $fid = postranking_player_field();
    $clean = [];
    foreach ($uids as $uid) {
        if ((int)$uid > 0) {
            $clean[(int)$uid] = (int)$uid;
        }
    }
    if ($fid === 0 || empty($clean)) {
        return $names;
    }

    $query = $db->simple_select('userfields', 'ufid, fid' . $fid . ' AS player', 'ufid IN (' . implode(',', $clean) . ')');
    while ($row = $db->fetch_array($query)) {
        $name = trim((string)$row['player']);
        if ($name !== '') {
            $names[(int)$row['ufid']] = my_substr($name, 0, 120);
        }
    }

    return $names;
}

/**
 * @param array $row Raw row.
 * @return array Typed row.
 */
function postranking_normalize_deleted(array $row): array
{
    return [
        'id'               => (int)($row['id'] ?? 0),
        'username'         => (string)($row['username'] ?? ''),
        'old_uid'          => (int)($row['old_uid'] ?? 0),
        'main_uid'         => (int)($row['main_uid'] ?? 0),
        'player_name'      => trim((string)($row['player_name'] ?? '')),
        'post_from'        => (int)($row['post_from'] ?? 0),
        'post_to'          => (int)($row['post_to'] ?? 0),
        'usergroup'        => (int)($row['usergroup'] ?? 0),
        'additionalgroups' => (string)($row['additionalgroups'] ?? ''),
        'deleted_at'       => (int)($row['deleted_at'] ?? 0),
        'source'           => in_array(($row['source'] ?? ''), ['auto', 'tool'], true) ? (string)$row['source'] : 'manual',
    ];
}

/**
 * @param int $id Entry ID.
 * @return array|null
 */
function postranking_db_get_deleted(int $id): ?array
{
    global $db;

    if (!postranking_has_deleted_table()) {
        return null;
    }
    $row = $db->fetch_array($db->simple_select('postranking_deleted', '*', 'id = ' . (int)$id));

    return is_array($row) ? postranking_normalize_deleted($row) : null;
}

/**
 * Entry of a name for the current period (the open one, post_to = 0), else the latest one.
 *
 * @param string $username Exact (collation-insensitive) name.
 * @return array|null
 */
function postranking_db_get_deleted_by_name(string $username): ?array
{
    $entries = postranking_db_get_deleted_entries_by_name($username);

    return empty($entries) ? null : $entries[count($entries) - 1];
}

/**
 * All entries of a name, oldest period first (the open period last).
 *
 * @param string $username Exact (collation-insensitive) name.
 * @return array
 */
function postranking_db_get_deleted_entries_by_name(string $username): array
{
    global $db;

    $entries = [];
    if (!postranking_has_deleted_table()) {
        return $entries;
    }
    $order = postranking_has_deleted_periods() ? 'post_from' : 'id';
    $query = $db->simple_select(
        'postranking_deleted',
        '*',
        "username = '" . $db->escape_string($username) . "'",
        ['order_by' => $order, 'order_dir' => 'ASC']
    );
    while ($row = $db->fetch_array($query)) {
        $entries[] = postranking_normalize_deleted($row);
    }
    // The open period (post_to = 0) is the current one.
    usort($entries, function (array $a, array $b): int {
        return [$a['post_to'] === 0 ? 1 : 0, $a['post_from']] <=> [$b['post_to'] === 0 ? 1 : 0, $b['post_from']];
    });

    return $entries;
}

/**
 * All entries ordered by name.
 *
 * @return array
 */
function postranking_db_get_deleted_list(): array
{
    global $db;

    $list = [];
    if (!postranking_has_deleted_table()) {
        return $list;
    }
    $order = postranking_has_deleted_periods() ? 'username ASC, post_from' : 'username';
    $query = $db->simple_select('postranking_deleted', '*', '', ['order_by' => $order, 'order_dir' => 'ASC']);
    while ($row = $db->fetch_array($query)) {
        $list[] = postranking_normalize_deleted($row);
    }

    return $list;
}

/**
 * Inserts (id = 0) or updates an entry. Strings are escaped here.
 *
 * @param array $data username, old_uid, main_uid, player_name, post_from, post_to, usergroup,
 *                    additionalgroups, deleted_at, source.
 * @param int   $id   0 = insert.
 * @return int Entry ID.
 */
function postranking_db_save_deleted(array $data, int $id = 0): int
{
    global $db;

    $entry = postranking_normalize_deleted($data);
    $row = [
        'username'         => $db->escape_string(my_substr($entry['username'], 0, 120)),
        'old_uid'          => max(0, $entry['old_uid']),
        'main_uid'         => max(0, $entry['main_uid']),
        'usergroup'        => max(0, $entry['usergroup']),
        'additionalgroups' => $db->escape_string(postranking_ints_to_csv(postranking_csv_to_ints($entry['additionalgroups']))),
        'deleted_at'       => max(0, $entry['deleted_at']),
        'source'           => $db->escape_string($entry['source']),
    ];
    if (postranking_has_player_name_column()) {
        $row['player_name'] = $db->escape_string(my_substr($entry['player_name'], 0, 120));
    }
    if (postranking_has_deleted_periods()) {
        $row['post_from'] = max(0, $entry['post_from']);
        $row['post_to'] = max(0, $entry['post_to']);
    }

    if ($id > 0) {
        $db->update_query('postranking_deleted', $row, 'id = ' . (int)$id);

        return $id;
    }

    return (int)$db->insert_query('postranking_deleted', $row);
}

/**
 * @param int $id Entry ID.
 */
function postranking_db_delete_deleted(int $id): void
{
    global $db;

    if (postranking_has_deleted_table()) {
        $db->delete_query('postranking_deleted', 'id = ' . (int)$id);
    }
}

/**
 * Remembers accounts that are about to be deleted and have at least one post
 * (hook datahandler_user_delete_start). Existing entries with the same name are updated;
 * a known owner and player name are kept when the account does not provide new ones.
 *
 * The player name comes from the profile field set in postranking_player_field, read from the
 * main account (as_uid) or, without one, from the account itself. When a main account is deleted,
 * entries of its earlier deleted characters without a player name get its player name, so the
 * person can still be named once the main account is gone.
 *
 * @param array $uids User IDs about to be deleted.
 * @return int Number of captured accounts.
 */
function postranking_capture_deleted_users(array $uids): int
{
    global $db;

    if (!postranking_has_deleted_table()) {
        return 0;
    }

    $clean = [];
    foreach ($uids as $uid) {
        if ((int)$uid > 0) {
            $clean[(int)$uid] = (int)$uid;
        }
    }
    if (empty($clean)) {
        return 0;
    }

    $as_uid = postranking_has_as_uid() ? ', u.as_uid' : '';
    $query = $db->query(
        'SELECT u.uid, u.username, u.usergroup, u.additionalgroups' . $as_uid . '
         FROM ' . TABLE_PREFIX . 'users u
         WHERE u.uid IN (' . implode(',', $clean) . ')
           AND EXISTS (SELECT 1 FROM ' . TABLE_PREFIX . 'posts p WHERE p.uid = u.uid)'
    );
    $users = [];
    $player_uids = $clean;
    while ($user = $db->fetch_array($query)) {
        $users[] = $user;
        if ((int)($user['as_uid'] ?? 0) > 0) {
            $player_uids[(int)$user['as_uid']] = (int)$user['as_uid'];
        }
    }
    // Read before anything is deleted: main accounts of the same batch still exist here.
    $player_names = postranking_get_player_names($player_uids);

    $count = 0;
    foreach ($users as $user) {
        $uid = (int)$user['uid'];
        $main_uid = (int)($user['as_uid'] ?? 0);
        // Main account first, the account's own field as fallback.
        $player_name = $player_names[$main_uid] ?? ($player_names[$uid] ?? '');
        $existing = postranking_db_get_deleted_by_name((string)$user['username']);
        $post_from = 0;
        $target_id = 0;
        if ($existing !== null) {
            // First post of this account: earlier posts under the same name belong to someone else.
            $first = (int)$db->fetch_field(
                $db->simple_select('posts', 'MIN(dateline) AS first', 'uid = ' . $uid),
                'first'
            );
            $same_account = $existing['old_uid'] === $uid;
            if (!$same_account && postranking_has_deleted_periods() && $first > $existing['post_from']
                && ($existing['post_to'] === 0 || $existing['post_to'] > $first)) {
                // Another account had this name before: close its period, open a new one.
                $db->update_query('postranking_deleted', ['post_to' => $first], 'id = ' . $existing['id']);
                $post_from = $first;
            } else {
                // Same account (or no earlier posts): update the entry, keep what this one does not know.
                $target_id = $existing['id'];
                $post_from = $existing['post_from'];
                if ($main_uid === 0) {
                    $main_uid = $existing['main_uid'];
                }
                if ($player_name === '') {
                    $player_name = $existing['player_name'];
                }
            }
        }

        postranking_db_save_deleted([
            'username'         => (string)$user['username'],
            'old_uid'          => $uid,
            'main_uid'         => $main_uid,
            'player_name'      => $player_name,
            'post_from'        => $post_from,
            'post_to'          => 0,
            'usergroup'        => (int)$user['usergroup'],
            'additionalgroups' => (string)$user['additionalgroups'],
            'deleted_at'       => TIME_NOW,
            'source'           => 'auto',
        ], $target_id);
        ++$count;
    }

    // Earlier deleted characters of main accounts deleted now keep the person's name.
    if (postranking_has_player_name_column()) {
        foreach ($clean as $uid) {
            if (!isset($player_names[$uid])) {
                continue;
            }
            $db->update_query(
                'postranking_deleted',
                ['player_name' => $db->escape_string($player_names[$uid])],
                'main_uid = ' . $uid . " AND player_name = ''"
            );
        }
    }

    return $count;
}

/**
 * Number of posts (uid = 0, visible) per entry (within its period).
 *
 * @return array entry ID => post count
 */
function postranking_count_deleted_posts(): array
{
    global $db;

    $counts = [];
    if (!postranking_has_deleted_table()) {
        return $counts;
    }
    $query = $db->query(
        'SELECT d.id, COUNT(p.pid) AS posts
         FROM ' . TABLE_PREFIX . 'postranking_deleted d
         INNER JOIN ' . TABLE_PREFIX . 'posts p ON (' . postranking_deleted_join() . ' AND p.uid = 0 AND p.visible = 1)
         GROUP BY d.id'
    );
    while ($row = $db->fetch_array($query)) {
        $counts[(int)$row['id']] = (int)$row['posts'];
    }

    return $counts;
}

/**
 * Names of posts from deleted accounts (uid = 0) that are not mapped yet, restricted to the
 * forums used by any ranking (all forums if there is no ranking).
 *
 * @param int $limit Maximum number of names.
 * @return array List of username, posts, lastpost
 */
function postranking_get_unmapped_names(int $limit = 100): array
{
    global $db;

    $names = [];
    if (!postranking_has_deleted_table()) {
        return $names;
    }

    $forums = [];
    foreach (postranking_db_get_rankings(false) as $ranking) {
        foreach ($ranking['forums'] as $fid) {
            if ((int)$fid > 0) {
                $forums[(int)$fid] = (int)$fid;
            }
        }
    }
    $forum_condition = !empty($forums) ? ' AND p.fid IN (' . implode(',', $forums) . ')' : '';

    $query = $db->query(
        'SELECT p.username, COUNT(p.pid) AS posts, MAX(p.dateline) AS lastpost
         FROM ' . TABLE_PREFIX . 'posts p
         LEFT JOIN ' . TABLE_PREFIX . 'postranking_deleted d ON (' . postranking_deleted_join() . ')
         WHERE p.uid = 0 AND p.visible = 1 AND p.username <> \'\' AND d.id IS NULL' . $forum_condition . '
         GROUP BY p.username
         ORDER BY posts DESC, p.username ASC
         LIMIT ' . max(1, (int)$limit)
    );
    while ($row = $db->fetch_array($query)) {
        $names[] = [
            'username' => (string)$row['username'],
            'posts'    => (int)$row['posts'],
            'lastpost' => (int)$row['lastpost'],
        ];
    }

    return $names;
}

/**
 * Unmapped names that can be added in one go. Names that already have an entry (limited to a post
 * period that does not cover all their posts) are left out: a second entry without a period would
 * overlap it and count posts twice.
 *
 * @return array names (list of user names), skipped (number of names left out)
 */
function postranking_get_bulk_names(): array
{
    $names = [];
    $skipped = 0;
    foreach (postranking_get_unmapped_names(100000) as $item) {
        if (empty(postranking_db_get_deleted_entries_by_name($item['username']))) {
            $names[] = $item['username'];
        } else {
            ++$skipped;
        }
    }

    return ['names' => $names, 'skipped' => $skipped];
}

/**
 * Adds one entry without main account, player name and post period per name, like entries added by
 * hand. Names that already have an entry are ignored.
 *
 * @param array $names User names as stored in posts.username.
 * @return int Number of added entries.
 */
function postranking_add_unmapped_names(array $names): int
{
    if (!postranking_has_deleted_table()) {
        return 0;
    }

    $added = 0;
    foreach ($names as $name) {
        $name = (string)$name;
        if ($name === '' || !empty(postranking_db_get_deleted_entries_by_name($name))) {
            continue;
        }
        postranking_db_save_deleted(['username' => $name, 'deleted_at' => TIME_NOW, 'source' => 'manual']);
        ++$added;
    }

    return $added;
}
