<?php
if (!in_array(PHP_SAPI, ['cli','cli-server'], true) || !getenv('SBD_LAB_DB_PASSWORD')) exit(1);
define('DB_NAME', 'stockifybd_hpos_fixture');
define('DB_USER', 'fixture');
define('DB_PASSWORD', getenv('SBD_LAB_DB_PASSWORD'));
define('DB_HOST', '127.0.0.1:' . (int) getenv('SBD_LAB_PORT'));
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATE', '');
define('WP_ENVIRONMENT_TYPE', 'local');
define('WP_HOME', 'http://127.0.0.1:8896');
define('WP_SITEURL', WP_HOME);
define('WP_HTTP_BLOCK_EXTERNAL', true);
define('DISABLE_WP_CRON', true);
define('DISALLOW_FILE_MODS', true);
$table_prefix = 'sbd_';
require dirname(__DIR__) . '/keys.php';
defined('ABSPATH') || define('ABSPATH', __DIR__ . '/');
require_once ABSPATH . 'wp-settings.php';
