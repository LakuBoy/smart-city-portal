<?php

// Start session and include config FIRST
require_once '../includes/config.php';

// Admin authentication check
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Admin Dashboard";
$admin_id = $_SESSION['user_id'];
?>

<?php include '../includes/header.php'; ?>

<!-- Admin Header -->
<div class="card bg-dark text-white mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <h3 class="card-title">
                    <i class="fas fa-user-shield me-2"></i>
                    Administrator Dashboard
                </h3>
                <p class="card-text">
                    Manage all service requests, view statistics, and monitor system activity.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Admin Statistics -->
<?php
// Get admin statistics
$stats_sql = "SELECT 
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
    COUNT(*) as total,
    COUNT(DISTINCT user_id) as unique_users,
    AVG(TIMESTAMPDIFF(HOUR, submission_date, resolution_date)) as avg_resolution_hours
    FROM service_requests";
$stats = $db->query($stats_sql)->fetch_assoc();
?>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Requests</h6>
                        <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                    </div>
                    <div class="icon-circle bg-primary">
                        <i class="fas fa-inbox text-white"></i>
                    </div>
                </div>
                <small class="text-muted"><?php echo $stats['unique_users']; ?> unique users</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Pending</h6>
                        <h3 class="mb-0"><?php echo $stats['pending']; ?></h3>
                    </div>
                    <div class="icon-circle bg-warning">
                        <i class="fas fa-clock text-white"></i>
                    </div>
                </div>
                <small class="text-muted">Awaiting action</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">In Progress</h6>
                        <h3 class="mb-0"><?php echo $stats['in_progress']; ?></h3>
                    </div>
                    <div class="icon-circle bg-info">
                        <i class="fas fa-tasks text-white"></i>
                    </div>
                </div>
                <small class="text-muted">Being worked on</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Resolved</h6>
                        <h3 class="mb-0"><?php echo $stats['resolved']; ?></h3>
                    </div>
                    <div class="icon-circle bg-success">
                        <i class="fas fa-check-circle text-white"></i>
                    </div>
                </div>
                <small class="text-muted">Successfully fixed</small>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-bolt me-2"></i>Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-2 text-center mb-3">
                        <a href="manage_requests.php" class="text-decoration-none">
                            <div class="action-card">
                                <i class="fas fa-tasks fa-2x text-primary mb-2"></i>
                                <h6>Manage Requests</h6>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-2 text-center mb-3">
                        <a href="manage_users.php" class="text-decoration-none">
                            <div class="action-card">
                                <i class="fas fa-users fa-2x text-success mb-2"></i>
                                <h6>Manage Users</h6>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-2 text-center mb-3">
                        <a href="reports.php" class="text-decoration-none">
                            <div class="action-card">
                                <i class="fas fa-chart-bar fa-2x text-info mb-2"></i>
                                <h6>Analytics</h6>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-2 text-center mb-3">
                        <a href="reports.php" class="text-decoration-none">
                            <div class="action-card">
                                <i class="fas fa-file-export fa-2x text-warning mb-2"></i>
                                <h6>Reports</h6>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-2 text-center mb-3">
                        <a href="settings.php" class="text-decoration-none">
                            <div class="action-card">
                                <i class="fas fa-cogs fa-2x text-secondary mb-2"></i>
                                <h6>Settings</h6>
                            </div>
                        </a>
                    </div>
                    <!-- <div class="col-md-2 text-center mb-3">
                        <a href="notifications.php" class="text-decoration-none">
                            <div class="action-card">
                                <i class="fas fa-bell fa-2x text-danger mb-2"></i>
                                <h6>Notifications</h6>
                            </div>
                        </a>
                    </div> -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Requests Table -->
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-history me-2"></i>Recent Service Requests
                </h5>
                <a href="manage_requests.php" class="btn btn-sm btn-outline-primary">
                    View All <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body">
                <?php
                $sql = "SELECT r.*, u.full_name, u.email, u.phone_number,
                        c.category_name,
                        (SELECT MAX(update_time) FROM status_updates WHERE request_id = r.request_id) as last_updated
                        FROM service_requests r 
                        JOIN users u ON r.user_id = u.user_id 
                        JOIN categories c ON r.category_id = c.category_id 
                        ORDER BY r.submission_date DESC 
                        LIMIT 10";
                
                $result = $db->query($sql);
                
                if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Submitted By</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Priority</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): 
                                    // Status badge colors
                                    $status_class = '';
                                    $status_text = '';
                                    switch($row['status']) {
                                        case 'pending':
                                            $status_class = 'warning';
                                            $status_text = 'Pending';
                                            break;
                                        case 'in_progress':
                                            $status_class = 'info';
                                            $status_text = 'In Progress';
                                            break;
                                        case 'resolved':
                                            $status_class = 'success';
                                            $status_text = 'Resolved';
                                            break;
                                        case 'rejected':
                                            $status_class = 'danger';
                                            $status_text = 'Rejected';
                                            break;
                                    }
                                ?>
                                    <tr>
                                        <td>#<?php echo str_pad($row['request_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td><?php echo htmlspecialchars(substr($row['title'], 0, 30)); ?>...</td>
                                        <td>
                                            <small><?php echo htmlspecialchars($row['full_name']); ?></small><br>
                                            <small class="text-muted"><?php echo $row['email']; ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">
                                                <?php echo htmlspecialchars($row['category_name']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $status_class; ?>">
                                                <?php echo $status_text; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $row['priority'] == 'high' ? 'danger' : ($row['priority'] == 'medium' ? 'warning' : 'success'); ?>">
                                                <?php echo ucfirst($row['priority']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d', strtotime($row['submission_date'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <!-- FIXED LINE: Changed to ../pages/view_request.php -->
                                                <a href="../pages/view_requests.php?id=<?php echo $row['request_id']; ?>" 
                                                   class="btn btn-outline-primary" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <!-- NOTE: Check if update_status.php is in admin or pages folder -->
                                                <a href="update_status.php?id=<?php echo $row['request_id']; ?>" 
                                                   class="btn btn-outline-success" title="Update">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-center text-muted">No service requests found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats Sidebar -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>Requests by Category
                </h5>
            </div>
            <div class="card-body">
                <?php
                $cat_stats_sql = "SELECT c.category_name, COUNT(r.request_id) as count
                                  FROM categories c
                                  LEFT JOIN service_requests r ON c.category_id = r.category_id
                                  GROUP BY c.category_name
                                  ORDER BY count DESC";
                
                $cat_result = $db->query($cat_stats_sql);
                
                while($cat = $cat_result->fetch_assoc()):
                    $percentage = $stats['total'] > 0 ? round(($cat['count'] / $stats['total']) * 100) : 0;
                ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span><?php echo ucfirst($cat['category_name']); ?></span>
                            <span><?php echo $cat['count']; ?></span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" role="progressbar" 
                                 style="width: <?php echo $percentage; ?>%;"
                                 aria-valuenow="<?php echo $percentage; ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100"></div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-tachometer-alt me-2"></i>System Status
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6>Average Resolution Time</h6>
                    <h3>
                        <?php echo $stats['avg_resolution_hours'] ? round($stats['avg_resolution_hours']) : 'N/A'; ?> 
                        <small class="text-muted">hours</small>
                    </h3>
                </div>
                
                <div class="mb-3">
                    <h6>User Satisfaction</h6>
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star text-warning"></i>
                            <i class="fas fa-star-half-alt text-warning"></i>
                        </div>
                        <span>4.5/5.0</span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <h6>System Uptime</h6>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: 99.2%;" 
                             aria-valuenow="99.2" 
                             aria-valuemin="0" 
                             aria-valuemax="100">99.2%</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .action-card {
        padding: 20px;
        border: 1px solid #e0e0e0;
        border-radius: 10px;
        transition: all 0.3s;
        background: white;
    }
    
    .action-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        border-color: var(--primary-color);
    }
    
    .action-card h6 {
        margin-top: 10px;
        font-weight: 600;
        color: var(--dark-color);
    }
</style>

<script>
    // Auto-refresh every 30 seconds
    setInterval(function() {
        // You can implement auto-refresh here
        // For now, just show a notification
        console.log('Auto-refresh at ' + new Date().toLocaleTimeString());
    }, 30000);
</script>

<?php include '../includes/footer.php'; ?>