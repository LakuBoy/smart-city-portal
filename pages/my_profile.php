<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "My Profile";
$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

/* =====================================================
   FETCH USER DATA
===================================================== */
$sql = "SELECT user_id, full_name, email, phone_number, user_role, profile_photo, registration_date 
        FROM users 
        WHERE user_id = ?";
$stmt = $db->preparedQuery($sql, [$user_id]);
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: dashboard.php");
    exit();
}

/* =====================================================
   HANDLE PROFILE UPDATE
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    $full_name    = trim($_POST['full_name']);
    $phone_number = trim($_POST['phone_number']);

    if (empty($full_name)) {
        $error_message = "Full name is required.";
    } else {
        $update_sql = "UPDATE users SET full_name = ?, phone_number = ? WHERE user_id = ?";
        $update_stmt = $db->preparedQuery($update_sql, [$full_name, $phone_number, $user_id]);

        if ($update_stmt) {
            $_SESSION['full_name'] = $full_name;
            $user['full_name'] = $full_name;
            $user['phone_number'] = $phone_number;
            $success_message = "Profile updated successfully.";
        } else {
            $error_message = "Failed to update profile.";
        }
    }
}

/* =====================================================
   HANDLE PASSWORD CHANGE
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {

    $current_password = $_POST['current_password'];
    $new_password     = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $error_message = "New passwords do not match.";
    } else {
        $pass_sql = "SELECT password_hash FROM users WHERE user_id = ?";
        $pass_stmt = $db->preparedQuery($pass_sql, [$user_id]);
        $row = $pass_stmt->get_result()->fetch_assoc();

        if (!$row || !password_verify($current_password, $row['password_hash'])) {
            $error_message = "Current password is incorrect.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $update_pass_sql = "UPDATE users SET password_hash = ? WHERE user_id = ?";
            $db->preparedQuery($update_pass_sql, [$hashed, $user_id]);
            $success_message = "Password changed successfully.";
        }
    }
}

/* =====================================================
   HANDLE PROFILE PHOTO UPLOAD
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_photo'])) {

    if (!empty($_FILES['profile_photo']['name'])) {

        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB

        $file_tmp  = $_FILES['profile_photo']['tmp_name'];
        $file_size = $_FILES['profile_photo']['size'];
        $file_type = mime_content_type($file_tmp);

        if (!in_array($file_type, $allowed_types)) {
            $error_message = "Only JPG and PNG images are allowed.";
        } elseif ($file_size > $max_size) {
            $error_message = "Profile photo must be less than 2MB.";
        } else {

            $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $new_name = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $upload_path = '../uploads/profile_photos/' . $new_name;

            if (move_uploaded_file($file_tmp, $upload_path)) {

                if (!empty($user['profile_photo'])) {
                    $old_path = '../uploads/profile_photos/' . $user['profile_photo'];
                    if (file_exists($old_path)) {
                        unlink($old_path);
                    }
                }

                $update_sql = "UPDATE users SET profile_photo = ? WHERE user_id = ?";
                $db->preparedQuery($update_sql, [$new_name, $user_id]);

                $user['profile_photo'] = $new_name;
                $success_message = "Profile photo updated successfully.";
            } else {
                $error_message = "Failed to upload image.";
            }
        }
    } else {
        $error_message = "Please select an image.";
    }
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-4">
        <div class="card mb-4 text-center">
            <div class="card-body">

                <?php
                $photo = !empty($user['profile_photo'])
                    ? SITE_URL . 'uploads/profile_photos/' . $user['profile_photo']
                    : SITE_URL . 'assets/img/default-avatar.png';
                ?>

                <img src="<?php echo $photo; ?>"
                     class="rounded-circle mb-3"
                     width="150" height="150"
                     style="object-fit: cover; border: 4px solid #1a73e8;">

                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="profile_photo" class="form-control mb-2" accept="image/*" required>
                    <button type="submit" name="upload_photo" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-camera me-1"></i> Change Photo
                    </button>
                </form>

                <hr>

                <h5><?php echo htmlspecialchars($user['full_name']); ?></h5>
                <p class="text-muted mb-1"><?php echo htmlspecialchars($user['email']); ?></p>

                <span class="badge bg-<?php echo $user['user_role'] === 'admin' ? 'danger' : 'primary'; ?>">
                    <?php echo ucfirst($user['user_role']); ?>
                </span>

                <hr>

                <small class="text-muted">
                    Member since <?php echo date('F Y', strtotime($user['registration_date'])); ?>
                </small>

            </div>
        </div>
    </div>

    <div class="col-lg-8">

        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-user-edit me-2"></i>Edit Profile
            </div>
            <div class="card-body">
                <form method="POST">

                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control"
                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email (readonly)</label>
                        <input type="email" class="form-control"
                               value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone_number" class="form-control"
                               value="<?php echo htmlspecialchars($user['phone_number']); ?>">
                    </div>

                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Changes
                    </button>

                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-warning text-dark">
                <i class="fas fa-key me-2"></i>Change Password
            </div>
            <div class="card-body">
                <form method="POST">

                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>

                    <button type="submit" name="change_password" class="btn btn-warning">
                        <i class="fas fa-lock me-2"></i>Update Password
                    </button>

                </form>
            </div>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>
