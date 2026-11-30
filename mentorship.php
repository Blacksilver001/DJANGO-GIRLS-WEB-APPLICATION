<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$pageTitle = 'Mentorship Connections';
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'request_mentor') {
        $mentorId = (int) ($_POST['mentor_id'] ?? 0);
        $focusArea = trim($_POST['focus_area'] ?? 'Python & Django');
        $goalMessage = trim($_POST['goal_message'] ?? '');

        if ($mentorId <= 0 || $mentorId === (int) $user['id']) {
            set_flash('error', 'Please select a valid mentor.');
        } elseif ($goalMessage === '') {
            set_flash('error', 'Please describe your learning goal in the request message.');
        } else {
            $dup = $pdo->prepare(
                "SELECT id FROM mentorship_requests WHERE mentee_id = ? AND mentor_id = ? AND status IN ('pending','active') LIMIT 1"
            );
            $dup->execute([$user['id'], $mentorId]);
            if ($dup->fetch()) {
                set_flash('error', 'You already have an active or pending mentorship connection with this mentor.');
            } else {
                $ins = $pdo->prepare(
                    "INSERT INTO mentorship_requests (mentee_id, mentor_id, focus_area, goal_message, status) VALUES (?, ?, ?, ?, 'pending')"
                );
                $ins->execute([$user['id'], $mentorId, $focusArea, $goalMessage]);
                set_flash('success', 'Mentorship request sent!');
            }
        }
    } elseif ($action === 'update_status') {
        $reqId = (int) ($_POST['request_id'] ?? 0);
        $nextStatus = $_POST['next_status'] ?? '';
        if (in_array($nextStatus, ['active', 'declined', 'completed'], true)) {
            $upd = $pdo->prepare(
                "UPDATE mentorship_requests SET status = ? WHERE id = ? AND (mentor_id = ? OR mentee_id = ?)"
            );
            $upd->execute([$nextStatus, $reqId, $user['id'], $user['id']]);
            set_flash('success', 'Mentorship status updated to ' . $nextStatus . '.');
        }
    }

    redirect('mentorship.php');
}

$selectedMentorId = isset($_GET['mentor_id']) ? (int) $_GET['mentor_id'] : 0;

$mentorsStmt = $pdo->prepare(
    "SELECT id, full_name, role, skill_level, interests, bio, location, avatar
     FROM users
     WHERE is_mentor_available = 1 AND status = 'active' AND id != ?
     ORDER BY (role = 'mentor') DESC, full_name ASC"
);
$mentorsStmt->execute([$user['id']]);
$mentors = $mentorsStmt->fetchAll();

$connStmt = $pdo->prepare(
    "SELECT mr.*,
            mentee.full_name AS mentee_name, mentee.email AS mentee_email, mentee.avatar AS mentee_avatar,
            mentor.full_name AS mentor_name, mentor.email AS mentor_email, mentor.avatar AS mentor_avatar
     FROM mentorship_requests mr
     JOIN users mentee ON mentee.id = mr.mentee_id
     JOIN users mentor ON mentor.id = mr.mentor_id
     WHERE mr.mentee_id = ? OR mr.mentor_id = ?
     ORDER BY mr.updated_at DESC"
);
$connStmt->execute([$user['id'], $user['id']]);
$connections = $connStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Community Interaction</span>
      <h1 class="page-title">Mentorship Connections</h1>
      <p class="lead" style="margin: 0;">Pair experienced developers and UI/UX coaches with new members for structured guidance.</p>
    </div>
    <a href="community.php" class="btn btn-secondary btn-sm">&larr; Discussion Board</a>
  </div>

  <div class="grid-2" style="grid-template-columns: 1.25fr 0.9fr; align-items: start;">
    <div class="stack-md">
      <h2 style="margin: 0; font-size: 1.3rem;">Available Mentors &amp; Coaches</h2>
      <?php foreach ($mentors as $m): ?>
        <article class="glass-card stack-md" style="padding: 1.35rem;">
          <div class="row-between">
            <div class="row-wrap">
              <?= render_avatar($m, 'avatar-md') ?>
              <div>
                <h3 style="margin: 0; font-size: 1.12rem;"><?= e($m['full_name']) ?></h3>
                <small style="color: var(--muted);"><?= e(ucfirst($m['role'])) ?> &bull; <?= e($m['location']) ?></small>
              </div>
            </div>
            <span class="badge badge-green">Available</span>
          </div>

          <p style="margin: 0; font-size: 0.92rem; color: var(--muted);">
            <?= $m['bio'] ? e($m['bio']) : 'Experienced developer ready to support new learners.' ?>
          </p>

          <div class="row-wrap">
            <?php foreach (parse_interests($m['interests']) as $tag): ?>
              <span class="badge"><?= e($tag) ?></span>
            <?php endforeach; ?>
          </div>

          <div class="row-between">
            <a href="profile.php?id=<?= (int) $m['id'] ?>" class="btn btn-secondary btn-sm">View Profile</a>
            <a href="mentorship.php?mentor_id=<?= (int) $m['id'] ?>#request-form" class="btn btn-primary btn-sm">Connect with Mentor</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div class="stack-lg">
      <div id="request-form" class="glass-card">
        <span class="eyebrow">Pair Up</span>
        <h2 style="margin: 0 0 1rem; font-size: 1.3rem;">Request Mentorship</h2>
        <form method="post" action="mentorship.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="request_mentor">

          <div class="form-group">
            <label for="mentor_id">Select Mentor</label>
            <select id="mentor_id" name="mentor_id" class="form-control" required>
              <option value="">Choose a mentor...</option>
              <?php foreach ($mentors as $m): ?>
                <option value="<?= (int) $m['id'] ?>" <?= $selectedMentorId === (int) $m['id'] ? 'selected' : '' ?>>
                  <?= e($m['full_name']) ?> (<?= e($m['skill_level']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="focus_area">Focus Area</label>
            <select id="focus_area" name="focus_area" class="form-control">
              <?php foreach (LEARNING_TRACKS as $track): ?>
                <option value="<?= e($track) ?>"><?= e($track) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="goal_message">Your Learning Goals</label>
            <textarea id="goal_message" name="goal_message" rows="3" class="form-control" placeholder="What do you want to achieve with your mentor?" required></textarea>
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%;">Send Mentorship Request</button>
        </form>
      </div>

      <div class="glass-card stack-md">
        <span class="eyebrow">Your Pairings</span>
        <h2 style="margin: 0; font-size: 1.25rem;">Mentorship Requests &amp; Active Links</h2>
        <?php if ($connections): ?>
          <?php foreach ($connections as $c): ?>
            <?php $isMentorSide = ((int) $c['mentor_id'] === (int) $user['id']); ?>
            <div class="glass-subcard stack-md" style="gap: 0.5rem;">
              <div class="row-between">
                <span class="badge"><?= e($c['focus_area']) ?></span>
                <span class="badge <?= $c['status'] === 'active' ? 'badge-green' : ($c['status'] === 'pending' ? 'badge-amber' : 'badge-neutral') ?>">
                  <?= e(ucfirst($c['status'])) ?>
                </span>
              </div>
              <div style="font-size: 0.9rem;">
                <?= $isMentorSide ? '<strong>Mentee:</strong> ' . e($c['mentee_name']) : '<strong>Mentor:</strong> ' . e($c['mentor_name']) ?>
              </div>
              <div style="font-size: 0.86rem; color: var(--muted);"><?= e($c['goal_message']) ?></div>

              <div class="row-wrap">
                <?php if ($isMentorSide && $c['status'] === 'pending'): ?>
                  <form method="post" action="mentorship.php" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" value="<?= (int) $c['id'] ?>">
                    <button type="submit" name="next_status" value="active" class="btn btn-success btn-sm">Accept</button>
                    <button type="submit" name="next_status" value="declined" class="btn btn-danger btn-sm">Decline</button>
                  </form>
                <?php elseif ($c['status'] === 'active'): ?>
                  <form method="post" action="mentorship.php" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" value="<?= (int) $c['id'] ?>">
                    <button type="submit" name="next_status" value="completed" class="btn btn-secondary btn-sm">Mark Completed</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="margin: 0; color: var(--muted);">No mentorship connections yet. Select a mentor to get started.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
