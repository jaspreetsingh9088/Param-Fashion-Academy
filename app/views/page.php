<?php require_once __DIR__ . '/partials.php'; ?>
<?= part_page_hero($p['heading'] ?? $p['title'], $p['intro'] ?? '', $p['image'] ?? '') ?>
<section class="band">
  <div class="wrap <?= !empty($gallery) ? 'split top' : 'narrow' ?>">
    <div class="prose"><?= content_html($p['body'] ?? '') ?></div>
    <?php if (!empty($gallery)): ?>
    <aside class="side-gal" aria-label="Photos">
      <?php foreach (array_slice($gallery, 0, 4) as $g) echo part_gallery_tile($g); ?>
    </aside>
    <?php endif; ?>
  </div>
</section>
<?php if ($id !== 'privacy') echo part_cta(); ?>
