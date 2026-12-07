<?php
/** Admin sections. Each function handles GET (show) and POST (save) for one area. */

/* ===== Dashboard ===== */
function sec_dashboard(string $a): void {
    $enq = store_get('enquiries', []);
    usort($enq, fn($x, $y) => strcmp($y['created'] ?? '', $x['created'] ?? ''));
    $new = array_filter($enq, fn($x) => ($x['status'] ?? '') === 'new');
    $week = array_filter($enq, fn($x) => strtotime($x['created'] ?? '') > time() - 7 * 86400);
    $audit = array_values(array_filter(audit_rows(), fn($r) => !$r['noindex']));
    $avg = $audit ? (int)round(array_sum(array_column($audit, 'score')) / count($audit)) : 0;
    $weak = array_slice(array_filter($audit, fn($r) => $r['score'] < 70), 0, 5);
    ob_start(); ?>
<div class="stats">
  <a class="stat" href="<?= e(aurl('enquiries')) ?>"><b><?= count($new) ?></b><span>New enquiries</span></a>
  <div class="stat"><b><?= count($week) ?></b><span>Enquiries this week</span></div>
  <a class="stat" href="<?= e(aurl('courses')) ?>"><b><?= count(store_get('courses', [])) ?></b><span>Courses</span></a>
  <a class="stat" href="<?= e(aurl('posts')) ?>"><b><?= count(published_posts()) ?></b><span>Published posts</span></a>
  <a class="stat" href="<?= e(aurl('audit')) ?>"><b><?= $avg ?><small>/100</small></b><span>Average SEO score</span></a>
</div>
<div class="cols">
  <section class="panel">
    <div class="phead"><h2>Latest enquiries</h2><a href="<?= e(aurl('enquiries')) ?>">View all</a></div>
    <?php if (!$enq): ?><p class="muted">No enquiries yet. They appear here when someone fills the form on the website.</p><?php else: ?>
    <table class="tbl"><thead><tr><th>Name</th><th>Phone</th><th>Course</th><th>When</th></tr></thead><tbody>
    <?php foreach (array_slice($enq, 0, 6) as $x): ?>
      <tr class="<?= ($x['status'] ?? '') === 'new' ? 'unread' : '' ?>"><td><?= e($x['name']) ?></td><td><a href="<?= e(tel_link($x['phone'])) ?>"><?= e($x['phone']) ?></a></td><td><?= e($x['course']) ?></td><td><?= e(nice_date($x['created'] ?? '')) ?></td></tr>
    <?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
  <section class="panel">
    <div class="phead"><h2>SEO to-do</h2><a href="<?= e(aurl('audit')) ?>">Full audit</a></div>
    <?php if (!$weak): ?><p class="muted">All pages score 70 or above. Great work.</p><?php else: ?>
    <ul class="todo"><?php foreach ($weak as $r): ?><li><?= score_badge($r['score']) ?> <a href="<?= e($r['edit']) ?>"><?= e($r['name']) ?></a><small><?= e($r['first_issue']) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
    <div class="quick">
      <a class="btn sm" href="<?= e(aurl('posts', ['a' => 'edit'])) ?>">+ New blog post</a>
      <a class="btn sm" href="<?= e(aurl('gallery')) ?>">+ Add photos</a>
      <a class="btn sm" href="<?= e(abs_url('/sitemap.xml')) ?>" target="_blank">Sitemap ↗</a>
    </div>
  </section>
</div>
<?php if (setting('seo.discourage', false)): ?><p class="alert bad">Search engines are blocked from this site. Turn this off in SEO settings when the site is ready.</p><?php endif; ?>
<?php if (!setting('site_url')): ?><p class="alert warn">Tip: set your website address (e.g. https://paramfashionacademy.com) in Business info so canonical URLs and the sitemap always use your real domain.</p><?php endif; ?>
<?php admin_page('dashboard', 'Dashboard', (string)ob_get_clean());
}

/* ===== Pages ===== */
function sec_pages(string $a): void {
    $pages = store_get('pages', []);
    $labels = ['home' => 'Home', 'about' => 'About', 'courses' => 'Courses (listing)', 'boutique' => 'Boutique', 'gallery' => 'Gallery', 'admissions' => 'Admissions & FAQ', 'blog' => 'Blog (listing)', 'contact' => 'Contact', 'privacy' => 'Privacy policy'];
    $id = (string)($_GET['id'] ?? '');
    if ($a === 'edit' && isset($pages[$id])) {
        $p = $pages[$id];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $p['title'] = clean_text($_POST['title'] ?? $p['title'], 80);
            $p['heading'] = clean_text($_POST['heading'] ?? '', 160);
            $p['intro'] = clean_text($_POST['intro'] ?? '', 600);
            $p['body'] = clean_html((string)($_POST['body'] ?? ''));
            $p['image'] = basename(clean_text($_POST['image'] ?? '', 200));
            $p['seo'] = read_seo();
            $p['updated'] = date('c');
            $pages[$id] = $p; store_put('pages', $pages);
            flash('Page saved.'); redirect(aurl('pages', ['a' => 'edit', 'id' => $id]));
        }
        ob_start(); ?>
<form method="post" class="editgrid" data-seoform>
  <?= csrf_field() ?>
  <div class="maincol">
    <section class="panel">
      <?= f_text('title', 'Page name (menu & breadcrumbs)', $p['title'], ['data-seo' => 'name', 'required' => 1]) ?>
      <?= f_text('heading', 'Main heading (H1)', $p['heading'] ?? '', ['data-seo' => 'h1']) ?>
      <?= f_text('intro', 'Intro paragraph', $p['intro'] ?? '', ['textarea' => 1, 'rows' => 3, 'data-seo' => 'intro']) ?>
      <?= f_editor('body', 'Page content', $p['body'] ?? '', 'Use Heading 2 / Heading 3 for sections. Link to your courses and other pages.') ?>
    </section>
    <?= seo_box($p['seo'] ?? [], ['path' => $p['path'], 'title' => $p['title'], 'is_home' => $id === 'home', 'min_words' => in_array($id, ['contact', 'gallery', 'blog'], true) ? 50 : 250]) ?>
  </div>
  <div class="sidecol">
    <section class="panel sticky">
      <button class="btn pri wide">Save page</button>
      <a class="btn wide ghost" href="<?= e(url($p['path'])) ?>" target="_blank">View page ↗</a>
      <p class="muted small">Last saved <?= e(nice_date($p['updated'] ?? '')) ?></p>
      <hr><?= f_image('image', 'Page image', $p['image'] ?? '', 'Shown at the top and used when shared on WhatsApp/Facebook.') ?>
    </section>
  </div>
</form>
<?php admin_page('pages', 'Edit: ' . $labels[$id], (string)ob_get_clean());
        return;
    }
    ob_start(); ?>
<section class="panel"><table class="tbl"><thead><tr><th>Page</th><th>URL</th><th>SEO</th><th>Updated</th><th></th></tr></thead><tbody>
<?php foreach ($labels as $k => $l): if (!isset($pages[$k])) continue; $p = $pages[$k]; $sc = page_score($k, $p); ?>
<tr><td><a href="<?= e(aurl('pages', ['a' => 'edit', 'id' => $k])) ?>"><b><?= e($l) ?></b></a></td><td><a href="<?= e(url($p['path'])) ?>" target="_blank"><?= e($p['path']) ?></a></td><td><?= score_badge($sc) ?></td><td><?= e(nice_date($p['updated'] ?? '')) ?></td><td><a class="btn sm" href="<?= e(aurl('pages', ['a' => 'edit', 'id' => $k])) ?>">Edit</a></td></tr>
<?php endforeach; ?></tbody></table></section>
<?php admin_page('pages', 'Pages', (string)ob_get_clean());
}

/* ===== Courses ===== */
function sec_courses(string $a): void {
    $id = (string)($_GET['id'] ?? '');
    if ($a === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') { coll_delete('courses', (string)$_POST['id']); flash('Course deleted.'); redirect(aurl('courses')); }
    if ($a === 'move' && $_SERVER['REQUEST_METHOD'] === 'POST') { move_item('courses', (string)$_POST['id'], (int)$_POST['dir']); redirect(aurl('courses')); }
    if ($a === 'edit') {
        $c = $id ? coll_find('courses', 'id', $id) : null;
        $c = array_merge(['id' => '', 'title' => '', 'slug' => '', 'status' => 'published', 'summary' => '', 'level' => '', 'duration' => '', 'fee' => '', 'fee_amount' => '', 'mode' => '', 'learn' => '', 'body' => '', 'image' => '', 'faqs' => [], 'seo' => [], 'order' => count(store_get('courses', [])) + 1], $c ?: []);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = clean_text($_POST['title'] ?? '', 120);
            if ($title === '') { flash('Course name is required.', 'bad'); redirect(aurl('courses', ['a' => 'edit', 'id' => $id])); }
            $slug = unique_slug('courses', slugify(clean_text($_POST['slug'] ?? '', 120) ?: $title), $c['id']);
            $c = coll_save('courses', [
                'id' => $c['id'], 'title' => $title, 'slug' => $slug, 'status' => ($_POST['status'] ?? '') === 'draft' ? 'draft' : 'published',
                'summary' => clean_text($_POST['summary'] ?? '', 600), 'level' => clean_text($_POST['level'] ?? '', 80), 'duration' => clean_text($_POST['duration'] ?? '', 80),
                'fee' => clean_text($_POST['fee'] ?? '', 80), 'fee_amount' => preg_replace('/[^0-9.]/', '', (string)($_POST['fee_amount'] ?? '')), 'mode' => clean_text($_POST['mode'] ?? '', 80),
                'learn' => clean_text($_POST['learn'] ?? '', 3000), 'body' => clean_html((string)($_POST['body'] ?? '')), 'image' => basename(clean_text($_POST['image'] ?? '', 200)),
                'faqs' => read_faqs('faqs'), 'seo' => read_seo(), 'order' => (int)($c['order'] ?? 99),
            ]);
            maybe_redirect_slug('/courses/', $_POST['old_slug'] ?? '', $slug);
            flash('Course saved.'); redirect(aurl('courses', ['a' => 'edit', 'id' => $c['id']]));
        }
        ob_start(); ?>
<form method="post" class="editgrid" data-seoform>
  <?= csrf_field() ?><input type="hidden" name="old_slug" value="<?= e($c['slug']) ?>">
  <div class="maincol">
    <section class="panel">
      <?= f_text('title', 'Course name (H1)', $c['title'], ['required' => 1, 'data-seo' => 'name', 'placeholder' => 'e.g. Suit Cutting & Stitching Course']) ?>
      <?= f_text('summary', 'Short summary', $c['summary'], ['textarea' => 1, 'data-seo' => 'intro', 'help' => 'Shown on course cards and at the top of the course page.']) ?>
      <div class="g3">
        <?= f_text('level', 'Level', $c['level'], ['placeholder' => 'Beginner to advanced']) ?>
        <?= f_text('duration', 'Duration', $c['duration'], ['placeholder' => 'e.g. 3 months', 'help' => 'Empty = "Flexible, ask for batches"']) ?>
        <?= f_text('mode', 'Mode', $c['mode'], ['placeholder' => 'Classroom']) ?>
        <?= f_text('fee', 'Fees (as shown)', $c['fee'], ['placeholder' => 'e.g. ₹5,000', 'help' => 'Empty = "Call for current fees"']) ?>
        <?= f_text('fee_amount', 'Fee amount for Google (number)', $c['fee_amount'], ['inputmode' => 'decimal', 'placeholder' => '5000', 'help' => 'Optional. Used in Course schema.']) ?>
      </div>
      <?= f_text('learn', "What you'll learn (one per line)", $c['learn'], ['textarea' => 1, 'rows' => 6, 'data-seo' => 'learn']) ?>
      <?= f_editor('body', 'Course description', $c['body']) ?>
    </section>
    <section class="panel"><h2>Course FAQs</h2><p class="muted small">Shown on the course page and added as FAQ schema for Google.</p><?= f_faqs('faqs', $c['faqs'] ?? []) ?></section>
    <?= seo_box($c['seo'] ?? [], ['path' => '/courses', 'slug' => $c['slug'], 'title' => $c['title'], 'min_words' => 300]) ?>
  </div>
  <div class="sidecol"><section class="panel sticky">
    <?= f_select('status', 'Status', $c['status'] ?? 'published', ['published' => 'Published', 'draft' => 'Draft (hidden)']) ?>
    <button class="btn pri wide"><?= $c['id'] ? 'Save course' : 'Create course' ?></button>
    <?php if ($c['id']): ?><a class="btn wide ghost" href="<?= e(url('/courses/' . $c['slug'])) ?>" target="_blank">View course ↗</a><?php endif; ?>
    <hr><?= f_image('image', 'Course image', $c['image']) ?>
  </section></div>
</form>
<?php if ($c['id']): ?><form method="post" action="<?= e(aurl('courses', ['a' => 'delete'])) ?>" class="danger" onsubmit="return confirm('Delete this course? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="btn sm bad">Delete course</button></form><?php endif; ?>
<?php admin_page('courses', $c['id'] ? 'Edit course' : 'New course', (string)ob_get_clean());
        return;
    }
    $all = coll_all('courses');
    ob_start(); ?>
<section class="panel"><?php if (!$all): ?><p class="muted">No courses yet.</p><?php else: ?><table class="tbl"><thead><tr><th>Order</th><th>Course</th><th>Status</th><th>SEO</th><th></th></tr></thead><tbody>
<?php foreach ($all as $i => $c): ?><tr>
  <td class="nowrap"><?= move_buttons('courses', $c['id'], $i, count($all)) ?></td>
  <td><a href="<?= e(aurl('courses', ['a' => 'edit', 'id' => $c['id']])) ?>"><b><?= e($c['title']) ?></b></a><br><small class="muted">/courses/<?= e($c['slug']) ?></small></td>
  <td><?= ($c['status'] ?? '') === 'draft' ? '<span class="tag">Draft</span>' : '<span class="tag good">Published</span>' ?></td>
  <td><?= score_badge(course_score($c)) ?></td>
  <td><a class="btn sm" href="<?= e(aurl('courses', ['a' => 'edit', 'id' => $c['id']])) ?>">Edit</a></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></section>
<?php admin_page('courses', 'Courses', (string)ob_get_clean(), '<a class="btn pri sm" href="' . e(aurl('courses', ['a' => 'edit'])) . '">+ Add course</a>');
}

/* ===== Blog posts ===== */
function sec_posts(string $a): void {
    $id = (string)($_GET['id'] ?? '');
    if ($a === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') { coll_delete('posts', (string)$_POST['id']); flash('Post deleted.'); redirect(aurl('posts')); }
    if ($a === 'edit') {
        $p = $id ? coll_find('posts', 'id', $id) : null;
        $p = array_merge(['id' => '', 'title' => '', 'slug' => '', 'status' => 'draft', 'date' => date('c'), 'excerpt' => '', 'body' => '', 'image' => '', 'seo' => []], $p ?: []);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $title = clean_text($_POST['title'] ?? '', 160);
            if ($title === '') { flash('Title is required.', 'bad'); redirect(aurl('posts', ['a' => 'edit', 'id' => $id])); }
            $slug = unique_slug('posts', slugify(clean_text($_POST['slug'] ?? '', 120) ?: $title), $p['id']);
            $date = strtotime((string)($_POST['date'] ?? '')) ?: time();
            $p = coll_save('posts', ['id' => $p['id'], 'title' => $title, 'slug' => $slug, 'status' => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
                'date' => date('c', $date), 'excerpt' => clean_text($_POST['excerpt'] ?? '', 400), 'body' => clean_html((string)($_POST['body'] ?? '')),
                'image' => basename(clean_text($_POST['image'] ?? '', 200)), 'seo' => read_seo()]);
            maybe_redirect_slug('/blog/', $_POST['old_slug'] ?? '', $slug);
            flash($p['status'] === 'published' ? 'Post published.' : 'Draft saved.'); redirect(aurl('posts', ['a' => 'edit', 'id' => $p['id']]));
        }
        ob_start(); ?>
<form method="post" class="editgrid" data-seoform>
  <?= csrf_field() ?><input type="hidden" name="old_slug" value="<?= e($p['slug']) ?>">
  <div class="maincol">
    <section class="panel">
      <?= f_text('title', 'Post title (H1)', $p['title'], ['required' => 1, 'data-seo' => 'name']) ?>
      <?= f_text('excerpt', 'Excerpt', $p['excerpt'], ['textarea' => 1, 'data-seo' => 'intro', 'help' => 'Short summary shown on the blog page and under the title.']) ?>
      <?= f_editor('body', 'Article', $p['body'], 'Use Heading 2 for main sections. Aim for 600+ words and link to a course page.') ?>
    </section>
    <?= seo_box($p['seo'] ?? [], ['path' => '/blog', 'slug' => $p['slug'], 'title' => $p['title'], 'min_words' => 600]) ?>
  </div>
  <div class="sidecol"><section class="panel sticky">
    <?= f_select('status', 'Status', $p['status'], ['draft' => 'Draft', 'published' => 'Published']) ?>
    <?= f_text('date', 'Publish date', date('Y-m-d\TH:i', strtotime($p['date'])), ['type' => 'datetime-local', 'help' => 'A future date schedules the post.']) ?>
    <button class="btn pri wide">Save post</button>
    <?php if ($p['id'] && $p['status'] === 'published'): ?><a class="btn wide ghost" href="<?= e(url('/blog/' . $p['slug'])) ?>" target="_blank">View post ↗</a><?php endif; ?>
    <hr><?= f_image('image', 'Featured image', $p['image']) ?>
  </section></div>
</form>
<?php if ($p['id']): ?><form method="post" action="<?= e(aurl('posts', ['a' => 'delete'])) ?>" class="danger" onsubmit="return confirm('Delete this post?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($p['id']) ?>"><button class="btn sm bad">Delete post</button></form><?php endif; ?>
<?php admin_page('posts', $p['id'] ? 'Edit post' : 'New post', (string)ob_get_clean());
        return;
    }
    $all = store_get('posts', []);
    usort($all, fn($x, $y) => strtotime($y['date']) <=> strtotime($x['date']));
    ob_start(); ?>
<section class="panel"><?php if (!$all): ?><p class="muted">No posts yet. Blog posts help you rank for more searches.</p><?php else: ?><table class="tbl"><thead><tr><th>Title</th><th>Status</th><th>Date</th><th>SEO</th><th></th></tr></thead><tbody>
<?php foreach ($all as $p): $sched = $p['status'] === 'published' && strtotime($p['date']) > time(); ?><tr>
  <td><a href="<?= e(aurl('posts', ['a' => 'edit', 'id' => $p['id']])) ?>"><b><?= e($p['title']) ?></b></a><br><small class="muted">/blog/<?= e($p['slug']) ?></small></td>
  <td><?= $sched ? '<span class="tag">Scheduled</span>' : ($p['status'] === 'published' ? '<span class="tag good">Published</span>' : '<span class="tag">Draft</span>') ?></td>
  <td class="nowrap"><?= e(nice_date($p['date'])) ?></td><td><?= score_badge(post_score($p)) ?></td>
  <td><a class="btn sm" href="<?= e(aurl('posts', ['a' => 'edit', 'id' => $p['id']])) ?>">Edit</a></td></tr>
<?php endforeach; ?></tbody></table><?php endif; ?></section>
<?php admin_page('posts', 'Blog posts', (string)ob_get_clean(), '<a class="btn pri sm" href="' . e(aurl('posts', ['a' => 'edit'])) . '">+ New post</a>');
}

/* ===== Gallery ===== */
function sec_gallery(string $a): void {
    $cats = ['Students', 'Stitching', 'Handwork', 'Boutique'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($a === 'add') {
            $n = 0; $errs = [];
            $files = $_FILES['images'] ?? null;
            if ($files && is_array($files['name'])) {
                foreach ($files['name'] as $i => $nm) {
                    if (($files['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
                    $r = handle_upload(['name' => $nm, 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]]);
                    if (!$r['ok']) { $errs[] = $nm . ': ' . $r['error']; continue; }
                    $cap = clean_text($_POST['caption'] ?? '', 120) ?: ucwords(str_replace('-', ' ', pathinfo($nm, PATHINFO_FILENAME)));
                    coll_save('gallery', ['image' => $r['file'], 'caption' => $cap, 'alt' => clean_text($_POST['alt'] ?? '', 200) ?: $cap . ' at ' . setting('site_name'), 'category' => in_array($_POST['category'] ?? '', $cats, true) ? $_POST['category'] : 'Students', 'link' => valid_link($_POST['link'] ?? ''), 'order' => 0]);
                    $n++;
                }
            }
            if ($n) flash("$n photo(s) added to the gallery.");
            foreach ($errs as $er) flash($er, 'bad');
            if (!$n && !$errs) flash('Please choose at least one image.', 'bad');
        } elseif ($a === 'save') {
            foreach (($_POST['g'] ?? []) as $gid => $row) {
                $it = coll_find('gallery', 'id', (string)$gid); if (!$it) continue;
                coll_save('gallery', ['id' => $it['id'], 'caption' => clean_text($row['caption'] ?? '', 120), 'alt' => clean_text($row['alt'] ?? '', 200), 'category' => in_array($row['category'] ?? '', $cats, true) ? $row['category'] : $it['category'], 'link' => valid_link($row['link'] ?? ''), 'order' => (int)($row['order'] ?? 0)]);
            }
            flash('Gallery saved.');
        } elseif ($a === 'delete') {
            coll_delete('gallery', (string)$_POST['id']); flash('Photo removed from the gallery (the file stays in the media library).');
        }
        redirect(aurl('gallery'));
    }
    $all = coll_all('gallery');
    ob_start(); ?>
<section class="panel">
  <h2>Add photos</h2>
  <form method="post" enctype="multipart/form-data" action="<?= e(aurl('gallery', ['a' => 'add'])) ?>" class="g4 addform">
    <?= csrf_field() ?>
    <label class="fld"><span class="lbl">Images (you can select many)</span><input type="file" name="images[]" accept="image/*" multiple required></label>
    <?= f_text('caption', 'Caption', '', ['placeholder' => 'e.g. Certificate day']) ?>
    <?= f_select('category', 'Category', 'Students', array_combine($cats, $cats)) ?>
    <?= f_text('link', 'Instagram reel link (optional)', '', ['placeholder' => 'https://www.instagram.com/reel/...']) ?>
    <?= f_text('alt', 'Alt text for Google', '', ['placeholder' => 'Describe the photo, e.g. student stitching a kurta in Dera Bassi']) ?>
    <div><button class="btn pri">Upload</button><small class="help">Photos are resized automatically before upload, so phone photos are fine.</small></div>
  </form>
</section>
<form method="post" action="<?= e(aurl('gallery', ['a' => 'save'])) ?>">
  <?= csrf_field() ?>
  <div class="phead"><h2><?= count($all) ?> photos</h2><button class="btn pri sm">Save all changes</button></div>
  <div class="galgrid">
  <?php foreach ($all as $g): ?>
    <div class="gitem">
      <img src="<?= e(upload_url($g['image'])) ?>" alt="" loading="lazy">
      <input name="g[<?= e($g['id']) ?>][caption]" value="<?= e($g['caption']) ?>" placeholder="Caption" aria-label="Caption">
      <input name="g[<?= e($g['id']) ?>][alt]" value="<?= e($g['alt']) ?>" placeholder="Alt text" aria-label="Alt text" class="<?= $g['alt'] ? '' : 'warn' ?>">
      <div class="g2"><select name="g[<?= e($g['id']) ?>][category]" aria-label="Category"><?php foreach ($cats as $c): ?><option<?= $g['category'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select>
      <input name="g[<?= e($g['id']) ?>][order]" value="<?= (int)$g['order'] ?>" type="number" aria-label="Order" title="Order"></div>
      <input name="g[<?= e($g['id']) ?>][link]" value="<?= e($g['link'] ?? '') ?>" placeholder="Reel link (optional)" aria-label="Link">
      <button class="linkbtn bad small" formaction="<?= e(aurl('gallery', ['a' => 'delete'])) ?>" name="id" value="<?= e($g['id']) ?>" onclick="return confirm('Remove this photo from the gallery?')">Remove</button>
    </div>
  <?php endforeach; ?>
  </div>
</form>
<?php admin_page('gallery', 'Gallery', (string)ob_get_clean());
}
function valid_link($l): string { $l = trim((string)$l); return filter_var($l, FILTER_VALIDATE_URL) && preg_match('#^https?://#', $l) ? $l : ''; }

/* ===== Media library ===== */
function sec_media(string $a): void {
    if ($a === 'json') {
        header('Content-Type: application/json');
        echo json_encode(array_map(fn($f) => ['file' => $f['file'], 'url' => upload_url($f['file'])], list_uploads()));
        exit;
    }
    if ($a === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $r = handle_upload($_FILES['file'] ?? []);
        if (isset($_POST['ajax'])) { header('Content-Type: application/json'); echo json_encode($r + (isset($r['file']) ? ['url' => upload_url($r['file'])] : [])); exit; }
        flash($r['ok'] ? 'Image uploaded.' : $r['error'], $r['ok'] ? 'ok' : 'bad');
        redirect(aurl('media'));
    }
    if ($a === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $f = basename((string)$_POST['file']);
        if ($where = image_in_use($f)) flash('This image is used in: ' . implode(', ', $where) . '. Replace it there first.', 'bad');
        elseif (delete_upload($f)) flash('Image deleted.');
        else flash('This photo came with the website and cannot be deleted here. It is simply not used if you remove it from pages and the gallery.', 'bad');
        redirect(aurl('media'));
    }
    $files = list_uploads();
    ob_start(); ?>
<section class="panel"><form method="post" enctype="multipart/form-data" action="<?= e(aurl('media', ['a' => 'upload'])) ?>" class="inline"><?= csrf_field() ?>
  <input type="file" name="file" accept="image/*" required><button class="btn pri sm">Upload image</button><small class="help">JPG, PNG, WebP or GIF up to 8 MB. Large photos are resized to 1600px wide.</small></form></section>
<div class="medgrid">
<?php foreach ($files as $f): $used = image_in_use($f['file']) || !empty($f['bundled']); ?>
  <figure class="med"><img src="<?= e(upload_url($f['file'])) ?>" alt="" loading="lazy">
  <figcaption><span title="<?= e($f['file']) ?>"><?= e($f['file']) ?></span><small><?= round($f['size'] / 1024) ?> KB<?= image_in_use($f['file']) ? ' · in use' : (!empty($f['bundled']) ? ' · built-in' : '') ?></small>
  <button type="button" class="linkbtn small" data-copy="<?= e(abs_url(upload_url($f['file']))) ?>">Copy URL</button>
  <?php if (!$used): ?><form method="post" action="<?= e(aurl('media', ['a' => 'delete'])) ?>" onsubmit="return confirm('Delete this image permanently?')"><?= csrf_field() ?><input type="hidden" name="file" value="<?= e($f['file']) ?>"><button class="linkbtn bad small">Delete</button></form><?php endif; ?>
  </figcaption></figure>
<?php endforeach; ?>
</div>
<?php admin_page('media', 'Media library', (string)ob_get_clean());
}
function image_in_use(string $f): array {
    $where = [];
    foreach (store_get('pages', []) as $p) if (($p['image'] ?? '') === $f || ($p['seo']['og_image'] ?? '') === $f || (strpos($p['body'] ?? '', '/uploads/' . $f) !== false || strpos($p['body'] ?? '', '/media/' . $f) !== false)) $where[] = 'page "' . $p['title'] . '"';
    foreach (store_get('courses', []) as $c) if (($c['image'] ?? '') === $f || ($c['seo']['og_image'] ?? '') === $f || (strpos($c['body'] ?? '', '/uploads/' . $f) !== false || strpos($c['body'] ?? '', '/media/' . $f) !== false)) $where[] = 'course "' . $c['title'] . '"';
    foreach (store_get('posts', []) as $p) if (($p['image'] ?? '') === $f || ($p['seo']['og_image'] ?? '') === $f || (strpos($p['body'] ?? '', '/uploads/' . $f) !== false || strpos($p['body'] ?? '', '/media/' . $f) !== false)) $where[] = 'post "' . $p['title'] . '"';
    foreach (store_get('gallery', []) as $g) if ($g['image'] === $f) { $where[] = 'gallery'; break; }
    if (setting('seo.default_og_image') === $f) $where[] = 'SEO settings';
    if (setting('logo') === $f) $where[] = 'logo';
    return $where;
}

/* ===== Enquiries ===== */
function sec_enquiries(string $a): void {
    if ($a === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Name', 'Phone', 'Course', 'Timing', 'Message', 'Status', 'Note']);
        $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v;
        foreach (array_reverse(store_get('enquiries', [])) as $x) fputcsv($out, array_map($safe, [date('Y-m-d H:i', strtotime($x['created'])), $x['name'], $x['phone'], $x['course'], $x['timing'] ?? '', $x['message'], $x['status'], $x['note'] ?? '']));
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (string)($_POST['id'] ?? '');
        if ($a === 'delete') { coll_delete('enquiries', $id); flash('Enquiry deleted.'); }
        if ($a === 'status') {
            $st = in_array($_POST['status'] ?? '', ['new', 'contacted', 'joined', 'closed'], true) ? $_POST['status'] : 'contacted';
            coll_save('enquiries', ['id' => $id, 'status' => $st, 'note' => clean_text($_POST['note'] ?? '', 500)]); flash('Enquiry updated.');
        }
        redirect(aurl('enquiries', ['f' => $_GET['f'] ?? '']));
    }
    $f = (string)($_GET['f'] ?? '');
    $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
    $all = store_get('enquiries', []);
    usort($all, fn($x, $y) => strcmp($y['created'] ?? '', $x['created'] ?? ''));
    $rows = array_filter($all, fn($x) => ($f === '' || ($x['status'] ?? '') === $f) && ($q === '' || mb_strpos(mb_strtolower($x['name'] . ' ' . $x['phone'] . ' ' . $x['course'] . ' ' . $x['message']), $q) !== false));
    $counts = array_count_values(array_map(fn($x) => $x['status'] ?? 'new', $all));
    $labels = ['' => 'All', 'new' => 'New', 'contacted' => 'Contacted', 'joined' => 'Joined', 'closed' => 'Closed'];
    ob_start(); ?>
<div class="filters">
  <?php foreach ($labels as $k => $l): ?><a class="chip<?= $f === $k ? ' on' : '' ?>" href="<?= e(aurl('enquiries', ['f' => $k])) ?>"><?= e($l) ?> <small><?= $k === '' ? count($all) : ($counts[$k] ?? 0) ?></small></a><?php endforeach; ?>
  <form class="search"><input type="hidden" name="s" value="enquiries"><input type="hidden" name="f" value="<?= e($f) ?>"><input name="q" value="<?= e($q) ?>" placeholder="Search name, phone…" aria-label="Search"></form>
</div>
<?php if (!$rows): ?><section class="panel"><p class="muted">No enquiries here yet.</p></section><?php endif; ?>
<div class="enqlist">
<?php foreach ($rows as $x): $wa = 'https://wa.me/91' . substr(preg_replace('/\D/', '', $x['phone']), -10) . '?text=' . rawurlencode('Sat Sri Akal ' . $x['name'] . ', this is ' . setting('site_name') . ' about your enquiry for ' . $x['course'] . '.'); ?>
  <article class="panel enq <?= e($x['status'] ?? 'new') ?>">
    <div class="enqtop"><div><b><?= e($x['name']) ?></b> <span class="tag <?= ($x['status'] ?? '') === 'new' ? 'hot' : '' ?>"><?= e(ucfirst($x['status'] ?? 'new')) ?></span><br><small class="muted"><?= e(date('j M Y, g:i a', strtotime($x['created']))) ?><?= !empty($x['source']) ? ' · from ' . e($x['source']) . ' form' : '' ?></small></div>
      <div class="acts"><a class="btn sm" href="<?= e(tel_link($x['phone'])) ?>">Call <?= e($x['phone']) ?></a><a class="btn sm wa" href="<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a></div></div>
    <p><b><?= e($x['course']) ?></b><?= !empty($x['timing']) ? ' · ' . e($x['timing']) : '' ?></p>
    <?php if (!empty($x['message'])): ?><p class="msg"><?= nl2br(e($x['message'])) ?></p><?php endif; ?>
    <form method="post" action="<?= e(aurl('enquiries', ['a' => 'status', 'f' => $f])) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($x['id']) ?>">
      <select name="status" aria-label="Status"><?php foreach (['new', 'contacted', 'joined', 'closed'] as $st): ?><option value="<?= $st ?>"<?= ($x['status'] ?? '') === $st ? ' selected' : '' ?>><?= ucfirst($st) ?></option><?php endforeach; ?></select>
      <input name="note" value="<?= e($x['note'] ?? '') ?>" placeholder="Private note" aria-label="Note"><button class="btn sm">Update</button>
      <button class="linkbtn bad small" formaction="<?= e(aurl('enquiries', ['a' => 'delete', 'f' => $f])) ?>" onclick="return confirm('Delete this enquiry?')">Delete</button></form>
  </article>
<?php endforeach; ?>
</div>
<?php admin_page('enquiries', 'Enquiries', (string)ob_get_clean(), '<a class="btn sm" href="' . e(aurl('enquiries', ['a' => 'csv'])) . '">Export to Excel (CSV)</a>');
}

/* ===== FAQs ===== */
function sec_faqs(string $a): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $s = store_get('settings', []); $s['faqs'] = read_faqs('faqs'); store_put('settings', $s);
        flash('FAQs saved.'); redirect(aurl('faqs'));
    }
    ob_start(); ?>
<form method="post" class="panel"><?= csrf_field() ?>
  <p class="muted">These questions appear on the Admissions page (all) and the Home page (first five), and are sent to Google as FAQ schema.</p>
  <?= f_faqs('faqs', setting('faqs', [])) ?>
  <p><button class="btn pri">Save FAQs</button></p>
</form>
<?php admin_page('faqs', 'FAQs', (string)ob_get_clean());
}

/* ===== Business info ===== */
function sec_settings(string $a): void {
    $s = store_get('settings', []);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = fn($k, $m = 200) => clean_text($_POST[$k] ?? '', $m);
        $url = rtrim($t('site_url'), '/');
        $s = array_replace_recursive($s, [
            'site_name' => $t('site_name', 80) ?: 'Param Fashion Academy', 'tagline' => $t('tagline', 120), 'site_url' => filter_var($url, FILTER_VALIDATE_URL) ? $url : '',
            'city' => $t('city', 60), 'phone' => $t('phone', 20), 'phone2' => $t('phone2', 20), 'whatsapp' => $t('whatsapp', 20), 'email' => filter_var($t('email'), FILTER_VALIDATE_EMAIL) ?: '',
            'notify_email' => filter_var($t('notify_email'), FILTER_VALIDATE_EMAIL) ?: '',
            'address' => ['street' => $t('street'), 'city' => $t('acity', 60), 'state' => $t('state', 60), 'pin' => preg_replace('/\D/', '', $t('pin', 10))],
            'hours' => $t('hours', 400), 'map_link' => valid_link($_POST['map_link'] ?? ''), 'geo' => ['lat' => preg_replace('/[^0-9.\-]/', '', $t('lat', 20)), 'lng' => preg_replace('/[^0-9.\-]/', '', $t('lng', 20))],
            'logo' => basename($t('logo')), 'announcement' => $t('announcement', 160),
            'social' => ['instagram' => valid_link($_POST['instagram'] ?? ''), 'instagram2' => valid_link($_POST['instagram2'] ?? ''), 'facebook' => valid_link($_POST['facebook'] ?? ''), 'youtube' => valid_link($_POST['youtube'] ?? '')],
        ]);
        $embed = trim((string)($_POST['map_embed'] ?? ''));
        if (preg_match('#src="([^"]+)"#', $embed, $m)) $embed = html_entity_decode($m[1]);
        $s['map_embed'] = preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed\?#', $embed) ? $embed : '';
        // opening hours for schema
        $hs = [];
        foreach (($_POST['hs'] ?? []) as $row) {
            $days = array_values(array_intersect($row['days'] ?? [], ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']));
            if ($days && preg_match('/^\d\d:\d\d$/', $row['opens'] ?? '') && preg_match('/^\d\d:\d\d$/', $row['closes'] ?? '')) $hs[] = ['days' => $days, 'opens' => $row['opens'], 'closes' => $row['closes']];
        }
        $s['hours_schema'] = $hs;
        store_put('settings', $s); flash('Business info saved.'); redirect(aurl('settings'));
    }
    $g = fn($k, $d = '') => setting($k, $d);
    $hs = $g('hours_schema', []) ?: [['days' => [], 'opens' => '', 'closes' => '']];
    $hs[] = ['days' => [], 'opens' => '', 'closes' => ''];
    $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    ob_start(); ?>
<form method="post"><?= csrf_field() ?>
<div class="cols">
  <section class="panel"><h2>Business</h2>
    <?= f_text('site_name', 'Business name', $g('site_name'), ['required' => 1]) ?>
    <?= f_text('tagline', 'Tagline', $g('tagline'), ['help' => 'Used in the home page title.']) ?>
    <?= f_text('site_url', 'Website address', $g('site_url'), ['placeholder' => 'https://www.paramfashionacademy.com', 'help' => 'Your real domain, with https. Used for canonical URLs and the sitemap.']) ?>
    <?= f_text('announcement', 'Top announcement bar', $g('announcement'), ['help' => 'Leave empty to hide.']) ?>
    <?= f_image('logo', 'Logo (optional)', $g('logo')) ?>
  </section>
  <section class="panel"><h2>Contact</h2>
    <div class="g2"><?= f_text('phone', 'Main phone', $g('phone'), ['required' => 1]) ?><?= f_text('phone2', 'Second phone', $g('phone2')) ?></div>
    <div class="g2"><?= f_text('whatsapp', 'WhatsApp number', $g('whatsapp')) ?><?= f_text('email', 'Public email', $g('email'), ['type' => 'email']) ?></div>
    <?= f_text('notify_email', 'Email me new enquiries at', $g('notify_email'), ['type' => 'email', 'help' => 'Optional. Needs PHP mail on your hosting (works on most cPanel hosts).']) ?>
    <?= f_text('street', 'Street address', $g('address.street')) ?>
    <div class="g3"><?= f_text('acity', 'City', $g('address.city')) ?><?= f_text('state', 'State', $g('address.state')) ?><?= f_text('pin', 'PIN code', $g('address.pin')) ?></div>
    <?= f_text('city', 'City name used in titles', $g('city')) ?>
  </section>
</div>
<div class="cols">
  <section class="panel"><h2>Location &amp; hours</h2>
    <?= f_text('hours', 'Opening hours (shown on site)', $g('hours'), ['textarea' => 1, 'placeholder' => "Mon–Sat: 10:00 am – 6:00 pm\nSunday: closed"]) ?>
    <p class="lbl">Opening hours for Google (schema)</p>
    <?php foreach ($hs as $i => $r): ?>
      <div class="hrow"><div class="days"><?php foreach ($days as $d): ?><label><input type="checkbox" name="hs[<?= $i ?>][days][]" value="<?= $d ?>"<?= in_array($d, $r['days'], true) ? ' checked' : '' ?>><?= substr($d, 0, 3) ?></label><?php endforeach; ?></div>
      <input type="time" name="hs[<?= $i ?>][opens]" value="<?= e($r['opens']) ?>" aria-label="Opens"> – <input type="time" name="hs[<?= $i ?>][closes]" value="<?= e($r['closes']) ?>" aria-label="Closes"></div>
    <?php endforeach; ?>
    <?= f_text('map_link', 'Google Maps link', $g('map_link'), ['help' => 'Open your business on Google Maps → Share → Copy link.']) ?>
    <?= f_text('map_embed', 'Google Maps embed code', $g('map_embed'), ['textarea' => 1, 'help' => 'Google Maps → Share → Embed a map → copy HTML and paste here. Shows a map on the Contact page.']) ?>
    <div class="g2"><?= f_text('lat', 'Latitude', $g('geo.lat'), ['placeholder' => '30.5872']) ?><?= f_text('lng', 'Longitude', $g('geo.lng'), ['placeholder' => '76.8457']) ?></div>
  </section>
  <section class="panel"><h2>Social profiles</h2>
    <?= f_text('instagram', 'Instagram', $g('social.instagram')) ?>
    <?= f_text('instagram2', 'Second Instagram (handwork)', $g('social.instagram2')) ?>
    <?= f_text('facebook', 'Facebook', $g('social.facebook')) ?>
    <?= f_text('youtube', 'YouTube', $g('social.youtube')) ?>
    <p class="muted small">These are linked in the footer and told to Google (sameAs) so it connects your profiles to your business.</p>
  </section>
</div>
<p><button class="btn pri">Save business info</button></p>
</form>
<?php admin_page('settings', 'Business info', (string)ob_get_clean());
}

/* ===== SEO settings ===== */
function sec_seo(string $a): void {
    $s = store_get('settings', []);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = fn($k, $m = 300) => clean_text($_POST[$k] ?? '', $m);
        $ga = $t('ga4_id', 30);
        $s['seo'] = array_merge($s['seo'] ?? [], [
            'separator' => in_array($_POST['separator'] ?? '|', ['|', '-', '–', '·', '•', '»'], true) ? $_POST['separator'] : '|',
            'title_template' => $t('title_template', 120) ?: '%title% %sep% %site%', 'home_title_template' => $t('home_title_template', 120) ?: '%site% %sep% %tagline%',
            'default_description' => $t('default_description', 320), 'default_og_image' => basename($t('default_og_image')), 'alternate_name' => $t('alternate_name', 80),
            'areas_served' => $t('areas_served', 400), 'price_range' => $t('price_range', 10),
            'ga4_id' => preg_match('/^G-[A-Z0-9]+$/i', $ga) ? strtoupper($ga) : '',
            'verify_google' => preg_replace('/[^A-Za-z0-9_\-]/', '', extract_meta($_POST['verify_google'] ?? '')), 'verify_bing' => preg_replace('/[^A-Za-z0-9_\-]/', '', extract_meta($_POST['verify_bing'] ?? '')), 'verify_pinterest' => preg_replace('/[^A-Za-z0-9_\-]/', '', extract_meta($_POST['verify_pinterest'] ?? '')),
            'robots_txt' => substr(str_replace("\r", '', (string)($_POST['robots_txt'] ?? '')), 0, 5000),
            'head_code' => substr((string)($_POST['head_code'] ?? ''), 0, 10000),
            'discourage' => !empty($_POST['discourage']),
        ]);
        store_put('settings', $s); flash('SEO settings saved.'); redirect(aurl('seo'));
    }
    $g = fn($k, $d = '') => setting('seo.' . $k, $d);
    ob_start(); ?>
<form method="post"><?= csrf_field() ?>
<div class="cols">
  <section class="panel"><h2>Titles &amp; descriptions</h2>
    <?= f_select('separator', 'Title separator', $g('separator', '|'), ['|' => '|', '-' => '-', '–' => '–', '·' => '·', '•' => '•', '»' => '»']) ?>
    <?= f_text('title_template', 'Default title for pages', $g('title_template'), ['help' => 'Used when a page has no SEO title. Variables: %title% %site% %sep% %tagline% %city%']) ?>
    <?= f_text('home_title_template', 'Home page title (if not set on the page)', $g('home_title_template')) ?>
    <?= f_text('default_description', 'Default meta description', $g('default_description'), ['textarea' => 1, 'data-count' => '160']) ?>
    <?= f_image('default_og_image', 'Default social share image', $g('default_og_image'), 'Used when a page has no image of its own.') ?>
  </section>
  <section class="panel"><h2>Local business (schema)</h2>
    <?= f_text('alternate_name', 'Also known as', $g('alternate_name')) ?>
    <?= f_text('areas_served', 'Areas served (comma separated)', $g('areas_served'), ['textarea' => 1, 'help' => 'Helps Google show you for searches in nearby towns.']) ?>
    <?= f_text('price_range', 'Price range', $g('price_range'), ['placeholder' => '₹₹']) ?>
    <p class="muted small">Name, address, phone, hours, map and social links come from <a href="<?= e(aurl('settings')) ?>">Business info</a>. Each page also gets breadcrumbs, and courses, posts and FAQs get their own schema automatically.</p>
    <p><a class="btn sm" href="https://search.google.com/test/rich-results?url=<?= rawurlencode(abs_url('/')) ?>" target="_blank" rel="noopener">Test in Google Rich Results ↗</a></p>
  </section>
</div>
<div class="cols">
  <section class="panel"><h2>Google &amp; tracking</h2>
    <?= f_text('ga4_id', 'Google Analytics 4 measurement ID', $g('ga4_id'), ['placeholder' => 'G-XXXXXXXXXX']) ?>
    <?= f_text('verify_google', 'Google Search Console verification', $g('verify_google'), ['placeholder' => 'Paste the code or the whole meta tag']) ?>
    <?= f_text('verify_bing', 'Bing Webmaster verification', $g('verify_bing')) ?>
    <?= f_text('verify_pinterest', 'Pinterest verification', $g('verify_pinterest')) ?>
    <?= f_text('head_code', 'Extra code in <head> (advanced)', $g('head_code'), ['textarea' => 1, 'rows' => 3, 'help' => 'For Meta Pixel or other trusted scripts only.']) ?>
  </section>
  <section class="panel"><h2>Crawling</h2>
    <?= f_text('robots_txt', 'robots.txt', $g('robots_txt'), ['textarea' => 1, 'rows' => 6, 'help' => 'The sitemap line is added automatically.']) ?>
    <p><a class="btn sm" href="<?= e(abs_url('/robots.txt')) ?>" target="_blank">View robots.txt ↗</a> <a class="btn sm" href="<?= e(abs_url('/sitemap.xml')) ?>" target="_blank">View sitemap.xml ↗</a></p>
    <p class="muted small">Submit <code><?= e(abs_url('/sitemap.xml')) ?></code> in Google Search Console → Sitemaps.</p>
    <?= f_check('discourage', 'Hide the whole site from search engines', $g('discourage', false), 'Only while building. Leave unticked when live.') ?>
  </section>
</div>
<p><button class="btn pri">Save SEO settings</button></p>
</form>
<?php admin_page('seo', 'SEO settings', (string)ob_get_clean());
}
function extract_meta($v): string { $v = (string)$v; return preg_match('/content="([^"]+)"/', $v, $m) ? $m[1] : trim($v); }

/* ===== Redirects ===== */
function sec_redirects(string $a): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $list = store_get('redirects', []);
        if ($a === 'add') {
            $from = '/' . trim(strtolower(clean_text($_POST['from'] ?? '', 300)), '/');
            $to = clean_text($_POST['to'] ?? '', 500);
            $from = parse_url($from, PHP_URL_PATH) ?: '/';
            if (!preg_match('#^(/|https?://)#', $to)) $to = '/' . ltrim($to, '/');
            if ($from === $to) flash('From and To cannot be the same.', 'bad');
            else { $list[] = ['id' => bin2hex(random_bytes(4)), 'from' => $from, 'to' => $to, 'code' => in_array((int)$_POST['code'], [301, 302, 410], true) ? (int)$_POST['code'] : 301]; store_put('redirects', $list); flash('Redirect added.'); }
        }
        if ($a === 'delete') { store_put('redirects', array_values(array_filter($list, fn($r) => $r['id'] !== $_POST['id']))); flash('Redirect removed.'); }
        redirect(aurl('redirects'));
    }
    $list = store_get('redirects', []);
    ob_start(); ?>
<section class="panel"><h2>Add redirect</h2>
<form method="post" action="<?= e(aurl('redirects', ['a' => 'add'])) ?>" class="g4"><?= csrf_field() ?>
  <?= f_text('from', 'Old URL path', '', ['placeholder' => '/old-page', 'required' => 1]) ?>
  <?= f_text('to', 'New URL', '', ['placeholder' => '/courses']) ?>
  <?= f_select('code', 'Type', '301', ['301' => '301 – moved permanently', '302' => '302 – temporary', '410' => '410 – deleted']) ?>
  <div><button class="btn pri">Add</button></div>
</form>
<p class="muted small">When you change a course or post URL, a 301 redirect is added for you automatically, so old links and Google rankings keep working.</p></section>
<section class="panel"><table class="tbl"><thead><tr><th>From</th><th>To</th><th>Type</th><th></th></tr></thead><tbody>
<?php foreach ($list as $r): ?><tr><td><code><?= e($r['from']) ?></code></td><td><code><?= e($r['to']) ?></code></td><td><?= (int)$r['code'] ?></td>
<td><form method="post" action="<?= e(aurl('redirects', ['a' => 'delete'])) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>"><button class="linkbtn bad small">Remove</button></form></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="4" class="muted">No redirects.</td></tr><?php endif; ?>
</tbody></table></section>
<?php admin_page('redirects', 'Redirects', (string)ob_get_clean());
}
function maybe_redirect_slug(string $prefix, $old, string $new): void {
    $old = (string)$old;
    if ($old === '' || $old === $new) return;
    $list = array_values(array_filter(store_get('redirects', []), fn($r) => $r['from'] !== $prefix . $new));
    $list[] = ['id' => bin2hex(random_bytes(4)), 'from' => $prefix . $old, 'to' => $prefix . $new, 'code' => 301];
    store_put('redirects', $list);
    flash('URL changed, so a 301 redirect from ' . $prefix . $old . ' was added.');
}

/* ===== SEO audit ===== */
function page_score(string $id, array $p): int { return page_analysis($id, $p)['score']; }
function page_analysis(string $id, array $p): array {
    $seo = $p['seo'] ?? [];
    return seo_analyze(['focus' => $seo['focus'] ?? '', 'title' => seo_title($p['title'], $seo, $id === 'home'), 'description' => ($seo['description'] ?? '') ?: ($p['intro'] ?? ''),
        'slug' => trim($p['path'], '/'), 'fixed_url' => true, 'content' => '<p>' . e($p['heading'] ?? '') . ' ' . e($p['intro'] ?? '') . '</p>' . ($p['body'] ?? ''), 'intro' => $p['intro'] ?? '', 'is_home' => $id === 'home',
        'min_words' => in_array($id, ['contact', 'gallery', 'blog'], true) ? 50 : 250, 'image' => ($seo['og_image'] ?? '') ?: ($p['image'] ?? ''), 'has_internal' => in_array($id, ['contact', 'gallery', 'blog', 'courses', 'admissions'], true)]);
}
function course_analysis(array $c): array {
    $seo = $c['seo'] ?? [];
    return seo_analyze(['focus' => $seo['focus'] ?? '', 'title' => seo_title($c['title'], $seo), 'description' => ($seo['description'] ?? '') ?: ($c['summary'] ?? ''), 'slug' => $c['slug'],
        'content' => '<p>' . e($c['summary'] ?? '') . '</p>' . ($c['body'] ?? '') . '<p>' . e($c['learn'] ?? '') . '</p>', 'intro' => $c['summary'] ?? '', 'min_words' => 300, 'image' => ($seo['og_image'] ?? '') ?: ($c['image'] ?? '')]);
}
function course_score(array $c): int { return course_analysis($c)['score']; }
function post_analysis(array $p): array {
    $seo = $p['seo'] ?? [];
    return seo_analyze(['focus' => $seo['focus'] ?? '', 'title' => seo_title($p['title'], $seo), 'description' => ($seo['description'] ?? '') ?: ($p['excerpt'] ?? ''), 'slug' => $p['slug'],
        'content' => ($p['body'] ?? ''), 'intro' => $p['excerpt'] ?? '', 'min_words' => 600, 'image' => ($seo['og_image'] ?? '') ?: ($p['image'] ?? '')]);
}
function post_score(array $p): int { return post_analysis($p)['score']; }
function audit_rows(): array {
    $rows = [];
    $titles = [];
    foreach (store_get('pages', []) as $id => $p) {
        $r = page_analysis($id, $p);
        $rows[] = ['name' => $p['title'], 'type' => 'Page', 'url' => $p['path'], 'edit' => aurl('pages', ['a' => 'edit', 'id' => $id]), 'score' => $r['score'], 'checks' => $r['checks'], 'title' => seo_title($p['title'], $p['seo'] ?? [], $id === 'home'), 'noindex' => !empty($p['seo']['noindex'])];
    }
    foreach (store_get('courses', []) as $c) {
        $r = course_analysis($c);
        $rows[] = ['name' => $c['title'], 'type' => 'Course', 'url' => '/courses/' . $c['slug'], 'edit' => aurl('courses', ['a' => 'edit', 'id' => $c['id']]), 'score' => $r['score'], 'checks' => $r['checks'], 'title' => seo_title($c['title'], $c['seo'] ?? []), 'noindex' => !empty($c['seo']['noindex']) || ($c['status'] ?? '') === 'draft'];
    }
    foreach (store_get('posts', []) as $p) {
        $r = post_analysis($p);
        $rows[] = ['name' => $p['title'], 'type' => 'Post', 'url' => '/blog/' . $p['slug'], 'edit' => aurl('posts', ['a' => 'edit', 'id' => $p['id']]), 'score' => $r['score'], 'checks' => $r['checks'], 'title' => seo_title($p['title'], $p['seo'] ?? []), 'noindex' => !empty($p['seo']['noindex']) || $p['status'] !== 'published'];
    }
    foreach ($rows as $r) $titles[mb_strtolower($r['title'])][] = $r['name'];
    foreach ($rows as &$r) {
        $fails = array_values(array_filter($r['checks'], fn($c) => !$c[0]));
        if (count($titles[mb_strtolower($r['title'])]) > 1) array_unshift($fails, [false, 'Same SEO title as another page']);
        $r['issues'] = array_map(fn($c) => $c[1], $fails);
        $r['first_issue'] = $r['issues'][0] ?? '';
    }
    usort($rows, fn($x, $y) => $x['score'] <=> $y['score']);
    return $rows;
}
function sec_audit(string $a): void {
    $rows = audit_rows();
    $live = array_values(array_filter($rows, fn($r) => !$r['noindex']));
    $avg = $live ? (int)round(array_sum(array_column($live, 'score')) / count($live)) : 0;
    $g = count(array_filter($live, fn($r) => $r['score'] >= 80)); $o = count(array_filter($live, fn($r) => $r['score'] >= 50 && $r['score'] < 80)); $b = count($live) - $g - $o;
    usort($rows, fn($x, $y) => [$x['noindex'], $x['score']] <=> [$y['noindex'], $y['score']]);
    $site = [
        [setting('site_url') !== '', 'Website address set in Business info'],
        [!setting('seo.discourage', false), 'Search engines allowed to index the site'],
        [setting('seo.verify_google') !== '', 'Google Search Console verified'],
        [setting('seo.ga4_id') !== '', 'Google Analytics connected'],
        [setting('map_link') !== '', 'Google Maps link added'],
        [setting('geo.lat') !== '' && setting('geo.lng') !== '', 'Latitude / longitude set (local SEO)'],
        [(bool)setting('hours_schema', []), 'Opening hours set for Google'],
        [setting('seo.default_og_image') !== '', 'Default social image set'],
        [count(published_posts()) >= 4, 'At least 4 published blog posts'],
        [!array_filter(store_get('gallery', []), fn($x) => trim($x['alt'] ?? '') === ''), 'Every gallery photo has alt text'],
    ];
    ob_start(); ?>
<div class="stats">
  <div class="stat"><b><?= $avg ?><small>/100</small></b><span>Average score</span></div>
  <div class="stat"><b class="cg"><?= $g ?></b><span>Good (80+)</span></div>
  <div class="stat"><b class="co"><?= $o ?></b><span>Needs work</span></div>
  <div class="stat"><b class="cb"><?= $b ?></b><span>Poor (&lt;50)</span></div>
</div>
<div class="cols">
<section class="panel"><h2>Site checklist</h2><ul class="checklist"><?php foreach ($site as [$ok, $l]): ?><li class="<?= $ok ? 'ok' : 'no' ?>"><?= e($l) ?></li><?php endforeach; ?></ul></section>
<section class="panel"><h2>Next steps for ranking</h2><ol class="muted">
  <li>Verify the site in <a href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console</a> and submit the sitemap.</li>
  <li>Create or claim your <a href="https://business.google.com/" target="_blank" rel="noopener">Google Business Profile</a> with the same name, address and phone as this site.</li>
  <li>Ask happy students to leave Google reviews.</li>
  <li>Publish one helpful blog post every 2–4 weeks.</li>
  <li>Add the website link to your Instagram bio.</li>
</ol></section>
</div>
<section class="panel"><h2>All pages</h2><div class="tblwrap"><table class="tbl"><thead><tr><th>Score</th><th>Page</th><th>Type</th><th>Issues to fix</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= $r['noindex'] ? '<span class="tag">Hidden</span>' : score_badge($r['score']) ?></td><td><b><?= e($r['name']) ?></b><br><small class="muted"><?= e($r['url']) ?><?= $r['noindex'] ? ' · hidden from Google' : '' ?></small></td><td><?= e($r['type']) ?></td>
<td><?php if (!$r['issues']): ?><span class="muted">None</span><?php else: ?><ul class="issues"><?php foreach (array_slice($r['issues'], 0, 4) as $i): ?><li><?= e($i) ?></li><?php endforeach; ?></ul><?php endif; ?></td>
<td><a class="btn sm" href="<?= e($r['edit']) ?>">Fix</a></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php admin_page('audit', 'SEO audit', (string)ob_get_clean());
}

/* ===== Account ===== */
function sec_account(string $a): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $users = store_get('users', []);
        foreach ($users as &$u) if ($u['username'] === admin_user()) {
            if (!password_verify((string)($_POST['current'] ?? ''), $u['hash'])) { flash('Current password is wrong.', 'bad'); break; }
            $np = (string)($_POST['new'] ?? '');
            if (strlen($np) < 8) { flash('New password must be at least 8 characters.', 'bad'); break; }
            if ($np !== ($_POST['new2'] ?? '')) { flash('New passwords do not match.', 'bad'); break; }
            $u['hash'] = password_hash($np, PASSWORD_DEFAULT);
            store_put('users', $users); session_regenerate_id(true); flash('Password changed.');
            break;
        }
        redirect(aurl('account'));
    }
    ob_start(); ?>
<form method="post" class="panel narrowp"><?= csrf_field() ?><h2>Change password</h2>
  <p class="muted">Signed in as <b><?= e(admin_user()) ?></b>.</p>
  <?= f_text('current', 'Current password', '', ['type' => 'password', 'required' => 1]) ?>
  <?= f_text('new', 'New password (8+ characters)', '', ['type' => 'password', 'required' => 1]) ?>
  <?= f_text('new2', 'Repeat new password', '', ['type' => 'password', 'required' => 1]) ?>
  <button class="btn pri">Change password</button>
</form>
<section class="panel narrowp"><h2>Forgot your password?</h2><p class="muted small">Using your hosting File Manager, delete the file <code>data/users.json</code>. The next time you open /admin you can create a new account. Your content is not affected.</p></section>
<?php admin_page('account', 'My account', (string)ob_get_clean());
}

/* ===== shared ===== */
function move_item(string $coll, string $id, int $dir): void {
    $items = coll_all($coll);
    foreach ($items as $i => $it) if ($it['id'] === $id) {
        $j = $i + ($dir < 0 ? -1 : 1);
        if (!isset($items[$j])) return;
        [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        break;
    }
    foreach ($items as $i => &$it) $it['order'] = $i + 1;
    store_put($coll, array_values($items));
}
function move_buttons(string $coll, string $id, int $i, int $n): string {
    $f = fn($dir, $lbl, $dis) => '<form method="post" action="' . e(aurl($coll, ['a' => 'move'])) . '" class="mv">' . csrf_field() . '<input type="hidden" name="id" value="' . e($id) . '"><input type="hidden" name="dir" value="' . $dir . '"><button class="iconbtn" aria-label="Move ' . ($dir < 0 ? 'up' : 'down') . '"' . ($dis ? ' disabled' : '') . '>' . $lbl . '</button></form>';
    return $f(-1, '↑', $i === 0) . $f(1, '↓', $i === $n - 1);
}
