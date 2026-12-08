// CMRS interactions: menu toggles, confirmations, loading feedback, character counter.
document.addEventListener('DOMContentLoaded', function () {
    var body = document.body;

    // Sidebar (dashboards, small screens)
    var sideToggle = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');
    if (sideToggle) sideToggle.addEventListener('click', function () { body.classList.toggle('sidebar-open'); });
    if (backdrop) backdrop.addEventListener('click', function () { body.classList.remove('sidebar-open'); });

    // Public navigation toggle (small screens)
    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-toggle'));
            if (target) target.classList.toggle('open');
        });
    });

    // Confirm dialogs + loading state on forms
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var msg = form.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }
            if (form.hasAttribute('data-loading')) {
                var btn = form.querySelector('button[type=submit]');
                if (btn) {
                    // Disable after the browser has started the submit
                    setTimeout(function () {
                        btn.dataset.label = btn.textContent;
                        btn.classList.add('is-loading');
                        btn.textContent = 'Please wait...';
                    }, 0);
                }
            }
        });
    });
    // If the user comes back with the browser Back button, restore the buttons
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('.btn.is-loading').forEach(function (btn) {
            btn.classList.remove('is-loading');
            if (btn.dataset.label) btn.textContent = btn.dataset.label;
        });
    });

    // Live character counter for textareas
    document.querySelectorAll('textarea[data-counter]').forEach(function (area) {
        var out = document.querySelector(area.getAttribute('data-counter'));
        if (!out) return;
        var update = function () { out.textContent = area.value.length; };
        area.addEventListener('input', update);
        update();
    });

    // Password match hint on the register form
    var pw = document.getElementById('password');
    var pw2 = document.getElementById('confirm_password');
    if (pw && pw2) {
        var check = function () {
            pw2.setCustomValidity(pw2.value && pw.value !== pw2.value ? 'Passwords do not match' : '');
        };
        pw.addEventListener('input', check);
        pw2.addEventListener('input', check);
    }

    // Success messages fade away after a few seconds
    document.querySelectorAll('.alert-success').forEach(function (el) {
        setTimeout(function () { el.style.opacity = '0'; setTimeout(function () { el.style.display = 'none'; }, 450); }, 6000);
    });
});
