<?php
/**
 * Vercel entry point (vercel-php runtime). Every request that is not a static file lands here
 * and is passed to the normal site router or to the admin panel.
 */
define('VERCEL_ENTRY', true);
$root = dirname(__DIR__);
chdir($root);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#^/admin(/|$)#', $path)) {
    $_SERVER['SCRIPT_NAME'] = '/admin/index.php';
    require $root . '/admin/index.php';
} else {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require $root . '/index.php';
}
