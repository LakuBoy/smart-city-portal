<?php
require_once 'includes/db_connection.php';

$page_title = "Login";

/* =========================================
   HANDLE LOGIN BEFORE ANY OUTPUT
========================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $_SESSION['login_error'] = "Please fill in all fields.";
    } else {

        $sql  = "SELECT * FROM users WHERE email = ?";
        $stmt = $db->preparedQuery($sql, [$email]);
        $res  = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();

            if (password_verify($password, $user['password_hash'])) {

                // Set session variables
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email']     = $user['email'];
                $_SESSION['user_role'] = $user['user_role'];

                // Update last login
                $db->preparedQuery(
                    "UPDATE users SET last_login = NOW() WHERE user_id = ?",
                    [$user['user_id']]
                );

                // Redirect by role
                if ($user['user_role'] === 'admin') {
                    header("Location: " . SITE_URL . "admin/admin_dashboard.php");
                } else {
                    header("Location: " . SITE_URL . "pages/dashboard.php");
                }
                exit;
            }
        }

        $_SESSION['login_error'] = "Invalid email or password.";
    }

    // Reload page if login failed
    header("Location: login.php");
    exit;
}

/* =========================================
   PAGE OUTPUT STARTS HERE
========================================= */
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card">
            <div class="card-body p-5">

                <h3 class="card-title text-center mb-4">
                    <i class="fas fa-sign-in-alt text-primary"></i> Login to Your Account
                </h3>

                <?php if (!empty($_SESSION['login_error'])): ?>
                    <div class="alert alert-danger">
                        <?= $_SESSION['login_error']; unset($_SESSION['login_error']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-envelope me-2"></i>Email Address
                        </label>
                        <input type="email" name="email" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="fas fa-lock me-2"></i>Password
                        </label>
                        <input type="password" name="password" class="form-control" required>
                    </div>

                    <div class="d-grid">
                        <button class="btn btn-primary btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
