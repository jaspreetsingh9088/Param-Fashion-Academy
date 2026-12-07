<?php
$nav = $meta['nav'] ?? '';
$menu = [['home', '/', 'Home'], ['about', '/about', 'About'], ['courses', '/courses', 'Courses'], ['boutique', '/boutique', 'Boutique'], ['gallery', '/gallery', 'Gallery'], ['admissions', '/admissions', 'Admissions'], ['blog', '/blog', 'Blog'], ['contact', '/contact', 'Contact']];
$courses = array_values(array_filter(coll_all('courses'), fn($c) => ($c['status'] ?? 'published') === 'published'));
?><!DOCTYPE html>
<html lang="en-IN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= seo_head($meta) ?>
<meta name="theme-color" content="#140c16">
<link rel="icon" href="<?= e(url('assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,500;0,6..96,600;1,6..96,500&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<?php if ($ann = setting('announcement')): ?>
<div class="announce"><span class="dot" aria-hidden="true"></span><?= e($ann) ?> · <a href="<?= e(tel_link(setting('phone'))) ?>">Call <?= e(pretty_phone(setting('phone'))) ?></a></div>
<?php endif; ?>
<header class="site-head">
  <div class="bar">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(setting('site_name')) ?> home">
      <?php if ($logo = setting('logo')): ?><img src="<?= e(upload_url($logo)) ?>" alt="" width="40" height="40"><?php endif; ?>
      <span><b><?= e(setting('site_name')) ?></b><small>&amp; Param Boutique · <?= e(setting('city')) ?></small></span>
    </a>
    <button class="menu-btn" type="button" aria-expanded="false" aria-controls="menu"><span></span><span></span><span></span><b class="sr">Menu</b></button>
    <nav id="menu" aria-label="Main">
      <ul>
        <?php foreach ($menu as [$k, $href, $label]): ?>
        <li><a href="<?= e(url($href)) ?>"<?= $nav === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <a class="btn pri sm" href="<?= e(url('/contact')) ?>#enquiry">Enquire now</a>
    </nav>
  </div>
</header>

<main id="main">
<?php
$crumbs = '';
if (!empty($meta['breadcrumbs']) && count($meta['breadcrumbs']) > 1) {
    $crumbs = '<nav class="crumbs" aria-label="Breadcrumb"><ol>';
    foreach ($meta['breadcrumbs'] as $i => [$n, $pth]) {
        $crumbs .= '<li>' . ($i < count($meta['breadcrumbs']) - 1 ? '<a href="' . e(url($pth)) . '">' . e($n) . '</a>' : '<span aria-current="page">' . e($n) . '</span>') . '</li>';
    }
    $crumbs .= '</ol></nav>';
}
if (strpos($body, '<!--CRUMBS-->') !== false) $body = str_replace('<!--CRUMBS-->', $crumbs, $body);
elseif ($crumbs) echo '<div class="wrap">' . $crumbs . '</div>';
?>
<?= $body ?>
</main>

<footer class="site-foot">
  <div class="wrap">
  <p class="fbig">Learn the craft inside a <em>working boutique</em> in <?= e(setting('city')) ?>.</p>
  <div class="acts" style="margin:-24px 0 56px"><a class="btn pri" href="<?= e(url('/contact')) ?>#enquiry">Enquire about admission</a><a class="btn sec" style="border-color:#ffffff59;color:#fff" href="<?= e(tel_link(setting('phone'))) ?>">Call <?= e(pretty_phone(setting('phone'))) ?></a></div>
  <div class="fgrid">
    <div>
      <p class="fbrand"><?= e(setting('site_name')) ?></p>
      <p><?= e(setting('tagline')) ?>. Classes run inside Param Boutique, where real suits are stitched every day.</p>
      <p class="social">
        <?php if ($ig = setting('social.instagram')): ?><a href="<?= e($ig) ?>" rel="noopener" target="_blank">Instagram</a><?php endif; ?>
        <?php if ($ig2 = setting('social.instagram2')): ?><a href="<?= e($ig2) ?>" rel="noopener" target="_blank">Handwork Instagram</a><?php endif; ?>
        <?php if ($fb = setting('social.facebook')): ?><a href="<?= e($fb) ?>" rel="noopener" target="_blank">Facebook</a><?php endif; ?>
        <?php if ($yt = setting('social.youtube')): ?><a href="<?= e($yt) ?>" rel="noopener" target="_blank">YouTube</a><?php endif; ?>
      </p>
    </div>
    <div>
      <p class="fh">Courses</p>
      <ul><?php foreach ($courses as $c): ?><li><a href="<?= e(url('/courses/' . $c['slug'])) ?>"><?= e($c['title']) ?></a></li><?php endforeach; ?></ul>
    </div>
    <div>
      <p class="fh">Explore</p>
      <ul>
        <?php foreach (array_slice($menu, 1) as [$k, $href, $label]): ?><li><a href="<?= e(url($href)) ?>"><?= e($label) ?></a></li><?php endforeach; ?>
        <li><a href="<?= e(url('/privacy-policy')) ?>">Privacy policy</a></li>
      </ul>
    </div>
    <div>
      <p class="fh">Visit us</p>
      <p><?= e(setting('site_name')) ?><br>
      <?= e(setting('address.street')) ?>, <?= e(setting('address.city')) ?>, <?= e(setting('address.state')) ?> <?= e(setting('address.pin')) ?></p>
      <p><a href="<?= e(tel_link(setting('phone'))) ?>"><?= e(pretty_phone(setting('phone'))) ?></a><?php if ($p2 = setting('phone2')): ?> · <a href="<?= e(tel_link($p2)) ?>"><?= e(pretty_phone($p2)) ?></a><?php endif; ?></p>
      <?php if ($h = setting('hours')): ?><p><?= nl2br(e($h)) ?></p><?php endif; ?>
      <p><a href="<?= e(setting('map_link')) ?>" rel="noopener" target="_blank">Get directions →</a></p>
    </div>
  </div>
  <div class="fbase"><span>© <?= date('Y') ?> <?= e(setting('site_name')) ?>. All rights reserved.</span><span><?= e(setting('address.city')) ?>, Punjab</span></div>
  </div>
</footer>

<div class="dock" aria-label="Quick contact">
  <a class="btn pri" href="<?= e(tel_link(setting('phone'))) ?>">Call now</a>
  <a class="btn wa" href="<?= e(wa_link('Sat Sri Akal! I want to know about courses at ' . setting('site_name') . '.')) ?>" rel="noopener">WhatsApp</a>
</div>
<a class="wa-float" href="<?= e(wa_link('Sat Sri Akal! I want to know about courses at ' . setting('site_name') . '.')) ?>" rel="noopener" aria-label="Chat on WhatsApp">
  <svg viewBox="0 0 32 32" width="28" height="28" aria-hidden="true"><path fill="#fff" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3Zm0 23.7c-2 0-4-.5-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7Zm5.9-8c-.3-.2-1.9-1-2.2-1-.3-.1-.5-.2-.7.1l-1 1.2c-.2.2-.4.3-.7.1-.3-.2-1.4-.5-2.6-1.6-1-.9-1.6-1.9-1.8-2.2-.2-.3 0-.5.1-.7l.5-.6.3-.5c.1-.2 0-.4 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4-.3.3-1.2 1.1-1.2 2.8s1.2 3.2 1.4 3.5c.2.2 2.4 3.6 5.7 5 .8.4 1.4.6 1.9.7.8.3 1.5.2 2.1.1.6-.1 1.9-.8 2.2-1.5.3-.8.3-1.4.2-1.5l-.6-.4Z"/></svg>
</a>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
