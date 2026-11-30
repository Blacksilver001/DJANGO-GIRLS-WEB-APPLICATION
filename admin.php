<?php
require_once __DIR__ . '/includes/auth.php';
$admin = require_admin();
$pdo = get_db();

// CSV Report Export for Member Engagement & Participation
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="djangogirls_sl_engagement_report.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Member ID', 'Full Name', 'Email', 'Role', 'Status', 'Skill Level', 'Events Registered/Attended', 'Resources Completed', 'Forum Topics', 'Joined']);

    $rows = $pdo->query(
        "SELECT u.id, u.full_name, u.email, u.role, u.status, u.skill_level, u.created_at,
                (SELECT COUNT(*) FROM event_registrations er WHERE er.user_id = u.id AND er.participation_status != 'cancelled') AS events_count,
                (SELECT COUNT(*) FROM resource_progress rp WHERE rp.user_id = u.id AND rp.status = 'completed') AS res_completed,
                (SELECT COUNT(*) FROM forum_topics ft WHERE ft.user_id = u.id) AS topics_count
         FROM users u
         ORDER BY u.id ASC"
    )->fetchAll();

    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['full_name'], $r['email'], $r['role'], $r['status'],
            $r['skill_level'], $r['events_count'], $r['res_completed'], $r['topics_count'], $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

$tab = $_GET['tab'] ?? 'analytics';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_user') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? 'member';
        $status = $_POST['status'] ?? 'active';
        $mentorAvail = isset($_POST['is_mentor_available']) ? 1 : 0;

        if ($targetId > 0 && in_array($role, ['member', 'mentor', 'admin'], true) && in_array($status, ['active', 'suspended'], true)) {
            if ($targetId === (int) $admin['id'] && ($role !== 'admin' || $status !== 'active')) {
                set_flash('error', 'You cannot remove your own active administrator access.');
            } else {
                $upd = $pdo->prepare('UPDATE users SET role = ?, status = ?, is_mentor_available = ? WHERE id = ?');
                $upd->execute([$role, $status, $mentorAvail, $targetId]);
                set_flash('success', 'User account updated.');
            }
        }
        redirect('admin.php?tab=users');
    } elseif ($action === 'create_event') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $category = $_POST['category'] ?? 'Workshop';
        $track = $_POST['track_tag'] ?? 'Python & Django';
        $eventDate = str_replace('T', ' ', trim($_POST['event_date'] ?? ''));
        $location = trim($_POST['location'] ?? '');
        $host = trim($_POST['host_name'] ?? '');
        $capacity = max(5, (int) ($_POST['capacity'] ?? 40));

        if ($title !== '' && $desc !== '' && $eventDate !== '' && $location !== '') {
            $ins = $pdo->prepare(
                'INSERT INTO events (title, description, category, track_tag, event_date, location, host_name, capacity, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$title, $desc, $category, $track, $eventDate, $location, $host ?: $admin['full_name'], $capacity, $admin['id']]);
            set_flash('success', 'New event published.');
        } else {
            set_flash('error', 'Please fill in all required event fields.');
        }
        redirect('admin.php?tab=events');
    } elseif ($action === 'delete_event') {
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $pdo->prepare('DELETE FROM events WHERE id = ?')->execute([$eventId]);
        set_flash('success', 'Event deleted.');
        redirect('admin.php?tab=events');
    } elseif ($action === 'update_participation') {
        $regId = (int) ($_POST['reg_id'] ?? 0);
        $pStatus = $_POST['participation_status'] ?? 'registered';
        if (in_array($pStatus, ['registered', 'attended', 'completed', 'cancelled'], true)) {
            $pdo->prepare('UPDATE event_registrations SET participation_status = ? WHERE id = ?')->execute([$pStatus, $regId]);
            set_flash('success', 'Participant attendance status updated.');
        }
        redirect('admin.php?tab=events');
    } elseif ($action === 'create_resource') {
        $title = trim($_POST['title'] ?? '');
        $summary = trim($_POST['summary'] ?? '');
        $body = trim($_POST['content_body'] ?? '');
        $type = $_POST['resource_type'] ?? 'Tutorial';
        $track = $_POST['track_tag'] ?? 'Python & Django';
        $diff = $_POST['difficulty'] ?? 'Beginner';
        $url = trim($_POST['external_url'] ?? '');
        $duration = max(5, (int) ($_POST['duration_minutes'] ?? 30));

        if ($title !== '' && $summary !== '') {
            $ins = $pdo->prepare(
                'INSERT INTO resources (title, summary, content_body, resource_type, track_tag, difficulty, external_url, duration_minutes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$title, $summary, $body, $type, $track, $diff, $url ?: null, $duration, $admin['id']]);
            set_flash('success', 'Learning resource added to library.');
        } else {
            set_flash('error', 'Title and summary are required.');
        }
        redirect('admin.php?tab=resources');
    } elseif ($action === 'delete_resource') {
        $resId = (int) ($_POST['resource_id'] ?? 0);
        $pdo->prepare('DELETE FROM resources WHERE id = ?')->execute([$resId]);
        set_flash('success', 'Resource deleted.');
        redirect('admin.php?tab=resources');
    } elseif ($action === 'toggle_pin') {
        $topicId = (int) ($_POST['topic_id'] ?? 0);
        $pdo->prepare('UPDATE forum_topics SET is_pinned = 1 - is_pinned WHERE id = ?')->execute([$topicId]);
        set_flash('success', 'Topic pin state updated.');
        redirect('admin.php?tab=community');
    } elseif ($action === 'delete_topic') {
        $topicId = (int) ($_POST['topic_id'] ?? 0);
        $pdo->prepare('DELETE FROM forum_topics WHERE id = ?')->execute([$topicId]);
        set_flash('success', 'Forum topic removed.');
        redirect('admin.php?tab=community');
    }
}

// Analytics Metrics
$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$totalRegs = (int) $pdo->query("SELECT COUNT(*) FROM event_registrations WHERE participation_status != 'cancelled'")->fetchColumn();
$attendedRegs = (int) $pdo->query("SELECT COUNT(*) FROM event_registrations WHERE participation_status IN ('attended','completed')")->fetchColumn();
$attendanceRate = $totalRegs > 0 ? (int) round(($attendedRegs / $totalRegs) * 100) : 0;
$completedModules = (int) $pdo->query("SELECT COUNT(*) FROM resource_progress WHERE status = 'completed'")->fetchColumn();
$forumPosts = (int) $pdo->query("SELECT COUNT(*) FROM forum_topics")->fetchColumn() + (int) $pdo->query("SELECT COUNT(*) FROM forum_replies")->fetchColumn();
$activeMentorships = (int) $pdo->query("SELECT COUNT(*) FROM mentorship_requests WHERE status IN ('active','completed')")->fetchColumn();

// Engagement breakdown by Learning Track
$allInterestsRows = $pdo->query("SELECT interests FROM users")->fetchAll();
$trackCounts = array_fill_keys(LEARNING_TRACKS, 0);
foreach ($allInterestsRows as $r) {
    foreach (parse_interests($r['interests']) as $tag) {
        if (isset($trackCounts[$tag])) {
            $trackCounts[$tag]++;
        }
    }
}

$usersList = $pdo->query(
    "SELECT u.*,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.user_id = u.id AND er.participation_status != 'cancelled') AS events_count,
            (SELECT COUNT(*) FROM resource_progress rp WHERE rp.user_id = u.id AND rp.status = 'completed') AS res_done
     FROM users u ORDER BY u.created_at DESC"
)->fetchAll();

$eventsList = $pdo->query(
    "SELECT e.*,
            (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.participation_status != 'cancelled') AS enrolled
     FROM events e ORDER BY e.event_date ASC"
)->fetchAll();

$regList = $pdo->query(
    "SELECT er.id, er.participation_status, u.full_name, u.email, e.title AS event_title
     FROM event_registrations er
     JOIN users u ON u.id = er.user_id
     JOIN events e ON e.id = er.event_id
     ORDER BY er.registered_at DESC LIMIT 30"
)->fetchAll();

$resourcesList = $pdo->query("SELECT * FROM resources ORDER BY created_at DESC")->fetchAll();
$topicsList = $pdo->query(
    "SELECT ft.*, u.full_name FROM forum_topics ft JOIN users u ON u.id = ft.user_id ORDER BY ft.is_pinned DESC, ft.created_at DESC"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Admin Dashboard &bull; Control Center</span>
      <h1 class="page-title">Organisation Management &amp; Analytics</h1>
      <p class="lead" style="margin: 0;">Manage members, workshops, learning content, forum moderation, and export engagement reports.</p>
    </div>
    <div class="row-wrap">
      <a href="admin.php?export=csv" class="btn btn-primary btn-sm">Export CSV Report</a>
      <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm">Print Report</button>
    </div>
  </div>

  <div class="tab-bar">
    <a href="admin.php?tab=analytics" class="tab-pill <?= $tab === 'analytics' ? 'active' : '' ?>">Reports &amp; Analytics</a>
    <a href="admin.php?tab=users" class="tab-pill <?= $tab === 'users' ? 'active' : '' ?>">Users (<?= $totalUsers ?>)</a>
    <a href="admin.php?tab=events" class="tab-pill <?= $tab === 'events' ? 'active' : '' ?>">Events &amp; Attendance</a>
    <a href="admin.php?tab=resources" class="tab-pill <?= $tab === 'resources' ? 'active' : '' ?>">Resources (<?= count($resourcesList) ?>)</a>
    <a href="admin.php?tab=community" class="tab-pill <?= $tab === 'community' ? 'active' : '' ?>">Moderation</a>
  </div>

  <?php if ($tab === 'analytics'): ?>
    <div class="grid-4">
      <div class="stat-card">
        <div class="stat-value"><?= $activeUsers ?> / <?= $totalUsers ?></div>
        <div class="stat-label">Active Members</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $attendanceRate ?>%</div>
        <div class="stat-label">Event Attendance (<?= $attendedRegs ?>/<?= $totalRegs ?>)</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $completedModules ?></div>
        <div class="stat-label">Modules Completed</div>
      </div>
      <div class="stat-card">
        <div class="stat-value"><?= $forumPosts ?> / <?= $activeMentorships ?></div>
        <div class="stat-label">Forum Posts / Mentorships</div>
      </div>
    </div>

    <div class="grid-2">
      <div class="glass-card stack-md">
        <h2 style="margin: 0; font-size: 1.25rem;">Member Interest Distribution</h2>
        <?php foreach ($trackCounts as $trackName => $cnt): ?>
          <?php $pct = $totalUsers > 0 ? (int) round(($cnt / $totalUsers) * 100) : 0; ?>
          <div>
            <div class="row-between" style="font-size: 0.88rem; margin-bottom: 0.25rem;">
              <strong><?= e($trackName) ?></strong>
              <span><?= $cnt ?> members (<?= $pct ?>%)</span>
            </div>
            <div class="progress-track">
              <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="glass-card stack-md">
        <h2 style="margin: 0; font-size: 1.25rem;">Member Engagement Summary</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr><th>Member</th><th>Role</th><th>Events</th><th>Guides</th></tr>
            </thead>
            <tbody>
              <?php foreach (array_slice($usersList, 0, 8) as $u): ?>
                <tr>
                  <td><?= e($u['full_name']) ?></td>
                  <td><span class="badge"><?= e(ucfirst($u['role'])) ?></span></td>
                  <td><?= (int) $u['events_count'] ?></td>
                  <td><?= (int) $u['res_done'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  <?php elseif ($tab === 'users'): ?>
    <div class="glass-card">
      <h2 style="margin: 0 0 1rem; font-size: 1.3rem;">Manage Members &amp; Roles</h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Member</th>
              <th>Email</th>
              <th>Role</th>
              <th>Status</th>
              <th>Mentor</th>
              <th>Save</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($usersList as $u): ?>
              <tr>
                <td><strong><?= e($u['full_name']) ?></strong></td>
                <td><?= e($u['email']) ?></td>
                <td colspan="4">
                  <form method="post" action="admin.php?tab=users" class="row-wrap" style="gap: 0.5rem;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_user">
                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                    <select name="role" class="form-control" style="width: auto; padding: 0.4rem 0.6rem;">
                      <?php foreach (['member', 'mentor', 'admin'] as $r): ?>
                        <option value="<?= e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <select name="status" class="form-control" style="width: auto; padding: 0.4rem 0.6rem;">
                      <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                      <option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    </select>
                    <label class="chip-check" style="padding: 0.35rem 0.6rem;">
                      <input type="checkbox" name="is_mentor_available" value="1" <?= $u['is_mentor_available'] ? 'checked' : '' ?>>
                      <span>Mentor</span>
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm">Update</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  <?php elseif ($tab === 'events'): ?>
    <div class="grid-2" style="align-items: start;">
      <div class="glass-card">
        <h2 style="margin: 0 0 1rem; font-size: 1.3rem;">Create New Event / Workshop</h2>
        <form method="post" action="admin.php?tab=events">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_event">
          <div class="form-group">
            <label>Event Title</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="grid-2" style="gap: 0.8rem;">
            <div class="form-group">
              <label>Category</label>
              <select name="category" class="form-control">
                <option value="Workshop">Workshop</option>
                <option value="Training Session">Training Session</option>
                <option value="Meetup">Meetup</option>
                <option value="Hackathon">Hackathon</option>
              </select>
            </div>
            <div class="form-group">
              <label>Track</label>
              <select name="track_tag" class="form-control">
                <?php foreach (LEARNING_TRACKS as $t): ?>
                  <option value="<?= e($t) ?>"><?= e($t) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="grid-2" style="gap: 0.8rem;">
            <div class="form-group">
              <label>Date &amp; Time</label>
              <input type="datetime-local" name="event_date" class="form-control" required>
            </div>
            <div class="form-group">
              <label>Capacity</label>
              <input type="number" name="capacity" class="form-control" value="40" min="5">
            </div>
          </div>
          <div class="grid-2" style="gap: 0.8rem;">
            <div class="form-group">
              <label>Location</label>
              <input type="text" name="location" class="form-control" placeholder="Limkokwing Hub / Online" required>
            </div>
            <div class="form-group">
              <label>Host / Facilitator</label>
              <input type="text" name="host_name" class="form-control" value="<?= e($admin['full_name']) ?>">
            </div>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3" class="form-control" required></textarea>
          </div>
          <button type="submit" class="btn btn-primary" style="width: 100%;">Publish Event</button>
        </form>
      </div>

      <div class="stack-lg">
        <div class="glass-card">
          <h2 style="margin: 0 0 1rem; font-size: 1.25rem;">Existing Events</h2>
          <div class="stack-md">
            <?php foreach ($eventsList as $ev): ?>
              <div class="glass-subcard row-between">
                <div>
                  <strong><?= e($ev['title']) ?></strong>
                  <div style="font-size: 0.84rem; color: var(--muted);">
                    <?= e(format_date($ev['event_date'], 'd M Y, H:i')) ?> &bull; <?= (int) $ev['enrolled'] ?>/<?= (int) $ev['capacity'] ?> enrolled
                  </div>
                </div>
                <form method="post" action="admin.php?tab=events" onsubmit="return confirm('Delete this event?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_event">
                  <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="glass-card">
          <h2 style="margin: 0 0 1rem; font-size: 1.25rem;">Participant Attendance</h2>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Member</th><th>Event</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($regList as $rg): ?>
                  <tr>
                    <td><?= e($rg['full_name']) ?></td>
                    <td><?= e($rg['event_title']) ?></td>
                    <td>
                      <form method="post" action="admin.php?tab=events" class="row-wrap" style="gap: 0.35rem;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_participation">
                        <input type="hidden" name="reg_id" value="<?= (int) $rg['id'] ?>">
                        <select name="participation_status" class="form-control" style="width: auto; padding: 0.3rem 0.5rem;">
                          <?php foreach (['registered', 'attended', 'completed', 'cancelled'] as $ps): ?>
                            <option value="<?= e($ps) ?>" <?= $rg['participation_status'] === $ps ? 'selected' : '' ?>><?= e(ucfirst($ps)) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-secondary btn-sm">Save</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

  <?php elseif ($tab === 'resources'): ?>
    <div class="grid-2" style="align-items: start;">
      <div class="glass-card">
        <h2 style="margin: 0 0 1rem; font-size: 1.3rem;">Add Learning Resource</h2>
        <form method="post" action="admin.php?tab=resources">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="create_resource">
          <div class="form-group">
            <label>Resource Title</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="grid-3" style="gap: 0.65rem;">
            <div class="form-group">
              <label>Type</label>
              <select name="resource_type" class="form-control">
                <option value="Tutorial">Tutorial</option>
                <option value="Guide">Guide</option>
                <option value="Video">Video</option>
                <option value="Starter Kit">Starter Kit</option>
              </select>
            </div>
            <div class="form-group">
              <label>Difficulty</label>
              <select name="difficulty" class="form-control">
                <option value="Beginner">Beginner</option>
                <option value="Intermediate">Intermediate</option>
                <option value="Advanced">Advanced</option>
              </select>
            </div>
            <div class="form-group">
              <label>Minutes</label>
              <input type="number" name="duration_minutes" class="form-control" value="30" min="5">
            </div>
          </div>
          <div class="form-group">
            <label>Track</label>
            <select name="track_tag" class="form-control">
              <?php foreach (LEARNING_TRACKS as $t): ?>
                <option value="<?= e($t) ?>"><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label>External URL (Optional)</label>
            <input type="url" name="external_url" class="form-control" placeholder="https://...">
          </div>
          <div class="form-group">
            <label>Short Summary</label>
            <textarea name="summary" rows="2" class="form-control" required></textarea>
          </div>
          <div class="form-group">
            <label>Study Notes / Instructions</label>
            <textarea name="content_body" rows="3" class="form-control"></textarea>
          </div>
          <button type="submit" class="btn btn-primary" style="width: 100%;">Add Resource</button>
        </form>
      </div>

      <div class="glass-card stack-md">
        <h2 style="margin: 0; font-size: 1.25rem;">Library Items</h2>
        <?php foreach ($resourcesList as $res): ?>
          <div class="glass-subcard row-between">
            <div>
              <span class="badge"><?= e($res['track_tag']) ?></span>
              <strong style="display: block; margin-top: 0.25rem;"><?= e($res['title']) ?></strong>
              <small style="color: var(--muted);"><?= e($res['resource_type']) ?> &bull; <?= e($res['difficulty']) ?></small>
            </div>
            <form method="post" action="admin.php?tab=resources" onsubmit="return confirm('Delete this resource?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_resource">
              <input type="hidden" name="resource_id" value="<?= (int) $res['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

  <?php elseif ($tab === 'community'): ?>
    <div class="glass-card stack-md">
      <h2 style="margin: 0; font-size: 1.3rem;">Forum Content Moderation</h2>
      <?php foreach ($topicsList as $t): ?>
        <div class="glass-subcard row-between">
          <div>
            <div class="row-wrap">
              <span class="badge"><?= e($t['category']) ?></span>
              <?php if ($t['is_pinned']): ?><span class="badge badge-green">Pinned</span><?php endif; ?>
            </div>
            <strong style="display: block; margin-top: 0.25rem;"><?= e($t['title']) ?></strong>
            <small style="color: var(--muted);">By <?= e($t['full_name']) ?> &bull; <?= e(format_date($t['created_at'])) ?></small>
          </div>
          <div class="row-wrap">
            <form method="post" action="admin.php?tab=community">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_pin">
              <input type="hidden" name="topic_id" value="<?= (int) $t['id'] ?>">
              <button type="submit" class="btn btn-secondary btn-sm"><?= $t['is_pinned'] ? 'Unpin' : 'Pin' ?></button>
            </form>
            <form method="post" action="admin.php?tab=community" onsubmit="return confirm('Remove this forum topic?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_topic">
              <input type="hidden" name="topic_id" value="<?= (int) $t['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm">Remove</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
