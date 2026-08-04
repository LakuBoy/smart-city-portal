<?php
// notifications.php - Notification Center
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Notifications";
$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Mark all notifications as read
if (isset($_POST['mark_all_read'])) {
    $sql = "UPDATE notifications SET is_read = 1, read_at = NOW() 
            WHERE user_id = ? AND is_read = 0";
    $stmt = $db->preparedQuery($sql, [$user_id]);
    
    if ($stmt) {
        $success_message = 'All notifications marked as read';
    } else {
        $error_message = 'Error updating notifications';
    }
}

// Mark single notification as read
if (isset($_GET['mark_read'])) {
    $notification_id = (int)$_GET['mark_read'];
    
    $sql = "UPDATE notifications SET is_read = 1, read_at = NOW() 
            WHERE notification_id = ? AND user_id = ?";
    $stmt = $db->preparedQuery($sql, [$notification_id, $user_id]);
    
    if ($stmt) {
        $success_message = 'Notification marked as read';
    }
    
    header("Location: notifications.php");
    exit();
}

// Get user notifications
$sql = "SELECT n.*, r.title as request_title, 
               u.full_name as sender_name,
               CASE 
                   WHEN n.notification_type = 'status_update' THEN 'fas fa-sync-alt'
                   WHEN n.notification_type = 'new_comment' THEN 'fas fa-comment'
                   WHEN n.notification_type = 'system' THEN 'fas fa-cog'
                   WHEN n.notification_type = 'reminder' THEN 'fas fa-bell'
                   ELSE 'fas fa-info-circle'
               END as icon_class
        FROM notifications n
        LEFT JOIN service_requests r ON n.related_request_id = r.request_id
        LEFT JOIN users u ON n.sender_id = u.user_id
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC";
$stmt = $db->preparedQuery($sql, [$user_id]);
$notifications = $stmt->get_result();
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="fas fa-bell me-2"></i>Notifications
                    </h4>
                    <?php
                    // Get unread count
                    $unread_sql = "SELECT COUNT(*) as unread_count 
                                   FROM notifications 
                                   WHERE user_id = ? AND is_read = 0";
                    $unread_stmt = $db->preparedQuery($unread_sql, [$user_id]);
                    $unread_count = $unread_stmt->get_result()->fetch_assoc()['unread_count'];
                    ?>
                    <form method="POST" class="d-inline">
                        <button type="submit" name="mark_all_read" 
                                class="btn btn-light btn-sm" 
                                <?php echo $unread_count == 0 ? 'disabled' : ''; ?>>
                            <i class="fas fa-check-double me-1"></i>Mark All Read
                        </button>
                    </form>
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
                
                <!-- Notification Tabs -->
                <ul class="nav nav-tabs mb-4" id="notificationTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="all-tab" data-bs-toggle="tab" 
                                data-bs-target="#all" type="button" role="tab">
                            All Notifications
                            <?php if($unread_count > 0): ?>
                                <span class="badge bg-danger ms-1"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="unread-tab" data-bs-toggle="tab" 
                                data-bs-target="#unread" type="button" role="tab">
                            Unread
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="read-tab" data-bs-toggle="tab" 
                                data-bs-target="#read" type="button" role="tab">
                            Read
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="notificationTabsContent">
                    <!-- All Notifications Tab -->
                    <div class="tab-pane fade show active" id="all" role="tabpanel">
                        <?php if($notifications->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while($notification = $notifications->fetch_assoc()): 
                                    $time_ago = getTimeAgo($notification['created_at']);
                                    $is_read_class = $notification['is_read'] ? '' : 'unread-notification';
                                ?>
                                    <a href="notification_action.php?id=<?php echo $notification['notification_id']; ?>" 
                                       class="list-group-item list-group-item-action <?php echo $is_read_class; ?>">
                                        <div class="d-flex w-100 justify-content-between">
                                            <div class="d-flex align-items-start">
                                                <div class="notification-icon me-3">
                                                    <i class="<?php echo $notification['icon_class']; ?> fa-lg 
                                                              text-<?php echo getNotificationColor($notification['notification_type']); ?>"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                                    <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                    <?php if($notification['request_title']): ?>
                                                        <small class="text-primary">
                                                            <i class="fas fa-link me-1"></i>
                                                            Request: <?php echo htmlspecialchars($notification['request_title']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted"><?php echo $time_ago; ?></small>
                                                <br>
                                                <?php if(!$notification['is_read']): ?>
                                                    <small>
                                                        <a href="notifications.php?mark_read=<?php echo $notification['notification_id']; ?>" 
                                                           class="text-success" title="Mark as read">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                    </small>
                                                <?php else: ?>
                                                    <small class="text-success">
                                                        <i class="fas fa-check-double" title="Read"></i>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                                <h5>No Notifications</h5>
                                <p class="text-muted">You don't have any notifications yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Unread Notifications Tab -->
                    <div class="tab-pane fade" id="unread" role="tabpanel">
                        <?php
                        $unread_sql = "SELECT n.*, r.title as request_title,
                                              CASE 
                                                  WHEN n.notification_type = 'status_update' THEN 'fas fa-sync-alt'
                                                  WHEN n.notification_type = 'new_comment' THEN 'fas fa-comment'
                                                  WHEN n.notification_type = 'system' THEN 'fas fa-cog'
                                                  WHEN n.notification_type = 'reminder' THEN 'fas fa-bell'
                                                  ELSE 'fas fa-info-circle'
                                              END as icon_class
                                       FROM notifications n
                                       LEFT JOIN service_requests r ON n.related_request_id = r.request_id
                                       WHERE n.user_id = ? AND n.is_read = 0
                                       ORDER BY n.created_at DESC";
                        $unread_stmt = $db->preparedQuery($unread_sql, [$user_id]);
                        $unread_notifications = $unread_stmt->get_result();
                        ?>
                        
                        <?php if($unread_notifications->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while($notification = $unread_notifications->fetch_assoc()): 
                                    $time_ago = getTimeAgo($notification['created_at']);
                                ?>
                                    <a href="notification_action.php?id=<?php echo $notification['notification_id']; ?>" 
                                       class="list-group-item list-group-item-action unread-notification">
                                        <div class="d-flex w-100 justify-content-between">
                                            <div class="d-flex align-items-start">
                                                <div class="notification-icon me-3">
                                                    <i class="<?php echo $notification['icon_class']; ?> fa-lg 
                                                              text-<?php echo getNotificationColor($notification['notification_type']); ?>"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                                    <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                    <?php if($notification['request_title']): ?>
                                                        <small class="text-primary">
                                                            <i class="fas fa-link me-1"></i>
                                                            Request: <?php echo htmlspecialchars($notification['request_title']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted"><?php echo $time_ago; ?></small>
                                                <br>
                                                <small>
                                                    <a href="notifications.php?mark_read=<?php echo $notification['notification_id']; ?>" 
                                                       class="text-success" title="Mark as read">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                </small>
                                            </div>
                                        </div>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                                <h5>All Caught Up!</h5>
                                <p class="text-muted">You don't have any unread notifications.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Read Notifications Tab -->
                    <div class="tab-pane fade" id="read" role="tabpanel">
                        <?php
                        $read_sql = "SELECT n.*, r.title as request_title,
                                            CASE 
                                                WHEN n.notification_type = 'status_update' THEN 'fas fa-sync-alt'
                                                WHEN n.notification_type = 'new_comment' THEN 'fas fa-comment'
                                                WHEN n.notification_type = 'system' THEN 'fas fa-cog'
                                                WHEN n.notification_type = 'reminder' THEN 'fas fa-bell'
                                                ELSE 'fas fa-info-circle'
                                            END as icon_class
                                     FROM notifications n
                                     LEFT JOIN service_requests r ON n.related_request_id = r.request_id
                                     WHERE n.user_id = ? AND n.is_read = 1
                                     ORDER BY n.read_at DESC
                                     LIMIT 50";
                        $read_stmt = $db->preparedQuery($read_sql, [$user_id]);
                        $read_notifications = $read_stmt->get_result();
                        ?>
                        
                        <?php if($read_notifications->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while($notification = $read_notifications->fetch_assoc()): 
                                    $time_ago = getTimeAgo($notification['read_at']);
                                ?>
                                    <a href="notification_action.php?id=<?php echo $notification['notification_id']; ?>" 
                                       class="list-group-item list-group-item-action">
                                        <div class="d-flex w-100 justify-content-between">
                                            <div class="d-flex align-items-start">
                                                <div class="notification-icon me-3">
                                                    <i class="<?php echo $notification['icon_class']; ?> fa-lg 
                                                              text-<?php echo getNotificationColor($notification['notification_type']); ?>"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                                    <p class="mb-1"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                    <?php if($notification['request_title']): ?>
                                                        <small class="text-primary">
                                                            <i class="fas fa-link me-1"></i>
                                                            Request: <?php echo htmlspecialchars($notification['request_title']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted">Read <?php echo $time_ago; ?></small>
                                                <br>
                                                <small class="text-success">
                                                    <i class="fas fa-check-double" title="Read"></i>
                                                </small>
                                            </div>
                                        </div>
                                    </a>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-history fa-4x text-muted mb-3"></i>
                                <h5>No Read Notifications</h5>
                                <p class="text-muted">You haven't read any notifications yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Notification Settings -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-cog me-2"></i>Notification Settings
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="update_notification_settings.php">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Notification Types</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="statusUpdates" 
                                       name="status_updates" checked>
                                <label class="form-check-label" for="statusUpdates">
                                    Request Status Updates
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="newComments" 
                                       name="new_comments" checked>
                                <label class="form-check-label" for="newComments">
                                    New Comments on Requests
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="systemNotifications" 
                                       name="system_notifications" checked>
                                <label class="form-check-label" for="systemNotifications">
                                    System Announcements
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="reminders" 
                                       name="reminders">
                                <label class="form-check-label" for="reminders">
                                    Reminders
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Delivery Methods</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="inApp" 
                                       name="in_app" checked>
                                <label class="form-check-label" for="inApp">
                                    In-App Notifications
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="emailNotifications" 
                                       name="email_notifications">
                                <label class="form-check-label" for="emailNotifications">
                                    Email Notifications
                                </label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="pushNotifications" 
                                       name="push_notifications">
                                <label class="form-check-label" for="pushNotifications">
                                    Push Notifications
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Helper functions
function getTimeAgo($datetime) {
    $time = strtotime($datetime);
    $time_difference = time() - $time;
    
    if ($time_difference < 1) {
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

function getNotificationColor($type) {
    switch ($type) {
        case 'status_update':
            return 'primary';
        case 'new_comment':
            return 'success';
        case 'system':
            return 'warning';
        case 'reminder':
            return 'info';
        default:
            return 'secondary';
    }
}
?>

<style>
.unread-notification {
    background-color: rgba(26, 115, 232, 0.05);
    border-left: 4px solid var(--primary-color);
}

.notification-icon {
    min-width: 40px;
    text-align: center;
}

.list-group-item:hover {
    background-color: rgba(0, 0, 0, 0.03);
}

.nav-tabs .nav-link.active {
    border-bottom: 3px solid var(--primary-color);
    font-weight: 600;
}
</style>

<script>
// Auto-refresh notifications every 30 seconds
setInterval(function() {
    fetch('get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.unread_count > 0) {
                // Update badge
                const badge = document.querySelector('#all-tab .badge');
                if (badge) {
                    badge.textContent = data.unread_count;
                } else {
                    const allTab = document.querySelector('#all-tab');
                    allTab.innerHTML += ` <span class="badge bg-danger">${data.unread_count}</span>`;
                }
                
                // Update browser title if not on notifications page
                if (!window.location.href.includes('notifications.php')) {
                    document.title = `(${data.unread_count}) ${document.title.replace(/^\(\d+\)\s*/, '')}`;
                }
            }
        })
        .catch(error => console.error('Error fetching notifications:', error));
}, 30000);

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php include '../includes/footer.php'; ?>