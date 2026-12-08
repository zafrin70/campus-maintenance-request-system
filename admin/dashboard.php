<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$c = $pdo->query("SELECT COUNT(*) AS total,
        COALESCE(SUM(status = 'Pending'), 0) AS pending,
        COALESCE(SUM(status = 'Assigned'), 0) AS assigned,
        COALESCE(SUM(status = 'Completed'), 0) AS completed
    FROM maintenance_requests")->fetch();

$recent = $pdo->query('SELECT r.*, u.name AS requester_name FROM maintenance_requests r
    JOIN users u ON u.user_id = r.user_id ORDER BY r.created_at DESC, r.request_id DESC LIMIT 6')->fetchAll();

$byCategory = array_fill_keys(CATEGORIES, 0);
foreach ($pdo->query('SELECT category, COUNT(*) AS n FROM maintenance_requests GROUP BY category') as $row) {
    $byCategory[$row['category']] = (int)$row['n'];
}
$byStatus = array_fill_keys(STATUSES, 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS n FROM maintenance_requests GROUP BY status') as $row) {
    $byStatus[$row['status']] = (int)$row['n'];
}

$pageTitle = 'Admin Dashboard';
$layout = 'dashboard';
$active = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="cards">
    <div class="stat-card"><span class="stat-icon blue"><?= icon('list') ?></span><div><strong><?= (int)$c['total'] ?></strong><span>Total Requests</span></div></div>
    <div class="stat-card"><span class="stat-icon amber"><?= icon('clock') ?></span><div><strong><?= (int)$c['pending'] ?></strong><span>Pending Requests</span></div></div>
    <div class="stat-card"><span class="stat-icon violet"><?= icon('assign') ?></span><div><strong><?= (int)$c['assigned'] ?></strong><span>Assigned Requests</span></div></div>
    <div class="stat-card"><span class="stat-icon green"><?= icon('check') ?></span><div><strong><?= (int)$c['completed'] ?></strong><span>Completed Requests</span></div></div>
</div>

<div class="two-col">
    <div class="panel"><div class="panel-head"><h2>Requests by category</h2></div><?= bar_chart($byCategory, 'No requests yet.') ?></div>
    <div class="panel"><div class="panel-head"><h2>Requests by status</h2></div><?= bar_chart($byStatus, 'No requests yet.') ?></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Recent requests</h2><a class="link" href="<?= BASE_URL ?>/admin/all_requests.php">View all</a></div>
    <?php if (!$recent): ?>
        <div class="empty"><?= icon('inbox') ?><h3>No requests yet</h3><p>New maintenance requests from users will appear here.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Request ID</th><th>Requester</th><th>Category</th><th>Location</th><th>Priority</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td data-label="Request ID">#<?= (int)$r['request_id'] ?></td>
                    <td data-label="Requester"><?= e($r['requester_name']) ?></td>
                    <td data-label="Category"><?= category_emoji($r['category']) ?> <?= e($r['category']) ?></td>
                    <td data-label="Location"><?= e($r['building']) ?>, Room <?= e($r['room_number']) ?></td>
                    <td data-label="Priority"><?= priority_badge($r['priority']) ?></td>
                    <td data-label="Status"><?= status_badge($r['status']) ?></td>
                    <td data-label="Date"><?= format_date($r['created_at']) ?></td>
                    <td data-label="Action">
                        <?php if ($r['status'] === 'Pending'): ?>
                            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/assign_technician.php?id=<?= (int)$r['request_id'] ?>">Review &amp; Assign</a>
                        <?php else: ?>
                            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/request_details.php?id=<?= (int)$r['request_id'] ?>">View Details</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
