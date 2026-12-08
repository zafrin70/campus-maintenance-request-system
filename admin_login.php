<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) redirect(role_home($_SESSION['role']));

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id, name, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['role'] === 'USER') {
                $error = 'This login is for administrators and technicians only. Students and staff must use the Student Login page.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['user_id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['role']    = $user['role'];
                redirect(role_home($user['role']));
            }
        } else {
            $error = 'Incorrect email or password. Please try again.';
        }
    }
}

$pageTitle = 'Admin Login';
$layout = 'public';
include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap">
    <div class="auth-card">
        <h2>Admin / Technician login</h2>
        <p class="muted">For maintenance department staff only. Accounts are created by the administrator.</p>
        <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="" class="form" data-loading>
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>
        <p class="auth-alt">Student or university staff? <a href="<?= BASE_URL ?>/login.php">Student Login</a></p>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>