<?php
// ------------------------------------------------------------
// header.php
//
// Shared HTML header included at the top of every page.
// Requires the page to have started a session and set $_SESSION
// before including this file.
//
// Expected session variables:
//   $_SESSION['user_id']   - logged-in user's ID
//   $_SESSION['role']      - 'admin', 'teacher', or 'student'
//   $_SESSION['full_name'] - display name shown in the nav bar
//
// $page_title must be set on the page before including this file.
// ------------------------------------------------------------

if (!isset($page_title)) {
    $page_title = 'Oxford Academy';
}

// Build the base path so CSS and links work regardless of how
// deep in the folder structure the current page sits.
$depth     = substr_count(str_replace(realpath($_SERVER['DOCUMENT_ROOT']), '', realpath($_SERVER['SCRIPT_FILENAME'])), DIRECTORY_SEPARATOR) - 1;
$base_path = str_repeat('../', $depth);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> — Oxford Academy</title>
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/style.css">
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <div class="header-logo">
            <span class="logo-text">Oxford Academy</span>
            <span class="logo-sub">Tuition Centre Management System</span>
        </div>

        <?php if (isset($_SESSION['user_id'])): ?>
        <nav class="main-nav">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="<?php echo $base_path; ?>admin/dashboard.php">Dashboard</a>
                <a href="<?php echo $base_path; ?>admin/students/list_students.php">Students</a>
                <a href="<?php echo $base_path; ?>admin/teachers/list_teachers.php">Teachers</a>
                <a href="<?php echo $base_path; ?>admin/classes/list_classes.php">Classes</a>
                <a href="<?php echo $base_path; ?>admin/attendance/view_by_class.php">Attendance</a>
                <a href="<?php echo $base_path; ?>admin/fees/record_payment.php">Fees</a>
                <a href="<?php echo $base_path; ?>admin/exams/list_exams.php">Exams</a>
                <a href="<?php echo $base_path; ?>admin/reports/student_progress.php">Reports</a>

            <?php elseif ($_SESSION['role'] === 'teacher'): ?>
                <a href="<?php echo $base_path; ?>teacher/dashboard.php">Dashboard</a>
                <a href="<?php echo $base_path; ?>teacher/attendance/mark_attendance.php">Mark Attendance</a>
                <a href="<?php echo $base_path; ?>teacher/results/enter_marks.php">Enter Marks</a>
                <a href="<?php echo $base_path; ?>teacher/my_students.php">My Students</a>

            <?php elseif ($_SESSION['role'] === 'student'): ?>
                <a href="<?php echo $base_path; ?>student/dashboard.php">Dashboard</a>
                <a href="<?php echo $base_path; ?>student/attendance.php">My Attendance</a>
                <a href="<?php echo $base_path; ?>student/results.php">My Results</a>
                <a href="<?php echo $base_path; ?>student/fees.php">My Fees</a>
            <?php endif; ?>
        </nav>

        <div class="header-user">
            <span class="user-name">
                <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                <span class="user-role"><?php echo ucfirst($_SESSION['role']); ?></span>
            </span>
            <a href="<?php echo $base_path; ?>logout.php" class="btn-logout">Logout</a>
        </div>
        <?php endif; ?>
    </div>
</header>

<main class="page-content">
