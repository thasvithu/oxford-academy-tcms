<?php
// ============================================================
// admin/students/edit_student.php — Edit student profile
//
// Admin can update all profile fields, change class enrollments,
// reset the login password, and deactivate the student.
// Deactivating a student also deactivates their login account.
// ============================================================

require_once __DIR__ . '/../../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Edit Student';
$errors     = [];
$message    = '';
$msg_type   = '';

$student_id = (int) ($_GET['id'] ?? 0);
if ($student_id === 0) {
    header('Location: ' . BASE_URL . '/admin/students/list_students.php');
    exit;
}

// Load the existing student record
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
$stmt->execute([':id' => $student_id]);
$student = $stmt->fetch();

if (!$student) {
    header('Location: ' . BASE_URL . '/admin/students/list_students.php');
    exit;
}

// Fetch all active classes
$all_classes = $pdo->query(
    "SELECT id, class_name, grade_level FROM classes WHERE is_active = 1 ORDER BY grade_level, class_name"
)->fetchAll();

// Find which classes the student is currently enrolled in
$enrolled_stmt = $pdo->prepare(
    "SELECT class_id FROM student_classes WHERE student_id = :student_id"
);
$enrolled_stmt->execute([':student_id' => $student_id]);
$enrolled_class_ids = $enrolled_stmt->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = trim($_POST['full_name']      ?? '');
    $date_of_birth    = trim($_POST['date_of_birth']  ?? '');
    $address          = trim($_POST['address']         ?? '');
    $guardian_name    = trim($_POST['guardian_name']  ?? '');
    $guardian_phone   = trim($_POST['guardian_phone'] ?? '');
    $guardian_email   = trim($_POST['guardian_email'] ?? '');
    $enrolled_date    = trim($_POST['enrolled_date']  ?? '');
    $is_active        = isset($_POST['is_active']) ? 1 : 0;
    $new_password     = trim($_POST['new_password'] ?? '');
    $selected_classes = array_map('intval', $_POST['class_ids'] ?? []);

    // Validation
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }
    if (empty($enrolled_date)) {
        $errors[] = 'Enrolled date is required.';
    }
    if (!empty($guardian_email) && !filter_var($guardian_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Guardian email address is not valid.';
    }
    if (!empty($new_password) && strlen($new_password) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    }
    if (empty($selected_classes)) {
        $errors[] = 'The student must be enrolled in at least one class.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Update student profile
            $update = $pdo->prepare(
                "UPDATE students SET
                    full_name      = :name,
                    date_of_birth  = :dob,
                    address        = :address,
                    guardian_name  = :g_name,
                    guardian_phone = :g_phone,
                    guardian_email = :g_email,
                    enrolled_date  = :enrolled,
                    is_active      = :active
                 WHERE id = :id"
            );
            $update->execute([
                ':name'     => $full_name,
                ':dob'      => !empty($date_of_birth) ? $date_of_birth : null,
                ':address'  => !empty($address)       ? $address       : null,
                ':g_name'   => !empty($guardian_name) ? $guardian_name : null,
                ':g_phone'  => !empty($guardian_phone)? $guardian_phone: null,
                ':g_email'  => !empty($guardian_email)? $guardian_email: null,
                ':enrolled' => $enrolled_date,
                ':active'   => $is_active,
                ':id'       => $student_id,
            ]);

            // Update class enrollments: remove all existing, then add the selected ones
            $pdo->prepare("DELETE FROM student_classes WHERE student_id = :id")
                ->execute([':id' => $student_id]);

            $enroll = $pdo->prepare(
                "INSERT INTO student_classes (student_id, class_id, enrolled_date)
                 VALUES (:student_id, :class_id, :enrolled_date)"
            );
            foreach ($selected_classes as $class_id) {
                $enroll->execute([
                    ':student_id'    => $student_id,
                    ':class_id'      => $class_id,
                    ':enrolled_date' => $enrolled_date,
                ]);
            }

            // Sync the login account's active status with the student's status
            $pdo->prepare(
                "UPDATE users SET is_active = :active WHERE linked_id = :linked AND role = 'student'"
            )->execute([':active' => $is_active, ':linked' => $student_id]);

            // Reset password only if a new one was provided
            if (!empty($new_password)) {
                $hashed = password_hash($new_password, PASSWORD_BCRYPT);
                $pdo->prepare(
                    "UPDATE users SET password_hash = :hash WHERE linked_id = :linked AND role = 'student'"
                )->execute([':hash' => $hashed, ':linked' => $student_id]);
            }

            $pdo->commit();

            $enrolled_class_ids = $selected_classes;
            $message  = 'Student profile updated successfully.';
            $msg_type = 'success';

            // Reload to show updated data
            $stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
            $stmt->execute([':id' => $student_id]);
            $student = $stmt->fetch();

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'A database error occurred: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<h1 class="page-title">
    Edit Student —
    <span style="font-size:16px; color:#7f8c8d; font-weight:normal;">
        <?php echo htmlspecialchars($student['student_code']); ?>
    </span>
</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $msg_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): echo '<div>' . htmlspecialchars($err) . '</div>'; endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="">

    <div class="card">
        <div class="card-title">Personal Details</div>
        <div class="form-row">
            <div class="form-group">
                <label for="full_name">Full Name <span style="color:#e74c3c;">*</span></label>
                <input type="text" id="full_name" name="full_name"
                    value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth"
                    value="<?php echo htmlspecialchars($student['date_of_birth'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="enrolled_date">Enrollment Date <span style="color:#e74c3c;">*</span></label>
                <input type="date" id="enrolled_date" name="enrolled_date"
                    value="<?php echo htmlspecialchars($student['enrolled_date']); ?>" required>
            </div>
            <div class="form-group" style="padding-top:28px;">
                <label>
                    <input type="checkbox" name="is_active" value="1"
                        <?php echo $student['is_active'] ? 'checked' : ''; ?>>
                    &nbsp;Student is Active (uncheck to deactivate)
                </label>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Guardian / Parent Details</div>
        <div class="form-row">
            <div class="form-group">
                <label for="guardian_name">Guardian Name</label>
                <input type="text" id="guardian_name" name="guardian_name"
                    value="<?php echo htmlspecialchars($student['guardian_name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="guardian_phone">Guardian Phone</label>
                <input type="text" id="guardian_phone" name="guardian_phone"
                    value="<?php echo htmlspecialchars($student['guardian_phone'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="guardian_email">Guardian Email</label>
            <input type="email" id="guardian_email" name="guardian_email"
                value="<?php echo htmlspecialchars($student['guardian_email'] ?? ''); ?>">
        </div>
    </div>

    <div class="card">
        <div class="card-title">Class Enrollment <span style="color:#e74c3c;">*</span></div>
        <?php if (empty($all_classes)): ?>
            <p style="color:#e67e22;">No active classes found.</p>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px;">
                <?php foreach ($all_classes as $cls): ?>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; padding:8px; border:1px solid #dde2e8; border-radius:4px;">
                        <input
                            type="checkbox"
                            name="class_ids[]"
                            value="<?php echo $cls['id']; ?>"
                            <?php echo in_array($cls['id'], (array)($enrolled_class_ids)) ? 'checked' : ''; ?>
                        >
                        <?php echo htmlspecialchars($cls['grade_level'] . ' — ' . $cls['class_name']); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title">Reset Password (optional)</div>
        <div class="form-row">
            <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?php echo htmlspecialchars($student['student_code']); ?>" disabled
                    style="background:#f0f2f5; color:#7f8c8d;">
            </div>
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password"
                    placeholder="Leave blank to keep current password">
            </div>
        </div>
    </div>

    <div style="display:flex; gap:10px; margin-bottom:30px;">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="<?php echo BASE_URL; ?>/admin/students/view_student.php?id=<?php echo $student_id; ?>" class="btn btn-secondary">View Profile</a>
        <a href="<?php echo BASE_URL; ?>/admin/students/list_students.php" class="btn btn-secondary">Back to List</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
