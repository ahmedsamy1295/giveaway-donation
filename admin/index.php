<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$s = site_stats();
$recent = db()->query("SELECT d.amount, d.status, d.created_at, u.full_name, c.title FROM donations d JOIN users u ON u.id=d.user_id JOIN campaigns c ON c.id=d.campaign_id ORDER BY d.created_at DESC LIMIT 6")->fetchAll();
$top = campaigns_with_progress('1=1', [], 'raised DESC', 5);
$pageTitle = 'Website Overview';
$adminActive = 'index';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="row g-3 mb-4">
  <?php foreach ([
    ['bi-cash-coin','Total donated (confirmed)',money($s['total_donated'])],
    ['bi-people','Registered users',$s['users']],
    ['bi-heart','Active campaigns',$s['active_campaigns']],
    ['bi-gift','Open giveaways',$s['active_giveaways']],
    ['bi-person-check','Giveaway entries',$s['entries']],
    ['bi-hourglass-split','Pending donations',$s['pending']],
  ] as $k): ?>
  <div class="col-6 col-xl-4"><div class="dash-card kpi d-flex gap-3 align-items-center"><div class="icon"><i class="bi <?= $k[0] ?>"></i></div><div><div class="num"><?= e($k[2]) ?></div><div class="small text-muted"><?= e($k[1]) ?></div></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-4">
  <div class="col-xl-7"><div class="dash-card p-4 h-100"><h5 class="mb-3">Recent donations</h5>
    <div class="table-responsive"><table class="table mb-0"><tbody>
      <?php foreach ($recent as $r): ?><tr><td><strong><?= e($r['full_name']) ?></strong><div class="small text-muted"><?= e($r['title']) ?></div></td>
        <td class="text-end"><?= money($r['amount']) ?><div class="small text-muted"><?= e($r['status']) ?></div></td></tr><?php endforeach; ?>
      <?php if (!$recent): ?><tr><td class="text-muted">No donations yet.</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
  <div class="col-xl-5"><div class="dash-card p-4 h-100"><h5 class="mb-3">Top campaigns</h5>
    <?php foreach ($top as $c): $p = campaign_percent($c); ?>
      <div class="mb-3"><div class="d-flex justify-content-between small"><span class="fw-semibold"><?= e(mb_strimwidth($c['title'], 0, 30, '…')) ?></span><span><?= money0($c['raised']) ?></span></div>
      <div class="progress mt-1"><div class="progress-bar" style="width:0" data-percent="<?= $p ?>"></div></div></div>
    <?php endforeach; ?></div></div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
