<?php
// ============================================================
// teacher/attendance/mark_attendance.php — Daily attendance
//
// Two-step page:
//   Step 1: Teacher selects class, subject, and date.
//   Step 2: A checklist of all students in that class appears.
//           If attendance was already marked for this date,
//           the existing records are loaded so the teacher can
//           correct them if needed.
//
// On submit: existing records for that class+subject+date are
// deleted and fresh ones are inserted. This avoids duplicate-key
// errors and makes editing straightforward.
// ============================================================

require_once __DIR__ . '/../../config/db.php';

$required_role = 'teacher';
require_once __DIR__ . '/../../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Mark Attendance';
$teacher_id = $_SESSION['linked_id'];

$message  = '';
$msg_type = '';

// Load all class-subject assignments for this teacher (used in the filter form)
$assignments_stmt = $pdo->prepare(
    "SELECT
        ta.class_id,
        ta.subject_id,
        c.class_name,
        c.grade_level,
        s.subject_name
     FROM teacher_assignments ta
     JOIN classes  c ON c.id = ta.class_id
     JOIN subjects s ON s.id = ta.subject_id
     WHERE ta.teacher_id = :teacher_id
     ORDER BY c.grade_level, c.class_name, s.subject_name"
);
$assignments_stmt->execute([':teacher_id' => $teacher_id]);
$my_assignments = $assignments_stmt->fetchAll();

// Read filter values from the URL (set by the Step 1 form)
$selected_class_id   = (int) ($_GET['class_id']   ?? 0);
$selected_subject_id = (int) ($_GET['subject_id'] ?? 0);
$selected_date       = $_GET['att_date'] ?? date('Y-m-d');

// Verify the teacher is actually assigned to this class+subject
// before loading any data. Prevents URL manipulation.
$is_authorised = false;
foreach ($my_assignments as $a) {
    if ((int)$a['class_id'] === $selected_class_id && (int)$a['subject_id'] === $selected_subject_id) {
        $is_authorised = true;
        break;
    }
}

$students          = [];
$existing_status   = [];  // [student_id => 'present'|'absent']
$already_marked    = false;
$class_info        = null;
$subject_info      = null;

if ($selected_class_id > 0 && $selected_subject_id > 0 && $is_authorised) {

    // Load class and subject names for display
    $class_info = $pdo->prepare("SELECT class_name, grade_level FROM classes WHERE id = :id");
    $class_info->execute([':id' => $selected_class_id]);
    $class_info = $class_info->fetch();

    $subject_info = $pdo->prepare("SELECT subject_name FROM subjects WHERE id = :id");
    $subject_info->execute([':id' => $selected_subject_id]);
    $subject_info = $subject_info->fetch();

    // Fetch all active students enrolled in this class
    $student_stmt = $pdo->prepare(
        "SELECT s.id, s.student_code, s.full_name
         FROM students s
         JOIN student_classes sc ON sc.student_id = s.id
         WHERE sc.class_id = :class_id AND s.is_active = 1
         ORDER BY s.full_name ASC"
    );
    $student_stmt->execute([':class_id' => $selected_class_id]);
    $students = $student_stmt->fetchAll();

    // Check if attendance was already marked for this class+subject+date
    $check_stmt = $pdo->prepare(
        "SELECT student_id, status FROM attendance
         WHERE class_id = :class_id AND subject_id = :subject_id AND attendance_date = :date"
    );
    $check_stmt->execute([
        ':class_id'   => $selected_class_id,
        ':subject_id' => $selected_subject_id,
        ':date'       => $selected_date,
    ]);
    $existing_records = $check_stmt->fetchAll();

    if (!empty($existing_records)) {
        $already_marked = true;
        foreach ($existing_records as $rec) {
            $existing_status[$rec['student_id']] = $rec['status'];
        }
    }
}

// Handle attendance form submission (Step 2 → save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $post_class_id   = (int) $_POST['class_id'];
    $post_subject_id = (int) $_POST['subject_id'];
    $post_date       = $_POST['att_date'];

    // Re-verify the teacher owns this class+subject before saving
    $authorised_post = false;
    foreach ($my_assignments as $a) {
        if ((int)$a['class_id'] === $post_class_id && (int)$a['subject_id'] === $post_subject_id) {
            $authorised_post = true;
            break;
        }
    }

    if ($authorised_post && !empty($post_date)) {
        // Delete existing records for this class+subject+date, then insert fresh
        $pdo->prepare(
            "DELETE FROM attendance
             WHERE class_id = :class_id AND subject_id = :subject_id AND attendance_date = :date"
        )->execute([
            ':class_id'   => $post_class_id,
            ':subject_id' => $post_subject_id,
            ':date'       => $post_date,
        ]);

        $insert = $pdo->prepare(
            "INSERT INTO attendance (student_id, class_id, subject_id, teacher_id, attendance_date, status)
             VALUES (:student_id, :class_id, :subject_id, :teacher_id, :date, :status)"
        );

        // The form sends each student's status as status[student_id] = 'present' or 'absent'
        $statuses = $_POST['status'] ?? [];
        foreach ($statuses as $stu_id => $status) {
            $status = ($status === 'present') ? 'present' : 'absent';
            $insert->execute([
                ':student_id' => (int) $stu_id,
                ':class_id'   => $post_class_id,
                ':subject_id' => $post_subject_id,
                ':teacher_id' => $teacher_id,
                ':date'       => $post_date,
                ':status'     => $status,
            ]);
        }

        $message  = 'Attendance saved successfully for ' . date('d M Y', strtotime($post_date)) . '.';
        $msg_type = 'success';

        // Redirect to the same filter view so the saved data is shown
        header('Location: ' . BASE_URL . '/teacher/attendance/mark_attendance.php'
            . '?class_id=' . $post_class_id
            . '&subject_id=' . $post_subject_id
            . '&att_date=' . $post_date
            . '&saved=1');
        exit;
    }
}

// Show saved message after redirect
if (isset($_GET['saved'])) {
    $message  = 'Attendance saved successfully.';
    $msg_type = 'success';
    $already_marked = true;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<h1 class="page-title">Mark Attendance</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $msg_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<!-- Step 1: Filter form -->
<div class="card">
    <div class="card-title">Select Class, Subject and Date</div>
    <form method="GET" action="">
        <div class="form-row">
            <div class="form-group">
                <label for="class_subject">Class and Subject</label>
                <select id="class_subject" name="" onchange="updateSelects(this)">
                    <option value="">— Select —</option>
                    <?php foreach ($my_assignments as $a):
                        $val = $a['class_id'] . '_' . $a['subject_id'];
                        $selected = ($selected_class_id === (int)$a['class_id'] && $selected_subject_id === (int)$a['subject_id'])
                            ? 'selected' : '';
                    ?>
                        <option value="<?php echo $val; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($a['grade_level'] . ' — ' . $a['class_name'] . ' | ' . $a['subject_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <!-- Hidden fields that carry the actual values to the server -->
                <input type="hidden" id="class_id"   name="class_id"   value="<?php echo $selected_class_id; ?>">
                <input type="hidden" id="subject_id" name="subject_id" value="<?php echo $selected_subject_id; ?>">
            </div>
            <div class="form-group">
                <label for="att_date">Date</label>
                <input type="date" id="att_date" name="att_date"
                    value="<?php echo htmlspecialchars($selected_date); ?>"
                    max="<?php echo date('Y-m-d'); ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Load Students</button>
    </form>
</div>

<script>
// When the combined dropdown changes, split the value and populate
// the two hidden fields (class_id and subject_id)
function updateSelects(selectEl) {
    var parts = selectEl.value.split('_');
    document.getElementById('class_id').value   = parts[0] || '';
    document.getElementById('subject_id').value = parts[1] || '';
}
</script>

<!-- Step 2: Attendance checklist (only shown when a class+subject+date is selected) -->
<?php if ($selected_class_id > 0 && $selected_subject_id > 0 && $is_authorised && !empty($students)): ?>

<form method="POST" action="">
    <input type="hidden" name="class_id"      value="<?php echo $selected_class_id; ?>">
    <input type="hidden" name="subject_id"    value="<?php echo $selected_subject_id; ?>">
    <input type="hidden" name="att_date"      value="<?php echo htmlspecialchars($selected_date); ?>">
    <input type="hidden" name="save_attendance" value="1">

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
            <div class="card-title" style="margin:0; border:none; padding:0;">
                <?php echo htmlspecialchars($class_info['grade_level'] . ' — ' . $class_info['class_name']); ?>
                &nbsp;|&nbsp;
                <?php echo htmlspecialchars($subject_info['subject_name']); ?>
                &nbsp;&mdash;&nbsp;
                <?php echo date('d M Y', strtotime($selected_date)); ?>
            </div>
            <?php if ($already_marked): ?>
                <span class="badge badge-active" style="font-size:13px;">Already Marked — Editing</span>
            <?php else: ?>
                <span class="badge badge-absent" style="font-size:13px;">Not Yet Marked</span>
            <?php endif; ?>
        </div>

        <!-- Quick mark-all buttons -->
        <div class="no-print" style="margin-bottom:14px; display:flex; gap:8px;">
            <button type="button" class="btn btn-sm btn-success" onclick="markAll('present')">Mark All Present</button>
            <button type="button" class="btn btn-sm btn-danger"  onclick="markAll('absent')">Mark All Absent</button>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student ID</th>
                        <th>Full Name</th>
                        <th style="text-align:center;">Present</th>
                        <th style="text-align:center;">Absent</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $i => $stu):
                        // Default to 'present' if not yet marked; use existing value if already marked
                        $current_status = $existing_status[$stu['id']] ?? 'present';
                    ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><span style="font-family:monospace;"><?php echo htmlspecialchars($stu['student_code']); ?></span></td>
                        <td><?php echo htmlspecialchars($stu['full_name']); ?></td>
                        <td style="text-align:center;">
                            <input type="radio"
                                name="status[<?php echo $stu['id']; ?>]"
                                value="present"
                                <?php echo ($current_status === 'present') ? 'checked' : ''; ?>>
                        </td>
                        <td style="text-align:center;">
                            <input type="radio"
                                name="status[<?php echo $stu['id']; ?>]"
                                value="absent"
                                <?php echo ($current_status === 'absent') ? 'checked' : ''; ?>>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px;">
            <button type="submit" class="btn btn-primary">
                <?php echo $already_marked ? 'Update Attendance' : 'Save Attendance'; ?>
            </button>
        </div>
    </div>
</form>

<script>
// Marks all radio buttons in the table to the given status
function markAll(status) {
    var radios = document.querySelectorAll('input[type="radio"][value="' + status + '"]');
    radios.forEach(function(r) { r.checked = true; });
}
</script>

<?php elseif ($selected_class_id > 0 && $selected_subject_id > 0 && $is_authorised && empty($students)): ?>
    <div class="alert alert-warning">No active students are enrolled in this class yet.</div>

<?php elseif ($selected_class_id > 0 && !$is_authorised): ?>
    <div class="alert alert-error">You are not assigned to this class and subject combination.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
