<?php require_once __DIR__ . '/partials.php'; ?>
<?= part_page_hero($p['heading'] ?? 'Blog', $p['intro'] ?? '', $p['image'] ?? '', 'Hand embroidery at Param Fashion Academy') ?>
<section class="band">
  <div class="wrap">
    <?php if (!$posts): ?><p>No articles yet.</p><?php endif; ?>
    <div class="pgrid"><?php foreach ($posts as $x) echo part_post_card($x); ?></div>
    <?php if (!empty($p['body'])): ?><div class="prose mt"><?= content_html($p['body']) ?></div><?php endif; ?>
  </div>
</section>
<?= part_cta() ?>
