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

$stmt = $db->preparedQuery(
    "SELECT * FROM users WHERE user_id = ?",
    [$user_id]
);

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: manage_users.php");
    exit();
}

$page_title = "View User";

include '../includes/header.php';
?>

<div class="container">
    <div class="card">
        <div class="card-header bg-info text-white">
            <i class="fas fa-user me-2"></i>User Details
        </div>

        <div class="card-body">

            <table class="table table-bordered">
                <tr>
                    <th>ID</th>
                    <td><?= $user['user_id'] ?></td>
                </tr>
                <tr>
                    <th>Full Name</th>
                    <td><?= htmlspecialchars($user['full_name']) ?></td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td><?= $user['email'] ?></td>
                </tr>
                <tr>
                    <th>Phone</th>
                    <td><?= htmlspecialchars($user['phone_number'] ?? '-') ?></td>
                </tr>
                <tr>
                    <th>Role</th>
                    <td>
                        <span class="badge bg-<?= $user['user_role'] === 'admin' ? 'danger' : 'primary' ?>">
                            <?= ucfirst($user['user_role']) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        <span class="badge bg-<?= $user['status'] === 'active' ? 'success' : 'warning' ?>">
                            <?= ucfirst($user['status']) ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Registered</th>
                    <td><?= date('M d, Y', strtotime($user['registration_date'])) ?></td>
                </tr>
                <tr>
                    <th>Last Login</th>
                    <td>
                        <?= $user['last_login'] ? date('M d, Y', strtotime($user['last_login'])) : 'Never' ?>
                    </td>
                </tr>
            </table>

            <a href="manage_users.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
