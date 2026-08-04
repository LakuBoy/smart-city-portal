<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Manage Requests";

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    if (isset($_POST['request_ids']) && is_array($_POST['request_ids'])) {
        $ids = array_map('intval', $_POST['request_ids']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        
        switch($_POST['bulk_action']) {
            case 'delete':
                $sql = "DELETE FROM service_requests WHERE request_id IN ($placeholders)";
                $db->preparedQuery($sql, $ids);
                break;
            case 'status':
                if (isset($_POST['bulk_status'])) {
                    $sql = "UPDATE service_requests SET status = ? WHERE request_id IN ($placeholders)";
                    $params = array_merge([$_POST['bulk_status']], $ids);
                    $db->preparedQuery($sql, $params);
                }
                break;
        }
        header("Location: manage_requests.php?updated=1");
        exit();
    }
}

// Get filter parameters
$status = $_GET['status'] ?? '';
$category = $_GET['category'] ?? '';
$priority = $_GET['priority'] ?? '';
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$sql = "SELECT SQL_CALC_FOUND_ROWS r.*, u.full_name, u.email, c.category_name,
               a.full_name as assigned_admin
        FROM service_requests r 
        JOIN users u ON r.user_id = u.user_id 
        JOIN categories c ON r.category_id = c.category_id 
        LEFT JOIN users a ON r.assigned_to = a.user_id 
        WHERE 1=1";

$params = [];
$types = '';

if ($status) {
    $sql .= " AND r.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($category) {
    $sql .= " AND c.category_name = ?";
    $params[] = $category;
    $types .= 's';
}

if ($priority) {
    $sql .= " AND r.priority = ?";
    $params[] = $priority;
    $types .= 's';
}

if ($search) {
    $sql .= " AND (r.title LIKE ? OR r.description LIKE ? OR u.full_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

$sql .= " ORDER BY r.submission_date DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Execute query
$stmt = $db->preparedQuery($sql, $params);
$requests = $stmt->get_result();

// Get total count
$count_result = $db->query("SELECT FOUND_ROWS() as total");
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-tasks me-2"></i>Manage Service Requests
            </h4>
            <div>
                <a href="export_requests.php" class="btn btn-success btn-sm">
                    <i class="fas fa-file-export me-1"></i>Export
                </a>
            </div>
        </div>

        <div class="card-body">
            <!-- Filters -->
            <form method="GET" class="row g-3 mb-4">
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo $status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="resolved" <?php echo $status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="rejected" <?php echo $status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <select name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php
                        $cats = $db->query("SELECT category_name FROM categories");
                        while($cat = $cats->fetch_assoc()):
                        ?>
                            <option value="<?php echo $cat['category_name']; ?>" 
                                <?php echo $category == $cat['category_name'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst($cat['category_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <select name="priority" class="form-select">
                        <option value="">All Priorities</option>
                        <option value="low" <?php echo $priority == 'low' ? 'selected' : ''; ?>>Low</option>
                        <option value="medium" <?php echo $priority == 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="high" <?php echo $priority == 'high' ? 'selected' : ''; ?>>High</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter me-1"></i>Filter
                    </button>
                </div>
            </form>

            <!-- Bulk Actions Form -->
            <form method="POST" id="bulkForm" class="mb-3">
                <div class="d-flex align-items-center mb-3">
                    <select name="bulk_action" class="form-select me-2" style="width: auto;">
                        <option value="">Bulk Actions</option>
                        <option value="delete">Delete Selected</option>
                        <option value="status">Change Status</option>
                    </select>
                    
                    <select name="bulk_status" class="form-select me-2" style="width: auto; display: none;" id="bulkStatus">
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    
                    <button type="submit" class="btn btn-secondary" id="applyBulk">
                        Apply
                    </button>
                </div>

                <!-- Requests Table -->
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="30">
                                    <input type="checkbox" id="selectAll">
                                </th>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Submitted By</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Date</th>
                                <th>Assigned To</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($requests->num_rows > 0): ?>
                                <?php while($row = $requests->fetch_assoc()): 
                                    $status_class = [
                                        'pending' => 'warning',
                                        'in_progress' => 'info',
                                        'resolved' => 'success',
                                        'rejected' => 'danger'
                                    ][$row['status']] ?? 'secondary';
                                ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="request_ids[]" 
                                                   value="<?php echo $row['request_id']; ?>"
                                                   class="request-checkbox">
                                        </td>
                                        <td>#<?php echo str_pad($row['request_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td>
                                            <a href="../admin/view_request.php?id=<?php echo $row['request_id']; ?>">
                                                <?php echo htmlspecialchars(substr($row['title'], 0, 30)); ?>...
                                            </a>
                                        </td>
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
                                                <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $row['priority'] == 'high' ? 'danger' : ($row['priority'] == 'medium' ? 'warning' : 'success'); ?>">
                                                <?php echo ucfirst($row['priority']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($row['submission_date'])); ?></td>
                                        <td>
                                            <?php if($row['assigned_admin']): ?>
                                                <small><?php echo htmlspecialchars($row['assigned_admin']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">Unassigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="../admin/view_request.php?id=<?php echo $row['request_id']; ?>" 
                                                   class="btn btn-outline-primary" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="update_status.php?id=<?php echo $row['request_id']; ?>" 
                                                   class="btn btn-outline-success" title="Update">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete=<?php echo $row['request_id']; ?>" 
                                                   class="btn btn-outline-danger" title="Delete"
                                                   onclick="return confirm('Delete this request?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <h5>No requests found</h5>
                                        <p class="text-muted">Try adjusting your filters</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page-1])); ?>">
                                Previous
                            </a>
                        </li>
                        
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page+1])); ?>">
                                Next
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    // Bulk actions functionality
    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.request-checkbox');
        const bulkAction = document.querySelector('select[name="bulk_action"]');
        const bulkStatus = document.getElementById('bulkStatus');
        
        // Select all checkboxes
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
        });
        
        // Show/hide status dropdown
        bulkAction.addEventListener('change', function() {
            bulkStatus.style.display = this.value === 'status' ? 'inline-block' : 'none';
        });
        
        // Confirm bulk delete
        document.getElementById('bulkForm').addEventListener('submit', function(e) {
            const action = bulkAction.value;
            const checked = document.querySelectorAll('.request-checkbox:checked').length;
            
            if (action === 'delete' && checked > 0) {
                if (!confirm(`Delete ${checked} request(s)? This action cannot be undone.`)) {
                    e.preventDefault();
                }
            }
        });
    });
</script>

<?php include '../includes/footer.php'; ?>