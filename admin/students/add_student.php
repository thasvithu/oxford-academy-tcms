<?php
// ============================================================
// admin/students/add_student.php — Register a new student
//
// This page does three things in a single database transaction:
//   1. Inserts the student profile into the 'students' table
//   2. Inserts their class enrollments into 'student_classes'
//   3. Creates their login account in the 'users' table
//
// The student's username is their auto-generated student code.
// A database transaction ensures all three inserts succeed or
// none of them are saved (atomic operation).
// ============================================================

require_once __DIR__ . '/../../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Register New Student';
$errors     = [];

// Fetch all active classes to display as enrollment checkboxes
$classes = $pdo->query(
    "SELECT id, class_name, grade_level FROM classes WHERE is_active = 1 ORDER BY grade_level, class_name"
)->fetchAll();

// -------------------------------------------------------
// Helper: generate the next student code (e.g., OXF2024001)
// -------------------------------------------------------
function generate_student_code($pdo) {
    $year   = date('Y');
    $prefix = 'OXF' . $year;

    // Find the last code issued this year
    $stmt = $pdo->prepare(
        "SELECT student_code FROM students
         WHERE student_code LIKE :prefix
         ORDER BY student_code DESC
         LIMIT 1"
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $last_code = $stmt->fetchColumn();

    if ($last_code) {
        // Extract the numeric part and increment by 1
        $last_number = (int) substr($last_code, strlen($prefix));
        $next_number = $last_number + 1;
    } else {
        $next_number = 1;
    }

    // Pad the number to 3 digits: 1 → 001, 12 → 012
    return $prefix . str_pad($next_number, 3, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize all form inputs
    $full_name      = trim($_POST['full_name']      ?? '');
    $date_of_birth  = trim($_POST['date_of_birth']  ?? '');
    $address        = trim($_POST['address']         ?? '');
    $guardian_name  = trim($_POST['guardian_name']  ?? '');
    $guardian_phone = trim($_POST['guardian_phone'] ?? '');
    $guardian_email = trim($_POST['guardian_email'] ?? '');
    $enrolled_date  = trim($_POST['enrolled_date']  ?? '');
    $password       = $_POST['password']             ?? '';
    $selected_classes = array_map('intval', $_POST['class_ids'] ?? []);

    // --- Validation ---
    if (empty($full_name)) {
        $errors[] = 'Full name is required.';
    }
    if (empty($enrolled_date)) {
        $errors[] = 'Enrolled date is required.';
    }
    if (empty($password)) {
        $errors[] = 'Initial login password is required.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if (!empty($guardian_email) && !filter_var($guardian_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Guardian email address is not valid.';
    }
    if (empty($selected_classes)) {
        $errors[] = 'Please enroll the student in at least one class.';
    }

    // If all validation passes, save to database
    if (empty($errors)) {
        $student_code    = generate_student_code($pdo);
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        // Use a transaction so that if any insert fails, all are rolled back.
        // This prevents a situation where a student record exists but has no login.
        try {
            $pdo->beginTransaction();

            // Step 1: Insert the student profile
            $stmt = $pdo->prepare(
                "INSERT INTO students
                    (student_code, full_name, date_of_birth, address,
                     guardian_name, guardian_phone, guardian_email, enrolled_date, is_active)
                 VALUES
                    (:code, :name, :dob, :address,
                     :g_name, :g_phone, :g_email, :enrolled, 1)"
            );
            $stmt->execute([
                ':code'     => $student_code,
                ':name'     => $full_name,
                ':dob'      => !empty($date_of_birth) ? $date_of_birth : null,
                ':address'  => !empty($address)       ? $address       : null,
                ':g_name'   => !empty($guardian_name) ? $guardian_name : null,
                ':g_phone'  => !empty($guardian_phone)? $guardian_phone: null,
                ':g_email'  => !empty($guardian_email)? $guardian_email: null,
                ':enrolled' => $enrolled_date,
            ]);

            $student_id = $pdo->lastInsertId();

            // Step 2: Enroll the student into the selected classes
            $enroll_stmt = $pdo->prepare(
                "INSERT INTO student_classes (student_id, class_id, enrolled_date)
                 VALUES (:student_id, :class_id, :enrolled_date)"
            );
            foreach ($selected_classes as $class_id) {
                $enroll_stmt->execute([
                    ':student_id'   => $student_id,
                    ':class_id'     => $class_id,
                    ':enrolled_date'=> $enrolled_date,
                ]);
            }

            // Step 3: Create the login account.
            // Username = student_code, role = 'student', linked_id = student's primary key.
            $user_stmt = $pdo->prepare(
                "INSERT INTO users (username, password_hash, role, linked_id, is_active)
                 VALUES (:username, :password_hash, 'student', :linked_id, 1)"
            );
            $user_stmt->execute([
                ':username'      => $student_code,
                ':password_hash' => $hashed_password,
                ':linked_id'     => $student_id,
            ]);

            $pdo->commit();

            // Redirect to the student list with a success message in the URL
            header('Location: ' . BASE_URL . '/admin/students/list_students.php?added=' . urlencode($student_code));
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'A database error occurred. Please try again. (' . $e->getMessage() . ')';
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';

// Show success message if redirected back after add
if (isset($_GET['added'])) {
    echo '<div class="alert alert-success">Student registered successfully. Student ID: <strong>'
        . htmlspecialchars($_GET['added']) . '</strong></div>';
}
?>

<h1 class="page-title">Register New Student</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
            <div><?php echo htmlspecialchars($err); ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" action="">

    <!-- Personal Details -->
    <div class="card">
        <div class="card-title">Personal Details</div>
        <div class="form-row">
            <div class="form-group">
                <label for="full_name">Full Name <span style="color:#e74c3c;">*</span></label>
                <input type="text" id="full_name" name="full_name"
                    value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                    placeholder="Student's full name" required>
            </div>
            <div class="form-group">
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth"
                    value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="2"
                placeholder="Home address"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="enrolled_date">Enrollment Date <span style="color:#e74c3c;">*</span></label>
                <input type="date" id="enrolled_date" name="enrolled_date"
                    value="<?php echo htmlspecialchars($_POST['enrolled_date'] ?? date('Y-m-d')); ?>" required>
            </div>
        </div>
    </div>

    <!-- Guardian / Parent Details -->
    <div class="card">
        <div class="card-title">Guardian / Parent Details</div>
        <div class="form-row">
            <div class="form-group">
                <label for="guardian_name">Guardian Name</label>
                <input type="text" id="guardian_name" name="guardian_name"
                    value="<?php echo htmlspecialchars($_POST['guardian_name'] ?? ''); ?>"
                    placeholder="Parent or guardian's name">
            </div>
            <div class="form-group">
                <label for="guardian_phone">Guardian Phone</label>
                <input type="text" id="guardian_phone" name="guardian_phone"
                    value="<?php echo htmlspecialchars($_POST['guardian_phone'] ?? ''); ?>"
                    placeholder="Contact number">
            </div>
        </div>
        <div class="form-group">
            <label for="guardian_email">Guardian Email</label>
            <input type="email" id="guardian_email" name="guardian_email"
                value="<?php echo htmlspecialchars($_POST['guardian_email'] ?? ''); ?>"
                placeholder="Optional email address">
        </div>
    </div>

    <!-- Class Enrollment -->
    <div class="card">
        <div class="card-title">Class Enrollment <span style="color:#e74c3c;">*</span></div>
        <p style="color:#7f8c8d; font-size:13px; margin-bottom:14px;">
            Select all classes this student is enrolling in.
        </p>

        <?php if (empty($classes)): ?>
            <p style="color:#e67e22;">
                No active classes found.
                <a href="<?php echo BASE_URL; ?>/admin/classes/add_class.php">Create a class first</a>.
            </p>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px;">
                <?php foreach ($classes as $cls): ?>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; padding:8px; border:1px solid #dde2e8; border-radius:4px;">
                        <input
                            type="checkbox"
                            name="class_ids[]"
                            value="<?php echo $cls['id']; ?>"
                            <?php echo in_array($cls['id'], $_POST['class_ids'] ?? []) ? 'checked' : ''; ?>
                        >
                        <?php echo htmlspecialchars($cls['grade_level'] . ' — ' . $cls['class_name']); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Login Account -->
    <div class="card">
        <div class="card-title">Login Account</div>
        <p style="color:#7f8c8d; font-size:13px; margin-bottom:14px;">
            The student's login username will be their auto-generated Student ID.
            Set an initial password below. The student should change it after first login.
        </p>
        <div class="form-row">
            <div class="form-group">
                <label>Username (Student ID)</label>
                <input type="text" value="Auto-generated on save (e.g., OXF<?php echo date('Y'); ?>001)" disabled
                    style="background:#f0f2f5; color:#7f8c8d;">
            </div>
            <div class="form-group">
                <label for="password">Initial Password <span style="color:#e74c3c;">*</span></label>
                <input type="password" id="password" name="password"
                    placeholder="Minimum 6 characters" required>
            </div>
        </div>
    </div>

    <div style="display:flex; gap:10px; margin-bottom:30px;">
        <button type="submit" class="btn btn-primary">Register Student</button>
        <a href="<?php echo BASE_URL; ?>/admin/students/list_students.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
