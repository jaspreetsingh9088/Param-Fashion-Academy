<?php
/**
 * Param Fashion Academy – lightweight PHP CMS
 * Core bootstrap: paths, storage, sessions, helpers.
 * Works on normal PHP hosting (files in /data) and on Vercel (Upstash Redis).
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('DATA', ROOT . '/data');
define('UPLOADS', ROOT . '/uploads');
defined('IS_ADMIN') || define('IS_ADMIN', false);

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Kolkata');

require APP . '/store.php';
require APP . '/helpers.php';
require APP . '/sanitize.php';
require APP . '/seo.php';
require APP . '/images.php';

// Sessions are only needed for the admin panel; public pages stay cookie-free and cacheable.
if (session_status() !== PHP_SESSION_ACTIVE && (IS_ADMIN || isset($_COOKIE['pfa_sid']))) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if (kv_enabled()) session_set_save_handler(new KvSessionHandler(), true);
    session_name('pfa_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
    session_start();
}

// First run: install starter content
if (!store_exists('settings')) {
    require APP . '/seed.php';
    seed_install();
}
