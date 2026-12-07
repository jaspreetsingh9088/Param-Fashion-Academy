<?php
/** General helpers: escaping, URLs, CSRF, slugs, rendering. */

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function base_url(): string {
    $configured = rtrim((string)setting('site_url', ''), '/');
    if ($configured !== '') return $configured;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host . base_path();
}
/** Sub-folder the site is installed in ('' when at domain root). */
function base_path(): string {
    static $bp = null;
    if ($bp !== null) return $bp;
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');
    if (substr($dir, -6) === '/admin') $dir = substr($dir, 0, -6);
    return $bp = $dir === '/' ? '' : $dir;
}
function url(string $path = '/'): string { return base_path() . '/' . ltrim($path, '/'); }
function abs_url(string $path = '/'): string {
    if (preg_match('#^https?://#', $path)) return $path;
    $root = preg_replace('#' . preg_quote(base_path(), '#') . '$#', '', base_url());
    return $root . url($path);
}
function asset(string $p): string {
    $f = ROOT . '/' . ltrim($p, '/');
    $v = is_file($f) ? substr(md5((string)filemtime($f)), 0, 8) : '1';
    return url($p) . '?v=' . $v;
}
function upload_url(string $file): string {
    if ($file === '') return '';
    if (preg_match('#^https?://#', $file)) return $file;
    $f = basename($file);
    if (kv_enabled() && !is_file(UPLOADS . '/' . $f)) return url('media/' . $f);
    return url('uploads/' . $f);
}

function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim((string)$s, '-') ?: 'item';
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) { http_response_code(419); exit('Session expired. Please go back, refresh the page and try again.'); }
}

function flash(?string $msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function redirect(string $to, int $code = 302): void { header('Location: ' . $to, true, $code); exit; }

function view(string $name, array $vars = []): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP . '/views/' . $name . '.php';
    return (string)ob_get_clean();
}

function tel_link(string $phone): string { return 'tel:+91' . preg_replace('/\D/', '', substr(preg_replace('/\D/', '', $phone), -10)); }
function pretty_phone(string $phone): string {
    $d = substr(preg_replace('/\D/', '', $phone), -10);
    return strlen($d) === 10 ? substr($d, 0, 5) . ' ' . substr($d, 5) : $phone;
}
function wa_link(string $text = ''): string {
    $n = '91' . substr(preg_replace('/\D/', '', (string)setting('whatsapp')), -10);
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
function nice_date(string $iso): string { $t = strtotime($iso); return $t ? date('j M Y', $t) : ''; }
function word_count(string $html): int { return str_word_count(strip_tags($html)); }
function excerpt(string $html, int $len = 160): string {
    $t = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
    return mb_strlen($t) > $len ? rtrim(mb_substr($t, 0, $len - 1)) . '…' : $t;
}
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45); }

/** Simple per-IP rate limiting stored in data/ratelimit.json. */
function rate_limited(string $bucket, int $max, int $window): bool {
    $all = store_get('ratelimit', []);
    $key = $bucket . ':' . client_ip();
    $now = time();
    $hits = array_values(array_filter($all[$key] ?? [], fn($t) => $t > $now - $window));
    foreach ($all as $k => $v) if (!$v || max($v) < $now - 86400) unset($all[$k]);
    if (count($hits) >= $max) { $all[$key] = $hits; store_put('ratelimit', $all); return true; }
    $hits[] = $now; $all[$key] = $hits; store_put('ratelimit', $all);
    return false;
}

/** Responsive <picture> with WebP when available. */
function picture(string $file, string $alt, string $class = '', bool $lazy = true, string $sizes = '100vw', string $extra = ''): string {
    if ($file === '') return '';
    $src = upload_url($file);
    $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', basename($file));
    $dim = image_dims($file);
    $wh = $dim ? ' width="' . $dim[0] . '" height="' . $dim[1] . '"' : '';
    $img = '<img src="' . e($src) . '" alt="' . e($alt) . '"' . $wh . ($class ? ' class="' . e($class) . '"' : '') . ($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"') . $extra . '>';
    if ($webp !== basename($file) && is_file(UPLOADS . '/' . $webp)) {
        return '<picture><source type="image/webp" srcset="' . e(url('uploads/' . $webp)) . '">' . $img . '</picture>';
    }
    return $img;
}

/** Output stored rich text, fixing root-relative links when installed in a sub-folder. */
function content_html(string $html): string {
    $bp = base_path();
    if ($bp === '') return $html;
    return preg_replace('#(href|src)="/(?!/)#', '$1="' . $bp . '/', $html) ?? $html;
}
