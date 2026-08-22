<?php
// ============================================================
// admin/teachers/assign_classes.php — Assign class-subject pairs
//
// Shows every class-subject combination that exists in the system.
// Admin ticks the ones this teacher is responsible for.
//
// How the data works:
//   - class_subjects stores which subjects belong to which class
//   - teacher_assignments stores which teacher handles which
//     class+subject combination
//   - Ticking a checkbox on this page adds a row to teacher_assignments
//   - Unticking removes it
// ============================================================

require_once __DIR__ . '/../../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Assign Classes to Teacher';
$message    = '';
$msg_type   = '';

$teacher_id = (int) ($_GET['teacher_id'] ?? 0);
if ($teacher_id === 0) {
    header('Location: ' . BASE_URL . '/admin/teachers/list_teachers.php');
    exit;
}

// Load the teacher record
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = :id");
$stmt->execute([':id' => $teacher_id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    header('Location: ' . BASE_URL . '/admin/teachers/list_teachers.php');
    exit;
}

// Show a message if we just added this teacher
if (isset($_GET['added'])) {
    $message  = 'Teacher added successfully. Now assign their class responsibilities below.';
    $msg_type = 'success';
}

// Build the full list of class-subject combinations available in the system.
// We join classes → class_subjects → subjects to get each pair.
$all_assignments = $pdo->query(
    "SELECT
        cs.class_id,
        cs.subject_id,
        c.class_name,
        c.grade_level,
        s.subject_name
     FROM class_subjects cs
     JOIN classes  c ON c.id = cs.class_id
     JOIN subjects s ON s.id = cs.subject_id
     WHERE c.is_active = 1 AND s.is_active = 1
     ORDER BY c.grade_level ASC, c.class_name ASC, s.subject_name ASC"
)->fetchAll();

// Find which class-subject pairs this teacher is already assigned to.
// We store them as "classId_subjectId" strings for easy lookup.
$existing_stmt = $pdo->prepare(
    "SELECT class_id, subject_id FROM teacher_assignments WHERE teacher_id = :teacher_id"
);
$existing_stmt->execute([':teacher_id' => $teacher_id]);
$existing_rows = $existing_stmt->fetchAll();

// Build a lookup set: "classId_subjectId" => true
$assigned_set = [];
foreach ($existing_rows as $row) {
    $assigned_set[$row['class_id'] . '_' . $row['subject_id']] = true;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Each checked checkbox sends a value like "classId_subjectId"
    $selected = $_POST['assignments'] ?? [];

    // Remove all current assignments for this teacher, then insert fresh ones.
    // This is simpler and safer than trying to diff old vs new.
    $pdo->prepare("DELETE FROM teacher_assignments WHERE teacher_id = :id")
        ->execute([':id' => $teacher_id]);

    if (!empty($selected)) {
        $insert = $pdo->prepare(
            "INSERT INTO teacher_assignments (teacher_id, class_id, subject_id)
             VALUES (:teacher_id, :class_id, :subject_id)"
        );
        foreach ($selected as $pair) {
            // Each $pair is "classId_subjectId" — split it to get the two IDs
            $parts = explode('_', $pair);
            if (count($parts) === 2) {
                $insert->execute([
                    ':teacher_id' => $teacher_id,
                    ':class_id'   => (int) $parts[0],
                    ':subject_id' => (int) $parts[1],
                ]);
            }
        }
    }

    // Rebuild the assigned set to reflect the new state
    $assigned_set = [];
    foreach ($selected as $pair) {
        $assigned_set[$pair] = true;
    }

    $message  = 'Class assignments updated successfully for ' . htmlspecialchars($teacher['full_name']) . '.';
    $msg_type = 'success';
}

// Group the available assignments by class for a cleaner display
$grouped = [];
foreach ($all_assignments as $row) {
    $class_label = $row['grade_level'] . ' — ' . $row['class_name'];
    $grouped[$class_label][] = $row;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<h1 class="page-title">
    Assign Classes —
    <span style="font-size:16px; color:#7f8c8d; font-weight:normal;">
        <?php echo htmlspecialchars($teacher['full_name']); ?>
    </span>
</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $msg_type; ?>"><?php echo $message; ?></div>
<?php endif; ?>

<form method="POST" action="">

    <div class="card">
        <div class="card-title">Class and Subject Responsibilities</div>
        <p style="color:#7f8c8d; font-size:13px; margin-bottom:18px;">
            Tick every class and subject combination that this teacher is responsible for.
            These assignments control which attendance sheets and exam mark entry forms
            the teacher can access.
        </p>

        <?php if (empty($grouped)): ?>
            <p style="color:#e67e22;">
                No class-subject combinations exist yet.
                First <a href="<?php echo BASE_URL; ?>/admin/classes/list_classes.php">create classes and assign subjects to them</a>.
            </p>
        <?php else: ?>
            <?php foreach ($grouped as $class_label => $subjects): ?>
                <div style="margin-bottom: 20px;">
                    <div style="font-weight:bold; color:#1a3a5c; margin-bottom:8px; font-size:14px;">
                        <?php echo htmlspecialchars($class_label); ?>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px; padding-left: 12px;">
                        <?php foreach ($subjects as $row):
                            $pair_key = $row['class_id'] . '_' . $row['subject_id'];
                            $is_assigned = isset($assigned_set[$pair_key]);
                        ?>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; padding:8px 10px; border:1px solid #dde2e8; border-radius:4px; background:<?php echo $is_assigned ? '#eaf4fb' : '#fff'; ?>;">
                                <input
                                    type="checkbox"
                                    name="assignments[]"
                                    value="<?php echo $pair_key; ?>"
                                    <?php echo $is_assigned ? 'checked' : ''; ?>
                                >
                                <?php echo htmlspecialchars($row['subject_name']); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div style="display:flex; gap:10px; margin-bottom:30px;">
        <button type="submit" class="btn btn-primary">Save Assignments</button>
        <a href="<?php echo BASE_URL; ?>/admin/teachers/edit_teacher.php?id=<?php echo $teacher_id; ?>"
           class="btn btn-secondary">Edit Profile</a>
        <a href="<?php echo BASE_URL; ?>/admin/teachers/list_teachers.php"
           class="btn btn-secondary">Back to Teachers</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
