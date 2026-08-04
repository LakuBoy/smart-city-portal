<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smartcity_portal');

// PHP Mailer configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USERNAME', 'khatimlaku@gmail.com');
define('SMTP_PASSWORD', 'Hateem43$');
define('SMTP_PORT', 587);

// Site configuration
define('SITE_NAME', 'Juba Smart City Portal');
define('SITE_URL', 'http://localhost/scp/');
define('ADMIN_EMAIL', 'admin@jubacity.gov.ss');

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>

