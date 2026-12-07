<?php require_once __DIR__ . '/partials.php'; ?>
<?= part_page_hero($p['heading'] ?? 'Gallery', $p['intro'] ?? '', $p['image'] ?? '', 'Students at Param Fashion Academy') ?>
<section class="band" style="padding-bottom:0">
  <div class="wrap">
    <?php if ($cats): ?>
    <div class="chips" role="group" aria-label="Filter photos">
      <button class="chip" type="button" aria-pressed="true" data-filter="">All</button>
      <?php foreach ($cats as $cat): ?><button class="chip" type="button" aria-pressed="false" data-filter="<?= e($cat) ?>"><?= e($cat) ?></button><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <div class="ggrid big" id="gal"><?php foreach ($items as $g) echo part_gallery_tile($g); ?></div>
</section>
<section class="band"><div class="wrap"><div class="prose"><?= content_html($p['body'] ?? '') ?></div></div></section>
<?= part_cta() ?>
