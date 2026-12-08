<?php
// Shared page footer. Closes whatever header.php opened.
$layout = $layout ?? 'public';
?>
<?php if ($layout === 'public'): ?>
    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <strong>Campus Maintenance Request System</strong>
                <p>A single place to report, assign and track maintenance work across the campus.</p>
            </div>
            <div class="footer-links">
                <a href="<?= BASE_URL ?>/login.php">Log in</a>
                <a href="<?= BASE_URL ?>/register.php">Register</a>
            </div>
        </div>
        <div class="container footer-copy">&copy; <?= date('Y') ?> University of Liberal Arts Bangladesh</div>
    </footer>
<?php else: ?>
            </main>
        </div>
    </div>
<?php endif; ?>
<script src="<?= BASE_URL ?>/js/script.js"></script>
</body>
</html>
