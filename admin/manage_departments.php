<?php
// admin/manage_departments.php - Department Management
require_once '../includes/config.php';
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Manage Departments";
$success_message = '';
$error_message = '';

// Check if departments table exists
$check_table = $db->query("SHOW TABLES LIKE 'departments'");
$has_departments = $check_table->num_rows > 0;

if (!$has_departments) {
    $error_message = "Departments system is not set up. Please run the database update.";
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_department'])) {
        $name = trim($_POST['department_name']);
        $description = trim($_POST['description']);
        $contact_email = trim($_POST['contact_email']);
        $contact_phone = trim($_POST['contact_phone']);
        $head_of_department = $_POST['head_of_department'] ?? null;
        
        if (empty($name)) {
            $error_message = "Department name is required";
        } else {
            $sql = "INSERT INTO departments (department_name, description, contact_email, contact_phone, head_of_department) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $db->preparedQuery($sql, [$name, $description, $contact_email, $contact_phone, $head_of_department]);
            
            if ($stmt) {
                $success_message = "Department added successfully!";
            } else {
                $error_message = "Failed to add department";
            }
        }
    }
    
    if (isset($_POST['edit_department'])) {
        $dept_id = (int)$_POST['department_id'];
        $name = trim($_POST['department_name']);
        $description = trim($_POST['description']);
        $contact_email = trim($_POST['contact_email']);
        $contact_phone = trim($_POST['contact_phone']);
        $head_of_department = $_POST['head_of_department'] ?? null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        $sql = "UPDATE departments SET 
                department_name = ?, 
                description = ?, 
                contact_email = ?, 
                contact_phone = ?, 
                head_of_department = ?,
                is_active = ?
                WHERE department_id = ?";
        $stmt = $db->preparedQuery($sql, [$name, $description, $contact_email, $contact_phone, $head_of_department, $is_active, $dept_id]);
        
        if ($stmt) {
            $success_message = "Department updated successfully!";
        } else {
            $error_message = "Failed to update department";
        }
    }
    
    if (isset($_POST['delete_department'])) {
        $dept_id = (int)$_POST['department_id'];
        
        // Check if department has staff or categories
        $check_sql = "SELECT COUNT(*) as staff_count FROM users WHERE department_id = ?
                      UNION
                      SELECT COUNT(*) as category_count FROM service_categories WHERE department_id = ?";
        $check_stmt = $db->preparedQuery($check_sql, [$dept_id, $dept_id]);
        $check_result = $check_stmt->get_result();
        
        $staff_count = $check_result->fetch_assoc()['staff_count'] ?? 0;
        $category_count = $check_result->fetch_assoc()['category_count'] ?? 0;
        
        if ($staff_count > 0 || $category_count > 0) {
            $error_message = "Cannot delete department. It has assigned staff (" . $staff_count . ") or categories (" . $category_count . ").";
        } else {
            $sql = "DELETE FROM departments WHERE department_id = ?";
            $stmt = $db->preparedQuery($sql, [$dept_id]);
            
            if ($stmt) {
                $success_message = "Department deleted successfully!";
            } else {
                $error_message = "Failed to delete department";
            }
        }
    }
}

// Get departments with staff count
$departments_sql = "SELECT d.*, 
                    COUNT(u.user_id) as staff_count,
                    COUNT(c.category_id) as category_count,
                    hod.full_name as head_name
                    FROM departments d
                    LEFT JOIN users u ON d.department_id = u.department_id AND u.status = 'active'
                    LEFT JOIN service_categories c ON d.department_id = c.department_id
                    LEFT JOIN users hod ON d.head_of_department = hod.user_id
                    GROUP BY d.department_id
                    ORDER BY d.department_name";
$departments_result = $db->query($departments_sql);

// Get available department heads (admins)
$heads_sql = "SELECT user_id, full_name, email FROM users WHERE user_role = 'admin' AND status = 'active' ORDER BY full_name";
$heads_result = $db->query($heads_sql);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="mb-0">
                            <i class="fas fa-building me-2"></i>Department Management
                        </h4>
                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
                            <i class="fas fa-plus me-1"></i>Add Department
                        </button>
                    </div>
                </div>
                
                <div class="card-body">
                    <?php if(!$has_departments): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Departments system is not set up. Please run the database update script.
                        </div>
                    <?php else: ?>
                        <!-- Success/Error Messages -->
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
                        
                        <!-- Departments Table -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Department</th>
                                        <th>Head</th>
                                        <th>Staff</th>
                                        <th>Categories</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($dept = $departments_result->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($dept['department_name']); ?></strong>
                                                <?php if($dept['description']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars(substr($dept['description'], 0, 100)); ?>...</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if($dept['head_name']): ?>
                                                    <?php echo htmlspecialchars($dept['head_name']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $dept['staff_count']; ?> staff</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $dept['category_count']; ?> categories</span>
                                            </td>
                                            <td>
                                                <small>
                                                    <?php if($dept['contact_email']): ?>
                                                        <div><i class="fas fa-envelope me-1"></i> <?php echo $dept['contact_email']; ?></div>
                                                    <?php endif; ?>
                                                    <?php if($dept['contact_phone']): ?>
                                                        <div><i class="fas fa-phone me-1"></i> <?php echo $dept['contact_phone']; ?></div>
                                                    <?php endif; ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if($dept['is_active']): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            data-bs-toggle="modal" data-bs-target="#editDepartmentModal<?php echo $dept['department_id']; ?>">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="manage_staff.php?department=<?php echo $dept['department_id']; ?>" 
                                                       class="btn btn-outline-info">
                                                        <i class="fas fa-users"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-outline-warning"
                                                            onclick="viewDepartmentStats(<?php echo $dept['department_id']; ?>)">
                                                        <i class="fas fa-chart-bar"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        
                                        <!-- Edit Department Modal -->
                                        <div class="modal fade" id="editDepartmentModal<?php echo $dept['department_id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <form method="POST" action="">
                                                        <div class="modal-header bg-primary text-white">
                                                            <h5 class="modal-title">Edit Department</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <input type="hidden" name="department_id" value="<?php echo $dept['department_id']; ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Department Name *</label>
                                                                <input type="text" class="form-control" name="department_name" 
                                                                       value="<?php echo htmlspecialchars($dept['department_name']); ?>" required>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Description</label>
                                                                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($dept['description']); ?></textarea>
                                                            </div>
                                                            
                                                            <div class="row mb-3">
                                                                <div class="col-md-6">
                                                                    <label class="form-label">Contact Email</label>
                                                                    <input type="email" class="form-control" name="contact_email" 
                                                                           value="<?php echo $dept['contact_email']; ?>">
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <label class="form-label">Contact Phone</label>
                                                                    <input type="text" class="form-control" name="contact_phone" 
                                                                           value="<?php echo $dept['contact_phone']; ?>">
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Head of Department</label>
                                                                <select class="form-select" name="head_of_department">
                                                                    <option value="">Select Head</option>
                                                                    <?php 
                                                                    $heads_result->data_seek(0);
                                                                    while($head = $heads_result->fetch_assoc()): ?>
                                                                        <option value="<?php echo $head['user_id']; ?>"
                                                                            <?php echo ($head['user_id'] == $dept['head_of_department']) ? 'selected' : ''; ?>>
                                                                            <?php echo htmlspecialchars($head['full_name']); ?>
                                                                        </option>
                                                                    <?php endwhile; ?>
                                                                </select>
                                                            </div>
                                                            
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" name="is_active" 
                                                                       id="active<?php echo $dept['department_id']; ?>"
                                                                       <?php echo $dept['is_active'] ? 'checked' : ''; ?>>
                                                                <label class="form-check-label" for="active<?php echo $dept['department_id']; ?>">
                                                                    Department is active
                                                                </label>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="edit_department" class="btn btn-primary">Save Changes</button>
                                                            <button type="submit" name="delete_department" class="btn btn-danger"
                                                                    onclick="return confirm('Are you sure you want to delete this department?')">
                                                                Delete
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Department Statistics -->
            <?php if($has_departments): ?>
            <div class="card mt-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-line me-2"></i>Department Performance
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php
                        $performance_sql = "SELECT * FROM vw_department_performance ORDER BY total_requests DESC";
                        $performance_result = $db->query($performance_sql);
                        
                        while($perf = $performance_result->fetch_assoc()): 
                            $resolution_rate = $perf['total_requests'] > 0 ? 
                                round(($perf['resolved_count'] / $perf['total_requests']) * 100, 1) : 0;
                        ?>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <h6><?php echo htmlspecialchars($perf['department_name']); ?></h6>
                                        <div class="row mt-3">
                                            <div class="col-6">
                                                <small class="text-muted d-block">Total Requests</small>
                                                <h5><?php echo $perf['total_requests']; ?></h5>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Resolution Rate</small>
                                                <h5 class="<?php echo $resolution_rate > 80 ? 'text-success' : ($resolution_rate > 60 ? 'text-warning' : 'text-danger'); ?>">
                                                    <?php echo $resolution_rate; ?>%
                                                </h5>
                                            </div>
                                        </div>
                                        <div class="row mt-2">
                                            <div class="col-6">
                                                <small class="text-muted d-block">Avg. Resolution</small>
                                                <small><?php echo $perf['avg_resolution_hours'] ? round($perf['avg_resolution_hours']/24, 1) . ' days' : 'N/A'; ?></small>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Active Staff</small>
                                                <small><?php echo $perf['active_staff_count']; ?> of <?php echo $perf['total_staff']; ?></small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Department Modal -->
<div class="modal fade" id="addDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Add New Department</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Department Name *</label>
                        <input type="text" class="form-control" name="department_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Contact Email</label>
                            <input type="email" class="form-control" name="contact_email">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" class="form-control" name="contact_phone">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Head of Department</label>
                        <select class="form-select" name="head_of_department">
                            <option value="">Select Head</option>
                            <?php 
                            $heads_result->data_seek(0);
                            while($head = $heads_result->fetch_assoc()): ?>
                                <option value="<?php echo $head['user_id']; ?>">
                                    <?php echo htmlspecialchars($head['full_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_department" class="btn btn-primary">Add Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewDepartmentStats(deptId) {
    // In a real implementation, this would show detailed statistics
    alert('Department statistics would be displayed here. This feature requires additional implementation.');
}
</script>

<style>
.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: box-shadow 0.3s ease;
}

.card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.badge {
    font-size: 0.75em;
}
</style>

<?php include '../includes/footer.php'; ?>