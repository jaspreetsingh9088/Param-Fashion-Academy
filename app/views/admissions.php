<?php require_once __DIR__ . '/partials.php'; ?>
<?= part_page_hero($p['heading'] ?? 'Admissions', $p['intro'] ?? '', $p['image'] ?? '', 'Student receiving her certificate at Param Fashion Academy') ?>
<section class="band pt0">
  <div class="wrap split top">
    <div class="prose"><?= content_html($p['body'] ?? '') ?></div>
    <div class="card" id="enquiry"><h2>Start your admission</h2><?= part_enquiry_form($courses, [], [], 'admissions') ?></div>
  </div>
</section>
<?= part_faq($faqs) ?>
<?= part_cta() ?>
