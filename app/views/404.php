<?php require_once __DIR__ . '/partials.php'; ?>
<section class="phero noimg"><div class="phtxt">
  <span class="kicker">Error 404</span>
  <h1>Sorry, this page isn't here</h1>
  <p class="lede">The page may have moved. Try one of these instead, or <a href="<?= e(url('/contact')) ?>">contact us</a>.</p>
  <div class="acts"><a class="btn pri" href="<?= e(url('/')) ?>">Go to home page</a><a class="btn sec" href="<?= e(url('/courses')) ?>">See courses</a></div>
</div></section>
<?php if ($courses): ?><section class="band"><div class="wrap"><div class="cgrid"><?php foreach ($courses as $c) echo part_course_card($c); ?></div></div></section><?php endif; ?>
