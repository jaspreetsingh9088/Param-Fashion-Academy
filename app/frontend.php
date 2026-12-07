<?php
/** Public page handlers. Each builds SEO meta + body and renders the layout. */

function render_page(array $meta, string $body, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // Let Vercel's CDN cache public pages briefly (admin edits show within a minute)
    if ($status === 200 && $_SERVER['REQUEST_METHOD'] === 'GET' && empty($_GET) && session_status() !== PHP_SESSION_ACTIVE) {
        header('Cache-Control: public, max-age=0, s-maxage=60, stale-while-revalidate=600');
    } else {
        header('Cache-Control: no-store');
    }
    echo view('layout', ['meta' => $meta, 'body' => $body]);
}
function page_data(string $id): array { return store_get('pages', [])[$id] ?? []; }

function page_home(): void {
    $p = page_data('home');
    $courses = array_values(array_filter(coll_all('courses'), fn($c) => ($c['status'] ?? 'published') === 'published'));
    $gallery = array_slice(coll_all('gallery'), 0, 10);
    $posts = array_slice(published_posts(), 0, 3);
    $faqs = array_slice(setting('faqs', []), 0, 5);
    $body = view('home', compact('p', 'courses', 'gallery', 'posts', 'faqs'));
    $schema = [];
    if ($courses) $schema[] = ['@type' => 'ItemList', 'name' => 'Courses', 'itemListElement' => array_map(fn($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => abs_url('/courses/' . $c['slug']), 'name' => $c['title']], $courses, array_keys($courses))];
    if ($f = schema_faq($faqs)) $schema[] = $f;
    render_page(['title' => $p['title'] ?? 'Home', 'seo' => $p['seo'] ?? [], 'description' => $p['intro'] ?? '', 'path' => '/', 'image' => $p['image'] ?? '', 'isHome' => true, 'schema' => $schema, 'nav' => 'home'], $body);
}

function page_static(string $id): void {
    $p = page_data($id);
    if (!$p) { page_404(); return; }
    $extra = [];
    if ($id === 'boutique') $extra['gallery'] = array_values(array_filter(coll_all('gallery'), fn($g) => in_array($g['category'] ?? '', ['Boutique', 'Handwork'], true)));
    if ($id === 'about') $extra['gallery'] = array_values(array_filter(coll_all('gallery'), fn($g) => ($g['category'] ?? '') === 'Students'));
    $body = view('page', ['p' => $p, 'id' => $id] + $extra);
    render_page(['title' => $p['title'], 'seo' => $p['seo'] ?? [], 'description' => $p['intro'] ?? '', 'path' => $p['path'], 'image' => $p['image'] ?? '',
        'breadcrumbs' => [['Home', '/'], [$p['title'], $p['path']]], 'nav' => $id], $body);
}

function page_courses(): void {
    $p = page_data('courses');
    $courses = array_values(array_filter(coll_all('courses'), fn($c) => ($c['status'] ?? 'published') === 'published'));
    $body = view('courses', compact('p', 'courses'));
    $schema = [['@type' => 'ItemList', 'itemListElement' => array_map(fn($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'item' => schema_course($c)], $courses, array_keys($courses))]];
    render_page(['title' => $p['title'], 'seo' => $p['seo'] ?? [], 'description' => $p['intro'] ?? '', 'path' => '/courses', 'image' => $p['image'] ?? '',
        'breadcrumbs' => [['Home', '/'], ['Courses', '/courses']], 'schema' => $schema, 'nav' => 'courses'], $body);
}

function page_course(string $slug): void {
    $c = coll_find('courses', 'slug', $slug);
    if (!$c || ($c['status'] ?? 'published') !== 'published') { page_404(); return; }
    $others = array_values(array_filter(coll_all('courses'), fn($o) => $o['id'] !== $c['id'] && ($o['status'] ?? 'published') === 'published'));
    $faqs = $c['faqs'] ?? [];
    $body = view('course', compact('c', 'others', 'faqs'));
    $schema = [schema_course($c)];
    if ($f = schema_faq($faqs)) $schema[] = $f;
    render_page(['title' => $c['title'], 'seo' => $c['seo'] ?? [], 'description' => $c['summary'] ?? '', 'path' => '/courses/' . $slug, 'image' => $c['image'] ?? '',
        'breadcrumbs' => [['Home', '/'], ['Courses', '/courses'], [$c['title'], '/courses/' . $slug]], 'schema' => $schema, 'nav' => 'courses'], $body);
}

function page_gallery(): void {
    $p = page_data('gallery');
    $items = coll_all('gallery');
    $cats = array_values(array_unique(array_filter(array_map(fn($g) => $g['category'] ?? '', $items))));
    $body = view('gallery', compact('p', 'items', 'cats'));
    $schema = [['@type' => 'ImageGallery', 'name' => $p['heading'] ?? 'Gallery', 'image' => array_map(fn($g) => ['@type' => 'ImageObject', 'contentUrl' => abs_url(upload_url($g['image'])), 'caption' => $g['caption'] ?? '', 'description' => $g['alt'] ?? ''], $items)]];
    render_page(['title' => $p['title'], 'seo' => $p['seo'] ?? [], 'description' => $p['intro'] ?? '', 'path' => '/gallery', 'image' => $p['image'] ?? ($items[0]['image'] ?? ''),
        'breadcrumbs' => [['Home', '/'], ['Gallery', '/gallery']], 'schema' => $schema, 'nav' => 'gallery'], $body);
}

function page_admissions(): void {
    $p = page_data('admissions');
    $faqs = setting('faqs', []);
    $courses = array_values(array_filter(coll_all('courses'), fn($c) => ($c['status'] ?? 'published') === 'published'));
    $body = view('admissions', compact('p', 'faqs', 'courses'));
    $schema = [];
    if ($f = schema_faq($faqs)) $schema[] = $f;
    render_page(['title' => $p['title'], 'seo' => $p['seo'] ?? [], 'description' => $p['intro'] ?? '', 'path' => '/admissions', 'image' => $p['image'] ?? '',
        'breadcrumbs' => [['Home', '/'], ['Admissions', '/admissions']], 'schema' => $schema, 'nav' => 'admissions'], $body);
}

function page_blog(): void {
    $p = page_data('blog');
    $posts = published_posts();
    $body = view('blog', compact('p', 'posts'));
    $schema = [['@type' => 'Blog', 'name' => $p['heading'] ?? 'Blog', 'url' => abs_url('/blog'), 'blogPost' => array_map(fn($x) => ['@type' => 'BlogPosting', 'headline' => $x['title'], 'url' => abs_url('/blog/' . $x['slug']), 'datePublished' => date('c', strtotime($x['date']))], $posts)]];
    render_page(['title' => $p['title'], 'seo' => $p['seo'] ?? [], 'description' => $p['intro'] ?? '', 'path' => '/blog', 'image' => $p['image'] ?? '',
        'breadcrumbs' => [['Home', '/'], ['Blog', '/blog']], 'schema' => $schema, 'nav' => 'blog'], $body);
}

function page_post(string $slug): void {
    $post = null;
    foreach (published_posts() as $x) if ($x['slug'] === $slug) $post = $x;
    if (!$post) { page_404(); return; }
    $more = array_slice(array_values(array_filter(published_posts(), fn($x) => $x['slug'] !== $slug)), 0, 2);
    $body = view('post', compact('post', 'more'));
    render_page(['title' => $post['title'], 'seo' => $post['seo'] ?? [], 'description' => $post['excerpt'] ?? '', 'path' => '/blog/' . $slug, 'image' => $post['image'] ?? '', 'type' => 'article',
        'published' => $post['date'], 'modified' => $post['updated'] ?? $post['date'],
        'breadcrumbs' => [['Home', '/'], ['Blog', '/blog'], [$post['title'], '/blog/' . $slug]], 'schema' => [schema_article($post)], 'nav' => 'blog'], $body);
}

function page_contact(): void {
    $p = page_data('contact');
    $errors = []; $old = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$errors, $old] = handle_enquiry();
        if (!$errors) redirect(url('/contact') . '?sent=1#enquiry', 303);
    }
    $sent = isset($_GET['sent']);
    $courses = array_values(array_filter(coll_all('courses'), fn($c) => ($c['status'] ?? 'published') === 'published'));
    $body = view('contact', compact('p', 'errors', 'old', 'sent', 'courses'));
    render_page(['title' => $p['title'], 'seo' => $p['seo'] ?? [], 'description' => $p['intro'] ?? '', 'path' => '/contact', 'image' => $p['image'] ?? '',
        'breadcrumbs' => [['Home', '/'], ['Contact', '/contact']], 'nav' => 'contact', 'noindex' => $sent], $body);
}

/** Validate + store an admission enquiry. Returns [errors, old input]. */
function handle_enquiry(): array {
    $old = [
        'name' => clean_text($_POST['name'] ?? '', 80), 'phone' => clean_text($_POST['phone'] ?? '', 20),
        'course' => clean_text($_POST['course'] ?? '', 120), 'timing' => clean_text($_POST['timing'] ?? '', 40),
        'message' => clean_text($_POST['message'] ?? '', 1000), 'source' => clean_text($_POST['source'] ?? '', 80),
    ];
    $err = [];
    if (!empty($_POST['website'])) return [[], $old]; // honeypot: silently accept bots
    $t = (int)($_POST['_t'] ?? 0);
    if ($t && time() - $t < 3) return [[], $old]; // submitted faster than a human can
    if (mb_strlen($old['name']) < 2) $err['name'] = 'Please enter your name.';
    $digits = preg_replace('/\D/', '', $old['phone']);
    if (strlen($digits) < 10) $err['phone'] = 'Please enter a 10-digit mobile number.';
    if (!$err && rate_limited('enquiry', 5, 3600)) $err['form'] = 'Too many enquiries from this connection. Please call us instead.';
    if ($err) return [$err, $old];
    coll_save('enquiries', $old + ['status' => 'new', 'ip' => client_ip(), 'page' => clean_text($_SERVER['HTTP_REFERER'] ?? '', 200)]);
    $to = trim((string)setting('notify_email'));
    if ($to !== '' && filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $body = "New admission enquiry\n\nName: {$old['name']}\nPhone: {$old['phone']}\nCourse: {$old['course']}\nTiming: {$old['timing']}\nMessage: {$old['message']}\n\nOpen admin: " . abs_url('/admin/?s=enquiries');
        @mail($to, 'New enquiry: ' . $old['name'], $body, 'From: noreply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost'));
    }
    return [[], $old];
}

function page_404(): void {
    $courses = array_slice(array_values(array_filter(coll_all('courses'), fn($c) => ($c['status'] ?? 'published') === 'published')), 0, 3);
    render_page(['title' => 'Page not found', 'path' => '/404', 'noindex' => true, 'description' => 'This page could not be found.'], view('404', compact('courses')), 404);
}
