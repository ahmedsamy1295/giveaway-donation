<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
require_post();

$campaignId = (int)($_POST['campaign_id'] ?? 0);
$rawAmount  = post('amount');
$message    = mb_substr(post('message'), 0, 255);
$anonymous  = isset($_POST['anonymous']) ? 1 : 0;

$st = db()->prepare("SELECT id, title, status FROM campaigns WHERE id = ?");
$st->execute([$campaignId]);
$campaign = $st->fetch();

if (!$campaign) { flash('danger', 'Campaign not found.'); redirect('campaigns.php'); }
$back = 'campaign.php?id=' . $campaignId;
if ($campaign['status'] !== 'active') { flash('danger', 'This campaign is not accepting donations.'); redirect($back); }

if (!is_numeric($rawAmount)) { flash('danger', 'Please enter a valid donation amount.'); redirect($back); }
$amount = round((float)$rawAmount, 2);
if ($amount < MIN_DONATION || $amount > MAX_DONATION) {
    flash('danger', 'Donation must be between ' . money0(MIN_DONATION) . ' and ' . money0(MAX_DONATION) . '.');
    redirect($back);
}

$status = DONATION_AUTO_CONFIRM ? 'confirmed' : 'pending';
$ins = db()->prepare('INSERT INTO donations (user_id, campaign_id, amount, message, is_anonymous, is_demo, status) VALUES (?,?,?,?,?,1,?)');
$ins->execute([current_user()['id'], $campaignId, $amount, $message !== '' ? $message : null, $anonymous, $status]);

flash('success', $status === 'confirmed'
    ? 'Thank you! Your demo donation of ' . money($amount) . ' was recorded. (No real payment was taken.)'
    : 'Thank you! Your demo donation of ' . money($amount) . ' was recorded and is awaiting admin confirmation.');
redirect($back);
