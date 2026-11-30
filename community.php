<?php
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
$pageTitle = 'Community Forum';
$pdo = get_db();

$categories = ['General', 'Python & Django', 'HTML & CSS', 'Help & Debugging', 'Project Showcase'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'new_topic') {
        $title = trim($_POST['title'] ?? '');
        $category = $_POST['category'] ?? 'General';
        $body = trim($_POST['body'] ?? '');

        if (!in_array($category, $categories, true)) {
            $category = 'General';
        }
        if ($title === '' || $body === '') {
            set_flash('error', 'Please provide both a topic title and message.');
        } else {
            $ins = $pdo->prepare('INSERT INTO forum_topics (user_id, title, category, body) VALUES (?, ?, ?, ?)');
            $ins->execute([$user['id'], $title, $category, $body]);
            $newId = (int) $pdo->lastInsertId();
            set_flash('success', 'Your discussion topic has been posted.');
            redirect('community.php?topic=' . $newId);
        }
    } elseif ($action === 'new_reply') {
        $topicId = (int) ($_POST['topic_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($topicId > 0 && $body !== '') {
            $ins = $pdo->prepare('INSERT INTO forum_replies (topic_id, user_id, body) VALUES (?, ?, ?)');
            $ins->execute([$topicId, $user['id'], $body]);
            set_flash('success', 'Reply added to discussion.');
        } else {
            set_flash('error', 'Please enter a reply message.');
        }
        redirect('community.php?topic=' . $topicId);
    } elseif ($action === 'helpful') {
        $replyId = (int) ($_POST['reply_id'] ?? 0);
        $topicId = (int) ($_POST['topic_id'] ?? 0);
        $upd = $pdo->prepare('UPDATE forum_replies SET helpful_count = helpful_count + 1 WHERE id = ?');
        $upd->execute([$replyId]);
        redirect('community.php?topic=' . $topicId);
    }

    redirect('community.php');
}

$activeTopicId = isset($_GET['topic']) ? (int) $_GET['topic'] : 0;
$catFilter = $_GET['category'] ?? 'all';

$topicDetail = null;
$replies = [];
if ($activeTopicId > 0) {
    $tStmt = $pdo->prepare(
        "SELECT ft.*, u.full_name, u.role, u.avatar
         FROM forum_topics ft
         JOIN users u ON u.id = ft.user_id
         WHERE ft.id = ? LIMIT 1"
    );
    $tStmt->execute([$activeTopicId]);
    $topicDetail = $tStmt->fetch();

    if ($topicDetail) {
        $rStmt = $pdo->prepare(
            "SELECT fr.*, u.full_name, u.role, u.avatar
             FROM forum_replies fr
             JOIN users u ON u.id = fr.user_id
             WHERE fr.topic_id = ?
             ORDER BY fr.created_at ASC"
        );
        $rStmt->execute([$activeTopicId]);
        $replies = $rStmt->fetchAll();
    }
}

$listSql = "SELECT ft.*, u.full_name, u.avatar,
            (SELECT COUNT(*) FROM forum_replies fr WHERE fr.topic_id = ft.id) AS reply_count
            FROM forum_topics ft
            JOIN users u ON u.id = ft.user_id";
$listParams = [];
if (in_array($catFilter, $categories, true)) {
    $listSql .= " WHERE ft.category = ?";
    $listParams[] = $catFilter;
}
$listSql .= " ORDER BY ft.is_pinned DESC, ft.created_at DESC";
$lStmt = $pdo->prepare($listSql);
$lStmt->execute($listParams);
$topics = $lStmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow">Community Interaction</span>
      <h1 class="page-title">Discussion Board</h1>
      <p class="lead" style="margin: 0;">Ask questions, share code wins, and collaborate with fellow Sierra Leone developers.</p>
    </div>
    <a href="mentorship.php" class="btn btn-primary btn-sm">Mentorship Connections &rarr;</a>
  </div>

  <?php if ($topicDetail): ?>
    <div class="glass-card stack-md">
      <div class="row-between">
        <a href="community.php" class="btn btn-secondary btn-sm">&larr; Back to All Topics</a>
        <span class="badge"><?= e($topicDetail['category']) ?></span>
      </div>

      <div class="row-wrap">
        <?= render_avatar($topicDetail, 'avatar-sm') ?>
        <div>
          <h2 style="margin: 0; font-size: 1.4rem;"><?= e($topicDetail['title']) ?></h2>
          <small style="color: var(--muted);">
            Posted by <strong><?= e($topicDetail['full_name']) ?></strong> (<?= e(ucfirst($topicDetail['role'])) ?>) &bull; <?= e(format_date($topicDetail['created_at'], 'd M Y, H:i')) ?>
          </small>
        </div>
      </div>

      <div class="glass-subcard">
        <?= nl2br(e($topicDetail['body'])) ?>
      </div>

      <h3 style="margin: 0.5rem 0 0; font-size: 1.05rem;"><?= count($replies) ?> Replies</h3>
      <div class="stack-md">
        <?php foreach ($replies as $rep): ?>
          <div class="glass-subcard stack-md" style="gap: 0.6rem;">
            <div class="row-between">
              <div class="row-wrap">
                <?= render_avatar($rep, 'avatar-xs') ?>
                <strong><?= e($rep['full_name']) ?></strong>
                <span class="badge badge-neutral"><?= e(ucfirst($rep['role'])) ?></span>
              </div>
              <small style="color: var(--muted);"><?= e(format_date($rep['created_at'], 'd M Y, H:i')) ?></small>
            </div>
            <div><?= nl2br(e($rep['body'])) ?></div>
            <form method="post" action="community.php?topic=<?= (int) $topicDetail['id'] ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="helpful">
              <input type="hidden" name="topic_id" value="<?= (int) $topicDetail['id'] ?>">
              <input type="hidden" name="reply_id" value="<?= (int) $rep['id'] ?>">
              <button type="submit" class="btn btn-secondary btn-sm">Helpful (<?= (int) $rep['helpful_count'] ?>)</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>

      <form method="post" action="community.php?topic=<?= (int) $topicDetail['id'] ?>" class="glass-subcard">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="new_reply">
        <input type="hidden" name="topic_id" value="<?= (int) $topicDetail['id'] ?>">
        <div class="form-group">
          <label for="reply_body">Add Your Reply</label>
          <textarea id="reply_body" name="body" rows="3" class="form-control" placeholder="Share an answer, resource link, or encouragement..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Post Reply</button>
      </form>
    </div>
  <?php else: ?>
    <div class="tab-bar">
      <a href="community.php" class="tab-pill <?= $catFilter === 'all' ? 'active' : '' ?>">All Topics</a>
      <?php foreach ($categories as $cat): ?>
        <a href="community.php?category=<?= urlencode($cat) ?>" class="tab-pill <?= $catFilter === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="grid-2" style="grid-template-columns: 1.35fr 0.85fr; align-items: start;">
      <div class="stack-md">
        <?php foreach ($topics as $t): ?>
          <article class="glass-card stack-md" style="padding: 1.35rem;">
            <div class="row-between">
              <div class="row-wrap">
                <?php if ($t['is_pinned']): ?>
                  <span class="badge badge-green">Pinned</span>
                <?php endif; ?>
                <span class="badge"><?= e($t['category']) ?></span>
              </div>
              <small style="color: var(--muted); font-weight: 700;"><?= (int) $t['reply_count'] ?> replies</small>
            </div>
            <h2 style="margin: 0; font-size: 1.15rem;">
              <a href="community.php?topic=<?= (int) $t['id'] ?>" style="color: var(--ink); text-decoration: none;"><?= e($t['title']) ?></a>
            </h2>
            <p style="margin: 0; color: var(--muted); font-size: 0.9rem;"><?= e(mb_strimwidth($t['body'], 0, 140, '...')) ?></p>
            <div class="row-between">
              <div class="row-wrap">
                <?= render_avatar($t, 'avatar-xs') ?>
                <small style="color: var(--muted);"><?= e($t['full_name']) ?> &bull; <?= e(format_date($t['created_at'])) ?></small>
              </div>
              <a href="community.php?topic=<?= (int) $t['id'] ?>" class="btn btn-secondary btn-sm">Open Thread</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="glass-card">
        <span class="eyebrow">Start Conversation</span>
        <h2 style="margin: 0 0 1rem; font-size: 1.3rem;">New Discussion Topic</h2>
        <form method="post" action="community.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="new_topic">

          <div class="form-group">
            <label for="topic_title">Topic Title</label>
            <input type="text" id="topic_title" name="title" class="form-control" placeholder="e.g. Need help with MySQL foreign keys" required>
          </div>

          <div class="form-group">
            <label for="topic_category">Category</label>
            <select id="topic_category" name="category" class="form-control">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="topic_body">Message</label>
            <textarea id="topic_body" name="body" rows="4" class="form-control" placeholder="Describe your question or share an update..." required></textarea>
          </div>

          <button type="submit" class="btn btn-primary" style="width: 100%;">Publish Topic</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
