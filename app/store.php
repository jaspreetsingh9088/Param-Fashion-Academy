<?php
/**
 * Storage layer with two backends:
 *  - Upstash Redis (REST) when KV_REST_API_URL / UPSTASH_REDIS_REST_URL is set  -> used on Vercel
 *  - JSON files in /data otherwise                                               -> normal PHP hosting
 * Each collection (settings, pages, courses, ...) is one JSON document.
 */

const STORE_KEYS = ['settings', 'pages', 'courses', 'posts', 'gallery', 'enquiries', 'redirects', 'users', 'ratelimit'];
const KV_PREFIX = 'pfa:';

function kv_enabled(): bool {
    static $on = null;
    if ($on === null) $on = kv_url() !== '' && kv_token() !== '';
    return $on;
}
function kv_url(): string { return rtrim((string)(getenv('KV_REST_API_URL') ?: getenv('UPSTASH_REDIS_REST_URL') ?: ''), '/'); }
function kv_token(): string { return (string)(getenv('KV_REST_API_TOKEN') ?: getenv('UPSTASH_REDIS_REST_TOKEN') ?: ''); }

/** Run one Redis command (array of strings) or a pipeline (array of arrays). */
function kv(array $cmd, bool $pipeline = false) {
    $ch = curl_init(kv_url() . ($pipeline ? '/pipeline' : ''));
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . kv_token(), 'Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($cmd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $res = json_decode((string)$raw, true);
    if ($raw === false || $code >= 400 || !is_array($res)) {
        error_log('KV error ' . $code . ': ' . substr((string)$raw, 0, 300));
        throw new RuntimeException('Database is not reachable right now.');
    }
    if ($pipeline) return array_map(fn($r) => $r['result'] ?? null, $res);
    if (isset($res['error'])) throw new RuntimeException('Database error: ' . $res['error']);
    return $res['result'] ?? null;
}

/** Per-request cache: all collections are loaded with one MGET on first use. */
function &store_cache(): array { static $c = null; if ($c === null) $c = []; return $c; }
function store_load_all(): void {
    $c = &store_cache();
    if (isset($c['__loaded'])) return;
    $vals = kv(array_merge(['MGET'], array_map(fn($k) => KV_PREFIX . $k, STORE_KEYS)));
    foreach (STORE_KEYS as $i => $k) $c[$k] = isset($vals[$i]) ? json_decode((string)$vals[$i], true) : null;
    $c['__loaded'] = true;
}

function store_path(string $name): string {
    if (!preg_match('/^[a-z_]+$/', $name)) throw new InvalidArgumentException('bad store name');
    return DATA . '/' . $name . '.json';
}

function store_exists(string $name): bool {
    if (kv_enabled()) { store_load_all(); return store_cache()[$name] !== null; }
    return is_file(store_path($name));
}

function store_get(string $name, $default = []) {
    if (kv_enabled()) {
        store_path($name);
        $c = &store_cache();
        if (!array_key_exists($name, $c) || !isset($c['__loaded'])) {
            store_load_all();
            if (!array_key_exists($name, $c)) { $v = kv(['GET', KV_PREFIX . $name]); $c[$name] = $v === null ? null : json_decode((string)$v, true); }
        }
        return is_array($c[$name]) ? $c[$name] : $default;
    }
    $c = &store_cache();
    if (array_key_exists('f:' . $name, $c)) return is_array($c['f:' . $name]) ? $c['f:' . $name] : $default;
    $p = store_path($name);
    if (!is_file($p)) return $default;
    $fh = fopen($p, 'rb');
    if (!$fh) return $default;
    flock($fh, LOCK_SH);
    $raw = stream_get_contents($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    $d = json_decode((string)$raw, true);
    $c['f:' . $name] = $d;
    return is_array($d) ? $d : $default;
}

function store_put(string $name, $data): void {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (kv_enabled()) {
        store_path($name);
        kv(['SET', KV_PREFIX . $name, $json]);
        $c = &store_cache(); $c[$name] = $data;
        return;
    }
    if (!is_dir(DATA)) mkdir(DATA, 0755, true);
    $p = store_path($name);
    $tmp = $p . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $fh = fopen(DATA . '/.write.lock', 'c');
    flock($fh, LOCK_EX);
    file_put_contents($tmp, $json);
    rename($tmp, $p);
    flock($fh, LOCK_UN);
    fclose($fh);
    $c = &store_cache(); $c['f:' . $name] = $data;
}

/** Collections are lists of records with an 'id'. */
function coll_all(string $name): array {
    $items = store_get($name, []);
    usort($items, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
    return $items;
}
function coll_find(string $name, string $key, $val): ?array {
    foreach (store_get($name, []) as $it) if (($it[$key] ?? null) === $val) return $it;
    return null;
}
function coll_save(string $name, array $item): array {
    $items = store_get($name, []);
    if (empty($item['id'])) {
        $item['id'] = bin2hex(random_bytes(6));
        $item['created'] = date('c');
    }
    $item['updated'] = date('c');
    $found = false;
    foreach ($items as $i => $it) {
        if ($it['id'] === $item['id']) { $items[$i] = array_merge($it, $item); $item = $items[$i]; $found = true; break; }
    }
    if (!$found) $items[] = $item;
    store_put($name, array_values($items));
    return $item;
}
function coll_delete(string $name, string $id): void {
    $items = array_filter(store_get($name, []), fn($it) => $it['id'] !== $id);
    store_put($name, array_values($items));
}

function setting(string $key, $default = '') {
    $cur = store_get('settings', []);
    foreach (explode('.', $key) as $k) {
        if (!is_array($cur) || !array_key_exists($k, $cur)) return $default;
        $cur = $cur[$k];
    }
    return $cur;
}

/* ---------- uploaded image storage (Redis mode) ---------- */
function kv_image_put(string $file, string $bytes, string $mime, int $w, int $h): void {
    kv([
        ['SET', KV_PREFIX . 'img:' . $file, base64_encode($bytes)],
        ['HSET', KV_PREFIX . 'imgs', $file, json_encode(['mime' => $mime, 'size' => strlen($bytes), 'time' => time(), 'w' => $w, 'h' => $h])],
    ], true);
    $c = &store_cache(); unset($c['__imgs']);
}
function kv_image_meta(): array {
    $c = &store_cache();
    if (!isset($c['__imgs'])) {
        $flat = kv(['HGETALL', KV_PREFIX . 'imgs']) ?: [];
        $out = [];
        for ($i = 0; $i + 1 < count($flat); $i += 2) $out[$flat[$i]] = json_decode((string)$flat[$i + 1], true) ?: [];
        $c['__imgs'] = $out;
    }
    return $c['__imgs'];
}
function kv_image_get(string $file): ?string {
    $b = kv(['GET', KV_PREFIX . 'img:' . $file]);
    return $b === null ? null : base64_decode((string)$b);
}
function kv_image_delete(string $file): void {
    kv([['DEL', KV_PREFIX . 'img:' . $file], ['HDEL', KV_PREFIX . 'imgs', $file]], true);
    $c = &store_cache(); unset($c['__imgs']);
}

/* ---------- sessions in Redis (serverless has no shared disk) ---------- */
class KvSessionHandler implements SessionHandlerInterface {
    private array $orig = [];
    public function open($path, $name): bool { return true; }
    public function close(): bool { return true; }
    public function read($id): string|false { $v = kv(['GET', KV_PREFIX . 'sess:' . $id]); $this->orig[$id] = (string)$v; return (string)$v; }
    public function write($id, $data): bool {
        if (($this->orig[$id] ?? null) === $data) { if ($data !== '') kv(['EXPIRE', KV_PREFIX . 'sess:' . $id, '28800']); return true; }
        if ($data === '') { kv(['DEL', KV_PREFIX . 'sess:' . $id]); return true; }
        kv(['SET', KV_PREFIX . 'sess:' . $id, $data, 'EX', '28800']);
        return true;
    }
    public function destroy($id): bool { kv(['DEL', KV_PREFIX . 'sess:' . $id]); return true; }
    public function gc($max): int|false { return 0; }
}
