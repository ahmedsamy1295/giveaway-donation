<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);
$rows = giveaways_with_counts('g.id = ?', [$id]);
if (!$rows || !$rows[0]['id']) { http_response_code(404); flash('danger', 'Giveaway not found.'); redirect('giveaways.php'); }
$g = $rows[0];
$open = giveaway_is_open($g);

$joined = false;
if (is_logged_in()) {
    $st = db()->prepare('SELECT 1 FROM giveaway_entries WHERE giveaway_id = ? AND user_id = ?');
    $st->execute([$id, current_user()['id']]);
    $joined = (bool)$st->fetchColumn();
}

$pageTitle = $g['title'];
$activeNav = 'giveaways';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><div class="container"><span class="badge bg-warning text-dark mb-2"><i class="bi bi-gift"></i> <?= e($g['prize']) ?></span><h1><?= e($g['title']) ?></h1></div></section>
<section class="section pt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-7">
        <img class="img-fluid rounded-4 shadow mb-4 w-100" src="<?= e(img($g['image_url'])) ?>" alt="<?= e($g['prize']) ?>">
        <h3>About the prize</h3>
        <p class="text-muted" style="white-space:pre-line"><?= e($g['description']) ?></p>
        <h4 class="mt-4">Rules</h4>
        <p class="text-muted" style="white-space:pre-line"><?= e($g['rules'] ?: 'One entry per registered account.') ?></p>
        <h4 class="mt-4">Entry requirements</h4>
        <p class="text-muted"><?= e($g['requirements'] ?: 'Free account required.') ?></p>
      </div>
      <div class="col-lg-5">
        <div class="card dash-card p-4 position-sticky" style="top:90px">
          <h5 class="display-font">Time left to enter</h5>
          <div class="countdown mb-3" data-deadline="<?= e(date('Y-m-d\TH:i:s', strtotime($g['deadline']))) ?>"></div>
          <p class="small text-muted mb-1"><i class="bi bi-calendar-event"></i> Deadline: <?= e(date('M j, Y · g:i A', strtotime($g['deadline']))) ?></p>
          <p class="small text-muted mb-3"><i class="bi bi-people"></i> <?= (int)$g['entries_count'] ?> participant<?= $g['entries_count'] == 1 ? '' : 's' ?></p>

          <?php if ($g['status'] === 'drawn'): ?>
            <div class="alert alert-success mb-0"><i class="bi bi-trophy-fill"></i> <strong>Winner:</strong> <?= e($g['winner_name'] ?? 'Announced') ?>
              <div class="small mt-1">Drawn on <?= e(date('M j, Y g:i A', strtotime($g['drawn_at']))) ?> by random selection among <?= (int)$g['entries_count'] ?> entries.</div></div>
          <?php elseif ($g['status'] === 'cancelled'): ?>
            <div class="alert alert-secondary mb-0">This giveaway was cancelled.</div>
          <?php elseif (!$open): ?>
            <div class="alert alert-warning mb-0">Entries are closed. The winner will be announced soon.</div>
          <?php elseif ($joined): ?>
            <div class="alert alert-success mb-0"><i class="bi bi-check-circle-fill"></i> You've joined this giveaway. Good luck!</div>
          <?php elseif (!is_logged_in()): ?>
            <a class="btn btn-brand w-100 mb-2" href="<?= url('login.php') ?>">Log in to join</a>
            <a class="btn btn-outline-brand w-100" href="<?= url('register.php') ?>">Create free account</a>
          <?php else: ?>
            <form method="post" action="<?= url('join_giveaway.php') ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="giveaway_id" value="<?= (int)$g['id'] ?>">
              <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="agree" required><label class="form-check-label small" for="agree">I have read and accept the giveaway rules.</label></div>
              <button class="btn btn-accent btn-lg w-100"><i class="bi bi-gift-fill"></i> Join Giveaway</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
