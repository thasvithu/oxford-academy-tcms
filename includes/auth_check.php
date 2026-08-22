<?php
// ------------------------------------------------------------
// auth_check.php
//
// Include this file at the top of every protected page.
// Usage:
//   $required_role = 'admin';          // or 'teacher' or 'student'
//   require_once __DIR__ . '/../includes/auth_check.php';
//
// Set $required_role BEFORE including this file.
// If the user is not logged in, they are sent to the login page.
// If the user is logged in but has the wrong role, they see a
// "Not Authorized" message instead of the protected content.
// ------------------------------------------------------------

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determine how many directory levels deep we are so we can build
// a correct relative path back to login.php
$depth = substr_count(str_replace(realpath($_SERVER['DOCUMENT_ROOT']), '', realpath($_SERVER['SCRIPT_FILENAME'])), DIRECTORY_SEPARATOR) - 1;
$root_path = str_repeat('../', $depth);

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . $root_path . 'login.php');
    exit;
}

if (isset($required_role) && $_SESSION['role'] !== $required_role) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><title>Not Authorized</title></head><body>';
    echo '<h2 style="color:#c0392b;font-family:Arial,sans-serif;margin:60px auto;text-align:center;">';
    echo 'You do not have permission to view this page.</h2>';
    echo '<p style="text-align:center;font-family:Arial,sans-serif;">';
    echo '<a href="' . $root_path . 'login.php">Go to Login</a></p>';
    echo '</body></html>';
    exit;
}
