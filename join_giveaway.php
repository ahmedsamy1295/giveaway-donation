<?php
require_once __DIR__ . '/includes/functions.php';
require_login();
require_post();

$giveawayId = (int)($_POST['giveaway_id'] ?? 0);
$back = 'giveaway.php?id=' . $giveawayId;

$st = db()->prepare('SELECT id, status, deadline FROM giveaways WHERE id = ?');
$st->execute([$giveawayId]);
$g = $st->fetch();

if (!$g) { flash('danger', 'Giveaway not found.'); redirect('giveaways.php'); }
if (!giveaway_is_open($g)) { flash('danger', 'Sorry, this giveaway is no longer accepting entries.'); redirect($back); }

try {
    // UNIQUE (giveaway_id, user_id) guarantees one entry per user even under race conditions.
    $ins = db()->prepare('INSERT INTO giveaway_entries (giveaway_id, user_id) VALUES (?, ?)');
    $ins->execute([$giveawayId, current_user()['id']]);
    flash('success', 'You have joined the giveaway. Good luck!');
} catch (PDOException $e) {
    if ($e->getCode() === '23000') flash('warning', 'You have already joined this giveaway.');
    else flash('danger', 'Something went wrong. Please try again.');
}
redirect($back);
