<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
$pageTitle = 'Events & Workshops';
$pdo = get_db();

// Handle RSVP / participation actions for logged-in members
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    verify_csrf();

    $eventId = (int) ($_POST['event_id'] ?? 0);
    $action  = $_POST['action'] ?? '';

    $evStmt = $pdo->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
    $evStmt->execute([$eventId]);
    $event = $evStmt->fetch();

    if (!$event) {
        set_flash('error', 'Selected event was not found.');
        redirect('events.php');
    }

    if ($action === 'register') {
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND participation_status IN ('registered','attended','completed')"
        );
        $countStmt->execute([$eventId]);
        $seatCount = (int) $countStmt->fetchColumn();

        if ($seatCount >= (int) $event['capacity']) {
            set_flash('error', 'Sorry, this event has reached maximum capacity.');
        } else {
            $upsert = $pdo->prepare(
                "INSERT INTO event_registrations (event_id, user_id, participation_status)
                 VALUES (?, ?, 'registered')
                 ON DUPLICATE KEY UPDATE participation_status = IF(participation_status = 'cancelled', 'registered', participation_status)"
            );
            $upsert->execute([$eventId, $user['id']]);
            set_flash('success', 'You are registered for "' . $event['title'] . '".');
        }
    } elseif ($action === 'cancel') {
        $upd = $pdo->prepare("UPDATE event_registrations SET participation_status = 'cancelled' WHERE event_id = ? AND user_id = ?");
        $upd->execute([$eventId, $user['id']]);
        set_flash('success', 'Your registration for "' . $event['title'] . '" was cancelled.');
    } elseif ($action === 'mark_attended') {
        $upd = $pdo->prepare(
            "UPDATE event_registrations SET participation_status = 'attended'
             WHERE event_id = ? AND user_id = ? AND participation_status = 'registered'"
        );
        $upd->execute([$eventId, $user['id']]);
        set_flash('success', 'Participation recorded as Attended.');
    }

    redirect('events.php');
}

$categoryFilter = $_GET['category'] ?? 'all';
$sql = "SELECT e.*,
        (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.participation_status IN ('registered','attended','completed')) AS enrolled_count";
if ($user) {
    $sql .= ", (SELECT er2.participation_status FROM event_registrations er2 WHERE er2.event_id = e.id AND er2.user_id = ? LIMIT 1) AS my_status";
} else {
    $sql .= ", NULL AS my_status";
}
$sql .= " FROM events e";

$params = $user ? [$user['id']] : [];
$validCategories = ['Workshop', 'Training Session', 'Meetup', 'Hackathon'];
if (in_array($categoryFilter, $validCategories, true)) {
    $sql .= " WHERE e.category = ?";
    $params[] = $categoryFilter;
}
$sql .= " ORDER BY e.event_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$myHistory = [];
if ($user) {
    $hStmt = $pdo->prepare(
        "SELECT e.title, e.category, e.event_date, e.location, er.participation_status, er.registered_at
         FROM event_registrations er
         JOIN events e ON e.id = er.event_id
         WHERE er.user_id = ? AND er.participation_status != 'cancelled'
         ORDER BY e.event_date DESC"
    );
    $hStmt->execute([$user['id']]);
    $myHistory = $hStmt->fetchAll();
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Workshops &amp; Training Sessions</span>
      <h1 class="page-title">Events &amp; Participation</h1>
      <p class="lead" style="margin: 0;">Register for upcoming Django Girls Sierra Leone workshops, coding clinics, and track your attendance.</p>
    </div>
    <?php if ($user && $user['role'] === 'admin'): ?>
      <a href="admin.php?tab=events" class="btn btn-primary btn-sm">+ Manage Events</a>
    <?php endif; ?>
  </div>

  <div class="tab-bar">
    <a href="events.php" class="tab-pill <?= $categoryFilter === 'all' ? 'active' : '' ?>">All Events</a>
    <?php foreach ($validCategories as $cat): ?>
      <a href="events.php?category=<?= urlencode($cat) ?>" class="tab-pill <?= $categoryFilter === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="grid-2">
    <?php foreach ($events as $ev): ?>
      <?php
        $seatsLeft = max(0, (int) $ev['capacity'] - (int) $ev['enrolled_count']);
        $myStatus = $ev['my_status'];
      ?>
      <article id="event-<?= (int) $ev['id'] ?>" class="glass-card stack-md">
        <div class="row-between">
          <div class="row-wrap">
            <span class="badge"><?= e($ev['category']) ?></span>
            <span class="badge badge-neutral"><?= e($ev['track_tag']) ?></span>
          </div>
          <?php if ($myStatus && $myStatus !== 'cancelled'): ?>
            <span class="badge badge-green"><?= e(ucfirst($myStatus)) ?></span>
          <?php else: ?>
            <span class="badge badge-amber"><?= $seatsLeft ?> seats left</span>
          <?php endif; ?>
        </div>

        <div>
          <h2 style="margin: 0 0 0.35rem; font-size: 1.28rem;"><?= e($ev['title']) ?></h2>
          <p style="margin: 0; color: var(--muted); font-size: 0.93rem;"><?= e($ev['description']) ?></p>
        </div>

        <div class="glass-subcard" style="padding: 0.9rem; font-size: 0.88rem;">
          <div><strong>Date:</strong> <?= e(format_date($ev['event_date'], 'D, d M Y \a\t H:i')) ?></div>
          <div><strong>Venue:</strong> <?= e($ev['location']) ?></div>
          <div><strong>Host:</strong> <?= e($ev['host_name']) ?> &bull; <strong>Enrolled:</strong> <?= (int) $ev['enrolled_count'] ?> / <?= (int) $ev['capacity'] ?></div>
        </div>

        <div class="row-wrap">
          <?php if (!$user): ?>
            <a href="login.php" class="btn btn-primary btn-sm">Sign In to Register</a>
          <?php elseif (!$myStatus || $myStatus === 'cancelled'): ?>
            <form method="post" action="events.php">
              <?= csrf_field() ?>
              <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
              <input type="hidden" name="action" value="register">
              <button type="submit" class="btn btn-primary btn-sm" <?= $seatsLeft <= 0 ? 'disabled' : '' ?>>
                <?= $seatsLeft > 0 ? 'Register Seat' : 'Full Capacity' ?>
              </button>
            </form>
          <?php elseif ($myStatus === 'registered'): ?>
            <form method="post" action="events.php">
              <?= csrf_field() ?>
              <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
              <input type="hidden" name="action" value="mark_attended">
              <button type="submit" class="btn btn-success btn-sm">Check In / Mark Attended</button>
            </form>
            <form method="post" action="events.php">
              <?= csrf_field() ?>
              <input type="hidden" name="event_id" value="<?= (int) $ev['id'] ?>">
              <input type="hidden" name="action" value="cancel">
              <button type="submit" class="btn btn-secondary btn-sm">Cancel RSVP</button>
            </form>
          <?php else: ?>
            <span class="badge badge-green">Participation Verified (<?= e(ucfirst($myStatus)) ?>)</span>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($user): ?>
    <div class="glass-card">
      <span class="eyebrow">Participation Tracker</span>
      <h2 style="margin: 0 0 1rem; font-size: 1.35rem;">Your Event Participation History</h2>
      <?php if ($myHistory): ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Event</th>
                <th>Category</th>
                <th>Date</th>
                <th>Location</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myHistory as $row): ?>
                <tr>
                  <td><strong><?= e($row['title']) ?></strong></td>
                  <td><?= e($row['category']) ?></td>
                  <td><?= e(format_date($row['event_date'], 'd M Y, H:i')) ?></td>
                  <td><?= e($row['location']) ?></td>
                  <td><span class="badge badge-green"><?= e(ucfirst($row['participation_status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p style="margin: 0; color: var(--muted);">You have not registered for any workshops yet. Choose an event above to reserve your seat.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
