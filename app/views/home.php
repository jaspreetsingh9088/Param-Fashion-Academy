<?php require_once __DIR__ . '/partials.php';
$heroImgs = array_slice(coll_all('gallery'), 0, 9); ?>
<section class="hero">
  <div class="htxt">
    <span class="kicker">Fashion &amp; tailoring academy · <?= e(setting('city')) ?></span>
    <h1><?= e($p['heading'] ?? '') ?></h1>
    <p class="lede"><?= e($p['intro'] ?? '') ?></p>
    <div class="acts">
      <a class="btn pri" href="<?= e(url('/courses')) ?>">Explore courses</a>
      <a class="btn sec" href="<?= e(wa_link('Sat Sri Akal! I want to know about admission at ' . setting('site_name') . '.')) ?>" rel="noopener">WhatsApp us</a>
    </div>
  </div>
  <div class="stage" data-rotate aria-label="Photos from the academy">
    <?php foreach (array_slice($heroImgs, 0, 3) as $i => $g): ?>
    <div class="slot"><?= picture($g['image'], $g['alt'], 'on', $i > 0) ?><span><?= e($g['caption']) ?></span></div>
    <?php endforeach; ?>
    <template id="hero-pool"><?php foreach (array_slice($heroImgs, 3) as $g): ?><img src="<?= e(upload_url($g['image'])) ?>" alt="<?= e($g['alt']) ?>" data-cap="<?= e($g['caption']) ?>"><?php endforeach; ?></template>
  </div>
</section>
<div class="stats">
  <div><b>Hands-on</b><span>Real fabric from the first classes</span></div>
  <div><b>Small batches</b><span>Personal attention at the machine</span></div>
  <div><b>Certificate</b><span>Awarded on course completion</span></div>
  <div><b><?= e(pretty_phone(setting('phone'))) ?></b><span>Call or WhatsApp for batches</span></div>
</div>

<section class="band pt0" aria-labelledby="c-h" style="padding-top:clamp(56px,8vw,128px)">
  <div class="wrap head">
    <div><span class="kicker">Courses</span><h2 id="c-h">What you can learn</h2><p class="lede">Practical stitching, embroidery and boutique training. Join one course or combine them.</p></div>
    <a class="btn sec" href="<?= e(url('/courses')) ?>">All courses</a>
  </div>
  <div class="crows"><?php foreach ($courses as $i => $c) echo part_course_row($c); ?></div>
</section>

<section class="intro alt">
  <div class="prose"><?= content_html($p['body'] ?? '') ?></div>
  <div class="pair">
    <?= picture('cutting.jpg', 'Fabric being cut on the table at Param Boutique, Dera Bassi') ?>
    <?= picture('stitching.jpg', 'Student stitching at the sewing machine at Param Fashion Academy') ?>
  </div>
</section>

<section class="band dark" aria-labelledby="w-h">
  <div class="wrap">
    <span class="kicker">Why us</span>
    <h2 id="w-h" style="color:#fff;max-width:14em">Why students choose Param Fashion Academy</h2>
    <div class="why" style="margin-top:clamp(32px,4vw,56px)">
      <div><span>i.</span><h3>Learn in a real boutique</h3><p>See fittings, cutting and finishing on customer orders every day.</p></div>
      <div><span>ii.</span><h3>Small batches</h3><p>Teachers check your work at each step and correct it with you.</p></div>
      <div><span>iii.</span><h3>Real fabric, real suits</h3><p>Practise on actual garments, not just paper patterns.</p></div>
      <div><span>iv.</span><h3>Certificate</h3><p>Receive a Param Fashion Academy certificate when you complete the course.</p></div>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="g-h" style="padding-bottom:0">
  <div class="wrap head">
    <div><span class="kicker">Studio</span><h2 id="g-h">From our studio</h2><p class="lede">Real moments from classes and the boutique. Tap a photo to watch the reel.</p></div>
    <a class="btn sec" href="<?= e(url('/gallery')) ?>">Full gallery</a>
  </div>
  <div class="ggrid"><?php foreach ($gallery as $g) echo part_gallery_tile($g); ?></div>
</section>

<?php if ($posts): ?>
<section class="band alt" aria-labelledby="b-h">
  <div class="wrap">
    <div class="head"><div><span class="kicker">Journal</span><h2 id="b-h">Sewing &amp; tailoring tips</h2></div><a class="btn sec" href="<?= e(url('/blog')) ?>">Read the blog</a></div>
    <div class="pgrid"><?php foreach ($posts as $x) echo part_post_card($x); ?></div>
  </div>
</section>
<?php endif; ?>

<?= part_faq($faqs) ?>

<section class="enqsplit" id="enquiry" aria-labelledby="e-h">
  <div class="enqimg">
    <?= picture('certificate.jpg', 'Student receiving her Param Fashion Academy certificate') ?>
    <div class="over">
      <h2 id="e-h">Ask about admission</h2>
      <p><a href="<?= e(tel_link(setting('phone'))) ?>"><?= e(pretty_phone(setting('phone'))) ?></a><?php if ($p2 = setting('phone2')): ?> · <a href="<?= e(tel_link($p2)) ?>"><?= e(pretty_phone($p2)) ?></a><?php endif; ?></p>
      <p style="margin:0;opacity:.85"><?= e(setting('address.street')) ?>, <?= e(setting('address.city')) ?></p>
    </div>
  </div>
  <div class="enqform">
    <p class="lede" style="margin-bottom:24px">Leave your number and we'll call you back with fees, course duration and batch timings.</p>
    <?= part_enquiry_form($courses, [], [], 'home') ?>
  </div>
</section>
