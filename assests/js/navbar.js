/**
 * Smart City Portal - Navbar Functionality
 */

document.addEventListener('DOMContentLoaded', function() {
    console.log('Navbar initialized');
    
    // Initialize all Bootstrap dropdowns
    initDropdowns();
    
    // Initialize notification system
    initNotifications();
    
    // Auto-update notification badges every 30 seconds
    setInterval(updateNotificationBadges, 30000);
    
    // Initial badge update
    updateNotificationBadges();
});

/**
 * Initialize Bootstrap dropdowns
 */
function initDropdowns() {
    // Initialize all dropdowns
    const dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
    dropdownElementList.map(function (dropdownToggleEl) {
        return new bootstrap.Dropdown(dropdownToggleEl);
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
            openDropdowns.forEach(dropdown => {
                bootstrap.Dropdown.getInstance(dropdown.previousElementSibling)?.hide();
            });
        }
    });
}

/**
 * Initialize notification system
 */
function initNotifications() {
    // Load notifications when dropdown is shown
    const notificationBells = document.querySelectorAll('.notification-bell');
    notificationBells.forEach(bell => {
        bell.addEventListener('show.bs.dropdown', function() {
            loadNotifications(this);
        });
    });
    
    // Mark all as read functionality
    document.querySelectorAll('.mark-all-read-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            markAllAsRead(this);
        });
    });
}

/**
 * Load notifications for a specific bell
 */
function loadNotifications(bellElement) {
    const userType = bellElement.id.includes('admin') ? 'admin' : 'citizen';
    const notificationListId = userType === 'admin' ? 'adminNotificationsList' : 'userNotificationsList';
    const notificationList = document.getElementById(notificationListId);
    
    // Show loading state
    notificationList.innerHTML = `
        <div class="px-3 py-2 text-center">
            <div class="spinner-border spinner-border-sm text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="small text-muted mb-0 mt-2">Loading notifications...</p>
        </div>
    `;
    
    // Load notifications via AJAX
    fetch(`get_notifications.php?type=${userType}&limit=5`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success && data.notifications && data.notifications.length > 0) {
                let html = '';
                data.notifications.forEach(notification => {
                    const timeAgo = getTimeAgo(notification.created_at);
                    const unreadClass = !notification.is_read ? 'unread' : '';
                    const iconClass = notification.icon_class || 'fas fa-bell';
                    
                    html += `
                        <a class="dropdown-item ${unreadClass}" 
                           href="${userType === 'admin' ? 'admin/notification_action.php' : 'pages/notification_action.php'}?id=${notification.notification_id}">
                            <div class="d-flex w-100">
                                <div class="me-2">
                                    <i class="${iconClass}"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 small">${escapeHtml(notification.title)}</h6>
                                    <p class="mb-0 small text-muted">${escapeHtml(notification.message.substring(0, 50))}${notification.message.length > 50 ? '...' : ''}</p>
                                    <small class="text-muted">${timeAgo}</small>
                                </div>
                            </div>
                        </a>
                        <hr class="dropdown-divider my-1">
                    `;
                });
                notificationList.innerHTML = html;
            } else {
                notificationList.innerHTML = `
                    <div class="px-3 py-2 text-center">
                        <i class="fas fa-bell-slash text-muted mb-2"></i>
                        <p class="small text-muted mb-0">No notifications</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading notifications:', error);
            notificationList.innerHTML = `
                <div class="px-3 py-2 text-center">
                    <i class="fas fa-exclamation-triangle text-warning mb-2"></i>
                    <p class="small text-muted mb-0">Failed to load notifications</p>
                </div>
            `;
        });
}

/**
 * Mark all notifications as read
 */
function markAllAsRead(buttonElement) {
    const userType = buttonElement.getAttribute('data-user-type');
    
    fetch('mark_all_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ user_type: userType })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update badge
            const badgeId = userType === 'admin' ? 'adminBadge' : 'userBadge';
            const badge = document.getElementById(badgeId);
            badge.style.display = 'none';
            
            // Refresh notification list
            const bellId = userType === 'admin' ? 'adminNotificationDropdown' : 'notificationDropdown';
            const bell = document.getElementById(bellId);
            loadNotifications(bell);
            
            // Show success message
            showToast('All notifications marked as read', 'success');
        } else {
            showToast('Failed to mark notifications as read', 'error');
        }
    })
    .catch(error => {
        console.error('Error marking all as read:', error);
        showToast('Network error. Please try again.', 'error');
    });
}

/**
 * Update notification badges
 */
function updateNotificationBadges() {
    fetch('get_unread_count.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const adminBadge = document.getElementById('adminBadge');
                const userBadge = document.getElementById('userBadge');
                
                if (data.unread_count > 0) {
                    adminBadge.textContent = data.unread_count;
                    adminBadge.style.display = 'flex';
                    userBadge.textContent = data.unread_count;
                    userBadge.style.display = 'flex';
                } else {
                    adminBadge.style.display = 'none';
                    userBadge.style.display = 'none';
                }
            }
        })
        .catch(error => console.error('Error updating badges:', error));
}

/**
 * Helper function to format time ago
 */
function getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'just now';
    
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return minutes + ' min ago';
    
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return hours + ' hour' + (hours !== 1 ? 's' : '') + ' ago';
    
    const days = Math.floor(hours / 24);
    if (days < 7) return days + ' day' + (days !== 1 ? 's' : '') + ' ago';
    
    const weeks = Math.floor(days / 7);
    if (weeks < 4) return weeks + ' week' + (weeks !== 1 ? 's' : '') + ' ago';
    
    return date.toLocaleDateString();
}

/**
 * Helper function to escape HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    // Create toast container if it doesn't exist
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
        document.body.appendChild(toastContainer);
    }
    
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div id="${toastId}" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i class="fas fa-${getToastIcon(type)} me-2 text-${type}"></i>
                <strong class="me-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">${message}</div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, { delay: 3000 });
    toast.show();
    
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

/**
 * Get icon for toast
 */
function getToastIcon(type) {
    switch(type) {
        case 'success': return 'check-circle';
        case 'error': return 'exclamation-circle';
        case 'warning': return 'exclamation-triangle';
        case 'info': return 'info-circle';
        default: return 'info-circle';
    }
}