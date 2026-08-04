/**
 * Smart City Service Request Portal
 * Main JavaScript File
 * University of Juba - Final Year Project
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('Smart City Portal initialized');
    
    // Initialize all components
    initFormValidation();
    initPasswordStrength();
    initAutoDismissAlerts();
    initCharacterCounters();
    initFilterFunctions();
    initRequestActions();
    initTooltips();
    initNotifications();
    initGeolocation();
    initStatistics();
    
    // Show welcome message for new users
    if (localStorage.getItem('firstVisit') === null) {
        console.log('Welcome to Juba Smart City Portal!');
        localStorage.setItem('firstVisit', 'true');
    }
});

// ============================================
// FORM VALIDATION FUNCTIONS
// ============================================

function initFormValidation() {
    // Validate service request form
    const requestForm = document.getElementById('requestForm');
    if (requestForm) {
        requestForm.addEventListener('submit', function(e) {
            if (!validateRequestForm()) {
                e.preventDefault();
                showToast('Please fix the errors in the form', 'error');
            }
        });
    }
    
    // Validate login form
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            if (!validateLoginForm()) {
                e.preventDefault();
            }
        });
    }
    
    // Validate registration form
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            if (!validateRegisterForm()) {
                e.preventDefault();
            }
        });
    }
}

function validateRequestForm() {
    let isValid = true;
    const title = document.getElementById('title');
    const description = document.getElementById('description');
    const location = document.getElementById('location');
    const category = document.querySelector('input[name="category"]:checked');
    
    // Clear previous error states
    clearErrors();
    
    // Validate title
    if (!title || title.value.trim().length < 10) {
        markError(title, 'Title must be at least 10 characters');
        isValid = false;
    }
    
    // Validate description
    if (!description || description.value.trim().length < 20) {
        markError(description, 'Description must be at least 20 characters');
        isValid = false;
    }
    
    // Validate location
    if (!location || location.value.trim().length < 5) {
        markError(location, 'Please provide a specific location');
        isValid = false;
    }
    
    // Validate category
    if (!category) {
        showToast('Please select a category for your request', 'error');
        isValid = false;
    }
    
    return isValid;
}

function validateLoginForm() {
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    let isValid = true;
    
    if (!email || !isValidEmail(email.value)) {
        markError(email, 'Please enter a valid email address');
        isValid = false;
    }
    
    if (!password || password.value.length < 6) {
        markError(password, 'Password must be at least 6 characters');
        isValid = false;
    }
    
    return isValid;
}

function validateRegisterForm() {
    const email = document.getElementById('email');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const fullName = document.getElementById('full_name');
    let isValid = true;
    
    // Validate full name
    if (!fullName || fullName.value.trim().length < 2) {
        markError(fullName, 'Please enter your full name');
        isValid = false;
    }
    
    // Validate email
    if (!email || !isValidEmail(email.value)) {
        markError(email, 'Please enter a valid email address');
        isValid = false;
    }
    
    // Validate password
    if (!password || !isStrongPassword(password.value)) {
        markError(password, 'Password must be at least 6 characters with letters and numbers');
        isValid = false;
    }
    
    // Validate password confirmation
    if (!confirmPassword || password.value !== confirmPassword.value) {
        markError(confirmPassword, 'Passwords do not match');
        isValid = false;
    }
    
    // Validate terms acceptance
    const terms = document.getElementById('terms');
    if (terms && !terms.checked) {
        showToast('You must agree to the Terms of Service and Privacy Policy', 'error');
        isValid = false;
    }
    
    return isValid;
}

// ============================================
// PASSWORD STRENGTH VALIDATION
// ============================================

function initPasswordStrength() {
    const passwordInput = document.getElementById('password');
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const strength = calculatePasswordStrength(this.value);
            updatePasswordStrengthIndicator(strength);
        });
    }
    
    // Confirm password matching
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (password && confirmPassword) {
        confirmPassword.addEventListener('input', function() {
            checkPasswordMatch();
        });
    }
}

function calculatePasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength++;
    if (/[a-z]/.test(password)) strength++;
    if (/[A-Z]/.test(password)) strength++;
    if (/[0-9]/.test(password)) strength++;
    if (/[^a-zA-Z0-9]/.test(password)) strength++;
    
    return strength;
}

function updatePasswordStrengthIndicator(strength) {
    const indicator = document.getElementById('password-strength');
    if (!indicator) return;
    
    let text = '';
    let color = '';
    
    switch(strength) {
        case 0:
        case 1:
            text = 'Very Weak';
            color = 'danger';
            break;
        case 2:
            text = 'Weak';
            color = 'warning';
            break;
        case 3:
            text = 'Fair';
            color = 'info';
            break;
        case 4:
            text = 'Strong';
            color = 'success';
            break;
        case 5:
            text = 'Very Strong';
            color = 'success';
            break;
    }
    
    indicator.innerHTML = `
        <div class="progress" style="height: 5px;">
            <div class="progress-bar bg-${color}" 
                 style="width: ${(strength / 5) * 100}%">
            </div>
        </div>
        <small class="text-${color}">${text}</small>
    `;
}

function checkPasswordMatch() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const matchIndicator = document.getElementById('password-match');
    
    if (!password || !confirmPassword || !matchIndicator) return;
    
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

// ============================================
// CHARACTER COUNTERS
// ============================================

function initCharacterCounters() {
    // Title character counter
    const titleInput = document.getElementById('title');
    if (titleInput) {
        const counter = createCharacterCounter(titleInput, 200);
        titleInput.parentNode.appendChild(counter);
        titleInput.addEventListener('input', updateCharacterCounter.bind(null, titleInput, 200));
    }
    
    // Description character counter
    const descriptionInput = document.getElementById('description');
    if (descriptionInput) {
        const counter = createCharacterCounter(descriptionInput, 1000);
        descriptionInput.parentNode.appendChild(counter);
        descriptionInput.addEventListener('input', updateCharacterCounter.bind(null, descriptionInput, 1000));
    }
}

function createCharacterCounter(inputElement, maxLength) {
    const counter = document.createElement('div');
    counter.className = 'character-counter text-end mt-1';
    counter.innerHTML = `
        <small class="text-muted">
            <span class="current-count">0</span>/<span class="max-count">${maxLength}</span>
        </small>
    `;
    return counter;
}

function updateCharacterCounter(inputElement, maxLength) {
    const counter = inputElement.nextElementSibling;
    if (!counter || !counter.classList.contains('character-counter')) return;
    
    const currentCount = inputElement.value.length;
    const currentSpan = counter.querySelector('.current-count');
    const maxSpan = counter.querySelector('.max-count');
    
    currentSpan.textContent = currentCount;
    
    if (currentCount > maxLength) {
        currentSpan.className = 'text-danger';
        inputElement.classList.add('is-invalid');
    } else if (currentCount > maxLength * 0.9) {
        currentSpan.className = 'text-warning';
        inputElement.classList.remove('is-invalid');
    } else {
        currentSpan.className = 'text-success';
        inputElement.classList.remove('is-invalid');
    }
}

// ============================================
// FILTER FUNCTIONS
// ============================================

function initFilterFunctions() {
    const statusFilter = document.getElementById('statusFilter');
    const categoryFilter = document.getElementById('categoryFilter');
    const priorityFilter = document.getElementById('priorityFilter');
    const searchInput = document.getElementById('searchInput');
    
    if (statusFilter) {
        statusFilter.addEventListener('change', filterTable);
    }
    
    if (categoryFilter) {
        categoryFilter.addEventListener('change', filterTable);
    }
    
    if (priorityFilter) {
        priorityFilter.addEventListener('change', filterTable);
    }
    
    if (searchInput) {
        searchInput.addEventListener('input', filterTable);
    }
}

function filterTable() {
    const table = document.getElementById('requestsTable');
    if (!table) return;
    
    const rows = table.querySelectorAll('tbody tr');
    const statusValue = document.getElementById('statusFilter')?.value || '';
    const categoryValue = document.getElementById('categoryFilter')?.value || '';
    const priorityValue = document.getElementById('priorityFilter')?.value || '';
    const searchValue = (document.getElementById('searchInput')?.value || '').toLowerCase();
    
    rows.forEach(row => {
        const status = row.getAttribute('data-status') || '';
        const category = row.getAttribute('data-category') || '';
        const priority = row.getAttribute('data-priority') || '';
        const text = row.textContent.toLowerCase();
        
        const statusMatch = !statusValue || status === statusValue;
        const categoryMatch = !categoryValue || category === categoryValue;
        const priorityMatch = !priorityValue || priority === priorityValue;
        const searchMatch = !searchValue || text.includes(searchValue);
        
        if (statusMatch && categoryMatch && priorityMatch && searchMatch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
    
    // Show/hide no results message
    const visibleRows = Array.from(rows).filter(row => row.style.display !== 'none');
    const noResults = table.querySelector('.no-results-message');
    
    if (visibleRows.length === 0) {
        if (!noResults) {
            const tr = document.createElement('tr');
            tr.className = 'no-results-message';
            tr.innerHTML = `
                <td colspan="8" class="text-center py-5">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5>No matching requests found</h5>
                    <p class="text-muted">Try adjusting your filters</p>
                </td>
            `;
            table.querySelector('tbody').appendChild(tr);
        }
    } else if (noResults) {
        noResults.remove();
    }
}

// ============================================
// REQUEST ACTIONS
// ============================================

function initRequestActions() {
    // Edit request
    window.editRequest = function(id) {
        if (confirm('Are you sure you want to edit this request?')) {
            window.location.href = `edit_request.php?id=${id}`;
        }
    };
    
    // Delete request
    window.confirmDelete = function(id, title = '') {
        const message = title 
            ? `Are you sure you want to delete the request "${title}"? This action cannot be undone.`
            : 'Are you sure you want to delete this request? This action cannot be undone.';
        
        if (confirm(message)) {
            window.location.href = `delete_request.php?id=${id}`;
        }
    };
    
    // View request details
    window.viewRequestDetails = function(id) {
        // Could use modal for quick view, but for now redirect
        window.location.href = `request_details.php?id=${id}`;
    };
    
    // Upvote request
    window.upvoteRequest = function(id) {
        fetch(`../api/upvote_request.php?id=${id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const upvoteElement = document.querySelector(`#upvote-count-${id}`);
                if (upvoteElement) {
                    upvoteElement.textContent = data.upvotes;
                }
                showToast('Request upvoted!', 'success');
            } else {
                showToast(data.message || 'Failed to upvote', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Network error. Please try again.', 'error');
        });
    };
}

// ============================================
// NOTIFICATION SYSTEM
// ============================================

function initNotifications() {
    // Check for new notifications
    checkNewNotifications();
    
    // Mark all as read
    const markAllReadBtn = document.getElementById('markAllRead');
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', markAllNotificationsRead);
    }
    
    // Notification bell animation
    const notificationBell = document.querySelector('.notification-bell');
    if (notificationBell) {
        notificationBell.addEventListener('click', function() {
            this.classList.remove('has-notifications');
        });
    }
}

function checkNewNotifications() {
    // In a real application, you would fetch from an API
    // For demo purposes, we'll check localStorage
    const lastCheck = localStorage.getItem('lastNotificationCheck') || 0;
    const currentTime = new Date().getTime();
    
    // Check every 30 seconds
    if (currentTime - lastCheck > 30000) {
        // Simulate API call
        setTimeout(() => {
            const hasNewNotifications = Math.random() > 0.5; // Demo: 50% chance
            
            if (hasNewNotifications) {
                updateNotificationBadge();
                showDesktopNotification('New Notification', 'You have new updates on your requests');
            }
            
            localStorage.setItem('lastNotificationCheck', currentTime);
        }, 1000);
    }
}

function updateNotificationBadge() {
    const badge = document.querySelector('.notification-badge');
    const bell = document.querySelector('.notification-bell');
    
    if (badge) {
        const currentCount = parseInt(badge.textContent) || 0;
        badge.textContent = currentCount + 1;
        badge.style.display = 'inline-block';
    }
    
    if (bell) {
        bell.classList.add('has-notifications');
    }
}

function markAllNotificationsRead() {
    fetch('../api/mark_notifications_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                badge.style.display = 'none';
            }
            showToast('All notifications marked as read', 'success');
        }
    });
}

function showDesktopNotification(title, body) {
    // Check if browser supports notifications
    if (!("Notification" in window)) {
        return;
    }
    
    // Check if permission is already granted
    if (Notification.permission === "granted") {
        new Notification(title, { body: body, icon: '../assets/images/logo.png' });
    } else if (Notification.permission !== "denied") {
        // Request permission
        Notification.requestPermission().then(permission => {
            if (permission === "granted") {
                new Notification(title, { body: body, icon: '../assets/images/logo.png' });
            }
        });
    }
}

// ============================================
// GEOLOCATION
// ============================================

function initGeolocation() {
    const getLocationBtn = document.getElementById('getLocationBtn');
    if (getLocationBtn) {
        getLocationBtn.addEventListener('click', getCurrentLocation);
    }
}

function getCurrentLocation() {
    if (!navigator.geolocation) {
        showToast('Geolocation is not supported by your browser', 'error');
        return;
    }
    
    showToast('Getting your location...', 'info');
    
    navigator.geolocation.getCurrentPosition(
        function(position) {
            const latitude = position.coords.latitude;
            const longitude = position.coords.longitude;
            
            document.getElementById('latitude').value = latitude.toFixed(6);
            document.getElementById('longitude').value = longitude.toFixed(6);
            
            // Get address from coordinates (reverse geocoding)
            getAddressFromCoordinates(latitude, longitude);
            
            showToast('Location captured successfully!', 'success');
        },
        function(error) {
            let message = '';
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    message = 'Location permission denied. Please enter manually.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    message = 'Location information unavailable.';
                    break;
                case error.TIMEOUT:
                    message = 'Location request timed out.';
                    break;
                default:
                    message = 'An unknown error occurred.';
                    break;
            }
            showToast(message, 'error');
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}

function getAddressFromCoordinates(latitude, longitude) {
    // In a real application, you would use a geocoding API like Google Maps or OpenStreetMap
    // For demo purposes, we'll use a simple fetch to Nominatim (OpenStreetMap)
    
    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latitude}&lon=${longitude}&zoom=18`)
        .then(response => response.json())
        .then(data => {
            if (data.display_name) {
                const locationInput = document.getElementById('location');
                if (locationInput) {
                    locationInput.value = data.display_name;
                }
            }
        })
        .catch(error => {
            console.error('Geocoding error:', error);
        });
}

// ============================================
// STATISTICS AND CHARTS
// ============================================

function initStatistics() {
    // Load charts if Chart.js is available
    if (typeof Chart !== 'undefined') {
        loadCharts();
    }
    
    // Update statistics every minute
    setInterval(updateLiveStatistics, 60000);
}

function loadCharts() {
    // Requests by category chart
    const categoryChart = document.getElementById('categoryChart');
    if (categoryChart) {
        new Chart(categoryChart, {
            type: 'doughnut',
            data: {
                labels: ['Potholes', 'Streetlights', 'Garbage', 'Water', 'Drainage', 'Other'],
                datasets: [{
                    data: [12, 19, 8, 15, 7, 5],
                    backgroundColor: [
                        '#1a73e8',
                        '#34a853',
                        '#fbbc05',
                        '#ea4335',
                        '#8e44ad',
                        '#95a5a6'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    }
    
    // Monthly requests chart
    const monthlyChart = document.getElementById('monthlyChart');
    if (monthlyChart) {
        new Chart(monthlyChart, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Service Requests',
                    data: [65, 59, 80, 81, 56, 55],
                    borderColor: '#1a73e8',
                    backgroundColor: 'rgba(26, 115, 232, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

function updateLiveStatistics() {
    // Fetch updated statistics from server
    fetch('../api/get_statistics.php')
        .then(response => response.json())
        .then(data => {
            // Update statistics cards
            updateStatCard('totalRequests', data.total_requests);
            updateStatCard('pendingRequests', data.pending);
            updateStatCard('resolvedRequests', data.resolved);
            updateStatCard('avgResolutionTime', data.avg_resolution_hours + ' hours');
        })
        .catch(error => console.error('Error updating statistics:', error));
}

function updateStatCard(elementId, value) {
    const element = document.getElementById(elementId);
    if (element) {
        // Animate number change
        animateValue(element, parseInt(element.textContent) || 0, value, 500);
    }
}

function animateValue(element, start, end, duration) {
    const range = end - start;
    const increment = end > start ? 1 : -1;
    const stepTime = Math.abs(Math.floor(duration / range));
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        element.textContent = current;
        
        if (current === end) {
            clearInterval(timer);
        }
    }, stepTime);
}

// ============================================
// UI COMPONENTS
// ============================================

function initTooltips() {
    // Initialize Bootstrap tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

function initAutoDismissAlerts() {
    // Auto-dismiss alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (alert.parentNode) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }
        }, 5000);
    });
}

// ============================================
// UTILITY FUNCTIONS
// ============================================

function markError(element, message) {
    if (!element) return;
    
    // Add error class to input
    element.classList.add('is-invalid');
    
    // Create or update error message
    let errorDiv = element.nextElementSibling;
    if (!errorDiv || !errorDiv.classList.contains('invalid-feedback')) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'invalid-feedback';
        element.parentNode.appendChild(errorDiv);
    }
    
    errorDiv.textContent = message;
    
    // Scroll to error
    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
    element.focus();
}

function clearErrors() {
    // Remove error classes
    document.querySelectorAll('.is-invalid').forEach(el => {
        el.classList.remove('is-invalid');
    });
    
    // Remove error messages
    document.querySelectorAll('.invalid-feedback').forEach(el => {
        el.remove();
    });
}

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function isStrongPassword(password) {
    return password.length >= 6 && /[a-zA-Z]/.test(password) && /\d/.test(password);
}

function showToast(message, type = 'info') {
    // Create toast container if it doesn't exist
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        document.body.appendChild(toastContainer);
    }
    
    // Create toast element
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div id="${toastId}" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <i class="fas fa-${getToastIcon(type)} me-2 text-${type}"></i>
                <strong class="me-auto">${type.charAt(0).toUpperCase() + type.slice(1)}</strong>
                <small class="text-muted">just now</small>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    // Initialize and show toast
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, { delay: 3000 });
    toast.show();
    
    // Remove toast after it's hidden
    toastElement.addEventListener('hidden.bs.toast', function () {
        toastElement.remove();
    });
}

function getToastIcon(type) {
    switch(type) {
        case 'success': return 'check-circle';
        case 'error': return 'exclamation-circle';
        case 'warning': return 'exclamation-triangle';
        case 'info': return 'info-circle';
        default: return 'info-circle';
    }
}

// ============================================
// AJAX HELPER FUNCTIONS
// ============================================

function ajaxRequest(url, method = 'GET', data = null) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open(method, url);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.onload = function() {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    resolve(JSON.parse(xhr.responseText));
                } catch (e) {
                    resolve(xhr.responseText);
                }
            } else {
                reject({
                    status: xhr.status,
                    statusText: xhr.statusText
                });
            }
        };
        xhr.onerror = function() {
            reject({
                status: xhr.status,
                statusText: xhr.statusText
            });
        };
        xhr.send(data ? JSON.stringify(data) : null);
    });
}

// ============================================
// EXPORT FUNCTIONS FOR GLOBAL USE
// ============================================

// Make functions available globally
window.validateRequestForm = validateRequestForm;
window.validateRegisterForm = validateRegisterForm;
window.showToast = showToast;
window.ajaxRequest = ajaxRequest;
window.getCurrentLocation = getCurrentLocation;

// ============================================
// GLOBAL EVENT LISTENERS
// ============================================

// Handle offline/online status
window.addEventListener('online', function() {
    showToast('You are back online', 'success');
});

window.addEventListener('offline', function() {
    showToast('You are offline. Some features may not work.', 'warning');
});

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}

// ============================================
// PERFORMANCE MONITORING
// ============================================

// Log page load time
window.addEventListener('load', function() {
    const perfData = window.performance.timing;
    const pageLoadTime = perfData.loadEventEnd - perfData.navigationStart;
    
    if (pageLoadTime > 3000) {
        console.warn(`Page load took ${pageLoadTime}ms. Consider optimizing.`);
    }
});

// Lazy load images
document.addEventListener('scroll', function() {
    const lazyImages = document.querySelectorAll('img[data-src]');
    lazyImages.forEach(img => {
        if (img.getBoundingClientRect().top < window.innerHeight) {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        }
    });
}); 
