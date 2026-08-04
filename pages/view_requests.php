<?php
// Authentication check
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "My Requests";
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Get filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$priority = isset($_GET['priority']) ? $_GET['priority'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$sql = "SELECT r.*, c.category_name,
        (SELECT MAX(update_time) FROM status_updates WHERE request_id = r.request_id) as last_updated
        FROM service_requests r 
        JOIN categories c ON r.category_id = c.category_id 
        WHERE r.user_id = ?";
        
$params = [$user_id];
$types = 'i';

// Add filters
if ($status && $status != 'all') {
    $sql .= " AND r.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($category && $category != 'all') {
    $sql .= " AND c.category_name = ?";
    $params[] = $category;
    $types .= 's';
}

if ($priority && $priority != 'all') {
    $sql .= " AND r.priority = ?";
    $params[] = $priority;
    $types .= 's';
}

if ($search) {
    $sql .= " AND (r.title LIKE ? OR r.description LIKE ? OR r.location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

$sql .= " ORDER BY r.submission_date DESC";

// Execute query
$stmt = $db->preparedQuery($sql, $params);
$result = $stmt->get_result();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-list me-2"></i>My Service Requests
            </h4>
            <a href="submit_request.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus-circle me-2"></i>New Request
            </a>
        </div>
        
        <div class="card-body">
            <!-- Filter Controls -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="" class="row g-2">
                        <div class="col-md-3">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="all" <?php echo empty($status) || $status == 'all' ? 'selected' : ''; ?>>All Status</option>
                                <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="in_progress" <?php echo $status == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="resolved" <?php echo $status == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="rejected" <?php echo $status == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="all" <?php echo empty($category) || $category == 'all' ? 'selected' : ''; ?>>All Categories</option>
                                <?php
                                $cat_sql = "SELECT DISTINCT c.category_name 
                                            FROM categories c 
                                            JOIN service_requests r ON c.category_id = r.category_id 
                                            WHERE r.user_id = ? 
                                            ORDER BY c.category_name";
                                $cat_stmt = $db->preparedQuery($cat_sql, [$user_id]);
                                $categories = $cat_stmt->get_result();
                                
                                while($cat = $categories->fetch_assoc()):
                                ?>
                                    <option value="<?php echo $cat['category_name']; ?>" 
                                        <?php echo $category == $cat['category_name'] ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($cat['category_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <select name="priority" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="all" <?php echo empty($priority) || $priority == 'all' ? 'selected' : ''; ?>>All Priorities</option>
                                <option value="low" <?php echo $priority == 'low' ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo $priority == 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo $priority == 'high' ? 'selected' : ''; ?>>High</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if($status || $category || $priority || $search): ?>
                                    <a href="view_requests.php" class="btn btn-outline-danger">
                                        <i class="fas fa-times"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
                
                <div class="col-md-4 text-end">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                        <a href="export_my_requests.php" class="btn btn-outline-success">
                            <i class="fas fa-file-export me-1"></i>Export
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Requests Table -->
            <?php if ($result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="80">ID</th>
                                <th>Title</th>
                                <th width="120">Category</th>
                                <th width="120">Status</th>
                                <th width="100">Priority</th>
                                <th width="120">Submitted</th>
                                <th width="120">Last Updated</th>
                                <th width="100">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): 
                                // Status badge colors
                                $status_class = '';
                                $status_text = '';
                                switch($row['status']) {
                                    case 'pending':
                                        $status_class = 'warning';
                                        $status_text = 'Pending';
                                        break;
                                    case 'in_progress':
                                        $status_class = 'info';
                                        $status_text = 'In Progress';
                                        break;
                                    case 'resolved':
                                        $status_class = 'success';
                                        $status_text = 'Resolved';
                                        break;
                                    case 'rejected':
                                        $status_class = 'danger';
                                        $status_text = 'Rejected';
                                        break;
                                    default:
                                        $status_class = 'secondary';
                                        $status_text = ucfirst($row['status']);
                                }
                                
                                // Priority badge colors
                                $priority_class = '';
                                switch($row['priority']) {
                                    case 'low':
                                        $priority_class = 'success';
                                        break;
                                    case 'medium':
                                        $priority_class = 'warning';
                                        break;
                                    case 'high':
                                        $priority_class = 'danger';
                                        break;
                                    default:
                                        $priority_class = 'secondary';
                                }
                            ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo str_pad($row['request_id'], 6, '0', STR_PAD_LEFT); ?></strong>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <strong><?php echo htmlspecialchars($row['title']); ?></strong>
                                            <small class="text-muted truncate-text">
                                                <?php echo htmlspecialchars(substr($row['description'], 0, 60)); ?>
                                                <?php if(strlen($row['description']) > 60): ?>...<?php endif; ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">
                                            <?php echo htmlspecialchars($row['category_name']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $priority_class; ?>">
                                            <?php echo ucfirst($row['priority']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            <?php echo date('M d, Y', strtotime($row['submission_date'])); ?><br>
                                            <span class="text-muted"><?php echo date('h:i A', strtotime($row['submission_date'])); ?></span>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if($row['last_updated']): ?>
                                            <small>
                                                <?php echo date('M d, Y', strtotime($row['last_updated'])); ?><br>
                                                <span class="text-muted"><?php echo date('h:i A', strtotime($row['last_updated'])); ?></span>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="view_request.php?id=<?php echo $row['request_id']; ?>" 
                                               class="btn btn-outline-primary" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if($row['status'] == 'pending'): ?>
                                                <a href="edit_request.php?id=<?php echo $row['request_id']; ?>" 
                                                   class="btn btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="delete_request.php?id=<?php echo $row['request_id']; ?>" 
                                                   class="btn btn-outline-danger" title="Delete"
                                                   onclick="return confirm('Are you sure you want to delete this request?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Summary -->
                <div class="mt-4 p-3 bg-light rounded">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h5><?php echo $result->num_rows; ?></h5>
                            <small class="text-muted">Total Requests</small>
                        </div>
                        <div class="col-md-3">
                            <h5 class="text-warning">
                                <?php 
                                    // Count pending requests
                                    $pending_sql = "SELECT COUNT(*) as count FROM service_requests 
                                                   WHERE user_id = ? AND status = 'pending'";
                                    $pending_stmt = $db->preparedQuery($pending_sql, [$user_id]);
                                    echo $pending_stmt->get_result()->fetch_assoc()['count'];
                                ?>
                            </h5>
                            <small class="text-muted">Pending</small>
                        </div>
                        <div class="col-md-3">
                            <h5 class="text-info">
                                <?php 
                                    // Count in progress requests
                                    $progress_sql = "SELECT COUNT(*) as count FROM service_requests 
                                                    WHERE user_id = ? AND status = 'in_progress'";
                                    $progress_stmt = $db->preparedQuery($progress_sql, [$user_id]);
                                    echo $progress_stmt->get_result()->fetch_assoc()['count'];
                                ?>
                            </h5>
                            <small class="text-muted">In Progress</small>
                        </div>
                        <div class="col-md-3">
                            <h5 class="text-success">
                                <?php 
                                    // Count resolved requests
                                    $resolved_sql = "SELECT COUNT(*) as count FROM service_requests 
                                                    WHERE user_id = ? AND status = 'resolved'";
                                    $resolved_stmt = $db->preparedQuery($resolved_sql, [$user_id]);
                                    echo $resolved_stmt->get_result()->fetch_assoc()['count'];
                                ?>
                            </h5>
                            <small class="text-muted">Resolved</small>
                        </div>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <h5>No Requests Found</h5>
                    <p class="text-muted">
                        <?php if($status || $category || $priority || $search): ?>
                            No requests match your filters. <a href="view_requests.php">Clear filters</a>
                        <?php else: ?>
                            You haven't submitted any service requests yet.
                        <?php endif; ?>
                    </p>
                    <a href="submit_request.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>Submit Your First Request
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Status Legend -->
    <div class="card mt-4">
        <div class="card-header">
            <h6 class="mb-0">
                <i class="fas fa-info-circle me-2"></i>Status Legend
            </h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <span class="badge bg-warning me-2">Pending</span>
                    <small>Request received, awaiting action</small>
                </div>
                <div class="col-md-3 mb-2">
                    <span class="badge bg-info me-2">In Progress</span>
                    <small>Municipal team is working on it</small>
                </div>
                <div class="col-md-3 mb-2">
                    <span class="badge bg-success me-2">Resolved</span>
                    <small>Issue has been fixed</small>
                </div>
                <div class="col-md-3 mb-2">
                    <span class="badge bg-danger me-2">Rejected</span>
                    <small>Request cannot be processed</small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.truncate-text {
    max-width: 200px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.table td {
    vertical-align: middle;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

.badge {
    font-size: 0.75em;
    padding: 0.4em 0.8em;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
}

@media print {
    .card-header, .btn-group, .form-select, .input-group {
        display: none !important;
    }
    
    .table {
        font-size: 12px;
    }
}
</style>

<script>
// Auto-submit form on filter change
document.addEventListener('DOMContentLoaded', function() {
    // Highlight current status filter
    const statusFilter = document.querySelector('select[name="status"]');
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            this.form.submit();
        });
    }
    
    // Highlight current category filter
    const categoryFilter = document.querySelector('select[name="category"]');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            this.form.submit();
        });
    }
    
    // Highlight current priority filter
    const priorityFilter = document.querySelector('select[name="priority"]');
    if (priorityFilter) {
        priorityFilter.addEventListener('change', function() {
            this.form.submit();
        });
    }
    
    // Add row click to view details
    const tableRows = document.querySelectorAll('tbody tr');
    tableRows.forEach(row => {
        row.addEventListener('click', function(e) {
            // Don't trigger if clicking on buttons
            if (!e.target.closest('a') && !e.target.closest('button')) {
                const viewLink = this.querySelector('a[href*="view_request.php"]');
                if (viewLink) {
                    window.location.href = viewLink.href;
                }
            }
        });
        
        // Add hover effect
        row.style.cursor = 'pointer';
    });
});
</script>

<?php include '../includes/footer.php'; ?>
