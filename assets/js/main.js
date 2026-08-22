// ============================================================
// Oxford Academy TCMS — Base JavaScript
// ============================================================

// Automatically hide flash messages after 4 seconds
document.addEventListener('DOMContentLoaded', function () {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function () {
                alert.style.display = 'none';
            }, 500);
        }, 4000);
    });
});

// Confirm before any delete or deactivate action
// Usage: add class "confirm-action" and data-message="..." to a link or button
document.addEventListener('DOMContentLoaded', function () {
    var confirmLinks = document.querySelectorAll('.confirm-action');
    confirmLinks.forEach(function (link) {
        link.addEventListener('click', function (e) {
            var message = link.getAttribute('data-message') || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
});

// Trigger browser print dialog
// Usage: add id="print-btn" to a button
document.addEventListener('DOMContentLoaded', function () {
    var printBtn = document.getElementById('print-btn');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }
});
