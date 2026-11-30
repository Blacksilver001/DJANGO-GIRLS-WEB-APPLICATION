<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Escapes text for safe HTML output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirects to a relative or local URL and terminates execution.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Stores a one-time flash notification in the session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears the current flash message.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Generates or retrieves the session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Outputs a hidden CSRF form field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifies a submitted CSRF token; exits with 403 on mismatch.
 */
function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), (string) $submitted)) {
        http_response_code(403);
        set_flash('error', 'Security verification failed. Please submit the form again.');
        redirect($_SERVER['HTTP_REFERER'] ?? 'index.php');
    }
}

/**
 * Returns up to two uppercase initials for a user's full name.
 */
function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= strtoupper(mb_substr($part, 0, 1));
    }
    return $initials !== '' ? $initials : 'DG';
}

/**
 * Renders either the uploaded user avatar image or a clean initials circle.
 */
function render_avatar(array $user, string $sizeClass = 'avatar-md'): string
{
    $name = e($user['full_name'] ?? 'Member');
    if (!empty($user['avatar']) && file_exists(BASE_PATH . '/' . $user['avatar'])) {
        return '<img src="' . e($user['avatar']) . '" alt="' . $name . '" class="avatar-img ' . e($sizeClass) . '">';
    }
    return '<span class="avatar-initials ' . e($sizeClass) . '" aria-label="' . $name . '">' . e(user_initials($user['full_name'] ?? 'DG')) . '</span>';
}

/**
 * Parses comma-separated interest tags into an array.
 */
function parse_interests(?string $raw): array
{
    if (!$raw) {
        return [];
    }
    return array_values(array_filter(array_map('trim', explode(',', $raw))));
}

/**
 * Formats a MySQL datetime nicely.
 */
function format_date(string $datetime, string $format = 'd M Y'): string
{
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : $datetime;
}

/**
 * Returns active CSS class when current script matches any given filename.
 */
function nav_active(string ...$pages): string
{
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    return in_array($current, $pages, true) ? 'active' : '';
}
