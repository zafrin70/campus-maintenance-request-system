<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('USER');
$uid = (int)$_SESSION['user_id'];

$errors = [];
$old = ['category' => '', 'building' => '', 'room_number' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');

    if (!in_array($old['category'], CATEGORIES, true)) $errors['category'] = 'Please choose a category.';
    if ($old['building'] === '' || mb_strlen($old['building']) > 100) $errors['building'] = 'Enter the building name (up to 100 characters).';
    if ($old['room_number'] === '' || mb_strlen($old['room_number']) > 30) $errors['room_number'] = 'Enter the room number (up to 30 characters).';
    $len = mb_strlen($old['description']);
    if ($len < 10) $errors['description'] = 'Please describe the problem in at least 10 characters.';
    elseif ($len > 2000) $errors['description'] = 'The description is too long (maximum 2000 characters).';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            // Status = Pending and priority = Medium are set here automatically
            $stmt = $pdo->prepare("INSERT INTO maintenance_requests (user_id, category, description, building, room_number, priority, status)
                                   VALUES (?, ?, ?, ?, ?, 'Medium', 'Pending')");
            $stmt->execute([$uid, $old['category'], $old['description'], $old['building'], $old['room_number']]);
            $newId = (int)$pdo->lastInsertId();
            add_history($pdo, $newId, $uid, null, 'Pending', 'Request submitted');
            $pdo->commit();
            set_flash('success', "Your request #$newId was submitted successfully. We will assign a technician soon.");
            redirect('user/request_details.php?id=' . $newId);
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['general'] = 'Something went wrong while saving your request. Please try again.';
        }
    }
}

$pageTitle = 'Submit Request';
$layout = 'dashboard';
$active = 'submit';
include __DIR__ . '/../includes/header.php';
?>
<div class="panel form-panel">
    <div class="panel-head"><h2>Report a maintenance problem</h2></div>
    <?php if (isset($errors['general'])): ?><div class="alert alert-error"><?= e($errors['general']) ?></div><?php endif; ?>
    <form method="post" action="" class="form" data-loading>
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="category">Maintenance category</label>
            <select id="category" name="category" required>
                <option value="">Choose a category</option>
                <?php foreach (CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?><span class="field-error"><?= e($errors['category']) ?></span><?php endif; ?>
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label for="building">Building name</label>
                <input type="text" id="building" name="building" maxlength="100" value="<?= e($old['building']) ?>" placeholder="e.g. Science Building" required>
                <?php if (isset($errors['building'])): ?><span class="field-error"><?= e($errors['building']) ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="room_number">Room number</label>
                <input type="text" id="room_number" name="room_number" maxlength="30" value="<?= e($old['room_number']) ?>" placeholder="e.g. 304" required>
                <?php if (isset($errors['room_number'])): ?><span class="field-error"><?= e($errors['room_number']) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="form-group">
            <label for="description">Problem description</label>
            <textarea id="description" name="description" rows="6" maxlength="2000" data-counter="#descCounter" placeholder="What is wrong? Include anything that helps the technician, like which light or which tap." required><?= e($old['description']) ?></textarea>
            <span class="hint"><span id="descCounter">0</span> / 2000 characters</span>
            <?php if (isset($errors['description'])): ?><span class="field-error"><?= e($errors['description']) ?></span><?php endif; ?>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Submit request</button>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/user/dashboard.php">Cancel</a>
        </div>
    </form>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
