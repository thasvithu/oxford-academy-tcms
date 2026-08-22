<?php
// index.php — Entry point of the application
// If the user is already logged in, redirect to their dashboard.
// Otherwise, send them to the login page.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'teacher':
            header('Location: teacher/dashboard.php');
            break;
        case 'student':
            header('Location: student/dashboard.php');
            break;
        default:
            header('Location: login.php');
            break;
    }
} else {
    header('Location: login.php');
}

exit;
