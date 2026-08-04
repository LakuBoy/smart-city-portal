<?php
// admin/add_user.php - Add New User
require_once '../includes/db_connection.php';

// Admin authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Add New User";
$success_message = '';
$error_message = '';

// Fetch departments for dropdown
$departments = [];
$dept_stmt = $db->query("SELECT department_id, department_name FROM departments WHERE is_active = 1 ORDER BY department_name");
if ($dept_stmt) {
    $departments = $dept_stmt->fetch_all(MYSQLI_ASSOC);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone_number = trim($_POST['phone_number']);
    $user_role = $_POST['user_role'] ?? 'citizen';
    $status = $_POST['status'] ?? 'active';
    $department_id = ($user_role === 'staff') ? ($_POST['department_id'] ?? null) : null;
    
    // Validation
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = 'Full name is required';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Valid email address is required';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Check if email already exists
    if (empty($errors)) {
        $check_sql = "SELECT user_id FROM users WHERE email = ?";
        $stmt = $db->preparedQuery($check_sql, [$email]);
        
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already registered. Please use a different email.';
        }
    }
    
    if (empty($errors)) {
        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert into database
        $sql = "INSERT INTO users (full_name, email, password_hash, phone_number, user_role, department_id, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->preparedQuery($sql, [
            $full_name, $email, $password_hash, $phone_number, $user_role, $department_id, $status
        ]);
        
        if ($stmt) {
            $user_id = $db->getConnection()->insert_id;
            
            // Log the action
            $log_sql = "INSERT INTO admin_logs (admin_id, action, details) 
                       VALUES (?, 'add_user', ?)";
            $log_details = "Added new " . $user_role . ": " . $full_name . " (" . $email . ")";
            if ($user_role === 'staff' && $department_id) {
                $dept_name = '';
                foreach ($departments as $dept) {
                    if ($dept['department_id'] == $department_id) {
                        $dept_name = $dept['department_name'];
                        break;
                    }
                }
                $log_details .= " - Assigned to department: " . $dept_name;
            }
            $db->preparedQuery($log_sql, [$_SESSION['user_id'], $log_details]);
            
            // Create welcome notification for the new user
            if ($user_role == 'citizen') {
                $notification_sql = "INSERT INTO notifications (user_id, notification_type, title, message) 
                                    VALUES (?, 'system', 'Welcome to Juba Smart City', ?)";
                $welcome_message = "Welcome " . $full_name . "! Your account has been created. You can now submit service requests and track their progress.";
                $db->preparedQuery($notification_sql, [$user_id, $welcome_message]);
            }
            
            $success_message = 'User added successfully!';
            
            // Clear form for next entry
            $_POST = [];
        } else {
            $error_message = 'Error adding user. Please try again.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </h4>
                    <a href="manage_users.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i>Back to Users
                    </a>
                </div>
            </div>
            
            <div class="card-body">
                <?php if($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="addUserForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label fw-bold">
                                <i class="fas fa-user me-2"></i>Full Name *
                            </label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   placeholder="Enter full name" required
                                   value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                            <small class="text-muted">As it appears on official documents</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label fw-bold">
                                <i class="fas fa-envelope me-2"></i>Email Address *
                            </label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="Enter email address" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            <small class="text-muted">Will be used for login and notifications</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label fw-bold">
                                <i class="fas fa-lock me-2"></i>Password *
                            </label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Create a password" required minlength="6">
                            <div class="password-strength mt-2">
                                <small class="text-muted">Password must contain:</small>
                                <ul class="list-unstyled ms-3">
                                    <li class="text-muted">
                                        <i class="fas fa-circle" style="font-size: 6px;"></i>
                                        At least 6 characters
                                    </li>
                                    <li class="text-muted">
                                        <i class="fas fa-circle" style="font-size: 6px;"></i>
                                        Letters and numbers
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label fw-bold">
                                <i class="fas fa-lock me-2"></i>Confirm Password *
                            </label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" placeholder="Re-enter password" required>
                            <div id="password-match" class="mt-2"></div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="phone_number" class="form-label fw-bold">
                                <i class="fas fa-phone me-2"></i>Phone Number
                            </label>
                            <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                                   placeholder="+211 XXX XXX XXX"
                                   value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>">
                            <small class="text-muted">Optional, but helpful for urgent updates</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="user_role" class="form-label fw-bold">
                                <i class="fas fa-user-tag me-2"></i>User Role *
                            </label>
                            <select class="form-select" id="user_role" name="user_role" required>
                                <option value="admin" <?php echo (isset($_POST['user_role']) && $_POST['user_role'] == 'admin') ? 'selected' : ''; ?>>Administrator</option>
                                <option value="staff" <?php echo (isset($_POST['user_role']) && $_POST['user_role'] == 'staff') ? 'selected' : ''; ?>>Staff</option>
                                <option value="citizen" <?php echo (isset($_POST['user_role']) && $_POST['user_role'] == 'citizen') ? 'selected' : ''; ?>>Citizen</option>
                            </select>
                            <small class="text-muted">Citizens can submit requests, Admins can manage system</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3" id="department-field" style="<?= (isset($_POST['user_role']) && $_POST['user_role'] == 'staff') ? '' : 'display: none;' ?>">
                            <label for="department_id" class="form-label fw-bold">
                                <i class="fas fa-building me-2"></i>Department (for staff)
                            </label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">-- Select Department --</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['department_id'] ?>" 
                                        <?= (isset($_POST['department_id']) && $_POST['department_id'] == $dept['department_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['department_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Assign this staff member to a department</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label fw-bold">
                                <i class="fas fa-user-check me-2"></i>Account Status
                            </label>
                            <select class="form-select" id="status" name="status">
                                <option value="active" <?php echo (isset($_POST['status']) && $_POST['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo (isset($_POST['status']) && $_POST['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                <option value="suspended" <?php echo (isset($_POST['status']) && $_POST['status'] == 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                            </select>
                            <small class="text-muted">Inactive/suspended users cannot login</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <label class="form-label fw-bold">
                                <i class="fas fa-key me-2"></i>Password Options
                            </label>
                            <div class="mt-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="generatePassword()">
                                    <i class="fas fa-random me-1"></i>Generate Password
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="togglePasswordVisibility()">
                                    <i class="fas fa-eye me-1"></i>Show Passwords
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Capabilities Preview -->
                    <div class="card mb-4">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">
                                <i class="fas fa-info-circle me-2"></i>Role Capabilities
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Citizen Role:</h6>
                                    <ul class="mb-0">
                                        <li>Submit service requests</li>
                                        <li>View own request history</li>
                                        <li>Receive notifications</li>
                                        <li>Update personal profile</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Staff Role:</h6>
                                    <ul class="mb-0">
                                        <li>Manage assigned service requests</li>
                                        <li>View department-specific requests</li>
                                        <li>Update request status</li>
                                        <li>Receive task notifications</li>
                                    </ul>
                                </div>
                                <div class="col-md-12 mt-3">
                                    <h6>Admin Role:</h6>
                                    <ul class="mb-0">
                                        <li>All citizen and staff capabilities</li>
                                        <li>Manage all service requests</li>
                                        <li>Manage user accounts</li>
                                        <li>View system analytics</li>
                                        <li>System configuration</li>
                                        <li>Assign staff to departments</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="reset" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-redo me-2"></i>Clear Form
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Add User
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Quick User Stats -->
        <div class="row mt-4">
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <?php
                        $total_users_sql = "SELECT COUNT(*) as count FROM users";
                        $total_users = $db->query($total_users_sql)->fetch_assoc()['count'];
                        ?>
                        <h3 class="text-primary"><?php echo $total_users; ?></h3>
                        <p class="text-muted mb-0">Total Users</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <?php
                        $citizen_sql = "SELECT COUNT(*) as count FROM users WHERE user_role = 'citizen'";
                        $citizen_count = $db->query($citizen_sql)->fetch_assoc()['count'];
                        ?>
                        <h3 class="text-success"><?php echo $citizen_count; ?></h3>
                        <p class="text-muted mb-0">Citizens</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <?php
                        $staff_sql = "SELECT COUNT(*) as count FROM users WHERE user_role = 'staff'";
                        $staff_count = $db->query($staff_sql)->fetch_assoc()['count'];
                        ?>
                        <h3 class="text-info"><?php echo $staff_count; ?></h3>
                        <p class="text-muted mb-0">Staff</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card">
                    <div class="card-body text-center">
                        <?php
                        $admin_sql = "SELECT COUNT(*) as count FROM users WHERE user_role = 'admin'";
                        $admin_count = $db->query($admin_sql)->fetch_assoc()['count'];
                        ?>
                        <h3 class="text-warning"><?php echo $admin_count; ?></h3>
                        <p class="text-muted mb-0">Administrators</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Users Table -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Recently Added Users
                </h5>
            </div>
            <div class="card-body">
                <?php
                $recent_sql = "SELECT u.user_id, u.full_name, u.email, u.user_role, u.status, u.registration_date, d.department_name 
                              FROM users u 
                              LEFT JOIN departments d ON u.department_id = d.department_id 
                              ORDER BY u.user_id DESC 
                              LIMIT 5";
                $recent_result = $db->query($recent_sql);
                
                if ($recent_result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($user = $recent_result->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo str_pad($user['user_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge <?php 
                                                if ($user['user_role'] == 'admin') echo 'bg-warning';
                                                elseif ($user['user_role'] == 'staff') echo 'bg-info';
                                                else echo 'bg-primary';
                                            ?>">
                                                <?php echo ucfirst($user['user_role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['user_role'] == 'staff' && $user['department_name']): ?>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($user['department_name']); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge <?php 
                                                echo $user['status'] == 'active' ? 'bg-success' : 
                                                     ($user['status'] == 'inactive' ? 'bg-secondary' : 'bg-danger'); 
                                            ?>">
                                                <?php echo ucfirst($user['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['registration_date'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No users found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Password validation
function checkPasswordMatch() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const matchIndicator = document.getElementById('password-match');
    
    if (confirmPassword.value === '') {
        matchIndicator.innerHTML = '';
        return;
    }
    
    if (password.value === confirmPassword.value) {
        matchIndicator.innerHTML = `
            <small class="text-success">
                <i class="fas fa-check-circle me-1"></i>Passwords match
            </small>
        `;
    } else {
        matchIndicator.innerHTML = `
            <small class="text-danger">
                <i class="fas fa-times-circle me-1"></i>Passwords do not match
            </small>
        `;
    }
}

// Generate random password
function generatePassword() {
    const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    let password = '';
    
    for (let i = 0; i < 10; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    
    document.getElementById('password').value = password;
    document.getElementById('confirm_password').value = password;
    checkPasswordMatch();
    
    // Show success message
    showToast('Password generated successfully!', 'success');
}

// Toggle password visibility
function togglePasswordVisibility() {
    const passwordField = document.getElementById('password');
    const confirmField = document.getElementById('confirm_password');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        confirmField.type = 'text';
    } else {
        passwordField.type = 'password';
        confirmField.type = 'password';
    }
}

// Show toast notification
function showToast(message, type = 'info') {
    const toastContainer = document.createElement('div');
    toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
    document.body.appendChild(toastContainer);
    
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div id="${toastId}" class="toast" role="alert">
            <div class="toast-header bg-${type} text-white">
                <i class="fas fa-${type === 'success' ? 'check' : 'info'}-circle me-2"></i>
                <strong class="me-auto">${type === 'success' ? 'Success' : 'Info'}</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;
    
    toastContainer.innerHTML = toastHtml;
    const toast = new bootstrap.Toast(document.getElementById(toastId), { delay: 3000 });
    toast.show();
    
    // Remove after hidden
    setTimeout(() => {
        toastContainer.remove();
    }, 3500);
}

// Toggle department field based on role
function toggleDepartmentField() {
    const roleSelect = document.getElementById('user_role');
    const departmentField = document.getElementById('department-field');
    
    if (roleSelect.value === 'staff') {
        departmentField.style.display = 'block';
        departmentField.querySelector('select').disabled = false;
    } else {
        departmentField.style.display = 'none';
        departmentField.querySelector('select').disabled = true;
    }
}

// Initialize event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Password match validation
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    password.addEventListener('input', checkPasswordMatch);
    confirmPassword.addEventListener('input', checkPasswordMatch);
    
    // Form submission validation
    document.getElementById('addUserForm').addEventListener('submit', function(e) {
        checkPasswordMatch();
        
        const matchIndicator = document.getElementById('password-match');
        const hasError = matchIndicator.innerHTML.includes('text-danger');
        
        if (hasError) {
            e.preventDefault();
            showToast('Please fix password errors before submitting.', 'danger');
        }
    });
    
    // Department field toggle
    const roleSelect = document.getElementById('user_role');
    roleSelect.addEventListener('change', toggleDepartmentField);
    toggleDepartmentField(); // Initial call
});
</script>

<style>
.password-strength ul {
    margin-bottom: 0;
}

.form-control:focus {
    border-color: #1a73e8;
    box-shadow: 0 0 0 0.2rem rgba(26, 115, 232, 0.25);
}

.card {
    border-radius: 10px;
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.table th {
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
}

.toast {
    border-radius: 8px;
    overflow: hidden;
}

.bg-success {
    background-color: #28a745 !important;
}

.bg-danger {
    background-color: #dc3545 !important;
}

#department-field select:disabled {
    background-color: #e9ecef;
    opacity: 0.6;
}
</style>

<?php include '../includes/footer.php'; ?>