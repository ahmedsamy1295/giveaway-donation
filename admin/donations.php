<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $action = post('action');
    if ($action === 'confirm' || $action === 'reject') {
        db()->prepare('UPDATE donations SET status = ? WHERE id = ?')->execute([$action === 'confirm' ? 'confirmed' : 'rejected', $id]);
        flash('success', 'Donation ' . ($action === 'confirm' ? 'confirmed. Campaign progress updated.' : 'rejected.'));
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM donations WHERE id = ?')->execute([$id]); flash('success', 'Donation deleted.');
    }
    back('admin/donations.php');
}
$status = $_GET['status'] ?? '';
$where = in_array($status, ['pending', 'confirmed', 'rejected'], true) ? 'WHERE d.status = ' . db()->quote($status) : '';
$rows = db()->query("SELECT d.*, u.full_name, u.email, c.title FROM donations d JOIN users u ON u.id=d.user_id JOIN campaigns c ON c.id=d.campaign_id $where ORDER BY d.created_at DESC LIMIT 300")->fetchAll();
$pageTitle = 'Donations'; $adminActive = 'donations';
require __DIR__ . '/../includes/admin_header.php';
$badge = ['confirmed' => 'success', 'pending' => 'warning text-dark', 'rejected' => 'danger'];
?>
<div class="demo-note mb-3"><i class="bi bi-info-circle"></i> All donations are <strong>demo records</strong>; no real money is processed. Only <em>confirmed</em> donations count toward campaign progress.</div>
<div class="btn-group mb-3"><?php foreach (['' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected'] as $k => $l): ?>
  <a class="btn btn-sm <?= $status === $k ? 'btn-brand' : 'btn-outline-brand' ?>" href="?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="dash-card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Date</th><th>Donor</th><th>Campaign</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr><td class="small text-muted"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
    <td><strong><?= e($r['full_name']) ?></strong><?= $r['is_anonymous'] ? ' <span class="badge bg-light text-muted border">anon</span>' : '' ?><div class="small text-muted"><?= e($r['email']) ?></div></td>
    <td><?= e($r['title']) ?></td><td class="text-end fw-semibold"><?= money($r['amount']) ?></td>
    <td><span class="badge bg-<?= $badge[$r['status']] ?>"><?= e($r['status']) ?></span></td>
    <td class="text-end text-nowrap">
      <?php if ($r['status'] !== 'confirmed'): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="confirm"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-success" title="Confirm"><i class="bi bi-check-lg"></i></button></form><?php endif; ?>
      <?php if ($r['status'] !== 'rejected'): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-warning" title="Reject"><i class="bi bi-x-lg"></i></button></form><?php endif; ?>
      <form method="post" class="d-inline" data-confirm="Delete this donation record?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">No donations found.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
