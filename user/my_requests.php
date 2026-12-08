<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('USER');
$uid = (int)$_SESSION['user_id'];

$filter = $_GET['status'] ?? 'All';
if ($filter !== 'All' && !in_array($filter, STATUSES, true)) $filter = 'All';

$sql = 'SELECT * FROM maintenance_requests WHERE user_id = ?';
$params = [$uid];
if ($filter !== 'All') { $sql .= ' AND status = ?'; $params[] = $filter; }
$sql .= ' ORDER BY created_at DESC, request_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$pageTitle = 'My Requests';
$layout = 'dashboard';
$active = 'requests';
include __DIR__ . '/../includes/header.php';
?>
<div class="panel">
    <div class="panel-head">
        <h2>All my requests</h2>
        <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/user/submit_request.php"><?= icon('plus') ?> New request</a>
    </div>
    <div class="filter-tabs">
        <?php foreach (array_merge(['All'], STATUSES) as $s): ?>
            <a href="?status=<?= urlencode($s) ?>" class="<?= $filter === $s ? 'active' : '' ?>"><?= e($s) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (!$requests): ?>
        <div class="empty"><?= icon('inbox') ?><h3>No requests found</h3>
            <p><?= $filter === 'All' ? 'You have not submitted any requests yet.' : 'You have no ' . e($filter) . ' requests.' ?></p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Request ID</th><th>Category</th><th>Building</th><th>Room Number</th><th>Priority</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td data-label="Request ID">#<?= (int)$r['request_id'] ?></td>
                    <td data-label="Category"><?= category_emoji($r['category']) ?> <?= e($r['category']) ?></td>
                    <td data-label="Building"><?= e($r['building']) ?></td>
                    <td data-label="Room"><?= e($r['room_number']) ?></td>
                    <td data-label="Priority"><?= priority_badge($r['priority']) ?></td>
                    <td data-label="Status"><?= status_badge($r['status']) ?></td>
                    <td data-label="Date"><?= format_date($r['created_at']) ?></td>
                    <td data-label="Action"><a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/user/request_details.php?id=<?= (int)$r['request_id'] ?>">View Details</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
