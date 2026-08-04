<?php
// admin/notifications.php - Admin Notification Center
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Admin Notifications";
$admin_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Handle actions
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'mark_all_read':
            $sql = "UPDATE notifications SET is_read = 1, read_at = NOW() 
                    WHERE (user_id = ? OR user_id IS NULL) AND is_read = 0";
            $stmt = $db->preparedQuery($sql, [$admin_id]);
            $success_message = 'All notifications marked as read';
            break;
            
        case 'clear_old':
            // Delete notifications older than 30 days
            $sql = "DELETE FROM notifications 
                    WHERE (user_id = ? OR user_id IS NULL) 
                    AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
            $stmt = $db->preparedQuery($sql, [$admin_id]);
            $success_message = 'Old notifications cleared';
            break;
    }
}

// Mark single notification as read
if (isset($_GET['mark_read'])) {
    $notification_id = (int)$_GET['mark_read'];
    $sql = "UPDATE notifications SET is_read = 1, read_at = NOW() 
            WHERE notification_id = ?";
    $stmt = $db->preparedQuery($sql, [$notification_id]);
    header("Location: notifications.php");
    exit();
}

// Get admin notifications (both personal and system-wide)
$sql = "SELECT n.*, u.full_name as sender_name, r.title as request_title,
               CASE 
                   WHEN n.notification_type = 'new_request' THEN 'fas fa-plus-circle text-success'
                   WHEN n.notification_type = 'urgent_request' THEN 'fas fa-exclamation-triangle text-danger'
                   WHEN n.notification_type = 'status_update' THEN 'fas fa-sync-alt text-primary'
                   WHEN n.notification_type = 'system_alert' THEN 'fas fa-server text-warning'
                   WHEN n.notification_type = 'user_activity' THEN 'fas fa-user text-info'
                   WHEN n.notification_type = 'maintenance' THEN 'fas fa-tools text-secondary'
                   ELSE 'fas fa-bell text-primary'
               END as icon_class,
               CASE 
                   WHEN n.priority = 'high' THEN 'border-danger'
                   WHEN n.priority = 'medium' THEN 'border-warning'
                   WHEN n.priority = 'low' THEN 'border-info'
                   ELSE ''
               END as priority_class
        FROM notifications n
        LEFT JOIN users u ON n.sender_id = u.user_id
        LEFT JOIN service_requests r ON n.related_request_id = r.request_id
        WHERE (n.user_id = ? OR n.user_id IS NULL OR n.notification_type IN ('system_alert', 'new_request', 'urgent_request'))
        ORDER BY 
            CASE 
                WHEN n.priority = 'high' THEN 1
                WHEN n.priority = 'medium' THEN 2
                WHEN n.priority = 'low' THEN 3
                ELSE 4
            END,
            n.created_at DESC
        LIMIT 100";
$stmt = $db->preparedQuery($sql, [$admin_id]);
$notifications = $stmt->get_result();
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="fas fa-bell me-2"></i>Admin Notifications
                    </h4>
                    <div class="btn-group">
                        <a href="?action=mark_all_read" class="btn btn-light btn-sm">
                            <i class="fas fa-check-double me-1"></i>Mark All Read
                        </a>
                        <a href="?action=clear_old" class="btn btn-light btn-sm" 
                           onclick="return confirm('Delete notifications older than 30 days?')">
                            <i class="fas fa-trash me-1"></i>Clear Old
                        </a>
                    </div>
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
                
                <!-- Notification Filters -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="btn-group" role="group">
                            <a href="?filter=all" class="btn btn-outline-primary <?php echo (!isset($_GET['filter']) || $_GET['filter'] == 'all') ? 'active' : ''; ?>">
                                All Notifications
                            </a>
                            <a href="?filter=unread" class="btn btn-outline-primary <?php echo isset($_GET['filter']) && $_GET['filter'] == 'unread' ? 'active' : ''; ?>">
                                Unread
                            </a>
                            <a href="?filter=system" class="btn btn-outline-primary <?php echo isset($_GET['filter']) && $_GET['filter'] == 'system' ? 'active' : ''; ?>">
                                System Alerts
                            </a>
                            <a href="?filter=requests" class="btn btn-outline-primary <?php echo isset($_GET['filter']) && $_GET['filter'] == 'requests' ? 'active' : ''; ?>">
                                New Requests
                            </a>
                            <a href="?filter=urgent" class="btn btn-outline-primary <?php echo isset($_GET['filter']) && $_GET['filter'] == 'urgent' ? 'active' : ''; ?>">
                                Urgent
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <?php
                // Get notification statistics
             try {
    $stats_sql = "SELECT 
        SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) as unread,
        SUM(CASE WHEN notification_type = 'new_request' AND is_read = 0 THEN 1 ELSE 0 END) as new_requests,
        SUM(CASE WHEN priority = 'high' AND is_read = 0 THEN 1 ELSE 0 END) as high_priority,
        COUNT(*) as total
        FROM notifications 
        WHERE (user_id = ? OR user_id IS NULL OR notification_type IN ('system_alert', 'new_request', 'urgent_request'))
        AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    
    $stats_stmt = $db->preparedQuery($stats_sql, [$admin_id]);
    if ($stats_stmt) {
        $stats = $stats_stmt->get_result()->fetch_assoc();
    } else {
        $stats = ['unread' => 0, 'new_requests' => 0, 'high_priority' => 0, 'total' => 0];
        error_log("Failed to get notification statistics");
    }
} catch (Exception $e) {
    error_log("Error in notification statistics: " . $e->getMessage());
    $stats = ['unread' => 0, 'new_requests' => 0, 'high_priority' => 0, 'total' => 0];
}
                ?>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card border-primary">
                            <div class="card-body text-center">
                                <h3 class="mb-1 text-primary"><?php echo $stats['unread']; ?></h3>
                                <p class="mb-0 text-muted">Unread Notifications</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <h3 class="mb-1 text-success"><?php echo $stats['new_requests']; ?></h3>
                                <p class="mb-0 text-muted">New Requests</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-danger">
                            <div class="card-body text-center">
                                <h3 class="mb-1 text-danger"><?php echo $stats['high_priority']; ?></h3>
                                <p class="mb-0 text-muted">High Priority</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-info">
                            <div class="card-body text-center">
                                <h3 class="mb-1 text-info"><?php echo $stats['total']; ?></h3>
                                <p class="mb-0 text-muted">Last 7 Days</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Notifications List -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="50">Priority</th>
                                <th width="60">Type</th>
                                <th>Notification</th>
                                <th width="150">Date</th>
                                <th width="100">Status</th>
                                <th width="120">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($notifications->num_rows > 0): 
                                while($notification = $notifications->fetch_assoc()): 
                                    $time_ago = getTimeAgo($notification['created_at']);
                                    $is_read_class = $notification['is_read'] ? '' : 'table-warning';
                            ?>
                                <tr class="<?php echo $is_read_class; ?> <?php echo $notification['priority_class']; ?>" 
                                    style="border-left: 3px solid <?php echo $notification['priority'] == 'high' ? '#dc3545' : ($notification['priority'] == 'medium' ? '#ffc107' : '#0dcaf0'); ?>">
                                    <td class="text-center">
                                        <?php if($notification['priority'] == 'high'): ?>
                                            <i class="fas fa-exclamation-circle text-danger" 
                                               title="High Priority"></i>
                                        <?php elseif($notification['priority'] == 'medium'): ?>
                                            <i class="fas fa-exclamation text-warning" 
                                               title="Medium Priority"></i>
                                        <?php else: ?>
                                            <i class="fas fa-info-circle text-info" 
                                               title="Low Priority"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <i class="<?php echo $notification['icon_class']; ?> fa-lg"></i>
                                    </td>
                                    <td>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                        <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <small class="text-muted">
                                            <?php if($notification['sender_name']): ?>
                                                From: <?php echo htmlspecialchars($notification['sender_name']); ?>
                                            <?php elseif($notification['notification_type'] == 'system_alert'): ?>
                                                System Notification
                                            <?php endif; ?>
                                            
                                            <?php if($notification['request_title']): ?>
                                                • Request: <?php echo htmlspecialchars($notification['request_title']); ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <small><?php echo date('M d, Y', strtotime($notification['created_at'])); ?></small><br>
                                        <small class="text-muted"><?php echo $time_ago; ?></small>
                                    </td>
                                    <td>
                                        <?php if($notification['is_read']): ?>
                                            <span class="badge bg-success">Read</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Unread</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <?php if(!$notification['is_read']): ?>
                                                <a href="?mark_read=<?php echo $notification['notification_id']; ?>" 
                                                   class="btn btn-outline-success" title="Mark as Read">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if($notification['related_request_id']): ?>
                                                <a href="../pages/view_request.php?id=<?php echo $notification['related_request_id']; ?>" 
                                                   class="btn btn-outline-primary" title="View Request">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="deleteNotification(<?php echo $notification['notification_id']; ?>)"
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                                        <h5>No Notifications</h5>
                                        <p class="text-muted">You don't have any notifications yet.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <nav aria-label="Notification pagination">
                    <ul class="pagination justify-content-center">
                        <li class="page-item disabled">
                            <a class="page-link" href="#" tabindex="-1">Previous</a>
                        </li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
                        <li class="page-item">
                            <a class="page-link" href="#">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
        
        <!-- Admin Notification Settings -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-cog me-2"></i>Admin Notification Settings
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="update_admin_notification_settings.php">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Notification Types</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="newRequests" 
                                       name="new_requests" checked>
                                <label class="form-check-label" for="newRequests">
                                    New Service Requests
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="urgentRequests" 
                                       name="urgent_requests" checked>
                                <label class="form-check-label" for="urgentRequests">
                                    Urgent/HIGH Priority Requests
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="statusUpdates" 
                                       name="status_updates">
                                <label class="form-check-label" for="statusUpdates">
                                    Status Updates
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="userActivity" 
                                       name="user_activity" checked>
                                <label class="form-check-label" for="userActivity">
                                    User Registration/Activity
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>System Alerts</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="systemAlerts" 
                                       name="system_alerts" checked>
                                <label class="form-check-label" for="systemAlerts">
                                    System Issues/Maintenance
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="performanceAlerts" 
                                       name="performance_alerts">
                                <label class="form-check-label" for="performanceAlerts">
                                    Performance Issues
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="securityAlerts" 
                                       name="security_alerts" checked>
                                <label class="form-check-label" for="securityAlerts">
                                    Security Alerts
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="backupAlerts" 
                                       name="backup_alerts">
                                <label class="form-check-label" for="backupAlerts">
                                    Backup/System Status
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <h6>Notification Priority</h6>
                            <div class="mb-3">
                                <label for="highPriorityThreshold" class="form-label">
                                    High Priority Threshold (hours)
                                </label>
                                <input type="number" class="form-control" id="highPriorityThreshold" 
                                       name="high_priority_threshold" value="24" min="1" max="168">
                                <small class="text-muted">Requests older than this become high priority</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Delivery Options</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="digestEmail" 
                                       name="digest_email" checked>
                                <label class="form-check-label" for="digestEmail">
                                    Daily Digest Email
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="instantAlerts" 
                                       name="instant_alerts">
                                <label class="form-check-label" for="instantAlerts">
                                    Instant Alerts for Critical Issues
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Admin Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteNotification(id) {
    if (confirm('Are you sure you want to delete this notification?')) {
        window.location.href = 'delete_notification.php?id=' + id;
    }
}

// Auto-refresh notifications every 30 seconds
setInterval(function() {
    if (!document.hidden) {
        location.reload();
    }
}, 30000);

// Filter notifications
document.addEventListener('DOMContentLoaded', function() {
    const filter = new URLSearchParams(window.location.search).get('filter');
    if (filter) {
        const rows = document.querySelectorAll('tbody tr');
        rows.forEach(row => {
            let show = true;
            
            if (filter === 'unread') {
                if (!row.classList.contains('table-warning')) show = false;
            } else if (filter === 'system') {
                if (!row.querySelector('.fa-server')) show = false;
            } else if (filter === 'requests') {
                if (!row.querySelector('.fa-plus-circle')) show = false;
            } else if (filter === 'urgent') {
                if (!row.querySelector('.fa-exclamation-circle')) show = false;
            }
            
            row.style.display = show ? '' : 'none';
        });
    }
});
</script>

<?php 
// Helper function
function getTimeAgo($datetime) {
    $time = strtotime($datetime);
    $time_difference = time() - $time;
    
    if ($time_difference < 60) {
        return 'just now';
    }
    
    $condition = [
        12 * 30 * 24 * 60 * 60 => 'year',
        30 * 24 * 60 * 60 => 'month',
        24 * 60 * 60 => 'day',
        60 * 60 => 'hour',
        60 => 'minute',
        1 => 'second'
    ];
    
    foreach ($condition as $secs => $str) {
        $d = $time_difference / $secs;
        if ($d >= 1) {
            $t = round($d);
            return $t . ' ' . $str . ($t > 1 ? 's' : '') . ' ago';
        }
    }
}
?>

<style>
.table-warning {
    background-color: rgba(255, 193, 7, 0.1) !important;
}

.border-danger {
    border-left: 3px solid #dc3545 !important;
}

.border-warning {
    border-left: 3px solid #ffc107 !important;
}

.border-info {
    border-left: 3px solid #0dcaf0 !important;
}

.btn-group .btn {
    border-radius: 5px;
}

.form-check-input:checked {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}
</style>

<?php include '../includes/footer.php'; ?>