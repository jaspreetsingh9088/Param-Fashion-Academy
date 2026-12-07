<?php
declare(strict_types=1);
define('IS_ADMIN', true);
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/lib.php';
require __DIR__ . '/sections.php';

header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$s = preg_replace('/[^a-z_]/', '', (string)($_GET['s'] ?? 'dashboard')) ?: 'dashboard';
$a = preg_replace('/[^a-z_]/', '', (string)($_GET['a'] ?? ''));

// First run: create the admin account
if (!store_get('users', [])) { admin_setup(); exit; }
if ($s === 'logout') { if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check(); admin_logout(); exit; }
if (!admin_user()) { admin_login(); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();

$map = [
    'dashboard' => 'sec_dashboard', 'pages' => 'sec_pages', 'courses' => 'sec_courses', 'posts' => 'sec_posts',
    'gallery' => 'sec_gallery', 'media' => 'sec_media', 'enquiries' => 'sec_enquiries', 'faqs' => 'sec_faqs',
    'settings' => 'sec_settings', 'seo' => 'sec_seo', 'redirects' => 'sec_redirects', 'audit' => 'sec_audit', 'account' => 'sec_account',
];
($map[$s] ?? 'sec_dashboard')($a);
