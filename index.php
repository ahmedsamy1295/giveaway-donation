<?php
$pageTitle = 'Give. Share. Win.';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/cards.php';

$stats     = site_stats();
$campaigns = campaigns_with_progress("c.status='active' AND c.is_featured=1", [], 'c.created_at DESC', 3);
if (!$campaigns) $campaigns = campaigns_with_progress("c.status='active'", [], 'c.created_at DESC', 3);
$giveaways = giveaways_with_counts("g.status='active' AND g.deadline > NOW()", [], 'g.deadline ASC', 3);
$joined    = joined_giveaway_ids();
?>
<section class="hero">
  <div class="container position-relative">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <span class="badge-pill d-inline-block mb-3"><i class="bi bi-stars"></i> Donate to causes &middot; Join free giveaways</span>
        <h1 class="mb-3">Small acts of kindness can change <span style="color:var(--accent)">a whole community</span>.</h1>
        <p class="lead mb-4">Support verified campaigns for water, education and relief, and take part in free giveaways, all in one place.</p>
        <div class="d-flex flex-wrap gap-2">
          <a href="<?= url('campaigns.php') ?>" class="btn btn-accent btn-lg px-4"><i class="bi bi-heart-fill"></i> Donate Now</a>
          <a href="<?= url('giveaways.php') ?>" class="btn btn-outline-light btn-lg px-4"><i class="bi bi-gift"></i> View Giveaways</a>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="container">
  <div class="stats reveal">
    <div class="row text-center gy-3">
      <div class="col-6 col-md-3"><div class="stat-num" data-count="<?= (float)$stats['total_donated'] ?>" data-prefix="<?= e(CURRENCY) ?>">0</div><div class="stat-label">Total donated</div></div>
      <div class="col-6 col-md-3"><div class="stat-num" data-count="<?= $stats['donors'] ?>">0</div><div class="stat-label">Generous donors</div></div>
      <div class="col-6 col-md-3"><div class="stat-num" data-count="<?= $stats['active_campaigns'] ?>">0</div><div class="stat-label">Active campaigns</div></div>
      <div class="col-6 col-md-3"><div class="stat-num" data-count="<?= $stats['active_giveaways'] ?>">0</div><div class="stat-label">Open giveaways</div></div>
    </div>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="section-title reveal"><span class="eyebrow">Featured campaigns</span><h2>Causes that need you now</h2><p>Every contribution moves a campaign closer to its goal.</p></div>
    <div class="row g-4">
      <?php foreach ($campaigns as $c) render_campaign_card($c); ?>
      <?php if (!$campaigns): ?><p class="text-center text-muted">No active campaigns yet.</p><?php endif; ?>
    </div>
    <div class="text-center mt-4"><a href="<?= url('campaigns.php') ?>" class="btn btn-outline-brand px-4">All campaigns <i class="bi bi-arrow-right"></i></a></div>
  </div>
</section>

<section class="section" style="background:#fff">
  <div class="container">
    <div class="section-title reveal"><span class="eyebrow">Featured giveaways</span><h2>Free to join, fair to win</h2><p>One entry per person. Winners are drawn randomly and recorded.</p></div>
    <div class="row g-4">
      <?php foreach ($giveaways as $g) render_giveaway_card($g, in_array((int)$g['id'], $joined, true)); ?>
      <?php if (!$giveaways): ?><p class="text-center text-muted">No open giveaways right now. Check back soon!</p><?php endif; ?>
    </div>
    <div class="text-center mt-4"><a href="<?= url('giveaways.php') ?>" class="btn btn-outline-brand px-4">All giveaways <i class="bi bi-arrow-right"></i></a></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="row align-items-center gy-4">
      <div class="col-lg-6 reveal"><img class="img-fluid rounded-4 shadow" src="https://picsum.photos/seed/about-volunteers/900/650" alt="Volunteers working together" loading="lazy"></div>
      <div class="col-lg-6 reveal">
        <span class="eyebrow text-uppercase fw-bold small" style="color:var(--accent-dark);letter-spacing:.12em">About us</span>
        <h2 class="my-2">A transparent place to do good</h2>
        <p class="text-muted">We connect generous people with causes that matter. Every campaign shows its target, progress and story, and every giveaway shows its rules, deadline and result.</p>
        <ul class="list-unstyled">
          <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Clear progress on every campaign</li>
          <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Fair, recorded random winner draws</li>
          <li class="mb-3"><i class="bi bi-check-circle-fill text-success me-2"></i>Track your donations and entries in one dashboard</li>
        </ul>
        <a href="<?= url('about.php') ?>" class="btn btn-brand px-4">Learn more</a>
      </div>
    </div>
  </div>
</section>

<section class="section" style="background:#fff">
  <div class="container">
    <div class="section-title reveal"><span class="eyebrow">Testimonials</span><h2>What our community says</h2></div>
    <div class="row g-4">
      <?php $t = [
        ['Sara A.', 'Donor', 'I could see exactly how close the water campaign was to its goal. Seeing the progress bar move made giving feel real.', 'testi-1'],
        ['Omar H.', 'Giveaway winner', 'The draw was clear and fair, and the rules were easy to understand. Great experience from start to finish.', 'testi-2'],
        ['Laila M.', 'Volunteer', 'A clean, simple platform. My whole class used it to support the school supplies drive.', 'testi-3'],
      ]; foreach ($t as $x): ?>
      <div class="col-md-4 reveal"><div class="card card-soft testimonial">
        <div class="quote">&ldquo;</div><p class="text-muted"><?= e($x[2]) ?></p>
        <div class="d-flex align-items-center gap-3 mt-3"><img class="avatar" src="https://picsum.photos/seed/<?= e($x[3]) ?>/100/100" alt="" loading="lazy"><div><strong><?= e($x[0]) ?></strong><div class="small text-muted"><?= e($x[1]) ?></div></div></div>
      </div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container"><div class="card-soft p-5 text-center reveal" style="background:linear-gradient(120deg,var(--brand-dark),var(--brand));color:#fff">
    <h2 class="mb-2">Ready to make a difference?</h2>
    <p class="mb-4 text-white-50">Create a free account to donate, join giveaways and track everything.</p>
    <a href="<?= url(is_logged_in() ? 'campaigns.php' : 'register.php') ?>" class="btn btn-accent btn-lg px-5"><?= is_logged_in() ? 'Browse campaigns' : 'Get started' ?></a>
  </div></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
