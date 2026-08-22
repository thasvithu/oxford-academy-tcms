<?php
// ============================================================
// teacher/dashboard.php — Teacher home page
//
// Shows the teacher their assigned classes and quick links
// to mark attendance and enter exam results.
// ============================================================

require_once __DIR__ . '/../config/db.php';

$required_role = 'teacher';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Teacher Dashboard';
$teacher_id = $_SESSION['linked_id'];

// Get the classes and subjects this teacher is assigned to
$stmt = $pdo->prepare(
    "SELECT c.class_name, c.grade_level, s.subject_name, ta.id AS assignment_id
     FROM teacher_assignments ta
     JOIN classes  c ON c.id = ta.class_id
     JOIN subjects s ON s.id = ta.subject_id
     WHERE ta.teacher_id = :teacher_id
     ORDER BY c.grade_level, c.class_name"
);
$stmt->execute([':teacher_id' => $teacher_id]);
$assignments = $stmt->fetchAll();

// Count how many students are across all assigned classes
$count_stmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT sc.student_id) AS total
     FROM teacher_assignments ta
     JOIN student_classes sc ON sc.class_id = ta.class_id
     WHERE ta.teacher_id = :teacher_id"
);
$count_stmt->execute([':teacher_id' => $teacher_id]);
$total_students = $count_stmt->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></h1>

<div class="summary-grid">
    <div class="summary-box blue">
        <div class="summary-number"><?php echo count($assignments); ?></div>
        <div class="summary-label">Assigned Classes</div>
    </div>
    <div class="summary-box green">
        <div class="summary-number"><?php echo $total_students; ?></div>
        <div class="summary-label">Total Students</div>
    </div>
</div>

<div class="card">
    <div class="card-title">Quick Actions</div>
    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
        <a href="<?php echo BASE_URL; ?>/teacher/attendance/mark_attendance.php" class="btn btn-primary">
            Mark Today's Attendance
        </a>
        <a href="<?php echo BASE_URL; ?>/teacher/results/enter_marks.php" class="btn btn-success">
            Enter Exam Marks
        </a>
        <a href="<?php echo BASE_URL; ?>/teacher/my_students.php" class="btn btn-secondary">
            View My Students
        </a>
    </div>
</div>

<div class="card">
    <div class="card-title">My Assigned Classes</div>

    <?php if (empty($assignments)): ?>
        <p style="color:#7f8c8d;">No classes have been assigned to you yet. Please contact the administrator.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Class</th>
                        <th>Grade Level</th>
                        <th>Subject</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $index => $row): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($row['class_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['grade_level']); ?></td>
                        <td><?php echo htmlspecialchars($row['subject_name']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
