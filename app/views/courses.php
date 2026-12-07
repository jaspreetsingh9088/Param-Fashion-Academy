<?php require_once __DIR__ . '/partials.php'; ?>
<?= part_page_hero($p['heading'] ?? 'Courses', $p['intro'] ?? '') ?>
<section class="band pt0">
  <div class="wrap">
    <div class="cgrid"><?php foreach ($courses as $i => $c) echo part_course_card($c, $i === 0); ?></div>
  </div>
</section>
<section class="band alt">
  <div class="wrap split">
    <div class="prose"><?= content_html($p['body'] ?? '') ?></div>
    <div class="compare" role="region" aria-label="Course comparison">
      <table>
        <thead><tr><th scope="col">Course</th><th scope="col">Level</th><th scope="col">You'll learn</th></tr></thead>
        <tbody>
        <?php foreach ($courses as $c): $l = array_filter(array_map('trim', explode("\n", $c['learn'] ?? ''))); ?>
          <tr><th scope="row"><a href="<?= e(url('/courses/' . $c['slug'])) ?>"><?= e($c['title']) ?></a></th><td><?= e($c['level'] ?? '') ?></td><td><?= e(implode(', ', array_slice($l, 0, 3))) ?>…</td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?= part_cta('Not sure which course to choose?', 'Tell us what you want to make and how much time you have. We will suggest the right course and batch.') ?>
