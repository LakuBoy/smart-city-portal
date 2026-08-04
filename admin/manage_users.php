<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Manage Users";

/*
|--------------------------------------------------------------------------
| HANDLE STATUS CHANGE OR DELETE ACTION
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {

    $target_user_id = (int) $_POST['user_id'];
    $action = $_POST['action'];

    // Prevent admin from modifying themselves
    if ($target_user_id === (int) $_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot modify your own account.";
        header("Location: manage_users.php");
        exit();
    }

    if ($action === 'suspend') {
        $db->preparedQuery(
            "UPDATE users SET status = 'suspended' WHERE user_id = ?",
            [$target_user_id]
        );
        $_SESSION['success'] = "User suspended successfully.";
    }

    if ($action === 'activate') {
        $db->preparedQuery(
            "UPDATE users SET status = 'active' WHERE user_id = ?",
            [$target_user_id]
        );
        $_SESSION['success'] = "User activated successfully.";
    }

    if ($action === 'delete') {
        // Fetch user info for optional logging
        $stmt = $db->preparedQuery(
            "SELECT full_name, email FROM users WHERE user_id = ?",
            [$target_user_id]
        );
        $userData = $stmt->get_result()->fetch_assoc();

        // Delete user
        $db->preparedQuery(
            "DELETE FROM users WHERE user_id = ?",
            [$target_user_id]
        );

        // Optional admin log
        try {
            $details = "Deleted user: {$userData['full_name']} ({$userData['email']})";
            $db->preparedQuery(
                "INSERT INTO admin_logs (admin_id, action, details) VALUES (?, 'delete_user', ?)",
                [$_SESSION['user_id'], $details]
            );
        } catch (Exception $e) {
            // silently fail if admin_logs table is missing
        }

        $_SESSION['success'] = "User deleted successfully.";
    }

    header("Location: manage_users.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| FETCH USERS WITH FILTERS
|--------------------------------------------------------------------------
*/
$role   = $_GET['role'] ?? '';
$status = $_GET['status'] ?? '';

$sql = "SELECT u.*, d.department_name 
        FROM users u 
        LEFT JOIN departments d ON u.department_id = d.department_id 
        WHERE 1=1";
$params = [];

if ($role) {
    $sql .= " AND u.user_role = ?";
    $params[] = $role;
}

if ($status) {
    $sql .= " AND u.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY u.registration_date DESC";

$stmt  = $db->preparedQuery($sql, $params);
$users = $stmt->get_result();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="card">

        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-users me-2"></i>Manage Users
            </h4>
            <a href="add_user.php" class="btn btn-primary btn-sm">
                <i class="fas fa-user-plus me-2"></i>Add User
            </a>
        </div>

        <div class="card-body">

            <?php if (!empty($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="row mb-4">
                <div class="col-md-4">
                    <select class="form-select" onchange="location='?role='+this.value">
                        <option value="">All Roles</option>
                        <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="staff" <?= $role === 'staff' ? 'selected' : '' ?>>Staff</option>
                        <option value="citizen" <?= $role === 'citizen' ? 'selected' : '' ?>>Citizen</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <select class="form-select" onchange="location='?status='+this.value">
                        <option value="">All Status</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    </select>
                </div>
            </div>

            <!-- USERS TABLE -->
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Last Login</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $user['user_id'] ?></td>
                            <td><?= htmlspecialchars($user['full_name']) ?></td>
                            <td><?= $user['email'] ?></td>

                            <td>
                                <span class="badge bg-<?= $user['user_role'] === 'admin' ? 'danger' : 'primary' ?>">
                                    <?= ucfirst($user['user_role']) ?>
                                </span>
                            </td>

                            <td>
                                <?php if ($user['user_role'] === 'staff' && $user['department_name']): ?>
                                    <span class="badge bg-info"><?= htmlspecialchars($user['department_name']) ?></span>
                                <?php elseif ($user['user_role'] === 'staff'): ?>
                                    <span class="badge bg-secondary">No Department</span>
                                <?php else: ?>
                                    <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge bg-<?= $user['status'] === 'active' ? 'success' : 'warning' ?>">
                                    <?= ucfirst($user['status']) ?>
                                </span>
                            </td>

                            <td><?= date('M d, Y', strtotime($user['registration_date'])) ?></td>
                            <td><?= $user['last_login'] ? date('M d, Y', strtotime($user['last_login'])) : 'Never' ?></td>

                            <td class="text-center">
                                <div class="btn-group btn-group-sm">

                                    <!-- VIEW -->
                                    <a href="view_user.php?id=<?= $user['user_id'] ?>"
                                       class="btn btn-outline-info"
                                       title="View user">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    <!-- EDIT -->
                                    <a href="edit_user.php?id=<?= $user['user_id'] ?>"
                                       class="btn btn-outline-primary"
                                       title="Edit user">
                                        <i class="fas fa-edit"></i>
                                    </a>

                                    <!-- ACTIVATE / SUSPEND -->
                                    <?php if ($user['status'] === 'active'): ?>
                                        <form method="POST" class="d-inline"
                                              onsubmit="return confirm('Suspend this user?');">
                                            <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                            <input type="hidden" name="action" value="suspend">
                                            <button class="btn btn-outline-warning" title="Suspend">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline"
                                              onsubmit="return confirm('Activate this user?');">
                                            <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button class="btn btn-outline-success" title="Activate">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <!-- DELETE -->
                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('WARNING: This will permanently delete the user. Continue?');">
                                        <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button class="btn btn-outline-danger" title="Delete user">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>