<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$me = current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0); $action = post('action');
    if ($id === $me) { flash('danger', 'You cannot change your own account here.'); redirect('admin/users.php'); }
    if ($action === 'toggle') {
        db()->prepare('UPDATE users SET is_active = 1 - is_active WHERE id = ?')->execute([$id]); flash('success', 'User status updated.');
    } elseif ($action === 'role') {
        $role = post('role') === 'admin' ? 'admin' : 'user';
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]); flash('success', 'User role updated.');
    } elseif ($action === 'delete') {
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]); flash('success', 'User deleted (their donations and entries were removed too).');
    }
    redirect('admin/users.php');
}
$users = db()->query("SELECT u.*, (SELECT COUNT(*) FROM donations d WHERE d.user_id=u.id) AS dcount,
  (SELECT COUNT(*) FROM giveaway_entries e WHERE e.user_id=u.id) AS ecount FROM users u ORDER BY u.created_at DESC")->fetchAll();
$pageTitle = 'Manage Users'; $adminActive = 'users';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="dash-card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>User</th><th>Role</th><th>Donations</th><th>Entries</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($users as $u): $self = (int)$u['id'] === $me; ?>
  <tr><td><strong><?= e($u['full_name']) ?></strong><div class="small text-muted"><?= e($u['email']) ?></div></td>
    <td><?php if ($self): ?><span class="badge bg-primary">Admin (you)</span><?php else: ?>
      <form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <select name="role" class="form-select form-select-sm" onchange="this.form.submit()"><option value="user" <?= $u['role']==='user'?'selected':'' ?>>User</option><option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Admin</option></select></form><?php endif; ?></td>
    <td><?= (int)$u['dcount'] ?></td><td><?= (int)$u['ecount'] ?></td>
    <td><span class="badge bg-<?= $u['is_active'] ? 'success' : 'secondary' ?>"><?= $u['is_active'] ? 'Active' : 'Disabled' ?></span></td>
    <td class="text-end"><?php if (!$self): ?>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $u['is_active'] ? 'Disable' : 'Enable' ?></button></form>
      <form method="post" class="d-inline" data-confirm="Delete this user and all their donations and entries?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
    <?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
