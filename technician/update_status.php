<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('TECHNICIAN');
$tid = (int)$_SESSION['user_id'];

// The only allowed status changes for a technician
$transitions = ['Assigned' => 'In Progress', 'In Progress' => 'Completed'];

/* ---------------- Handle the status change ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT) ?: 0;
    $newStatus = $_POST['new_status'] ?? '';
    $remarks   = trim($_POST['remarks'] ?? '');
    $back      = 'technician/update_status.php?id=' . $requestId;

    if (mb_strlen($remarks) > 1000) {
        set_flash('error', 'Remarks are too long (maximum 1000 characters).');
        redirect($back);
    }

    // Load the task, but only if it belongs to this technician
    $stmt = $pdo->prepare('SELECT status FROM maintenance_requests WHERE request_id = ? AND technician_id = ?');
    $stmt->execute([$requestId, $tid]);
    $current = $stmt->fetchColumn();
    if ($current === false) {
        set_flash('error', 'That task was not found.');
        redirect('technician/assigned_tasks.php');
    }
    // Validate the transition on the server
    if (!isset($transitions[$current]) || $transitions[$current] !== $newStatus) {
        set_flash('error', 'That status change is not allowed.');
        redirect($back);
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE maintenance_requests SET status = ? WHERE request_id = ? AND technician_id = ? AND status = ?');
        $stmt->execute([$newStatus, $requestId, $tid, $current]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            set_flash('error', 'The task changed in the meantime. Please check its status and try again.');
            redirect($back);
        }
        add_history($pdo, $requestId, $tid, $current, $newStatus, $remarks);
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', 'Could not update the task. Please try again.');
        redirect($back);
    }
    set_flash('success', "Request #$requestId is now $newStatus.");
    redirect($back);
}

/* ---------------- Show the task ---------------- */
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare('SELECT r.*, u.name AS requester_name, u.phone AS requester_phone, t.name AS technician_name
                       FROM maintenance_requests r
                       JOIN users u ON u.user_id = r.user_id
                       LEFT JOIN users t ON t.user_id = r.technician_id
                       WHERE r.request_id = ? AND r.technician_id = ?');
$stmt->execute([$id ?: 0, $tid]);
$r = $stmt->fetch();
if (!$r) {
    set_flash('error', 'That task was not found.');
    redirect('technician/assigned_tasks.php');
}
$history = get_history($pdo, (int)$r['request_id']);
$next = $transitions[$r['status']] ?? null;

$pageTitle = 'Update Task Status';
$layout = 'dashboard';
$active = 'tasks';
include __DIR__ . '/../includes/header.php';
?>
<p><a class="link" href="<?= BASE_URL ?>/technician/assigned_tasks.php">&larr; Back to my tasks</a></p>
<?php include __DIR__ . '/../includes/request_view.php'; ?>

<div class="panel form-panel">
    <div class="panel-head"><h2>Update status</h2></div>
    <?php if ($next): ?>
        <p>Current status: <?= status_badge($r['status']) ?> &nbsp;Next step: <?= status_badge($next) ?></p>
        <form method="post" action="" class="form" data-loading data-confirm="Change the status to <?= e($next) ?>?">
            <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
            <input type="hidden" name="new_status" value="<?= e($next) ?>">
            <div class="form-group">
                <label for="remarks">Remarks (optional)</label>
                <textarea id="remarks" name="remarks" rows="3" maxlength="1000" placeholder="e.g. Replaced the tube light and tested it."></textarea>
            </div>
            <button type="submit" class="btn btn-primary">
                <?= $next === 'In Progress' ? 'Start work (mark In Progress)' : 'Mark as Completed' ?>
            </button>
        </form>
    <?php else: ?>
        <div class="alert alert-success">This task is <?= e($r['status']) ?>. No further changes are needed.</div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
