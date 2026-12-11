<?php
$pageTitle = 'Giveaways';
$activeNav = 'giveaways';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/cards.php';

$open   = giveaways_with_counts("g.status='active' AND g.deadline > NOW()", [], 'g.deadline ASC');
$closed = giveaways_with_counts("g.status='drawn' OR (g.status='active' AND g.deadline <= NOW())", [], 'g.deadline DESC');
$joined = joined_giveaway_ids();
?>
<section class="page-hero"><div class="container"><h1>Giveaways</h1><p>Free to enter. One entry per account. Winners drawn at random.</p></div></section>
<section class="section pt-5">
  <div class="container">
    <h3 class="mb-4">Open now</h3>
    <div class="row g-4">
      <?php foreach ($open as $g) render_giveaway_card($g, in_array((int)$g['id'], $joined, true)); ?>
      <?php if (!$open): ?><div class="col-12 text-muted text-center py-4">No open giveaways at the moment.</div><?php endif; ?>
    </div>
    <?php if ($closed): ?>
      <h3 class="mt-5 mb-4">Ended &amp; drawn</h3>
      <div class="row g-4"><?php foreach ($closed as $g) render_giveaway_card($g, in_array((int)$g['id'], $joined, true)); ?></div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
