<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('TECHNICIAN');
$tid = (int)$_SESSION['user_id'];

$tabs = ['All', 'Assigned', 'In Progress', 'Completed'];
$filter = $_GET['status'] ?? 'All';
if (!in_array($filter, $tabs, true)) $filter = 'All';

$sql = 'SELECT * FROM maintenance_requests WHERE technician_id = ?';
$params = [$tid];
if ($filter !== 'All') { $sql .= ' AND status = ?'; $params[] = $filter; }
$sql .= ' ORDER BY FIELD(status, \'In Progress\', \'Assigned\', \'Completed\'), FIELD(priority, \'High\', \'Medium\', \'Low\'), created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$pageTitle = 'My Assigned Tasks';
$layout = 'dashboard';
$active = 'tasks';
include __DIR__ . '/../includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h2>My tasks <span class="muted">(<?= count($tasks) ?>)</span></h2></div>
    <div class="filter-tabs">
        <?php foreach ($tabs as $s): ?>
            <a href="?status=<?= urlencode($s) ?>" class="<?= $filter === $s ? 'active' : '' ?>"><?= e($s) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (!$tasks): ?>
        <div class="empty"><?= icon('inbox') ?><h3>No tasks here</h3><p><?= $filter === 'All' ? 'You have no assigned tasks yet.' : 'You have no ' . e($filter) . ' tasks.' ?></p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Request ID</th><th>Category</th><th>Building</th><th>Room Number</th><th>Priority</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($tasks as $t): ?>
                <tr>
                    <td data-label="Request ID">#<?= (int)$t['request_id'] ?></td>
                    <td data-label="Category"><?= category_emoji($t['category']) ?> <?= e($t['category']) ?></td>
                    <td data-label="Building"><?= e($t['building']) ?></td>
                    <td data-label="Room"><?= e($t['room_number']) ?></td>
                    <td data-label="Priority"><?= priority_badge($t['priority']) ?></td>
                    <td data-label="Status"><?= status_badge($t['status']) ?></td>
                    <td data-label="Action"><a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/technician/update_status.php?id=<?= (int)$t['request_id'] ?>">View Details</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
