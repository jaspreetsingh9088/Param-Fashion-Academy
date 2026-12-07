<?php require_once __DIR__ . '/partials.php'; ?>
<?= part_page_hero($p['heading'] ?? 'Admissions', $p['intro'] ?? '', $p['image'] ?? '', 'Student receiving her certificate at Param Fashion Academy') ?>
<section class="band">
  <div class="wrap split top">
    <div class="prose"><?= content_html($p['body'] ?? '') ?></div>
    <div class="card" id="enquiry"><span class="kicker">Admission</span><h2 style="font-size:clamp(28px,2.6vw,40px)">Start your admission</h2><?= part_enquiry_form($courses, [], [], 'admissions') ?></div>
  </div>
</section>
<?= part_faq($faqs) ?>
<?= part_cta() ?>
