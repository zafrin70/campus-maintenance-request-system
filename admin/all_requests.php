<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');

$status   = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';
$q        = trim($_GET['q'] ?? '');
$techId   = filter_input(INPUT_GET, 'technician', FILTER_VALIDATE_INT) ?: 0;
if (!in_array($status, STATUSES, true)) $status = '';
if (!in_array($category, CATEGORIES, true)) $category = '';

$sql = 'SELECT r.*, u.name AS requester_name, t.name AS technician_name
        FROM maintenance_requests r
        JOIN users u ON u.user_id = r.user_id
        LEFT JOIN users t ON t.user_id = r.technician_id
        WHERE 1=1';
$params = [];
if ($status !== '')   { $sql .= ' AND r.status = ?';   $params[] = $status; }
if ($category !== '') { $sql .= ' AND r.category = ?'; $params[] = $category; }
if ($techId > 0)      { $sql .= ' AND r.technician_id = ?'; $params[] = $techId; }
if ($q !== '') {
    $sql .= ' AND (CAST(r.request_id AS CHAR) LIKE ? OR u.name LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like;
}
$sql .= ' ORDER BY r.created_at DESC, r.request_id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

$techName = '';
if ($techId > 0) {
    $s = $pdo->prepare("SELECT name FROM users WHERE user_id = ? AND role = 'TECHNICIAN'");
    $s->execute([$techId]);
    $techName = (string)$s->fetchColumn();
}

$pageTitle = 'All Requests';
$layout = 'dashboard';
$active = 'requests';
include __DIR__ . '/../includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h2>All maintenance requests <span class="muted">(<?= count($requests) ?>)</span></h2></div>
    <form method="get" action="" class="filter-bar">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search by request ID or requester name">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (STATUSES as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <select name="category">
            <option value="">All categories</option>
            <?php foreach (CATEGORIES as $cat): ?><option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?>
        </select>
        <?php if ($techId > 0): ?><input type="hidden" name="technician" value="<?= $techId ?>"><?php endif; ?>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/all_requests.php">Reset</a>
    </form>
    <?php if ($techId > 0 && $techName !== ''): ?>
        <p class="filter-note">Showing tasks assigned to <strong><?= e($techName) ?></strong>.</p>
    <?php endif; ?>

    <?php if (!$requests): ?>
        <div class="empty"><?= icon('inbox') ?><h3>No requests match</h3><p>Try a different search or clear the filters.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Request ID</th><th>Requester Name</th><th>Category</th><th>Building</th><th>Room Number</th><th>Priority</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td data-label="Request ID">#<?= (int)$r['request_id'] ?></td>
                    <td data-label="Requester"><?= e($r['requester_name']) ?></td>
                    <td data-label="Category"><?= category_emoji($r['category']) ?> <?= e($r['category']) ?></td>
                    <td data-label="Building"><?= e($r['building']) ?></td>
                    <td data-label="Room"><?= e($r['room_number']) ?></td>
                    <td data-label="Priority"><?= priority_badge($r['priority']) ?></td>
                    <td data-label="Status"><?= status_badge($r['status']) ?></td>
                    <td data-label="Date"><?= format_date($r['created_at']) ?></td>
                    <td data-label="Action" class="actions">
                        <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/admin/request_details.php?id=<?= (int)$r['request_id'] ?>">View Details</a>
                        <?php if ($r['status'] === 'Pending'): ?>
                            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/admin/assign_technician.php?id=<?= (int)$r['request_id'] ?>">Assign</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
