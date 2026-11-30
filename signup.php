<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    redirect('dashboard.php');
}

$pageTitle = 'Sign Up';
$errors = [];
$fullName = '';
$email = '';
$skillLevel = 'Beginner';
$selectedInterests = ['Python & Django', 'HTML & CSS'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $skillLevel = $_POST['skill_level'] ?? 'Beginner';
    $selectedInterests = $_POST['interests'] ?? [];

    if ($fullName === '' || mb_strlen($fullName) < 2) {
        $errors[] = 'Please enter your full name (at least 2 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirmation password do not match.';
    }
    if (!in_array($skillLevel, ['Beginner', 'Intermediate', 'Advanced'], true)) {
        $skillLevel = 'Beginner';
    }

    $validInterests = array_values(array_intersect($selectedInterests, LEARNING_TRACKS));
    if (empty($validInterests)) {
        $validInterests = ['Python & Django'];
    }

    if (empty($errors)) {
        $pdo = get_db();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with that email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password, role, status, skill_level, interests) VALUES (?, ?, ?, "member", "active", ?, ?)'
            );
            $stmt->execute([$fullName, $email, $hash, $skillLevel, implode(',', $validInterests)]);

            set_flash('success', 'Your account has been created! Please sign in below.');
            redirect('login.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-split">
  <div>
    <div class="row-wrap" style="margin-bottom: 1rem;">
      <img src="assets/images/dg-circle-logo.svg" alt="Django Girls SL" class="avatar-img avatar-md">
      <span style="font-weight: 700; color: var(--muted);"><?= e(APP_NAME) ?></span>
    </div>
    <span class="eyebrow">New Member</span>
    <h1 class="hero-title">Create your<br><span class="accent">account.</span></h1>
    <p class="lead">
      Join the community to access curated Python &amp; Django resources, RSVP for workshops, connect with mentors, and track your learning progress.
    </p>
  </div>

  <div class="glass-card">
    <h2 style="margin: 0 0 1rem; font-size: 1.65rem;">Join the community</h2>

    <?php if ($errors): ?>
      <div class="flash-banner flash-error" style="flex-direction: column; align-items: flex-start; gap: 0.3rem;">
        <?php foreach ($errors as $err): ?>
          <div>&bull; <?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="signup.php" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control" placeholder="e.g. Aminata Sesay" value="<?= e($fullName) ?>" required>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="you@example.com" value="<?= e($email) ?>" required>
      </div>

      <div class="grid-2" style="gap: 0.9rem;">
        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-with-toggle">
            <input type="password" id="password" name="password" class="form-control" placeholder="At least 6 characters" required>
            <button type="button" class="toggle-pw" data-toggle-password="password">Show</button>
          </div>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm Password</label>
          <div class="input-with-toggle">
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
            <button type="button" class="toggle-pw" data-toggle-password="confirm_password">Show</button>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="skill_level">Current Experience Level</label>
        <select id="skill_level" name="skill_level" class="form-control">
          <?php foreach (['Beginner', 'Intermediate', 'Advanced'] as $lvl): ?>
            <option value="<?= e($lvl) ?>" <?= $skillLevel === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label>Learning Interests (Personalizes your Dashboard)</label>
        <div class="checkbox-grid">
          <?php foreach (LEARNING_TRACKS as $track): ?>
            <label class="chip-check">
              <input type="checkbox" name="interests[]" value="<?= e($track) ?>" <?= in_array($track, $selectedInterests, true) ? 'checked' : '' ?>>
              <span><?= e($track) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.4rem;">Create Account &rarr;</button>

      <p style="text-align: center; margin: 1rem 0 0; font-size: 0.9rem; color: var(--muted);">
        Already have an account? <a href="login.php" style="color: var(--blue-deep); font-weight: 700; text-decoration: none;">Log in here</a>
      </p>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
