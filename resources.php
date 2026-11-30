<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
$pageTitle = 'Resources & Learning Materials';
$pdo = get_db();

// Handle progress updates for authenticated members
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_login();
    verify_csrf();

    $resourceId = (int) ($_POST['resource_id'] ?? 0);
    $newStatus  = $_POST['progress_status'] ?? 'in_progress';
    if (!in_array($newStatus, ['in_progress', 'completed'], true)) {
        $newStatus = 'in_progress';
    }

    $chk = $pdo->prepare('SELECT id, title FROM resources WHERE id = ? LIMIT 1');
    $chk->execute([$resourceId]);
    $resRow = $chk->fetch();

    if ($resRow) {
        $upsert = $pdo->prepare(
            "INSERT INTO resource_progress (resource_id, user_id, status)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE status = VALUES(status)"
        );
        $upsert->execute([$resourceId, $user['id'], $newStatus]);
        set_flash('success', 'Updated "' . $resRow['title'] . '" as ' . str_replace('_', ' ', $newStatus) . '.');
    }

    redirect('resources.php' . (!empty($_GET['track']) ? '?track=' . urlencode($_GET['track']) : ''));
}

$trackFilter = $_GET['track'] ?? 'all';
$q = trim($_GET['q'] ?? '');

$sql = "SELECT r.*";
if ($user) {
    $sql .= ", (SELECT rp.status FROM resource_progress rp WHERE rp.resource_id = r.id AND rp.user_id = ? LIMIT 1) AS my_progress";
} else {
    $sql .= ", NULL AS my_progress";
}
$sql .= " FROM resources r WHERE 1=1";
$params = $user ? [$user['id']] : [];

if (in_array($trackFilter, LEARNING_TRACKS, true)) {
    $sql .= " AND r.track_tag = ?";
    $params[] = $trackFilter;
}
if ($q !== '') {
    $sql .= " AND (r.title LIKE ? OR r.summary LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Learning Library</span>
      <h1 class="page-title">Resources &amp; Tutorials</h1>
      <p class="lead" style="margin: 0;">Explore curated tutorials, starter kits, and study guides. Mark items complete to update your Dashboard progress.</p>
    </div>
    <?php if ($user && $user['role'] === 'admin'): ?>
      <a href="admin.php?tab=resources" class="btn btn-primary btn-sm">+ Add Resource</a>
    <?php endif; ?>
  </div>

  <form method="get" action="resources.php" class="glass-card row-wrap" style="padding: 1rem 1.25rem;">
    <input type="text" name="q" class="form-control" style="flex: 1; min-width: 220px;" placeholder="Search tutorials, Django, CSS, SQL..." value="<?= e($q) ?>">
    <select name="track" class="form-control" style="width: auto; min-width: 200px;">
      <option value="all">All Learning Tracks</option>
      <?php foreach (LEARNING_TRACKS as $track): ?>
        <option value="<?= e($track) ?>" <?= $trackFilter === $track ? 'selected' : '' ?>><?= e($track) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <?php if ($q !== '' || $trackFilter !== 'all'): ?>
      <a href="resources.php" class="btn btn-secondary btn-sm">Reset</a>
    <?php endif; ?>
  </form>

  <div class="grid-2">
    <?php foreach ($resources as $res): ?>
      <article id="res-<?= (int) $res['id'] ?>" class="glass-card stack-md">
        <div class="row-between">
          <div class="row-wrap">
            <span class="badge"><?= e($res['track_tag']) ?></span>
            <span class="badge badge-neutral"><?= e($res['resource_type']) ?></span>
            <span class="badge badge-neutral"><?= e($res['difficulty']) ?></span>
          </div>
          <?php if ($res['my_progress'] === 'completed'): ?>
            <span class="badge badge-green">Completed</span>
          <?php elseif ($res['my_progress'] === 'in_progress'): ?>
            <span class="badge badge-amber">In Progress</span>
          <?php endif; ?>
        </div>

        <div>
          <h2 style="margin: 0 0 0.35rem; font-size: 1.22rem;"><?= e($res['title']) ?></h2>
          <p style="margin: 0 0 0.6rem; color: var(--muted); font-size: 0.93rem;"><?= e($res['summary']) ?></p>
          <?php if (!empty($res['content_body'])): ?>
            <div class="glass-subcard" style="padding: 0.85rem; font-size: 0.87rem; color: var(--ink);">
              <?= nl2br(e($res['content_body'])) ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="row-between" style="margin-top: auto;">
          <small style="color: var(--muted); font-weight: 700;">Est. <?= (int) $res['duration_minutes'] ?> mins</small>
          <div class="row-wrap">
            <?php if (!empty($res['external_url'])): ?>
              <a href="<?= e($res['external_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Open Guide &nearr;</a>
            <?php endif; ?>

            <?php if ($user): ?>
              <form method="post" action="resources.php" style="display:inline-flex; gap:0.4rem;">
                <?= csrf_field() ?>
                <input type="hidden" name="resource_id" value="<?= (int) $res['id'] ?>">
                <?php if ($res['my_progress'] !== 'in_progress' && $res['my_progress'] !== 'completed'): ?>
                  <button type="submit" name="progress_status" value="in_progress" class="btn btn-secondary btn-sm">Start</button>
                <?php endif; ?>
                <?php if ($res['my_progress'] !== 'completed'): ?>
                  <button type="submit" name="progress_status" value="completed" class="btn btn-primary btn-sm">Mark Complete</button>
                <?php endif; ?>
              </form>
            <?php else: ?>
              <a href="login.php" class="btn btn-primary btn-sm">Sign In to Track</a>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
