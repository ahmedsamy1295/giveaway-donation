<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? SITE_NAME;
$activeNav = $activeNav ?? '';
$user = current_user();
function nav_active(string $k, string $a): string { return $k === $a ? ' active' : ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
  <meta name="description" content="<?= e(SITE_NAME) ?> - donate to meaningful campaigns and join free giveaways.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg site-nav sticky-top">
  <div class="container">
    <a class="navbar-brand brand" href="<?= url('index.php') ?>"><i class="bi bi-heart-fill"></i> <?= e(SITE_NAME) ?></a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <i class="bi bi-list fs-2"></i>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav mx-lg-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link<?= nav_active('home', $activeNav) ?>" href="<?= url('index.php') ?>">Home</a></li>
        <li class="nav-item"><a class="nav-link<?= nav_active('campaigns', $activeNav) ?>" href="<?= url('campaigns.php') ?>">Donate</a></li>
        <li class="nav-item"><a class="nav-link<?= nav_active('giveaways', $activeNav) ?>" href="<?= url('giveaways.php') ?>">Giveaways</a></li>
        <li class="nav-item"><a class="nav-link<?= nav_active('about', $activeNav) ?>" href="<?= url('about.php') ?>">About</a></li>
        <li class="nav-item"><a class="nav-link<?= nav_active('contact', $activeNav) ?>" href="<?= url('contact.php') ?>">Contact</a></li>
      </ul>
      <div class="d-flex gap-2 align-items-center">
        <?php if ($user): ?>
          <?php if (is_admin()): ?><a class="btn btn-sm btn-outline-brand" href="<?= url('admin/index.php') ?>"><i class="bi bi-speedometer2"></i> Admin</a><?php endif; ?>
          <a class="btn btn-sm btn-brand" href="<?= url('dashboard.php') ?>"><i class="bi bi-person-circle"></i> <?= e(explode(' ', $user['name'])[0]) ?></a>
          <a class="btn btn-sm btn-light border" href="<?= url('logout.php') ?>">Logout</a>
        <?php else: ?>
          <a class="btn btn-sm btn-outline-brand" href="<?= url('login.php') ?>">Log in</a>
          <a class="btn btn-sm btn-brand" href="<?= url('register.php') ?>">Sign up</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<?php $fl = flash_render(); if ($fl): ?><div class="container mt-3 flash-wrap"><?= $fl ?></div><?php endif; ?>
<main>
