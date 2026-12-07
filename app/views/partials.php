<?php
/** Reusable blocks used by several pages. */

function part_enquiry_form(array $courses, array $old = [], array $errors = [], string $source = '', string $selected = ''): string {
    $sel = $old['course'] ?? $selected;
    ob_start(); ?>
<form class="enq" method="post" action="<?= e(url('/contact')) ?>#enquiry" novalidate>
  <?php if (!empty($errors['form'])): ?><p class="err" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
  <div class="row2">
    <label for="f-name-<?= e($source) ?>">Your name<input id="f-name-<?= e($source) ?>" name="name" autocomplete="name" required value="<?= e($old['name'] ?? '') ?>" placeholder="Simran Kaur"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>>
      <?php if (isset($errors['name'])): ?><small class="err"><?= e($errors['name']) ?></small><?php endif; ?></label>
    <label for="f-phone-<?= e($source) ?>">Mobile number<input id="f-phone-<?= e($source) ?>" name="phone" type="tel" inputmode="tel" autocomplete="tel" required value="<?= e($old['phone'] ?? '') ?>" placeholder="98765 43210"<?= isset($errors['phone']) ? ' aria-invalid="true"' : '' ?>>
      <?php if (isset($errors['phone'])): ?><small class="err"><?= e($errors['phone']) ?></small><?php endif; ?></label>
  </div>
  <div class="row2">
    <label for="f-course-<?= e($source) ?>">Course<select id="f-course-<?= e($source) ?>" name="course">
      <?php foreach ($courses as $c): ?><option<?= $sel === $c['title'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
      <option<?= $sel === 'Boutique stitching order' ? ' selected' : '' ?>>Boutique stitching order</option>
      <option<?= $sel === 'Not sure, need guidance' ? ' selected' : '' ?>>Not sure, need guidance</option>
    </select></label>
    <label for="f-time-<?= e($source) ?>">Preferred timing<select id="f-time-<?= e($source) ?>" name="timing">
      <?php foreach (['Morning', 'Afternoon', 'Evening', 'Not sure yet'] as $t): ?><option<?= ($old['timing'] ?? '') === $t ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select></label>
  </div>
  <label for="f-msg-<?= e($source) ?>">Message (optional)<textarea id="f-msg-<?= e($source) ?>" name="message" rows="3" placeholder="Any questions about fees, duration or batches"><?= e($old['message'] ?? '') ?></textarea></label>
  <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
  <input type="hidden" name="_t" value="<?= time() ?>">
  <input type="hidden" name="source" value="<?= e($source) ?>">
  <button class="btn pri" type="submit">Send enquiry</button>
  <p class="fine">We'll call you back. Prefer chat? <a href="<?= e(wa_link('Sat Sri Akal! I want to know about courses at ' . setting('site_name') . '.')) ?>" rel="noopener">WhatsApp us</a>.</p>
</form>
<?php return (string)ob_get_clean();
}

function part_faq(array $faqs, string $title = 'Frequently asked questions'): string {
    if (!$faqs) return '';
    ob_start(); ?>
<section class="band" id="faq" aria-labelledby="faq-h">
  <div class="wrap faqgrid">
    <div>
      <span class="kicker">FAQ</span>
      <h2 id="faq-h"><?= e($title) ?></h2>
      <p class="lede">Can't find your answer? Call or WhatsApp us and we'll explain everything.</p>
      <div class="acts"><a class="btn sec sm" href="<?= e(tel_link(setting('phone'))) ?>">Call <?= e(pretty_phone(setting('phone'))) ?></a></div>
    </div>
    <div class="faqs">
      <?php foreach ($faqs as $f): ?>
      <details><summary><?= e($f['q']) ?></summary><p><?= e($f['a']) ?></p></details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php return (string)ob_get_clean();
}

function part_cta(string $title = 'Ready to start learning?', string $text = ''): string {
    $text = $text ?: 'Call or WhatsApp us for fees and batch timings, or visit the studio on Tehsil Road, ' . setting('city') . '.';
    ob_start(); ?>
<section class="cta band">
  <div class="wrap ctain">
    <div><h2><?= e($title) ?></h2><p><?= e($text) ?></p></div>
    <div class="acts">
      <a class="btn light" href="<?= e(tel_link(setting('phone'))) ?>">Call <?= e(pretty_phone(setting('phone'))) ?></a>
      <a class="btn wa" href="<?= e(wa_link('Sat Sri Akal! I want to know about courses at ' . setting('site_name') . '.')) ?>" rel="noopener">WhatsApp us</a>
    </div>
  </div>
</section>
<?php return (string)ob_get_clean();
}

function part_course_card(array $c, bool $eager = false): string {
    ob_start(); ?>
<article class="ccard">
  <a href="<?= e(url('/courses/' . $c['slug'])) ?>" class="ci" tabindex="-1" aria-hidden="true"><?= picture($c['image'] ?? '', $c['title'], '', !$eager) ?></a>
  <?php if (!empty($c['level'])): ?><span class="pill"><?= e($c['level']) ?></span><?php endif; ?>
  <h3><a href="<?= e(url('/courses/' . $c['slug'])) ?>"><?= e($c['title']) ?></a></h3>
  <p><?= e($c['summary'] ?? '') ?></p>
  <a class="arrow" href="<?= e(url('/courses/' . $c['slug'])) ?>">View course<span class="sr"> details for <?= e($c['title']) ?></span> →</a>
</article>
<?php return (string)ob_get_clean();
}

/** Full-width course row: photo bleeds to the screen edge, alternating sides. */
function part_course_row(array $c, bool $eager = false): string {
    $learn = array_slice(array_filter(array_map('trim', explode("\n", $c['learn'] ?? ''))), 0, 4);
    ob_start(); ?>
<article class="crow">
  <a href="<?= e(url('/courses/' . $c['slug'])) ?>" class="cimg" tabindex="-1" aria-hidden="true"><?= picture($c['image'] ?? '', $c['title'], '', !$eager) ?></a>
  <div class="cbody">
    <?php if (!empty($c['level'])): ?><span class="pill"><?= e($c['level']) ?></span><?php endif; ?>
    <h3><a href="<?= e(url('/courses/' . $c['slug'])) ?>"><?= e($c['title']) ?></a></h3>
    <p><?= e($c['summary'] ?? '') ?></p>
    <?php if ($learn): ?><ul><?php foreach ($learn as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <a class="btn sec sm" href="<?= e(url('/courses/' . $c['slug'])) ?>">Course details<span class="sr"> for <?= e($c['title']) ?></span> →</a>
  </div>
</article>
<?php return (string)ob_get_clean();
}

function part_post_card(array $p): string {
    ob_start(); ?>
<article class="pcard">
  <a href="<?= e(url('/blog/' . $p['slug'])) ?>" class="pimg" tabindex="-1" aria-hidden="true"><?= picture($p['image'] ?? '', $p['title']) ?></a>
  <div>
    <time datetime="<?= e(date('Y-m-d', strtotime($p['date']))) ?>"><?= e(nice_date($p['date'])) ?></time>
    <h3><a href="<?= e(url('/blog/' . $p['slug'])) ?>"><?= e($p['title']) ?></a></h3>
    <p><?= e($p['excerpt'] ?? '') ?></p>
  </div>
</article>
<?php return (string)ob_get_clean();
}

function part_gallery_tile(array $g): string {
    $href = $g['link'] ?? '';
    $tag = $href ? 'a' : 'figure';
    ob_start(); ?>
<<?= $tag ?> class="gtile" data-cat="<?= e($g['category'] ?? '') ?>"<?= $href ? ' href="' . e($href) . '" target="_blank" rel="noopener"' : '' ?>>
  <?= picture($g['image'], $g['alt'] ?: $g['caption']) ?>
  <?php if ($href): ?><span class="play" aria-hidden="true"><svg viewBox="0 0 10 12"><path d="M0 0 10 6 0 12Z"/></svg></span><?php endif; ?>
  <span class="gcap"><b><?= e($g['caption'] ?? '') ?></b><?php if ($href): ?><small>Watch reel on Instagram</small><?php endif; ?></span>
</<?= $tag ?>>
<?php return (string)ob_get_clean();
}

function part_page_hero(string $heading, string $intro, string $image = '', string $alt = ''): string {
    ob_start(); ?>
<section class="phero<?= $image ? '' : ' noimg' ?>">
  <div class="phtxt">
    <!--CRUMBS-->
    <h1><?= e($heading) ?></h1>
    <?php if ($intro): ?><p class="lede"><?= e($intro) ?></p><?php endif; ?>
    <div class="acts">
      <a class="btn pri" href="<?= e(tel_link(setting('phone'))) ?>">Call <?= e(pretty_phone(setting('phone'))) ?></a>
      <a class="btn sec" href="<?= e(url('/contact')) ?>#enquiry">Send enquiry</a>
    </div>
  </div>
  <?php if ($image): ?><div class="phimg"><?= picture($image, $alt ?: $heading, '', false) ?></div><?php endif; ?>
</section>
<?php return (string)ob_get_clean();
}
