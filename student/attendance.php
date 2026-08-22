<?php
// ============================================================
// student/attendance.php — Student view of their own attendance
//
// Read-only. Shows a summary (overall percentage for the
// current month) and a detailed list of all attendance records
// with filtering by date range.
// ============================================================

require_once __DIR__ . '/../config/db.php';

$required_role = 'student';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'My Attendance';
$student_id = $_SESSION['linked_id'];

// Date range filter (default: current month)
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to   = $_GET['date_to']   ?? date('Y-m-d');

// Fetch all attendance records for this student in the selected range
$att_stmt = $pdo->prepare(
    "SELECT
        a.attendance_date,
        a.status,
        c.class_name,
        c.grade_level,
        s.subject_name
     FROM attendance a
     JOIN classes  c ON c.id = a.class_id
     JOIN subjects s ON s.id = a.subject_id
     WHERE a.student_id = :student_id
       AND a.attendance_date BETWEEN :date_from AND :date_to
     ORDER BY a.attendance_date DESC, s.subject_name ASC"
);
$att_stmt->execute([
    ':student_id' => $student_id,
    ':date_from'  => $date_from,
    ':date_to'    => $date_to,
]);
$records = $att_stmt->fetchAll();

// Calculate summary stats
$total_days   = count($records);
$present_days = count(array_filter($records, fn($r) => $r['status'] === 'present'));
$absent_days  = $total_days - $present_days;
$att_pct      = $total_days > 0 ? round(($present_days / $total_days) * 100) : 0;

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">My Attendance</h1>

<!-- Date range filter -->
<div class="card no-print">
    <div class="card-title">Filter by Date Range</div>
    <form method="GET" action="">
        <div class="form-row">
            <div class="form-group">
                <label for="date_from">From</label>
                <input type="date" id="date_from" name="date_from"
                    value="<?php echo htmlspecialchars($date_from); ?>">
            </div>
            <div class="form-group">
                <label for="date_to">To</label>
                <input type="date" id="date_to" name="date_to"
                    value="<?php echo htmlspecialchars($date_to); ?>">
            </div>
            <div class="form-group" style="align-self:flex-end;">
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </form>
</div>

<!-- Summary -->
<?php if ($total_days > 0): ?>
<div class="summary-grid">
    <div class="summary-box blue">
        <div class="summary-number"><?php echo $total_days; ?></div>
        <div class="summary-label">Total Sessions</div>
    </div>
    <div class="summary-box green">
        <div class="summary-number"><?php echo $present_days; ?></div>
        <div class="summary-label">Present</div>
    </div>
    <div class="summary-box orange">
        <div class="summary-number"><?php echo $absent_days; ?></div>
        <div class="summary-label">Absent</div>
    </div>
    <div class="summary-box <?php echo $att_pct >= 75 ? 'green' : ($att_pct >= 50 ? 'orange' : 'red'); ?>">
        <div class="summary-number"><?php echo $att_pct; ?>%</div>
        <div class="summary-label">Attendance Rate</div>
    </div>
</div>
<?php endif; ?>

<!-- Detailed records -->
<div class="card">
    <div class="card-title">
        Attendance Records
        <span style="font-size:13px; font-weight:normal; color:#7f8c8d; margin-left:8px;">
            <?php echo date('d M Y', strtotime($date_from)); ?> to <?php echo date('d M Y', strtotime($date_to)); ?>
        </span>
    </div>

    <?php if (empty($records)): ?>
        <p style="color:#7f8c8d;">No attendance records found for this date range.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Class</th>
                        <th>Subject</th>
                        <th style="text-align:center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $i => $rec): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo date('d M Y', strtotime($rec['attendance_date'])); ?></td>
                        <td><?php echo htmlspecialchars($rec['grade_level'] . ' — ' . $rec['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($rec['subject_name']); ?></td>
                        <td style="text-align:center;">
                            <?php if ($rec['status'] === 'present'): ?>
                                <span class="badge" style="background:#d4edda; color:#155724;">Present</span>
                            <?php else: ?>
                                <span class="badge" style="background:#f8d7da; color:#721c24;">Absent</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
