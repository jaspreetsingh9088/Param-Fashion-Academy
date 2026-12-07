<?php require_once __DIR__ . '/partials.php';
$heroImgs = array_slice(coll_all('gallery'), 0, 9); ?>
<section class="hero band">
  <div class="wrap hgrid">
    <div class="htxt">
      <h1><?= e($p['heading'] ?? '') ?></h1>
      <p class="lede"><?= e($p['intro'] ?? '') ?></p>
      <div class="acts">
        <a class="btn pri" href="<?= e(tel_link(setting('phone'))) ?>">Call <?= e(pretty_phone(setting('phone'))) ?></a>
        <a class="btn wa" href="<?= e(wa_link('Sat Sri Akal! I want to know about admission at ' . setting('site_name') . '.')) ?>" rel="noopener">WhatsApp us</a>
        <a class="btn sec" href="<?= e(url('/courses')) ?>">See courses</a>
      </div>
      <ul class="trust">
        <li><b>Hands-on</b>Real fabric from the first classes</li>
        <li><b>Certificate</b>On course completion</li>
        <li><b>Boutique</b>Learn inside Param Boutique</li>
      </ul>
    </div>
    <div class="stage" data-rotate>
      <?php foreach (array_slice($heroImgs, 0, 3) as $i => $g): ?>
      <div class="slot"><?= picture($g['image'], $g['alt'], 'on', $i > 0) ?><span><?= e($g['caption']) ?></span></div>
      <?php endforeach; ?>
      <template id="hero-pool"><?php foreach (array_slice($heroImgs, 3) as $g): ?><img src="<?= e(upload_url($g['image'])) ?>" alt="<?= e($g['alt']) ?>" data-cap="<?= e($g['caption']) ?>"><?php endforeach; ?></template>
    </div>
  </div>
</section>

<section class="band alt" aria-labelledby="c-h">
  <div class="wrap">
    <div class="head"><div><h2 id="c-h">Our courses</h2><p class="lede">Practical stitching, embroidery and boutique training. Join one course or combine them.</p></div><a class="btn sec" href="<?= e(url('/courses')) ?>">All courses</a></div>
    <div class="cgrid"><?php foreach ($courses as $c) echo part_course_card($c); ?></div>
  </div>
</section>

<section class="band">
  <div class="wrap split">
    <div class="prose"><?= content_html($p['body'] ?? '') ?></div>
    <div class="pair">
      <?= picture('cutting.jpg', 'Fabric being cut on the table at Param Boutique, Dera Bassi') ?>
      <?= picture('stitching.jpg', 'Student stitching at the sewing machine at Param Fashion Academy') ?>
    </div>
  </div>
</section>

<section class="band alt" aria-labelledby="w-h">
  <div class="wrap">
    <h2 id="w-h">Why students choose Param Fashion Academy</h2>
    <div class="why">
      <div><span>1</span><h3>Learn in a real boutique</h3><p>See fittings, cutting and finishing on customer orders every day.</p></div>
      <div><span>2</span><h3>Small batches</h3><p>Teachers check your work at each step and correct it with you.</p></div>
      <div><span>3</span><h3>Real fabric, real suits</h3><p>Practise on actual garments, not just paper patterns.</p></div>
      <div><span>4</span><h3>Certificate</h3><p>Receive a Param Fashion Academy certificate when you complete the course.</p></div>
    </div>
  </div>
</section>

<section class="band" aria-labelledby="g-h">
  <div class="wrap">
    <div class="head"><div><h2 id="g-h">From our studio</h2><p class="lede">Real moments from classes and the boutique. Tap a photo to watch the reel.</p></div><a class="btn sec" href="<?= e(url('/gallery')) ?>">Full gallery</a></div>
    <div class="ggrid"><?php foreach ($gallery as $g) echo part_gallery_tile($g); ?></div>
  </div>
</section>

<?php if ($posts): ?>
<section class="band alt" aria-labelledby="b-h">
  <div class="wrap">
    <div class="head"><div><h2 id="b-h">Sewing &amp; tailoring tips</h2></div><a class="btn sec" href="<?= e(url('/blog')) ?>">Read the blog</a></div>
    <div class="pgrid"><?php foreach ($posts as $x) echo part_post_card($x); ?></div>
  </div>
</section>
<?php endif; ?>

<?= part_faq($faqs) ?>

<section class="band alt" id="enquiry" aria-labelledby="e-h">
  <div class="wrap split top">
    <div>
      <h2 id="e-h">Ask about admission</h2>
      <p class="lede">Leave your number and we'll call you back with fees, course duration and batch timings.</p>
      <ul class="contact-list">
        <li><a href="<?= e(tel_link(setting('phone'))) ?>"><?= e(pretty_phone(setting('phone'))) ?></a></li>
        <?php if ($p2 = setting('phone2')): ?><li><a href="<?= e(tel_link($p2)) ?>"><?= e(pretty_phone($p2)) ?></a></li><?php endif; ?>
        <li><?= e(setting('address.street')) ?>, <?= e(setting('address.city')) ?></li>
      </ul>
    </div>
    <?= part_enquiry_form($courses, [], [], 'home') ?>
  </div>
</section>
