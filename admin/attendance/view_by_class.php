<?php
// ============================================================
// admin/attendance/view_by_class.php — Attendance by class and date
//
// Admin selects a class, subject, and date to view the full
// attendance sheet for that day. Shows each student's status
// and who marked the attendance.
// ============================================================

require_once __DIR__ . '/../../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Attendance by Class';

// Read filter values from the URL
$selected_class_id   = (int) ($_GET['class_id']   ?? 0);
$selected_subject_id = (int) ($_GET['subject_id'] ?? 0);
$selected_date       = $_GET['att_date'] ?? date('Y-m-d');

// Load all active classes and subjects for the filter dropdowns
$classes = $pdo->query(
    "SELECT id, class_name, grade_level FROM classes WHERE is_active = 1 ORDER BY grade_level, class_name"
)->fetchAll();

// Load subjects for the selected class
$subjects = [];
if ($selected_class_id > 0) {
    $sub_stmt = $pdo->prepare(
        "SELECT s.id, s.subject_name
         FROM subjects s
         JOIN class_subjects cs ON cs.subject_id = s.id
         WHERE cs.class_id = :class_id AND s.is_active = 1
         ORDER BY s.subject_name"
    );
    $sub_stmt->execute([':class_id' => $selected_class_id]);
    $subjects = $sub_stmt->fetchAll();
}

// Load the attendance data when all three filters are set
$attendance_data = [];
$class_info      = null;
$subject_info    = null;
$present_count   = 0;
$absent_count    = 0;

if ($selected_class_id > 0 && $selected_subject_id > 0) {
    $class_info = $pdo->prepare("SELECT class_name, grade_level FROM classes WHERE id = :id");
    $class_info->execute([':id' => $selected_class_id]);
    $class_info = $class_info->fetch();

    $subject_info = $pdo->prepare("SELECT subject_name FROM subjects WHERE id = :id");
    $subject_info->execute([':id' => $selected_subject_id]);
    $subject_info = $subject_info->fetch();

    // Get all enrolled students with their attendance status for this date.
    // LEFT JOIN means students with no attendance record still appear.
    $stmt = $pdo->prepare(
        "SELECT
            s.id,
            s.student_code,
            s.full_name,
            a.status,
            a.marked_at,
            t.full_name AS marked_by
         FROM students s
         JOIN student_classes sc ON sc.student_id = s.id
                                AND sc.class_id    = :class_id
         LEFT JOIN attendance a ON a.student_id  = s.id
                               AND a.class_id    = :class_id2
                               AND a.subject_id  = :subject_id
                               AND a.attendance_date = :att_date
         LEFT JOIN teachers t ON t.id = a.teacher_id
         WHERE s.is_active = 1
         ORDER BY s.full_name ASC"
    );
    $stmt->execute([
        ':class_id'   => $selected_class_id,
        ':class_id2'  => $selected_class_id,
        ':subject_id' => $selected_subject_id,
        ':att_date'   => $selected_date,
    ]);
    $attendance_data = $stmt->fetchAll();

    foreach ($attendance_data as $row) {
        if ($row['status'] === 'present') $present_count++;
        if ($row['status'] === 'absent')  $absent_count++;
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<h1 class="page-title">Attendance by Class</h1>

<!-- Filter form -->
<div class="card no-print">
    <form method="GET" action="">
        <div class="form-row">
            <div class="form-group">
                <label for="class_id">Class</label>
                <select id="class_id" name="class_id" onchange="this.form.submit()">
                    <option value="0">— Select Class —</option>
                    <?php foreach ($classes as $cls): ?>
                        <option value="<?php echo $cls['id']; ?>"
                            <?php echo ($selected_class_id === (int)$cls['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cls['grade_level'] . ' — ' . $cls['class_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="subject_id">Subject</label>
                <select id="subject_id" name="subject_id">
                    <option value="0">— Select Subject —</option>
                    <?php foreach ($subjects as $sub): ?>
                        <option value="<?php echo $sub['id']; ?>"
                            <?php echo ($selected_subject_id === (int)$sub['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($sub['subject_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="att_date">Date</label>
                <input type="date" id="att_date" name="att_date"
                    value="<?php echo htmlspecialchars($selected_date); ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">View Attendance</button>
    </form>
</div>

<?php if (!empty($attendance_data)): ?>

<!-- Print header (only visible when printing) -->
<div style="display:none;" class="print-header">
    <h2 style="text-align:center;">Oxford Academy — Attendance Sheet</h2>
    <p style="text-align:center;">
        <?php echo htmlspecialchars($class_info['grade_level'] . ' — ' . $class_info['class_name']); ?>
        &nbsp;|&nbsp; <?php echo htmlspecialchars($subject_info['subject_name']); ?>
        &nbsp;|&nbsp; <?php echo date('d M Y', strtotime($selected_date)); ?>
    </p>
</div>
<style>
    @media print { .print-header { display:block !important; } }
</style>

<!-- Summary row -->
<div class="summary-grid no-print" style="margin-bottom:20px;">
    <div class="summary-box green">
        <div class="summary-number"><?php echo $present_count; ?></div>
        <div class="summary-label">Present</div>
    </div>
    <div class="summary-box red">
        <div class="summary-number"><?php echo $absent_count; ?></div>
        <div class="summary-label">Absent</div>
    </div>
    <div class="summary-box blue">
        <div class="summary-number"><?php echo count($attendance_data); ?></div>
        <div class="summary-label">Total Students</div>
    </div>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div class="card-title" style="margin:0; border:none; padding:0;">
            <?php echo htmlspecialchars($class_info['grade_level'] . ' — ' . $class_info['class_name']
                . ' | ' . $subject_info['subject_name']
                . ' | ' . date('d M Y', strtotime($selected_date))); ?>
        </div>
        <button id="print-btn" class="btn btn-print btn-sm no-print">Print</button>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Status</th>
                    <th class="no-print">Marked By</th>
                    <th class="no-print">Marked At</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attendance_data as $i => $row): ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td><span style="font-family:monospace;"><?php echo htmlspecialchars($row['student_code']); ?></span></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td>
                        <?php if ($row['status'] === 'present'): ?>
                            <span class="badge badge-present">Present</span>
                        <?php elseif ($row['status'] === 'absent'): ?>
                            <span class="badge badge-absent">Absent</span>
                        <?php else: ?>
                            <span style="color:#7f8c8d; font-size:12px;">Not Marked</span>
                        <?php endif; ?>
                    </td>
                    <td class="no-print"><?php echo htmlspecialchars($row['marked_by'] ?? '—'); ?></td>
                    <td class="no-print">
                        <?php echo $row['marked_at']
                            ? date('d M Y H:i', strtotime($row['marked_at']))
                            : '—'; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($selected_class_id > 0 && $selected_subject_id > 0): ?>
    <div class="alert alert-info">No attendance data found for the selected filters.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
