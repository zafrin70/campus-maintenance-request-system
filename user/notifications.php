<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('USER');
$uid = (int)$_SESSION['user_id'];

// Remember what was already seen before this visit, then mark everything as seen
$cookieName = 'cmrs_notif_seen_' . $uid;
$lastSeen = $_COOKIE[$cookieName] ?? '1970-01-01 00:00:00';
$now = date('Y-m-d H:i:s');
setcookie($cookieName, $now, ['expires' => time() + 31536000, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
$_COOKIE[$cookieName] = $now;   // so the sidebar badge on this page shows 0

// Notifications are built from request_history (skip the first "Pending" record)
$stmt = $pdo->prepare('SELECT h.*, r.category, t.name AS technician_name, u.name AS updater_name
    FROM request_history h
    JOIN maintenance_requests r ON r.request_id = h.request_id
    LEFT JOIN users t ON t.user_id = r.technician_id
    JOIN users u ON u.user_id = h.updated_by
    WHERE r.user_id = ? AND h.old_status IS NOT NULL
    ORDER BY h.updated_at DESC, h.history_id DESC LIMIT 100');
$stmt->execute([$uid]);
$items = $stmt->fetchAll();

function notification_text(array $n): string
{
    $id = '#' . $n['request_id'] . ' (' . $n['category'] . ')';
    switch ($n['new_status']) {
        case 'Assigned':    return "A technician" . ($n['technician_name'] ? ' (' . $n['technician_name'] . ')' : '') . " was assigned to your request $id.";
        case 'In Progress': return "Work has started on your request $id.";
        case 'Completed':   return "Your request $id has been completed.";
        case 'Rejected':    return "Your request $id was rejected.";
        default:            return "Your request $id is now " . $n['new_status'] . '.';
    }
}

$pageTitle = 'Notifications';
$layout = 'dashboard';
$active = 'notifications';
include __DIR__ . '/../includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h2>Updates on your requests</h2></div>
    <?php if (!$items): ?>
        <div class="empty"><?= icon('bell') ?><h3>No notifications yet</h3><p>You will be notified here when a technician is assigned or the status of a request changes.</p></div>
    <?php else: ?>
        <ul class="notif-list">
            <?php foreach ($items as $n): $isNew = $n['updated_at'] > $lastSeen; ?>
                <li class="<?= $isNew ? 'is-new' : '' ?>">
                    <div class="notif-main">
                        <p><?= e(notification_text($n)) ?> <?= $isNew ? '<span class="new-tag">New</span>' : '' ?></p>
                        <?php if (!empty($n['remarks'])): ?><p class="notif-remarks">Remark: <?= e($n['remarks']) ?></p><?php endif; ?>
                        <small><?= format_date($n['updated_at'], true) ?></small>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/user/request_details.php?id=<?= (int)$n['request_id'] ?>">View</a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
