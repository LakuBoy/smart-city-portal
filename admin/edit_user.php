<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_users.php");
    exit();
}

$user_id = (int) $_GET['id'];
$error = '';
$success = '';

// Fetch user data
$stmt = $db->preparedQuery(
    "SELECT * FROM users WHERE user_id = ?",
    [$user_id]
);

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: manage_users.php");
    exit();
}

// Fetch departments for dropdown
$departments = [];
$dept_stmt = $db->query("SELECT department_id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");
if ($dept_stmt) {
    $departments = $dept_stmt->fetch_all(MYSQLI_ASSOC);
}

/*
|--------------------------------------------------------------------------
| HANDLE UPDATE
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['full_name']);
    $phone     = trim($_POST['phone_number']);
    $role      = $_POST['user_role'];
    $status    = $_POST['status'];
    $password  = $_POST['password'] ?? '';
    $department_id = ($role === 'staff') ? ($_POST['department_id'] ?? null) : null;

    // Prevent admin from demoting or suspending themselves
    if ($user_id === (int) $_SESSION['user_id'] &&
        ($role !== 'admin' || $status !== 'active')) {
        $error = "You cannot change your own role or status.";
    }

    if (!$error && empty($full_name)) {
        $error = "Full name is required.";
    }

    if (!$error) {
        // Update user with department
        $db->preparedQuery(
            "UPDATE users SET full_name=?, phone_number=?, user_role=?, status=?, department_id=? WHERE user_id=?",
            [$full_name, $phone, $role, $status, $department_id, $user_id]
        );

        // Log department assignment if changed
        if ($user['department_id'] != $department_id && $role === 'staff') {
            try {
                $old_dept_name = 'None';
                if ($user['department_id']) {
                    $old_dept_stmt = $db->preparedQuery(
                        "SELECT department_name FROM departments WHERE department_id = ?",
                        [$user['department_id']]
                    );
                    if ($old_dept = $old_dept_stmt->get_result()->fetch_assoc()) {
                        $old_dept_name = $old_dept['department_name'];
                    }
                }
                
                $new_dept_name = 'None';
                if ($department_id) {
                    $new_dept_stmt = $db->preparedQuery(
                        "SELECT department_name FROM departments WHERE department_id = ?",
                        [$department_id]
                    );
                    if ($new_dept = $new_dept_stmt->get_result()->fetch_assoc()) {
                        $new_dept_name = $new_dept['department_name'];
                    }
                }
                
                $log_details = "Changed department for {$user['full_name']} from {$old_dept_name} to {$new_dept_name}";
                $db->preparedQuery(
                    "INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'update_department', ?)",
                    [$_SESSION['user_id'], $log_details]
                );
            } catch (Exception $e) {
                // Silently fail if logging fails
            }
        }

        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $db->preparedQuery(
                "UPDATE users SET password=? WHERE user_id=?",
                [$hashed, $user_id]
            );
        }

        $success = "User updated successfully.";

        // Refresh data
        $stmt = $db->preparedQuery("SELECT * FROM users WHERE user_id = ?", [$user_id]);
        $user = $stmt->get_result()->fetch_assoc();
    }
}

$page_title = "Edit User";
include '../includes/header.php';
?>

<div class="container">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <i class="fas fa-user-edit me-2"></i>Edit User
        </div>

        <div class="card-body">

            <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control"
                           value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email (readonly)</label>
                    <input type="email" class="form-control"
                           value="<?= $user['email'] ?>" readonly>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone_number" class="form-control"
                           value="<?= htmlspecialchars($user['phone_number'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="user_role" class="form-select" id="user_role">
                        <option value="admin" <?= $user['user_role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="staff" <?= $user['user_role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                        <option value="citizen" <?= $user['user_role'] === 'citizen' ? 'selected' : '' ?>>Citizen</option>
                    </select>
                </div>

                <div class="mb-3" id="department-field" style="<?= $user['user_role'] === 'staff' ? '' : 'display: none;' ?>">
                    <label class="form-label">Department (for staff only)</label>
                    <select name="department_id" class="form-select">
                        <option value="">-- No Department --</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['department_id'] ?>" 
                                <?= ($user['department_id'] ?? null) == $dept['department_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['department_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Assign this staff member to a department</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $user['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="suspended" <?= $user['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    </select>
                </div>

                <hr>

                <div class="mb-3">
                    <label class="form-label">Reset Password (optional)</label>
                    <input type="password" name="password" class="form-control"
                           placeholder="Leave blank to keep current password">
                </div>

                <button class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Save Changes
                </button>

                <a href="manage_users.php" class="btn btn-secondary ms-2">
                    Cancel
                </a>

            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.querySelector('#user_role');
    const departmentField = document.getElementById('department-field');
    
    function toggleDepartmentField() {
        if (roleSelect.value === 'staff') {
            departmentField.style.display = 'block';
            departmentField.querySelector('select').disabled = false;
        } else {
            departmentField.style.display = 'none';
            departmentField.querySelector('select').disabled = true;
        }
    }
    
    roleSelect.addEventListener('change', toggleDepartmentField);
    toggleDepartmentField(); // Initial call
});
</script>

<?php include '../includes/footer.php'; ?>