<?php
// ============================================================
// student/dashboard.php — Student / Parent home page
//
// Shows a summary of the student's own attendance, results,
// and fee status. All data is read-only.
// ============================================================

require_once __DIR__ . '/../config/db.php';

$required_role = 'student';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'My Dashboard';
$student_id = $_SESSION['linked_id'];

// Fetch the student's own profile
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
$stmt->execute([':id' => $student_id]);
$student = $stmt->fetch();

// Count total attendance days and present days this month
$month_start = date('Y-m-01');
$month_end   = date('Y-m-t');

$att_stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_days,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present_days
     FROM attendance
     WHERE student_id = :student_id
       AND attendance_date BETWEEN :start AND :end"
);
$att_stmt->execute([
    ':student_id' => $student_id,
    ':start'      => $month_start,
    ':end'        => $month_end,
]);
$att_row = $att_stmt->fetch();

$total_days   = $att_row['total_days']   ?? 0;
$present_days = $att_row['present_days'] ?? 0;
$att_percent  = ($total_days > 0) ? round(($present_days / $total_days) * 100) : 0;

// Count pending (unpaid) months — months where no payment exists
$pending_fees = $pdo->prepare(
    "SELECT COUNT(*) FROM student_classes sc
     JOIN fee_structures fs ON fs.class_id = sc.class_id
     LEFT JOIN fee_payments fp ON fp.student_id = sc.student_id
         AND fp.class_id = sc.class_id
         AND fp.payment_month = DATE_FORMAT(NOW(), '%Y-%m')
     WHERE sc.student_id = :student_id AND fp.id IS NULL"
);
$pending_fees->execute([':student_id' => $student_id]);
$unpaid_count = $pending_fees->fetchColumn();

// Get the 3 most recent exam results
$results_stmt = $pdo->prepare(
    "SELECT e.exam_name, e.exam_date, s.subject_name, r.marks_obtained, e.total_marks, r.grade
     FROM results r
     JOIN examinations e ON e.id = r.examination_id
     JOIN subjects     s ON s.id = e.subject_id
     WHERE r.student_id = :student_id
     ORDER BY e.exam_date DESC
     LIMIT 3"
);
$results_stmt->execute([':student_id' => $student_id]);
$recent_results = $results_stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h1>

<div class="summary-grid">
    <div class="summary-box blue">
        <div class="summary-number"><?php echo $att_percent; ?>%</div>
        <div class="summary-label">Attendance This Month</div>
    </div>
    <div class="summary-box <?php echo $unpaid_count > 0 ? 'red' : 'green'; ?>">
        <div class="summary-number"><?php echo $unpaid_count; ?></div>
        <div class="summary-label">Pending Fee Payment(s)</div>
    </div>
</div>

<div class="card">
    <div class="card-title">My Profile</div>
    <table style="width:auto;">
        <tr>
            <td style="padding: 6px 20px 6px 0; font-weight:bold; color:#7f8c8d;">Student ID</td>
            <td><?php echo htmlspecialchars($student['student_code']); ?></td>
        </tr>
        <tr>
            <td style="padding: 6px 20px 6px 0; font-weight:bold; color:#7f8c8d;">Full Name</td>
            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
        </tr>
        <tr>
            <td style="padding: 6px 20px 6px 0; font-weight:bold; color:#7f8c8d;">Guardian</td>
            <td><?php echo htmlspecialchars($student['guardian_name'] ?? '—'); ?></td>
        </tr>
        <tr>
            <td style="padding: 6px 20px 6px 0; font-weight:bold; color:#7f8c8d;">Enrolled</td>
            <td><?php echo date('d M Y', strtotime($student['enrolled_date'])); ?></td>
        </tr>
    </table>
</div>

<div class="card">
    <div class="card-title">Recent Exam Results</div>

    <?php if (empty($recent_results)): ?>
        <p style="color:#7f8c8d;">No exam results available yet.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Exam</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Marks</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_results as $r): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($r['exam_name']); ?></td>
                        <td><?php echo htmlspecialchars($r['subject_name']); ?></td>
                        <td><?php echo date('d M Y', strtotime($r['exam_date'])); ?></td>
                        <td><?php echo $r['marks_obtained']; ?> / <?php echo $r['total_marks']; ?></td>
                        <td><strong><?php echo htmlspecialchars($r['grade'] ?? '—'); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:12px;">
            <a href="<?php echo BASE_URL; ?>/student/results.php" class="btn btn-secondary btn-sm">
                View All Results
            </a>
        </div>
    <?php endif; ?>
</div>

<div style="margin-top: 4px; display:flex; gap: 10px; flex-wrap:wrap;">
    <a href="<?php echo BASE_URL; ?>/student/attendance.php" class="btn btn-primary">My Attendance</a>
    <a href="<?php echo BASE_URL; ?>/student/results.php"    class="btn btn-success">My Results</a>
    <a href="<?php echo BASE_URL; ?>/student/fees.php"       class="btn btn-secondary">My Fees</a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
