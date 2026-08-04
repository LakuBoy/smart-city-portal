<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Reports & Analytics";

$from_date   = $_GET['from_date'] ?? date('Y-m-01');
$to_date     = $_GET['to_date'] ?? date('Y-m-d');
$report_type = $_GET['report_type'] ?? 'Daily Summary';

// =======================
// Fetch Dashboard Stats
// =======================
$stats_sql = "
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_requests,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_requests,
        ROUND(AVG(TIMESTAMPDIFF(HOUR, submission_date, COALESCE(resolution_date, NOW()))),2) as avg_resolution_hours,
        COUNT(DISTINCT user_id) as unique_users
    FROM service_requests
    WHERE submission_date BETWEEN '$from_date' AND '$to_date'
";

$stats_result = $db->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// =======================
// Requests by Category
// =======================
$category_sql = "
    SELECT c.category_name, COUNT(r.request_id) AS total_requests
    FROM categories c
    LEFT JOIN service_requests r 
      ON c.category_id = r.category_id 
      AND r.submission_date BETWEEN '$from_date' AND '$to_date'
    GROUP BY c.category_id
    ORDER BY total_requests DESC
";

$category_result = $db->query($category_sql);
$categories = [];
while ($row = $category_result->fetch_assoc()) {
    $categories[] = $row;
}

// =======================
// Monthly Trend
// =======================
$trend_sql = "
    SELECT DATE_FORMAT(submission_date, '%Y-%m') AS month, COUNT(*) AS total_requests
    FROM service_requests
    WHERE submission_date BETWEEN '$from_date' AND '$to_date'
    GROUP BY month
    ORDER BY month ASC
";

$trend_result = $db->query($trend_sql);
$monthly_trend = [];
while ($row = $trend_result->fetch_assoc()) {
    $monthly_trend[] = $row;
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h4 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h4>
        </div>
        <div class="card-body">

            <!-- Date Range & Report Type -->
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
                    <button class="btn btn-primary w-100"><i class="fas fa-filter me-2"></i>Generate Report</button>
                </div>
            </form>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-primary"><?= $stats['total_requests'] ?? 0 ?></h2>
                            <p class="text-muted">Total Requests</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-success"><?= isset($stats['resolved_requests']) && $stats['total_requests'] > 0 ? round(($stats['resolved_requests'] / $stats['total_requests']) * 100) . '%' : '0%' ?></h2>
                            <p class="text-muted">Resolution Rate</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-info"><?= $stats['avg_resolution_hours'] ?? 0 ?>h</h2>
                            <p class="text-muted">Avg. Response Time</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 class="text-warning"><?= $stats['unique_users'] ?? 0 ?></h2>
                            <p class="text-muted">Unique Users</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Requests by Category</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-chart-line me-2"></i>Monthly Trend</h6>
                        </div>
                        <div class="card-body">
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Export Options -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-file-export me-2"></i>Export Reports</h6>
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

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
/* ===============================
   DATA FROM PHP
================================ */
const categoryLabels = <?= json_encode(array_column($categories, 'category_name')) ?>;
const categoryData   = <?= json_encode(array_column($categories, 'total_requests')) ?>;

const trendLabels = <?= json_encode(array_column($monthly_trend, 'month')) ?>;
const trendData   = <?= json_encode(array_column($monthly_trend, 'total_requests')) ?>;

/* ===============================
   PIE CHART – REQUESTS BY CATEGORY
================================ */
const categoryCtx = document.getElementById('categoryChart').getContext('2d');

new Chart(categoryCtx, {
    type: 'pie',
    data: {
        labels: categoryLabels,
        datasets: [{
            data: categoryData,
            backgroundColor: [
                '#4e73df', '#1cc88a', '#36b9cc',
                '#f6c23e', '#e74a3b', '#858796',
                '#fd7e14', '#6f42c1', '#20c997'
            ],
            hoverOffset: 12
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    boxWidth: 14,
                    padding: 15
                }
            },
            tooltip: {
                callbacks: {
                    label: function (context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const value = context.raw;
                        const percent = total ? ((value / total) * 100).toFixed(1) : 0;
                        return ` ${context.label}: ${value} requests (${percent}%)`;
                    }
                }
            }
        }
    }
});

/* ===============================
   LINE CHART – MONTHLY TREND
================================ */
const trendCtx = document.getElementById('trendChart').getContext('2d');

new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [{
            label: 'Service Requests',
            data: trendData,
            borderColor: '#4e73df',
            backgroundColor: 'rgba(78, 115, 223, 0.15)',
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointHoverRadius: 8,
            pointBackgroundColor: '#4e73df'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            tooltip: {
                mode: 'index',
                intersect: false,
                callbacks: {
                    label: function (context) {
                        return ` ${context.parsed.y} requests`;
                    }
                }
            },
            legend: {
                display: false
            }
        },
        interaction: {
            mode: 'nearest',
            axis: 'x',
            intersect: false
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                },
                title: {
                    display: true,
                    text: 'Number of Requests'
                }
            },
            x: {
                title: {
                    display: true,
                    text: 'Month'
                }
            }
        }
    }
});
</script>


<?php include '../includes/footer.php'; ?>
