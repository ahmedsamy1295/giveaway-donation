<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
$uid = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    if ($action === 'profile') {
        $name = post('full_name'); $phone = post('phone');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) flash('danger', 'Name must be 2-100 characters.');
        elseif ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,30}$/', $phone)) flash('danger', 'Enter a valid phone number.');
        else {
            db()->prepare('UPDATE users SET full_name = ?, phone = ? WHERE id = ?')->execute([$name, $phone ?: null, $uid]);
            $_SESSION['user']['name'] = $name;
            flash('success', 'Profile updated.');
        }
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_password'] ?? ''); $new = (string)($_POST['new_password'] ?? ''); $new2 = (string)($_POST['new_password_confirm'] ?? '');
        $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?'); $st->execute([$uid]);
        if (!password_verify($cur, (string)$st->fetchColumn())) flash('danger', 'Current password is incorrect.');
        elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) flash('danger', 'New password must be at least 8 characters with a letter and a number.');
        elseif ($new !== $new2) flash('danger', 'New passwords do not match.');
        else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password changed.');
        }
    }
    redirect('dashboard.php');
}

$st = db()->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$uid]); $me = $st->fetch();

$st = db()->prepare("SELECT d.*, c.title AS campaign_title FROM donations d JOIN campaigns c ON c.id = d.campaign_id WHERE d.user_id = ? ORDER BY d.created_at DESC");
$st->execute([$uid]); $donations = $st->fetchAll();

$st = db()->prepare("SELECT e.id AS entry_id, e.created_at AS joined_at, g.id, g.title, g.prize, g.deadline, g.status, g.winner_entry_id
                     FROM giveaway_entries e JOIN giveaways g ON g.id = e.giveaway_id WHERE e.user_id = ? ORDER BY e.created_at DESC");
$st->execute([$uid]); $entries = $st->fetchAll();

$totalGiven = 0; foreach ($donations as $d) if ($d['status'] === 'confirmed') $totalGiven += $d['amount'];
$wins = count(array_filter($entries, fn($x) => (int)$x['winner_entry_id'] === (int)$x['entry_id']));

$pageTitle = 'My Dashboard';
require __DIR__ . '/includes/header.php';
$badge = ['confirmed' => 'success', 'pending' => 'warning', 'rejected' => 'danger'];
?>
<section class="page-hero"><div class="container"><h1>My Dashboard</h1><p>Your profile, donations and giveaway entries.</p></div></section>
<section class="section pt-5"><div class="container">
  <div class="row g-4 mb-4">
    <?php foreach ([['bi-cash-coin','Total donated',money($totalGiven)],['bi-heart','Donations',count($donations)],['bi-gift','Giveaways joined',count($entries)],['bi-trophy','Giveaways won',$wins]] as $k): ?>
    <div class="col-6 col-lg-3"><div class="dash-card kpi d-flex gap-3 align-items-center"><div class="icon"><i class="bi <?= $k[0] ?>"></i></div><div><div class="num"><?= e($k[2]) ?></div><div class="small text-muted"><?= e($k[1]) ?></div></div></div></div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card dash-card p-4 mb-4">
        <div class="d-flex align-items-center gap-3 mb-3"><div class="profile-avatar"><?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?></div>
          <div><h5 class="mb-0"><?= e($me['full_name']) ?></h5><div class="small text-muted"><?= e($me['email']) ?></div><span class="badge bg-secondary-subtle text-secondary-emphasis"><?= e(ucfirst($me['role'])) ?></span></div></div>
        <p class="small text-muted mb-3">Member since <?= e(date('M j, Y', strtotime($me['created_at']))) ?></p>
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?><input type="hidden" name="action" value="profile">
          <label class="form-label small" for="full_name">Full name</label>
          <input class="form-control mb-2" id="full_name" name="full_name" value="<?= e($me['full_name']) ?>" required minlength="2" maxlength="100">
          <label class="form-label small" for="phone">Phone</label>
          <input class="form-control mb-3" id="phone" name="phone" value="<?= e($me['phone']) ?>" maxlength="30">
          <button class="btn btn-brand btn-sm w-100">Save profile</button>
        </form>
      </div>
      <div class="card dash-card p-4">
        <h6 class="mb-3">Change password</h6>
        <form method="post" class="needs-validation" novalidate>
          <?= csrf_field() ?><input type="hidden" name="action" value="password">
          <input class="form-control mb-2" type="password" name="current_password" placeholder="Current password" required autocomplete="current-password">
          <input class="form-control mb-2" type="password" id="np" name="new_password" placeholder="New password" required minlength="8" data-pattern="^(?=.*[A-Za-z])(?=.*\d).+$" data-pattern-msg="Include a letter and a number." autocomplete="new-password">
          <input class="form-control mb-3" type="password" name="new_password_confirm" placeholder="Confirm new password" required data-match="#np" autocomplete="new-password">
          <button class="btn btn-outline-brand btn-sm w-100">Update password</button>
        </form>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="card dash-card p-4 mb-4">
        <h5 class="display-font mb-3">Donation history</h5>
        <?php if ($donations): ?>
        <div class="table-responsive"><table class="table align-middle mb-0">
          <thead><tr><th>Date</th><th>Campaign</th><th class="text-end">Amount</th><th>Status</th></tr></thead><tbody>
          <?php foreach ($donations as $d): ?>
            <tr><td class="small text-muted"><?= e(date('M j, Y', strtotime($d['created_at']))) ?></td>
              <td><a href="<?= url('campaign.php?id=' . (int)$d['campaign_id']) ?>"><?= e($d['campaign_title']) ?></a><?php if ($d['is_demo']): ?> <span class="badge bg-light text-muted border">demo</span><?php endif; ?></td>
              <td class="text-end fw-semibold"><?= money($d['amount']) ?></td>
              <td><span class="badge bg-<?= $badge[$d['status']] ?? 'secondary' ?>"><?= e(ucfirst($d['status'])) ?></span></td></tr>
          <?php endforeach; ?></tbody></table></div>
        <?php else: ?><p class="text-muted mb-0">No donations yet. <a href="<?= url('campaigns.php') ?>">Browse campaigns</a>.</p><?php endif; ?>
      </div>

      <div class="card dash-card p-4">
        <h5 class="display-font mb-3">My giveaways</h5>
        <?php if ($entries): ?>
        <div class="table-responsive"><table class="table align-middle mb-0">
          <thead><tr><th>Giveaway</th><th>Prize</th><th>Joined</th><th>Result</th></tr></thead><tbody>
          <?php foreach ($entries as $x):
            $won = (int)$x['winner_entry_id'] === (int)$x['entry_id'];
            if ($x['status'] === 'drawn') { $res = $won ? '<span class="badge bg-success"><i class="bi bi-trophy-fill"></i> You won!</span>' : '<span class="badge bg-secondary">Not selected</span>'; }
            elseif (strtotime($x['deadline']) > time()) $res = '<span class="badge bg-info text-dark">Open</span>';
            else $res = '<span class="badge bg-warning text-dark">Awaiting draw</span>'; ?>
            <tr><td><a href="<?= url('giveaway.php?id=' . (int)$x['id']) ?>"><?= e($x['title']) ?></a></td><td><?= e($x['prize']) ?></td>
              <td class="small text-muted"><?= e(date('M j, Y', strtotime($x['joined_at']))) ?></td><td><?= $res ?></td></tr>
          <?php endforeach; ?></tbody></table></div>
        <?php else: ?><p class="text-muted mb-0">You haven't joined any giveaways. <a href="<?= url('giveaways.php') ?>">See giveaways</a>.</p><?php endif; ?>
      </div>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
