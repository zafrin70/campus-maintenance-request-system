<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('TECHNICIAN');
$tid = (int)$_SESSION['user_id'];

// Only this technician's own tasks are counted
$stmt = $pdo->prepare("SELECT COUNT(*) AS total,
        COALESCE(SUM(status = 'Assigned'), 0) AS pending,
        COALESCE(SUM(status = 'In Progress'), 0) AS in_progress,
        COALESCE(SUM(status = 'Completed'), 0) AS completed
    FROM maintenance_requests WHERE technician_id = ?");
$stmt->execute([$tid]);
$c = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM maintenance_requests WHERE technician_id = ? AND status IN ('Assigned','In Progress')
    ORDER BY FIELD(priority, 'High', 'Medium', 'Low'), created_at ASC, request_id ASC LIMIT 8");
$stmt->execute([$tid]);
$tasks = $stmt->fetchAll();

$pageTitle = 'Technician Dashboard';
$layout = 'dashboard';
$active = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="cards">
    <div class="stat-card"><span class="stat-icon blue"><?= icon('list') ?></span><div><strong><?= (int)$c['total'] ?></strong><span>Total Assigned Tasks</span></div></div>
    <div class="stat-card"><span class="stat-icon amber"><?= icon('clock') ?></span><div><strong><?= (int)$c['pending'] ?></strong><span>Pending Tasks (not started)</span></div></div>
    <div class="stat-card"><span class="stat-icon violet"><?= icon('wrench') ?></span><div><strong><?= (int)$c['in_progress'] ?></strong><span>In Progress Tasks</span></div></div>
    <div class="stat-card"><span class="stat-icon green"><?= icon('check') ?></span><div><strong><?= (int)$c['completed'] ?></strong><span>Completed Tasks</span></div></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Tasks that need your attention</h2><a class="link" href="<?= BASE_URL ?>/technician/assigned_tasks.php">View all tasks</a></div>
    <?php if (!$tasks): ?>
        <div class="empty"><?= icon('check') ?><h3>No open tasks</h3><p>New tasks assigned to you by the administrator will appear here.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Request ID</th><th>Category</th><th>Location</th><th>Priority</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($tasks as $t): ?>
                <tr>
                    <td data-label="Request ID">#<?= (int)$t['request_id'] ?></td>
                    <td data-label="Category"><?= category_emoji($t['category']) ?> <?= e($t['category']) ?></td>
                    <td data-label="Location"><?= e($t['building']) ?>, Room <?= e($t['room_number']) ?></td>
                    <td data-label="Priority"><?= priority_badge($t['priority']) ?></td>
                    <td data-label="Status"><?= status_badge($t['status']) ?></td>
                    <td data-label="Action"><a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/technician/update_status.php?id=<?= (int)$t['request_id'] ?>">Open task</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
