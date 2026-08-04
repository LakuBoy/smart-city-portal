<?php
require_once 'includes/db_connection.php';
$page_title = "Register";
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone_number = trim($_POST['phone_number']);
    $user_role = 'citizen'; // Default role
    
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
            $errors[] = 'Email already registered. Please use a different email or login.';
        }
    }
    
    if (empty($errors)) {
        // Hash password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert into database
        $sql = "INSERT INTO users (full_name, email, password_hash, phone_number, user_role) 
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $db->preparedQuery($sql, [
            $full_name, $email, $password_hash, $phone_number, $user_role
        ]);
        
        if ($stmt) {
            $user_id = $db->getConnection()->insert_id;
            
            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            $_SESSION['user_role'] = $user_role;
            
            $success_message = 'Registration successful! Welcome to Juba Smart City Portal.';
            
            // Redirect to dashboard after 2 seconds
            header("refresh:2; url=pages/dashboard.php");
        } else {
            $error_message = 'Registration failed. Please try again.';
        }
    } else {
        $error_message = implode('<br>', $errors);
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">
                    <i class="fas fa-user-plus me-2"></i>Create Your Account
                </h4>
            </div>
            
            <div class="card-body p-4">
                <?php if($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                        <p class="mb-0 mt-2">Redirecting to your dashboard...</p>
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
                
                <form method="POST" action="" id="registerForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">
                                <i class="fas fa-user me-2"></i>Full Name *
                            </label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   placeholder="Enter your full name" required
                                   value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                            <small class="text-muted">As it appears on official documents</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope me-2"></i>Email Address *
                            </label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="Enter your email" required
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            <small class="text-muted">We'll send important updates to this email</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">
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
                            <label for="confirm_password" class="form-label">
                                <i class="fas fa-lock me-2"></i>Confirm Password *
                            </label>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" placeholder="Re-enter your password" required>
                            <div id="password-match" class="mt-2"></div>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="phone_number" class="form-label">
                            <i class="fas fa-phone me-2"></i>Phone Number
                        </label>
                        <input type="tel" class="form-control" id="phone_number" name="phone_number" 
                               placeholder="+211 XXX XXX XXX"
                               value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>">
                        <small class="text-muted">Optional, but helpful for urgent updates</small>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree to the 
                                <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms of Service</a> 
                                and 
                                <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Create Account
                        </button>
                    </div>
                    
                    <div class="text-center mt-4">
                        <p class="mb-0">
                            Already have an account? 
                            <a href="login.php" class="text-primary">Login here</a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Benefits Card -->
        <div class="card mt-4">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0">
                    <i class="fas fa-gift me-2"></i>Benefits of Registering
                </h6>
            </div>
            <div class="card-body">
                <ul class="mb-0">
                    <li>Submit unlimited service requests</li>
                    <li>Track the status of your requests in real-time</li>
                    <li>Receive notifications about your requests</li>
                    <li>View your request history anytime</li>
                    <li>Help improve Juba City services</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Terms Modal -->
<div class="modal fade" id="termsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Terms of Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>1. Acceptance of Terms</h6>
                <p>By registering for the Juba Smart City Portal, you agree to these Terms of Service.</p>
                
                <h6>2. User Responsibilities</h6>
                <p>You agree to provide accurate information and use the service responsibly.</p>
                
                <h6>3. Service Requests</h6>
                <p>All service requests should be legitimate municipal issues. False reports may result in account suspension.</p>
                
                <h6>4. Privacy</h6>
                <p>Your personal information will be protected according to our Privacy Policy.</p>
                
                <h6>5. Account Termination</h6>
                <p>We reserve the right to terminate accounts that violate these terms.</p>
            </div>
        </div>
    </div>
</div>

<!-- Privacy Modal -->
<div class="modal fade" id="privacyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Privacy Policy</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>1. Information Collection</h6>
                <p>We collect your name, email, phone number, and service requests to provide the portal services.</p>
                
                <h6>2. Use of Information</h6>
                <p>Your information is used to process service requests, communicate updates, and improve city services.</p>
                
                <h6>3. Data Protection</h6>
                <p>We implement security measures to protect your personal information.</p>
                
                <h6>4. Data Sharing</h6>
                <p>We do not sell your data. Information may be shared with municipal departments to address your requests.</p>
                
                <h6>5. Your Rights</h6>
                <p>You can request to view, update, or delete your personal information.</p>
            </div>
        </div>
    </div>
</div>

<script>
// Password validation
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordMatch = document.getElementById('password-match');
    
    function validatePassword() {
        if (password.value !== confirmPassword.value) {
            passwordMatch.innerHTML = '<small class="text-danger"><i class="fas fa-times-circle me-1"></i>Passwords do not match</small>';
            return false;
        } else if (password.value.length >= 6) {
            passwordMatch.innerHTML = '<small class="text-success"><i class="fas fa-check-circle me-1"></i>Passwords match</small>';
            return true;
        } else {
            passwordMatch.innerHTML = '';
            return false;
        }
    }
    
    password.addEventListener('input', validatePassword);
    confirmPassword.addEventListener('input', validatePassword);
    
    // Form submission validation
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        if (!validatePassword()) {
            e.preventDefault();
            alert('Please fix password errors before submitting.');
        }
        
        if (!document.getElementById('terms').checked) {
            e.preventDefault();
            alert('You must agree to the Terms of Service and Privacy Policy.');
        }
    });
});
</script>

<style>
.password-strength ul li {
    margin-bottom: 3px;
}

.form-check-input:checked {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}

.modal-header {
    background-color: var(--primary-color);
    color: white;
}

.modal-body h6 {
    color: var(--primary-color);
    margin-top: 15px;
}

.modal-body p {
    margin-bottom: 10px;
}
</style>

<?php include 'includes/footer.php'; ?>
