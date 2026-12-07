<?php
/** Admin helpers: auth, layout, form components (image picker, editor, SEO box, repeaters). */

function aurl(string $s = 'dashboard', array $q = []): string {
    return url('admin/') . '?' . http_build_query(['s' => $s] + $q);
}

/* ---------- auth ---------- */
function admin_user(): ?string {
    if (empty($_SESSION['admin']) || empty($_SESSION['admin_t'])) return null;
    if (time() - $_SESSION['admin_t'] > 8 * 3600) { unset($_SESSION['admin'], $_SESSION['admin_t']); return null; }
    $_SESSION['admin_t'] = time();
    return $_SESSION['admin'];
}
function admin_setup(): void {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $u = clean_text($_POST['username'] ?? '', 40); $p = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_.@-]{3,40}$/', $u)) $err = 'Username: 3–40 letters or numbers.';
        elseif (strlen($p) < 8) $err = 'Password must be at least 8 characters.';
        elseif ($p !== ($_POST['password2'] ?? '')) $err = 'Passwords do not match.';
        else {
            store_put('users', [['username' => $u, 'hash' => password_hash($p, PASSWORD_DEFAULT), 'created' => date('c')]]);
            session_regenerate_id(true);
            $_SESSION['admin'] = $u; $_SESSION['admin_t'] = time();
            flash('Welcome! Your admin account is ready.');
            redirect(aurl());
        }
    }
    auth_page('Create your admin account', 'This is the first time the admin panel is opened. Choose a username and a strong password.', $err, true);
}
function admin_login(): void {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (rate_limited('login', 8, 900)) $err = 'Too many attempts. Please wait 15 minutes.';
        else {
            $u = (string)($_POST['username'] ?? ''); $p = (string)($_POST['password'] ?? '');
            foreach (store_get('users', []) as $usr) {
                if (hash_equals($usr['username'], $u) && password_verify($p, $usr['hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin'] = $usr['username']; $_SESSION['admin_t'] = time();
                    redirect(aurl());
                }
            }
            usleep(400000);
            $err = 'Wrong username or password.';
        }
    }
    auth_page('Admin login', setting('site_name'), $err, false);
}
function admin_logout(): void {
    unset($_SESSION['admin'], $_SESSION['admin_t']);
    session_regenerate_id(true);
    redirect(aurl());
}
function auth_page(string $title, string $sub, string $err, bool $setup): void { ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($title) ?> · <?= e(setting('site_name')) ?></title><link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>"><link rel="icon" href="<?= e(url('assets/favicon.svg')) ?>"></head>
<body class="auth"><form method="post" class="authbox">
<p class="logo">Param <b>Admin</b></p><h1><?= e($title) ?></h1><p class="muted"><?= e($sub) ?></p>
<?php if ($err): ?><p class="alert bad"><?= e($err) ?></p><?php endif; ?>
<?= csrf_field() ?>
<label>Username<input name="username" autocomplete="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>"></label>
<label>Password<input type="password" name="password" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" required></label>
<?php if ($setup): ?><label>Repeat password<input type="password" name="password2" autocomplete="new-password" required></label><?php endif; ?>
<button class="btn pri">Continue</button>
<p class="muted small"><a href="<?= e(url('/')) ?>">← Back to website</a></p>
</form></body></html>
<?php }

/* ---------- layout ---------- */
function admin_page(string $active, string $title, string $content, string $actions = ''): void {
    $new = count(array_filter(store_get('enquiries', []), fn($x) => ($x['status'] ?? '') === 'new'));
    $nav = [
        ['dashboard', 'Dashboard', ''], ['enquiries', 'Enquiries', $new ? (string)$new : ''],
        ['_', 'Content', ''], ['pages', 'Pages', ''], ['courses', 'Courses', ''], ['posts', 'Blog posts', ''], ['gallery', 'Gallery', ''], ['faqs', 'FAQs', ''], ['media', 'Media library', ''],
        ['_', 'SEO', ''], ['seo', 'SEO settings', ''], ['audit', 'SEO audit', ''], ['redirects', 'Redirects', ''],
        ['_', 'Site', ''], ['settings', 'Business info', ''], ['account', 'My account', ''],
    ]; ?>
<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= e($title) ?> · Admin · <?= e(setting('site_name')) ?></title>
<link rel="icon" href="<?= e(url('assets/favicon.svg')) ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head><body>
<div class="shell">
<aside class="side" id="side">
  <a class="logo" href="<?= e(aurl()) ?>">Param <b>Admin</b></a>
  <nav><?php foreach ($nav as [$k, $label, $badge]):
      if ($k === '_') { echo '<p class="grp">' . e($label) . '</p>'; continue; } ?>
    <a href="<?= e(aurl($k)) ?>"<?= $active === $k ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?><?php if ($badge): ?><span class="badge"><?= e($badge) ?></span><?php endif; ?></a>
  <?php endforeach; ?></nav>
  <div class="sidefoot">
    <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener">View website ↗</a>
    <form method="post" action="<?= e(aurl('logout')) ?>"><?= csrf_field() ?><button class="linkbtn">Log out (<?= e(admin_user()) ?>)</button></form>
  </div>
</aside>
<div class="main">
  <header class="top"><button class="navbtn" type="button" onclick="document.getElementById('side').classList.toggle('open')" aria-label="Menu">☰</button><h1><?= e($title) ?></h1><div class="topacts"><?= $actions ?></div></header>
  <?php foreach (flash() as [$t, $m]): ?><p class="alert <?= $t === 'ok' ? 'good' : 'bad' ?>"><?= e($m) ?></p><?php endforeach; ?>
  <?= $content ?>
</div>
</div>
<?= media_modal() ?>
<script>window.PFA={csrf:<?= json_encode(csrf_token()) ?>,media:<?= json_encode(aurl('media', ['a' => 'json'])) ?>,upload:<?= json_encode(aurl('media', ['a' => 'upload'])) ?>,uploads:<?= json_encode(url('uploads/')) ?>,site:<?= json_encode(setting('site_name')) ?>,base:<?= json_encode(abs_url('/')) ?>,sep:<?= json_encode(setting('seo.separator', '|')) ?>,tpl:<?= json_encode(setting('seo.title_template', '%title% %sep% %site%')) ?>,tagline:<?= json_encode(setting('tagline')) ?>};</script>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script src="<?= e(asset('assets/js/admin.js')) ?>"></script>
</body></html>
<?php }

/* ---------- form components ---------- */
function f_text(string $name, string $label, $val, array $o = []): string {
    $id = 'f_' . preg_replace('/[^a-z0-9]/i', '_', $name);
    $attrs = '';
    foreach (['placeholder', 'maxlength', 'pattern', 'type', 'data-seo', 'data-count', 'inputmode', 'step'] as $k) if (isset($o[$k])) $attrs .= ' ' . $k . '="' . e($o[$k]) . '"';
    if (!empty($o['required'])) $attrs .= ' required';
    $help = isset($o['help']) ? '<small class="help">' . $o['help'] . '</small>' : '';
    if (!empty($o['textarea'])) $field = '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . ($o['rows'] ?? 3) . '"' . $attrs . '>' . e($val) . '</textarea>';
    else $field = '<input id="' . $id . '" name="' . e($name) . '" value="' . e($val) . '"' . $attrs . (isset($o['type']) ? '' : ' type="text"') . '>';
    $counter = isset($o['data-count']) ? '<span class="count" data-for="' . $id . '"></span>' : '';
    return '<label class="fld" for="' . $id . '"><span class="lbl">' . e($label) . $counter . '</span>' . $field . $help . '</label>';
}
function f_check(string $name, string $label, $on, string $help = ''): string {
    return '<label class="chk"><input type="checkbox" name="' . e($name) . '" value="1"' . ($on ? ' checked' : '') . '> <span>' . e($label) . ($help ? '<small class="help">' . e($help) . '</small>' : '') . '</span></label>';
}
function f_select(string $name, string $label, $val, array $opts): string {
    $h = '<label class="fld"><span class="lbl">' . e($label) . '</span><select name="' . e($name) . '">';
    foreach ($opts as $k => $v) $h .= '<option value="' . e($k) . '"' . ((string)$val === (string)$k ? ' selected' : '') . '>' . e($v) . '</option>';
    return $h . '</select></label>';
}
function f_image(string $name, string $label, $val, string $help = ''): string {
    $id = 'img_' . preg_replace('/[^a-z0-9]/i', '_', $name);
    $src = $val ? upload_url((string)$val) : '';
    return '<div class="fld imgfld" data-imgfield><span class="lbl">' . e($label) . '</span>
      <div class="imgrow"><div class="thumb">' . ($src ? '<img src="' . e($src) . '" alt="">' : '<span>No image</span>') . '</div>
      <div><input type="hidden" id="' . $id . '" name="' . e($name) . '" value="' . e($val) . '" data-seo-image>
      <button type="button" class="btn sm" data-pick="' . $id . '">Choose image</button>
      <button type="button" class="btn sm ghost" data-clear="' . $id . '">Remove</button>' . ($help ? '<small class="help">' . e($help) . '</small>' : '') . '</div></div></div>';
}
function f_editor(string $name, string $label, $html, string $help = ''): string {
    $id = 'ed_' . preg_replace('/[^a-z0-9]/i', '_', $name);
    return '<div class="fld"><span class="lbl">' . e($label) . ' <button type="button" class="linkbtn small" data-htmltoggle="' . $id . '">Edit HTML</button></span>
      <div class="editor" data-editor="' . $id . '">' . $html . '</div>
      <textarea class="htmlsrc" id="' . $id . '" name="' . e($name) . '" data-seo-content hidden>' . e($html) . '</textarea>' . ($help ? '<small class="help">' . e($help) . '</small>' : '') . '</div>';
}
function f_faqs(string $name, array $faqs): string {
    $row = fn($q, $a) => '<div class="rep"><input name="' . e($name) . '[q][]" placeholder="Question" value="' . e($q) . '"><textarea name="' . e($name) . '[a][]" rows="2" placeholder="Answer">' . e($a) . '</textarea><button type="button" class="btn sm ghost" data-remove>Remove</button></div>';
    $h = '<div class="repeater" data-repeater><div class="reps">';
    foreach ($faqs as $f) $h .= $row($f['q'], $f['a']);
    $h .= '</div><template>' . $row('', '') . '</template><button type="button" class="btn sm" data-add>+ Add question</button></div>';
    return $h;
}
function read_faqs(string $name): array {
    $q = $_POST[$name]['q'] ?? []; $a = $_POST[$name]['a'] ?? []; $out = [];
    foreach ($q as $i => $qq) { $qq = clean_text($qq, 300); $aa = clean_text($a[$i] ?? '', 2000); if ($qq !== '' && $aa !== '') $out[] = ['q' => $qq, 'a' => $aa]; }
    return $out;
}

/** The Yoast-style SEO panel. $ctx: path (url prefix), slug (editable?), title (page title for templates), is_home, min_words */
function seo_box(array $seo, array $ctx): string {
    $slugField = '';
    if (array_key_exists('slug', $ctx)) {
        $slugField = '<label class="fld" for="f_slug"><span class="lbl">URL slug</span><div class="slugrow"><span>' . e(rtrim(abs_url($ctx['path']), '/')) . '/</span><input id="f_slug" name="slug" value="' . e($ctx['slug']) . '" pattern="[a-z0-9-]+" data-seo="slug" required></div><small class="help">Lowercase words joined by hyphens. Changing it later? Add a redirect from the old URL.</small></label>';
    } else {
        $slugField = '<input type="hidden" data-seo="slug" value="' . e(trim($ctx['path'], '/')) . '"><input type="hidden" data-seo="fixedpath" value="' . e($ctx['path']) . '">';
    }
    ob_start(); ?>
<section class="panel seo" data-seobox data-minwords="<?= (int)($ctx['min_words'] ?? 300) ?>" data-home="<?= !empty($ctx['is_home']) ? 1 : 0 ?>" data-path="<?= e($ctx['path']) ?>">
  <div class="seohead"><h2>SEO</h2><span class="score" data-score>–</span></div>
  <div class="tabs" role="tablist"><button type="button" class="on" data-tab="t-general">General</button><button type="button" data-tab="t-social">Social</button><button type="button" data-tab="t-adv">Advanced</button></div>
  <div class="tab" id="t-general">
    <?= f_text('seo[focus]', 'Focus keyword', $seo['focus'] ?? '', ['data-seo' => 'focus', 'placeholder' => 'e.g. stitching course in Dera Bassi', 'help' => 'The main phrase people type in Google to find this page.']) ?>
    <?= f_text('seo[title]', 'SEO title', $seo['title'] ?? '', ['data-seo' => 'title', 'data-count' => '65', 'placeholder' => 'Leave empty to use the default title', 'help' => 'Aim for 30–65 characters. Put the keyword near the start.']) ?>
    <?= $slugField ?>
    <?= f_text('seo[description]', 'Meta description', $seo['description'] ?? '', ['data-seo' => 'description', 'data-count' => '160', 'textarea' => 1, 'help' => 'Aim for 120–160 characters. This is the text under your link in Google.']) ?>
    <div class="serp" aria-label="Google preview"><p class="muted small">Google preview</p>
      <div class="serpbox"><div class="su" data-serp-url></div><div class="st" data-serp-title></div><div class="sd" data-serp-desc></div></div></div>
    <div class="checks"><p class="muted small">SEO analysis</p><ul data-checks></ul></div>
  </div>
  <div class="tab" id="t-social" hidden>
    <?= f_text('seo[og_title]', 'Social title (Facebook, WhatsApp)', $seo['og_title'] ?? '', ['placeholder' => 'Defaults to the SEO title']) ?>
    <?= f_text('seo[og_description]', 'Social description', $seo['og_description'] ?? '', ['textarea' => 1, 'placeholder' => 'Defaults to the meta description']) ?>
    <?= f_image('seo[og_image]', 'Social image (1200×630 is best)', $seo['og_image'] ?? '', 'Defaults to the featured image.') ?>
  </div>
  <div class="tab" id="t-adv" hidden>
    <?= f_check('seo[noindex]', 'Hide this page from Google (noindex)', !empty($seo['noindex']), 'Also removes it from the sitemap.') ?>
    <?= f_text('seo[canonical]', 'Canonical URL', $seo['canonical'] ?? '', ['placeholder' => 'Leave empty unless this is a copy of another page']) ?>
    <?= f_text('seo[schema_custom]', 'Extra schema (JSON-LD)', $seo['schema_custom'] ?? '', ['textarea' => 1, 'rows' => 4, 'placeholder' => '{"@type":"Event", ...}', 'help' => 'Optional. Course, article, FAQ, breadcrumb and business schema are added automatically.']) ?>
  </div>
</section>
<?php return (string)ob_get_clean();
}
function read_seo(): array {
    $s = $_POST['seo'] ?? [];
    $schema = trim((string)($s['schema_custom'] ?? ''));
    if ($schema !== '' && !is_array(json_decode($schema, true))) { flash('Extra schema was not valid JSON and was not saved.', 'bad'); $schema = ''; }
    $canon = trim((string)($s['canonical'] ?? ''));
    if ($canon !== '' && !filter_var($canon, FILTER_VALIDATE_URL)) $canon = '';
    return [
        'focus' => clean_text($s['focus'] ?? '', 100), 'title' => clean_text($s['title'] ?? '', 120), 'description' => clean_text($s['description'] ?? '', 320),
        'og_title' => clean_text($s['og_title'] ?? '', 120), 'og_description' => clean_text($s['og_description'] ?? '', 320), 'og_image' => basename(clean_text($s['og_image'] ?? '', 200)),
        'noindex' => !empty($s['noindex']), 'canonical' => $canon, 'schema_custom' => $schema,
    ];
}
function score_badge(int $score): string {
    $cls = $score >= 80 ? 'good' : ($score >= 50 ? 'ok' : 'bad');
    return '<span class="sbadge ' . $cls . '">' . $score . '</span>';
}
function media_modal(): string {
    return '<dialog class="modal" id="mediaModal"><div class="mhead"><h2>Choose an image</h2><form method="dialog"><button class="btn sm ghost">Close</button></form></div>
      <div class="mup"><label class="btn sm pri">Upload new image<input type="file" accept="image/*" hidden data-modal-upload></label><span class="muted small" data-up-status></span></div>
      <div class="mgrid" data-mgrid></div></dialog>';
}
function unique_slug(string $coll, string $slug, string $id): string {
    $base = $slug; $i = 2;
    while (($f = coll_find($coll, 'slug', $slug)) && $f['id'] !== $id) $slug = $base . '-' . $i++;
    return $slug;
}
