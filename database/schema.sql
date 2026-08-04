<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Reports & Analytics";

// Fetch date range if submitted
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date   = $_GET['to_date'] ?? date('Y-m-d');
$report_type = $_GET['report_type'] ?? 'Daily Summary';

// =======================
// Fetch Dashboard Stats
// =======================
$stats_stmt = $db->preparedQuery("
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
        ROUND(AVG(TIMESTAMPDIFF(HOUR, submission_date, COALESCE(resolution_date, NOW()))),2) as avg_resolution_hours,
        COUNT(DISTINCT user_id) as unique_users
    FROM service_requests
    WHERE submission_date BETWEEN ? AND ?
", [$from_date, $to_date]);

$stats = $stats_stmt->get_result()->fetch_assoc();

// =======================
// Requests by Category
// =======================
$category_stmt = $db->preparedQuery("
    SELECT c.category_name, COUNT(r.request_id) AS total_requests
    FROM categories c
    LEFT JOIN service_requests r 
      ON c.category_id = r.category_id 
      AND r.submission_date BETWEEN ? AND ?
    GROUP BY c.category_id
    ORDER BY total_requests DESC
", [$from_date, $to_date]);

$categories = [];
while ($row = $category_stmt->get_result()->fetch_assoc()) {
    $categories[] = $row;
}

// =======================
// Monthly Trend (requests per month)
// =======================
$trend_stmt = $db->preparedQuery("
    SELECT DATE_FORMAT(submission_date, '%Y-%m') AS month, COUNT(*) AS total_requests
    FROM service_requests
    WHERE submission_date BETWEEN ? AND ?
    GROUP BY month
    ORDER BY month ASC
", [$from_date, $to_date]);

$monthly_trend = [];
while ($row = $trend_stmt->get_result()->fetch_assoc()) {
    $monthly_trend[] = $row;
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h4 class="mb-0">
                <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
            </h4>
        </div>

        <div class="card-body">
            <!-- Date Range Selector -->
            <form method="GET" class="row mb-4">
                <div class="col-md-3">
                    <label class="form-label">From Date</label>
                    <input type="date" name="from_date" class="form-control" value="<?= htmlspecialchars($from_date) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To Date</label>
                    <input type="date" name="to_date" class="form-control" value="<?= htmlspecialchars($to_date) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Report Type</label>
                    <select name="report_type" class="form-select">
                        <option <?= $report_type === 'Daily Summary' ? 'selected' : '' ?>>Daily Summary</option>
                        <option <?= $report_type === 'Category Analysis' ? 'selected' : '' ?>>Category Analysis</option>
                        <option <?= $report_type === 'Performance Metrics' ? 'selected' : '' ?>>Performance Metrics</option>
                        <option <?= $report_type === 'User Activity' ? 'selected' : '' ?>>User Activity</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary w-100">
                        <i class="fas fa-filter me-2"></i>Generate Report
                    </button>
                </div>
            </form>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-primary"><?= $stats['total_requests'] ?></h2>
                            <p class="text-muted">Total Requests</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-success"><?= $stats['resolved_requests'] ?></h2>
                            <p class="text-muted">Resolved Requests</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-info"><?= $stats['avg_resolution_hours'] ?>h</h2>
                            <p class="text-muted">Avg. Resolution Time</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-warning"><?= $stats['unique_users'] ?></h2>
                            <p class="text-muted">Unique Users</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Charts -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-chart-pie me-2"></i>Requests by Category
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-group">
                                <?php foreach ($categories as $cat): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?= htmlspecialchars($cat['category_name']) ?>
                                        <span class="badge bg-primary rounded-pill"><?= $cat['total_requests'] ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">
                                <i class="fas fa-chart-line me-2"></i>Monthly Trend
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-group">
                                <?php foreach ($monthly_trend as $month): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <?= htmlspecialchars($month['month']) ?>
                                        <span class="badge bg-success rounded-pill"><?= $month['total_requests'] ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Export Options -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-file-export me-2"></i>Export Reports
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center mb-3">
                            <a href="export_data.php?type=csv" class="text-decoration-none">
                                <div class="p-3 border rounded">
                                    <i class="fas fa-file-csv fa-2x text-success mb-2"></i>
                                    <h6>CSV Format</h6>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <a href="export_data.php?type=pdf" class="text-decoration-none">
                                <div class="p-3 border rounded">
                                    <i class="fas fa-file-pdf fa-2x text-danger mb-2"></i>
                                    <h6>PDF Format</h6>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <a href="export_data.php?type=excel" class="text-decoration-none">
                                <div class="p-3 border rounded">
                                    <i class="fas fa-file-excel fa-2x text-success mb-2"></i>
                                    <h6>Excel Format</h6>
                                </div>
                            </a>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <a href="#" class="text-decoration-none" onclick="window.print()">
                                <div class="p-3 border rounded">
                                    <i class="fas fa-print fa-2x text-primary mb-2"></i>
                                    <h6>Print Report</h6>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
