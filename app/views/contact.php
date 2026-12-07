<?php require_once __DIR__ . '/partials.php'; ?>
<section class="phero noimg"><div class="phtxt"><!--CRUMBS--><h1><?= e($p['heading'] ?? 'Contact') ?></h1><p class="lede"><?= e($p['intro'] ?? '') ?></p></div></section>
<section class="band">
  <div class="wrap split top">
    <div>
      <div class="cinfo">
        <div><h2>Call or WhatsApp</h2>
          <p><a class="big" href="<?= e(tel_link(setting('phone'))) ?>"><?= e(pretty_phone(setting('phone'))) ?></a><br>
          <?php if ($p2 = setting('phone2')): ?><a class="big" href="<?= e(tel_link($p2)) ?>"><?= e(pretty_phone($p2)) ?></a><?php endif; ?></p>
          <p><a class="btn wa sm" href="<?= e(wa_link('Sat Sri Akal! I want to know about courses at ' . setting('site_name') . '.')) ?>" rel="noopener">Chat on WhatsApp</a></p></div>
        <div><h2>Visit us</h2>
          <address><?= e(setting('site_name')) ?> &amp; Param Boutique<br><?= e(setting('address.street')) ?><br><?= e(setting('address.city')) ?>, <?= e(setting('address.state')) ?> <?= e(setting('address.pin')) ?></address>
          <?php if ($h = setting('hours')): ?><p><?= nl2br(e($h)) ?></p><?php endif; ?>
          <p><a class="btn sec sm" href="<?= e(setting('map_link')) ?>" target="_blank" rel="noopener">Get directions</a></p></div>
        <?php if ($em = setting('email')): ?><div><h2>Email</h2><p><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a></p></div><?php endif; ?>
        <?php if (!empty($p['body'])): ?><div class="prose"><?= content_html($p['body']) ?></div><?php endif; ?>
      </div>
      <?php if ($embed = setting('map_embed')): ?><div class="map"><iframe src="<?= e($embed) ?>" title="Map to <?= e(setting('site_name')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div><?php endif; ?>
    </div>
    <div class="card" id="enquiry">
      <?php if ($sent): ?>
        <div class="ok" role="status"><h2>Thank you!</h2><p>Your enquiry has been received. Our team will call you soon. For a quicker reply, message us on WhatsApp.</p>
        <p><a class="btn wa" href="<?= e(wa_link('Sat Sri Akal! I just sent an enquiry on your website.')) ?>" rel="noopener">Open WhatsApp</a></p></div>
      <?php else: ?>
        <span class="kicker">Enquiry</span><h2 style="font-size:clamp(28px,2.6vw,40px)">Send an enquiry</h2>
        <?= part_enquiry_form($courses, $old, $errors, 'contact') ?>
      <?php endif; ?>
    </div>
  </div>
</section>
