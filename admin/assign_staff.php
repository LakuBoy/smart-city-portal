<?php
// admin/assign_staff.php - Assign staff to service request (Department-Based)
require_once '../includes/config.php';
require_once '../includes/db_connection.php';
require_once '../includes/mailer.php';

function e($value)
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}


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
$page_title = "Assign Staff";
$success_message = '';
$error_message = '';

// Check if departments table exists
$check_departments = $db->query("SHOW TABLES LIKE 'departments'");
$has_departments = $check_departments->num_rows > 0;
$check_departments->free(); // FREE THE RESULT

// Get request details with department information
if ($has_departments) {
    $sql = "SELECT r.*, c.category_name, c.department_id, d.department_name,
                   u.full_name as submitter_name, u.email,
                   u2.full_name as assigned_staff_name, u2.department_id as staff_dept_id
            FROM service_requests r 
            LEFT JOIN categories c ON r.category_id = c.category_id
            LEFT JOIN departments d ON c.department_id = d.department_id
            LEFT JOIN users u ON r.user_id = u.user_id
            LEFT JOIN users u2 ON r.assigned_to = u2.user_id
            WHERE r.request_id = ?";
} else {
    $sql = "SELECT r.*, c.category_name, u.full_name as submitter_name, u.email,
                   u2.full_name as assigned_staff_name
            FROM service_requests r 
            LEFT JOIN categories c ON r.category_id = c.category_id
            LEFT JOIN users u ON r.user_id = u.user_id
            LEFT JOIN users u2 ON r.assigned_to = u2.user_id
            WHERE r.request_id = ?";
}

$stmt = $db->preparedQuery($sql, [$request_id]);
$result = $db->getResult($stmt);
$request = $result->fetch_assoc();
$db->freeResult($result);
$db->closeStatement($stmt);

if (!$request) {
    header("Location: manage_requests.php");
    exit();
}

// Get available staff members based on department
$staff_members = [];
$supervisors_members = [];

if ($has_departments && isset($request['department_id']) && $request['department_id']) {
    // Get staff from the same department as the request category
    $staff_sql = "SELECT u.user_id, u.full_name, u.email, u.phone_number, 
                         u.job_title, d.department_name
                  FROM users u
                  LEFT JOIN departments d ON u.department_id = d.department_id
                  WHERE u.user_role IN ('admin', 'staff') 
                  AND u.status = 'active'
                  AND u.department_id = ?
                  ORDER BY u.full_name";
    $staff_stmt = $db->preparedQuery($staff_sql, [$request['department_id']]);
    $staff_result = $db->getResult($staff_stmt);
    while($staff = $staff_result->fetch_assoc()) {
        $staff_members[] = $staff;
    }
    $db->freeResult($staff_result);
    $db->closeStatement($staff_stmt);
    
    // Also get supervisors/admins from other departments
    $supervisors_sql = "SELECT u.user_id, u.full_name, u.email, u.phone_number, 
                               u.job_title, d.department_name
                        FROM users u
                        LEFT JOIN departments d ON u.department_id = d.department_id
                        WHERE u.user_role = 'admin' 
                        AND u.status = 'active'
                        AND u.department_id != ?
                        ORDER BY u.full_name";
    $supervisors_stmt = $db->preparedQuery($supervisors_sql, [$request['department_id']]);
    $supervisors_result = $db->getResult($supervisors_stmt);
    while($supervisor = $supervisors_result->fetch_assoc()) {
        $supervisors_members[] = $supervisor;
    }
    $db->freeResult($supervisors_result);
    $db->closeStatement($supervisors_stmt);
    
} else {
    // Fallback: Get all staff if no department system
    $staff_sql = "SELECT u.user_id, u.full_name, u.email, u.phone_number, 
                         'General' as department_name, 'Staff' as job_title
                  FROM users u
                  WHERE u.user_role IN ('admin', 'staff') 
                  AND u.status = 'active'
                  ORDER BY u.full_name";
    $staff_result = $db->query($staff_sql);
    while($staff = $staff_result->fetch_assoc()) {
        $staff_members[] = $staff;
    }
    $staff_result->free();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $assigned_to = $_POST['assigned_to'] ?? '';
    $assignment_notes = trim($_POST['assignment_notes'] ?? '');
    $override_department = isset($_POST['override_department']) ? 1 : 0;
    $send_notification = isset($_POST['send_notification']);
    
    if (empty($assigned_to)) {
        $error_message = 'Please select a staff member';
    } else {
        // Get staff details for logging
        $staff_stmt = $db->preparedQuery("SELECT full_name, email, department_id FROM users WHERE user_id = ?",  [$assigned_to]);
        $staff_result = $db->getResult($staff_stmt);
        $staff_data = $staff_result->fetch_assoc();
        $staff_name = $staff_data['full_name'];
        $staff_email = $staff_data['email'];
        $staff_department_id = $staff_data['department_id'] ?? null;
        $db->freeResult($staff_result);
        $db->closeStatement($staff_stmt);
        
        // Check if assignment is cross-department
        $is_cross_department = false;
        if ($has_departments && isset($request['department_id']) && $staff_department_id) {
            $is_cross_department = ($request['department_id'] != $staff_department_id);
        }
        
        // Begin transaction
        $db->beginTransaction();
        
        try {
            // Update request assignment
           $update_sql = "UPDATE service_requests 
               SET assigned_to = ?, assignment_date = NOW()
               WHERE request_id = ?";
            $update_stmt = $db->preparedQuery($update_sql, [$assigned_to, $request_id]);
            $db->closeStatement($update_stmt);
            
            // Log the assignment
            $log_sql = "INSERT INTO status_updates (request_id, updated_by, old_status, new_status, update_notes) 
                        VALUES (?, ?, ?, ?, ?)";
            
            $update_notes = "Request assigned to " . $staff_name;
            if ($assignment_notes) {
                $update_notes .= ": " . $assignment_notes;
            }
            if ($is_cross_department && $override_department) {
                $update_notes .= " (Cross-department assignment)";
            }
            
            $log_stmt = $db->preparedQuery($log_sql, [
                $request_id, 
                $user_id, 
                $request['status'], 
                $request['status'], 
                $update_notes
            ]);
            $db->closeStatement($log_stmt);
            
            // Commit First
            $db->commit();
            $success_message = "Staff assigned successfully!";

             /* ===========================
       EMAIL NOTIFICATION
       =========================== */

    if ($send_notification && !empty($staff_email)) {

        $subject = "New Service Request Assigned (#" . str_pad($request_id, 6, '0', STR_PAD_LEFT) . ")";

        $body = "
            <p>Dear {$staff_name},</p>

            <p>You have been assigned a new service request with the following details:</p>

            <table cellpadding='6' cellspacing='0' border='1' width='100%'>
                <tr>
                    <th align='left'>Request ID</th>
                    <td>#{$request_id}</td>
                </tr>
                <tr>
                    <th align='left'>Title</th>
                    <td>" . e($request['title']) . "</td>
                </tr>
                <tr>
                    <th align='left'>Category</th>
                    <td>" . e($request['category_name']) . "</td>
                </tr>
                <tr>
                    <th align='left'>Priority</th>
                    <td>" . ucfirst($request['priority']) . "</td>
                </tr>
                <tr>
                    <th align='left'>Status</th>
                    <td>" . ucfirst(str_replace('_', ' ', $request['status'])) . "</td>
                </tr>
            </table>
        ";

        if (!empty($assignment_notes)) {
            $body .= "
                <p><strong>Assignment Notes:</strong></p>
                <p>" . nl2br(htmlspecialchars($assignment_notes)) . "</p>
            ";
        }

        $body .= "
            <p>
                <a href='" . SITE_URL . "staff/view_request.php?id={$request_id}'>
                    View Assigned Request
                </a>
            </p>

            <p>Regards,<br>Service Request Portal</p>
        ";

        sendMail($staff_email, $subject, $body);
    }

            
            // Refresh request data
            $refresh_stmt = $db->preparedQuery($sql, [$request_id]);
            $refresh_result = $db->getResult($refresh_stmt);
            $request = $refresh_result->fetch_assoc();
            $db->freeResult($refresh_result);
            $db->closeStatement($refresh_stmt);
            
        } catch (Exception $e) {
            $db->rollback();
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="fas fa-user-tie me-2"></i>Assign Staff to Request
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
                                    <?php if($has_departments && isset($request['department_name'])): ?>
                                    <p><strong>Department:</strong> 
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($request['department_name']); ?>
                                        </span>
                                    </p>
                                    <?php endif; ?>
                                    <p><strong>Submitted By:</strong> <?php echo htmlspecialchars($request['submitter_name']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Status:</strong> 
                                        <span class="badge bg-<?php echo getStatusColor($request['status']); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                        </span>
                                    </p>
                                    <p><strong>Priority:</strong> 
                                        <span class="badge bg-<?php echo getPriorityColor($request['priority']); ?>">
                                            <?php echo ucfirst($request['priority']); ?>
                                        </span>
                                    </p>
                                    <p><strong>Current Assignee:</strong> 
                                        <?php if($request['assigned_staff_name']): ?>
                                            <span class="badge bg-success"><?php echo htmlspecialchars($request['assigned_staff_name']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Unassigned</span>
                                        <?php endif; ?>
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
                    
                    <!-- Staff Assignment Form -->
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">
                                            <i class="fas fa-users me-2"></i>
                                            <?php if($has_departments && isset($request['department_name'])): ?>
                                                Staff from <?php echo htmlspecialchars($request['department_name']); ?> Department
                                            <?php else: ?>
                                                Available Staff
                                            <?php endif; ?>
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <?php if(!empty($staff_members)): ?>
                                            <div class="mb-3">
                                                <label for="assigned_to" class="form-label fw-bold">
                                                    Select Staff Member *
                                                </label>
                                                <select class="form-select" id="assigned_to" name="assigned_to" required>
                                                    <option value="">Choose a staff member...</option>
                                                    <?php foreach($staff_members as $staff): 
                                                        $selected = (isset($_POST['assigned_to']) && $_POST['assigned_to'] == $staff['user_id']) ? 'selected' : '';
                                                        $selected = (!$selected && $request['assigned_to'] == $staff['user_id']) ? 'selected' : $selected;
                                                    ?>
                                                        <option value="<?php echo $staff['user_id']; ?>" <?php echo $selected; ?>>
                                                            <?php echo htmlspecialchars($staff['full_name']); ?>
                                                            <?php if(isset($staff['job_title'])): ?> - <?php echo $staff['job_title']; ?><?php endif; ?>
                                                            <?php if(isset($staff['department_name'])): ?> (<?php echo $staff['department_name']; ?>)<?php endif; ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                    
                                                    <!-- Add supervisors from other departments -->
                                                    <?php if(!empty($supervisors_members)): ?>
                                                        <optgroup label="Supervisors from Other Departments">
                                                        <?php foreach($supervisors_members as $supervisor): ?>
                                                            <option value="<?php echo $supervisor['user_id']; ?>">
                                                                <?php echo htmlspecialchars($supervisor['full_name']); ?>
                                                                - <?php echo $supervisor['job_title']; ?>
                                                                (<?php echo $supervisor['department_name']; ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                        </optgroup>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                            
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="send_notification" id="send_notification" checked>
                                                <label class="form-check-label" for="send_notification">
                                                    Send notification email to assigned staff
                                                </label>
                                            </div>
                                            
                                            <?php if($has_departments && !empty($supervisors_members)): ?>
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="override_department" id="override_department">
                                                <label class="form-check-label text-warning" for="override_department">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                    This is a cross-department assignment
                                                </label>
                                                <small class="text-muted d-block">
                                                    Department heads will be notified of this assignment.
                                                </small>
                                            </div>
                                            <?php endif; ?>
                                            
                                            <div class="d-grid">
                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fas fa-user-plus me-2"></i>Assign Staff
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-warning">
                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                No staff members available in this department.
                                                
                                                <?php if($has_departments): ?>
                                                <div class="mt-2">
                                                    <a href="manage_staff.php?dept=<?php echo $request['department_id']; ?>" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-user-plus me-1"></i>Add Staff to Department
                                                    </a>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-lg-6">
                                <div class="card mb-4">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">
                                            <i class="fas fa-clipboard me-2"></i>Assignment Details
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="assignment_notes" class="form-label">
                                                Assignment Notes
                                            </label>
                                            <textarea class="form-control" id="assignment_notes" 
                                                      name="assignment_notes" rows="4"
                                                      placeholder="Add instructions, priorities, or special notes..."><?php echo isset($_POST['assignment_notes']) ? htmlspecialchars($_POST['assignment_notes']) : ''; ?></textarea>
                                            <small class="text-muted">
                                                These notes will be included in the assignment notification.
                                            </small>
                                        </div>
                                        
                                        <!-- Quick Notes -->
                                        <div class="mb-3">
                                            <label class="form-label">Quick Notes:</label>
                                            <div class="d-flex flex-wrap gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                        onclick="insertNote('urgent')">Urgent Priority</button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                        onclick="insertNote('inspection')">Site Inspection</button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" 
                                                        onclick="insertNote('followup')">Follow Up Required</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Department Workload -->
                                <?php if($has_departments && isset($request['department_id'])): 
                                    // Get workload data
                                    $workload_data = [];
                                    try {
                                        $workload_sql = "SELECT 
                                            u.full_name,
                                            u.job_title,
                                            COUNT(r.request_id) as total_assigned,
                                            SUM(CASE WHEN r.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                                            SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END) as pending
                                            FROM users u
                                            LEFT JOIN service_requests r ON u.user_id = r.assigned_to
                                            WHERE u.department_id = ?
                                            AND u.user_role IN ('admin', 'staff')
                                            AND u.status = 'active'
                                            GROUP BY u.user_id, u.full_name, u.job_title
                                            ORDER BY total_assigned ASC
                                            LIMIT 10";
                                        $workload_stmt = $db->preparedQuery($workload_sql, [$request['department_id']]);
                                        $workload_result = $db->getResult($workload_stmt);
                                        while($workload = $workload_result->fetch_assoc()) {
                                            $workload_data[] = $workload;
                                        }
                                        $db->freeResult($workload_result);
                                        $db->closeStatement($workload_stmt);
                                    } catch (Exception $e) {
                                        // Silently fail for workload data
                                    }
                                ?>
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">
                                            <i class="fas fa-chart-pie me-2"></i>Department Workload
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <?php if(!empty($workload_data)): ?>
                                            <div class="table-responsive">
                                                <table class="table table-sm">
                                                    <thead>
                                                        <tr>
                                                            <th>Staff</th>
                                                            <th>Job Title</th>
                                                            <th>Total</th>
                                                            <th>In Progress</th>
                                                            <th>Pending</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach($workload_data as $workload): 
                                                            $workload_level = $workload['total_assigned'] + $workload['in_progress'] + $workload['pending'];
                                                        ?>
                                                            <tr class="<?php echo $workload_level > 15 ? 'table-danger' : ($workload_level > 10 ? 'table-warning' : ''); ?>"
                                                                style="cursor: pointer;" 
                                                                onclick="selectStaffByName('<?php echo htmlspecialchars($workload['full_name']); ?>')">
                                                                <td><?php echo htmlspecialchars($workload['full_name']); ?></td>
                                                                <td><?php echo htmlspecialchars($workload['job_title']); ?></td>
                                                                <td><span class="badge bg-primary"><?php echo $workload['total_assigned']; ?></span></td>
                                                                <td><span class="badge bg-info"><?php echo $workload['in_progress']; ?></span></td>
                                                                <td><span class="badge bg-warning"><?php echo $workload['pending']; ?></span></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <small class="text-muted">
                                                <span class="text-danger">Red:</span> High workload (>15 tasks) | 
                                                <span class="text-warning">Yellow:</span> Medium workload (10-15 tasks)
                                            </small>
                                        <?php else: ?>
                                            <p class="text-muted text-center">No workload data available.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Auto-Assign Feature -->
            <?php if($has_departments && !empty($staff_members)): ?>
            <div class="card mt-4">
                <div class="card-header bg-light d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-robot me-2"></i>Smart Assignment
                    </h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="suggestBestStaff()">
                        <i class="fas fa-lightbulb me-1"></i>Suggest Best Staff
                    </button>
                </div>
                <div class="card-body">
                    <div id="suggestionResult"></div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-balance-scale fa-2x text-primary mb-2"></i>
                                    <h6>Load Balancing</h6>
                                    <small class="text-muted">Assigns to staff with lightest workload</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-briefcase fa-2x text-success mb-2"></i>
                                    <h6>Role Matching</h6>
                                    <small class="text-muted">Matches request type to staff expertise</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-map-marker-alt fa-2x text-info mb-2"></i>
                                    <h6>Proximity</h6>
                                    <small class="text-muted">Considers staff location to request site</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// ... keep the JavaScript code the same as before ...
</script>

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