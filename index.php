<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Home';
$pdo = get_db();

$memberCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$eventCount  = (int) $pdo->query("SELECT COUNT(*) FROM events WHERE event_date >= NOW()")->fetchColumn();
$resCount    = (int) $pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn();
$mentorCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE is_mentor_available = 1 AND status = 'active'")->fetchColumn();

$upcomingEvents = $pdo->query(
    "SELECT * FROM events WHERE event_date >= NOW() ORDER BY event_date ASC LIMIT 3"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-split">
  <div>
    <span class="eyebrow">Sierra Leone &bull; Community &amp; Organisation Platform</span>
    <h1 class="hero-title">Learn. Build.<br><span class="accent">Connect.</span></h1>
    <p class="lead">
      A complete PHP &amp; MySQL community management platform for <?= e(APP_NAME) ?> — empowering women and beginners across Sierra Leone with workshops, guided tutorials, mentorship, and collaborative discussion.
    </p>
    <div class="row-wrap" style="margin-bottom: 1.75rem;">
      <?php if ($authUser): ?>
        <a href="dashboard.php" class="btn btn-primary">Open My Dashboard &rarr;</a>
        <a href="events.php" class="btn btn-secondary">Browse Workshops</a>
      <?php else: ?>
        <a href="signup.php" class="btn btn-primary">Create Account &rarr;</a>
        <a href="login.php" class="btn btn-secondary">Log In</a>
      <?php endif; ?>
    </div>

    <div class="grid-4">
      <div class="stat-card">
        <div class="stat-value"><?= $memberCount ?></div>
        <div class="stat-label">Active Members</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $eventCount ?></div>
        <div class="stat-label">Upcoming Events</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $resCount ?></div>
        <div class="stat-label">Learning Guides</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $mentorCount ?></div>
        <div class="stat-label">Active Mentors</div>
      </div>
    </div>
  </div>

  <div class="glass-card stack-md">
    <div class="glass-subcard" style="text-align: center; padding: 1.75rem 1rem;">
      <img src="assets/images/django-girls-logo.svg" alt="Django Girls" style="max-width: 280px; width: 100%; height: auto;">
    </div>

    <div class="glass-subcard">
      <div class="row-between" style="margin-bottom: 0.75rem;">
        <span class="eyebrow" style="margin: 0;">Member Space</span>
        <span class="badge badge-green">&bull; Active Community</span>
      </div>
      <div class="row-wrap">
        <img src="assets/images/dg-circle-logo.svg" alt="DG Circle" class="avatar-img avatar-md">
        <div>
          <small style="color: var(--muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;">Welcome</small>
          <div style="font-size: 1.25rem; font-weight: 800;">
            <?= $authUser ? e($authUser['full_name']) : 'Future Builder' ?>
          </div>
        </div>
      </div>
    </div>

    <div class="grid-3" style="gap: 0.75rem;">
      <div class="glass-subcard" style="padding: 0.9rem;">
        <strong style="color: var(--blue);">01</strong>
        <div style="font-size: 0.84rem; font-weight: 700;">Workshops &amp; RSVP</div>
      </div>
      <div class="glass-subcard" style="padding: 0.9rem;">
        <strong style="color: var(--blue);">02</strong>
        <div style="font-size: 0.84rem; font-weight: 700;">Resource Library</div>
      </div>
      <div class="glass-subcard" style="padding: 0.9rem;">
        <strong style="color: var(--blue);">03</strong>
        <div style="font-size: 0.84rem; font-weight: 700;">Mentor Pairing</div>
      </div>
    </div>
  </div>
</section>

<section class="glass-card" style="margin-top: 1rem;">
  <div class="row-between" style="margin-bottom: 1.15rem;">
    <div>
      <span class="eyebrow">Upcoming Sessions</span>
      <h2 style="margin: 0; font-size: 1.45rem;">Workshops &amp; Training Events</h2>
    </div>
    <a href="events.php" class="btn btn-secondary btn-sm">View All Events &rarr;</a>
  </div>

  <?php if ($upcomingEvents): ?>
    <div class="grid-3">
      <?php foreach ($upcomingEvents as $ev): ?>
        <article class="glass-subcard stack-md">
          <div class="row-between">
            <span class="badge"><?= e($ev['category']) ?></span>
            <small style="color: var(--muted); font-weight: 600;"><?= e(format_date($ev['event_date'], 'd M Y, H:i')) ?></small>
          </div>
          <h3 style="margin: 0; font-size: 1.08rem;"><?= e($ev['title']) ?></h3>
          <p style="margin: 0; color: var(--muted); font-size: 0.9rem;"><?= e(mb_strimwidth($ev['description'], 0, 110, '...')) ?></p>
          <div style="font-size: 0.84rem; color: var(--ink); font-weight: 600;">
            Location: <?= e($ev['location']) ?>
          </div>
          <a href="events.php" class="btn btn-primary btn-sm">Reserve Seat</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p style="color: var(--muted); margin: 0;">No upcoming events scheduled yet. Check back soon!</p>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
