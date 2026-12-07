<?php
/**
 * CLI self test for Posting Ranking: character counting, periods, ranking CRUD,
 * visibility, aggregation (chara / player), self-healing and post hooks.
 *
 * Usage: php cli-selftest.php
 * Fixtures (users, threads, posts, rankings named SELFTEST) are removed afterwards.
 * Needs the plugin tables (install it first, see cli-plugin.php).
 */
if (PHP_SAPI !== 'cli') {
    die('CLI only.');
}

define('IN_MYBB', 1);

$root = __DIR__;
while (!file_exists($root . '/inc/init.php')) {
    $parent = dirname($root);
    if ($parent === $root) {
        fwrite(STDERR, "MyBB root not found.\n");
        exit(2);
    }
    $root = $parent;
}
chdir($root);
require_once './inc/init.php';
require_once MYBB_ROOT . 'inc/plugins/postranking.php';

// my_date() & co. need an account context that init.php does not provide.
if (!isset($mybb->user) || !is_array($mybb->user)) {
    $mybb->user = [];
}
$mybb->user += [
    'uid' => 0, 'usergroup' => 1, 'additionalgroups' => '', 'timezone' => $mybb->settings['timezoneoffset'] ?? 0,
    'dst' => 0, 'dateformat' => '', 'timeformat' => '',
];

$pass = 0;
$fail = 0;

/**
 * Compares expected and actual value strictly.
 */
function check(string $name, $expected, $actual): void
{
    global $pass, $fail;

    if ($expected === $actual) {
        ++$pass;
        echo "  ok   {$name}\n";
    } else {
        ++$fail;
        echo "  FAIL {$name}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true) . "\n";
    }
}

/**
 * Removes every fixture created by this test (safe to call repeatedly).
 */
function postranking_selftest_cleanup(): void
{
    global $db, $cache;

    $tids = [];
    $query = $db->simple_select('threads', 'tid', "subject LIKE 'SELFTEST%'");
    while ($row = $db->fetch_array($query)) {
        $tids[] = (int)$row['tid'];
    }
    if (!empty($tids)) {
        $pids = [];
        $query = $db->simple_select('posts', 'pid', 'tid IN (' . implode(',', $tids) . ')');
        while ($row = $db->fetch_array($query)) {
            $pids[] = (int)$row['pid'];
        }
        if (!empty($pids)) {
            $db->delete_query('postranking_chars', 'pid IN (' . implode(',', $pids) . ')');
            $db->delete_query('posts', 'pid IN (' . implode(',', $pids) . ')');
        }
        $db->delete_query('threads', 'tid IN (' . implode(',', $tids) . ')');
    }
    $db->delete_query('users', "username LIKE 'SELFTEST\\_%'");
    if ($db->affected_rows() > 0 && is_object($cache)) {
        // Fixture F sits in group 5 (awaiting activation). A deletion through UserDataHandler rebuilds
        // this cache while F still exists, so rebuild it again once the fixtures are gone.
        $cache->update_awaitingactivation();
    }
    $db->delete_query('postranking_rankings', "title LIKE 'SELFTEST%'");
    if ($db->table_exists('postranking_deleted')) {
        $db->delete_query('postranking_deleted', "username LIKE 'SELFTEST\\_%'");
    }
}

postranking_selftest_cleanup();
register_shutdown_function('postranking_selftest_cleanup');

if (!$db->table_exists('postranking_rankings') || !$db->table_exists('postranking_chars')) {
    echo "Plugin tables missing - run cli-plugin.php install first.\n";
    exit(2);
}

$mybb->settings['timezoneoffset'] = '1';
$mybb->settings['postranking_enabled'] = '1';

// ---------------------------------------------------------------------------------------------
echo "\n[counting]\n";

$c = postranking_count_chars('Hallo Welt');
check('plain text markup_ws', 10, $c['chars_markup_ws']);
check('plain text markup_nows', 9, $c['chars_markup_nows']);
check('plain text plain_ws', 10, $c['chars_plain_ws']);
check('plain text plain_nows', 9, $c['chars_plain_nows']);

$c = postranking_count_chars("\u{00C4}\u{00F6}\u{00FC} \u{1F600} \u{00DF}");
check('umlauts + emoji ws', 7, $c['chars_plain_ws']);
check('umlauts + emoji nows', 5, $c['chars_plain_nows']);

$c = postranking_count_chars('[b]Hallo[/b]');
check('[b]Hallo[/b] plain', 5, $c['chars_plain_ws']);
check('[b]Hallo[/b] markup', 12, $c['chars_markup_ws']);

check('custom mycode plain', 4, postranking_count_chars('[mytag=x]Text[/mytag]')['chars_plain_ws']);
check('div html plain', 4, postranking_count_chars('<div style="color: red;">Text</div>')['chars_plain_ws']);
check('style block plain', 4, postranking_count_chars('<style>.a{}</style>Text')['chars_plain_ws']);
check('script block plain', 4, postranking_count_chars('<script>alert(1)</script>Text')['chars_plain_ws']);
check('img url plain', 4, postranking_count_chars('[img]https://example.org/a.png[/img]Text')['chars_plain_ws']);
check('img with attrs plain', 4, postranking_count_chars('[img=100x100]https://example.org/a.png[/img]Text')['chars_plain_ws']);
check('url tag keeps text', 8, postranking_count_chars('[url=https://example.org]Beispiel[/url]')['chars_plain_ws']);
check('words: apostrophe and hyphen join, dash and ? do not', 6, postranking_count_words("Hallo Welt, geht's Jean-Luc? 42 \u{2013} ok"));
check('words: umlauts', 3, postranking_count_words("\u{00C4}rger \u{00FC}ber Stra\u{00DF}e"));
check('words in count_chars (markup removed)', 2, postranking_count_chars('[b]Hallo[/b] <i>Welt</i>')['words']);
check('words: punctuation only', 0, postranking_count_words(' ... '));
check('entity amp plain', 1, postranking_count_chars('&amp;')['chars_plain_ws']);

$c = postranking_count_chars("a b\nc\t d");
check('whitespace ws', 8, $c['chars_plain_ws']);
check('whitespace nows', 4, $c['chars_plain_nows']);
$c = postranking_count_chars('a&nbsp;b');
check('nbsp ws', 3, $c['chars_plain_ws']);
check('nbsp nows', 2, $c['chars_plain_nows']);

check('column plain ws', 'chars_plain_ws', postranking_count_column(['count_markup' => 0, 'count_whitespace' => 1]));
check('column plain nows', 'chars_plain_nows', postranking_count_column(['count_markup' => 0, 'count_whitespace' => 0]));
check('column markup ws', 'chars_markup_ws', postranking_count_column(['count_markup' => 1, 'count_whitespace' => 1]));
check('column markup nows', 'chars_markup_nows', postranking_count_column(['count_markup' => 1, 'count_whitespace' => 0]));

// ---------------------------------------------------------------------------------------------
echo "\n[period, offset +1]\n";

$b = postranking_period_bounds(['period_type' => 'year'], '2026');
check('year 2026 start', gmmktime(0, 0, 0, 1, 1, 2026) - 3600, $b['start']);
check('year 2026 end', gmmktime(0, 0, 0, 1, 1, 2027) - 3600 - 1, $b['end']);
check('year 2026 key', '2026', $b['key']);

$b = postranking_period_bounds(['period_type' => 'month'], '2028-02');
check('month 2028-02 start', gmmktime(0, 0, 0, 2, 1, 2028) - 3600, $b['start']);
check('month 2028-02 end (leap year)', gmmktime(0, 0, 0, 3, 1, 2028) - 3600 - 1, $b['end']);
check('month 2028-02 length 29 days', 29 * 86400, $b['end'] - $b['start'] + 1);
check('month 2028-02 key', '2028-02', $b['key']);

$b = postranking_period_bounds(['period_type' => 'month'], '2027-02');
check('month 2027-02 length 28 days', 28 * 86400, $b['end'] - $b['start'] + 1);

$b = postranking_period_bounds(['period_type' => 'month'], '2026-12');
check('month 2026-12 end rolls over', gmmktime(0, 0, 0, 1, 1, 2027) - 3600 - 1, $b['end']);

list($cur_year, $cur_month) = postranking_current_year_month();
check('invalid year period -> current year', sprintf('%04d', $cur_year), postranking_period_bounds(['period_type' => 'year'], 'abcd')['key']);
check('year type rejects month format', sprintf('%04d', $cur_year), postranking_period_bounds(['period_type' => 'year'], '2026-03')['key']);
check('invalid month 13 -> current month', sprintf('%04d-%02d', $cur_year, $cur_month), postranking_period_bounds(['period_type' => 'month'], '2026-13')['key']);
check('month type rejects year format', sprintf('%04d-%02d', $cur_year, $cur_month), postranking_period_bounds(['period_type' => 'month'], '2026')['key']);
check('injection attempt -> default', sprintf('%04d', $cur_year), postranking_period_bounds(['period_type' => 'year'], "2026' OR 1=1")['key']);
check('year 0000 rejected', sprintf('%04d', $cur_year), postranking_period_bounds(['period_type' => 'year'], '0000')['key']);

$b = postranking_period_bounds(['period_type' => 'all'], '2026');
check('all start null', null, $b['start']);
check('all end null', null, $b['end']);

$b = postranking_period_bounds(['period_type' => 'custom', 'period_start' => 1000, 'period_end' => 2000], '2026');
check('custom start', 1000, $b['start']);
check('custom end', 2000, $b['end']);

check('date to timestamp start', gmmktime(0, 0, 0, 3, 5, 2026) - 3600, postranking_date_to_timestamp(2026, 3, 5, false));
check('date to timestamp end', gmmktime(0, 0, 0, 3, 5, 2026) - 3600 + 86399, postranking_date_to_timestamp(2026, 3, 5, true));

check('options custom empty', [], postranking_period_options(['period_type' => 'custom', 'forums' => [1]]));
check('options all empty', [], postranking_period_options(['period_type' => 'all', 'forums' => [1]]));
$options = postranking_period_options(['period_type' => 'year', 'forums' => []]);
check('options year without forums = current year only', [['key' => sprintf('%04d', $cur_year), 'label' => (string)$cur_year]], $options);
$options = postranking_period_options(['period_type' => 'month', 'forums' => []]);
check('options month without forums = 1 entry', 1, count($options));

// ---------------------------------------------------------------------------------------------
echo "\n[rankings: CRUD + helpers]\n";

check('csv to ints', [1, -1, 5], postranking_csv_to_ints('1, -1,x,5,1,'));
check('ints to csv', '1,-1,5', postranking_ints_to_csv([1, '-1', 5, 'x', 1]));

$id = postranking_db_save_ranking([
    'title' => "SELFTEST O'Brien \"quoted\"", 'description' => 'desc', 'mode' => 'player', 'period_type' => 'month',
    'forums' => [3, 4], 'groups' => [-1], 'exclude_uids' => [7], 'count_markup' => 1, 'count_whitespace' => 0,
    'view_groups' => [2, 3], 'index_limit' => 5, 'active' => 1, 'disporder' => 9,
]);
check('save returns id', true, $id > 0);
$r = postranking_db_get_ranking($id);
check('get title roundtrip', "SELFTEST O'Brien \"quoted\"", $r['title']);
check('get forums', [3, 4], $r['forums']);
check('get groups', [-1], $r['groups']);
check('get exclude', [7], $r['exclude_uids']);
check('get mode', 'player', $r['mode']);
check('get flags', [1, 0, 5, 9], [$r['count_markup'], $r['count_whitespace'], $r['index_limit'], $r['disporder']]);
postranking_db_save_ranking(['title' => 'SELFTEST updated', 'mode' => 'bogus', 'period_type' => 'bogus', 'forums' => [3]], $id);
$r = postranking_db_get_ranking($id);
check('update title', 'SELFTEST updated', $r['title']);
check('invalid mode falls back', 'chara', $r['mode']);
check('invalid period type falls back', 'year', $r['period_type']);
check('missing id -> null', null, postranking_db_get_ranking(2147483000));

$mybb->user['usergroup'] = 1;
$mybb->user['additionalgroups'] = '';
check('view all (-1) as guest', true, postranking_user_can_view(['active' => 1, 'view_groups' => [-1]]));
check('view group 4 as group 1', false, postranking_user_can_view(['active' => 1, 'view_groups' => [4]]));
$mybb->user['additionalgroups'] = '3,4';
check('view group 4 via additional group', true, postranking_user_can_view(['active' => 1, 'view_groups' => [4]]));
check('inactive ranking not visible', false, postranking_user_can_view(['active' => 0, 'view_groups' => [-1]]));
check('empty view groups = nobody', false, postranking_user_can_view(['active' => 1, 'view_groups' => []]));
$mybb->settings['postranking_enabled'] = '0';
check('plugin disabled -> not visible', false, postranking_user_can_view(['active' => 1, 'view_groups' => [-1]]));
$mybb->settings['postranking_enabled'] = '1';
$mybb->user['additionalgroups'] = '';

postranking_db_delete_ranking($id);
check('delete ranking', null, postranking_db_get_ranking($id));

check('where: no forums = empty', '', postranking_build_where(['forums' => []], null, null));

// ---------------------------------------------------------------------------------------------
echo "\n[aggregation fixtures]\n";

$fid_in = 60001;      // selected forum
$fid_out = 60002;    // not selected
$t_in = gmmktime(12, 0, 0, 3, 10, 2026);      // inside the period (March 2026)
$t_old = gmmktime(12, 0, 0, 12, 20, 2025);    // before the period (2025)

$make_user = function (string $name, int $group, string $additional, int $as_uid) use ($db): int {
    return (int)$db->insert_query('users', [
        'username' => $db->escape_string($name), 'usergroup' => $group, 'additionalgroups' => $additional,
        'displaygroup' => 0, 'as_uid' => $as_uid, 'regdate' => TIME_NOW,
    ]);
};
$make_thread = function (int $fid, int $uid, int $visible, int $dateline) use ($db): int {
    return (int)$db->insert_query('threads', [
        'fid' => $fid, 'subject' => $db->escape_string('SELFTEST thread'), 'uid' => $uid,
        'username' => 'SELFTEST', 'dateline' => $dateline, 'visible' => $visible, 'lastpost' => $dateline,
    ]);
};
$make_post = function (int $tid, int $fid, int $uid, int $visible, int $dateline, string $message) use ($db): int {
    return (int)$db->insert_query('posts', [
        'tid' => $tid, 'fid' => $fid, 'uid' => $uid, 'username' => 'SELFTEST', 'dateline' => $dateline,
        'visible' => $visible, 'message' => $db->escape_string($message),
    ]);
};

$uid_a = $make_user('SELFTEST_A', 2, '', 0);    // main account
$uid_b = $make_user('SELFTEST_B', 2, '', $uid_a);
$uid_c = $make_user('SELFTEST_C', 2, '', $uid_a);
$uid_d = $make_user('SELFTEST_D', 2, '', 0);    // excluded
$uid_e = $make_user('SELFTEST_E', 7, '', 0);    // group not in filter
$uid_f = $make_user('SELFTEST_F', 5, '2', 0);   // matches via additional group
$uid_g = $make_user('SELFTEST_G', 2, '', 0);

$th_in = $make_thread($fid_in, $uid_a, 1, $t_in);
$th_out = $make_thread($fid_out, $uid_a, 1, $t_in);
$th_hidden = $make_thread($fid_in, $uid_a, 0, $t_in);

$p_a1 = $make_post($th_in, $fid_in, $uid_a, 1, $t_in, str_repeat('x', 100));
$p_a2 = $make_post($th_in, $fid_in, $uid_a, 1, $t_in + 60, str_repeat('x', 50));
$p_b1 = $make_post($th_in, $fid_in, $uid_b, 1, $t_in, str_repeat('x', 200));
$p_b2 = $make_post($th_in, $fid_in, $uid_b, 1, $t_old, str_repeat('x', 999));             // outside the period
$p_c1 = $make_post($th_out, $fid_out, $uid_c, 1, $t_in, str_repeat('x', 500));            // forum not selected
$p_c2 = $make_post($th_hidden, $fid_in, $uid_c, 1, $t_in, str_repeat('x', 700));          // thread invisible
$p_c3 = $make_post($th_in, $fid_in, $uid_c, -1, $t_in, str_repeat('x', 300));             // soft-deleted post
$p_d1 = $make_post($th_in, $fid_in, $uid_d, 1, $t_in, str_repeat('x', 1000));             // excluded account
$p_e1 = $make_post($th_in, $fid_in, $uid_e, 1, $t_in, str_repeat('x', 400));              // group not matching
$p_f1 = $make_post($th_in, $fid_in, $uid_f, 1, $t_in, str_repeat('x', 200));              // ties with B
$p_g1 = $make_post($th_in, $fid_in, $uid_g, 1, $t_in, '[b]' . str_repeat('x', 150) . '[/b]'); // 150 plain, 157 markup

$base = [
    'title' => 'SELFTEST ranking', 'description' => '', 'mode' => 'chara', 'period_type' => 'custom',
    'period_start' => postranking_date_to_timestamp(2026, 3, 1, false), 'period_end' => postranking_date_to_timestamp(2026, 3, 31, true),
    'forums' => [$fid_in], 'groups' => [2], 'exclude_uids' => [$uid_d], 'count_markup' => 0, 'count_whitespace' => 1,
    'view_groups' => [-1], 'index_limit' => 0, 'active' => 1, 'disporder' => 0,
];

/**
 * Flattens result rows to "rank:name:chars:posts" strings for easy comparison.
 */
function postranking_selftest_flat(array $result): array
{
    $flat = [];
    foreach ($result['rows'] as $row) {
        $flat[] = $row['rank'] . ':' . $row['username'] . ':' . $row['chars'] . ':' . $row['posts'];
    }

    return $flat;
}

echo "\n[aggregation: chara]\n";
$cache_before = (int)$db->fetch_field($db->simple_select('postranking_chars', 'COUNT(*) AS n', 'pid IN (' . $p_a1 . ',' . $p_g1 . ')'), 'n');
check('cache empty before first aggregation', 0, $cache_before);

$ranking = postranking_normalize_ranking($base);
$result = postranking_aggregate_ranking($ranking, '');
check('chara rows (ties share rank, name ASC)', [
    '1:SELFTEST_B:200:1', '1:SELFTEST_F:200:1', '3:SELFTEST_A:150:2', '3:SELFTEST_G:150:1',
], postranking_selftest_flat($result));
check('chara avg A', 75, $result['rows'][2]['avg']);
check('chara rows have no chara list', [], $result['rows'][0]['charas']);

$cached = (int)$db->fetch_field($db->simple_select('postranking_chars', 'COUNT(*) AS n', 'pid IN (' . $p_a1 . ',' . $p_g1 . ')'), 'n');
check('self-healing wrote cache rows', 2, $cached);

echo "\n[aggregation: player]\n";
$ranking_player = postranking_normalize_ranking(array_merge($base, ['mode' => 'player']));
$result = postranking_aggregate_ranking($ranking_player, '');
check('player rows', ['1:SELFTEST_A:350:3', '2:SELFTEST_F:200:1', '3:SELFTEST_G:150:1'], postranking_selftest_flat($result));
$charas = [];
foreach ($result['rows'][0]['charas'] as $chara) {
    $charas[] = $chara['username'] . ':' . $chara['chars'];
}
check('player charas sorted by chars', ['SELFTEST_B:200', 'SELFTEST_A:150'], $charas);
check('player main uid', $uid_a, $result['rows'][0]['uid']);

echo "\n[aggregation: counting options, groups, all groups, no forums]\n";
$result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['count_markup' => 1])), '');
check('markup column counts the tags (G = 157)', [
    '1:SELFTEST_B:200:1', '1:SELFTEST_F:200:1', '3:SELFTEST_G:157:1', '4:SELFTEST_A:150:2',
], postranking_selftest_flat($result));

$result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['groups' => [-1], 'exclude_uids' => []])), '');
$names = array_map(function ($row) { return $row['username']; }, $result['rows']);
sort($names);
check('all groups, no exclusion', ['SELFTEST_A', 'SELFTEST_B', 'SELFTEST_D', 'SELFTEST_E', 'SELFTEST_F', 'SELFTEST_G'], $names);

$result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['groups' => [7]])), '');
check('only group 7', ['1:SELFTEST_E:400:1'], postranking_selftest_flat($result));

$result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['groups' => []])), '');
check('empty group list matches nobody', [], postranking_selftest_flat($result));

$result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['forums' => []])), '');
check('no forums -> empty without query', [], $result['rows']);

echo "\n[aggregation: periods]\n";
$year_ranking = postranking_normalize_ranking(array_merge($base, ['period_type' => 'year']));
$result = postranking_aggregate_ranking($year_ranking, '2025');
check('year 2025 only the old B post', ['1:SELFTEST_B:999:1'], postranking_selftest_flat($result));
$result = postranking_aggregate_ranking($year_ranking, '2026');
check('year 2026 equals custom March', ['1:SELFTEST_B:200:1', '1:SELFTEST_F:200:1', '3:SELFTEST_A:150:2', '3:SELFTEST_G:150:1'], postranking_selftest_flat($result));
$month_ranking = postranking_normalize_ranking(array_merge($base, ['period_type' => 'month']));
$result = postranking_aggregate_ranking($month_ranking, '2026-02');
check('month 2026-02 empty', [], postranking_selftest_flat($result));
$result = postranking_aggregate_ranking($month_ranking, '2026-03');
check('month 2026-03 has entries', 4, count($result['rows']));
$all_ranking = postranking_normalize_ranking(array_merge($base, ['period_type' => 'all']));
$result = postranking_aggregate_ranking($all_ranking, '');
check('all time includes the old post', ['1:SELFTEST_B:1199:2', '2:SELFTEST_F:200:1', '3:SELFTEST_A:150:2', '3:SELFTEST_G:150:1'], postranking_selftest_flat($result));

$options = postranking_period_options($year_ranking);
check('archive years reach back to 2025', true, count($options) >= 2 && $options[count($options) - 1]['key'] === '2025');
$options = postranking_period_options($month_ranking);
check('archive months reach back to 2025-12', '2025-12', $options[count($options) - 1]['key']);

echo "\n[deleted characters]\n";
if (!$db->table_exists('postranking_deleted')) {
    check('table postranking_deleted present (reactivate the plugin)', true, false);
} else {
    // Posts of deleted accounts: uid = 0, the old name stays in posts.username.
    $make_named_post = function (int $uid, string $name, int $chars) use ($db, $th_in, $fid_in, $t_in): int {
        return (int)$db->insert_query('posts', [
            'tid' => $th_in, 'fid' => $fid_in, 'uid' => $uid, 'username' => $db->escape_string($name),
            'dateline' => $t_in, 'visible' => 1, 'message' => $db->escape_string(str_repeat('x', $chars)),
        ]);
    };
    $p_x1 = $make_named_post(0, 'SELFTEST_X', 300);   // auto entry, group 2, owned by A
    $p_y1 = $make_named_post(0, 'SELFTEST_Y', 120);   // manual entry without groups and owner
    $p_z1 = $make_named_post(0, 'SELFTEST_Z', 400);   // auto entry, group 7 (filtered by groups [2])
    $p_w1 = $make_named_post(0, 'SELFTEST_W', 80);    // no entry at all

    $id_x = postranking_db_save_deleted([
        'username' => 'SELFTEST_X', 'old_uid' => 2147483001, 'main_uid' => $uid_a, 'usergroup' => 2,
        'additionalgroups' => '', 'deleted_at' => TIME_NOW, 'source' => 'auto',
    ]);
    $id_y = postranking_db_save_deleted(['username' => 'SELFTEST_Y', 'source' => 'manual']);
    postranking_db_save_deleted([
        'username' => 'SELFTEST_Z', 'old_uid' => 2147483002, 'main_uid' => 0, 'usergroup' => 7, 'source' => 'auto',
    ]);
    check('save deleted returns ids', true, $id_x > 0 && $id_y > 0);
    check('get deleted by name (case-insensitive)', $id_x, postranking_db_get_deleted_by_name('selftest_x')['id'] ?? null);
    check('manual entry has no groups', 0, postranking_db_get_deleted($id_y)['usergroup']);

    $result = postranking_aggregate_ranking($ranking, '');
    check('chara: deleted X counted, manual Y always, Z filtered, W unmapped', [
        '1:SELFTEST_X:300:1', '2:SELFTEST_B:200:1', '2:SELFTEST_F:200:1', '4:SELFTEST_A:150:2',
        '4:SELFTEST_G:150:1', '6:SELFTEST_Y:120:1',
    ], postranking_selftest_flat($result));
    check('chara: deleted row flagged', true, $result['rows'][0]['deleted']);
    check('chara: deleted row has uid 0', 0, $result['rows'][0]['uid']);

    $result = postranking_aggregate_ranking($ranking_player, '');
    // Y has neither main account nor player name: its person row is "unknown user", Y is listed below.
    check('player: X grouped under A, Y on its own', [
        '1:SELFTEST_A:650:4', '2:SELFTEST_F:200:1', '3:SELFTEST_G:150:1',
        '4:' . postranking_unknown_user_label() . ':120:1',
    ], postranking_selftest_flat($result));
    $charas = [];
    foreach ($result['rows'][0]['charas'] as $chara) {
        $charas[] = $chara['username'] . ':' . $chara['chars'] . ':' . (!empty($chara['deleted']) ? 'deleted' : 'active');
    }
    check('player: charas of A incl. deleted X', ['SELFTEST_X:300:deleted', 'SELFTEST_B:200:active', 'SELFTEST_A:150:active'], $charas);
    check('player: owner-less deleted row flagged', true, $result['rows'][3]['deleted']);

    $result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['include_deleted' => 0])), '');
    check('include_deleted = 0 ignores deleted characters', [
        '1:SELFTEST_B:200:1', '1:SELFTEST_F:200:1', '3:SELFTEST_A:150:2', '3:SELFTEST_G:150:1',
    ], postranking_selftest_flat($result));

    $result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['groups' => [7]])), '');
    check('groups [7]: stored group of Z, manual Y always', [
        '1:SELFTEST_E:400:1', '1:SELFTEST_Z:400:1', '3:SELFTEST_Y:120:1',
    ], postranking_selftest_flat($result));

    $result = postranking_aggregate_ranking(postranking_normalize_ranking(array_merge($base, ['exclude_uids' => [$uid_d, 2147483001]])), '');
    check('exclusion list matches the old uid of X', false, in_array('1:SELFTEST_X:300:1', postranking_selftest_flat($result), true));

    $counts = postranking_count_deleted_posts();
    // Counts are keyed by entry id since a name can have several entries (post periods).
    check('post count per deleted entry', 1, $counts[$id_x] ?? null);

    $tmp_id = postranking_db_save_ranking($base);
    $unmapped = [];
    foreach (postranking_get_unmapped_names(1000) as $entry) {
        $unmapped[$entry['username']] = $entry['posts'];
    }
    postranking_db_delete_ranking($tmp_id);
    check('unmapped names list W', 1, $unmapped['SELFTEST_W'] ?? null);
    check('unmapped names skip mapped X', false, isset($unmapped['SELFTEST_X']));

    // Bulk add, restricted to fixture names so that real names of the board stay untouched.
    check('bulk add: only names without entry', 1, postranking_add_unmapped_names(['SELFTEST_W', 'SELFTEST_X', '']));
    $entry_w = postranking_db_get_deleted_by_name('SELFTEST_W');
    check('bulk add: entry without owner, player, groups and period', [0, '', 0, 0, 0, 'manual'], $entry_w === null ? null : [
        $entry_w['main_uid'], $entry_w['player_name'], $entry_w['usergroup'], $entry_w['post_from'], $entry_w['post_to'], $entry_w['source'],
    ]);
    check('bulk add: second run adds nothing', 0, postranking_add_unmapped_names(['SELFTEST_W']));
    // Later checks expect W without an entry.
    postranking_db_delete_deleted((int)($entry_w['id'] ?? 0));

    // Frontend: share bar with a hatched segment for the deleted character.
    $lang->load('postranking');
    $result = postranking_aggregate_ranking($ranking_player, '');
    $html = postranking_render_charas($result['rows'][0]);
    check('render: one segment per chara', 3, substr_count($html, 'class="postranking_bar_segment'));
    check('render: deleted segment marked', 1, substr_count($html, 'postranking_bar_segment_deleted'));
    check('render: three list items', 3, substr_count($html, '<li'));
    check('render: single own chara adds nothing', '', postranking_render_charas([
        'uid' => $uid_g, 'charas' => [['uid' => $uid_g, 'username' => 'SELFTEST_G', 'chars' => 1, 'posts' => 1, 'deleted' => false]],
    ]));

    // Capture hook: a real deletion through MyBB's UserDataHandler.
    require_once MYBB_ROOT . 'inc/datahandlers/user.php';
    $uid_h = $make_user('SELFTEST_H', 2, '4', $uid_a);
    $uid_i = $make_user('SELFTEST_I', 2, '', 0);       // no posts: not captured
    $p_h1 = $make_named_post($uid_h, 'SELFTEST_H', 90);
    // Only this plugin may react to the fixture deletion: other plugins (character archives, account
    // switchers, alerts, ...) would otherwise archive the fixtures or notify their main account.
    $saved_hooks = $plugins->hooks;
    $own_hook = [];
    foreach ((array)($saved_hooks['datahandler_user_delete_start'] ?? []) as $priority => $handlers) {
        if (isset($handlers['postranking_handle_user_delete'])) {
            $own_hook[$priority] = ['postranking_handle_user_delete' => $handlers['postranking_handle_user_delete']];
        }
    }
    $plugins->hooks = ['datahandler_user_delete_start' => $own_hook];
    $userhandler = new UserDataHandler('delete');
    $userhandler->delete_user([$uid_h, $uid_i], 0);
    $plugins->hooks = $saved_hooks;
    check('capture: own hook was registered', true, !empty($own_hook));
    update_stats(['numusers' => '+2']); // the fixtures never counted as members
    $entry = postranking_db_get_deleted_by_name('SELFTEST_H');
    check('capture: entry created on deletion', 'auto', $entry['source'] ?? null);
    check('capture: owner from as_uid', $uid_a, $entry['main_uid'] ?? null);
    check('capture: old uid + groups stored', [$uid_h, 2, '4'], [$entry['old_uid'] ?? 0, $entry['usergroup'] ?? 0, $entry['additionalgroups'] ?? '']);
    check('capture: account without posts skipped', null, postranking_db_get_deleted_by_name('SELFTEST_I'));
    check('capture: post now has uid 0', 0, (int)$db->fetch_field($db->simple_select('posts', 'uid', 'pid = ' . $p_h1), 'uid'));
    $result = postranking_aggregate_ranking($ranking_player, '');
    check('capture: deleted posts still count for A', '1:SELFTEST_A:740:5', postranking_selftest_flat($result)[0]);

    // Remove the deleted-character fixtures so the following checks see the original data.
    $pids = implode(',', [$p_x1, $p_y1, $p_z1, $p_w1, $p_h1]);
    $db->delete_query('postranking_chars', 'pid IN (' . $pids . ')');
    $db->delete_query('posts', 'pid IN (' . $pids . ')');
    $db->delete_query('postranking_deleted', "username LIKE 'SELFTEST\\_%'");
}

echo "\n[public API + hook]\n";
$id = postranking_db_save_ranking($base);
$api = postranking_get_ranking($id, '');
check('postranking_get_ranking rows', 4, count($api['rows']));
check('postranking_get_ranking unknown id', null, postranking_get_ranking(2147483000)['ranking']);

/**
 * Test hook handler: adds a marker field to every row.
 */
function postranking_selftest_rows_hook(&$args): void
{
    foreach ($args['rows'] as $i => $row) {
        $args['rows'][$i]['marker'] = 'hooked';
    }
}
echo "
[ranking summary]
";
$summary = postranking_summarize_rows([
    ['chars' => 300, 'posts' => 2, 'words' => 50, 'words_missing' => 0, 'charas' => []],
    ['chars' => 200, 'posts' => 3, 'words' => 40, 'words_missing' => 0, 'charas' => [['uid' => 1], ['uid' => 2]]],
]);
check('summary entries', 2, $summary['entries']);
check('summary charas (rows without charas count as one)', 3, $summary['charas']);
check('summary posts', 5, $summary['posts']);
check('summary chars', 500, $summary['chars']);
check('summary words', 90, $summary['words']);
check('summary words complete', true, $summary['words_complete']);
check('summary words incomplete when a post lacks its word count', false,
    postranking_summarize_rows([['chars' => 1, 'posts' => 1, 'words' => 0, 'words_missing' => 1]])['words_complete']);
check('summary of an empty ranking', 0, postranking_summarize_rows([])['entries']);
$api = postranking_get_ranking($id, '');
$api_summary = postranking_summarize_rows($api['rows']);
check('summary chars match the rows of the ranking', array_sum(array_column($api['rows'], 'chars')), $api_summary['chars']);
check('summary words healed for the ranking', true, $api_summary['words_complete']);

$plugins->add_hook('postranking_rows', 'postranking_selftest_rows_hook');
$api = postranking_get_ranking($id, '');
check('postranking_rows hook changes rows by reference', 'hooked', $api['rows'][0]['marker'] ?? null);
postranking_db_delete_ranking($id);

echo "\n[start page]\n";
$lang->load('postranking');
$card_ranking = postranking_normalize_ranking(array_merge($base, [
    'id' => 4242, 'title' => 'SELFTEST <b>Card</b>', 'mode' => 'player',
]));
$nav = postranking_render_nav([$card_ranking], 0);
$overview_pos = strpos($nav, 'postranking_tab_active"><a href="postranking.php">');
check('nav: overview tab first and active', true, $overview_pos !== false && $overview_pos < strpos($nav, 'postranking.php?id=4242'));
check('nav: ranking tab present, not active', 1, preg_match('#<li class="postranking_tab"><a href="postranking.php\?id=4242">#', $nav));
check('nav: ranking tab active on ranking page', 1, preg_match('#postranking_tab_active"><a href="postranking.php\?id=4242">#', postranking_render_nav([$card_ranking], 4242)));
check('format_text: empty stays empty', '', postranking_format_text("  \n"));
check('default intro renders its MyCode', true, strpos(postranking_format_text($lang->postranking_intro_default), 'mycode_i') !== false);

echo "\n[overall statistics]\n";
$mybb->settings['postranking_stats'] = '1';
$mybb->settings['postranking_stats_forums'] = (string)$fid_in;
check('stats forums from setting', [$fid_in], postranking_stats_forums());
$db->update_query('postranking_chars', ['words' => 'NULL'], 'pid = ' . $p_a1, '', true);
$stats = postranking_get_total_stats(true);
check('stats posts (visible posts in visible threads, all time)', 8, $stats['posts']);
check('stats chars (plain, with spaces)', 3099, $stats['chars']);
check('stats words (missing word count healed)', 8, $stats['words']);
check('stats writers (distinct names)', 1, $stats['writers']);
check('stats first post', $t_old, $stats['first']);
check('stats complete', true, $stats['complete']);
check('stats cached in datacache', 8, (int)($cache->read('postranking_stats')['data']['posts'] ?? 0));
$mybb->settings['postranking_stats_forums'] = '';
$expected_forums = [];
foreach (postranking_db_get_rankings(true) as $r) {
    foreach ($r['forums'] as $f) {
        $expected_forums[(int)$f] = (int)$f;
    }
}
ksort($expected_forums);
check('stats forums fall back to the ranking forums', array_values($expected_forums), postranking_stats_forums());
$mybb->settings['postranking_stats_forums'] = '-1';
check('stats forums: -1 = all forums', null, postranking_stats_forums());
$mybb->settings['postranking_stats_forums'] = (string)$fid_in;
$html = postranking_render_stats();
check('stats block shows the characters', true, strpos($html, '>' . my_number_format(3099) . '<') !== false);
check('stats block without novel line below two novels', true, strpos($html, 'postranking_stats_compare"></p>') !== false);
$mybb->settings['postranking_stats'] = '0';
check('stats block off by setting', '', postranking_render_stats());
$mybb->settings['postranking_stats'] = '1';
$mybb->settings['postranking_stats_since'] = '';
check('since: empty setting uses the first post', my_date($mybb->settings['dateformat'], $t_old), postranking_stats_since_label($t_old));
$mybb->settings['postranking_stats_since'] = '2009-08';
$since_label = postranking_stats_since_label($t_old);
check('since: YYYY-MM shows month and year', $lang->month_8 . ' 2009', $since_label);
$mybb->settings['postranking_stats_since'] = '2009-07-22';
check('since: YYYY-MM-DD shows the date', my_date($mybb->settings['dateformat'], gmmktime(12, 0, 0, 7, 22, 2009)), postranking_stats_since_label($t_old));
$mybb->settings['postranking_stats_since'] = '2009-13-01';
check('since: invalid date falls back to the first post', my_date($mybb->settings['dateformat'], $t_old), postranking_stats_since_label($t_old));
$mybb->settings['postranking_stats_since'] = '2009-08';
$since_label = postranking_stats_since_label($t_old);
check('since: fixed start in the stats block', true, strpos(postranking_render_stats(), '>' . $lang->month_8 . ' 2009<') !== false);
$mybb->settings['postranking_stats_since'] = '';
$mybb->settings['postranking_stats'] = '1';
$mybb->settings['postranking_stats_forums'] = '';
$db->delete_query('datacache', "title = 'postranking_stats'");

echo "\n[self-healing on edit]\n";
$db->update_query('posts', ['message' => $db->escape_string(str_repeat('x', 260))], 'pid = ' . $p_b1);
$result = postranking_aggregate_ranking($ranking, '');
check('edited post recalculated via msg_len', '1:SELFTEST_B:260:1', postranking_selftest_flat($result)[0]);
$db->update_query('posts', ['message' => $db->escape_string(str_repeat('x', 200))], 'pid = ' . $p_b1);

echo "\n[post hooks]\n";
$db->delete_query('postranking_chars', 'pid = ' . $p_a1);
$handler = new stdClass();
$handler->return_values = ['pid' => $p_a1];
postranking_handle_post_insert($handler);
check('insert hook creates cache row', 100, (int)$db->fetch_field($db->simple_select('postranking_chars', 'chars_plain_ws', 'pid = ' . $p_a1), 'chars_plain_ws'));

$db->update_query('posts', ['message' => $db->escape_string(str_repeat('y', 120))], 'pid = ' . $p_a1);
$handler = new stdClass();
$handler->data = ['pid' => $p_a1];
postranking_handle_post_update($handler);
check('update hook refreshes cache row', 120, (int)$db->fetch_field($db->simple_select('postranking_chars', 'chars_plain_ws', 'pid = ' . $p_a1), 'chars_plain_ws'));

$arguments = ['pids' => [$p_a1, $p_a2, 2147483000], 'tid' => $th_in];
postranking_handle_merge_posts($arguments);
check('merge hook keeps existing posts cached', 2, (int)$db->fetch_field($db->simple_select('postranking_chars', 'COUNT(*) AS n', 'pid IN (' . $p_a1 . ',' . $p_a2 . ')'), 'n'));
check('merge hook skips unknown pid', 0, (int)$db->fetch_field($db->simple_select('postranking_chars', 'COUNT(*) AS n', 'pid = 2147483000'), 'n'));

postranking_handle_delete_post($p_a1);
check('delete hook removes cache row', 0, (int)$db->fetch_field($db->simple_select('postranking_chars', 'COUNT(*) AS n', 'pid = ' . $p_a1), 'n'));

$handler = new stdClass();
postranking_handle_post_insert($handler);
postranking_handle_post_update($handler);
postranking_handle_merge_posts($handler);
postranking_handle_delete_post(0);
check('defensive handlers ignore missing data', true, true);

echo "\n[cache rebuild batches]\n";
$state = postranking_rebuild_batch($p_a1, 2);
check('rebuild batch returns progress', false, $state['done']);
check('rebuild batch processed 2', 2, $state['processed']);
check('rebuild batch next > start', true, $state['next'] > $p_a1);

postranking_selftest_cleanup();
check('fixtures removed (users)', 0, (int)$db->fetch_field($db->simple_select('users', 'COUNT(*) AS n', "username LIKE 'SELFTEST\\_%'"), 'n'));
check('fixtures removed (threads)', 0, (int)$db->fetch_field($db->simple_select('threads', 'COUNT(*) AS n', "subject LIKE 'SELFTEST%'"), 'n'));
check('awaiting-activation cache matches group 5', (int)$db->fetch_field($db->simple_select('users', 'COUNT(*) AS n', 'usergroup = 5'), 'n'), (int)($cache->read('awaitingactivation')['users'] ?? 0));
check('fixtures removed (rankings)', 0, (int)$db->fetch_field($db->simple_select('postranking_rankings', 'COUNT(*) AS n', "title LIKE 'SELFTEST%'"), 'n'));
if ($db->table_exists('postranking_deleted')) {
    check('fixtures removed (deleted characters)', 0, (int)$db->fetch_field($db->simple_select('postranking_deleted', 'COUNT(*) AS n', "username LIKE 'SELFTEST\\_%'"), 'n'));
}

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail === 0 ? 0 : 1);
