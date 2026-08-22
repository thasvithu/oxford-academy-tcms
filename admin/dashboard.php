<?php
// ============================================================
// admin/dashboard.php — Administrator home page
//
// Shows a real-time overview of key statistics:
//   - Total active students, teachers, classes
//   - Today's attendance count (how many students were marked present today)
//   - Fees collected this month (sum of payments in the current month)
//   - Outstanding payments (students with no payment for the current month)
//   - Upcoming examinations (exams scheduled from today onwards)
// ============================================================

require_once __DIR__ . '/../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Admin Dashboard';

$today        = date('Y-m-d');
$current_month = date('Y-m');   // used as payment_month for fee queries

// 1. Total active students, teachers, classes
$total_students = $pdo->query("SELECT COUNT(*) FROM students WHERE is_active = 1")->fetchColumn();
$total_teachers = $pdo->query("SELECT COUNT(*) FROM teachers WHERE is_active = 1")->fetchColumn();
$total_classes  = $pdo->query("SELECT COUNT(*) FROM classes  WHERE is_active = 1")->fetchColumn();

// 2. Today's attendance — how many distinct students were marked present today
$today_present = $pdo->prepare(
    "SELECT COUNT(DISTINCT student_id) FROM attendance
     WHERE attendance_date = :today AND status = 'present'"
);
$today_present->execute([':today' => $today]);
$attendance_today = $today_present->fetchColumn();

// 3. Fees collected this month — total amount of payments recorded in the current month
$fees_stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount_paid), 0)
     FROM fee_payments
     WHERE payment_month = :month"
);
$fees_stmt->execute([':month' => $current_month]);
$fees_this_month = (float) $fees_stmt->fetchColumn();

// 4. Outstanding payments this month — active students enrolled in a class that has
//    a fee structure but have NOT paid for the current month
$outstanding_stmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM students s
     JOIN student_classes sc ON sc.student_id = s.id
     JOIN classes c          ON c.id = sc.class_id
     JOIN fee_structures fs  ON fs.class_id = c.id
         AND fs.effective_from = (
             SELECT MAX(fs2.effective_from) FROM fee_structures fs2
             WHERE fs2.class_id = c.id
         )
     LEFT JOIN fee_payments fp
         ON fp.student_id = s.id AND fp.class_id = c.id AND fp.payment_month = :month
     WHERE s.is_active = 1 AND fp.id IS NULL"
);
$outstanding_stmt->execute([':month' => $current_month]);
$outstanding_count = $outstanding_stmt->fetchColumn();

// 5. Upcoming exams — exams scheduled from today onwards, next 30 days
$upcoming_exams = $pdo->prepare(
    "SELECT e.exam_name, e.exam_date, e.total_marks, c.class_name, c.grade_level, s.subject_name
     FROM examinations e
     JOIN classes  c ON c.id = e.class_id
     JOIN subjects s ON s.id = e.subject_id
     WHERE e.exam_date >= :today
     ORDER BY e.exam_date ASC
     LIMIT 5"
);
$upcoming_exams->execute([':today' => $today]);
$upcoming_exams_list = $upcoming_exams->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Admin Dashboard</h1>

<!-- Row 1: Core counts -->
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
    <div class="summary-box blue">
        <div class="summary-number"><?php echo $attendance_today; ?></div>
        <div class="summary-label">Present Today</div>
    </div>
    <div class="summary-box green">
        <div class="summary-number">Rs. <?php echo number_format($fees_this_month, 0); ?></div>
        <div class="summary-label">Fees Collected (<?php echo date('M Y'); ?>)</div>
    </div>
    <div class="summary-box <?php echo $outstanding_count > 0 ? 'orange' : 'green'; ?>">
        <div class="summary-number"><?php echo $outstanding_count; ?></div>
        <div class="summary-label">Outstanding Payments</div>
    </div>
</div>

<!-- Upcoming exams -->
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:8px;">
        <div class="card-title" style="margin:0; border:none; padding:0;">Upcoming Examinations</div>
        <a href="<?php echo BASE_URL; ?>/admin/exams/schedule_exam.php" class="btn btn-sm btn-primary no-print">+ Schedule Exam</a>
    </div>
    <?php if (empty($upcoming_exams_list)): ?>
        <p style="color:#7f8c8d;">No upcoming exams scheduled. <a href="<?php echo BASE_URL; ?>/admin/exams/schedule_exam.php">Schedule one now</a>.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Exam Name</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th style="text-align:center;">Total Marks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($upcoming_exams_list as $ex): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($ex['exam_name']); ?></td>
                        <td><?php echo htmlspecialchars($ex['grade_level'] . ' — ' . $ex['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($ex['subject_name']); ?></td>
                        <td>
                            <?php
                            $days_left = (int) ((strtotime($ex['exam_date']) - strtotime($today)) / 86400);
                            echo date('d M Y', strtotime($ex['exam_date']));
                            if ($days_left === 0): ?>
                                <span class="badge" style="background:#fff3cd; color:#856404; margin-left:6px;">Today</span>
                            <?php elseif ($days_left <= 3): ?>
                                <span class="badge" style="background:#f8d7da; color:#721c24; margin-left:6px;">In <?php echo $days_left; ?> day(s)</span>
                            <?php else: ?>
                                <span style="color:#7f8c8d; font-size:12px; margin-left:6px;">in <?php echo $days_left; ?> days</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:center;"><?php echo $ex['total_marks']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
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
