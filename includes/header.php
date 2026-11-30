<?php
$authUser = current_user();
$flash = get_flash();
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="bg-orb bg-orb-1" aria-hidden="true"></div>
  <div class="bg-orb bg-orb-2" aria-hidden="true"></div>

  <header class="site-header">
    <nav class="glass-nav container">
      <a href="index.php" class="brand-lockup">
        <img src="assets/images/dg-circle-logo.svg" alt="Django Girls Sierra Leone badge" class="brand-circle">
        <span class="brand-text">
          <strong>Django Girls</strong>
          <small>Sierra Leone</small>
        </span>
      </a>

      <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>

      <div class="nav-links" id="navLinks">
        <a href="index.php" class="nav-link <?= nav_active('index.php') ?>">Home</a>
        <?php if ($authUser): ?>
          <a href="dashboard.php" class="nav-link <?= nav_active('dashboard.php') ?>">Member Dashboard</a>
          <a href="events.php" class="nav-link <?= nav_active('events.php') ?>">Events</a>
          <a href="resources.php" class="nav-link <?= nav_active('resources.php') ?>">Resources</a>
          <a href="community.php" class="nav-link <?= nav_active('community.php', 'mentorship.php') ?>">Community</a>
          <a href="members.php" class="nav-link <?= nav_active('members.php') ?>">Members</a>
          <?php if ($authUser['role'] === 'admin'): ?>
            <a href="admin.php" class="nav-link nav-admin <?= nav_active('admin.php') ?>">Admin Dashboard</a>
          <?php endif; ?>
          <a href="profile.php" class="nav-profile-pill <?= nav_active('profile.php') ?>" title="My Profile">
            <?= render_avatar($authUser, 'avatar-xs') ?>
            <span><?= e(explode(' ', $authUser['full_name'])[0]) ?></span>
          </a>
          <a href="logout.php" class="btn btn-primary btn-sm">Logout</a>
        <?php else: ?>
          <a href="events.php" class="nav-link <?= nav_active('events.php') ?>">Events</a>
          <a href="resources.php" class="nav-link <?= nav_active('resources.php') ?>">Resources</a>
          <a href="login.php" class="nav-link <?= nav_active('login.php') ?>">Login</a>
          <a href="signup.php" class="btn btn-primary btn-sm">Sign Up</a>
        <?php endif; ?>
      </div>
    </nav>
  </header>

  <main class="container main-shell">
    <?php if ($flash): ?>
      <div class="flash-banner flash-<?= e($flash['type']) ?>" role="status">
        <span class="flash-icon"><?= $flash['type'] === 'error' ? '!' : '✓' ?></span>
        <span><?= e($flash['message']) ?></span>
      </div>
    <?php endif; ?>
