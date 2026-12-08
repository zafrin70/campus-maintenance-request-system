<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('USER');
$uid = (int)$_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if ($name === '' || mb_strlen($name) < 3 || mb_strlen($name) > 100) $errors['name'] = 'Enter your full name (3 to 100 characters).';
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) $errors['phone'] = 'Enter a valid phone number.';
    if (!$errors) {
        $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE user_id = ?')->execute([$name, $phone, $uid]);
        $_SESSION['name'] = $name;
        set_flash('success', 'Your profile was updated.');
        redirect('user/profile.php');
    }
}

$stmt = $pdo->prepare('SELECT name, email, phone, created_at FROM users WHERE user_id = ?');
$stmt->execute([$uid]);
$u = $stmt->fetch();
if ($errors) { $u['name'] = $_POST['name'] ?? $u['name']; $u['phone'] = $_POST['phone'] ?? $u['phone']; }

$pageTitle = 'Profile';
$layout = 'dashboard';
$active = 'profile';
include __DIR__ . '/../includes/header.php';
?>
<div class="panel form-panel">
    <div class="panel-head"><h2>Your profile</h2></div>
    <form method="post" action="" class="form" data-loading>
        <?= csrf_field() ?>
        <div class="form-group"><label for="email">Email (cannot be changed)</label><input type="email" id="email" value="<?= e($u['email']) ?>" disabled></div>
        <div class="form-grid">
            <div class="form-group"><label for="name">Full name</label><input type="text" id="name" name="name" value="<?= e($u['name']) ?>" maxlength="100" required>
                <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?></div>
            <div class="form-group"><label for="phone">Phone number</label><input type="tel" id="phone" name="phone" value="<?= e($u['phone']) ?>" maxlength="20" required>
                <?php if (isset($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?></div>
        </div>
        <p class="hint">Member since <?= format_date($u['created_at']) ?></p>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Save changes</button></div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
