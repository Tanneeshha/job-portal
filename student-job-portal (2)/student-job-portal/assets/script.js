
// assets/script.js — Student Job Portal
// JavaScript

// Auto-dismiss alert messages after 4 seconds
document.addEventListener('DOMContentLoaded', function () {

    // Auto-hide alerts
    var alerts = document.querySelectorAll('.alert-portal[data-auto-dismiss]');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity   = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });

    // Confirm before delete / ban actions
    var confirmBtns = document.querySelectorAll('[data-confirm]');
    confirmBtns.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            var msg = btn.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Highlight active nav link based on URL
    var currentPath = window.location.pathname;
    var navLinks    = document.querySelectorAll('.navbar .nav-link');
    navLinks.forEach(function (link) {
        if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href').replace('../', '/'))) {
            link.classList.add('active');
        }
    });

});
