<?php
// ============================================================
// admin/manage_users.php — User account management
//
// Admin can view all user accounts, see their status, and
// activate or deactivate any account. New teacher and student
// accounts are created automatically when their profiles are
// added in Sprints 2 and 3. Self-registration is not allowed.
// ============================================================

require_once __DIR__ . '/../config/db.php';

$required_role = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo        = get_db_connection();
$page_title = 'Manage User Accounts';
$message    = '';
$msg_type   = '';

// Handle activate / deactivate toggle
// The admin clicks a button which submits a POST with the user's ID
// and the desired new status (1 = active, 0 = inactive).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user_id'])) {
    $toggle_id     = (int) $_POST['toggle_user_id'];
    $new_status    = (int) $_POST['new_status'];

    // Prevent the admin from deactivating their own account
    if ($toggle_id === (int) $_SESSION['user_id']) {
        $message  = 'You cannot deactivate your own account.';
        $msg_type = 'error';
    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET is_active = :status WHERE id = :id"
        );
        $stmt->execute([':status' => $new_status, ':id' => $toggle_id]);

        $message  = $new_status === 1 ? 'Account activated successfully.' : 'Account deactivated successfully.';
        $msg_type = 'success';
    }
}

// Fetch all users with their linked name (from teachers or students table)
// We use LEFT JOINs so admin accounts (no linked record) still appear.
$users = $pdo->query(
    "SELECT
        u.id,
        u.username,
        u.role,
        u.is_active,
        u.created_at,
        COALESCE(t.full_name, s.full_name, 'Administrator') AS full_name
     FROM users u
     LEFT JOIN teachers t ON t.id = u.linked_id AND u.role = 'teacher'
     LEFT JOIN students s ON s.id = u.linked_id AND u.role = 'student'
     ORDER BY u.role, u.username"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-title">Manage User Accounts</h1>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $msg_type; ?>"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-title">All User Accounts</div>
    <p style="color:#7f8c8d; font-size:13px; margin-bottom:16px;">
        Teacher and student accounts are created automatically when their profiles are added.
        Use this page to activate or deactivate accounts as needed.
    </p>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Created</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="7" style="text-align:center; color:#7f8c8d;">No user accounts found.</td>
                </tr>
                <?php endif; ?>

                <?php foreach ($users as $index => $user): ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                    <td>
                        <?php
                        $role_labels = [
                            'admin'   => 'Administrator',
                            'teacher' => 'Teacher',
                            'student' => 'Student / Parent',
                        ];
                        echo $role_labels[$user['role']] ?? ucfirst($user['role']);
                        ?>
                    </td>
                    <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                    <td>
                        <?php if ($user['is_active']): ?>
                            <span class="badge badge-active">Active</span>
                        <?php else: ?>
                            <span class="badge badge-inactive">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($user['id'] !== (int) $_SESSION['user_id']): ?>
                            <form method="POST" action="" style="display:inline;">
                                <input type="hidden" name="toggle_user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="new_status"     value="<?php echo $user['is_active'] ? 0 : 1; ?>">
                                <button
                                    type="submit"
                                    class="btn btn-sm <?php echo $user['is_active'] ? 'btn-danger' : 'btn-success'; ?> confirm-action"
                                    data-message="<?php echo $user['is_active'] ? 'Deactivate this account?' : 'Activate this account?'; ?>"
                                >
                                    <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="font-size:12px; color:#7f8c8d;">Your account</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
