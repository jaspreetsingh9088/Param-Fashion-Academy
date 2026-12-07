<?php
/**
 * Param Fashion Academy – lightweight PHP CMS
 * Core bootstrap: paths, sessions, storage, helpers.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');
define('DATA', ROOT . '/data');
define('UPLOADS', ROOT . '/uploads');

ini_set('display_errors', '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Kolkata');

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('pfa_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure]);
    session_start();
}

require APP . '/store.php';
require APP . '/helpers.php';
require APP . '/sanitize.php';
require APP . '/seo.php';
require APP . '/images.php';

// First run: copy seed data into /data
if (!is_file(DATA . '/settings.json')) {
    require APP . '/seed.php';
    seed_install();
}
