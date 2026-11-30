<?php
require_once __DIR__ . '/includes/auth.php';
$authUser = require_login();
$pdo = get_db();

$viewId = isset($_GET['id']) ? (int) $_GET['id'] : (int) $authUser['id'];
$isOwnProfile = ($viewId === (int) $authUser['id']);

if (!$isOwnProfile) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? AND status = "active" LIMIT 1');
    $stmt->execute([$viewId]);
    $profileUser = $stmt->fetch();
    if (!$profileUser) {
        set_flash('error', 'Member profile not found.');
        redirect('members.php');
    }
} else {
    $profileUser = $authUser;
}

$errors = [];
$pwErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwnProfile) {
    verify_csrf();
    $postAction = $_POST['action'] ?? 'update_profile';

    if ($postAction === 'change_password') {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw = $_POST['new_password'] ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        if (!password_verify($currentPw, $profileUser['password'])) {
            $pwErrors[] = 'Your current password is incorrect.';
        }
        if (strlen($newPw) < 6) {
            $pwErrors[] = 'New password must be at least 6 characters long.';
        }
        if ($newPw !== $confirmPw) {
            $pwErrors[] = 'New password and confirmation do not match.';
        }

        if (empty($pwErrors)) {
            $newHash = password_hash($newPw, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$newHash, $authUser['id']]);
            set_flash('success', 'Your password has been updated successfully.');
            redirect('profile.php');
        }
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
    $location = trim($_POST['location'] ?? 'Freetown, Sierra Leone');
    $skillLevel = $_POST['skill_level'] ?? 'Beginner';
    $bio = trim($_POST['bio'] ?? '');
    $githubUrl = trim($_POST['github_url'] ?? '');
    $isMentorAvailable = isset($_POST['is_mentor_available']) ? 1 : 0;
    $interests = array_values(array_intersect($_POST['interests'] ?? [], LEARNING_TRACKS));

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!in_array($skillLevel, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $skillLevel = 'Beginner';
    }
    if ($githubUrl !== '' && !filter_var($githubUrl, FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid URL for GitHub (including https://).';
    }

    $avatarPath = $profileUser['avatar'];

    // Handle optional profile picture upload
    if (!empty($_FILES['avatar']['name'])) {
        $file = $_FILES['avatar'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed (code ' . (int) $file['error'] . ').';
        } elseif ($file['size'] > MAX_AVATAR_BYTES) {
            $errors[] = 'Profile picture must be 2 MB or smaller.';
        } else {
            $imageInfo = @getimagesize($file['tmp_name']);
            $allowedMimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
                'image/gif'  => 'gif',
            ];
            if (!$imageInfo || !isset($allowedMimes[$imageInfo['mime']])) {
                $errors[] = 'Please upload a valid JPG, PNG, WEBP, or GIF image.';
            } else {
                if (!is_dir(AVATAR_UPLOAD_DIR)) {
                    mkdir(AVATAR_UPLOAD_DIR, 0755, true);
                }
                $ext = $allowedMimes[$imageInfo['mime']];
                $newName = 'avatar_' . $authUser['id'] . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $destAbs = AVATAR_UPLOAD_DIR . '/' . $newName;
                if (move_uploaded_file($file['tmp_name'], $destAbs)) {
                    if (!empty($avatarPath) && file_exists(BASE_PATH . '/' . $avatarPath)) {
                        @unlink(BASE_PATH . '/' . $avatarPath);
                    }
                    $avatarPath = AVATAR_UPLOAD_WEB . '/' . $newName;
                } else {
                    $errors[] = 'Could not save uploaded profile picture.';
                }
            }
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(
            'UPDATE users
             SET full_name = ?, location = ?, skill_level = ?, interests = ?, bio = ?, github_url = ?, avatar = ?, is_mentor_available = ?
             WHERE id = ?'
        );
        $upd->execute([
            $fullName,
            $location ?: 'Freetown, Sierra Leone',
            $skillLevel,
            implode(',', $interests ?: ['Python & Django']),
            $bio,
            $githubUrl !== '' ? $githubUrl : null,
            $avatarPath,
            $isMentorAvailable,
            $authUser['id'],
        ]);

        set_flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
    }
}

// Fetch participation stats for profileUser
$resDoneStmt = $pdo->prepare("SELECT COUNT(*) FROM resource_progress WHERE user_id = ? AND status = 'completed'");
$resDoneStmt->execute([$profileUser['id']]);
$resDone = (int) $resDoneStmt->fetchColumn();

$evCountStmt = $pdo->prepare("SELECT COUNT(*) FROM event_registrations WHERE user_id = ? AND participation_status IN ('registered','attended','completed')");
$evCountStmt->execute([$profileUser['id']]);
$evJoined = (int) $evCountStmt->fetchColumn();

$postCountStmt = $pdo->prepare("SELECT COUNT(*) FROM forum_topics WHERE user_id = ?");
$postCountStmt->execute([$profileUser['id']]);
$topicsStarted = (int) $postCountStmt->fetchColumn();

$profileInterests = parse_interests($profileUser['interests']);
$pageTitle = $isOwnProfile ? 'My Profile' : $profileUser['full_name'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="stack-lg">
  <div class="row-between">
    <div>
      <span class="eyebrow"><?= $isOwnProfile ? 'Personal Profile' : 'Member Profile' ?></span>
      <h1 class="page-title"><?= e($profileUser['full_name']) ?></h1>
    </div>
    <div class="row-wrap">
      <a href="members.php" class="btn btn-secondary btn-sm">&larr; Member Directory</a>
      <?php if (!$isOwnProfile && $profileUser['is_mentor_available']): ?>
        <a href="mentorship.php?mentor_id=<?= (int) $profileUser['id'] ?>" class="btn btn-primary btn-sm">Request Mentorship</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="grid-2">
    <div class="glass-card stack-md">
      <div class="row-wrap" style="gap: 1.25rem;">
        <?= render_avatar($profileUser, 'avatar-lg') ?>
        <div>
          <div class="row-wrap" style="margin-bottom: 0.35rem;">
            <span class="badge"><?= e(ucfirst($profileUser['role'])) ?></span>
            <span class="badge badge-neutral"><?= e($profileUser['skill_level']) ?></span>
            <?php if ($profileUser['is_mentor_available']): ?>
              <span class="badge badge-green">Available Mentor</span>
            <?php endif; ?>
          </div>
          <h2 style="margin: 0; font-size: 1.45rem;"><?= e($profileUser['full_name']) ?></h2>
          <div style="color: var(--muted); font-size: 0.9rem;"><?= e($profileUser['location']) ?></div>
          <?php if ($isOwnProfile): ?>
            <div style="color: var(--muted); font-size: 0.86rem;"><?= e($profileUser['email']) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="glass-subcard">
        <strong style="display: block; margin-bottom: 0.3rem; font-size: 0.85rem; color: var(--muted);">About</strong>
        <p style="margin: 0;">
          <?= $profileUser['bio'] ? nl2br(e($profileUser['bio'])) : 'No bio added yet.' ?>
        </p>
      </div>

      <div>
        <strong style="display: block; margin-bottom: 0.45rem; font-size: 0.85rem; color: var(--muted);">Learning Interests</strong>
        <div class="row-wrap">
          <?php foreach ($profileInterests as $tag): ?>
            <span class="badge"><?= e($tag) ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if (!empty($profileUser['github_url'])): ?>
        <div>
          <a href="<?= e($profileUser['github_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">View GitHub Profile &nearr;</a>
        </div>
      <?php endif; ?>

      <div class="grid-3" style="gap: 0.75rem;">
        <div class="glass-subcard" style="padding: 0.85rem;">
          <div class="stat-value" style="font-size: 1.45rem;"><?= $resDone ?></div>
          <div class="stat-label">Guides Done</div>
        </div>
        <div class="glass-subcard" style="padding: 0.85rem;">
          <div class="stat-value" style="font-size: 1.45rem;"><?= $evJoined ?></div>
          <div class="stat-label">Events</div>
        </div>
        <div class="glass-subcard" style="padding: 0.85rem;">
          <div class="stat-value" style="font-size: 1.45rem;"><?= $topicsStarted ?></div>
          <div class="stat-label">Forum Topics</div>
        </div>
      </div>
    </div>

    <?php if ($isOwnProfile): ?>
      <div class="glass-card">
        <h2 style="margin: 0 0 1rem; font-size: 1.35rem;">Update Profile &amp; Picture</h2>

        <?php if ($errors): ?>
          <div class="flash-banner flash-error" style="flex-direction: column; align-items: flex-start;">
            <?php foreach ($errors as $err): ?>
              <div>&bull; <?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="profile.php" enctype="multipart/form-data">
          <?= csrf_field() ?>

          <div class="form-group">
            <label for="avatarInput">Profile Picture (JPG, PNG, WEBP, GIF &mdash; max 2 MB)</label>
            <div class="row-wrap">
              <img id="avatarPreview" src="<?= !empty($profileUser['avatar']) ? e($profileUser['avatar']) : '' ?>" alt="Preview" class="avatar-img avatar-md" style="<?= empty($profileUser['avatar']) ? 'display:none;' : '' ?>">
              <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control" style="flex: 1;">
            </div>
          </div>

          <div class="grid-2" style="gap: 0.9rem;">
            <div class="form-group">
              <label for="full_name">Full Name</label>
              <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($profileUser['full_name']) ?>" required>
            </div>
            <div class="form-group">
              <label for="location">City / Location</label>
              <input type="text" id="location" name="location" class="form-control" value="<?= e($profileUser['location']) ?>">
            </div>
          </div>

          <div class="grid-2" style="gap: 0.9rem;">
            <div class="form-group">
              <label for="skill_level">Skill Level</label>
              <select id="skill_level" name="skill_level" class="form-control">
                <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $lvl): ?>
                  <option value="<?= e($lvl) ?>" <?= $profileUser['skill_level'] === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label for="github_url">GitHub URL (Optional)</label>
              <input type="url" id="github_url" name="github_url" class="form-control" placeholder="https://github.com/username" value="<?= e($profileUser['github_url'] ?? '') ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="bio">Short Bio</label>
            <textarea id="bio" name="bio" rows="3" class="form-control" placeholder="Tell the community what you are building or learning..."><?= e($profileUser['bio'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label>Learning Interests</label>
            <div class="checkbox-grid">
              <?php foreach (LEARNING_TRACKS as $track): ?>
                <label class="chip-check">
                  <input type="checkbox" name="interests[]" value="<?= e($track) ?>" <?= in_array($track, $profileInterests, true) ? 'checked' : '' ?>>
                  <span><?= e($track) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <label class="chip-check" style="margin-bottom: 1rem;">
            <input type="checkbox" name="is_mentor_available" value="1" <?= $profileUser['is_mentor_available'] ? 'checked' : '' ?>>
            <span>I am available to mentor newer members</span>
          </label>

          <button type="submit" class="btn btn-primary" style="width: 100%;">Save Profile Changes</button>
        </form>

        <hr style="border: 0; border-top: 1px solid rgba(148,163,184,0.28); margin: 1.5rem 0;">

        <h3 style="margin: 0 0 0.85rem; font-size: 1.15rem;">Change Password</h3>
        <?php if ($pwErrors): ?>
          <div class="flash-banner flash-error" style="flex-direction: column; align-items: flex-start;">
            <?php foreach ($pwErrors as $err): ?>
              <div>&bull; <?= e($err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="profile.php">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">

          <div class="form-group">
            <label for="current_password">Current Password</label>
            <div class="input-with-toggle">
              <input type="password" id="current_password" name="current_password" class="form-control" required>
              <button type="button" class="toggle-pw" data-toggle-password="current_password">Show</button>
            </div>
          </div>

          <div class="grid-2" style="gap: 0.9rem;">
            <div class="form-group">
              <label for="new_password">New Password</label>
              <div class="input-with-toggle">
                <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Min 6 characters" required>
                <button type="button" class="toggle-pw" data-toggle-password="new_password">Show</button>
              </div>
            </div>
            <div class="form-group">
              <label for="confirm_new_password">Confirm New Password</label>
              <div class="input-with-toggle">
                <input type="password" id="confirm_new_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                <button type="button" class="toggle-pw" data-toggle-password="confirm_new_password">Show</button>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-secondary" style="width: 100%;">Update Password</button>
        </form>
      </div>
    <?php else: ?>
      <div class="glass-card stack-md">
        <span class="eyebrow">Connect &amp; Collaborate</span>
        <h2 style="margin: 0; font-size: 1.35rem;">Community Collaboration</h2>
        <p style="color: var(--muted); margin: 0;">
          You are viewing <?= e($profileUser['full_name']) ?>'s public member card. Collaborate in the discussion board or connect for mentorship if they are listed as an available mentor.
        </p>
        <div class="row-wrap">
          <a href="community.php" class="btn btn-secondary">Go to Discussion Board</a>
          <?php if ($profileUser['is_mentor_available']): ?>
            <a href="mentorship.php?mentor_id=<?= (int) $profileUser['id'] ?>" class="btn btn-primary">Send Mentorship Request</a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
