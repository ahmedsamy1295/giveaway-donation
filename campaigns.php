<?php
$pageTitle = 'Donation Campaigns';
$activeNav = 'campaigns';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/cards.php';

$cat = trim($_GET['category'] ?? '');
$q   = trim($_GET['q'] ?? '');
$where = "c.status IN ('active','completed')";
$params = [];
if ($cat !== '') { $where .= ' AND c.category = ?'; $params[] = $cat; }
if ($q !== '')   { $where .= ' AND (c.title LIKE ? OR c.description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
$campaigns  = campaigns_with_progress($where, $params, "FIELD(c.status,'active','completed'), c.created_at DESC");
$categories = db()->query("SELECT DISTINCT category FROM campaigns WHERE status IN ('active','completed') ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
?>
<section class="page-hero"><div class="container"><h1>Donation Campaigns</h1><p>Choose a cause and help it reach its goal.</p></div></section>
<section class="section pt-4">
  <div class="container">
    <div class="demo-note mb-4"><i class="bi bi-info-circle"></i> <strong>Demo platform:</strong> donations are recorded for demonstration. No real payment is taken.</div>
    <form class="row g-2 mb-4" method="get">
      <div class="col-md-5"><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search campaigns…"></div>
      <div class="col-md-4"><select class="form-select" name="category"><option value="">All categories</option>
        <?php foreach ($categories as $k): ?><option <?= $k === $cat ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-3 d-grid"><button class="btn btn-brand">Filter</button></div>
    </form>
    <div class="row g-4">
      <?php foreach ($campaigns as $c) render_campaign_card($c); ?>
      <?php if (!$campaigns): ?><div class="col-12 text-center text-muted py-5">No campaigns match your search.</div><?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
