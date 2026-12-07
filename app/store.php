<?php
/** JSON file storage with file locking. Each collection is one file in /data. */

function store_path(string $name): string {
    if (!preg_match('/^[a-z_]+$/', $name)) throw new InvalidArgumentException('bad store name');
    return DATA . '/' . $name . '.json';
}

function store_get(string $name, $default = []) {
    $p = store_path($name);
    if (!is_file($p)) return $default;
    $fh = fopen($p, 'rb');
    if (!$fh) return $default;
    flock($fh, LOCK_SH);
    $raw = stream_get_contents($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    $d = json_decode((string)$raw, true);
    return is_array($d) ? $d : $default;
}

function store_put(string $name, $data): void {
    if (!is_dir(DATA)) mkdir(DATA, 0755, true);
    $p = store_path($name);
    $tmp = $p . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $fh = fopen(DATA . '/.write.lock', 'c');
    flock($fh, LOCK_EX);
    file_put_contents($tmp, $json);
    rename($tmp, $p);
    flock($fh, LOCK_UN);
    fclose($fh);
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
    static $s = null;
    if ($s === null) $s = store_get('settings', []);
    $cur = $s;
    foreach (explode('.', $key) as $k) {
        if (!is_array($cur) || !array_key_exists($k, $cur)) return $default;
        $cur = $cur[$k];
    }
    return $cur;
}
