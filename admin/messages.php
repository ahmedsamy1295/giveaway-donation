<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    if (post('action') === 'read') db()->prepare('UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
    if (post('action') === 'delete') { db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]); flash('success', 'Message deleted.'); }
    redirect('admin/messages.php');
}
$rows = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 200')->fetchAll();
$pageTitle = 'Contact Messages'; $adminActive = 'messages';
require __DIR__ . '/../includes/admin_header.php';
?>
<?php foreach ($rows as $m): ?>
<div class="dash-card p-4 mb-3 <?= $m['is_read'] ? '' : 'border-start border-4 border-warning' ?>">
  <div class="d-flex justify-content-between flex-wrap gap-2"><div><strong><?= e($m['subject']) ?></strong>
    <div class="small text-muted"><?= e($m['name']) ?> &lt;<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>&gt; · <?= e(date('M j, Y g:i A', strtotime($m['created_at']))) ?></div></div>
    <div class="d-flex gap-1"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $m['is_read'] ? 'Mark unread' : 'Mark read' ?></button></form>
    <form method="post" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div></div>
  <p class="mt-3 mb-0" style="white-space:pre-line"><?= e($m['message']) ?></p>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="text-muted">No messages yet.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
