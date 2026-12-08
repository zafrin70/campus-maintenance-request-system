<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('USER');
$uid = (int)$_SESSION['user_id'];

// Summary counts (only this user's requests)
$stmt = $pdo->prepare("SELECT COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Completed') AS completed
    FROM maintenance_requests WHERE user_id = ?");
$stmt->execute([$uid]);
$c = $stmt->fetch();

$stmt = $pdo->prepare('SELECT * FROM maintenance_requests WHERE user_id = ? ORDER BY created_at DESC, request_id DESC LIMIT 5');
$stmt->execute([$uid]);
$recent = $stmt->fetchAll();

// Latest updates (notifications preview)
$stmt = $pdo->prepare('SELECT h.request_id, h.new_status, h.updated_at FROM request_history h
    JOIN maintenance_requests r ON r.request_id = h.request_id
    WHERE r.user_id = ? AND h.old_status IS NOT NULL ORDER BY h.updated_at DESC, h.history_id DESC LIMIT 3');
$stmt->execute([$uid]);
$updates = $stmt->fetchAll();

$pageTitle = 'Dashboard';
$layout = 'dashboard';
$active = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="cards">
    <div class="stat-card"><span class="stat-icon blue"><?= icon('list') ?></span><div><strong><?= (int)$c['total'] ?></strong><span>Total Requests</span></div></div>
    <div class="stat-card"><span class="stat-icon amber"><?= icon('clock') ?></span><div><strong><?= (int)$c['pending'] ?></strong><span>Pending Requests</span></div></div>
    <div class="stat-card"><span class="stat-icon violet"><?= icon('wrench') ?></span><div><strong><?= (int)$c['in_progress'] ?></strong><span>In Progress</span></div></div>
    <div class="stat-card"><span class="stat-icon green"><?= icon('check') ?></span><div><strong><?= (int)$c['completed'] ?></strong><span>Completed Requests</span></div></div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Recent maintenance requests</h2>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/submit_request.php"><?= icon('plus') ?> New request</a>
    </div>
    <?php if (!$recent): ?>
        <div class="empty"><?= icon('inbox') ?><h3>No requests yet</h3><p>When something needs fixing, report it and it will show up here.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/user/submit_request.php">Submit your first request</a></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Request ID</th><th>Category</th><th>Location</th><th>Submitted</th><th>Priority</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td data-label="Request ID">#<?= (int)$r['request_id'] ?></td>
                    <td data-label="Category"><?= category_emoji($r['category']) ?> <?= e($r['category']) ?></td>
                    <td data-label="Location"><?= e($r['building']) ?>, Room <?= e($r['room_number']) ?></td>
                    <td data-label="Submitted"><?= format_date($r['created_at']) ?></td>
                    <td data-label="Priority"><?= priority_badge($r['priority']) ?></td>
                    <td data-label="Status"><?= status_badge($r['status']) ?></td>
                    <td data-label="Action"><a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/user/request_details.php?id=<?= (int)$r['request_id'] ?>">View Details</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head"><h2>Latest updates</h2><a class="link" href="<?= BASE_URL ?>/user/notifications.php">See all</a></div>
    <?php if (!$updates): ?>
        <p class="muted">No updates yet. You will see a message here when your request is assigned or its status changes.</p>
    <?php else: ?>
        <ul class="update-list">
            <?php foreach ($updates as $u): ?>
                <li><?= status_badge($u['new_status']) ?> <span>Request #<?= (int)$u['request_id'] ?> is now <strong><?= e($u['new_status']) ?></strong></span><time><?= format_date($u['updated_at'], true) ?></time></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
