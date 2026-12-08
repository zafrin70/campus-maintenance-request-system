<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) redirect(role_home($_SESSION['role']));

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['name']  = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['phone'] = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($old['name'] === '' || mb_strlen($old['name']) < 3 || mb_strlen($old['name']) > 100) {
        $errors['name'] = 'Enter your full name (3 to 100 characters).';
    }
    if ($old['email'] === '' || mb_strlen($old['email']) > 100 || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) {
        $errors['phone'] = 'Enter a valid phone number (7 to 20 digits; + - ( ) and spaces allowed).';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetchColumn() > 0) {
            $errors['email'] = 'This email is already registered. Try logging in instead.';
        }
    }

    if (!$errors) {
        // Role is always USER here. Public users can never choose ADMIN or TECHNICIAN.
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'USER')");
        try {
            $stmt->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['phone']]);
            set_flash('success', 'Registration successful! You can now log in.');
            redirect('login.php');
        } catch (PDOException $ex) {
            $errors['email'] = 'This email is already registered. Try logging in instead.';
        }
    }
}

$pageTitle = 'Create account';
$layout = 'public';
include __DIR__ . '/includes/header.php';
?>
<section class="auth-wrap">
    <div class="auth-card auth-card-wide">
        <h2>Create your account</h2>
        <p class="muted">For students, teachers and university staff.</p>
        <form method="post" action="" class="form" id="registerForm" data-loading>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="name">Full name</label>
                    <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" maxlength="100" required>
                    <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" maxlength="100" required>
                    <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="phone">Phone number</label>
                    <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="20" required>
                    <?php if (isset($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?>
                </div>
                <div class="form-group"></div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" minlength="8" required>
                    <span class="hint">At least 8 characters.</span>
                    <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                    <?php if (isset($errors['confirm_password'])): ?><span class="field-error"><?= e($errors['confirm_password']) ?></span><?php endif; ?>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create account</button>
        </form>
        <p class="auth-alt">Already registered? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
