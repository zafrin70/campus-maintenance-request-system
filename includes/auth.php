<?php
// Login / role checks. Every protected page calls require_role().
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['role']);
}

function role_home(string $role): string
{
    $map = ['USER' => 'user/dashboard.php', 'ADMIN' => 'admin/dashboard.php', 'TECHNICIAN' => 'technician/dashboard.php'];
    return $map[$role] ?? 'login.php';
}

/** Only allow the given role. Everyone else is sent away. Checked on the server for every request. */
function require_role(string $role): void
{
    global $pdo;
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect($role === 'USER' ? 'login.php' : 'admin_login.php');
    }
    if ($_SESSION['role'] !== $role) {
        set_flash('error', 'You do not have permission to open that page.');
        redirect(role_home($_SESSION['role']));
    }
    // Make sure the account still exists and still has the same role
    $stmt = $pdo->prepare('SELECT role FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row || $row['role'] !== $role) {
        $_SESSION = [];
        session_regenerate_id(true);
        set_flash('error', 'Your session is no longer valid. Please log in again.');
        redirect('login.php');
    }
}

/** Stop the request if the CSRF token is wrong (used on every POST). */
function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(400);
        exit('Invalid or expired form. Please go back, refresh the page, and try again.');
    }
}
