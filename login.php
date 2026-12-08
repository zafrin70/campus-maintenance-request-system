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
            if ($user['role'] !== 'USER') {
                $error = 'This login is for students and staff only. Administrators and technicians must use the Admin Login page.';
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

$pageTitle = 'Student Login';
$layout = 'public';
include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap">
    <div class="auth-card">
        <h2>Student / Staff login</h2>
        <p class="muted">Log in to submit or track your maintenance requests.</p>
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
        <p class="auth-alt">New here? <a href="<?= BASE_URL ?>/register.php">Create an account</a></p>
        <p class="auth-alt">Administrator or technician? <a href="<?= BASE_URL ?>/admin_login.php">Admin Login</a></p>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>