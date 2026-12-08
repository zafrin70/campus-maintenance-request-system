<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('USER');
$uid = (int)$_SESSION['user_id'];
$id  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// The WHERE clause includes user_id so a user can never open someone else's request
$stmt = $pdo->prepare('SELECT r.*, t.name AS technician_name FROM maintenance_requests r
                       LEFT JOIN users t ON t.user_id = r.technician_id
                       WHERE r.request_id = ? AND r.user_id = ?');
$stmt->execute([$id ?: 0, $uid]);
$r = $stmt->fetch();
if (!$r) {
    set_flash('error', 'That request was not found.');
    redirect('user/my_requests.php');
}
$history = get_history($pdo, (int)$r['request_id']);

$pageTitle = 'Request Details';
$layout = 'dashboard';
$active = 'requests';
include __DIR__ . '/../includes/header.php';
?>
<p><a class="link" href="<?= BASE_URL ?>/user/my_requests.php">&larr; Back to my requests</a></p>
<?php include __DIR__ . '/../includes/request_view.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
