<?php
/**
 * Images: validate, resize, store.
 * - Normal hosting: files in /uploads (+ WebP copy when GD is available).
 * - Vercel: images go to Redis and are served from /media/<file> with long CDN caching.
 *   Vercel's PHP has no GD, so the admin panel resizes photos in the browser before upload.
 * Starter photos shipped in /uploads work in both modes.
 */

function has_gd(): bool { return function_exists('imagecreatefromstring') && !getenv('PFA_NO_GD'); }

function handle_upload(array $file, int $maxW = 1600): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return ['ok' => false, 'error' => 'Upload failed (code ' . ($file['error'] ?? '?') . '). Try a smaller photo.'];
    if ($file['size'] > 8 * 1024 * 1024) return ['ok' => false, 'error' => 'Image is larger than 8 MB.'];
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) return ['ok' => false, 'error' => 'Only JPG, PNG, WebP or GIF images are allowed.'];
    $ext = $types[$info[2]];
    $base = slugify(pathinfo((string)$file['name'], PATHINFO_FILENAME));
    $base = substr($base, 0, 60) . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
    $w = (int)$info[0]; $h = (int)$info[1];

    // Produce the final bytes (resized when GD is available)
    $outputs = []; // [filename => [bytes, mime, w, h]]
    if (has_gd() && $ext !== 'gif') {
        $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
        if (!$src) return ['ok' => false, 'error' => 'Could not read this image.'];
        if ($ext === 'jpg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file['tmp_name']);
            $o = $exif['Orientation'] ?? 1;
            if ($o == 3) $src = imagerotate($src, 180, 0);
            elseif ($o == 6) $src = imagerotate($src, -90, 0);
            elseif ($o == 8) $src = imagerotate($src, 90, 0);
        }
        $out = resize_gd($src, $maxW);
        $w = imagesx($out); $h = imagesy($out);
        $saveExt = $ext === 'png' ? 'png' : 'jpg';
        ob_start();
        if ($saveExt === 'png') { imagesavealpha($out, true); imagepng($out, null, 8); } else imagejpeg($out, null, 82);
        $outputs[$base . '.' . $saveExt] = [(string)ob_get_clean(), $saveExt === 'png' ? 'image/png' : 'image/jpeg', $w, $h];
        if (function_exists('imagewebp')) { ob_start(); @imagewebp($out, null, 80); $wb = (string)ob_get_clean(); if ($wb !== '') $outputs[$base . '.webp'] = [$wb, 'image/webp', $w, $h]; }
        imagedestroy($out);
    } else {
        $outputs[$base . '.' . $ext] = [(string)file_get_contents($file['tmp_name']), $info['mime'], $w, $h];
    }
    $main = array_key_first($outputs);

    if (kv_enabled()) {
        if (strlen($outputs[$main][0]) > 6 * 1024 * 1024) return ['ok' => false, 'error' => 'Image is too large after processing. Please use a smaller photo.'];
        foreach ($outputs as $name => [$bytes, $mime, $iw, $ih]) {
            if ($name !== $main && preg_match('/\.webp$/', $name)) continue; // keep Redis lean: main file only
            kv_image_put($name, $bytes, $mime, $iw, $ih);
        }
        return ['ok' => true, 'file' => $main];
    }
    if (!is_dir(UPLOADS)) mkdir(UPLOADS, 0755, true);
    foreach ($outputs as $name => [$bytes]) file_put_contents(UPLOADS . '/' . $name, $bytes);
    return ['ok' => true, 'file' => $main];
}

function resize_gd($src, int $maxW) {
    $w = imagesx($src); $h = imagesy($src);
    if ($w <= $maxW) return $src;
    $nh = (int)round($h * $maxW / $w);
    $dst = imagecreatetruecolor($maxW, $nh);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxW, $nh, $w, $h);
    imagedestroy($src);
    return $dst;
}

/** Create missing WebP copies for files already in /uploads (file mode only). */
function ensure_webp(string $file): void {
    if (!has_gd() || !function_exists('imagewebp')) return;
    $p = UPLOADS . '/' . basename($file);
    $w = preg_replace('/\.(jpe?g|png)$/i', '.webp', $p);
    if ($w === $p || is_file($w) || !is_file($p)) return;
    $im = @imagecreatefromstring((string)file_get_contents($p));
    if ($im) { @imagewebp($im, $w, 80); imagedestroy($im); }
}

/** Returns true when deleted. Starter photos bundled with the site cannot be deleted on Vercel. */
function delete_upload(string $file): bool {
    $f = basename($file);
    if ($f === '') return false;
    if (kv_enabled() && isset(kv_image_meta()[$f])) { kv_image_delete($f); return true; }
    if (!is_file(UPLOADS . '/' . $f)) return false;
    if (!@unlink(UPLOADS . '/' . $f)) return false;
    $w = preg_replace('/\.(jpe?g|png)$/i', '.webp', $f);
    if ($w !== $f) @unlink(UPLOADS . '/' . $w);
    return true;
}

function list_uploads(): array {
    $out = [];
    if (kv_enabled()) foreach (kv_image_meta() as $f => $m) $out[] = ['file' => $f, 'size' => (int)($m['size'] ?? 0), 'time' => (int)($m['time'] ?? 0), 'bundled' => false];
    foreach (glob(UPLOADS . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: [] as $f) {
        $b = basename($f);
        if (preg_match('/\.webp$/', $b) && (is_file(UPLOADS . '/' . preg_replace('/\.webp$/', '.jpg', $b)) || is_file(UPLOADS . '/' . preg_replace('/\.webp$/', '.png', $b)))) continue;
        $out[] = ['file' => $b, 'size' => filesize($f), 'time' => filemtime($f), 'bundled' => kv_enabled()];
    }
    usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
    return $out;
}

/** Image dimensions for width/height attributes (avoids layout shift). */
function image_dims(string $file): ?array {
    $f = basename($file);
    if (is_file(UPLOADS . '/' . $f)) { $d = @getimagesize(UPLOADS . '/' . $f); return $d ? [$d[0], $d[1]] : null; }
    if (kv_enabled()) { $m = kv_image_meta()[$f] ?? null; if ($m && !empty($m['w'])) return [(int)$m['w'], (int)$m['h']]; }
    return null;
}

/** Serve /media/<file> from Redis with long CDN caching. */
function serve_media(string $file): void {
    $f = basename($file);
    $meta = kv_enabled() ? (kv_image_meta()[$f] ?? null) : null;
    $bytes = $meta ? kv_image_get($f) : null;
    if ($bytes === null) { http_response_code(404); header('Content-Type: text/plain'); echo 'Not found'; return; }
    header('Content-Type: ' . ($meta['mime'] ?? 'image/jpeg'));
    header('Content-Length: ' . strlen($bytes));
    header('Cache-Control: public, max-age=31536000, s-maxage=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    echo $bytes;
}
