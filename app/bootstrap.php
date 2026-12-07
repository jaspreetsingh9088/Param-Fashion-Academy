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

// No database and no writable disk (e.g. Vercel before Upstash is connected): explain instead of crashing
if (!kv_enabled() && !is_writable(DATA) && !is_writable(ROOT)) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    exit('<!DOCTYPE html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Setup needed</title><body style="font:16px system-ui;max-width:560px;margin:15vh auto;padding:0 20px"><h1>Almost ready</h1><p>This website needs a database on Vercel. In the Vercel project open <b>Storage → Create Database → Upstash for Redis</b>, connect it to this project with the prefix <b>KV</b>, then redeploy.</p></body>');
}

// First run: install starter content
if (!store_exists('settings')) {
    require APP . '/seed.php';
    seed_install();
}
