<?php
// admin/add_notes.php - Add resolution notes to request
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
$page_title = "Add Resolution Notes";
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $resolution_notes = trim($_POST['resolution_notes'] ?? '');
    $update_status = $_POST['update_status'] ?? '';
    $send_notification = isset($_POST['send_notification']);
    
    if (empty($resolution_notes)) {
        $error_message = 'Please enter resolution notes';
    } else {
        // Begin transaction
        $db->getConnection()->begin_transaction();
        
        try {
            // Update request with resolution notes
            $update_sql = "UPDATE service_requests SET resolution_notes = ?";
            $params = [$resolution_notes];
            
            // Update status if selected
            if ($update_status && in_array($update_status, ['resolved', 'rejected'])) {
                $update_sql .= ", status = ?, resolution_date = NOW()";
                $params[] = $update_status;
                
                // Add to status updates log
                $log_sql = "INSERT INTO status_updates (request_id, updated_by, old_status, new_status, update_notes) 
                            VALUES (?, ?, ?, ?, ?)";
                $db->preparedQuery($log_sql, [
                    $request_id, 
                    $user_id, 
                    $request['status'], 
                    $update_status, 
                    "Status updated to " . ucfirst($update_status) . " with resolution notes"
                ]);
            }
            
            $update_sql .= " WHERE request_id = ?";
            $params[] = $request_id;
            
            $update_stmt = $db->preparedQuery($update_sql, $params);
            
            if ($update_stmt) {
                // Log the notes addition
                $notes_log_sql = "INSERT INTO status_updates (request_id, updated_by, old_status, new_status, update_notes) 
                                  VALUES (?, ?, ?, ?, ?)";
                $db->preparedQuery($notes_log_sql, [
                    $request_id, 
                    $user_id, 
                    $request['status'], 
                    $request['status'], 
                    "Resolution notes added: " . (strlen($resolution_notes) > 100 ? substr($resolution_notes, 0, 100) . "..." : $resolution_notes)
                ]);
                
                $db->getConnection()->commit();
                
                // Send notification if requested
                if ($send_notification) {
                    // You can add email notification here
                    // sendResolutionNotesEmail($request['email'], $request_id, $resolution_notes);
                }
                
                $success_message = "Resolution notes added successfully!";
                
                // Refresh request data
                $stmt = $db->preparedQuery($sql, [$request_id]);
                $request = $stmt->get_result()->fetch_assoc();
            } else {
                $db->getConnection()->rollback();
                $error_message = "Failed to add resolution notes.";
            }
        } catch (Exception $e) {
            $db->getConnection()->rollback();
            $error_message = "Error: " . $e->getMessage();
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
                            <i class="fas fa-sticky-note me-2"></i>Add Resolution Notes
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
                            
                            <?php if($request['resolution_notes']): ?>
                            <div class="mt-3 pt-3 border-top">
                                <h6>Existing Resolution Notes:</h6>
                                <div class="alert alert-info">
                                    <?php echo nl2br(htmlspecialchars($request['resolution_notes'])); ?>
                                </div>
                                <small class="text-muted">
                                    Last updated: 
                                    <?php echo $request['resolution_date'] ? date('M d, Y', strtotime($request['resolution_date'])) : 'Not set'; ?>
                                </small>
                            </div>
                            <?php endif; ?>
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
                    
                    <!-- Notes Form -->
                    <form method="POST" action="">
                        <div class="mb-4">
                            <label for="resolution_notes" class="form-label fw-bold">
                                <i class="fas fa-edit me-2"></i>Resolution Notes *
                            </label>
                            <textarea class="form-control" id="resolution_notes" name="resolution_notes" 
                                      rows="6" placeholder="Enter detailed resolution notes..."><?php echo isset($_POST['resolution_notes']) ? htmlspecialchars($_POST['resolution_notes']) : $request['resolution_notes']; ?></textarea>
                            <small class="text-muted">
                                These notes will be visible to the user and saved with the request record.
                                Include details about the solution, any actions taken, and follow-up information.
                            </small>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">
                                            <i class="fas fa-sync-alt me-2"></i>Update Status (Optional)
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <select class="form-select" name="update_status">
                                            <option value="">No Status Change</option>
                                            <option value="resolved" <?php echo ($request['status'] == 'resolved') ? 'selected' : ''; ?>>
                                                Mark as Resolved
                                            </option>
                                            <option value="rejected" <?php echo ($request['status'] == 'rejected') ? 'selected' : ''; ?>>
                                                Mark as Rejected
                                            </option>
                                        </select>
                                        <small class="text-muted">
                                            Optional: You can update the request status along with adding notes.
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">
                                            <i class="fas fa-bell me-2"></i>Notification
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="send_notification" id="send_notification" checked>
                                            <label class="form-check-label" for="send_notification">
                                                Send notification to user
                                            </label>
                                        </div>
                                        <small class="text-muted">
                                            User will be notified about the resolution notes via email.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Template Suggestions -->
                        <div class="card mb-4">
                            <div class="card-header bg-light">
                                <h6 class="mb-0">
                                    <i class="fas fa-lightbulb me-2"></i>Template Suggestions
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-sm btn-outline-primary mb-2 w-100" onclick="insertTemplate('resolved')">
                                            Resolved Template
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-success mb-2 w-100" onclick="insertTemplate('work_completed')">
                                            Work Completed
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <button type="button" class="btn btn-sm btn-outline-warning mb-2 w-100" onclick="insertTemplate('additional_info')">
                                            Request More Info
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger mb-2 w-100" onclick="insertTemplate('rejected')">
                                            Rejected Template
                                        </button>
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
                                <i class="fas fa-save me-2"></i>Save Resolution Notes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Previous Notes -->
            <?php
            $notes_sql = "SELECT su.update_notes, su.update_time, u.full_name 
                          FROM status_updates su
                          LEFT JOIN users u ON su.updated_by = u.user_id
                          WHERE su.request_id = ? AND su.update_notes LIKE '%notes%'
                          ORDER BY su.update_time DESC 
                          LIMIT 3";
            $notes_stmt = $db->preparedQuery($notes_sql, [$request_id]);
            $notes = $notes_stmt->get_result();
            
            if ($notes->num_rows > 0): ?>
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="fas fa-history me-2"></i>Previous Notes
                    </h6>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php while($note = $notes->fetch_assoc()): ?>
                            <div class="list-group-item">
                                <div class="d-flex w-100 justify-content-between">
                                    <h6 class="mb-1">
                                        <i class="fas fa-user-circle me-2"></i>
                                        <?php echo htmlspecialchars($note['full_name']); ?>
                                    </h6>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y', strtotime($note['update_time'])); ?>
                                    </small>
                                </div>
                                <p class="mb-1"><?php echo nl2br(htmlspecialchars($note['update_notes'])); ?></p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('resolution_notes');
    
    // Template functions
    window.insertTemplate = function(templateType) {
        let template = '';
        
        switch(templateType) {
            case 'resolved':
                template = "The reported issue has been successfully resolved.\n\n";
                template += "Action Taken: \n";
                template += "• [Describe actions taken]\n";
                template += "• [Any repairs or adjustments made]\n";
                template += "• [Follow-up actions if any]\n\n";
                template += "Resolution Details: \n";
                template += "• [Provide specific details]\n";
                template += "• [Include any relevant information]\n\n";
                template += "The request is now considered closed. Thank you for reporting this issue.";
                break;
                
            case 'work_completed':
                template = "All necessary work has been completed for this request.\n\n";
                template += "Completed Tasks: \n";
                template += "1. [Task 1 description]\n";
                template += "2. [Task 2 description]\n";
                template += "3. [Task 3 description]\n\n";
                template += "Verification: \n";
                template += "• Work has been inspected and verified\n";
                template += "• All safety standards have been met\n";
                template += "• Area has been cleaned and secured\n\n";
                template += "This request is now marked as completed.";
                break;
                
            case 'additional_info':
                template = "We need additional information to process this request.\n\n";
                template += "Required Information: \n";
                template += "• [Specific information needed]\n";
                template += "• [Documentation required]\n";
                template += "• [Any photos or measurements needed]\n\n";
                template += "Please provide this information within [timeframe] days.\n";
                template += "You can submit additional information through the portal or by contacting our office.";
                break;
                
            case 'rejected':
                template = "After review, we regret to inform you that this request cannot be fulfilled.\n\n";
                template += "Reason for Rejection: \n";
                template += "• [Main reason for rejection]\n";
                template += "• [Any policy or regulation references]\n";
                template += "• [Alternative suggestions if available]\n\n";
                template += "Alternative Options: \n";
                template += "1. [Alternative 1]\n";
                template += "2. [Alternative 2]\n\n";
                template += "If you have questions about this decision, please contact our office.";
                break;
        }
        
        textarea.value = template;
        textarea.focus();
    };
    
    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const notes = textarea.value.trim();
        
        if (!notes) {
            e.preventDefault();
            alert('Please enter resolution notes.');
            textarea.focus();
            return false;
        }
    });
    
    // Character counter
    const charCount = document.createElement('small');
    charCount.className = 'text-muted float-end mt-1';
    charCount.id = 'charCount';
    textarea.parentNode.appendChild(charCount);
    
    function updateCharCount() {
        const currentLength = textarea.value.length;
        charCount.textContent = `${currentLength} characters`;
        
        if (currentLength > 5000) {
            charCount.className = 'text-danger float-end mt-1';
        } else if (currentLength > 3000) {
            charCount.className = 'text-warning float-end mt-1';
        } else {
            charCount.className = 'text-muted float-end mt-1';
        }
    }
    
    textarea.addEventListener('input', updateCharCount);
    updateCharCount(); // Initial call
});
</script>

<style>
.form-control {
    border-radius: 8px;
}

textarea.form-control {
    resize: vertical;
    min-height: 200px;
}

.card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.btn-outline-primary:hover {
    background-color: #0d6efd;
    color: white;
}

.btn-outline-success:hover {
    background-color: #198754;
    color: white;
}

.btn-outline-warning:hover {
    background-color: #ffc107;
    color: black;
}

.btn-outline-danger:hover {
    background-color: #dc3545;
    color: white;
}

.list-group-item {
    border-left: 4px solid #0d6efd;
    margin-bottom: 8px;
    border-radius: 8px;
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