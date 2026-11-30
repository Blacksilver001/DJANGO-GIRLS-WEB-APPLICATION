<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$pageTitle = 'Members';
$pdo = get_db();

$q = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? 'all';

$sql = "SELECT id, full_name, role, skill_level, interests, location, avatar, is_mentor_available, created_at
        FROM users WHERE status = 'active'";
$params = [];

if ($q !== '') {
    $sql .= " AND (full_name LIKE ? OR interests LIKE ? OR location LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if (in_array($roleFilter, ['admin', 'mentor', 'member'], true)) {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}
$sql .= " ORDER BY (role = 'admin') DESC, is_mentor_available DESC, full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Team &amp; Member Directory</span>
      <h1 class="page-title">Community Members</h1>
      <p class="lead" style="margin: 0;">Explore organisers, mentors, and fellow learners across Sierra Leone.</p>
    </div>
    <a href="profile.php" class="btn btn-primary btn-sm">Edit My Profile</a>
  </div>

  <form method="get" action="members.php" class="glass-card row-wrap" style="padding: 1rem 1.25rem;">
    <input type="text" name="q" class="form-control" style="flex: 1; min-width: 220px;" placeholder="Search by name, city, or track..." value="<?= e($q) ?>">
    <select name="role" class="form-control" style="width: auto; min-width: 160px;">
      <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>All Roles</option>
      <option value="mentor" <?= $roleFilter === 'mentor' ? 'selected' : '' ?>>Mentors</option>
      <option value="member" <?= $roleFilter === 'member' ? 'selected' : '' ?>>Members</option>
      <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admins</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <?php if ($q !== '' || $roleFilter !== 'all'): ?>
      <a href="members.php" class="btn btn-secondary btn-sm">Reset</a>
    <?php endif; ?>
  </form>

  <div class="grid-3">
    <?php foreach ($members as $m): ?>
      <article class="glass-card stack-md" style="padding: 1.35rem;">
        <div class="row-wrap">
          <?= render_avatar($m, 'avatar-md') ?>
          <div>
            <h2 style="margin: 0; font-size: 1.12rem;"><?= e($m['full_name']) ?></h2>
            <small style="color: var(--muted);"><?= e($m['location']) ?></small>
          </div>
        </div>

        <div class="row-wrap">
          <span class="badge"><?= e(ucfirst($m['role'])) ?></span>
          <span class="badge badge-neutral"><?= e($m['skill_level']) ?></span>
          <?php if ($m['is_mentor_available']): ?>
            <span class="badge badge-green">Mentor</span>
          <?php endif; ?>
        </div>

        <div class="row-wrap">
          <?php foreach (array_slice(parse_interests($m['interests']), 0, 3) as $tag): ?>
            <span class="badge badge-neutral"><?= e($tag) ?></span>
          <?php endforeach; ?>
        </div>

        <div class="row-between" style="margin-top: auto;">
          <a href="profile.php?id=<?= (int) $m['id'] ?>" class="btn btn-secondary btn-sm">View Profile</a>
          <?php if ($m['is_mentor_available'] && (int) $m['id'] !== (int) $user['id']): ?>
            <a href="mentorship.php?mentor_id=<?= (int) $m['id'] ?>" class="btn btn-primary btn-sm">Request Mentor</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
