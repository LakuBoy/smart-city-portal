 
<?php
// Start session and include config FIRST
require_once '../includes/config.php';

// Authentication check
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Dashboard";
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
?>

<?php include '../includes/header.php'; ?>

<!-- Welcome Card -->
<div class="card bg-primary text-white mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-8">
                <h3 class="card-title">
                    <i class="fas fa-user-circle me-2"></i>
                    Welcome back, <?php echo $_SESSION['full_name']; ?>!
                </h3>
                <p class="card-text">
                    <?php if($user_role == 'citizen'): ?>
                        Thank you for helping make Juba a better city. Here's an overview of your requests.
                    <?php else: ?>
                        Welcome to the administrator dashboard. Manage service requests efficiently.
                    <?php endif; ?>
                </p>
            </div>
            <div class="col-md-4 text-end">
                <a href="submit_request.php" class="btn btn-light">
                    <i class="fas fa-plus-circle me-2"></i>Submit New Request
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <?php
    // Get statistics for the user
    $stats_sql = "SELECT 
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        COUNT(*) as total
        FROM service_requests 
        WHERE user_id = ?";
    
    $stmt = $db->preparedQuery($stats_sql, [$user_id]);
    $stats = $stmt->get_result()->fetch_assoc();
    ?>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Requests</h6>
                        <h3 class="mb-0"><?php echo $stats['total']; ?></h3>
                    </div>
                    <div class="icon-circle bg-primary">
                        <i class="fas fa-list text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Pending</h6>
                        <h3 class="mb-0"><?php echo $stats['pending']; ?></h3>
                    </div>
                    <div class="icon-circle bg-warning">
                        <i class="fas fa-clock text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">In Progress</h6>
                        <h3 class="mb-0"><?php echo $stats['in_progress']; ?></h3>
                    </div>
                    <div class="icon-circle bg-info">
                        <i class="fas fa-tasks text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card stat-card border-start border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Resolved</h6>
                        <h3 class="mb-0"><?php echo $stats['resolved']; ?></h3>
                    </div>
                    <div class="icon-circle bg-success">
                        <i class="fas fa-check-circle text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Requests -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="fas fa-history me-2"></i>Recent Requests
        </h5>
        <a href="view_requests.php" class="btn btn-sm btn-outline-primary">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body">
        <?php
        // Get recent requests
        $sql = "SELECT r.*, c.category_name 
                FROM service_requests r 
                JOIN categories c ON r.category_id = c.category_id
                WHERE r.user_id = ? 
                ORDER BY r.submission_date DESC 
                LIMIT 10";
        
        $stmt = $db->preparedQuery($sql, [$user_id]);
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Date Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): 
                            // Status badge colors
                            $status_class = '';
                            if ($row['status'] == 'pending') $status_class = 'warning';
                            elseif ($row['status'] == 'in_progress') $status_class = 'info';
                            elseif ($row['status'] == 'resolved') $status_class = 'success';
                            else $status_class = 'danger';
                        ?>
                            <tr>
                                <td>#<?php echo str_pad($row['request_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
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
                                <td><?php echo date('M d, Y', strtotime($row['submission_date'])); ?></td>
                                <td>
                                    <a href="view_requests.php?id=<?php echo $row['request_id']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h5>No Requests Yet</h5>
                <p class="text-muted">You haven't submitted any service requests yet.</p>
                <a href="submit_request.php" class="btn btn-primary">
                    <i class="fas fa-plus-circle me-2"></i>Submit Your First Request
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Quick Stats by Category -->
<?php if($stats['total'] > 0): ?>
<div class="card mt-4">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-chart-pie me-2"></i>Requests by Category
        </h5>
    </div>
    <div class="card-body">
        <?php
        $category_sql = "SELECT c.category_name, COUNT(r.request_id) as count
                         FROM categories c
                         LEFT JOIN service_requests r ON c.category_id = r.category_id AND r.user_id = ?
                         GROUP BY c.category_name";
        
        $stmt = $db->preparedQuery($category_sql, [$user_id]);
        $categories = $stmt->get_result();
        ?>
        
        <div class="row">
            <?php while($cat = $categories->fetch_assoc()): 
                $percentage = $stats['total'] > 0 ? round(($cat['count'] / $stats['total']) * 100) : 0;
            ?>
                <div class="col-md-4 mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span><?php echo ucfirst($cat['category_name']); ?></span>
                        <span><?php echo $cat['count']; ?> (<?php echo $percentage; ?>%)</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar" role="progressbar" 
                             style="width: <?php echo $percentage; ?>%;"
                             aria-valuenow="<?php echo $percentage; ?>" 
                             aria-valuemin="0" 
                             aria-valuemax="100"></div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
    .icon-circle {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
    
    .progress-bar {
        background-color: var(--primary-color);
        border-radius: 5px;
    }
</style>

<?php include '../includes/footer.php'; ?>