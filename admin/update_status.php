<?php
// admin/update_status.php - Update request status
require_once '../includes/config.php';
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_requests.php");
    exit();
}

$request_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];
$page_title = "Update Request Status";
$success_message = '';
$error_message = '';

// Get request details
$sql = "SELECT r.*, c.category_name, u.full_name, u.email 
        FROM service_requests r 
        LEFT JOIN categories c ON r.category_id = c.category_id
        LEFT JOIN users u ON r.user_id = u.user_id
        WHERE r.request_id = ?";
$stmt = $db->preparedQuery($sql, [$request_id]);
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    header("Location: manage_requests.php");
    exit();
}

// Define valid status transitions
$status_options = [
    'pending' => ['in_progress', 'rejected'],
    'in_progress' => ['pending', 'resolved', 'rejected'],
    'resolved' => ['in_progress'],
    'rejected' => ['pending']
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_status = $_POST['status'] ?? '';
    $update_notes = trim($_POST['update_notes'] ?? '');
    
    // Validate status
    if (!in_array($new_status, array_keys($status_options))) {
        $error_message = 'Invalid status selected';
    } else {
        // Check if status transition is valid
        $current_status = $request['status'];
        if ($new_status !== $current_status && !in_array($new_status, $status_options[$current_status])) {
            $error_message = "Invalid status transition from '$current_status' to '$new_status'";
        } else {
            // Begin transaction
            $db->getConnection()->begin_transaction();
            
            try {
                // Update request status
                $update_sql = "UPDATE service_requests SET status = ?";
                $params = [$new_status];
                
                // If status is resolved, set resolution date and assignee
                if ($new_status == 'resolved') {
                    $update_sql .= ", resolution_date = NOW(), assigned_to = ?";
                    $params[] = $user_id;
                }
                // If status is rejected, set resolution date
                elseif ($new_status == 'rejected') {
                    $update_sql .= ", resolution_date = NOW()";
                }
                // If going back from resolved/rejected, clear resolution date
                elseif (($current_status == 'resolved' || $current_status == 'rejected') && 
                       ($new_status == 'pending' || $new_status == 'in_progress')) {
                    $update_sql .= ", resolution_date = NULL";
                }
                
                $update_sql .= " WHERE request_id = ?";
                $params[] = $request_id;
                
                $update_stmt = $db->preparedQuery($update_sql, $params);
                
                if ($update_stmt) {
                    // Log the status update
                    $log_sql = "INSERT INTO status_updates (request_id, updated_by, old_status, new_status, update_notes) 
                                VALUES (?, ?, ?, ?, ?)";
                    $db->preparedQuery($log_sql, [
                        $request_id, 
                        $user_id, 
                        $current_status, 
                        $new_status, 
                        $update_notes ?: "Status changed to " . ucfirst(str_replace('_', ' ', $new_status))
                    ]);
                    
                    $db->getConnection()->commit();
                    
                    // Send notification to user if status changed
                    if ($new_status != $current_status) {
                        // You can add email notification here
                        // sendStatusUpdateEmail($request['email'], $request_id, $current_status, $new_status);
                    }
                    
                    $success_message = "Request status updated successfully!";
                    
                    // Refresh request data
                    $stmt = $db->preparedQuery($sql, [$request_id]);
                    $request = $stmt->get_result()->fetch_assoc();
                } else {
                    $db->getConnection()->rollback();
                    $error_message = "Failed to update status.";
                }
            } catch (Exception $e) {
                $db->getConnection()->rollback();
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="fas fa-sync-alt me-2"></i>Update Request Status
                        </h4>
                        <span class="badge bg-light text-dark">
                            ID: #<?php echo str_pad($request_id, 6, '0', STR_PAD_LEFT); ?>
                        </span>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Current Request Info -->
                    <div class="card mb-4 border-info">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0">
                                <i class="fas fa-info-circle me-2"></i>Request Information
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Title:</strong> <?php echo htmlspecialchars($request['title']); ?></p>
                                    <p><strong>Category:</strong> <?php echo htmlspecialchars($request['category_name']); ?></p>
                                    <p><strong>Submitted By:</strong> <?php echo htmlspecialchars($request['full_name']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Current Status:</strong> 
                                        <span class="badge bg-<?php echo getStatusColor($request['status']); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                        </span>
                                    </p>
                                    <p><strong>Priority:</strong> 
                                        <span class="badge bg-<?php echo getPriorityColor($request['priority']); ?>">
                                            <?php echo ucfirst($request['priority']); ?>
                                        </span>
                                    </p>
                                    <p><strong>Submitted:</strong> 
                                        <?php echo date('M d, Y', strtotime($request['submission_date'])); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Success/Error Messages -->
                    <?php if($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $success_message; ?>
                            <div class="mt-2">
                                <a href="view_request.php?id=<?php echo $request_id; ?>" class="btn btn-sm btn-success me-2">
                                    <i class="fas fa-eye me-1"></i>View Request
                                </a>
                                <a href="manage_requests.php" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-list me-1"></i>Back to List
                                </a>
                            </div>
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
                    
                    <!-- Status Update Form -->
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="status" class="form-label fw-bold">
                                <i class="fas fa-tasks me-2"></i>Select New Status *
                            </label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="">Select Status</option>
                                <?php foreach ($status_options[$request['status']] as $status_option): ?>
                                    <option value="<?php echo $status_option; ?>" 
                                            <?php echo (isset($_POST['status']) && $_POST['status'] == $status_option) ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(str_replace('_', ' ', $status_option)); ?>
                                    </option>
                                <?php endforeach; ?>
                                <!-- Option to keep current status but add notes -->
                                <option value="<?php echo $request['status']; ?>">
                                    Keep Current (<?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>)
                                </option>
                            </select>
                            <small class="text-muted">Current status: 
                                <span class="badge bg-<?php echo getStatusColor($request['status']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                </span>
                            </small>
                        </div>
                        
                        <div class="mb-4">
                            <label for="update_notes" class="form-label fw-bold">
                                <i class="fas fa-comment-dots me-2"></i>Update Notes
                            </label>
                            <textarea class="form-control" id="update_notes" name="update_notes" 
                                      rows="4" placeholder="Add details about this status update..."><?php echo isset($_POST['update_notes']) ? htmlspecialchars($_POST['update_notes']) : ''; ?></textarea>
                            <small class="text-muted">These notes will be visible to the user and logged in the status history.</small>
                        </div>
                        
                        <!-- Status Descriptions -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">
                                    <i class="fas fa-info-circle me-2"></i>Status Descriptions
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <span class="badge bg-warning d-block mb-2">Pending</span>
                                        <small>Request received, awaiting review</small>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="badge bg-info d-block mb-2">In Progress</span>
                                        <small>Request is being worked on</small>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="badge bg-success d-block mb-2">Resolved</span>
                                        <small>Request has been completed</small>
                                    </div>
                                    <div class="col-md-3">
                                        <span class="badge bg-danger d-block mb-2">Rejected</span>
                                        <small>Request cannot be fulfilled</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="view_request.php?id=<?php echo $request_id; ?>" 
                               class="btn btn-outline-secondary me-2">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Status
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Recent Status History -->
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="fas fa-history me-2"></i>Recent Status History
                    </h6>
                </div>
                <div class="card-body">
                    <?php
                    $history_sql = "SELECT su.*, u.full_name 
                                    FROM status_updates su
                                    LEFT JOIN users u ON su.updated_by = u.user_id
                                    WHERE su.request_id = ?
                                    ORDER BY su.update_time DESC 
                                    LIMIT 5";
                    $history_stmt = $db->preparedQuery($history_sql, [$request_id]);
                    $history = $history_stmt->get_result();
                    
                    if ($history->num_rows > 0): ?>
                        <div class="list-group">
                            <?php while($update = $history->fetch_assoc()): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">
                                            Status: 
                                            <span class="badge bg-<?php echo getStatusColor($update['new_status']); ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $update['new_status'])); ?>
                                            </span>
                                        </h6>
                                        <small class="text-muted">
                                            <?php echo date('M d, Y h:i A', strtotime($update['update_time'])); ?>
                                        </small>
                                    </div>
                                    <?php if($update['update_notes']): ?>
                                        <p class="mb-1"><?php echo nl2br(htmlspecialchars($update['update_notes'])); ?></p>
                                    <?php endif; ?>
                                    <?php if($update['full_name']): ?>
                                        <small class="text-muted">
                                            Updated by: <?php echo htmlspecialchars($update['full_name']); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="view_request.php?id=<?php echo $request_id; ?>#status-history" 
                               class="btn btn-sm btn-outline-primary">
                                View Full History
                            </a>
                        </div>
                    <?php else: ?>
                        <p class="text-muted text-center">No status updates yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const statusSelect = document.getElementById('status');
    const updateNotes = document.getElementById('update_notes');
    
    // Set default placeholder based on selected status
    function updatePlaceholder() {
        const selectedStatus = statusSelect.value;
        let placeholder = "Add details about this status update...";
        
        switch(selectedStatus) {
            case 'in_progress':
                placeholder = "Describe what actions are being taken, who is assigned, estimated completion time...";
                break;
            case 'resolved':
                placeholder = "Describe how the issue was resolved, any follow-up needed, completion details...";
                break;
            case 'rejected':
                placeholder = "Explain why the request was rejected, alternative suggestions, policy references...";
                break;
        }
        
        updateNotes.placeholder = placeholder;
    }
    
    statusSelect.addEventListener('change', updatePlaceholder);
    updatePlaceholder(); // Initialize
    
    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const selectedStatus = statusSelect.value;
        
        if (!selectedStatus) {
            e.preventDefault();
            alert('Please select a status.');
            return false;
        }
    });
});
</script>

<style>
.badge {
    font-size: 0.85em;
    padding: 0.35em 0.65em;
}

.form-select {
    padding: 10px 15px;
    border-radius: 8px;
}

textarea.form-control {
    resize: vertical;
    min-height: 120px;
}

.list-group-item {
    border-left: 4px solid transparent;
    margin-bottom: 8px;
    border-radius: 8px;
}

.list-group-item:hover {
    background-color: #f8f9fa;
}
</style>

<?php
// Helper functions
function getStatusColor($status) {
    switch($status) {
        case 'pending': return 'warning';
        case 'in_progress': return 'info';
        case 'resolved': return 'success';
        case 'rejected': return 'danger';
        default: return 'secondary';
    }
}

function getPriorityColor($priority) {
    switch($priority) {
        case 'low': return 'success';
        case 'medium': return 'warning';
        case 'high': return 'danger';
        default: return 'secondary';
    }
}

include '../includes/footer.php';
?>