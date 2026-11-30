<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$pageTitle = 'Member Dashboard';
$pdo = get_db();

$interests = parse_interests($user['interests']);
if (empty($interests)) {
    $interests = ['Python & Django'];
}

// Training progress calculations
$totalResources = (int) $pdo->query("SELECT COUNT(*) FROM resources")->fetchColumn();
$completedStmt = $pdo->prepare("SELECT COUNT(*) FROM resource_progress WHERE user_id = ? AND status = 'completed'");
$completedStmt->execute([$user['id']]);
$completedCount = (int) $completedStmt->fetchColumn();

$inProgStmt = $pdo->prepare("SELECT COUNT(*) FROM resource_progress WHERE user_id = ? AND status = 'in_progress'");
$inProgStmt->execute([$user['id']]);
$inProgressCount = (int) $inProgStmt->fetchColumn();

$progressPct = $totalResources > 0 ? (int) round(($completedCount / $totalResources) * 100) : 0;

// Registered upcoming events for this member
$myEventsStmt = $pdo->prepare(
    "SELECT e.*, er.participation_status
     FROM event_registrations er
     JOIN events e ON e.id = er.event_id
     WHERE er.user_id = ? AND er.participation_status != 'cancelled'
     ORDER BY e.event_date ASC
     LIMIT 4"
);
$myEventsStmt->execute([$user['id']]);
$myEvents = $myEventsStmt->fetchAll();

// Personalized recommended resources matching member interests (fallback to latest)
$placeholders = implode(',', array_fill(0, count($interests), '?'));
$recResStmt = $pdo->prepare(
    "SELECT r.*, rp.status AS progress_status
     FROM resources r
     LEFT JOIN resource_progress rp ON rp.resource_id = r.id AND rp.user_id = ?
     WHERE r.track_tag IN ($placeholders)
     ORDER BY (rp.status IS NULL) DESC, r.created_at DESC
     LIMIT 4"
);
$recResStmt->execute(array_merge([$user['id']], $interests));
$recommendedResources = $recResStmt->fetchAll();

// Personalized upcoming events matching interests
$recEvStmt = $pdo->prepare(
    "SELECT e.*, er.participation_status
     FROM events e
     LEFT JOIN event_registrations er ON er.event_id = e.id AND er.user_id = ?
     WHERE e.event_date >= NOW()
     ORDER BY (e.track_tag IN ($placeholders)) DESC, e.event_date ASC
     LIMIT 3"
);
$recEvStmt->execute(array_merge([$user['id']], $interests));
$recommendedEvents = $recEvStmt->fetchAll();

// Active mentorship count & recent forum topics
$mentorCountStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM mentorship_requests WHERE (mentee_id = ? OR mentor_id = ?) AND status IN ('pending', 'active')"
);
$mentorCountStmt->execute([$user['id'], $user['id']]);
$mentorshipCount = (int) $mentorCountStmt->fetchColumn();

$recentTopics = $pdo->query(
    "SELECT ft.*, u.full_name,
            (SELECT COUNT(*) FROM forum_replies fr WHERE fr.topic_id = ft.id) AS reply_count
     FROM forum_topics ft
     JOIN users u ON u.id = ft.user_id
     ORDER BY ft.is_pinned DESC, ft.created_at DESC
     LIMIT 3"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Authenticated Dashboard</span>
      <h1 class="hero-title" style="margin-bottom: 0.25rem;">Hello, <span class="accent"><?= e($user['full_name']) ?>.</span></h1>
      <p class="lead" style="margin: 0;">Your account is active. Personalized learning tracks, workshops, and community activity appear below.</p>
    </div>
    <div class="row-wrap">
      <a href="profile.php" class="btn btn-secondary btn-sm">Edit Profile &amp; Photo</a>
      <?php if ($user['role'] === 'admin'): ?>
        <a href="admin.php" class="btn btn-primary btn-sm">Open Admin Panel</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Member Identity + Training Progress -->
  <div class="grid-2">
    <div class="glass-card stack-md">
      <div class="row-between">
        <div class="row-wrap" style="gap: 1rem;">
          <?= render_avatar($user, 'avatar-md') ?>
          <div>
            <span class="eyebrow" style="margin: 0;"><?= e(ucfirst($user['role'])) ?> &bull; <?= e($user['skill_level']) ?></span>
            <h2 style="margin: 0.1rem 0; font-size: 1.35rem;"><?= e($user['full_name']) ?></h2>
            <div style="color: var(--muted); font-size: 0.88rem;"><?= e($user['email']) ?></div>
          </div>
        </div>
        <span class="badge badge-green">Active</span>
      </div>

      <div class="row-wrap">
        <?php foreach ($interests as $tag): ?>
          <span class="badge"><?= e($tag) ?></span>
        <?php endforeach; ?>
      </div>

      <div class="grid-2" style="gap: 0.75rem;">
        <div class="glass-subcard" style="padding: 0.85rem;">
          <small style="color: var(--muted); font-weight: 700;">Member Since</small>
          <div style="font-weight: 800;"><?= e(format_date($user['created_at'])) ?></div>
        </div>
        <div class="glass-subcard" style="padding: 0.85rem;">
          <small style="color: var(--muted); font-weight: 700;">Mentorship Links</small>
          <div style="font-weight: 800;"><?= $mentorshipCount ?> Active / Pending</div>
        </div>
      </div>
    </div>

    <div class="glass-card stack-md">
      <div class="row-between">
        <div>
          <span class="eyebrow" style="margin: 0;">Training Progress</span>
          <h2 style="margin: 0.1rem 0; font-size: 1.35rem;"><?= $progressPct ?>% Completed</h2>
        </div>
        <a href="resources.php" class="btn btn-secondary btn-sm">Open Library &rarr;</a>
      </div>

      <div class="progress-track" aria-label="Training completion <?= $progressPct ?>%">
        <div class="progress-fill" style="width: <?= $progressPct ?>%;"></div>
      </div>

      <div class="grid-3" style="gap: 0.75rem;">
        <div class="glass-subcard" style="padding: 0.85rem;">
          <div class="stat-value" style="font-size: 1.45rem;"><?= $completedCount ?></div>
          <div class="stat-label">Completed</div>
        </div>
        <div class="glass-subcard" style="padding: 0.85rem;">
          <div class="stat-value" style="font-size: 1.45rem;"><?= $inProgressCount ?></div>
          <div class="stat-label">In Progress</div>
        </div>
        <div class="glass-subcard" style="padding: 0.85rem;">
          <div class="stat-value" style="font-size: 1.45rem;"><?= $totalResources ?></div>
          <div class="stat-label">Total Guides</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Personalized Learning Resources -->
  <div class="glass-card">
    <div class="row-between" style="margin-bottom: 1rem;">
      <div>
        <span class="eyebrow">Recommended For Your Interests</span>
        <h2 style="margin: 0; font-size: 1.4rem;">Personalized Learning Materials</h2>
      </div>
      <a href="resources.php" class="btn btn-secondary btn-sm">Explore All Resources</a>
    </div>

    <?php if ($recommendedResources): ?>
      <div class="grid-2">
        <?php foreach ($recommendedResources as $res): ?>
          <div class="glass-subcard stack-md">
            <div class="row-between">
              <div class="row-wrap">
                <span class="badge"><?= e($res['track_tag']) ?></span>
                <span class="badge badge-neutral"><?= e($res['resource_type']) ?></span>
              </div>
              <?php if ($res['progress_status'] === 'completed'): ?>
                <span class="badge badge-green">Completed</span>
              <?php elseif ($res['progress_status'] === 'in_progress'): ?>
                <span class="badge badge-amber">In Progress</span>
              <?php else: ?>
                <span class="badge badge-neutral">Not Started</span>
              <?php endif; ?>
            </div>
            <div>
              <h3 style="margin: 0 0 0.3rem; font-size: 1.05rem;"><?= e($res['title']) ?></h3>
              <p style="margin: 0; font-size: 0.9rem; color: var(--muted);"><?= e($res['summary']) ?></p>
            </div>
            <div class="row-between">
              <small style="color: var(--muted); font-weight: 600;"><?= e($res['difficulty']) ?> &bull; <?= (int) $res['duration_minutes'] ?> mins</small>
              <a href="resources.php#res-<?= (int) $res['id'] ?>" class="btn btn-primary btn-sm">Open &amp; Track</a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p style="color: var(--muted); margin: 0;">Update your learning interests in your <a href="profile.php">profile</a> to receive tailored guides.</p>
    <?php endif; ?>
  </div>

  <!-- Upcoming Events & Community Activity -->
  <div class="grid-2">
    <div class="glass-card stack-md">
      <div class="row-between">
        <div>
          <span class="eyebrow">Events &amp; Workshops</span>
          <h2 style="margin: 0; font-size: 1.35rem;">Recommended &amp; Registered</h2>
        </div>
        <a href="events.php" class="btn btn-secondary btn-sm">All Events</a>
      </div>

      <?php foreach ($recommendedEvents as $ev): ?>
        <div class="glass-subcard row-between">
          <div>
            <div class="row-wrap" style="margin-bottom: 0.25rem;">
              <span class="badge"><?= e($ev['track_tag']) ?></span>
              <?php if ($ev['participation_status'] && $ev['participation_status'] !== 'cancelled'): ?>
                <span class="badge badge-green"><?= e(ucfirst($ev['participation_status'])) ?></span>
              <?php endif; ?>
            </div>
            <strong style="display: block;"><?= e($ev['title']) ?></strong>
            <small style="color: var(--muted);"><?= e(format_date($ev['event_date'], 'd M Y, H:i')) ?> &bull; <?= e($ev['location']) ?></small>
          </div>
          <a href="events.php#event-<?= (int) $ev['id'] ?>" class="btn btn-secondary btn-sm">View</a>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="glass-card stack-md">
      <div class="row-between">
        <div>
          <span class="eyebrow">Community Pulse</span>
          <h2 style="margin: 0; font-size: 1.35rem;">Forum &amp; Mentorship</h2>
        </div>
        <div class="row-wrap">
          <a href="mentorship.php" class="btn btn-secondary btn-sm">Mentors</a>
          <a href="community.php" class="btn btn-primary btn-sm">Forum</a>
        </div>
      </div>

      <?php foreach ($recentTopics as $topic): ?>
        <div class="glass-subcard">
          <div class="row-between">
            <span class="badge"><?= e($topic['category']) ?></span>
            <small style="color: var(--muted);"><?= (int) $topic['reply_count'] ?> replies</small>
          </div>
          <a href="community.php?topic=<?= (int) $topic['id'] ?>" style="display: block; font-weight: 700; color: var(--ink); text-decoration: none; margin: 0.35rem 0;">
            <?= e($topic['title']) ?>
          </a>
          <small style="color: var(--muted);">Started by <?= e($topic['full_name']) ?> &bull; <?= e(format_date($topic['created_at'])) ?></small>
        </div>
      <?php endforeach; ?>

      <?php if ($myEvents): ?>
        <div style="font-size: 0.85rem; color: var(--muted);">
          You have <strong><?= count($myEvents) ?></strong> active workshop registration(s).
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
