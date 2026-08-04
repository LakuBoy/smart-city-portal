<?php
// Ensure no whitespace before PHP tag
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - <?php echo $page_title ?? 'Home'; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #34a853;
            --accent-color: #fbbc05;
            --dark-color: #202124;
            --light-color: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary-color), #0d47a1);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .card {
            border-radius: 15px;
            border: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            background-color: #0d47a1;
            border-color: #0d47a1;
        }
        
        .stat-card {
            border-left: 5px solid var(--primary-color);
        }
        
        .footer {
            background-color: var(--dark-color);
            color: white;
            margin-top: 50px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="<?php 
                // Brand link goes to admin dashboard for admins, home for others
                echo (isset($_SESSION['user_id']) && $_SESSION['user_role'] == 'admin') 
                    ? SITE_URL . 'admin/admin_dashboard.php' 
                    : SITE_URL . 'index.php';
            ?>">
                <i class="fas fa-city me-2"></i>Juba Smart City
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <!-- Show Home link only for non-admin users and guests -->
                    <?php if(!isset($_SESSION['user_id']) || (isset($_SESSION['user_role']) && $_SESSION['user_role'] != 'admin')): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>index.php">
                                <i class="fas fa-home"></i> Home
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($_SESSION['user_role'] == 'admin'): ?>
                            <!-- ============================================
                                 ADMIN NAVIGATION ONLY
                                 ============================================ -->
                            <li class="nav-item">
                                <a class="nav-link active" href="<?php echo SITE_URL; ?>admin/admin_dashboard.php">
                                    <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                                </a>
                            </li>
                            
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminRequestsDropdown" 
                                   role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-tasks"></i> Requests
                                </a>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_requests.php">
                                            <i class="fas fa-list me-2"></i>Manage All Requests
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_requests.php?status=pending">
                                            <i class="fas fa-clock me-2"></i>Pending Requests
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_requests.php?status=in_progress">
                                            <i class="fas fa-spinner me-2"></i>In Progress
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_requests.php?status=resolved">
                                            <i class="fas fa-check-circle me-2"></i>Resolved
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminUsersDropdown" 
                                   role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-users"></i> Users
                                </a>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_users.php">
                                            <i class="fas fa-user-cog me-2"></i>Manage Users
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_users.php?role=admin">
                                            <i class="fas fa-user-shield me-2"></i>Administrators
                                        </a>
                                    </li>
                                    <li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_users.php?role=staff">
                                            <i class="fas fa-user-tie me-2"></i>Staff
                                        </a>
                                    </li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/manage_users.php?role=citizen">
                                            <i class="fas fa-user me-2"></i>Citizens
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/add_user.php">
                                            <i class="fas fa-user-plus me-2"></i>Add New User
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminReportsDropdown" 
                                   role="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-chart-bar"></i> Reports
                                </a>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/reports.php">
                                            <i class="fas fa-chart-line me-2"></i>Analytics Dashboard
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/reports.php?type=daily">
                                            <i class="fas fa-calendar-day me-2"></i>Daily Reports
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/reports.php?type=category">
                                            <i class="fas fa-tags me-2"></i>Category Reports
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="<?php echo SITE_URL; ?>admin/export_data.php">
                                            <i class="fas fa-file-export me-2"></i>Export Data
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo SITE_URL; ?>admin/settings.php">
                                    <i class="fas fa-cogs"></i> Settings
                                </a>
                            </li>
                            
                        <?php else: ?>
                            <!-- ============================================
                                 CITIZEN/USER NAVIGATION ONLY
                                 ============================================ -->
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/dashboard.php">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/submit_request.php">
                                    <i class="fas fa-plus-circle"></i> Submit Request
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="<?php echo SITE_URL; ?>pages/view_requests.php">
                                    <i class="fas fa-list"></i> My Requests
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <!-- ============================================
                             COMMON NAVIGATION (FOR ALL LOGGED-IN USERS)
                             ============================================ -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" 
                               role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="<?php echo SITE_URL; ?>pages/my_profile.php">
                                        <i class="fas fa-user me-2"></i> My Profile
                                    </a>
                                </li>
                                
                                
                                
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>logout.php">
                                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                        
                    <?php else: ?>
                        <!-- ============================================
                             GUEST NAVIGATION (NOT LOGGED IN)
                             ============================================ -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>login.php">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-light btn-sm ms-2" href="<?php echo SITE_URL; ?>register.php">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Main Content Container -->
    <div class="container mt-4">