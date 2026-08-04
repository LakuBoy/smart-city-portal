<!-- Add this to includes/header.php, inside the navbar after the user dropdown -->
<li class="nav-item dropdown">
    <a class="nav-link notification-bell position-relative" 
       href="#" id="notificationDropdown" 
       role="button" data-bs-toggle="dropdown"
       aria-expanded="false">
        <i class="fas fa-bell"></i>
        <?php
        if (isset($_SESSION['user_id'])) {
            $unread_sql = "SELECT COUNT(*) as unread_count 
                           FROM notifications 
                           WHERE user_id = ? AND is_read = 0";
            $unread_stmt = $db->preparedQuery($unread_sql, [$_SESSION['user_id']]);
            $unread_result = $unread_stmt->get_result()->fetch_assoc();
            $unread_count = $unread_result['unread_count'];
            
            if ($unread_count > 0) {
                echo '<span class="notification-badge">' . $unread_count . '</span>';
            }
        }
        ?>
    </a>
    <ul class="dropdown-menu dropdown-menu-end notification-dropdown" 
        aria-labelledby="notificationDropdown">
        <li class="dropdown-header">
            <div class="d-flex justify-content-between align-items-center">
                <strong>Notifications</strong>
                <?php if (isset($unread_count) && $unread_count > 0): ?>
                    <a href="notifications.php?mark_all_read" class="small text-primary">
                        Mark all read
                    </a>
                <?php endif; ?>
            </div>
        </li>
        <li><hr class="dropdown-divider"></li>
        
        <?php
        if (isset($_SESSION['user_id'])) {
            // Get recent notifications
            $recent_sql = "SELECT n.*, r.title as request_title,
                                  CASE 
                                      WHEN n.notification_type = 'status_update' THEN 'fas fa-sync-alt text-primary'
                                      WHEN n.notification_type = 'new_comment' THEN 'fas fa-comment text-success'
                                      WHEN n.notification_type = 'system' THEN 'fas fa-cog text-warning'
                                      WHEN n.notification_type = 'reminder' THEN 'fas fa-bell text-info'
                                      ELSE 'fas fa-info-circle text-secondary'
                                  END as icon_class
                           FROM notifications n
                           LEFT JOIN service_requests r ON n.related_request_id = r.request_id
                           WHERE n.user_id = ?
                           ORDER BY n.created_at DESC
                           LIMIT 5";
            $recent_stmt = $db->preparedQuery($recent_sql, [$_SESSION['user_id']]);
            $recent_notifications = $recent_stmt->get_result();
            
            if ($recent_notifications->num_rows > 0):
                while ($notification = $recent_notifications->fetch_assoc()):
                    $time_ago = getTimeAgo($notification['created_at']);
                    ?>
                    <li>
                        <a class="dropdown-item <?php echo !$notification['is_read'] ? 'unread' : ''; ?>" 
                           href="notification_action.php?id=<?php echo $notification['notification_id']; ?>">
                            <div class="d-flex w-100">
                                <div class="me-2">
                                    <i class="<?php echo $notification['icon_class']; ?>"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1 small"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                    <p class="mb-0 small text-muted"><?php echo htmlspecialchars(substr($notification['message'], 0, 50)); ?>...</p>
                                    <small class="text-muted"><?php echo $time_ago; ?></small>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <?php
                endwhile;
            else:
                ?>
                <li class="px-3 py-2 text-center">
                    <i class="fas fa-bell-slash text-muted mb-2"></i>
                    <p class="small text-muted mb-0">No notifications</p>
                </li>
                <li><hr class="dropdown-divider"></li>
                <?php
            endif;
        }
        ?>
        
        <li>
            <a class="dropdown-item text-center text-primary" href="notifications.php">
                <i class="fas fa-eye me-1"></i> View All Notifications
            </a>
        </li>
    </ul>
</li>