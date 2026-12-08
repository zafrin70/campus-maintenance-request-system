<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('ADMIN');
$adminId = (int)$_SESSION['user_id'];

/* ---------------- Handle form submissions ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action    = $_POST['action'] ?? '';
    $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT) ?: 0;
    $back      = 'admin/assign_technician.php?id=' . $requestId;

    if ($action === 'assign') {
        $techId   = filter_input(INPUT_POST, 'technician_id', FILTER_VALIDATE_INT) ?: 0;
        $priority = $_POST['priority'] ?? '';
        $note     = trim($_POST['note'] ?? '');

        $s = $pdo->prepare("SELECT name FROM users WHERE user_id = ? AND role = 'TECHNICIAN'");
        $s->execute([$techId]);
        $techName = $s->fetchColumn();

        if (!$techName) {
            set_flash('error', 'Please choose a technician from the list.');
            redirect($back);
        }
        if (!in_array($priority, PRIORITIES, true)) {
            set_flash('error', 'Please choose a valid priority.');
            redirect($back);
        }
        if (mb_strlen($note) > 500) {
            set_flash('error', 'The note is too long (maximum 500 characters).');
            redirect($back);
        }

        try {
            $pdo->beginTransaction();
            // "AND status = 'Pending'" prevents assigning the same request twice
            $stmt = $pdo->prepare("UPDATE maintenance_requests SET technician_id = ?, priority = ?, status = 'Assigned'
                                   WHERE request_id = ? AND status = 'Pending'");
            $stmt->execute([$techId, $priority, $requestId]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                set_flash('error', 'This request was already handled, so it was not changed.');
                redirect('admin/request_details.php?id=' . $requestId);
            }
            $remarks = "Assigned to $techName. Priority set to $priority." . ($note !== '' ? " Note: $note" : '');
            add_history($pdo, $requestId, $adminId, 'Pending', 'Assigned', $remarks);
            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', 'Could not assign the technician. Please try again.');
            redirect($back);
        }
        set_flash('success', "Request #$requestId was assigned to $techName.");
        redirect('admin/request_details.php?id=' . $requestId);
    }

    if ($action === 'reject') {
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '' || mb_strlen($reason) > 500) {
            set_flash('error', 'Please give a reason for rejecting (up to 500 characters).');
            redirect($back);
        }
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE maintenance_requests SET status = 'Rejected' WHERE request_id = ? AND status = 'Pending'");
            $stmt->execute([$requestId]);
            if ($stmt->rowCount() !== 1) {
                $pdo->rollBack();
                set_flash('error', 'This request was already handled, so it was not changed.');
                redirect('admin/request_details.php?id=' . $requestId);
            }
            add_history($pdo, $requestId, $adminId, 'Pending', 'Rejected', 'Reason: ' . $reason);
            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            set_flash('error', 'Could not reject the request. Please try again.');
            redirect($back);
        }
        set_flash('success', "Request #$requestId was rejected.");
        redirect('admin/request_details.php?id=' . $requestId);
    }

    set_flash('error', 'Unknown action.');
    redirect('admin/assign_technician.php');
}

/* ---------------- Show the page ---------------- */
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$r = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT r.*, u.name AS requester_name, u.phone AS requester_phone, t.name AS technician_name
                           FROM maintenance_requests r
                           JOIN users u ON u.user_id = r.user_id
                           LEFT JOIN users t ON t.user_id = r.technician_id
                           WHERE r.request_id = ?');
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    if (!$r) {
        set_flash('error', 'That request was not found.');
        redirect('admin/assign_technician.php');
    }
}

$pageTitle = 'Assign Technicians';
$layout = 'dashboard';
$active = 'assign';
include __DIR__ . '/../includes/header.php';

if (!$r):
    // No request chosen: list all pending requests
    $pending = $pdo->query("SELECT r.*, u.name AS requester_name FROM maintenance_requests r
        JOIN users u ON u.user_id = r.user_id WHERE r.status = 'Pending' ORDER BY r.created_at ASC, r.request_id ASC")->fetchAll();
?>
<div class="panel">
    <div class="panel-head"><h2>Requests waiting for a technician <span class="muted">(<?= count($pending) ?>)</span></h2></div>
    <?php if (!$pending): ?>
        <div class="empty"><?= icon('check') ?><h3>All caught up</h3><p>There are no pending requests right now.</p></div>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Request ID</th><th>Requester</th><th>Category</th><th>Location</th><th>Priority</th><th>Date</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($pending as $p): ?>
                <tr>
                    <td data-label="Request ID">#<?= (int)$p['request_id'] ?></td>
                    <td data-label="Requester"><?= e($p['requester_name']) ?></td>
                    <td data-label="Category"><?= category_emoji($p['category']) ?> <?= e($p['category']) ?></td>
                    <td data-label="Location"><?= e($p['building']) ?>, Room <?= e($p['room_number']) ?></td>
                    <td data-label="Priority"><?= priority_badge($p['priority']) ?></td>
                    <td data-label="Date"><?= format_date($p['created_at']) ?></td>
                    <td data-label="Action"><a class="btn btn-primary btn-sm" href="?id=<?= (int)$p['request_id'] ?>">Review &amp; Assign</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php else: ?>
<p><a class="link" href="<?= BASE_URL ?>/admin/assign_technician.php">&larr; Back to pending requests</a></p>
<div class="detail-grid">
    <div class="panel">
        <div class="panel-head"><h2>Request #<?= (int)$r['request_id'] ?></h2><?= status_badge($r['status']) ?></div>
        <dl class="detail-list">
            <div><dt>Requester</dt><dd><?= e($r['requester_name']) ?> (<?= e($r['requester_phone']) ?>)</dd></div>
            <div><dt>Category</dt><dd><?= category_emoji($r['category']) ?> <?= e($r['category']) ?></dd></div>
            <div><dt>Building</dt><dd><?= e($r['building']) ?></dd></div>
            <div><dt>Room number</dt><dd><?= e($r['room_number']) ?></dd></div>
            <div><dt>Priority</dt><dd><?= priority_badge($r['priority']) ?></dd></div>
            <div><dt>Submitted</dt><dd><?= format_date($r['created_at'], true) ?></dd></div>
        </dl>
        <h3 class="sub-head">Problem description</h3>
        <p class="description-box"><?= nl2br(e($r['description'])) ?></p>
    </div>

    <div>
    <?php if ($r['status'] !== 'Pending'): ?>
        <div class="panel">
            <div class="panel-head"><h2>Already handled</h2></div>
            <p>This request is <?= status_badge($r['status']) ?>
                <?php if ($r['technician_name']): ?> and assigned to <strong><?= e($r['technician_name']) ?></strong><?php endif; ?>.
                It cannot be assigned again.</p>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin/request_details.php?id=<?= (int)$r['request_id'] ?>">View full details</a>
        </div>
    <?php else:
        $techs = $pdo->query("SELECT u.user_id, u.name,
                (SELECT COUNT(*) FROM maintenance_requests m WHERE m.technician_id = u.user_id AND m.status IN ('Assigned','In Progress')) AS open_tasks
            FROM users u WHERE u.role = 'TECHNICIAN' ORDER BY u.name")->fetchAll();
    ?>
        <div class="panel">
            <div class="panel-head"><h2>Assign a technician</h2></div>
            <?php if (!$techs): ?>
                <div class="alert alert-info">There are no technicians yet. <a href="<?= BASE_URL ?>/admin/manage_technicians.php">Create a technician account</a> first.</div>
            <?php else: ?>
            <form method="post" action="" class="form" data-loading data-confirm="Assign this request to the selected technician?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
                <div class="form-group">
                    <label for="priority">Priority</label>
                    <select id="priority" name="priority" required>
                        <?php foreach (PRIORITIES as $p): ?><option value="<?= e($p) ?>" <?= $r['priority'] === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="technician_id">Technician</label>
                    <select id="technician_id" name="technician_id" required>
                        <option value="">Choose a technician</option>
                        <?php foreach ($techs as $t): ?>
                            <option value="<?= (int)$t['user_id'] ?>"><?= e($t['name']) ?> (<?= (int)$t['open_tasks'] ?> open tasks)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="note">Note for the technician (optional)</label>
                    <textarea id="note" name="note" rows="3" maxlength="500"></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Assign Technician</button>
            </form>
            <?php endif; ?>
        </div>
        <div class="panel">
            <div class="panel-head"><h2>Reject this request</h2></div>
            <p class="muted">Use this for duplicate or invalid requests. The requester will see your reason.</p>
            <form method="post" action="" class="form" data-loading data-confirm="Reject this request? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="request_id" value="<?= (int)$r['request_id'] ?>">
                <div class="form-group">
                    <label for="reason">Reason</label>
                    <textarea id="reason" name="reason" rows="3" maxlength="500" required></textarea>
                </div>
                <button type="submit" class="btn btn-danger btn-block">Reject request</button>
            </form>
        </div>
    <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
