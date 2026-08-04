<?php
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "System Settings";

/* ===============================
   LOAD SETTINGS
================================ */
$settings = [];
$res = $db->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $res->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

/* ===============================
   SAVE SETTINGS
================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['update_category'])) {

    $checkboxes = ['notify_status', 'notify_new_request', 'enable_2fa'];
    foreach ($checkboxes as $cb) {
        if (!isset($_POST[$cb])) {
            $_POST[$cb] = '0';
        }
    }

    foreach ($_POST as $key => $value) {
        if (!preg_match('/^[a-z0-9_]+$/', $key)) {
            continue;
        }

        $key   = $db->getConnection()->real_escape_string($key);
        $value = $db->getConnection()->real_escape_string(trim($value));

        $db->query("
            INSERT INTO system_settings (setting_key, setting_value)
            VALUES ('$key', '$value')
            ON DUPLICATE KEY UPDATE setting_value = '$value'
        ");
    }

    $_SESSION['success'] = "Settings updated successfully.";
    header("Location: settings.php");
    exit();
}

/* ===============================
   UPDATE CATEGORY
================================ */
if (isset($_POST['update_category'])) {

    $category_id    = (int)$_POST['category_id'];
    $priority_level = $_POST['priority_level'];
    $is_active      = (int)$_POST['is_active'];

    $sql = "UPDATE categories 
            SET priority_level = ?, is_active = ? 
            WHERE category_id = ?";

    $db->preparedQuery($sql, [$priority_level, $is_active, $category_id]);

    $_SESSION['success'] = "Category updated successfully.";
    header("Location: settings.php#categories");
    exit();
}

include '../includes/header.php';
?>

<div class="container-fluid">
<div class="card">
<div class="card-header">
    <h4 class="mb-0"><i class="fas fa-cogs me-2"></i>System Settings</h4>
</div>

<div class="card-body">

<?php if (!empty($_SESSION['success'])): ?>
<div class="alert alert-success">
    <?= $_SESSION['success']; unset($_SESSION['success']); ?>
</div>
<?php endif; ?>

<ul class="nav nav-tabs mb-4">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#general">General</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#email">Email</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#categories">Categories</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#security">Security</button></li>
</ul>

<div class="tab-content">

<!-- ================= GENERAL ================= -->
<div class="tab-pane fade show active" id="general">
<form method="post">
<input type="hidden" name="site_url" value="<?= SITE_URL ?>">

<label>Site Name</label>
<input type="text" name="site_name" class="form-control mb-2" value="<?= $settings['site_name'] ?? '' ?>">

<label>Default Response Time (Days)</label>
<input type="number" name="default_response_days" class="form-control mb-2" value="<?= $settings['default_response_days'] ?? 7 ?>">

<label>Max Requests per User</label>
<input type="number" name="max_requests_per_user" class="form-control mb-2" value="<?= $settings['max_requests_per_user'] ?? 50 ?>">

<label>Site Description</label>
<textarea name="site_description" class="form-control mb-3"><?= $settings['site_description'] ?? '' ?></textarea>

<button class="btn btn-primary">Save General Settings</button>
</form>
</div>

<!-- ================= EMAIL ================= -->
<div class="tab-pane fade" id="email">
<form method="post">

<input type="text" name="smtp_host" class="form-control mb-2" placeholder="SMTP Host" value="<?= $settings['smtp_host'] ?? '' ?>">
<input type="number" name="smtp_port" class="form-control mb-2" placeholder="SMTP Port" value="<?= $settings['smtp_port'] ?? 587 ?>">
<input type="email" name="sender_email" class="form-control mb-2" placeholder="Sender Email" value="<?= $settings['sender_email'] ?? '' ?>">

<div class="form-check">
    <input type="checkbox" name="notify_status" value="1" <?= !empty($settings['notify_status']) ? 'checked' : '' ?>>
    <label>Email on status update</label>
</div>

<div class="form-check">
    <input type="checkbox" name="notify_new_request" value="1" <?= !empty($settings['notify_new_request']) ? 'checked' : '' ?>>
    <label>Email on new request</label>
</div>

<button class="btn btn-primary mt-3">Save Email Settings</button>
</form>
</div>

<!-- ================= CATEGORIES ================= -->
<div class="tab-pane fade" id="categories">

<table class="table table-bordered table-sm">
<thead class="table-light">
<tr>
    <th>Name</th>
    <th>Priority</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>
<tbody>

<?php
$cats = $db->query("SELECT * FROM categories ORDER BY category_name");
while ($c = $cats->fetch_assoc()):
?>
<tr>
<form method="post">
    <td><?= htmlspecialchars($c['category_name']) ?></td>

    <td>
        <select name="priority_level" class="form-select form-select-sm">
            <option value="low" <?= $c['priority_level']=='low'?'selected':'' ?>>Low</option>
            <option value="medium" <?= $c['priority_level']=='medium'?'selected':'' ?>>Medium</option>
            <option value="high" <?= $c['priority_level']=='high'?'selected':'' ?>>High</option>
        </select>
    </td>

    <td>
        <select name="is_active" class="form-select form-select-sm">
            <option value="1" <?= $c['is_active'] ? 'selected' : '' ?>>Active</option>
            <option value="0" <?= !$c['is_active'] ? 'selected' : '' ?>>Inactive</option>
        </select>
    </td>

    <td>
        <input type="hidden" name="category_id" value="<?= $c['category_id'] ?>">
        <input type="hidden" name="update_category" value="1">
        <button class="btn btn-sm btn-primary">Save</button>
    </td>
</form>
</tr>
<?php endwhile; ?>

</tbody>
</table>

</div>

<!-- ================= SECURITY ================= -->
<div class="tab-pane fade" id="security">
<form method="post">

<label>Session Timeout (minutes)</label>
<input type="number" name="session_timeout" class="form-control mb-2" value="<?= $settings['session_timeout'] ?? 30 ?>">

<label>Max Login Attempts</label>
<input type="number" name="max_login_attempts" class="form-control mb-2" value="<?= $settings['max_login_attempts'] ?? 5 ?>">

<div class="form-check">
    <input type="checkbox" name="enable_2fa" value="1" <?= !empty($settings['enable_2fa']) ? 'checked' : '' ?>>
    <label>Enable 2FA</label>
</div>

<button class="btn btn-primary mt-3">Save Security Settings</button>
</form>
</div>

</div>
</div>
</div>
</div>

<?php include '../includes/footer.php'; ?>
