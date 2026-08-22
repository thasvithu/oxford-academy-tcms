<?php
// ------------------------------------------------------------
// auth_check.php
//
// Include this file at the top of every protected page.
//
// Usage — set $required_role BEFORE including this file:
//   $required_role = 'admin';    // or 'teacher' or 'student'
//   require_once __DIR__ . '/../includes/auth_check.php';
//
// Behaviour:
//   - If user is not logged in  → redirects to login page
//   - If user has the wrong role → shows a 403 error message
// ------------------------------------------------------------

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

if (isset($required_role) && $_SESSION['role'] !== $required_role) {
    http_response_code(403);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
    echo '<title>Not Authorized</title></head><body style="font-family:Arial,sans-serif;text-align:center;padding:60px;">';
    echo '<h2 style="color:#c0392b;">You do not have permission to view this page.</h2>';
    echo '<p><a href="' . BASE_URL . '/login.php">Go to Login</a></p>';
    echo '</body></html>';
    exit;
}
