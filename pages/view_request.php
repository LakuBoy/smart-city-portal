<?php
// pages/view_request.php - View Individual Request with Edit/Delete
require_once '../includes/config.php';
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: view_requests.php");
    exit();
}

$request_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$success_message = '';
$error_message = '';

// Handle Delete Request
if (isset($_POST['delete_request'])) {
    // Check if user owns this request or is admin
    $check_sql = "SELECT user_id FROM service_requests WHERE request_id = ?";
    $check_stmt = $db->preparedQuery($check_sql, [$request_id]);
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $request_data = $check_result->fetch_assoc();
        
        // User can delete if they own the request or are admin
        if ($request_data['user_id'] == $user_id || $user_role == 'admin') {
            // Begin transaction
            $db->getConnection()->begin_transaction();
            
            try {
                // Get images to delete from filesystem
                $images_sql = "SELECT filename FROM service_request_images WHERE request_id = ?";
                $images_stmt = $db->preparedQuery($images_sql, [$request_id]);
                $images_result = $images_stmt->get_result();
                
                // Delete image files
                while ($image = $images_result->fetch_assoc()) {
                    $file_path = __DIR__ . '/../uploads/requests/' . $image['filename'];
                    $thumb_path = __DIR__ . '/../uploads/requests/thumbs/' . $image['filename'];
                    
                    if (file_exists($file_path)) unlink($file_path);
                    if (file_exists($thumb_path)) unlink($thumb_path);
                }
                
                // Delete status updates first (foreign key constraint)
                $delete_updates_sql = "DELETE FROM status_updates WHERE request_id = ?";
                $db->preparedQuery($delete_updates_sql, [$request_id]);
                
                // Delete images from database
                $delete_images_sql = "DELETE FROM service_request_images WHERE request_id = ?";
                $db->preparedQuery($delete_images_sql, [$request_id]);
                
                // Delete the request
                $delete_sql = "DELETE FROM service_requests WHERE request_id = ?";
                $delete_stmt = $db->preparedQuery($delete_sql, [$request_id]);
                
                if ($delete_stmt) {
                    $db->getConnection()->commit();
                    $success_message = "Request deleted successfully!";
                    // Redirect after 2 seconds
                    header("refresh:2;url=view_requests.php");
                } else {
                    $db->getConnection()->rollback();
                    $error_message = "Failed to delete request.";
                }
            } catch (Exception $e) {
                $db->getConnection()->rollback();
                $error_message = "Error: " . $e->getMessage();
            }
        } else {
            $error_message = "You don't have permission to delete this request.";
        }
    }
}

// Handle Edit Request (Form Submission)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_request'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $priority = $_POST['priority'];
    $category_id = (int)$_POST['category_id'];
    
    // Validate inputs
    if (empty($title) || empty($description) || empty($location)) {
        $error_message = 'Please fill in all required fields';
    } else {
        // Check if user owns this request
        $check_sql = "SELECT user_id, status FROM service_requests WHERE request_id = ?";
        $check_stmt = $db->preparedQuery($check_sql, [$request_id]);
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $request_data = $check_result->fetch_assoc();
            
            // User can edit if they own the request and it's pending, or is admin
            if (($request_data['user_id'] == $user_id && $request_data['status'] == 'pending') || $user_role == 'admin') {
                
                // Get category name if needed
                $cat_sql = "SELECT category_name FROM categories WHERE category_id = ?";
                $cat_stmt = $db->preparedQuery($cat_sql, [$category_id]);
                $cat_result = $cat_stmt->get_result();
                
                if ($cat_result->num_rows > 0) {
                    $category_row = $cat_result->fetch_assoc();
                    $category_name = $category_row['category_name'];
                    
                    // Update the request
                    $update_sql = "UPDATE service_requests SET 
                                  title = ?, 
                                  description = ?, 
                                  location = ?, 
                                  priority = ?, 
                                  category = ?,
                                  category_id = ?
                                  WHERE request_id = ?";
                    
                    $update_stmt = $db->preparedQuery($update_sql, [
                        $title, $description, $location, $priority, 
                        $category_name, $category_id, $request_id
                    ]);
                    
                    if ($update_stmt) {
                        // Log the edit
                        $log_sql = "INSERT INTO status_updates (request_id, updated_by, new_status, update_notes) 
                                    VALUES (?, ?, ?, ?)";
                        $db->preparedQuery($log_sql, [
                            $request_id, 
                            $user_id, 
                            $request_data['status'], 
                            "Request details updated by " . ($user_role == 'admin' ? 'admin' : 'user')
                        ]);
                        
                        $success_message = 'Request updated successfully!';
                        // Refresh the page data
                        header("Location: view_request.php?id=" . $request_id);
                        exit();
                    } else {
                        $error_message = 'Failed to update request.';
                    }
                } else {
                    $error_message = 'Invalid category selected.';
                }
            } else {
                $error_message = 'You cannot edit this request. Only pending requests can be edited.';
            }
        }
    }
}

// Get request details
$sql = "SELECT r.*, c.category_name, c.category_id, u.full_name, u.email, u.phone_number,
        (SELECT MAX(update_time) FROM status_updates WHERE request_id = r.request_id) as last_updated
        FROM service_requests r 
        LEFT JOIN categories c ON r.category_id = c.category_id
        LEFT JOIN users u ON r.user_id = u.user_id
        WHERE r.request_id = ? AND (r.user_id = ? OR ? = 'admin')";
        
$stmt = $db->preparedQuery($sql, [$request_id, $user_id, $user_role]);
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    header("Location: view_requests.php");
    exit();
}

// Get uploaded images for this request
$images_sql = "SELECT * FROM service_request_images WHERE request_id = ? ORDER BY uploaded_at DESC";
$images_stmt = $db->preparedQuery($images_sql, [$request_id]);
$images = $images_stmt->get_result();

$page_title = "Request #" . str_pad($request_id, 6, '0', STR_PAD_LEFT);

// Get status updates
$updates_sql = "SELECT su.*, u.full_name 
                FROM status_updates su
                LEFT JOIN users u ON su.updated_by = u.user_id
                WHERE su.request_id = ?
                ORDER BY su.update_time DESC";
$updates_stmt = $db->preparedQuery($updates_sql, [$request_id]);
$updates = $updates_stmt->get_result();

// Check if user can edit/delete
$can_edit = ($request['user_id'] == $user_id && $request['status'] == 'pending') || $user_role == 'admin';
$can_delete = ($request['user_id'] == $user_id && $request['status'] == 'pending') || $user_role == 'admin';

// Get categories for edit form
$categories_sql = "SELECT * FROM categories ORDER BY category_name";
$categories_result = $db->query($categories_sql);

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="fas fa-file-alt me-2"></i>Request Details
                </h4>
                <div>
                    <span class="badge bg-light text-dark me-2">
                        ID: #<?php echo str_pad($request_id, 6, '0', STR_PAD_LEFT); ?>
                    </span>
                    <a href="view_requests.php" class="btn btn-light btn-sm me-2">
                        <i class="fas fa-arrow-left me-1"></i>Back to List
                    </a>
                    
                    <?php if($can_edit): ?>
                        <button type="button" class="btn btn-warning btn-sm me-2" 
                                data-bs-toggle="modal" data-bs-target="#editModal">
                            <i class="fas fa-edit me-1"></i>Edit
                        </button>
                    <?php endif; ?>
                    
                    <?php if($can_delete): ?>
                        <button type="button" class="btn btn-danger btn-sm" 
                                data-bs-toggle="modal" data-bs-target="#deleteModal">
                            <i class="fas fa-trash me-1"></i>Delete
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card-body">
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
                
                <!-- Request Header -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <h3><?php echo htmlspecialchars($request['title']); ?></h3>
                        <div class="d-flex align-items-center mb-2">
                            <span class="badge bg-primary me-2">
                                <?php echo htmlspecialchars($request['category_name']); ?>
                            </span>
                            <span class="badge bg-<?php echo getStatusColor($request['status']); ?> me-2">
                                <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                            </span>
                            <span class="badge bg-<?php echo getPriorityColor($request['priority']); ?>">
                                <?php echo ucfirst($request['priority']); ?> Priority
                            </span>
                        </div>
                        <p class="text-muted mb-0">
                            Submitted on <?php echo date('F j, Y \a\t h:i A', strtotime($request['submission_date'])); ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <?php if($user_role == 'admin'): ?>
                            <a href="../admin/update_status.php?id=<?php echo $request_id; ?>" 
                               class="btn btn-success btn-sm">
                                <i class="fas fa-sync-alt me-1"></i>Update Status
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Request Details -->
                <div class="row mb-4">
                    <div class="col-lg-8">
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-align-left me-2"></i>Description
                                </h6>
                            </div>
                            <div class="card-body">
                                <p><?php echo nl2br(htmlspecialchars($request['description'])); ?></p>
                            </div>
                        </div>
                        
                        <!-- Uploaded Images -->
                        <?php if($images->num_rows > 0): ?>
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-images me-2"></i>Uploaded Images
                                    <span class="badge bg-secondary ms-2"><?php echo $images->num_rows; ?></span>
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3" id="imageGallery">
                                    <?php 
                                    $images->data_seek(0); // Reset pointer
                                    while($image = $images->fetch_assoc()): 
                                        $image_path = '../uploads/requests/' . $image['filename'];
                                        $thumb_path = '../uploads/requests/thumbs/' . $image['filename'];
                                        $file_exists = file_exists($thumb_path) ? $thumb_path : $image_path;
                                    ?>
                                    <div class="col-md-4 col-sm-6">
                                        <div class="card h-100">
                                            <a href="<?php echo $image_path; ?>" data-lightbox="request-<?php echo $request_id; ?>" 
                                               data-title="<?php echo htmlspecialchars($request['title']); ?>">
                                                <img src="<?php echo $file_exists; ?>" 
                                                     class="card-img-top" 
                                                     alt="Request Image"
                                                     style="height: 200px; object-fit: cover;">
                                            </a>
                                            <div class="card-body p-2">
                                                <small class="text-muted">
                                                    <?php echo date('M d, Y', strtotime($image['uploaded_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-map-marker-alt me-2"></i>Location Details
                                </h6>
                            </div>
                            <div class="card-body">
                                <p><strong>Address:</strong> <?php echo htmlspecialchars($request['location']); ?></p>
                                <?php if($request['latitude'] && $request['longitude']): ?>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Latitude:</strong> <?php echo $request['latitude']; ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Longitude:</strong> <?php echo $request['longitude']; ?></p>
                                        </div>
                                    </div>
                                    <div id="map" style="height: 300px; width: 100%; border-radius: 8px;"></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sidebar with Metadata -->
                    <div class="col-lg-4">
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-info-circle me-2"></i>Request Information
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted d-block">Submitted By</small>
                                    <strong><?php echo htmlspecialchars($request['full_name']); ?></strong>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Email</small>
                                    <strong><?php echo $request['email']; ?></strong>
                                </div>
                                <?php if($request['phone_number']): ?>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Phone</small>
                                    <strong><?php echo $request['phone_number']; ?></strong>
                                </div>
                                <?php endif; ?>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Submission Date</small>
                                    <strong><?php echo date('M d, Y', strtotime($request['submission_date'])); ?></strong>
                                </div>
                                <?php if($request['resolution_date']): ?>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Resolution Date</small>
                                    <strong><?php echo date('M d, Y', strtotime($request['resolution_date'])); ?></strong>
                                </div>
                                <?php endif; ?>
                                <?php if($request['resolution_notes']): ?>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Resolution Notes</small>
                                    <p><?php echo nl2br(htmlspecialchars($request['resolution_notes'])); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <!-- Quick Stats -->
                                <div class="mt-4 pt-3 border-top">
                                    <small class="text-muted d-block mb-2">Quick Stats</small>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="text-center p-2 bg-light rounded">
                                                <small class="text-muted d-block">Images</small>
                                                <strong class="d-block"><?php echo $images->num_rows; ?></strong>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="text-center p-2 bg-light rounded">
                                                <small class="text-muted d-block">Updates</small>
                                                <strong class="d-block"><?php echo $updates->num_rows; ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Image Upload (for admin or request owner) -->
                        <?php if($can_edit): ?>
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">
                                    <i class="fas fa-upload me-2"></i>Add More Images
                                </h6>
                            </div>
                            <div class="card-body">
                                <form action="upload_image.php" method="POST" enctype="multipart/form-data" id="addImageForm">
                                    <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
                                    <div class="mb-3">
                                        <input type="file" name="new_image" class="form-control" accept=".jpg,.jpeg,.png,.gif,.webp">
                                        <small class="text-muted">Max size 5MB</small>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                        <i class="fas fa-upload me-1"></i>Upload Image
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Status Updates Timeline -->
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-history me-2"></i>Status History
                        </h6>
                    </div>
                    <div class="card-body">
                        <?php if($updates->num_rows > 0): ?>
                            <div class="timeline">
                                <?php while($update = $updates->fetch_assoc()): ?>
                                    <div class="timeline-item mb-3">
                                        <div class="timeline-marker bg-<?php echo getStatusColor($update['new_status']); ?>"></div>
                                        <div class="timeline-content">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="mb-1">
                                                    Status changed to 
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
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center">No status updates yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title" id="editModalLabel">
                        <i class="fas fa-edit me-2"></i>Edit Request #<?php echo str_pad($request_id, 6, '0', STR_PAD_LEFT); ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_title" class="form-label">Title *</label>
                        <input type="text" class="form-control" id="edit_title" name="title" 
                               value="<?php echo htmlspecialchars($request['title']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_category" class="form-label">Category *</label>
                        <select class="form-select" id="edit_category" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php 
                            $categories_result->data_seek(0); // Reset pointer
                            while($cat = $categories_result->fetch_assoc()): ?>
                                <option value="<?php echo $cat['category_id']; ?>"
                                    <?php echo ($cat['category_id'] == $request['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($cat['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_description" class="form-label">Description *</label>
                        <textarea class="form-control" id="edit_description" name="description" 
                                  rows="4" required><?php echo htmlspecialchars($request['description']); ?></textarea>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="edit_location" class="form-label">Location *</label>
                            <input type="text" class="form-control" id="edit_location" name="location" 
                                   value="<?php echo htmlspecialchars($request['location']); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="edit_priority" class="form-label">Priority</label>
                            <select class="form-select" id="edit_priority" name="priority">
                                <option value="low" <?php echo $request['priority'] == 'low' ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo $request['priority'] == 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo $request['priority'] == 'high' ? 'selected' : ''; ?>>High</option>
                            </select>
                        </div>
                    </div>
                    
                    <?php if($request['latitude'] && $request['longitude']): ?>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="edit_latitude" class="form-label">Latitude</label>
                            <input type="text" class="form-control" id="edit_latitude" name="latitude" 
                                   value="<?php echo $request['latitude']; ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_longitude" class="form-label">Longitude</label>
                            <input type="text" class="form-control" id="edit_longitude" name="longitude" 
                                   value="<?php echo $request['longitude']; ?>" readonly>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="edit_request" class="btn btn-warning">Update Request</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirm Delete
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle fa-2x mb-3"></i>
                        <h5>Are you sure you want to delete this request?</h5>
                        <p class="mb-1"><strong>Request ID:</strong> #<?php echo str_pad($request_id, 6, '0', STR_PAD_LEFT); ?></p>
                        <p class="mb-1"><strong>Title:</strong> <?php echo htmlspecialchars($request['title']); ?></p>
                        <p class="mb-0"><strong>Category:</strong> <?php echo htmlspecialchars($request['category_name']); ?></p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Warning:</strong> This action cannot be undone. All status updates, images, and related data will be permanently deleted.
                    </div>
                    
                    <?php if($request['status'] == 'resolved'): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-lightbulb me-2"></i>
                        This request is already resolved. Are you sure you want to delete it?
                    </div>
                    <?php endif; ?>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="confirmDelete" required>
                        <label class="form-check-label" for="confirmDelete">
                            I understand this action is permanent and cannot be undone
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_request" class="btn btn-danger" id="deleteButton" disabled>
                        <i class="fas fa-trash me-1"></i>Delete Permanently
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Lightbox CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css">

<!-- Map Script -->
<?php if($request['latitude'] && $request['longitude']): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var map = L.map('map').setView([<?php echo $request['latitude']; ?>, <?php echo $request['longitude']; ?>], 15);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    L.marker([<?php echo $request['latitude']; ?>, <?php echo $request['longitude']; ?>])
        .addTo(map)
        .bindPopup("Request Location: <?php echo addslashes($request['title']); ?>")
        .openPopup();
});
</script>
<?php endif; ?>

<!-- Lightbox JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>

<!-- JavaScript for Delete Confirmation -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Enable/disable delete button based on checkbox
    const confirmCheckbox = document.getElementById('confirmDelete');
    const deleteButton = document.getElementById('deleteButton');
    
    if (confirmCheckbox && deleteButton) {
        confirmCheckbox.addEventListener('change', function() {
            deleteButton.disabled = !this.checked;
        });
    }
    
    // Auto-focus the first field in edit modal
    const editModal = document.getElementById('editModal');
    if (editModal) {
        editModal.addEventListener('shown.bs.modal', function() {
            document.getElementById('edit_title').focus();
        });
    }
    
    // Confirm before closing edit modal if changes were made
    let formChanged = false;
    const editForm = editModal ? editModal.querySelector('form') : null;
    
    if (editForm) {
        const formInputs = editForm.querySelectorAll('input, textarea, select');
        formInputs.forEach(input => {
            input.addEventListener('input', function() {
                formChanged = true;
            });
        });
        
        editModal.addEventListener('hide.bs.modal', function(event) {
            if (formChanged) {
                if (!confirm('You have unsaved changes. Are you sure you want to close?')) {
                    event.preventDefault();
                }
            }
        });
    }
    
    // Handle additional image upload form
    const addImageForm = document.getElementById('addImageForm');
    if (addImageForm) {
        addImageForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Image uploaded successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Error uploading image: ' + error);
            });
        });
    }
});
</script>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    padding-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -30px;
    top: 5px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.timeline-content {
    padding-left: 20px;
    border-left: 2px solid #e0e0e0;
}

.timeline-item:last-child .timeline-content {
    border-left: none;
}

.modal-header {
    border-radius: 0;
}

#map {
    width: 100%;
    height: 300px;
}

/* Image gallery styles */
#imageGallery .card {
    transition: transform 0.3s ease;
}

#imageGallery .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

#imageGallery img {
    cursor: pointer;
}

.image-preview-container {
    max-height: 200px;
    overflow: hidden;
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