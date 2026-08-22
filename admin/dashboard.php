<?php
// ============================================================
// admin/dashboard.php — Administrator home page
//
// This is the first page the admin sees after logging in.
// Summary statistics (total students, fees, etc.) will be
// added here in Sprint 7. For now it shows navigation cards
// for each module.
// ============================================================

require_once __DIR__ . '/../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Admin Dashboard';

// Quick counts to show on the dashboard even from Sprint 1
$total_students = $pdo->query("SELECT COUNT(*) FROM students WHERE is_active = 1")->fetchColumn();
$total_teachers = $pdo->query("SELECT COUNT(*) FROM teachers WHERE is_active = 1")->fetchColumn();
$total_classes  = $pdo->query("SELECT COUNT(*) FROM classes  WHERE is_active = 1")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Admin Dashboard</h1>

<div class="summary-grid">
    <div class="summary-box blue">
        <div class="summary-number"><?php echo $total_students; ?></div>
        <div class="summary-label">Active Students</div>
    </div>
    <div class="summary-box green">
        <div class="summary-number"><?php echo $total_teachers; ?></div>
        <div class="summary-label">Teachers</div>
    </div>
    <div class="summary-box purple">
        <div class="summary-number"><?php echo $total_classes; ?></div>
        <div class="summary-label">Classes</div>
    </div>
</div>

<!-- Module navigation cards -->
<div class="card">
    <div class="card-title">Manage</div>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px;">

        <a href="<?php echo BASE_URL; ?>/admin/students/list_students.php" class="module-card">
            <div class="module-icon">&#128100;</div>
            <div class="module-label">Students</div>
            <div class="module-desc">Register and manage student profiles</div>
        </a>

        <a href="<?php echo BASE_URL; ?>/admin/teachers/list_teachers.php" class="module-card">
            <div class="module-icon">&#128203;</div>
            <div class="module-label">Teachers</div>
            <div class="module-desc">Manage teacher profiles and assignments</div>
        </a>

        <a href="<?php echo BASE_URL; ?>/admin/classes/list_classes.php" class="module-card">
            <div class="module-icon">&#127979;</div>
            <div class="module-label">Classes</div>
            <div class="module-desc">Create classes and assign subjects</div>
        </a>

        <a href="<?php echo BASE_URL; ?>/admin/attendance/view_by_class.php" class="module-card">
            <div class="module-icon">&#9989;</div>
            <div class="module-label">Attendance</div>
            <div class="module-desc">View attendance records and reports</div>
        </a>

        <a href="<?php echo BASE_URL; ?>/admin/fees/record_payment.php" class="module-card">
            <div class="module-icon">&#128176;</div>
            <div class="module-label">Fees</div>
            <div class="module-desc">Record payments and view overdue list</div>
        </a>

        <a href="<?php echo BASE_URL; ?>/admin/exams/list_exams.php" class="module-card">
            <div class="module-icon">&#128221;</div>
            <div class="module-label">Examinations</div>
            <div class="module-desc">Schedule exams and manage results</div>
        </a>

        <a href="<?php echo BASE_URL; ?>/admin/reports/student_progress.php" class="module-card">
            <div class="module-icon">&#128202;</div>
            <div class="module-label">Reports</div>
            <div class="module-desc">Generate and print all reports</div>
        </a>

        <a href="<?php echo BASE_URL; ?>/admin/manage_users.php" class="module-card">
            <div class="module-icon">&#128275;</div>
            <div class="module-label">User Accounts</div>
            <div class="module-desc">View and manage login accounts</div>
        </a>

    </div>
</div>

<style>
/* Module card styles specific to the dashboard */
.module-card {
    display: block;
    background: #f8fafc;
    border: 1px solid #dde2e8;
    border-radius: 6px;
    padding: 18px 14px;
    text-align: center;
    text-decoration: none;
    color: #2c3e50;
    transition: border-color 0.2s, box-shadow 0.2s;
}
.module-card:hover {
    border-color: #2980b9;
    box-shadow: 0 2px 8px rgba(41,128,185,0.15);
    text-decoration: none;
    color: #2c3e50;
}
.module-icon  { font-size: 28px; margin-bottom: 8px; }
.module-label { font-weight: bold; font-size: 14px; margin-bottom: 4px; }
.module-desc  { font-size: 12px; color: #7f8c8d; line-height: 1.4; }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
