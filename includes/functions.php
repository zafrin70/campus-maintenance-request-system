<?php
// Small helper functions used on many pages.

const CATEGORIES = ['Electrical', 'Plumbing', 'Furniture', 'Cleaning', 'Internet', 'Other'];
const STATUSES   = ['Pending', 'Assigned', 'In Progress', 'Completed', 'Rejected'];
const PRIORITIES = ['Low', 'Medium', 'High'];

/** Escape text for safe display in HTML (prevents XSS). */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/* ---------- Flash messages (shown once after a redirect) ---------- */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/* ---------- CSRF protection ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token']);
}

/* ---------- Badges ---------- */
function status_badge(string $status): string
{
    $class = 'badge-' . strtolower(str_replace(' ', '-', $status));
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

function priority_badge(string $priority): string
{
    return '<span class="badge prio-' . strtolower($priority) . '">' . e($priority) . '</span>';
}

function format_date(?string $date, bool $withTime = false): string
{
    if (!$date) return '-';
    return date($withTime ? 'd M Y, h:i A' : 'd M Y', strtotime($date));
}

/* ---------- Status history ---------- */
function add_history(PDO $pdo, int $requestId, int $updatedBy, ?string $old, string $new, ?string $remarks): void
{
    $stmt = $pdo->prepare('INSERT INTO request_history (request_id, updated_by, old_status, new_status, remarks) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$requestId, $updatedBy, $old, $new, ($remarks !== null && $remarks !== '') ? $remarks : null]);
}

function get_history(PDO $pdo, int $requestId): array
{
    $stmt = $pdo->prepare('SELECT h.*, u.name AS updater_name, u.role AS updater_role
                           FROM request_history h JOIN users u ON u.user_id = h.updated_by
                           WHERE h.request_id = ? ORDER BY h.updated_at ASC, h.history_id ASC');
    $stmt->execute([$requestId]);
    return $stmt->fetchAll();
}

/** Number of notifications the user has not looked at yet (a cookie remembers the last visit). */
function unread_notification_count(PDO $pdo, int $userId): int
{
    $seen = $_COOKIE['cmrs_notif_seen_' . $userId] ?? '1970-01-01 00:00:00';
    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $seen)) $seen = '1970-01-01 00:00:00';
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM request_history h
                           JOIN maintenance_requests r ON r.request_id = h.request_id
                           WHERE r.user_id = ? AND h.old_status IS NOT NULL AND h.updated_at > ?');
    $stmt->execute([$userId, $seen]);
    return (int)$stmt->fetchColumn();
}

/** Small inline SVG icons (no external files needed). */
function icon(string $name): string
{
    $paths = [
        'home'   => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'list'   => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'bell'   => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>',
        'user'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'users'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'wrench' => '<path d="M14.7 6.3a4 4 0 0 0 5 5L21 12.6 12.6 21a2.1 2.1 0 0 1-3-3L18 9.6zM14.7 6.3L17 4l3 3-2.3 2.3"/>',
        'chart'  => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
        'check'  => '<path d="M20 6L9 17l-5-5"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'inbox'  => '<path d="M22 12h-6l-2 3h-4l-2-3H2M5.5 5.1L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.7 4H7.3a2 2 0 0 0-1.8 1.1z"/>',
        'menu'   => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'assign' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM19 8v6M22 11h-6"/>',
        'play'   => '<path d="M5 3l14 9-14 9z"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

function category_emoji(string $cat): string
{
    $map = ['Electrical' => '💡', 'Plumbing' => '🚰', 'Furniture' => '🪑', 'Cleaning' => '🧹', 'Internet' => '📶', 'Other' => '🛠️'];
    return $map[$cat] ?? '🛠️';
}

/** Simple CSS bar chart. $data = ['Label' => count, ...] */
function bar_chart(array $data, string $emptyText = 'No data yet.'): string
{
    $max = $data ? max($data) : 0;
    if ($max <= 0) return '<p class="muted">' . e($emptyText) . '</p>';
    $html = '<div class="bar-chart">';
    foreach ($data as $label => $count) {
        $pct = round(($count / $max) * 100);
        $html .= '<div class="bar-row"><span class="bar-label">' . e($label) . '</span>'
              . '<div class="bar-track"><div class="bar-fill" style="width:' . $pct . '%"></div></div>'
              . '<span class="bar-value">' . (int)$count . '</span></div>';
    }
    return $html . '</div>';
}
