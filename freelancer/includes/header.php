<?php

$navItems = [
    'dashboard'    => ['dashboard.php',    'Dashboard',         'NAV-FLR-201'],
    'profile'      => ['profile.php',      'My Profile',        'NAV-FLR-202'],
    'edit-profile' => ['edit-profile.php', 'Edit Profile',      'NAV-FLR-203'],
    'skills'       => ['skills.php',       'Skills Management', 'NAV-FLR-204'],
    'services'     => ['services.php',     'My Services',       'NAV-FLR-205'],
    'performance'  => ['performance.php',  'Performance',       'NAV-FLR-206'],
    'home'         => ['../index.php',     '← Back to Home',    'NAV-FLR-207'],
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle) ?> - TRIVEX</title>
<link rel="stylesheet" href="freelancer.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar" id="NAV-FLR-200">
    <div class="logo">
      <img src="../assets/images/logo/trivex-logo.jpeg" class="sidebar-logo" alt="TRIVEX"
           onerror="this.style.display='none'">
      <span class="logo-text">TRI<span>VEX</span></span>
    </div>

    <p class="menu-label">MENU</p>
    <nav class="menu">
      <?php foreach ($navItems as $key => [$href, $label, $id]): ?>
        <a href="<?= h($href) ?>" id="<?= h($id) ?>"
           class="<?= $key === $activePage ? 'active' : '' ?>"><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="user-box">
      <?= avatar_html($profile, $user['name'], 'avatar avatar-sm') ?>
      <div>
        <b><?= h($user['name']) ?></b>
        <p>Freelancer</p>
      </div>
    </div>
  </aside>

  <main class="main">
    <div class="topbar">
      <button class="menu-toggle" type="button" aria-label="Open menu">&#9776;</button>
      <h2><?= h($pageTitle) ?></h2>
      <div class="topbar-user">
        <span><?= h($user['name']) ?></span>
        <?= avatar_html($profile, $user['name'], 'avatar avatar-xs') ?>
      </div>
    </div>

    <div class="content">
      <?php if ($devMode): ?>
        <div class="alert alert-info">
          Test mode: nobody is logged in, so you are seeing the first freelancer in the
          database (UserID <?= (int)$currentUserId ?>). When the login page sets
          <code>$_SESSION['user_id']</code>, the logged-in user is used instead.
        </div>
      <?php endif; ?>

      <?php foreach (array_unique($schemaWarnings) as $warning): ?>
        <div class="alert alert-warning"><?= h($warning) ?> <a href="schema.php">See the real table and column names</a></div>
      <?php endforeach; ?>

      <?php foreach (take_flashes() as $f): ?>
        <div class="alert alert-<?= h($f['type']) ?>"><?= h($f['message']) ?></div>
      <?php endforeach; ?>
