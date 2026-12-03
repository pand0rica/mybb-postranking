<?php
/**
 * Posting Ranking (postranking)
 *
 * Ranglisten ueber die Zeichenzahl sichtbarer Beitraege in ausgewaehlten Foren.
 * Main plugin file: info, lifecycle and hook registration. The logic lives in
 * inc/plugins/postranking/core/*.php.
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

if (!defined('POSTRANKING_VERSION')) {
    define('POSTRANKING_VERSION', '1.0.0');
}

require_once MYBB_ROOT . 'inc/plugins/postranking/core/counter.php';
require_once MYBB_ROOT . 'inc/plugins/postranking/core/period.php';
require_once MYBB_ROOT . 'inc/plugins/postranking/core/ranking.php';
require_once MYBB_ROOT . 'inc/plugins/postranking/core/deleted.php';
require_once MYBB_ROOT . 'inc/plugins/postranking/core/stats.php';
require_once MYBB_ROOT . 'inc/plugins/postranking/core/hooks.php';

// Post hooks run in the frontend and in the ACP (the ACP can edit posts as well).
$plugins->add_hook('datahandler_post_insert_post_end', 'postranking_handle_post_insert');
$plugins->add_hook('datahandler_post_insert_thread_end', 'postranking_handle_post_insert');
$plugins->add_hook('datahandler_post_insert_merge', 'postranking_handle_post_insert');
$plugins->add_hook('datahandler_post_update_end', 'postranking_handle_post_update');
$plugins->add_hook('class_moderation_merge_posts', 'postranking_handle_merge_posts');
$plugins->add_hook('class_moderation_delete_post', 'postranking_handle_delete_post');
// Covers every deletion path (ACP single/bulk, merge, frontend); runs before the posts get uid = 0.
$plugins->add_hook('datahandler_user_delete_start', 'postranking_handle_user_delete');

if (defined('IN_ADMINCP')) {
    $plugins->add_hook('admin_tools_menu', 'postranking_admin_menu');
    $plugins->add_hook('admin_tools_action_handler', 'postranking_admin_action_handler');
    $plugins->add_hook('admin_tools_permissions', 'postranking_admin_permissions');
    // Loads the admin language file so the translated setting titles are used.
    $plugins->add_hook('admin_config_settings_begin', 'postranking_admin_load_lang');
} else {
    $plugins->add_hook('global_intermediate', 'postranking_handle_header');
    $plugins->add_hook('index_end', 'postranking_handle_index');

    // The plugin file runs inside a method scope, so $templatelist must be reached via $GLOBALS.
    if (isset($GLOBALS['templatelist']) && is_string($GLOBALS['templatelist'])) {
        $GLOBALS['templatelist'] .= ',postranking_header_link';
        if (defined('THIS_SCRIPT') && THIS_SCRIPT === 'index.php') {
            $GLOBALS['templatelist'] .= ',postranking_index,postranking_index_box,postranking_index_row,postranking_deleted_badge';
        }
    }
}

/**
 * Plugin information for the ACP plugin list.
 *
 * @return array
 */
function postranking_info(): array
{
    return [
        'name'          => 'Posting Ranking',
        'description'   => 'Rankings of how many characters accounts wrote in selected forums, per character or per person.',
        'website'       => 'https://github.com/pand0rica/mybb-postranking',
        'author'        => 'pand0rica',
        'authorsite'    => 'https://github.com/pand0rica',
        'version'       => '1.0.0',
        'guid'          => '',
        'codename'      => 'postranking',
        'compatibility' => '18*',
    ];
}

/**
 * Creates tables and settings (user data, removed again in uninstall()).
 */
function postranking_install(): void
{
    global $db;

    $db->query("CREATE TABLE IF NOT EXISTS `" . TABLE_PREFIX . "postranking_rankings` (
        `id`               INT(11) NOT NULL AUTO_INCREMENT,
        `title`            VARCHAR(255) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
        `description`      TEXT COLLATE utf8_unicode_ci,
        `mode`             VARCHAR(10) COLLATE utf8_unicode_ci NOT NULL DEFAULT 'chara',
        `period_type`      VARCHAR(10) COLLATE utf8_unicode_ci NOT NULL DEFAULT 'year',
        `period_start`     INT(11) NOT NULL DEFAULT 0,
        `period_end`       INT(11) NOT NULL DEFAULT 0,
        `forums`           TEXT COLLATE utf8_unicode_ci,
        `groups`           TEXT COLLATE utf8_unicode_ci,
        `exclude_uids`     TEXT COLLATE utf8_unicode_ci,
        `count_markup`     TINYINT(1) NOT NULL DEFAULT 0,
        `count_whitespace` TINYINT(1) NOT NULL DEFAULT 1,
        `include_deleted`  TINYINT(1) NOT NULL DEFAULT 1,
        `view_groups`      TEXT COLLATE utf8_unicode_ci,
        `index_limit`      INT(11) NOT NULL DEFAULT 0,
        `active`           TINYINT(1) NOT NULL DEFAULT 1,
        `disporder`        INT(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

    $db->query("CREATE TABLE IF NOT EXISTS `" . TABLE_PREFIX . "postranking_chars` (
        `pid`               INT(11) NOT NULL,
        `msg_len`           INT(11) NOT NULL DEFAULT 0,
        `chars_markup_ws`   INT(10) UNSIGNED NOT NULL DEFAULT 0,
        `chars_markup_nows` INT(10) UNSIGNED NOT NULL DEFAULT 0,
        `chars_plain_ws`    INT(10) UNSIGNED NOT NULL DEFAULT 0,
        `chars_plain_nows`  INT(10) UNSIGNED NOT NULL DEFAULT 0,
        `words`             INT(10) UNSIGNED NULL DEFAULT NULL,
        PRIMARY KEY (`pid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;");

    postranking_create_deleted_table();

    postranking_install_settings();
    rebuild_settings();
}

/**
 * Idempotent schema migration for installations of an earlier development state
 * (called from activate()).
 */
function postranking_migrate(): void
{
    global $db;

    if (!$db->field_exists('include_deleted', 'postranking_rankings')) {
        $db->write_query('ALTER TABLE `' . TABLE_PREFIX . 'postranking_rankings`
            ADD COLUMN `include_deleted` TINYINT(1) NOT NULL DEFAULT 1 AFTER `count_whitespace`');
    }
    postranking_create_deleted_table();
    postranking_migrate_deleted_player_name();
    postranking_migrate_deleted_periods();

    // Word count for the overall statistics. NULL = not counted yet; filled step by step by the
    // statistics and completely by the ACP cache rebuild.
    if (!$db->field_exists('words', 'postranking_chars')) {
        $db->write_query('ALTER TABLE `' . TABLE_PREFIX . 'postranking_chars`
            ADD COLUMN `words` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `chars_plain_nows`');
    }
}

/**
 * @return bool
 */
function postranking_is_installed(): bool
{
    global $db;

    return $db->table_exists('postranking_rankings');
}

/**
 * Removes tables, settings and the setting group.
 */
function postranking_uninstall(): void
{
    global $db;

    $db->drop_table('postranking_deleted');
    $db->drop_table('postranking_chars');
    $db->drop_table('postranking_rankings');

    $db->delete_query('settings', "name LIKE 'postranking\\_%'");
    $db->delete_query('settinggroups', "name = 'postranking'");
    $db->delete_query('datacache', "title IN ('postranking_stats', 'postranking_index')");
    rebuild_settings();
}

/**
 * Idempotent: creates the setting group and missing settings, never touches existing values.
 */
function postranking_install_settings(): void
{
    global $db;

    $existing = $db->fetch_array($db->simple_select('settinggroups', 'gid', "name = 'postranking'"));
    if (is_array($existing)) {
        $gid = (int)$existing['gid'];
    } else {
        $gid = (int)$db->insert_query('settinggroups', [
            'name'        => 'postranking',
            'title'       => 'Posting Ranking',
            'description' => 'Settings for the Posting Ranking plugin.',
            'disporder'   => 50,
            'isdefault'   => 0,
        ]);
    }

    $settings = [
        [
            'name'        => 'postranking_enabled',
            'title'       => 'Enable Posting Ranking',
            'description' => 'Enables the ranking page, the header link and the index widgets.',
            'optionscode' => 'yesno',
            'value'       => '1',
            'disporder'   => 1,
        ],
        [
            'name'        => 'postranking_perpage',
            'title'       => 'Entries per page',
            'description' => 'Number of entries per page on the ranking page. 0 shows all entries.',
            'optionscode' => 'numeric',
            'value'       => '50',
            'disporder'   => 2,
        ],
        [
            'name'        => 'postranking_intro',
            'title'       => 'Text on the start page',
            'description' => 'Explanation shown on the start page (postranking.php). MyCode is allowed, HTML is not. Leave empty to show the built-in explanation.',
            'optionscode' => 'textarea',
            'value'       => '',
            'disporder'   => 3,
        ],
        [
            'name'        => 'postranking_stats',
            'title'       => 'Show overall statistics',
            'description' => 'Shows posts, characters and words written together since the first post on the start page.',
            'optionscode' => 'yesno',
            'value'       => '1',
            'disporder'   => 4,
        ],
        [
            'name'        => 'postranking_stats_forums',
            'title'       => 'Forums of the overall statistics',
            'description' => 'Forums whose posts count for the overall statistics. Select none to use the forums of all active rankings.',
            'optionscode' => 'forumselect',
            'value'       => '',
            'disporder'   => 5,
        ],
        [
            'name'        => 'postranking_stats_since',
            'title'       => 'Fixed forum start',
            'description' => 'Date shown as "Together since" in the overall statistics, as YYYY-MM-DD or YYYY-MM (shows only month and year). Leave empty to use the date of the first post in the statistics forums.',
            'optionscode' => 'text',
            'value'       => '',
            'disporder'   => 6,
        ],
        [
            'name'        => 'postranking_player_field',
            'title'       => 'Profile field for the player name',
            'description' => 'ID of the profile field that holds the name of the person behind the accounts (e.g. 5 for fid5). When an account is deleted, the player name of its main account is stored, so rankings per person can still name the person once every account is gone. 0 turns this off.',
            'optionscode' => 'numeric',
            'value'       => '0',
            'disporder'   => 7,
        ],
    ];

    foreach ($settings as $setting) {
        $check = $db->fetch_array($db->simple_select(
            'settings',
            'sid',
            "name = '" . $db->escape_string($setting['name']) . "'"
        ));
        if (is_array($check)) {
            continue;
        }
        $setting['gid'] = $gid;
        $db->insert_query('settings', [
            'name'        => $db->escape_string($setting['name']),
            'title'       => $db->escape_string($setting['title']),
            'description' => $db->escape_string($setting['description']),
            'optionscode' => $db->escape_string($setting['optionscode']),
            'value'       => $db->escape_string($setting['value']),
            'disporder'   => (int)$setting['disporder'],
            'gid'         => $gid,
        ]);
    }
}

/**
 * Loads templates and stylesheet, injects the index placeholder.
 */
function postranking_activate(): void
{
    global $db, $mybb;

    require_once MYBB_ROOT . 'inc/adminfunctions_templates.php';
    require_once MYBB_ADMIN_DIR . 'inc/functions_themes.php';

    // Schema migration and settings of later versions; existing values stay untouched.
    postranking_migrate();
    postranking_install_settings();
    rebuild_settings();

    // Templates (.tpl file name without extension = template title).
    $db->delete_query('templates', "title LIKE 'postranking%'");
    $template_dir = MYBB_ROOT . 'inc/plugins/postranking/templates/';
    if (is_dir($template_dir)) {
        $handle = opendir($template_dir);
        if ($handle) {
            while (($file = readdir($handle)) !== false) {
                if (substr($file, -4) !== '.tpl') {
                    continue;
                }
                $db->insert_query('templates', [
                    'title'    => $db->escape_string(substr($file, 0, -4)),
                    'template' => $db->escape_string((string)file_get_contents($template_dir . $file)),
                    'sid'      => -1,
                    'version'  => $db->escape_string((string)$mybb->version_code),
                    'dateline' => TIME_NOW,
                ]);
            }
            closedir($handle);
        }
    }

    // Stylesheet only in the master style (tid 1), all themes inherit it (Style-Kit docs/plugin-integration.md, section 5).
    // Own copies in other themes would hide the master version, so they are removed.
    $css_path = MYBB_ROOT . 'inc/plugins/postranking/assets/postranking.css';
    if (file_exists($css_path)) {
        $css = $db->escape_string((string)file_get_contents($css_path));
        $themes = $db->simple_select('themes', 'tid');
        while ($theme = $db->fetch_array($themes)) {
            $tid = (int)$theme['tid'];
            if ($tid !== 1) {
                $db->delete_query('themestylesheets', "name = 'postranking.css' AND tid = " . $tid);
                update_theme_stylesheet_list($tid);
                continue;
            }
            $existing = $db->fetch_array($db->simple_select(
                'themestylesheets',
                'sid',
                "name = 'postranking.css' AND tid = " . $tid
            ));
            if (is_array($existing)) {
                $db->update_query('themestylesheets', [
                    'stylesheet'   => $css,
                    'attachedto'   => 'postranking.php|index.php',
                    'lastmodified' => TIME_NOW,
                ], 'sid = ' . (int)$existing['sid'], 1);
            } else {
                $sid = (int)$db->insert_query('themestylesheets', [
                    'name'         => 'postranking.css',
                    'tid'          => $tid,
                    'attachedto'   => 'postranking.php|index.php',
                    'stylesheet'   => $css,
                    'lastmodified' => TIME_NOW,
                    'cachefile'    => 'postranking.css',
                ]);
                $db->update_query('themestylesheets', ['cachefile' => 'css.php?stylesheet=' . $sid], 'sid = ' . $sid, 1);
            }
            update_theme_stylesheet_list($tid);
        }
    }

    // Index injection (idempotent: remove first, then add behind {$forums}).
    postranking_remove_index_injection();
    find_replace_templatesets(
        'index',
        '#' . preg_quote('{$forums}', '#') . '#',
        "{\$forums}\n{\$postranking_index}"
    );
}

/**
 * Mirror image of activate(): templates, stylesheet and injection. Settings stay.
 */
function postranking_deactivate(): void
{
    global $db;

    require_once MYBB_ROOT . 'inc/adminfunctions_templates.php';
    require_once MYBB_ADMIN_DIR . 'inc/functions_themes.php';

    postranking_remove_index_injection();

    $db->delete_query('templates', "title LIKE 'postranking%'");

    $db->delete_query('themestylesheets', "name = 'postranking.css'");
    $themes = $db->simple_select('themes', 'tid');
    while ($theme = $db->fetch_array($themes)) {
        update_theme_stylesheet_list((int)$theme['tid']);
    }
}

/**
 * Removes {$postranking_index} from every version of the index template.
 */
function postranking_remove_index_injection(): void
{
    require_once MYBB_ROOT . 'inc/adminfunctions_templates.php';

    find_replace_templatesets(
        'index',
        '#' . preg_quote("\n{\$postranking_index}", '#') . '#',
        '',
        0
    );
    // Also covers a placeholder that was moved/edited by hand.
    find_replace_templatesets(
        'index',
        '#' . preg_quote('{$postranking_index}', '#') . '#',
        '',
        0
    );
}
