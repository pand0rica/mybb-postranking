<?php
/**
 * CLI lifecycle helper for Posting Ranking (no ACP login needed).
 *
 * Usage: php cli-plugin.php install|uninstall|activate|deactivate|cycle|migrate|status
 *
 * Mirrors what the ACP plugin manager does: lifecycle functions plus the plugins datacache.
 * The script may live in <mybb-root>/tests/ or in a sub directory of it.
 */
if (PHP_SAPI !== 'cli') {
    die('CLI only.');
}

define('IN_MYBB', 1);

// Find the MyBB root (directory containing inc/init.php).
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

// activate()/deactivate() need the admin helpers.
if (!defined('MYBB_ADMIN_DIR')) {
    $admin_dir = isset($config['admin_dir']) ? $config['admin_dir'] : 'admin';
    define('MYBB_ADMIN_DIR', MYBB_ROOT . $admin_dir . '/');
}
require_once MYBB_ROOT . 'inc/plugins/postranking.php';

/**
 * Keeps the plugins datacache in sync like the ACP does.
 */
function postranking_cli_set_active(bool $active): void
{
    global $cache;

    $plugins_cache = $cache->read('plugins');
    if (!is_array($plugins_cache)) {
        $plugins_cache = [];
    }
    if (!isset($plugins_cache['active']) || !is_array($plugins_cache['active'])) {
        $plugins_cache['active'] = [];
    }
    if ($active) {
        $plugins_cache['active']['postranking'] = 'postranking';
    } else {
        unset($plugins_cache['active']['postranking']);
    }
    $cache->update('plugins', $plugins_cache);
}

/**
 * Prints all cleanup counters.
 */
function postranking_cli_status(): void
{
    global $db;

    $count = function (string $table, string $where) use ($db): string {
        if (!$db->table_exists($table)) {
            return 'MISSING';
        }
        return (string)(int)$db->fetch_field($db->simple_select($table, 'COUNT(*) AS n', $where), 'n');
    };

    $index_hits = 0;
    $query = $db->simple_select('templates', 'template', "title = 'index'");
    while ($tpl = $db->fetch_array($query)) {
        if (strpos((string)$tpl['template'], '{$postranking_index}') !== false) {
            ++$index_hits;
        }
    }

    $cache_data = $GLOBALS['cache']->read('plugins');
    $active = (is_array($cache_data) && isset($cache_data['active']['postranking'])) ? 'yes' : 'no';

    echo 'table postranking_rankings : ' . ($db->table_exists('postranking_rankings') ? 'present' : 'MISSING') . "\n";
    echo 'table postranking_chars    : ' . ($db->table_exists('postranking_chars') ? 'present' : 'MISSING') . "\n";
    echo 'table postranking_deleted  : ' . ($db->table_exists('postranking_deleted') ? 'present' : 'MISSING') . "\n";
    echo 'column words               : ' . (($db->table_exists('postranking_chars') && $db->field_exists('words', 'postranking_chars')) ? 'present' : 'MISSING') . "
";
    echo 'column include_deleted     : ' . (($db->table_exists('postranking_rankings') && $db->field_exists('include_deleted', 'postranking_rankings')) ? 'present' : 'MISSING') . "\n";
    echo 'settings                   : ' . $count('settings', "name LIKE 'postranking\\_%'") . "\n";
    echo 'settinggroups              : ' . $count('settinggroups', "name = 'postranking'") . "\n";
    echo 'templates                  : ' . $count('templates', "title LIKE 'postranking%'") . "\n";
    echo 'themestylesheets           : ' . $count('themestylesheets', "name = 'postranking.css'") . "\n";
    echo 'index templates w/ var     : ' . $index_hits . "\n";
    echo 'plugins cache active       : ' . $active . "\n";
}

$cmd = isset($argv[1]) ? $argv[1] : 'status';

if ($cmd === 'install') {
    if (!postranking_is_installed()) {
        postranking_install();
    }
    postranking_activate();
    postranking_cli_set_active(true);
    echo "installed + activated\n";
} elseif ($cmd === 'uninstall') {
    postranking_deactivate();
    if (postranking_is_installed()) {
        postranking_uninstall();
    }
    postranking_cli_set_active(false);
    echo "deactivated + uninstalled\n";
} elseif ($cmd === 'cycle') {
    // deactivate -> activate must keep individual setting values (settings belong to install/uninstall).
    $db->update_query('settings', ['value' => '77'], "name = 'postranking_perpage'");
    rebuild_settings();
    postranking_deactivate();
    postranking_activate();
    postranking_cli_set_active(true);
    $value = (string)$db->fetch_field($db->simple_select('settings', 'value', "name = 'postranking_perpage'"), 'value');
    echo 'setting kept after deactivate/activate: ' . ($value === '77' ? 'yes' : 'NO (' . $value . ')') . PHP_EOL;
    $db->update_query('settings', ['value' => '50'], "name = 'postranking_perpage'");
    rebuild_settings();
} elseif ($cmd === 'migrate') {
    // Simulates an older install: no include_deleted / words column, no deleted table.
    // The deleted table is only dropped when it is empty, so real mappings are never lost.
    if ($db->field_exists('include_deleted', 'postranking_rankings')) {
        $db->drop_column('postranking_rankings', 'include_deleted');
    }
    if ($db->field_exists('words', 'postranking_chars')) {
        $db->drop_column('postranking_chars', 'words');
    }
    $entries = $db->table_exists('postranking_deleted')
        ? (int)$db->fetch_field($db->simple_select('postranking_deleted', 'COUNT(*) AS n'), 'n')
        : 0;
    if ($entries === 0 && $db->table_exists('postranking_deleted')) {
        $db->drop_table('postranking_deleted');
    }
    echo 'before activate: column ' . ($db->field_exists('include_deleted', 'postranking_rankings') ? 'present' : 'missing')
        . ', table ' . ($db->table_exists('postranking_deleted') ? 'present (' . $entries . ' entries kept)' : 'missing') . PHP_EOL;
    postranking_activate();
    postranking_cli_set_active(true);
    echo "activated (migration ran)\n";
} elseif ($cmd === 'activate') {
    postranking_activate();
    postranking_cli_set_active(true);
    echo "activated\n";
} elseif ($cmd === 'deactivate') {
    postranking_deactivate();
    postranking_cli_set_active(false);
    echo "deactivated\n";
}

postranking_cli_status();
