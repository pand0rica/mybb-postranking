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
        `usergroup`        INT(11) NOT NULL DEFAULT 0,
        `additionalgroups` VARCHAR(255) NOT NULL DEFAULT '',
        `deleted_at`       INT(11) NOT NULL DEFAULT 0,
        `source`           VARCHAR(10) NOT NULL DEFAULT 'manual',
        PRIMARY KEY (`id`),
        UNIQUE KEY `username` (`username`),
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
        'usergroup'        => (int)($row['usergroup'] ?? 0),
        'additionalgroups' => (string)($row['additionalgroups'] ?? ''),
        'deleted_at'       => (int)($row['deleted_at'] ?? 0),
        'source'           => (($row['source'] ?? '') === 'auto') ? 'auto' : 'manual',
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
 * @param string $username Exact (collation-insensitive) name.
 * @return array|null
 */
function postranking_db_get_deleted_by_name(string $username): ?array
{
    global $db;

    if (!postranking_has_deleted_table()) {
        return null;
    }
    $row = $db->fetch_array($db->simple_select(
        'postranking_deleted',
        '*',
        "username = '" . $db->escape_string($username) . "'"
    ));

    return is_array($row) ? postranking_normalize_deleted($row) : null;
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
    $query = $db->simple_select('postranking_deleted', '*', '', ['order_by' => 'username', 'order_dir' => 'ASC']);
    while ($row = $db->fetch_array($query)) {
        $list[] = postranking_normalize_deleted($row);
    }

    return $list;
}

/**
 * Inserts (id = 0) or updates an entry. Strings are escaped here.
 *
 * @param array $data username, old_uid, main_uid, usergroup, additionalgroups, deleted_at, source.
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
 * a known owner is kept when the account had no as_uid.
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

    $count = 0;
    while ($user = $db->fetch_array($query)) {
        $main_uid = (int)($user['as_uid'] ?? 0);
        $existing = postranking_db_get_deleted_by_name((string)$user['username']);
        if ($existing !== null && $main_uid === 0) {
            $main_uid = $existing['main_uid'];
        }

        postranking_db_save_deleted([
            'username'         => (string)$user['username'],
            'old_uid'          => (int)$user['uid'],
            'main_uid'         => $main_uid,
            'usergroup'        => (int)$user['usergroup'],
            'additionalgroups' => (string)$user['additionalgroups'],
            'deleted_at'       => TIME_NOW,
            'source'           => 'auto',
        ], $existing !== null ? $existing['id'] : 0);
        ++$count;
    }

    return $count;
}

/**
 * Number of posts (uid = 0, visible) per mapped name.
 *
 * @return array username (lower case) => post count
 */
function postranking_count_deleted_posts(): array
{
    global $db;

    $counts = [];
    if (!postranking_has_deleted_table()) {
        return $counts;
    }
    $query = $db->query(
        'SELECT d.username, COUNT(p.pid) AS posts
         FROM ' . TABLE_PREFIX . 'postranking_deleted d
         INNER JOIN ' . TABLE_PREFIX . 'posts p ON (p.username = d.username AND p.uid = 0 AND p.visible = 1)
         GROUP BY d.username'
    );
    while ($row = $db->fetch_array($query)) {
        $counts[my_strtolower((string)$row['username'])] = (int)$row['posts'];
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
         LEFT JOIN ' . TABLE_PREFIX . 'postranking_deleted d ON (d.username = p.username)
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
