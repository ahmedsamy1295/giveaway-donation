<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (post('action') === 'delete') {
        $st = db()->prepare("SELECT g.status FROM giveaway_entries e JOIN giveaways g ON g.id=e.giveaway_id WHERE e.id = ?");
        $st->execute([(int)$_POST['id']]);
        if ($st->fetchColumn() === 'drawn') flash('danger', 'Cannot remove entries after the winner was drawn.');
        else { db()->prepare('DELETE FROM giveaway_entries WHERE id = ?')->execute([(int)$_POST['id']]); flash('success', 'Participant removed.'); }
    }
    back('admin/entries.php');
}
$all = db()->query('SELECT id, title FROM giveaways ORDER BY created_at DESC')->fetchAll();
$gid = (int)($_GET['giveaway'] ?? ($all[0]['id'] ?? 0));
$g = null; $rows = [];
if ($gid) {
    $st = db()->prepare('SELECT * FROM giveaways WHERE id = ?'); $st->execute([$gid]); $g = $st->fetch();
    $st = db()->prepare('SELECT e.id, e.created_at, u.full_name, u.email FROM giveaway_entries e JOIN users u ON u.id=e.user_id WHERE e.giveaway_id = ? ORDER BY e.created_at');
    $st->execute([$gid]); $rows = $st->fetchAll();
}
$pageTitle = 'Giveaway Participants'; $adminActive = 'entries';
require __DIR__ . '/../includes/admin_header.php';
?>
<form class="mb-3" method="get"><select class="form-select" name="giveaway" onchange="this.form.submit()">
  <?php foreach ($all as $a): ?><option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === $gid ? 'selected' : '' ?>><?= e($a['title']) ?></option><?php endforeach; ?></select></form>
<?php if ($g): ?>
<div class="dash-card p-3"><div class="d-flex justify-content-between px-2 pb-2"><strong><?= count($rows) ?> participant<?= count($rows) == 1 ? '' : 's' ?></strong><span class="badge bg-secondary"><?= e($g['status']) ?></span></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>#</th><th>Participant</th><th>Joined</th><th></th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $i => $r): $win = (int)$g['winner_entry_id'] === (int)$r['id']; ?>
  <tr class="<?= $win ? 'table-success' : '' ?>"><td><?= $i + 1 ?></td><td><strong><?= e($r['full_name']) ?></strong><div class="small text-muted"><?= e($r['email']) ?></div></td>
    <td class="small text-muted"><?= e(date('M j, Y g:i A', strtotime($r['created_at']))) ?></td>
    <td><?= $win ? '<span class="badge bg-success"><i class="bi bi-trophy-fill"></i> Winner</span>' : '' ?></td>
    <td class="text-end"><?php if ($g['status'] !== 'drawn'): ?><form method="post" data-confirm="Remove this participant?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">No participants yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if ($g['draw_log']): ?><p class="small text-muted mt-3 mb-0 px-2"><i class="bi bi-journal-check"></i> Draw record: <?= e($g['draw_log']) ?> (<?= e(date('M j, Y g:i A', strtotime($g['drawn_at']))) ?>)</p><?php endif; ?></div>
<?php else: ?><p class="text-muted">No giveaways yet.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
