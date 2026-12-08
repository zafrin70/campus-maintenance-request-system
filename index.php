<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Campus Maintenance Request System';
$layout = 'public';
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="hero-tag">University of Liberal Arts Bangladesh</p>
            <h1>Campus Maintenance Request System (CMRS)</h1>
            <p class="hero-lead">Report a broken light, a leaking tap or a dead network point in under a minute, then follow the repair from first report to finished work. No more phone calls that get lost.</p>
            <div class="hero-actions">
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-light btn-lg" href="<?= BASE_URL ?>/<?= role_home($_SESSION['role']) ?>">Go to your dashboard</a>
                <?php else: ?>
                    <a class="btn btn-light btn-lg" href="<?= BASE_URL ?>/login.php">Student Login</a>
                    <a class="btn btn-outline-light btn-lg" href="<?= BASE_URL ?>/register.php">Register</a>
                <?php endif; ?>
            </div>
            <?php if (!is_logged_in()): ?>
                <p class="hero-staff">Administrator or technician? <a href="<?= BASE_URL ?>/admin_login.php">Admin Login</a></p>
            <?php endif; ?>
        </div>
        <ol class="hero-flow" aria-label="Life of a request">
            <li><span class="flow-dot s-pending"></span><div><strong>Pending</strong><small>You report the problem</small></div></li>
            <li><span class="flow-dot s-assigned"></span><div><strong>Assigned</strong><small>Admin sets priority and picks a technician</small></div></li>
            <li><span class="flow-dot s-progress"></span><div><strong>In Progress</strong><small>Technician starts the repair</small></div></li>
            <li><span class="flow-dot s-completed"></span><div><strong>Completed</strong><small>Work is done and you are notified</small></div></li>
        </ol>
    </div>
</section>

<section class="section" id="categories">
    <div class="container">
        <h2 class="section-title">What can you report?</h2>
        <p class="section-sub">Pick the category that fits best when you submit a request.</p>
        <div class="grid grid-6">
            <?php
            $descs = ['Electrical' => 'Lights, fans, sockets, switches', 'Plumbing' => 'Taps, leaks, toilets, drains', 'Furniture' => 'Desks, chairs, doors, windows', 'Cleaning' => 'Classrooms, corridors, washrooms', 'Internet' => 'Wi-Fi and network points', 'Other' => 'Anything else that needs fixing'];
            foreach (CATEGORIES as $c): ?>
                <div class="cat-card">
                    <span class="cat-emoji"><?= category_emoji($c) ?></span>
                    <h3><?= e($c) ?></h3>
                    <p><?= e($descs[$c]) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-tint" id="how-it-works">
    <div class="container">
        <h2 class="section-title">How it works</h2>
        <p class="section-sub">Four steps from problem to fix.</p>
        <div class="grid grid-4">
            <div class="step-card"><span class="step-num">1</span><h3>Register and log in</h3><p>Students, teachers and staff create an account with their university email.</p></div>
            <div class="step-card"><span class="step-num">2</span><h3>Submit a request</h3><p>Choose a category, enter the building and room, and describe the problem.</p></div>
            <div class="step-card"><span class="step-num">3</span><h3>Admin assigns a technician</h3><p>The administrator reviews the request, sets its priority and assigns the right technician.</p></div>
            <div class="step-card"><span class="step-num">4</span><h3>Track until it is done</h3><p>Watch the status change and read the technician's remarks in your request history.</p></div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="container">
        <h2 class="section-title">Built for everyone on campus</h2>
        <div class="grid grid-3">
            <div class="feature-card"><span class="feature-icon"><?= icon('list') ?></span><h3>One place for every request</h3><p>Every report is stored with its location, priority and full history, so nothing is forgotten.</p></div>
            <div class="feature-card"><span class="feature-icon"><?= icon('bell') ?></span><h3>Status updates in the system</h3><p>When a technician is assigned or the work moves forward, the update appears in your notifications.</p></div>
            <div class="feature-card"><span class="feature-icon"><?= icon('assign') ?></span><h3>Clear task assignment</h3><p>Administrators assign each job to a technician, who sees only the tasks given to them.</p></div>
            <div class="feature-card"><span class="feature-icon"><?= icon('chart') ?></span><h3>Reports for administrators</h3><p>Live counts by status, category and technician workload help the department plan its work.</p></div>
            <div class="feature-card"><span class="feature-icon"><?= icon('shield') ?></span><h3>Role-based access</h3><p>Users, administrators and technicians each see only the pages and data they are allowed to.</p></div>
            <div class="feature-card"><span class="feature-icon"><?= icon('home') ?></span><h3>Works on any device</h3><p>Use it from a laptop in the lab or from your phone while standing in the room.</p></div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
