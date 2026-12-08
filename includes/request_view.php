<?php
// Reusable block: shows request information + status history.
// Expects $r (request row joined with requester_name / technician_name) and $history (array).
?>
<div class="detail-grid">
    <div class="panel">
        <div class="panel-head"><h2>Request #<?= (int)$r['request_id'] ?></h2><?= status_badge($r['status']) ?></div>
        <dl class="detail-list">
            <div><dt>Category</dt><dd><?= category_emoji($r['category']) ?> <?= e($r['category']) ?></dd></div>
            <div><dt>Priority</dt><dd><?= priority_badge($r['priority']) ?></dd></div>
            <div><dt>Building</dt><dd><?= e($r['building']) ?></dd></div>
            <div><dt>Room number</dt><dd><?= e($r['room_number']) ?></dd></div>
            <div><dt>Submitted</dt><dd><?= format_date($r['created_at'], true) ?></dd></div>
            <?php if (isset($r['requester_name'])): ?><div><dt>Requested by</dt><dd><?= e($r['requester_name']) ?><?= !empty($r['requester_phone']) ? ' (' . e($r['requester_phone']) . ')' : '' ?></dd></div><?php endif; ?>
            <div><dt>Assigned technician</dt><dd><?= !empty($r['technician_name']) ? e($r['technician_name']) : '<span class="muted">Not assigned yet</span>' ?></dd></div>
        </dl>
        <h3 class="sub-head">Problem description</h3>
        <p class="description-box"><?= nl2br(e($r['description'])) ?></p>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Status history</h2></div>
        <ol class="timeline">
            <?php foreach ($history as $h): ?>
                <li>
                    <span class="tl-dot"></span>
                    <div class="tl-body">
                        <div class="tl-title">
                            <?php if ($h['old_status']): ?><?= e($h['old_status']) ?> &rarr; <?php endif; ?><?= status_badge($h['new_status']) ?>
                        </div>
                        <?php if (!empty($h['remarks'])): ?><p class="tl-remarks"><?= nl2br(e($h['remarks'])) ?></p><?php endif; ?>
                        <small><?= e($h['updater_name']) ?> &middot; <?= format_date($h['updated_at'], true) ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</div>
