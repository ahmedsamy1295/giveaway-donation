<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$rows = campaigns_with_progress('c.id = ?', [$id]);
if (!$rows || !$rows[0]['id']) { http_response_code(404); flash('danger', 'Campaign not found.'); redirect('campaigns.php'); }
$c = $rows[0];
$pct = campaign_percent($c);

$st = db()->prepare("SELECT d.amount, d.message, d.is_anonymous, d.created_at, u.full_name
                     FROM donations d JOIN users u ON u.id = d.user_id
                     WHERE d.campaign_id = ? AND d.status = 'confirmed' ORDER BY d.created_at DESC LIMIT 8");
$st->execute([$id]);
$recent = $st->fetchAll();

$pageTitle = $c['title'];
$activeNav = 'campaigns';
require __DIR__ . '/includes/header.php';
$daysLeft = $c['end_date'] ? (int)ceil((strtotime($c['end_date']) - time()) / 86400) : null;
?>
<section class="page-hero"><div class="container"><span class="badge bg-warning text-dark mb-2"><?= e($c['category']) ?></span><h1><?= e($c['title']) ?></h1></div></section>
<section class="section pt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-7">
        <img class="img-fluid rounded-4 shadow mb-4 w-100" src="<?= e(img($c['image_url'])) ?>" alt="<?= e($c['title']) ?>">
        <h3 class="mb-3">About this campaign</h3>
        <p class="text-muted" style="white-space:pre-line"><?= e($c['description']) ?></p>
        <h5 class="mt-5 mb-3">Recent supporters</h5>
        <?php if ($recent): ?>
          <ul class="list-group list-group-flush dash-card">
            <?php foreach ($recent as $r): ?>
              <li class="list-group-item d-flex justify-content-between align-items-start py-3">
                <div><strong><?= $r['is_anonymous'] ? 'Anonymous' : e($r['full_name']) ?></strong>
                  <?php if ($r['message']): ?><div class="small text-muted">&ldquo;<?= e($r['message']) ?>&rdquo;</div><?php endif; ?></div>
                <span class="badge bg-success-subtle text-success-emphasis fs-6"><?= money0($r['amount']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?><p class="text-muted">Be the first to support this campaign!</p><?php endif; ?>
      </div>

      <div class="col-lg-5">
        <div class="card dash-card p-4 position-sticky" style="top:90px" id="donate">
          <div class="display-font fs-2"><?= money0($c['raised']) ?></div>
          <div class="text-muted mb-2">raised of <?= money0($c['target_amount']) ?> goal</div>
          <div class="progress mb-2"><div class="progress-bar" style="width:0" data-percent="<?= $pct ?>"></div></div>
          <div class="amounts mb-3"><span><strong><?= $pct ?>%</strong> funded</span><span><?= (int)$c['donors'] ?> donor<?= $c['donors'] == 1 ? '' : 's' ?><?= $daysLeft !== null && $daysLeft > 0 ? ' · ' . $daysLeft . ' days left' : '' ?></span></div>

          <?php if ($c['status'] !== 'active'): ?>
            <div class="alert alert-secondary mb-0">This campaign is <?= e($c['status']) ?> and no longer accepts donations.</div>
          <?php elseif (!is_logged_in()): ?>
            <a class="btn btn-brand w-100 mb-2" href="<?= url('login.php') ?>">Log in to donate</a>
            <a class="btn btn-outline-brand w-100" href="<?= url('register.php') ?>">Create account</a>
          <?php else: ?>
            <div class="demo-note mb-3"><i class="bi bi-exclamation-triangle"></i> <strong>Demo donation.</strong> No real payment is processed.
              <?= DONATION_AUTO_CONFIRM ? '' : 'Donations stay pending until an admin confirms them.' ?></div>
            <form method="post" action="<?= url('donate.php') ?>" class="needs-validation">
              <?= csrf_field() ?>
              <input type="hidden" name="campaign_id" value="<?= (int)$c['id'] ?>">
              <label class="form-label fw-semibold" for="amount">Amount (<?= e(CURRENCY) ?>)</label>
              <input class="form-control form-control-lg mb-2" type="number" id="amount" name="amount" min="<?= MIN_DONATION ?>" max="<?= MAX_DONATION ?>" step="0.01" required placeholder="Enter amount">
              <div class="quick-amt d-flex flex-wrap gap-2 mb-3">
                <?php foreach ([10, 25, 50, 100, 250] as $a): ?><button type="button" class="btn btn-sm btn-outline-brand" data-amount="<?= $a ?>"><?= CURRENCY . $a ?></button><?php endforeach; ?>
              </div>
              <label class="form-label" for="message">Message (optional)</label>
              <input class="form-control mb-2" id="message" name="message" maxlength="255" placeholder="Words of support">
              <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="anonymous" id="anon" value="1"><label class="form-check-label" for="anon">Donate anonymously</label></div>
              <button class="btn btn-accent btn-lg w-100"><i class="bi bi-heart-fill"></i> Donate (demo)</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
