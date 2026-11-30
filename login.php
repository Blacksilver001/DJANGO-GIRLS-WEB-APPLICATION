<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    redirect('dashboard.php');
}

$pageTitle = 'Login';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email address or password.';
        } elseif ($user['status'] !== 'active') {
            $error = 'Your account is currently suspended. Please contact an administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['full_name'];

            set_flash('success', 'Welcome back, ' . $user['full_name'] . '.');
            redirect($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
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
    <span class="eyebrow">Member Access</span>
    <h1 class="hero-title">Welcome<br><span class="accent">back.</span></h1>
    <p class="lead">
      Enter your registered credentials to access your personalized dashboard, workshop registrations, learning progress, and community forum.
    </p>
  </div>

  <div class="glass-card">
    <div class="row-between" style="margin-bottom: 0.5rem;">
      <span class="eyebrow" style="margin: 0;">Login</span>
      <small style="color: var(--muted); font-weight: 700;">02 / 02</small>
    </div>
    <h2 style="margin: 0 0 1.25rem; font-size: 1.75rem;">Sign in</h2>

    <?php if ($error !== ''): ?>
      <div class="flash-banner flash-error">
        <span class="flash-icon">!</span>
        <span><?= e($error) ?></span>
      </div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="login_email">Email Address</label>
        <input type="email" id="login_email" name="email" class="form-control" placeholder="you@example.com" value="<?= e($email) ?>" required>
      </div>

      <div class="form-group">
        <label for="login_password">Password</label>
        <div class="input-with-toggle">
          <input type="password" id="login_password" name="password" class="form-control" placeholder="Enter your password" required>
          <button type="button" class="toggle-pw" data-toggle-password="login_password">Show</button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 0.4rem;">Log In &rarr;</button>

      <p style="text-align: center; margin: 1rem 0 0; font-size: 0.9rem; color: var(--muted);">
        New to Django Girls SL? <a href="signup.php" style="color: var(--blue-deep); font-weight: 700; text-decoration: none;">Create an account</a>
      </p>
    </form>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
