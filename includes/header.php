<?php
// Shared page header.
// Before including, a page sets:  $pageTitle (string), $layout ('public' or 'dashboard'), $active (menu key)
$pageTitle = $pageTitle ?? 'Campus Maintenance Request System';
$layout    = $layout ?? 'public';
$active    = $active ?? '';
$flash     = get_flash();

$menus = [
    'USER' => [
        'dashboard'     => ['user/dashboard.php', 'Dashboard', 'home'],
        'submit'        => ['user/submit_request.php', 'Submit Request', 'plus'],
        'requests'      => ['user/my_requests.php', 'My Requests', 'list'],
        'notifications' => ['user/notifications.php', 'Notifications', 'bell'],
        'profile'       => ['user/profile.php', 'Profile', 'user'],
    ],
    'ADMIN' => [
        'dashboard'   => ['admin/dashboard.php', 'Dashboard', 'home'],
        'requests'    => ['admin/all_requests.php', 'All Requests', 'list'],
        'assign'      => ['admin/assign_technician.php', 'Assign Technicians', 'assign'],
        'technicians' => ['admin/manage_technicians.php', 'Manage Technicians', 'users'],
        'reports'     => ['admin/reports.php', 'Reports', 'chart'],
    ],
    'TECHNICIAN' => [
        'dashboard' => ['technician/dashboard.php', 'Dashboard', 'home'],
        'tasks'     => ['technician/assigned_tasks.php', 'My Assigned Tasks', 'wrench'],
    ],
];
$roleLabels = ['USER' => 'Student / Staff', 'ADMIN' => 'Administrator', 'TECHNICIAN' => 'Technician'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | CMRS</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body class="<?= $layout === 'dashboard' ? 'app-body' : 'public-body' ?>">
<?php if ($layout === 'public'): ?>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= BASE_URL ?>/index.php">
                <span class="brand-mark"><?= icon('wrench') ?></span>
                <span>CMRS <small>Campus Maintenance</small></span>
            </a>
            <button class="nav-toggle" type="button" data-toggle="#publicNav" aria-label="Toggle menu"><?= icon('menu') ?></button>
            <nav class="public-nav" id="publicNav">
                <a href="<?= BASE_URL ?>/index.php#categories">Categories</a>
                <a href="<?= BASE_URL ?>/index.php#how-it-works">How it works</a>
                <a href="<?= BASE_URL ?>/index.php#features">Features</a>
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/<?= role_home($_SESSION['role']) ?>">Go to dashboard</a>
                <?php else: ?>
                                        <a href="<?= BASE_URL ?>/admin_login.php">Admin Login</a>
                    <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/login.php">Student Login</a>
                    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <?php if ($flash): ?>
        <div class="container"><div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div></div>
    <?php endif; ?>
<?php else:
    $role  = $_SESSION['role'];
    $items = $menus[$role];
    $unread = ($role === 'USER') ? unread_notification_count($pdo, (int)$_SESSION['user_id']) : 0;
?>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand brand-light" href="<?= BASE_URL ?>/index.php">
                <span class="brand-mark"><?= icon('wrench') ?></span>
                <span>CMRS <small>Campus Maintenance</small></span>
            </a>
            <nav class="side-nav">
                <?php foreach ($items as $key => [$url, $label, $ico]): ?>
                    <a href="<?= BASE_URL ?>/<?= $url ?>" class="<?= $active === $key ? 'active' : '' ?>">
                        <?= icon($ico) ?><span><?= e($label) ?></span>
                        <?php if ($key === 'notifications' && $unread > 0): ?><em class="count-pill"><?= $unread ?></em><?php endif; ?>
                    </a>
                <?php endforeach; ?>
                <a href="<?= BASE_URL ?>/logout.php" class="logout-link"><?= icon('logout') ?><span>Logout</span></a>
            </nav>
        </aside>
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
        <div class="main-area">
            <div class="topbar">
                <button class="icon-btn" type="button" id="sidebarToggle" aria-label="Open menu"><?= icon('menu') ?></button>
                <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
                <div class="topbar-user">
                    <?php if ($role === 'USER'): ?>
                        <a class="icon-btn bell" href="<?= BASE_URL ?>/user/notifications.php" aria-label="Notifications"><?= icon('bell') ?><?php if ($unread > 0): ?><span class="dot"></span><?php endif; ?></a>
                    <?php endif; ?>
                    <div class="avatar"><?= e(strtoupper(mb_substr($_SESSION['name'], 0, 1))) ?></div>
                    <div class="user-meta"><strong><?= e($_SESSION['name']) ?></strong><span><?= e($roleLabels[$role]) ?></span></div>
                </div>
            </div>
            <main class="content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
                <?php endif; ?>
<?php endif; ?>
