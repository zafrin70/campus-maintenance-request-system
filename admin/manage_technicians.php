<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $old['name']  = trim($_POST['name'] ?? '');
    $old['email'] = trim($_POST['email'] ?? '');
    $old['phone'] = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($old['name'] === '' || mb_strlen($old['name']) < 3 || mb_strlen($old['name']) > 100) $errors['name'] = 'Enter the full name (3 to 100 characters).';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 100) $errors['email'] = 'Enter a valid email address.';
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) $errors['phone'] = 'Enter a valid phone number.';
    if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';

    if (!$errors) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
        $s->execute([$old['email']]);
        if ($s->fetchColumn() > 0) $errors['email'] = 'This email is already registered.';
    }
    if (!$errors) {
        try {
            // Role is always TECHNICIAN here
            $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'TECHNICIAN')")
                ->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['phone']]);
            set_flash('success', 'Technician account created for ' . $old['name'] . '.');
            redirect('admin/manage_technicians.php');
        } catch (PDOException $ex) {
            $errors['email'] = 'This email is already registered.';
        }
    }
}

$techs = $pdo->query("SELECT u.user_id, u.name, u.email, u.phone, COUNT(r.request_id) AS task_count
    FROM users u LEFT JOIN maintenance_requests r ON r.technician_id = u.user_id
    WHERE u.role = 'TECHNICIAN' GROUP BY u.user_id, u.name, u.email, u.phone ORDER BY u.user_id")->fetchAll();

$pageTitle = 'Manage Technicians';
$layout = 'dashboard';
$active = 'technicians';
include __DIR__ . '/../includes/header.php';
?>
<div class="two-col wide-left">
    <div class="panel">
        <div class="panel-head"><h2>Technicians <span class="muted">(<?= count($techs) ?>)</span></h2></div>
        <?php if (!$techs): ?>
            <div class="empty"><?= icon('users') ?><h3>No technicians yet</h3><p>Create the first technician account using the form.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Technician ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Assigned Tasks</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($techs as $t): ?>
                    <tr>
                        <td data-label="ID">#<?= (int)$t['user_id'] ?></td>
                        <td data-label="Name"><?= e($t['name']) ?></td>
                        <td data-label="Email"><?= e($t['email']) ?></td>
                        <td data-label="Phone"><?= e($t['phone']) ?></td>
                        <td data-label="Tasks"><?= (int)$t['task_count'] ?></td>
                        <td data-label="Action"><a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/all_requests.php?technician=<?= (int)$t['user_id'] ?>">View Tasks</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Create technician account</h2></div>
        <form method="post" action="" class="form" data-loading>
            <?= csrf_field() ?>
            <div class="form-group"><label for="name">Full name</label><input type="text" id="name" name="name" value="<?= e($old['name']) ?>" maxlength="100" required>
                <?php if (isset($errors['name'])): ?><span class="field-error"><?= e($errors['name']) ?></span><?php endif; ?></div>
            <div class="form-group"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($old['email']) ?>" maxlength="100" required>
                <?php if (isset($errors['email'])): ?><span class="field-error"><?= e($errors['email']) ?></span><?php endif; ?></div>
            <div class="form-group"><label for="phone">Phone</label><input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="20" required>
                <?php if (isset($errors['phone'])): ?><span class="field-error"><?= e($errors['phone']) ?></span><?php endif; ?></div>
            <div class="form-group"><label for="password">Temporary password</label><input type="password" id="password" name="password" minlength="8" required>
                <span class="hint">At least 8 characters. Share it with the technician securely.</span>
                <?php if (isset($errors['password'])): ?><span class="field-error"><?= e($errors['password']) ?></span><?php endif; ?></div>
            <button type="submit" class="btn btn-primary btn-block">Create technician</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
