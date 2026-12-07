<?php require_once __DIR__ . '/partials.php';
$learn = array_filter(array_map('trim', explode("\n", $c['learn'] ?? ''))); ?>
<section class="phero">
  <div class="phtxt">
    <!--CRUMBS-->
    <?php if (!empty($c['level'])): ?><span class="pill"><?= e($c['level']) ?></span><?php endif; ?>
    <h1><?= e($c['title']) ?></h1>
    <p class="lede"><?= e($c['summary'] ?? '') ?></p>
    <dl class="facts">
      <div><dt>Duration</dt><dd><?= e(($c['duration'] ?? '') ?: 'Flexible batches') ?></dd></div>
      <div><dt>Fees</dt><dd><?= e(($c['fee'] ?? '') ?: 'Call for fees') ?></dd></div>
      <div><dt>Mode</dt><dd><?= e(($c['mode'] ?? '') ?: 'Classroom') ?></dd></div>
      <div><dt>Certificate</dt><dd>On completion</dd></div>
    </dl>
    <div class="acts">
      <a class="btn pri" href="#enquiry">Enquire about this course</a>
      <a class="btn wa" href="<?= e(wa_link('Sat Sri Akal! I want details of the ' . $c['title'] . ' at ' . setting('site_name') . '.')) ?>" rel="noopener">WhatsApp</a>
    </div>
  </div>
  <div class="phimg"><?= picture($c['image'] ?? '', $c['title'] . ' at ' . setting('site_name'), '', false) ?></div>
</section>
<section class="band">
  <div class="wrap split top">
    <div class="prose"><?= content_html($c['body'] ?? '') ?></div>
    <aside class="learn">
      <h2>What you'll learn</h2>
      <ul class="ticks"><?php foreach ($learn as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
    </aside>
  </div>
</section>
<?= part_faq($faqs, 'Questions about this course') ?>
<section class="enqsplit" id="enquiry">
  <div class="enqimg"><?= picture($c['image'] ?? 'certificate.jpg', $c['title']) ?>
    <div class="over"><h2>Enquire about the <?= e($c['title']) ?></h2><p style="margin:0;opacity:.85">We'll call you back with fees, duration and the next batch.</p></div></div>
  <div class="enqform"><?= part_enquiry_form(array_merge([$c], $others), [], [], 'course', $c['title']) ?></div>
</section>
<?php if ($others): ?>
<section class="band">
  <div class="wrap"><span class="kicker">More courses</span><h2 class="mb">Other courses</h2><div class="cgrid"><?php foreach ($others as $o) echo part_course_card($o); ?></div></div>
</section>
<?php endif; ?>
