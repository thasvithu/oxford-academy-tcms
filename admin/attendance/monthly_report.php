<?php
// ============================================================
// admin/attendance/monthly_report.php — Monthly attendance report
//
// Shows a cross-tab (matrix) report for one class in one month:
//   - Rows: each student enrolled in the class
//   - Columns: each subject taught in the class
//   - Each cell: present / total days and percentage
//
// This view makes it easy to spot students who are frequently
// absent in specific subjects.
//
// The percentage is calculated in PHP:
//   percentage = (present_days / total_days) * 100
// ============================================================

require_once __DIR__ . '/../../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Monthly Attendance Report';

// Read filter values
$selected_class_id = (int) ($_GET['class_id']    ?? 0);
$selected_month    = $_GET['month'] ?? date('Y-m');  // format: YYYY-MM

// Derive the first and last day of the selected month
$month_start = $selected_month . '-01';
$month_end   = date('Y-m-t', strtotime($month_start));  // t = last day of month

// Load classes for the filter dropdown
$classes = $pdo->query(
    "SELECT id, class_name, grade_level FROM classes WHERE is_active = 1 ORDER BY grade_level, class_name"
)->fetchAll();

$subjects      = [];
$students      = [];
$report_data   = [];  // [student_id][subject_id] = ['present' => X, 'total' => Y]
$class_info    = null;

if ($selected_class_id > 0) {
    $class_info = $pdo->prepare("SELECT class_name, grade_level FROM classes WHERE id = :id");
    $class_info->execute([':id' => $selected_class_id]);
    $class_info = $class_info->fetch();

    // Get all subjects taught in this class
    $sub_stmt = $pdo->prepare(
        "SELECT s.id, s.subject_name
         FROM subjects s
         JOIN class_subjects cs ON cs.subject_id = s.id
         WHERE cs.class_id = :class_id AND s.is_active = 1
         ORDER BY s.subject_name"
    );
    $sub_stmt->execute([':class_id' => $selected_class_id]);
    $subjects = $sub_stmt->fetchAll();

    // Get all active students enrolled in this class
    $stu_stmt = $pdo->prepare(
        "SELECT s.id, s.student_code, s.full_name
         FROM students s
         JOIN student_classes sc ON sc.student_id = s.id
         WHERE sc.class_id = :class_id AND s.is_active = 1
         ORDER BY s.full_name ASC"
    );
    $stu_stmt->execute([':class_id' => $selected_class_id]);
    $students = $stu_stmt->fetchAll();

    // Fetch all attendance records for this class in the selected month.
    // We load all records at once and then organise them in PHP to avoid
    // running a separate query for every student+subject combination.
    $att_stmt = $pdo->prepare(
        "SELECT student_id, subject_id, status
         FROM attendance
         WHERE class_id = :class_id
           AND attendance_date BETWEEN :start AND :end"
    );
    $att_stmt->execute([
        ':class_id' => $selected_class_id,
        ':start'    => $month_start,
        ':end'      => $month_end,
    ]);
    $all_records = $att_stmt->fetchAll();

    // Organise records into the report_data matrix.
    // For each row: increment total count; increment present count if status = 'present'.
    foreach ($all_records as $rec) {
        $sid = $rec['student_id'];
        $bid = $rec['subject_id'];

        if (!isset($report_data[$sid][$bid])) {
            $report_data[$sid][$bid] = ['present' => 0, 'total' => 0];
        }

        $report_data[$sid][$bid]['total']++;
        if ($rec['status'] === 'present') {
            $report_data[$sid][$bid]['present']++;
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<h1 class="page-title">Monthly Attendance Report</h1>

<!-- Filter form -->
<div class="card no-print">
    <form method="GET" action="">
        <div class="form-row">
            <div class="form-group">
                <label for="class_id">Class</label>
                <select id="class_id" name="class_id">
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
                <label for="month">Month</label>
                <input type="month" id="month" name="month"
                    value="<?php echo htmlspecialchars($selected_month); ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Generate Report</button>
    </form>
</div>

<?php if ($selected_class_id > 0 && $class_info): ?>

<?php if (empty($students)): ?>
    <div class="alert alert-info">No students enrolled in this class.</div>
<?php elseif (empty($subjects)): ?>
    <div class="alert alert-info">No subjects assigned to this class.</div>
<?php else: ?>

<!-- Print header -->
<div style="display:none;" class="print-header">
    <h2 style="text-align:center; margin-bottom:4px;">Oxford Academy</h2>
    <h3 style="text-align:center; margin-bottom:4px;">Monthly Attendance Report</h3>
    <p style="text-align:center;">
        <?php echo htmlspecialchars($class_info['grade_level'] . ' — ' . $class_info['class_name']); ?>
        &nbsp;|&nbsp;
        <?php echo date('F Y', strtotime($month_start)); ?>
    </p>
</div>
<style> @media print { .print-header { display:block !important; } } </style>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div class="card-title" style="margin:0; border:none; padding:0;">
            <?php echo htmlspecialchars($class_info['grade_level'] . ' — ' . $class_info['class_name']); ?>
            &nbsp;|&nbsp; <?php echo date('F Y', strtotime($month_start)); ?>
        </div>
        <button id="print-btn" class="btn btn-print btn-sm no-print">Print Report</button>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student</th>
                    <!-- One column per subject -->
                    <?php foreach ($subjects as $sub): ?>
                        <th style="text-align:center; min-width:110px;">
                            <?php echo htmlspecialchars($sub['subject_name']); ?>
                        </th>
                    <?php endforeach; ?>
                    <th style="text-align:center;">Overall %</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $i => $stu):
                    $student_total   = 0;
                    $student_present = 0;
                ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($stu['full_name']); ?></strong><br>
                        <small style="color:#7f8c8d;"><?php echo htmlspecialchars($stu['student_code']); ?></small>
                    </td>

                    <?php foreach ($subjects as $sub):
                        $cell    = $report_data[$stu['id']][$sub['id']] ?? ['present' => 0, 'total' => 0];
                        $present = $cell['present'];
                        $total   = $cell['total'];
                        $pct     = ($total > 0) ? round(($present / $total) * 100) : null;

                        // Add to student totals for the overall column
                        $student_total   += $total;
                        $student_present += $present;

                        // Colour-code: green ≥75%, orange 50-74%, red <50%, grey = no data
                        if ($pct === null) {
                            $cell_color = '#f0f2f5';
                            $text_color = '#7f8c8d';
                        } elseif ($pct >= 75) {
                            $cell_color = '#d4edda';
                            $text_color = '#155724';
                        } elseif ($pct >= 50) {
                            $cell_color = '#fff3cd';
                            $text_color = '#856404';
                        } else {
                            $cell_color = '#f8d7da';
                            $text_color = '#721c24';
                        }
                    ?>
                        <td style="text-align:center; background:<?php echo $cell_color; ?>; color:<?php echo $text_color; ?>;">
                            <?php if ($pct !== null): ?>
                                <strong><?php echo $pct; ?>%</strong><br>
                                <small><?php echo $present; ?>/<?php echo $total; ?></small>
                            <?php else: ?>
                                <span style="font-size:12px;">—</span>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>

                    <!-- Overall % column -->
                    <?php
                        $overall_pct = ($student_total > 0)
                            ? round(($student_present / $student_total) * 100)
                            : null;
                        $ov_color = ($overall_pct === null) ? '#f0f2f5'
                            : (($overall_pct >= 75) ? '#d4edda'
                            : (($overall_pct >= 50) ? '#fff3cd' : '#f8d7da'));
                        $ov_text  = ($overall_pct === null) ? '#7f8c8d'
                            : (($overall_pct >= 75) ? '#155724'
                            : (($overall_pct >= 50) ? '#856404' : '#721c24'));
                    ?>
                    <td style="text-align:center; font-weight:bold; background:<?php echo $ov_color; ?>; color:<?php echo $ov_text; ?>;">
                        <?php echo ($overall_pct !== null) ? $overall_pct . '%' : '—'; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p style="font-size:12px; color:#7f8c8d; margin-top:12px;" class="no-print">
        Colour guide:
        <span style="background:#d4edda; padding:2px 8px; border-radius:3px; color:#155724;">&#x2265;75% Good</span>
        <span style="background:#fff3cd; padding:2px 8px; border-radius:3px; color:#856404; margin-left:6px;">50–74% Average</span>
        <span style="background:#f8d7da; padding:2px 8px; border-radius:3px; color:#721c24; margin-left:6px;">&lt;50% Poor</span>
    </p>
</div>

<?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
