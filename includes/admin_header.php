<?php
/** Admin layout. Pages must call require_admin() BEFORE including this file. */
require_once __DIR__ . '/functions.php';
$adminActive = $adminActive ?? '';
$pageTitle = $pageTitle ?? 'Admin';
require __DIR__ . '/header.php';
$_s = site_stats();
$_items = [
  'index'     => ['bi-speedometer2', 'Overview', 'admin/index.php', 0],
  'users'     => ['bi-people', 'Users', 'admin/users.php', 0],
  'campaigns' => ['bi-heart', 'Campaigns', 'admin/campaigns.php', 0],
  'donations' => ['bi-cash-coin', 'Donations', 'admin/donations.php', $_s['pending']],
  'giveaways' => ['bi-gift', 'Giveaways', 'admin/giveaways.php', 0],
  'entries'   => ['bi-person-check', 'Participants', 'admin/entries.php', 0],
  'messages'  => ['bi-envelope', 'Messages', 'admin/messages.php', $_s['unread']],
];
?>
<div class="container py-4">
  <div class="row g-4">
    <aside class="col-lg-3">
      <div class="dash-card p-3 position-sticky" style="top:90px">
        <div class="small text-uppercase text-muted fw-bold px-2 mb-2">Admin panel</div>
        <nav class="nav flex-column admin-nav">
          <?php foreach ($_items as $k => $i): ?>
            <a class="nav-link d-flex justify-content-between align-items-center<?= $k === $adminActive ? ' active' : '' ?>" href="<?= url($i[2]) ?>">
              <span><i class="bi <?= $i[0] ?> me-2"></i><?= $i[1] ?></span>
              <?php if ($i[3]): ?><span class="badge rounded-pill bg-danger"><?= (int)$i[3] ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>
    </aside>
    <div class="col-lg-9">
      <h2 class="mb-4"><?= e($pageTitle) ?></h2>
