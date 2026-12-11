<?php
/** Reusable card components for campaigns and giveaways. */

function render_campaign_card(array $c): void
{
    $pct = campaign_percent($c); ?>
    <div class="col-md-6 col-lg-4 reveal">
      <div class="card card-soft">
        <a href="<?= url('campaign.php?id=' . (int)$c['id']) ?>" class="card-img-wrap d-block">
          <img src="<?= e(img($c['image_url'])) ?>" alt="<?= e($c['title']) ?>" loading="lazy">
          <span class="chip"><?= e($c['category']) ?></span>
        </a>
        <div class="card-body p-4 d-flex flex-column">
          <h5 class="display-font mb-2"><a class="text-decoration-none text-dark" href="<?= url('campaign.php?id=' . (int)$c['id']) ?>"><?= e($c['title']) ?></a></h5>
          <p class="text-muted small flex-grow-1"><?= e(mb_strimwidth($c['description'], 0, 120, '…')) ?></p>
          <div class="progress mb-2" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar" style="width:0" data-percent="<?= $pct ?>"></div>
          </div>
          <div class="amounts mb-3">
            <span><strong><?= money0($c['raised']) ?></strong> raised</span>
            <span><?= $pct ?>% of <?= money0($c['target_amount']) ?></span>
          </div>
          <?php if ($c['status'] === 'active'): ?>
            <a href="<?= url('campaign.php?id=' . (int)$c['id']) ?>#donate" class="btn btn-brand w-100"><i class="bi bi-heart"></i> Donate Now</a>
          <?php else: ?>
            <button class="btn btn-secondary w-100" disabled>Campaign <?= e($c['status']) ?></button>
          <?php endif; ?>
        </div>
      </div>
    </div>
<?php }

function render_giveaway_card(array $g, bool $joined = false): void
{
    $open = giveaway_is_open($g); ?>
    <div class="col-md-6 col-lg-4 reveal">
      <div class="card card-soft">
        <a href="<?= url('giveaway.php?id=' . (int)$g['id']) ?>" class="card-img-wrap d-block">
          <img src="<?= e(img($g['image_url'])) ?>" alt="<?= e($g['prize']) ?>" loading="lazy">
          <span class="chip"><i class="bi bi-gift"></i> <?= e($g['prize']) ?></span>
          <?php if ($g['status'] === 'drawn'): ?><span class="chip right">Winner drawn</span><?php endif; ?>
        </a>
        <div class="card-body p-4 d-flex flex-column">
          <h5 class="display-font mb-2"><a class="text-decoration-none text-dark" href="<?= url('giveaway.php?id=' . (int)$g['id']) ?>"><?= e($g['title']) ?></a></h5>
          <p class="text-muted small"><?= e(mb_strimwidth($g['description'], 0, 100, '…')) ?></p>
          <?php if ($g['requirements']): ?><p class="small mb-2"><i class="bi bi-check2-circle text-success"></i> <?= e($g['requirements']) ?></p><?php endif; ?>
          <p class="small text-muted mb-2"><i class="bi bi-people"></i> <?= (int)$g['entries_count'] ?> participant<?= $g['entries_count'] == 1 ? '' : 's' ?></p>
          <div class="countdown mb-3" data-deadline="<?= e(date('Y-m-d\TH:i:s', strtotime($g['deadline']))) ?>"></div>
          <div class="mt-auto">
          <?php if ($g['status'] === 'drawn'): ?>
            <a href="<?= url('giveaway.php?id=' . (int)$g['id']) ?>" class="btn btn-outline-brand w-100"><i class="bi bi-trophy"></i> See winner</a>
          <?php elseif (!$open): ?>
            <button class="btn btn-secondary w-100" disabled>Entries closed</button>
          <?php elseif ($joined): ?>
            <button class="btn btn-success w-100" disabled><i class="bi bi-check-circle"></i> You've joined</button>
          <?php else: ?>
            <a href="<?= url('giveaway.php?id=' . (int)$g['id']) ?>" class="btn btn-accent w-100"><i class="bi bi-gift"></i> Join Giveaway</a>
          <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
<?php }

/** IDs of giveaways the logged-in user already joined. */
function joined_giveaway_ids(): array
{
    if (!is_logged_in()) return [];
    $st = db()->prepare('SELECT giveaway_id FROM giveaway_entries WHERE user_id = ?');
    $st->execute([current_user()['id']]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}
