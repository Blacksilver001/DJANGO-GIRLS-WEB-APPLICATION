<?php
require_once __DIR__ . '/functions.php';

/**
 * Loads the currently authenticated user row from MySQL (or null if guest).
 */
function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    if (empty($_SESSION['user_id'])) {
        $cached = null;
        return null;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
        $cached = null;
        return null;
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $cached = $user;
    return $user;
}

/**
 * Enforces an authenticated user session; redirects guests to login.php.
 */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Please sign in to access that page.');
        redirect('login.php');
    }
    return $user;
}

/**
 * Enforces administrator role access for the Admin Panel.
 */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        set_flash('error', 'Administrator access is required for that section.');
        redirect('dashboard.php');
    }
    return $user;
}
