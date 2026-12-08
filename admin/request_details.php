<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$stmt = $pdo->prepare('SELECT r.*, u.name AS requester_name, u.phone AS requester_phone, t.name AS technician_name
                       FROM maintenance_requests r
                       JOIN users u ON u.user_id = r.user_id
                       LEFT JOIN users t ON t.user_id = r.technician_id
                       WHERE r.request_id = ?');
$stmt->execute([$id ?: 0]);
$r = $stmt->fetch();
if (!$r) {
    set_flash('error', 'That request was not found.');
    redirect('admin/all_requests.php');
}
$history = get_history($pdo, (int)$r['request_id']);

$pageTitle = 'Request Details';
$layout = 'dashboard';
$active = 'requests';
include __DIR__ . '/../includes/header.php';
?>
<p class="inline-actions">
    <a class="link" href="<?= BASE_URL ?>/admin/all_requests.php">&larr; Back to all requests</a>
    <?php if ($r['status'] === 'Pending'): ?>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/assign_technician.php?id=<?= (int)$r['request_id'] ?>">Review &amp; Assign</a>
    <?php endif; ?>
</p>
<?php include __DIR__ . '/../includes/request_view.php'; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
