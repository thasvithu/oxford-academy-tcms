<?php
// ============================================================
// teacher/my_students.php — Students in the teacher's classes
//
// A teacher can only see students who are enrolled in the
// classes they are assigned to. This is enforced by joining
// teacher_assignments with student_classes in the query.
//
// The teacher can filter by a specific class to see the
// student list for one class at a time.
// ============================================================

require_once __DIR__ . '/../config/db.php';

$required_role = 'teacher';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'My Students';
$teacher_id = $_SESSION['linked_id'];

// Get all class-subject combinations assigned to this teacher
// so the teacher can filter the student list by class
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
     ORDER BY c.grade_level ASC, c.class_name ASC, s.subject_name ASC"
);
$assignments_stmt->execute([':teacher_id' => $teacher_id]);
$my_assignments = $assignments_stmt->fetchAll();

// Read the selected filter from the URL
$filter_class_id = (int) ($_GET['class_id'] ?? 0);

// Build the student query.
// We join student_classes with teacher_assignments to limit results
// to only the classes this teacher teaches.
// DISTINCT avoids duplicating a student who is in multiple
// subjects of the same class that the teacher handles.
if ($filter_class_id > 0) {
    $sql = "SELECT DISTINCT
                s.id,
                s.student_code,
                s.full_name,
                s.guardian_phone,
                c.class_name,
                c.grade_level
            FROM students s
            JOIN student_classes sc  ON sc.student_id = s.id
            JOIN classes         c   ON c.id = sc.class_id
            JOIN teacher_assignments ta ON ta.class_id = sc.class_id
                AND ta.teacher_id = :teacher_id
            WHERE s.is_active = 1
              AND sc.class_id  = :class_id
            ORDER BY s.full_name ASC";

    $params = [':teacher_id' => $teacher_id, ':class_id' => $filter_class_id];
} else {
    $sql = "SELECT DISTINCT
                s.id,
                s.student_code,
                s.full_name,
                s.guardian_phone,
                c.class_name,
                c.grade_level
            FROM students s
            JOIN student_classes sc  ON sc.student_id = s.id
            JOIN classes         c   ON c.id = sc.class_id
            JOIN teacher_assignments ta ON ta.class_id = sc.class_id
                AND ta.teacher_id = :teacher_id
            WHERE s.is_active = 1
            ORDER BY c.grade_level ASC, c.class_name ASC, s.full_name ASC";

    $params = [':teacher_id' => $teacher_id];
}

$student_stmt = $pdo->prepare($sql);
$student_stmt->execute($params);
$students = $student_stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">My Students</h1>

<!-- Class filter -->
<div class="card">
    <form method="GET" action="">
        <div class="form-row">
            <div class="form-group">
                <label for="class_id">Filter by Class</label>
                <select id="class_id" name="class_id" onchange="this.form.submit()">
                    <option value="0">— Show All My Classes —</option>
                    <?php
                    // Build unique class options from the teacher's assignments
                    $seen_classes = [];
                    foreach ($my_assignments as $a):
                        if (!in_array($a['class_id'], $seen_classes)):
                            $seen_classes[] = $a['class_id'];
                    ?>
                        <option value="<?php echo $a['class_id']; ?>"
                            <?php echo ($filter_class_id === (int)$a['class_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($a['grade_level'] . ' — ' . $a['class_name']); ?>
                        </option>
                    <?php
                        endif;
                    endforeach;
                    ?>
                </select>
            </div>
            <div class="form-group" style="padding-top:28px;">
                <span style="color:#7f8c8d; font-size:13px;">
                    <?php echo count($students); ?> student(s) found
                </span>
            </div>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">Student List</div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Class</th>
                    <th>Grade</th>
                    <th>Guardian Phone</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                <tr>
                    <td colspan="6" style="text-align:center; color:#7f8c8d;">
                        <?php if (empty($my_assignments)): ?>
                            No classes have been assigned to you yet. Please contact the administrator.
                        <?php else: ?>
                            No students found for the selected class.
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>

                <?php foreach ($students as $i => $stu): ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td>
                        <span style="font-family:monospace;">
                            <?php echo htmlspecialchars($stu['student_code']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($stu['full_name']); ?></td>
                    <td><?php echo htmlspecialchars($stu['class_name']); ?></td>
                    <td><?php echo htmlspecialchars($stu['grade_level']); ?></td>
                    <td><?php echo htmlspecialchars($stu['guardian_phone'] ?? '—'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
