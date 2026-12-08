<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$byStatus = array_fill_keys(STATUSES, 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS n FROM maintenance_requests GROUP BY status') as $row) $byStatus[$row['status']] = (int)$row['n'];
$total = array_sum($byStatus);

$byCategory = array_fill_keys(CATEGORIES, 0);
foreach ($pdo->query('SELECT category, COUNT(*) AS n FROM maintenance_requests GROUP BY category') as $row) $byCategory[$row['category']] = (int)$row['n'];

$byPriority = array_fill_keys(PRIORITIES, 0);
foreach ($pdo->query('SELECT priority, COUNT(*) AS n FROM maintenance_requests GROUP BY priority') as $row) $byPriority[$row['priority']] = (int)$row['n'];

$techRows = $pdo->query("SELECT u.user_id, u.name,
        COUNT(r.request_id) AS total,
        COALESCE(SUM(r.status = 'Assigned'), 0) AS assigned,
        COALESCE(SUM(r.status = 'In Progress'), 0) AS in_progress,
        COALESCE(SUM(r.status = 'Completed'), 0) AS completed
    FROM users u LEFT JOIN maintenance_requests r ON r.technician_id = u.user_id
    WHERE u.role = 'TECHNICIAN' GROUP BY u.user_id, u.name ORDER BY total DESC, u.name")->fetchAll();
$techChart = [];
foreach ($techRows as $t) $techChart[$t['name']] = (int)$t['total'];

$pageTitle = 'Reports';
$layout = 'dashboard';
$active = 'reports';
include __DIR__ . '/../includes/header.php';
?>
<div class="cards cards-5">
    <div class="stat-card"><span class="stat-icon blue"><?= icon('list') ?></span><div><strong><?= $total ?></strong><span>Total Requests</span></div></div>
    <div class="stat-card"><span class="stat-icon amber"><?= icon('clock') ?></span><div><strong><?= $byStatus['Pending'] ?></strong><span>Pending</span></div></div>
    <div class="stat-card"><span class="stat-icon violet"><?= icon('assign') ?></span><div><strong><?= $byStatus['Assigned'] ?></strong><span>Assigned</span></div></div>
    <div class="stat-card"><span class="stat-icon sky"><?= icon('wrench') ?></span><div><strong><?= $byStatus['In Progress'] ?></strong><span>In Progress</span></div></div>
    <div class="stat-card"><span class="stat-icon green"><?= icon('check') ?></span><div><strong><?= $byStatus['Completed'] ?></strong><span>Completed</span></div></div>
</div>

<div class="two-col">
    <div class="panel"><div class="panel-head"><h2>Requests by category</h2></div><?= bar_chart($byCategory, 'No requests yet.') ?></div>
    <div class="panel"><div class="panel-head"><h2>Requests by status</h2></div><?= bar_chart($byStatus, 'No requests yet.') ?></div>
</div>
<div class="two-col">
    <div class="panel"><div class="panel-head"><h2>Requests by priority</h2></div><?= bar_chart($byPriority, 'No requests yet.') ?></div>
    <div class="panel"><div class="panel-head"><h2>Tasks per technician</h2></div><?= bar_chart($techChart, 'No tasks have been assigned yet.') ?></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Technician workload</h2></div>
    <?php if (!$techRows): ?>
        <div class="empty"><?= icon('users') ?><h3>No technicians yet</h3><p>Create technician accounts under Manage Technicians.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Technician</th><th>Total Assigned</th><th>Assigned</th><th>In Progress</th><th>Completed</th></tr></thead>
            <tbody>
            <?php foreach ($techRows as $t): ?>
                <tr>
                    <td data-label="Technician"><?= e($t['name']) ?></td>
                    <td data-label="Total"><?= (int)$t['total'] ?></td>
                    <td data-label="Assigned"><?= (int)$t['assigned'] ?></td>
                    <td data-label="In Progress"><?= (int)$t['in_progress'] ?></td>
                    <td data-label="Completed"><?= (int)$t['completed'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
