<?php
/** SEO engine: titles, meta, Open Graph, Twitter, JSON-LD schema, sitemap, robots, analyzer. */

function seo_title(string $pageTitle, array $seo = [], bool $isHome = false): string {
    if (!empty($seo['title'])) return seo_vars($seo['title'], $pageTitle);
    $tpl = $isHome ? (string)setting('seo.home_title_template', '%site% %sep% %tagline%') : (string)setting('seo.title_template', '%title% %sep% %site%');
    return seo_vars($tpl, $pageTitle);
}
function seo_vars(string $tpl, string $title): string {
    return trim(strtr($tpl, [
        '%title%' => $title, '%site%' => (string)setting('site_name'), '%sep%' => (string)setting('seo.separator', '|'),
        '%tagline%' => (string)setting('tagline'), '%city%' => (string)setting('city', 'Dera Bassi'),
    ]));
}

/**
 * Render all head tags for a page.
 * $m keys: title, seo[], description, path, image, type (website|article|course), isHome, breadcrumbs[[name,path]], schema[] (extra JSON-LD), published, modified
 */
function seo_head(array $m): string {
    $seo = $m['seo'] ?? [];
    $title = seo_title($m['title'] ?? '', $seo, !empty($m['isHome']));
    $desc = trim((string)($seo['description'] ?? '')) ?: (string)($m['description'] ?? '') ?: (string)setting('seo.default_description');
    $desc = excerpt($desc, 160);
    $canonical = trim((string)($seo['canonical'] ?? '')) ?: abs_url($m['path'] ?? '/');
    $imgFile = ($seo['og_image'] ?? '') ?: ($m['image'] ?? '') ?: (string)setting('seo.default_og_image');
    $img = $imgFile ? abs_url(upload_url($imgFile)) : '';
    $noindex = !empty($seo['noindex']) || !empty($m['noindex']) || setting('seo.discourage', false);
    $type = ($m['type'] ?? 'website') === 'article' ? 'article' : 'website';

    $h = [];
    $h[] = '<title>' . e($title) . '</title>';
    $h[] = '<meta name="description" content="' . e($desc) . '">';
    $h[] = '<link rel="canonical" href="' . e($canonical) . '">';
    $h[] = '<meta name="robots" content="' . ($noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1') . '">';
    // Open Graph
    $h[] = '<meta property="og:locale" content="en_IN">';
    $h[] = '<meta property="og:type" content="' . $type . '">';
    $h[] = '<meta property="og:site_name" content="' . e(setting('site_name')) . '">';
    $h[] = '<meta property="og:title" content="' . e(($seo['og_title'] ?? '') ?: $title) . '">';
    $h[] = '<meta property="og:description" content="' . e(($seo['og_description'] ?? '') ?: $desc) . '">';
    $h[] = '<meta property="og:url" content="' . e($canonical) . '">';
    if ($img) {
        $h[] = '<meta property="og:image" content="' . e($img) . '">';
        $dim = $imgFile ? @getimagesize(UPLOADS . '/' . basename($imgFile)) : false;
        if ($dim) { $h[] = '<meta property="og:image:width" content="' . $dim[0] . '">'; $h[] = '<meta property="og:image:height" content="' . $dim[1] . '">'; }
    }
    if ($type === 'article') {
        if (!empty($m['published'])) $h[] = '<meta property="article:published_time" content="' . e(date('c', strtotime($m['published']))) . '">';
        if (!empty($m['modified'])) $h[] = '<meta property="article:modified_time" content="' . e(date('c', strtotime($m['modified']))) . '">';
    }
    // Twitter
    $h[] = '<meta name="twitter:card" content="' . ($img ? 'summary_large_image' : 'summary') . '">';
    $h[] = '<meta name="twitter:title" content="' . e(($seo['og_title'] ?? '') ?: $title) . '">';
    $h[] = '<meta name="twitter:description" content="' . e(($seo['og_description'] ?? '') ?: $desc) . '">';
    if ($img) $h[] = '<meta name="twitter:image" content="' . e($img) . '">';
    // Verification
    foreach (['google' => 'google-site-verification', 'bing' => 'msvalidate.01', 'pinterest' => 'p:domain_verify'] as $k => $name) {
        $v = trim((string)setting('seo.verify_' . $k));
        if ($v !== '') $h[] = '<meta name="' . $name . '" content="' . e($v) . '">';
    }
    $h[] = '<meta name="geo.region" content="IN-PB"><meta name="geo.placename" content="' . e(setting('city', 'Dera Bassi')) . '">';
    $lat = setting('geo.lat'); $lng = setting('geo.lng');
    if ($lat && $lng) $h[] = '<meta name="geo.position" content="' . e($lat . ';' . $lng) . '"><meta name="ICBM" content="' . e($lat . ', ' . $lng) . '">';

    // Structured data
    $graph = [schema_org(), schema_website()];
    if (!empty($m['breadcrumbs'])) $graph[] = schema_breadcrumbs($m['breadcrumbs']);
    $graph[] = ['@type' => 'WebPage', '@id' => $canonical . '#webpage', 'url' => $canonical, 'name' => $title, 'description' => $desc,
        'isPartOf' => ['@id' => abs_url('/') . '#website'], 'about' => ['@id' => abs_url('/') . '#org'], 'inLanguage' => 'en-IN'] + ($img ? ['primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $img]] : []);
    foreach (($m['schema'] ?? []) as $s) $graph[] = $s;
    if (!empty($seo['schema_custom'])) {
        $c = json_decode((string)$seo['schema_custom'], true);
        if (is_array($c)) $graph[] = $c;
    }
    $h[] = '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';

    // Analytics
    $ga = trim((string)setting('seo.ga4_id'));
    if (preg_match('/^G-[A-Z0-9]+$/i', $ga)) {
        $h[] = '<script async src="https://www.googletagmanager.com/gtag/js?id=' . e($ga) . '"></script>';
        $h[] = "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','" . e($ga) . "');</script>";
    }
    $extra = (string)setting('seo.head_code');
    if ($extra !== '') $h[] = $extra;
    return implode("\n", $h);
}

function schema_org(): array {
    $s = [
        '@type' => ['EducationalOrganization', 'LocalBusiness'],
        '@id' => abs_url('/') . '#org',
        'name' => setting('site_name'),
        'alternateName' => setting('seo.alternate_name', 'Param Boutique'),
        'url' => abs_url('/'),
        'description' => setting('seo.default_description'),
        'telephone' => '+91' . substr(preg_replace('/\D/', '', (string)setting('phone')), -10),
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => setting('address.street'),
            'addressLocality' => setting('address.city', 'Dera Bassi'),
            'addressRegion' => setting('address.state', 'Punjab'),
            'postalCode' => setting('address.pin'),
            'addressCountry' => 'IN',
        ],
        'areaServed' => array_values(array_filter(array_map('trim', explode(',', (string)setting('seo.areas_served'))))),
        'sameAs' => array_values(array_filter([setting('social.instagram'), setting('social.instagram2'), setting('social.facebook'), setting('social.youtube')])),
    ];
    if ($p2 = setting('phone2')) $s['contactPoint'] = [['@type' => 'ContactPoint', 'telephone' => '+91' . substr(preg_replace('/\D/', '', (string)$p2), -10), 'contactType' => 'admissions', 'areaServed' => 'IN', 'availableLanguage' => ['Punjabi', 'Hindi', 'English']]];
    if ($img = setting('seo.default_og_image')) { $s['image'] = abs_url(upload_url($img)); }
    if ($logo = setting('logo')) $s['logo'] = abs_url(upload_url($logo));
    if (setting('geo.lat') && setting('geo.lng')) $s['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)setting('geo.lat'), 'longitude' => (float)setting('geo.lng')];
    if ($pr = setting('seo.price_range')) $s['priceRange'] = $pr;
    $hours = setting('hours_schema', []);
    if (is_array($hours) && $hours) {
        $s['openingHoursSpecification'] = array_map(fn($r) => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $r['days'], 'opens' => $r['opens'], 'closes' => $r['closes']], $hours);
    }
    if ($map = setting('map_link')) $s['hasMap'] = $map;
    return array_filter($s, fn($v) => $v !== '' && $v !== null && $v !== []);
}
function schema_website(): array {
    return ['@type' => 'WebSite', '@id' => abs_url('/') . '#website', 'url' => abs_url('/'), 'name' => setting('site_name'), 'publisher' => ['@id' => abs_url('/') . '#org'], 'inLanguage' => 'en-IN'];
}
function schema_breadcrumbs(array $crumbs): array {
    $items = [];
    foreach ($crumbs as $i => [$name, $path]) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => abs_url($path)];
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
}
function schema_course(array $c): array {
    $s = [
        '@type' => 'Course', 'name' => $c['title'], 'description' => excerpt(($c['seo']['description'] ?? '') ?: $c['summary'] ?: $c['body'], 300),
        'url' => abs_url('/courses/' . $c['slug']),
        'provider' => ['@type' => 'Organization', 'name' => setting('site_name'), 'sameAs' => abs_url('/')],
        'inLanguage' => ['pa', 'hi', 'en'],
        'educationalCredentialAwarded' => 'Certificate of completion',
        'hasCourseInstance' => array_filter(['@type' => 'CourseInstance', 'courseMode' => 'Onsite',
            'location' => ['@type' => 'Place', 'name' => setting('site_name'), 'address' => trim(setting('address.street') . ', ' . setting('address.city') . ', ' . setting('address.state'))],
            'courseWorkload' => $c['duration_iso'] ?? null]),
    ];
    if (!empty($c['image'])) $s['image'] = abs_url(upload_url($c['image']));
    if (!empty($c['fee_amount'])) $s['offers'] = ['@type' => 'Offer', 'category' => 'Paid', 'price' => (string)$c['fee_amount'], 'priceCurrency' => 'INR'];
    else $s['offers'] = ['@type' => 'Offer', 'category' => 'Paid'];
    return $s;
}
function schema_article(array $p): array {
    $s = [
        '@type' => 'BlogPosting', 'headline' => mb_substr($p['title'], 0, 110), 'description' => excerpt(($p['seo']['description'] ?? '') ?: $p['excerpt'] ?: $p['body'], 160),
        'datePublished' => date('c', strtotime($p['date'] ?? $p['created'] ?? 'now')), 'dateModified' => date('c', strtotime($p['updated'] ?? $p['date'] ?? 'now')),
        'mainEntityOfPage' => abs_url('/blog/' . $p['slug']),
        'author' => ['@type' => 'Organization', 'name' => setting('site_name'), 'url' => abs_url('/')],
        'publisher' => ['@id' => abs_url('/') . '#org'], 'wordCount' => word_count($p['body'] ?? ''),
    ];
    if (!empty($p['image'])) $s['image'] = abs_url(upload_url($p['image']));
    return $s;
}
function schema_faq(array $faqs): ?array {
    if (!$faqs) return null;
    return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
}

/** All public URLs for the sitemap and the SEO audit. */
function site_urls(): array {
    $pages = store_get('pages', []);
    $urls = [];
    foreach ($pages as $id => $p) {
        if (!empty($p['seo']['noindex'])) continue;
        $urls[] = ['loc' => $p['path'], 'lastmod' => $p['updated'] ?? null, 'priority' => $id === 'home' ? '1.0' : '0.8', 'image' => $p['image'] ?? ''];
    }
    foreach (coll_all('courses') as $c) if (($c['status'] ?? 'published') === 'published' && empty($c['seo']['noindex']))
        $urls[] = ['loc' => '/courses/' . $c['slug'], 'lastmod' => $c['updated'] ?? null, 'priority' => '0.9', 'image' => $c['image'] ?? ''];
    foreach (published_posts() as $p) if (empty($p['seo']['noindex']))
        $urls[] = ['loc' => '/blog/' . $p['slug'], 'lastmod' => $p['updated'] ?? $p['date'], 'priority' => '0.7', 'image' => $p['image'] ?? ''];
    return $urls;
}
function published_posts(): array {
    $posts = array_filter(store_get('posts', []), fn($p) => ($p['status'] ?? '') === 'published' && strtotime($p['date'] ?? 'now') <= time());
    usort($posts, fn($a, $b) => strtotime($b['date']) <=> strtotime($a['date']));
    return array_values($posts);
}

function render_sitemap(): string {
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $x .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach (site_urls() as $u) {
        $x .= "  <url>\n    <loc>" . e(abs_url($u['loc'])) . "</loc>\n";
        if (!empty($u['lastmod'])) $x .= '    <lastmod>' . date('Y-m-d', strtotime($u['lastmod'])) . "</lastmod>\n";
        $x .= '    <priority>' . $u['priority'] . "</priority>\n";
        if (!empty($u['image'])) $x .= '    <image:image><image:loc>' . e(abs_url(upload_url($u['image']))) . "</image:loc></image:image>\n";
        $x .= "  </url>\n";
    }
    return $x . '</urlset>';
}
function render_robots(): string {
    $r = trim((string)setting('seo.robots_txt'));
    if ($r === '') $r = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /data/\nDisallow: /app/";
    if (setting('seo.discourage', false)) $r = "User-agent: *\nDisallow: /";
    return $r . "\n\nSitemap: " . abs_url('/sitemap.xml') . "\n";
}

/**
 * Content analyzer (same rules as the admin's live checker in assets/js/admin.js).
 * Returns ['score'=>0-100, 'checks'=>[[ok(bool), label]]]
 */
function seo_analyze(array $a): array {
    $kw = mb_strtolower(trim((string)($a['focus'] ?? '')));
    $title = (string)($a['title'] ?? ''); $desc = (string)($a['description'] ?? '');
    $slug = (string)($a['slug'] ?? ''); $html = (string)($a['content'] ?? '');
    $text = mb_strtolower(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'))));
    $words = $text === '' ? 0 : count(preg_split('/\s+/', $text));
    $minWords = (int)($a['min_words'] ?? 300);
    $c = [];
    $c[] = [$kw !== '', 'Focus keyword is set'];
    $in = fn($hay) => $kw !== '' && mb_strpos(mb_strtolower($hay), $kw) !== false;
    $c[] = [$in($title), 'Focus keyword appears in the SEO title'];
    $c[] = [$in($desc), 'Focus keyword appears in the meta description'];
    $kwSlug = slugify($kw);
    if (empty($a['fixed_url'])) $c[] = [$kw !== '' && (strpos($slug, $kwSlug) !== false || count(array_intersect(explode('-', $kwSlug), explode('-', $slug))) >= max(1, (int)ceil(count(explode('-', $kwSlug)) / 2))), 'Focus keyword is in the URL'];
    $first = implode(' ', array_slice(preg_split('/\s+/', $text) ?: [], 0, 120));
    $c[] = [$in($first) || $in((string)($a['intro'] ?? '')), 'Focus keyword is in the opening text'];
    preg_match_all('/<h[23][^>]*>(.*?)<\/h[23]>/is', $html, $hm);
    $c[] = [$kw !== '' && (bool)array_filter($hm[1], fn($h) => $in(strip_tags($h))), 'Focus keyword is in a subheading (H2/H3)'];
    $tl = mb_strlen($title);
    $c[] = [$tl >= 30 && $tl <= 65, "SEO title length is 30–65 characters (now $tl)"];
    $dl = mb_strlen($desc);
    $c[] = [$dl >= 120 && $dl <= 160, "Meta description is 120–160 characters (now $dl)"];
    $c[] = [$words >= $minWords, "Content has at least $minWords words (now $words)"];
    $count = $kw === '' ? 0 : mb_substr_count($text, $kw);
    $dens = $words ? round($count / $words * 100, 1) : 0;
    $c[] = [$dens >= 0.5 && $dens <= 3, "Keyword density 0.5–3% (now $dens%, used $count times)"];
    preg_match_all('/<img\b[^>]*>/i', $html, $im);
    $noAlt = array_filter($im[0], fn($t) => !preg_match('/alt="[^"]+"/i', $t));
    $c[] = [!$noAlt, 'All images in the content have alt text'];
    $c[] = [(bool)preg_match('/<a\s[^>]*href="(\/|' . preg_quote(abs_url('/'), '/') . ')/i', $html) || !empty($a['has_internal']), 'Content links to another page on the site'];
    $c[] = [!empty($a['image']), 'Featured / social image is set'];
    $ok = count(array_filter($c, fn($x) => $x[0]));
    return ['score' => (int)round($ok / count($c) * 100), 'checks' => $c];
}
