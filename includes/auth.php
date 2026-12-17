<?php
// Auth helpers: session bootstrap, login/logout, role checks.
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Gets the logged-in user from the session.
function current_user(): ?array {
    $user = $_SESSION['user'] ?? null;
    if ($user && isset($user['id'], $user['email']) && strpos((string)$user['id'], 'USER-') !== 0) {
        try {
            $stmt = db()->prepare('SELECT id, email, full_name, role, profile_pic FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $user['email']]);
            if ($row = $stmt->fetch()) {
                $_SESSION['user'] = [
                    'id'          => (string)$row['id'],
                    'email'       => $row['email'],
                    'full_name'   => $row['full_name'],
                    'role'        => $row['role'],
                    'profile_pic' => $row['profile_pic'] ?? null,
                ];
                return $_SESSION['user'];
            }
        } catch (Throwable $e) {
            // Fall back to existing session data if DB lookup fails.
        }
    }
    return $user;
}
// Checks whether a user is logged in.
function is_logged_in(): bool   { return current_user() !== null; }
// Checks whether the logged-in user is an admin.
function is_admin(): bool       { return (current_user()['role'] ?? '') === 'admin'; }

// Saves a user's login details in the session.
function login_user(array $row): void {
    session_regenerate_id(true);           // prevent session fixation
    $_SESSION['user'] = [
        'id'          => (string)$row['id'],
        'email'       => $row['email'],
        'full_name'   => $row['full_name'],
        'role'        => $row['role'],
        'profile_pic' => $row['profile_pic'] ?? null,
    ];
    log_activity('login', 'User #' . $row['id'] . ' (' . $row['email'] . ')');
}

// Clears the current user session.
function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Requires a signed-in user.
function require_login(): void {
    if (!is_logged_in()) { flash('error', 'Please sign in first.'); redirect('pages/login.php'); }
}
// Requires an administrator account.
function require_admin(): void {
    require_login();
    if (!is_admin()) { 
        flash('error', 'Access denied. Administrators only.');
        redirect('pages/home.php'); 
    }
}
// Redirects logged-in users away from guest pages.
function require_guest(): void {
    if (is_logged_in()) redirect('pages/home.php');
}