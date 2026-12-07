<?php require_once __DIR__ . '/partials.php';
$mins = max(1, (int)round(word_count($post['body']) / 200)); ?>
<article class="band article" style="padding-top:clamp(32px,4vw,56px)">
  <div class="wrap">
    <header>
      <!--CRUMBS-->
      <span class="kicker"><time datetime="<?= e(date('Y-m-d', strtotime($post['date']))) ?>"><?= e(nice_date($post['date'])) ?></time> · <?= $mins ?> min read</span>
      <h1><?= e($post['title']) ?></h1>
      <?php if (!empty($post['excerpt'])): ?><p class="lede"><?= e($post['excerpt']) ?></p><?php endif; ?>
    </header>
    <?php if (!empty($post['image'])): ?><figure class="feat"><?= picture($post['image'], $post['title'], '', false) ?></figure><?php endif; ?>
    <div class="split top" style="grid-template-columns:minmax(0,1fr) minmax(220px,300px)">
      <div class="prose"><?= content_html($post['body']) ?>
        <aside class="author"><b>About <?= e(setting('site_name')) ?></b><p>A hands-on stitching and fashion academy in <?= e(setting('city')) ?>, run alongside Param Boutique. <a href="<?= e(url('/courses')) ?>">See our courses</a>.</p></aside>
      </div>
      <aside class="learn"><span class="kicker">Learn with us</span><h2 style="font-size:26px">Want a teacher beside you?</h2><p class="lede" style="font-size:16px">Join a small batch at our Dera Bassi studio.</p><a class="btn pri sm" href="<?= e(url('/courses')) ?>">See courses</a></aside>
    </div>
  </div>
</article>
<?php if ($more): ?>
<section class="band alt"><div class="wrap"><span class="kicker">Keep reading</span><h2 class="mb">More articles</h2><div class="pgrid"><?php foreach ($more as $x) echo part_post_card($x); ?></div></div></section>
<?php endif; ?>
<?= part_cta() ?>
