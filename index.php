<?php
declare(strict_types=1);
// Built-in PHP dev server: serve real files directly (Apache uses .htaccess instead)
if (PHP_SAPI === 'cli-server' && !defined('VERCEL_ENTRY')) {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !preg_match('#/(data|app)/#', $f) && !str_ends_with($f, '.php')) return false;
    if (preg_match('#^/admin/?(\?|$)#', $_SERVER['REQUEST_URI'])) { $_SERVER['SCRIPT_NAME'] = '/admin/index.php'; require __DIR__ . '/admin/index.php'; return true; }
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}
require __DIR__ . '/app/bootstrap.php';
require APP . '/frontend.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . ltrim(substr($uri, strlen(base_path())), '/');
$path = rawurldecode($path);


// Normalise: no trailing slash, lowercase
if ($path !== '/' && (substr($path, -1) === '/' || $path !== strtolower($path))) {
    $q = $_SERVER['QUERY_STRING'] ?? '';
    redirect(url(rtrim(strtolower($path), '/')) . ($q !== '' ? '?' . $q : ''), 301);
}

// Redirect manager
foreach (store_get('redirects', []) as $r) {
    if (rtrim(strtolower($r['from']), '/') === $path || ($r['from'] === '/' && $path === '/')) {
        $code = in_array((int)$r['code'], [301, 302, 307, 308, 410], true) ? (int)$r['code'] : 301;
        if ($code === 410) { http_response_code(410); exit('This page has been removed.'); }
        redirect(preg_match('#^https?://#', $r['to']) ? $r['to'] : url($r['to']), $code);
    }
}

$routes = [
    '#^/$#' => 'page_home',
    '#^/about$#' => fn() => page_static('about'),
    '#^/courses$#' => 'page_courses',
    '#^/courses/([a-z0-9-]+)$#' => 'page_course',
    '#^/boutique$#' => fn() => page_static('boutique'),
    '#^/gallery$#' => 'page_gallery',
    '#^/admissions$#' => 'page_admissions',
    '#^/blog$#' => 'page_blog',
    '#^/blog/([a-z0-9-]+)$#' => 'page_post',
    '#^/contact$#' => 'page_contact',
    '#^/privacy-policy$#' => fn() => page_static('privacy'),
    '#^/sitemap\.xml$#' => function () { header('Content-Type: application/xml; charset=utf-8'); echo render_sitemap(); },
    '#^/media/([a-z0-9._-]+)$#' => 'serve_media',
    '#^/robots\.txt$#' => function () { header('Content-Type: text/plain; charset=utf-8'); echo render_robots(); },
];

foreach ($routes as $re => $fn) {
    if (preg_match($re, $path, $m)) {
        array_shift($m);
        $fn(...$m);
        exit;
    }
}
page_404();
