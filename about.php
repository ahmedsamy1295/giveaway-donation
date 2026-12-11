<?php
$pageTitle = 'About Us';
$activeNav = 'about';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>About <?= e(SITE_NAME) ?></h1><p>Our mission is to make giving simple, transparent and rewarding.</p></div></section>

<section class="section">
  <div class="container">
    <div class="row align-items-center gy-4">
      <div class="col-lg-6 reveal"><img class="img-fluid rounded-4 shadow" src="https://picsum.photos/seed/mission-hands/900/650" alt="Hands joined together" loading="lazy"></div>
      <div class="col-lg-6 reveal">
        <h2>Our mission</h2>
        <p class="text-muted">We believe everyone can contribute to a better community. <?= e(SITE_NAME) ?> brings together donation campaigns and free giveaways so people can support causes, celebrate generosity, and see the impact of every contribution.</p>
        <p class="text-muted">This platform is a university web-development project. Donations are <strong>demo donations</strong> and no real payments are processed.</p>
      </div>
    </div>
  </div>
</section>

<section class="section" style="background:#fff">
  <div class="container">
    <div class="section-title reveal"><span class="eyebrow">How it works</span><h2>Donations</h2></div>
    <div class="row g-4">
      <?php foreach ([['bi-person-plus','1. Create an account','Sign up for free to track your activity.'],['bi-search-heart','2. Choose a campaign','Browse causes and read their story and progress.'],['bi-cash-coin','3. Donate','Enter an amount. The campaign progress updates right away.']] as $s): ?>
      <div class="col-md-4 reveal"><div class="card card-soft step-card"><div class="icon-circle"><i class="bi <?= $s[0] ?>"></i></div><h5><?= e($s[1]) ?></h5><p class="text-muted mb-0"><?= e($s[2]) ?></p></div></div>
      <?php endforeach; ?>
    </div>

    <div class="section-title reveal mt-5"><h2>Giveaways</h2></div>
    <div class="row g-4">
      <?php foreach ([['bi-gift','1. Pick a giveaway','See the prize, rules, requirements and deadline.'],['bi-hand-index-thumb','2. Join once','One entry per account, before the countdown ends.'],['bi-trophy','3. Fair draw','After the deadline an admin runs a random draw; the result is recorded and shown publicly.']] as $s): ?>
      <div class="col-md-4 reveal"><div class="card card-soft step-card"><div class="icon-circle"><i class="bi <?= $s[0] ?>"></i></div><h5><?= e($s[1]) ?></h5><p class="text-muted mb-0"><?= e($s[2]) ?></p></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container"><div class="row g-4 text-center">
    <?php foreach ([['bi-shield-check','Transparent','Progress and results are always visible.'],['bi-lightning-charge','Simple','A clean experience on every device.'],['bi-people','Community','Built around people who want to help.']] as $v): ?>
    <div class="col-md-4 reveal"><div class="icon-circle"><i class="bi <?= $v[0] ?>"></i></div><h5><?= e($v[1]) ?></h5><p class="text-muted"><?= e($v[2]) ?></p></div>
    <?php endforeach; ?>
  </div></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
