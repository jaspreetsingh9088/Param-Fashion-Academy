<?php require_once __DIR__ . '/partials.php'; ?>
<section class="phero band"><div class="wrap"><h1><?= e($p['heading'] ?? 'Blog') ?></h1><p class="lede"><?= e($p['intro'] ?? '') ?></p></div></section>
<section class="band pt0">
  <div class="wrap">
    <?php if (!$posts): ?><p>No articles yet.</p><?php endif; ?>
    <div class="pgrid"><?php foreach ($posts as $x) echo part_post_card($x); ?></div>
    <?php if (!empty($p['body'])): ?><div class="prose narrow mt"><?= content_html($p['body']) ?></div><?php endif; ?>
  </div>
</section>
<?= part_cta() ?>
