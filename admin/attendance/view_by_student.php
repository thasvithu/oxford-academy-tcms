<?php
// ============================================================
// admin/attendance/view_by_student.php — Attendance per student
//
// Admin selects a student and a date range to view that
// student's complete attendance history across all subjects.
// Shows a summary row at the top with the overall percentage.
// ============================================================

require_once __DIR__ . '/../../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Attendance by Student';

// Read filter values
$selected_student_id = (int) ($_GET['student_id'] ?? 0);
$date_from           = $_GET['date_from'] ?? date('Y-m-01');  // default: first of current month
$date_to             = $_GET['date_to']   ?? date('Y-m-d');   // default: today

// Load all active students for the dropdown
$students = $pdo->query(
    "SELECT id, student_code, full_name FROM students WHERE is_active = 1 ORDER BY full_name ASC"
)->fetchAll();

$attendance_records = [];
$student_info       = null;
$total_days         = 0;
$present_days       = 0;

if ($selected_student_id > 0) {
    $student_info = $pdo->prepare("SELECT * FROM students WHERE id = :id");
    $student_info->execute([':id' => $selected_student_id]);
    $student_info = $student_info->fetch();

    // Fetch attendance records for this student in the date range,
    // joined with class and subject names for display
    $stmt = $pdo->prepare(
        "SELECT
            a.attendance_date,
            a.status,
            c.class_name,
            c.grade_level,
            s.subject_name
         FROM attendance a
         JOIN classes  c ON c.id = a.class_id
         JOIN subjects s ON s.id = a.subject_id
         WHERE a.student_id    = :student_id
           AND a.attendance_date BETWEEN :date_from AND :date_to
         ORDER BY a.attendance_date DESC, c.grade_level, s.subject_name"
    );
    $stmt->execute([
        ':student_id' => $selected_student_id,
        ':date_from'  => $date_from,
        ':date_to'    => $date_to,
    ]);
    $attendance_records = $stmt->fetchAll();

    // Calculate totals for the summary
    $total_days   = count($attendance_records);
    $present_days = 0;
    foreach ($attendance_records as $rec) {
        if ($rec['status'] === 'present') {
            $present_days++;
        }
    }
}

$attendance_percent = ($total_days > 0)
    ? round(($present_days / $total_days) * 100, 1)
    : 0;

require_once __DIR__ . '/../../includes/header.php';
?>

<h1 class="page-title">Attendance by Student</h1>

<!-- Filter form -->
<div class="card no-print">
    <form method="GET" action="">
        <div class="form-row">
            <div class="form-group">
                <label for="student_id">Student</label>
                <select id="student_id" name="student_id">
                    <option value="0">— Select Student —</option>
                    <?php foreach ($students as $stu): ?>
                        <option value="<?php echo $stu['id']; ?>"
                            <?php echo ($selected_student_id === (int)$stu['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($stu['student_code'] . ' — ' . $stu['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="date_from">From Date</label>
                <input type="date" id="date_from" name="date_from"
                    value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="form-group">
                <label for="date_to">To Date</label>
                <input type="date" id="date_to" name="date_to"
                    value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">View Attendance</button>
    </form>
</div>

<?php if ($selected_student_id > 0 && $student_info): ?>

<!-- Print header -->
<div style="display:none;" class="print-header">
    <h2 style="text-align:center;">Oxford Academy — Student Attendance Record</h2>
    <p style="text-align:center;">
        <?php echo htmlspecialchars($student_info['full_name']); ?>
        (<?php echo htmlspecialchars($student_info['student_code']); ?>)
        &nbsp;|&nbsp; <?php echo date('d M Y', strtotime($date_from)); ?>
        to <?php echo date('d M Y', strtotime($date_to)); ?>
    </p>
</div>
<style> @media print { .print-header { display:block !important; } } </style>

<!-- Summary -->
<div class="summary-grid no-print">
    <div class="summary-box blue">
        <div class="summary-number"><?php echo $total_days; ?></div>
        <div class="summary-label">Total Records</div>
    </div>
    <div class="summary-box green">
        <div class="summary-number"><?php echo $present_days; ?></div>
        <div class="summary-label">Present</div>
    </div>
    <div class="summary-box red">
        <div class="summary-number"><?php echo $total_days - $present_days; ?></div>
        <div class="summary-label">Absent</div>
    </div>
    <div class="summary-box <?php echo $attendance_percent >= 75 ? 'green' : 'orange'; ?>">
        <div class="summary-number"><?php echo $attendance_percent; ?>%</div>
        <div class="summary-label">Overall Attendance</div>
    </div>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div class="card-title" style="margin:0; border:none; padding:0;">
            <?php echo htmlspecialchars($student_info['full_name']); ?>
            (<?php echo htmlspecialchars($student_info['student_code']); ?>)
        </div>
        <button id="print-btn" class="btn btn-print btn-sm no-print">Print</button>
    </div>

    <?php if (empty($attendance_records)): ?>
        <p style="color:#7f8c8d;">No attendance records found for the selected date range.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendance_records as $i => $rec): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo date('d M Y', strtotime($rec['attendance_date'])); ?></td>
                        <td><?php echo htmlspecialchars($rec['grade_level'] . ' — ' . $rec['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($rec['subject_name']); ?></td>
                        <td>
                            <?php if ($rec['status'] === 'present'): ?>
                                <span class="badge badge-present">Present</span>
                            <?php else: ?>
                                <span class="badge badge-absent">Absent</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
