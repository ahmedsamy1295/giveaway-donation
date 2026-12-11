<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$errors = [];
$form = null; // null = list view; array = add/edit form

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    if ($action === 'delete') {
        db()->prepare('DELETE FROM campaigns WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('success', 'Campaign deleted.'); redirect('admin/campaigns.php');
    }
    if ($action === 'save') {
        $form = [
            'id' => (int)($_POST['id'] ?? 0), 'title' => post('title'), 'category' => post('category'), 'description' => post('description'),
            'image_url' => post('image_url'), 'target_amount' => post('target_amount'), 'end_date' => post('end_date'),
            'status' => post('status'), 'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        ];
        if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 150) $errors['title'] = 'Title must be 3-150 characters.';
        if ($form['category'] === '' || mb_strlen($form['category']) > 50) $errors['category'] = 'Category is required (max 50 characters).';
        if (mb_strlen($form['description']) < 10) $errors['description'] = 'Description must be at least 10 characters.';
        if (!valid_url_or_empty($form['image_url'])) $errors['image_url'] = 'Enter a valid http(s) image URL.';
        if (!is_numeric($form['target_amount']) || (float)$form['target_amount'] <= 0) $errors['target_amount'] = 'Target must be a positive number.';
        if ($form['end_date'] !== '' && !strtotime($form['end_date'])) $errors['end_date'] = 'Invalid date.';
        if (!in_array($form['status'], ['active', 'completed', 'closed'], true)) $form['status'] = 'active';

        if (!$errors) {
            $p = [$form['title'], $form['category'], $form['description'], $form['image_url'] ?: null, round((float)$form['target_amount'], 2),
                  $form['end_date'] ?: null, $form['status'], $form['is_featured']];
            if ($form['id']) {
                $p[] = $form['id'];
                db()->prepare('UPDATE campaigns SET title=?, category=?, description=?, image_url=?, target_amount=?, end_date=?, status=?, is_featured=? WHERE id=?')->execute($p);
                flash('success', 'Campaign updated.');
            } else {
                $p[] = current_user()['id'];
                db()->prepare('INSERT INTO campaigns (title, category, description, image_url, target_amount, end_date, status, is_featured, created_by) VALUES (?,?,?,?,?,?,?,?,?)')->execute($p);
                flash('success', 'Campaign created.');
            }
            redirect('admin/campaigns.php');
        }
    }
} elseif (isset($_GET['new'])) {
    $form = ['id' => 0, 'title' => '', 'category' => '', 'description' => '', 'image_url' => '', 'target_amount' => '', 'end_date' => '', 'status' => 'active', 'is_featured' => 0];
} elseif (isset($_GET['edit'])) {
    $st = db()->prepare('SELECT * FROM campaigns WHERE id = ?'); $st->execute([(int)$_GET['edit']]);
    $form = $st->fetch() ?: null;
    if (!$form) { flash('danger', 'Campaign not found.'); redirect('admin/campaigns.php'); }
}

$list = $form ? [] : campaigns_with_progress('1=1', [], 'c.created_at DESC');
$pageTitle = $form ? ($form['id'] ? 'Edit Campaign' : 'New Campaign') : 'Manage Campaigns';
$adminActive = 'campaigns';
require __DIR__ . '/../includes/admin_header.php';
function ferr(array $e, string $k): string { return isset($e[$k]) ? '<div class="invalid-feedback">' . e($e[$k]) . '</div>' : ''; }
function fcls(array $e, string $k): string { return isset($e[$k]) ? ' is-invalid' : ''; }
?>
<?php if ($form): ?>
<div class="dash-card p-4"><form method="post" class="needs-validation" novalidate>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
  <div class="row g-3">
    <div class="col-md-8"><label class="form-label">Title</label><input class="form-control<?= fcls($errors,'title') ?>" name="title" value="<?= e($form['title']) ?>" required minlength="3" maxlength="150"><?= ferr($errors,'title') ?></div>
    <div class="col-md-4"><label class="form-label">Category</label><input class="form-control<?= fcls($errors,'category') ?>" name="category" value="<?= e($form['category']) ?>" required maxlength="50" list="cats"><datalist id="cats"><option>Water</option><option>Education</option><option>Health</option><option>Relief</option><option>Environment</option></datalist><?= ferr($errors,'category') ?></div>
    <div class="col-12"><label class="form-label">Description</label><textarea class="form-control<?= fcls($errors,'description') ?>" name="description" rows="5" required minlength="10"><?= e($form['description']) ?></textarea><?= ferr($errors,'description') ?></div>
    <div class="col-12"><label class="form-label">Image URL</label><input class="form-control<?= fcls($errors,'image_url') ?>" name="image_url" value="<?= e($form['image_url']) ?>" placeholder="https://…"><?= ferr($errors,'image_url') ?></div>
    <div class="col-md-4"><label class="form-label">Target amount (<?= e(CURRENCY) ?>)</label><input class="form-control<?= fcls($errors,'target_amount') ?>" type="number" step="0.01" min="1" name="target_amount" value="<?= e($form['target_amount']) ?>" required><?= ferr($errors,'target_amount') ?></div>
    <div class="col-md-4"><label class="form-label">End date</label><input class="form-control<?= fcls($errors,'end_date') ?>" type="date" name="end_date" value="<?= e($form['end_date']) ?>"><?= ferr($errors,'end_date') ?></div>
    <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach (['active','completed','closed'] as $s): ?><option <?= $form['status']===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" id="f" value="1" <?= $form['is_featured'] ? 'checked' : '' ?>><label class="form-check-label" for="f">Featured on home page</label></div></div>
    <div class="col-12 d-flex gap-2"><button class="btn btn-brand px-4">Save campaign</button><a class="btn btn-light border" href="<?= url('admin/campaigns.php') ?>">Cancel</a></div>
  </div>
</form></div>
<?php else: ?>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-brand" href="?new=1"><i class="bi bi-plus-lg"></i> Add campaign</a></div>
<div class="dash-card p-3"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th></th><th>Campaign</th><th>Raised / Target</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
  <?php foreach ($list as $c): ?>
  <tr><td><img class="thumb" src="<?= e(img($c['image_url'])) ?>" alt=""></td>
    <td><strong><?= e($c['title']) ?></strong><div class="small text-muted"><?= e($c['category']) ?><?= $c['is_featured'] ? ' · ★ featured' : '' ?></div></td>
    <td><?= money0($c['raised']) ?> / <?= money0($c['target_amount']) ?> <span class="text-muted small">(<?= campaign_percent($c) ?>%)</span></td>
    <td><span class="badge bg-<?= $c['status']==='active'?'success':'secondary' ?>"><?= e($c['status']) ?></span></td>
    <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="?edit=<?= (int)$c['id'] ?>"><i class="bi bi-pencil"></i></a>
      <form method="post" class="d-inline" data-confirm="Delete this campaign and all its donations?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
