<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$errors = [];
$form = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');

    if ($action === 'delete') {
        db()->prepare('DELETE FROM giveaways WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Giveaway deleted.'); redirect('admin/giveaways.php');
    }

    if ($action === 'draw') {
        // Fair random draw, performed inside a transaction with a row lock so it can only happen once.
        $gid = (int)($_POST['id'] ?? 0);
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT * FROM giveaways WHERE id = ? FOR UPDATE'); $st->execute([$gid]); $g = $st->fetch();
            if (!$g) throw new RuntimeException('Giveaway not found.');
            if ($g['status'] !== 'active') throw new RuntimeException('A winner was already drawn or the giveaway is cancelled.');
            if (strtotime($g['deadline']) > time()) throw new RuntimeException('You can only draw after the deadline has passed.');
            $st = $pdo->prepare('SELECT id FROM giveaway_entries WHERE giveaway_id = ? ORDER BY id'); $st->execute([$gid]);
            $ids = $st->fetchAll(PDO::FETCH_COLUMN);
            if (!$ids) throw new RuntimeException('No participants to draw from.');
            $pick = random_int(0, count($ids) - 1); // cryptographically secure, uniform
            $log = sprintf('Random draw (random_int) picked entry #%d: position %d of %d eligible entries.', $ids[$pick], $pick + 1, count($ids));
            $pdo->prepare("UPDATE giveaways SET status='drawn', winner_entry_id=?, drawn_at=NOW(), drawn_by=?, draw_log=? WHERE id=?")
                ->execute([$ids[$pick], current_user()['id'], $log, $gid]);
            $pdo->commit();
            flash('success', 'Winner drawn and recorded. ' . $log);
        } catch (RuntimeException $e) {
            $pdo->rollBack(); flash('danger', $e->getMessage());
        }
        redirect('admin/giveaways.php');
    }

    if ($action === 'save') {
        $form = [
            'id' => (int)($_POST['id'] ?? 0), 'title' => post('title'), 'prize' => post('prize'), 'description' => post('description'),
            'rules' => post('rules'), 'requirements' => post('requirements'), 'image_url' => post('image_url'),
            'deadline' => post('deadline'), 'status' => post('status'), 'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        ];
        if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 150) $errors['title'] = 'Title must be 3-150 characters.';
        if ($form['prize'] === '' || mb_strlen($form['prize']) > 150) $errors['prize'] = 'Prize is required (max 150 characters).';
        if (mb_strlen($form['description']) < 10) $errors['description'] = 'Description must be at least 10 characters.';
        if (mb_strlen($form['requirements']) > 255) $errors['requirements'] = 'Max 255 characters.';
        if (!valid_url_or_empty($form['image_url'])) $errors['image_url'] = 'Enter a valid http(s) image URL.';
        $ts = strtotime($form['deadline']);
        if (!$ts) $errors['deadline'] = 'Choose a valid deadline.';
        if (!in_array($form['status'], ['active', 'drawn', 'cancelled'], true)) $form['status'] = 'active';

        if (!$errors) {
            $dl = date('Y-m-d H:i:s', $ts);
            if ($form['id']) {
                $cur = db()->prepare('SELECT status FROM giveaways WHERE id = ?'); $cur->execute([$form['id']]);
                $curStatus = $cur->fetchColumn();
                // "drawn" can only be set by the draw action, never by hand
                $status = $curStatus === 'drawn' ? 'drawn' : ($form['status'] === 'drawn' ? 'active' : $form['status']);
                db()->prepare('UPDATE giveaways SET title=?, prize=?, description=?, rules=?, requirements=?, image_url=?, deadline=?, status=?, is_featured=? WHERE id=?')
                    ->execute([$form['title'], $form['prize'], $form['description'], $form['rules'] ?: null, $form['requirements'] ?: null, $form['image_url'] ?: null, $dl, $status, $form['is_featured'], $form['id']]);
                flash('success', 'Giveaway updated.');
            } else {
                db()->prepare('INSERT INTO giveaways (title, prize, description, rules, requirements, image_url, deadline, status, is_featured, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$form['title'], $form['prize'], $form['description'], $form['rules'] ?: null, $form['requirements'] ?: null, $form['image_url'] ?: null, $dl, $form['status'] === 'cancelled' ? 'cancelled' : 'active', $form['is_featured'], current_user()['id']]);
                flash('success', 'Giveaway created.');
            }
            redirect('admin/giveaways.php');
        }
    }
} elseif (isset($_GET['new'])) {
    $form = ['id' => 0, 'title' => '', 'prize' => '', 'description' => '', 'rules' => '', 'requirements' => 'Free account required.', 'image_url' => '',
             'deadline' => date('Y-m-d\TH:i', strtotime('+14 days')), 'status' => 'active', 'is_featured' => 0];
} elseif (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM giveaways WHERE id = ?'); $st->execute([(int)$_GET['edit']]);
    $form = $st->fetch();
    if (!$form) { flash('danger', 'Giveaway not found.'); redirect('admin/giveaways.php'); }
    $form['deadline'] = date('Y-m-d\TH:i', strtotime($form['deadline']));
}
if ($form && !empty($form['deadline'])) $form['deadline'] = date('Y-m-d\TH:i', strtotime($form['deadline']) ?: time());

$list = $form ? [] : giveaways_with_counts('1=1', [], 'g.created_at DESC');
$pageTitle = $form ? ($form['id'] ? 'Edit Giveaway' : 'New Giveaway') : 'Manage Giveaways';
$adminActive = 'giveaways';
require __DIR__ . '/../includes/admin_header.php';
function ferr(array $e, string $k): string { return isset($e[$k]) ? '<div class="invalid-feedback">' . e($e[$k]) . '</div>' : ''; }
function fcls(array $e, string $k): string { return isset($e[$k]) ? ' is-invalid' : ''; }
?>
<?php if ($form): ?>
<div class="dash-card p-4"><form method="post" class="needs-validation" novalidate>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
  <div class="row g-3">
    <div class="col-md-7"><label class="form-label">Title</label><input class="form-control<?= fcls($errors,'title') ?>" name="title" value="<?= e($form['title']) ?>" required minlength="3" maxlength="150"><?= ferr($errors,'title') ?></div>
    <div class="col-md-5"><label class="form-label">Prize</label><input class="form-control<?= fcls($errors,'prize') ?>" name="prize" value="<?= e($form['prize']) ?>" required maxlength="150"><?= ferr($errors,'prize') ?></div>
    <div class="col-12"><label class="form-label">Description</label><textarea class="form-control<?= fcls($errors,'description') ?>" name="description" rows="3" required minlength="10"><?= e($form['description']) ?></textarea><?= ferr($errors,'description') ?></div>
    <div class="col-12"><label class="form-label">Rules <span class="text-muted small">(one per line)</span></label><textarea class="form-control" name="rules" rows="4"><?= e($form['rules']) ?></textarea></div>
    <div class="col-12"><label class="form-label">Entry requirements</label><input class="form-control<?= fcls($errors,'requirements') ?>" name="requirements" value="<?= e($form['requirements']) ?>" maxlength="255"><?= ferr($errors,'requirements') ?></div>
    <div class="col-12"><label class="form-label">Image URL</label><input class="form-control<?= fcls($errors,'image_url') ?>" name="image_url" value="<?= e($form['image_url']) ?>" placeholder="https://…"><?= ferr($errors,'image_url') ?></div>
    <div class="col-md-6"><label class="form-label">Deadline</label><input class="form-control<?= fcls($errors,'deadline') ?>" type="datetime-local" name="deadline" value="<?= e($form['deadline']) ?>" required><?= ferr($errors,'deadline') ?></div>
    <div class="col-md-6"><label class="form-label">Status</label>
      <select class="form-select" name="status" <?= $form['status']==='drawn' ? 'disabled' : '' ?>><?php foreach (['active','cancelled'] as $s): ?><option <?= $form['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?><?php if ($form['status']==='drawn'): ?><option selected>drawn</option><?php endif; ?></select></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" id="f" value="1" <?= $form['is_featured'] ? 'checked' : '' ?>><label class="form-check-label" for="f">Featured</label></div></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-brand px-4">Save giveaway</button><a class="btn btn-light border" href="<?= url('admin/giveaways.php') ?>">Cancel</a></div>
  </div>
</form></div>
<?php else: ?>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-brand" href="?new=1"><i class="bi bi-plus-lg"></i> Add giveaway</a></div>
<div class="dash-card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Giveaway</th><th>Deadline</th><th>Entries</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($list as $g): $ended = strtotime($g['deadline']) <= time(); ?>
  <tr><td><strong><?= e($g['title']) ?></strong><div class="small text-muted"><?= e($g['prize']) ?></div>
      <?php if ($g['status']==='drawn'): ?><div class="small text-success"><i class="bi bi-trophy-fill"></i> Winner: <?= e($g['winner_name'] ?? 'removed') ?></div><div class="small text-muted"><?= e($g['draw_log']) ?></div><?php endif; ?></td>
    <td class="small"><?= e(date('M j, Y g:i A', strtotime($g['deadline']))) ?></td>
    <td><a href="<?= url('admin/entries.php?giveaway=' . (int)$g['id']) ?>"><?= (int)$g['entries_count'] ?></a></td>
    <td><span class="badge bg-<?= $g['status']==='active' ? ($ended ? 'warning text-dark' : 'success') : ($g['status']==='drawn' ? 'primary' : 'secondary') ?>"><?= $g['status']==='active' && $ended ? 'ended – ready to draw' : e($g['status']) ?></span></td>
    <td class="text-end text-nowrap">
      <?php if ($g['status']==='active' && $ended && $g['entries_count'] > 0): ?>
        <form method="post" class="d-inline" data-confirm="Draw a random winner now? This cannot be undone."><?= csrf_field() ?><input type="hidden" name="action" value="draw"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn-sm btn-accent"><i class="bi bi-trophy"></i> Draw winner</button></form>
      <?php endif; ?>
      <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= (int)$g['id'] ?>"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline" data-confirm="Delete this giveaway and its entries?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
