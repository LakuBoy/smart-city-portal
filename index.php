<?php
session_start();

// Define constants
define('SITE_URL', 'http://localhost/scp/');
define('SITE_NAME', 'Juba Smart City Portal');

$page_title = "Home";
?>
<?php include 'includes/header.php'; ?>

<div class="hero-section text-center py-5">
    <h1 class="display-4 fw-bold">Welcome to Juba Smart City Portal</h1>
    <p class="lead">Report, track, and resolve municipal issues in real-time</p>
    
    <?php if(!isset($_SESSION['user_id'])): ?>
        <div class="mt-4">
            <a href="login.php" class="btn btn-primary btn-lg me-3">
                <i class="fas fa-sign-in-alt me-2"></i>Login
            </a>
            <a href="register.php" class="btn btn-outline-primary btn-lg">
                <i class="fas fa-user-plus me-2"></i>Register
            </a>
        </div>
    <?php else: ?>
        <div class="mt-4">
            <a href="pages/dashboard.php" class="btn btn-primary btn-lg me-3">
                <i class="fas fa-tachometer-alt me-2"></i>Go to Dashboard
            </a>
        </div>
    <?php endif; ?>
</div>

<div class="row mt-5">
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center">
            <div class="card-body">
                <i class="fas fa-road fa-3x text-primary mb-3"></i>
                <h4>Report Issues</h4>
                <p>Report potholes, broken streetlights, garbage collection issues, and more</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center">
            <div class="card-body">
                <i class="fas fa-chart-line fa-3x text-success mb-3"></i>
                <h4>Track Progress</h4>
                <p>Monitor the status of your service requests in real-time</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card h-100 text-center">
            <div class="card-body">
                <i class="fas fa-users fa-3x text-info mb-3"></i>
                <h4>Community Driven</h4>
                <p>Join other citizens in making Juba a better place to live</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>