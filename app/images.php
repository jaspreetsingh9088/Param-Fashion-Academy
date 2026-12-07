<?php
/** Image upload: validate, resize to max width, save JPG/PNG + WebP copy. */

function handle_upload(array $file, int $maxW = 1600): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return ['ok' => false, 'error' => 'Upload failed (code ' . ($file['error'] ?? '?') . ').'];
    if ($file['size'] > 8 * 1024 * 1024) return ['ok' => false, 'error' => 'Image is larger than 8 MB.'];
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) return ['ok' => false, 'error' => 'Only JPG, PNG, WebP or GIF images are allowed.'];
    $ext = $types[$info[2]];
    $base = slugify(pathinfo((string)$file['name'], PATHINFO_FILENAME));
    $base = substr($base, 0, 60) . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
    if (!is_dir(UPLOADS)) mkdir(UPLOADS, 0755, true);

    if (!function_exists('imagecreatefromstring') || $ext === 'gif') {
        $name = $base . '.' . $ext;
        move_uploaded_file($file['tmp_name'], UPLOADS . '/' . $name);
        return ['ok' => true, 'file' => $name];
    }
    $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
    if (!$src) return ['ok' => false, 'error' => 'Could not read this image.'];
    // Respect phone camera rotation
    if ($ext === 'jpg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($file['tmp_name']);
        $o = $exif['Orientation'] ?? 1;
        if ($o == 3) $src = imagerotate($src, 180, 0);
        elseif ($o == 6) $src = imagerotate($src, -90, 0);
        elseif ($o == 8) $src = imagerotate($src, 90, 0);
    }
    $out = resize_gd($src, $maxW);
    $saveExt = $ext === 'png' ? 'png' : 'jpg';
    $name = $base . '.' . $saveExt;
    if ($saveExt === 'png') { imagesavealpha($out, true); imagepng($out, UPLOADS . '/' . $name, 8); }
    else imagejpeg($out, UPLOADS . '/' . $name, 82);
    if (function_exists('imagewebp')) @imagewebp($out, UPLOADS . '/' . $base . '.webp', 80);
    imagedestroy($out);
    return ['ok' => true, 'file' => $name];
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

/** Create missing WebP copies for files already in /uploads. */
function ensure_webp(string $file): void {
    if (!function_exists('imagewebp')) return;
    $p = UPLOADS . '/' . basename($file);
    $w = preg_replace('/\.(jpe?g|png)$/i', '.webp', $p);
    if ($w === $p || is_file($w) || !is_file($p)) return;
    $im = @imagecreatefromstring((string)file_get_contents($p));
    if ($im) { @imagewebp($im, $w, 80); imagedestroy($im); }
}

function delete_upload(string $file): void {
    $f = basename($file);
    if ($f === '' || !is_file(UPLOADS . '/' . $f)) return;
    @unlink(UPLOADS . '/' . $f);
    $w = preg_replace('/\.(jpe?g|png)$/i', '.webp', $f);
    if ($w !== $f) @unlink(UPLOADS . '/' . $w);
}

function list_uploads(): array {
    $out = [];
    foreach (glob(UPLOADS . '/*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE) ?: [] as $f) {
        $b = basename($f);
        if (preg_match('/\.webp$/', $b) && (is_file(UPLOADS . '/' . preg_replace('/\.webp$/', '.jpg', $b)) || is_file(UPLOADS . '/' . preg_replace('/\.webp$/', '.png', $b)))) continue;
        $out[] = ['file' => $b, 'size' => filesize($f), 'time' => filemtime($f)];
    }
    usort($out, fn($a, $b) => $b['time'] <=> $a['time']);
    return $out;
}
