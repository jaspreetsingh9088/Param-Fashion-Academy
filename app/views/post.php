<?php require_once __DIR__ . '/partials.php';
$mins = max(1, (int)round(word_count($post['body']) / 200)); ?>
<article class="band article">
  <div class="wrap narrow">
    <header>
      <h1><?= e($post['title']) ?></h1>
      <p class="meta"><time datetime="<?= e(date('Y-m-d', strtotime($post['date']))) ?>"><?= e(nice_date($post['date'])) ?></time> · <?= $mins ?> min read · By <?= e(setting('site_name')) ?></p>
      <?php if (!empty($post['excerpt'])): ?><p class="lede"><?= e($post['excerpt']) ?></p><?php endif; ?>
    </header>
    <?php if (!empty($post['image'])): ?><figure class="feat"><?= picture($post['image'], $post['title'], '', false) ?></figure><?php endif; ?>
    <div class="prose"><?= content_html($post['body']) ?></div>
    <aside class="author">
      <b>About <?= e(setting('site_name')) ?></b>
      <p>A hands-on stitching and fashion academy in <?= e(setting('city')) ?>, run alongside Param Boutique. <a href="<?= e(url('/courses')) ?>">See our courses</a>.</p>
    </aside>
  </div>
</article>
<?php if ($more): ?>
<section class="band alt"><div class="wrap"><h2 class="mb">More articles</h2><div class="pgrid"><?php foreach ($more as $x) echo part_post_card($x); ?></div></div></section>
<?php endif; ?>
<?= part_cta() ?>
