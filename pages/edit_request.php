<?php
// Authentication check
require_once '../includes/db_connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Edit Request";
$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Get request ID from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: view_requests.php");
    exit();
}

$request_id = (int)$_GET['id'];

// Check if request exists and belongs to user (or admin)
$check_sql = "SELECT r.*, c.category_name, u.full_name 
              FROM service_requests r 
              JOIN categories c ON r.category_id = c.category_id
              JOIN users u ON r.user_id = u.user_id
              WHERE r.request_id = ? AND (r.user_id = ? OR ? = 'admin') 
              AND r.status = 'pending'";
$stmt = $db->preparedQuery($check_sql, [$request_id, $user_id, $_SESSION['user_role']]);
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    header("Location: view_requests.php");
    exit();
}

// Get existing images for this request
$images_sql = "SELECT * FROM service_request_images WHERE request_id = ? ORDER BY uploaded_at DESC";
$images_stmt = $db->preparedQuery($images_sql, [$request_id]);
$existing_images = $images_stmt->get_result();

// Initialize variables for form persistence
$category_id = $request['category_id'];
$title = $request['title'];
$description = $request['description'];
$location = $request['location'];
$priority = $request['priority'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle request details update
    if (isset($_POST['update_request'])) {
        $category_id = trim($_POST['category_id']);
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $location = trim($_POST['location']);
        $priority = $_POST['priority'] ?? 'medium';
        
        // Validate inputs
        if ($category_id <= 0 || empty($title) || empty($description) || empty($location)) {
            $error_message = 'Please fill in all required fields';
        } else {
            // Update request
            $sql = "UPDATE service_requests 
                    SET category_id = ?, title = ?, description = ?, 
                        location = ?, priority = ?, submission_date = NOW() 
                    WHERE request_id = ? AND (user_id = ? OR ? = 'admin')";
            
            $stmt = $db->preparedQuery($sql, [
                $category_id, $title, $description, $location, $priority, 
                $request_id, $user_id, $_SESSION['user_role']
            ]);
            
            if ($stmt) {
                // Log the edit
                $log_sql = "
                    INSERT INTO status_updates 
                    (request_id, updated_by, old_status, new_status, update_notes)
                    VALUES (?, ?, 'pending', 'pending', 'Request details edited by user')
                ";
                $db->preparedQuery($log_sql, [$request_id, $user_id]);
                
                $success_message = 'Request updated successfully!';
            } else {
                $error_message = 'Error updating request. Please try again.';
            }
        }
    }
    
    // Handle image upload
    if (isset($_POST['upload_images']) && !empty($_FILES['new_images']['name'][0])) {
        $upload_dir = __DIR__ . '/../uploads/requests/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        $uploaded_count = 0;
        
        foreach ($_FILES['new_images']['tmp_name'] as $index => $tmp_name) {
            if ($_FILES['new_images']['error'][$index] !== UPLOAD_ERR_OK) {
                continue;
            }
            
            $file_name = $_FILES['new_images']['name'][$index];
            $file_type = $_FILES['new_images']['type'][$index];
            $file_size = $_FILES['new_images']['size'][$index];
            
            // Validate file
            if (!in_array($file_type, $allowed_types)) {
                $error_message = "Invalid file type for: $file_name. Allowed: JPG, PNG, GIF, WebP";
                continue;
            }
            
            if ($file_size > $max_size) {
                $error_message = "File too large: $file_name (Max 5MB)";
                continue;
            }
            
            // Security check
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $tmp_name);
            finfo_close($finfo);
            
            if (!in_array($mime_type, $allowed_types)) {
                $error_message = "Invalid file format for: $file_name";
                continue;
            }
            
            // Generate unique filename
            $ext = pathinfo($file_name, PATHINFO_EXTENSION);
            $safe_name = preg_replace('/[^a-zA-Z0-9\._-]/', '_', basename($file_name, ".$ext"));
            $new_name = 'req_' . $request_id . '_' . time() . '_' . $index . '_' . $safe_name . '.' . $ext;
            $destination = $upload_dir . $new_name;
            
            // Create thumbnail directory if needed
            $thumb_dir = $upload_dir . 'thumbs/';
            if (!is_dir($thumb_dir)) {
                mkdir($thumb_dir, 0755, true);
            }
            
            if (move_uploaded_file($tmp_name, $destination)) {
                // Create thumbnail
                createThumbnail($destination, $thumb_dir . $new_name, 300);
                
                // Save to database
                $db->preparedQuery(
                    "INSERT INTO service_request_images (request_id, filename, uploaded_at) VALUES (?, ?, NOW())", 
                    [$request_id, $new_name]
                );
                
                $uploaded_count++;
                
                // Log image addition
                $log_sql = "INSERT INTO status_updates (request_id, updated_by, old_status, new_status, update_notes) 
                            VALUES (?, ?, 'pending', 'pending', 'Images uploaded by user')";
                $db->preparedQuery($log_sql, [$request_id, $user_id]);
            }
        }
        
        if ($uploaded_count > 0) {
            $success_message = ($success_message ? $success_message . ' ' : '') . 
                              "$uploaded_count image(s) uploaded successfully!";
        }
        
        // Refresh images list
        $images_stmt = $db->preparedQuery($images_sql, [$request_id]);
        $existing_images = $images_stmt->get_result();
    }
    
    // Handle image deletion
    if (isset($_POST['delete_images'])) {
        $deleted_count = 0;
        
        if (isset($_POST['selected_images']) && is_array($_POST['selected_images'])) {
            foreach ($_POST['selected_images'] as $image_id) {
                $image_id = (int)$image_id;
                
                // Get image details
                $img_sql = "SELECT filename FROM service_request_images WHERE image_id = ? AND request_id = ?";
                $img_stmt = $db->preparedQuery($img_sql, [$image_id, $request_id]);
                $img_result = $img_stmt->get_result();
                
                if ($img_result->num_rows > 0) {
                    $image = $img_result->fetch_assoc();
                    $file_path = $upload_dir . $image['filename'];
                    $thumb_path = $upload_dir . 'thumbs/' . $image['filename'];
                    
                    // Delete files
                    if (file_exists($file_path)) unlink($file_path);
                    if (file_exists($thumb_path)) unlink($thumb_path);
                    
                    // Delete from database
                    $delete_sql = "DELETE FROM service_request_images WHERE image_id = ? AND request_id = ?";
                    $db->preparedQuery($delete_sql, [$image_id, $request_id]);
                    
                    $deleted_count++;
                    
                    // Log deletion
                    $log_sql = "INSERT INTO status_updates (request_id, updated_by, old_status, new_status, update_notes) 
                                VALUES (?, ?, 'pending', 'pending', 'Images deleted by user')";
                    $db->preparedQuery($log_sql, [$request_id, $user_id]);
                }
            }
        }
        
        if ($deleted_count > 0) {
            $success_message = ($success_message ? $success_message . ' ' : '') . 
                              "$deleted_count image(s) deleted successfully!";
        }
        
        // Refresh images list
        $images_stmt = $db->preparedQuery($images_sql, [$request_id]);
        $existing_images = $images_stmt->get_result();
    }
}

// Function to create thumbnails
function createThumbnail($source, $destination, $width = 300) {
    $info = getimagesize($source);
    
    if (!$info) {
        return false;
    }
    
    switch ($info[2]) {
        case IMAGETYPE_JPEG:
            $image = imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_PNG:
            $image = imagecreatefrompng($source);
            break;
        case IMAGETYPE_GIF:
            $image = imagecreatefromgif($source);
            break;
        case IMAGETYPE_WEBP:
            $image = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }
    
    if (!$image) {
        return false;
    }
    
    $src_width = imagesx($image);
    $src_height = imagesy($image);
    $height = ($width / $src_width) * $src_height;
    
    $thumbnail = imagecreatetruecolor($width, $height);
    
    // Preserve transparency for PNG and GIF
    if ($info[2] == IMAGETYPE_PNG || $info[2] == IMAGETYPE_GIF) {
        imagealphablending($thumbnail, false);
        imagesavealpha($thumbnail, true);
        $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
        imagefilledrectangle($thumbnail, 0, 0, $width, $height, $transparent);
    }
    
    imagecopyresampled($thumbnail, $image, 0, 0, 0, 0, $width, $height, $src_width, $src_height);
    
    switch ($info[2]) {
        case IMAGETYPE_JPEG:
            imagejpeg($thumbnail, $destination, 85);
            break;
        case IMAGETYPE_PNG:
            imagepng($thumbnail, $destination, 8);
            break;
        case IMAGETYPE_GIF:
            imagegif($thumbnail, $destination);
            break;
        case IMAGETYPE_WEBP:
            imagewebp($thumbnail, $destination, 85);
            break;
    }
    
    imagedestroy($image);
    imagedestroy($thumbnail);
    
    return true;
}
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card">
            <div class="card-header bg-warning text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="fas fa-edit me-2"></i>Edit Service Request
                    </h4>
                    <div>
                        <span class="badge bg-light text-dark me-2">
                            ID: #<?php echo str_pad($request_id, 6, '0', STR_PAD_LEFT); ?>
                        </span>
                        <a href="view_request.php?id=<?php echo $request_id; ?>" class="btn btn-light btn-sm">
                            <i class="fas fa-eye me-1"></i>View Request
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="card-body">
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
                
                <!-- Current Request Info -->
                <div class="card mb-4 border-info">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>Current Request Information
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Submitted By:</strong> 
                                    <?php echo htmlspecialchars($request['full_name']); ?>
                                </p>
                                <p><strong>Submitted On:</strong> 
                                    <?php echo date('F j, Y \a\t h:i A', strtotime($request['submission_date'])); ?>
                                </p>
                                <p><strong>Current Status:</strong> 
                                    <span class="badge bg-warning">Pending</span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Category:</strong> 
                                    <span class="badge bg-primary">
                                        <?php echo ucfirst($request['category_name']); ?>
                                    </span>
                                </p>
                                <p><strong>Priority:</strong> 
                                    <span class="badge bg-<?php 
                                        echo $request['priority'] == 'high' ? 'danger' : 
                                             ($request['priority'] == 'medium' ? 'warning' : 'success'); 
                                    ?>">
                                        <?php echo ucfirst($request['priority']); ?>
                                    </span>
                                </p>
                                <p><strong>Images:</strong> 
                                    <span class="badge bg-secondary">
                                        <?php echo $existing_images->num_rows; ?> uploaded
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Left Column: Request Details Form -->
                    <div class="col-lg-6">
                        <!-- Edit Form -->
                        <form method="POST" action="" id="editRequestForm">
                            <!-- Category Selection -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">
                                    <i class="fas fa-tags me-2"></i>Issue Category *
                                </label>
                                <select class="form-select" name="category_id" required>
                                    <option value="">Select a category</option>
                                    <?php
                                    // Get categories from database
                                    $cat_sql = "SELECT * FROM categories ORDER BY category_name";
                                    $cat_result = $db->query($cat_sql);
                                    
                                    while($category_row = $cat_result->fetch_assoc()):
                                        $selected = ($category_id == $category_row['category_id']) ? 'selected' : '';
                                    ?>
                                        <option value="<?php echo $category_row['category_id']; ?>" <?php echo $selected; ?>>
                                            <?php echo ucfirst($category_row['category_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <!-- Request Details -->
                            <div class="mb-3">
                                <label for="title" class="form-label fw-bold">
                                    <i class="fas fa-heading me-2"></i>Title of Issue *
                                </label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?php echo htmlspecialchars($title); ?>"
                                       placeholder="Brief, descriptive title" required maxlength="200">
                                <small class="text-muted">Make it clear and specific</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label fw-bold">
                                    <i class="fas fa-align-left me-2"></i>Detailed Description *
                                </label>
                                <textarea class="form-control" id="description" name="description" 
                                          rows="5" required><?php echo htmlspecialchars($description); ?></textarea>
                                <small class="text-muted">Provide specific details about the issue</small>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-8">
                                    <label for="location" class="form-label fw-bold">
                                        <i class="fas fa-map-marker-alt me-2"></i>Location *
                                    </label>
                                    <input type="text" class="form-control" id="location" name="location" 
                                           value="<?php echo htmlspecialchars($location); ?>"
                                           placeholder="Specific location details" required>
                                    <small class="text-muted">Be precise about the location</small>
                                </div>
                                <div class="col-md-4">
                                    <label for="priority" class="form-label fw-bold">
                                        <i class="fas fa-exclamation-circle me-2"></i>Priority
                                    </label>
                                    <select class="form-select" id="priority" name="priority">
                                        <option value="low" <?php echo $priority == 'low' ? 'selected' : ''; ?>>Low Priority</option>
                                        <option value="medium" <?php echo $priority == 'medium' ? 'selected' : ''; ?>>Medium Priority</option>
                                        <option value="high" <?php echo $priority == 'high' ? 'selected' : ''; ?>>High Priority</option>
                                    </select>
                                </div>
                            </div>
                            
                            <!-- Request Details Update Button -->
                            <div class="d-grid gap-2 mb-4">
                                <button type="submit" name="update_request" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i>Update Request Details
                                </button>
                            </div>
                        </form>
                        
                        <!-- Delete Request Button -->
                        <div class="mt-4">
                            <button type="button" class="btn btn-danger w-100" 
                                    onclick="confirmDelete(<?php echo $request_id; ?>)">
                                <i class="fas fa-trash me-2"></i>Delete Entire Request
                            </button>
                        </div>
                    </div>
                    
                    <!-- Right Column: Image Management -->
                    <div class="col-lg-6">
                        <!-- Upload New Images -->
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-upload me-2"></i>Upload New Images
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" enctype="multipart/form-data" id="uploadImagesForm">
                                    <div class="mb-3">
                                        <label for="new_images" class="form-label">Select Images</label>
                                        <input type="file" name="new_images[]" class="form-control" 
                                               id="new_images" multiple accept=".jpg,.jpeg,.png,.gif,.webp">
                                        <small class="text-muted">
                                            Max 5MB per image. You can select multiple images (JPG, PNG, GIF, WebP).
                                        </small>
                                    </div>
                                    
                                    <div id="imagePreview" class="row mb-3" style="display: none;">
                                        <!-- Image previews will be added here -->
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="upload_images" class="btn btn-success">
                                            <i class="fas fa-upload me-2"></i>Upload Selected Images
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Existing Images -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-images me-2"></i>Existing Images
                                    <span class="badge bg-secondary ms-2"><?php echo $existing_images->num_rows; ?></span>
                                </h5>
                                <?php if($existing_images->num_rows > 0): ?>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="toggleSelectAll()">
                                    <i class="fas fa-check-square me-1"></i>Select All
                                </button>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <?php if($existing_images->num_rows > 0): ?>
                                    <form method="POST" action="" id="manageImagesForm">
                                        <div class="row" id="imageGallery">
                                            <?php 
                                            $existing_images->data_seek(0); // Reset pointer
                                            while($image = $existing_images->fetch_assoc()): 
                                                $image_path = '../uploads/requests/' . $image['filename'];
                                                $thumb_path = '../uploads/requests/thumbs/' . $image['filename'];
                                                $file_exists = file_exists($thumb_path) ? $thumb_path : $image_path;
                                            ?>
                                            <div class="col-md-4 col-sm-6 mb-3">
                                                <div class="card h-100 image-card">
                                                    <div class="card-img-top-container position-relative">
                                                        <img src="<?php echo $file_exists; ?>" 
                                                             class="card-img-top" 
                                                             alt="Request Image"
                                                             style="height: 150px; object-fit: cover; cursor: pointer;"
                                                             onclick="viewImage('<?php echo $image_path; ?>')">
                                                        <div class="position-absolute top-0 end-0 m-1">
                                                            <input type="checkbox" 
                                                                   class="form-check-input image-checkbox" 
                                                                   name="selected_images[]" 
                                                                   value="<?php echo $image['image_id']; ?>"
                                                                   id="img_<?php echo $image['image_id']; ?>">
                                                        </div>
                                                    </div>
                                                    <div class="card-body p-2">
                                                        <small class="text-muted d-block">
                                                            <?php echo date('M d, Y', strtotime($image['uploaded_at'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endwhile; ?>
                                        </div>
                                        
                                        <div class="mt-3 d-grid gap-2">
                                            <button type="submit" name="delete_images" class="btn btn-danger"
                                                    onclick="return confirm('Are you sure you want to delete the selected images? This action cannot be undone.')">
                                                <i class="fas fa-trash me-2"></i>Delete Selected Images
                                            </button>
                                        </div>
                                    </form>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-image fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No images uploaded yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Editing Guidelines -->
        <div class="card mt-4">
            <div class="card-header bg-light">
                <h6 class="mb-0">
                    <i class="fas fa-lightbulb me-2"></i>Editing Guidelines
                </h6>
            </div>
            <div class="card-body">
                <ul class="mb-0">
                    <li>You can only edit requests that are in <strong>"Pending"</strong> status</li>
                    <li>Once a request is being processed, you cannot edit it</li>
                    <li>You can upload new images or delete existing ones</li>
                    <li>Maximum file size for images is 5MB each</li>
                    <li>Allowed image formats: JPG, PNG, GIF, WebP</li>
                    <li>For urgent changes, contact the municipal office directly</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Lightbox CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css">

<script>
function confirmDelete(requestId) {
    if (confirm('Are you sure you want to delete this request? This action cannot be undone.')) {
        window.location.href = 'delete_request.php?id=' + requestId;
    }
}

// Character counter for title
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('title');
    const charCount = document.createElement('small');
    charCount.className = 'text-muted float-end';
    charCount.id = 'charCount';
    titleInput.parentNode.appendChild(charCount);
    
    function updateCharCount() {
        const maxLength = 200;
        const currentLength = titleInput.value.length;
        charCount.textContent = `${currentLength}/${maxLength} characters`;
        
        if (currentLength > maxLength * 0.9) {
            charCount.className = 'text-warning float-end';
        } else {
            charCount.className = 'text-muted float-end';
        }
    }
    
    titleInput.addEventListener('input', updateCharCount);
    updateCharCount(); // Initial call
    
    // Image preview for new uploads
    const imageUpload = document.getElementById('new_images');
    const imagePreview = document.getElementById('imagePreview');
    
    if (imageUpload) {
        imageUpload.addEventListener('change', function() {
            imagePreview.innerHTML = '';
            const files = this.files;
            
            if (files.length > 0) {
                imagePreview.style.display = 'block';
                
                for (let i = 0; i < files.length; i++) {
                    const file = files[i];
                    if (!file.type.startsWith('image/')) continue;
                    
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const col = document.createElement('div');
                        col.className = 'col-md-4 col-sm-6 mb-2';
                        col.innerHTML = `
                            <div class="card">
                                <img src="${e.target.result}" class="card-img-top" 
                                     alt="Preview" style="height: 100px; object-fit: cover;">
                                <div class="card-body p-2">
                                    <small class="d-block text-truncate">${file.name}</small>
                                    <small class="text-muted">${(file.size / 1024 / 1024).toFixed(2)} MB</small>
                                </div>
                            </div>
                        `;
                        imagePreview.appendChild(col);
                    }
                    reader.readAsDataURL(file);
                }
            } else {
                imagePreview.style.display = 'none';
            }
        });
    }
    
    // Form validation
    const editRequestForm = document.getElementById('editRequestForm');
    if (editRequestForm) {
        editRequestForm.addEventListener('submit', function(e) {
            const title = document.getElementById('title').value.trim();
            const description = document.getElementById('description').value.trim();
            const location = document.getElementById('location').value.trim();
            
            if (!title || !description || !location) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return false;
            }
        });
    }
    
    // Confirm before leaving with unsaved changes
    let formChanged = false;
    const formInputs = document.querySelectorAll('#editRequestForm input, #editRequestForm textarea, #editRequestForm select');
    formInputs.forEach(input => {
        input.addEventListener('input', function() {
            formChanged = true;
        });
    });
    
    window.addEventListener('beforeunload', function(e) {
        if (formChanged) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
});

// Select all images for deletion
function toggleSelectAll() {
    const checkboxes = document.querySelectorAll('.image-checkbox');
    const selectAllBtn = event.currentTarget;
    const allChecked = Array.from(checkboxes).every(cb => cb.checked);
    
    checkboxes.forEach(cb => {
        cb.checked = !allChecked;
    });
    
    selectAllBtn.innerHTML = allChecked 
        ? '<i class="fas fa-check-square me-1"></i>Select All'
        : '<i class="fas fa-times me-1"></i>Deselect All';
}

// View image in lightbox
function viewImage(src) {
    const lightbox = document.createElement('div');
    lightbox.className = 'lightbox-overlay';
    lightbox.innerHTML = `
        <div class="lightbox-content">
            <img src="${src}" alt="Full size image" style="max-width: 90%; max-height: 90vh;">
            <button class="lightbox-close">&times;</button>
        </div>
    `;
    document.body.appendChild(lightbox);
    
    lightbox.addEventListener('click', function(e) {
        if (e.target.className === 'lightbox-overlay' || e.target.className === 'lightbox-close') {
            document.body.removeChild(lightbox);
        }
    });
}

// Initialize form submissions
document.addEventListener('DOMContentLoaded', function() {
    // Handle form submissions separately
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            // Prevent default only for specific forms if needed
            // Let each form handle its own submission
        });
    });
});
</script>

<!-- Lightbox JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>

<style>
.card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: box-shadow 0.3s ease;
}

.card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
}

.image-card {
    cursor: pointer;
}

.image-card:hover {
    transform: translateY(-2px);
    transition: transform 0.3s ease;
}

.card-img-top-container {
    overflow: hidden;
    height: 150px;
}

.lightbox-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.9);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.lightbox-content {
    position: relative;
    max-width: 90%;
    max-height: 90%;
}

.lightbox-close {
    position: absolute;
    top: -40px;
    right: 0;
    background: none;
    border: none;
    color: white;
    font-size: 30px;
    cursor: pointer;
}

.badge {
    font-size: 0.8em;
}

.alert {
    border: none;
    border-radius: 8px;
}

.form-select {
    padding: 10px 15px;
    border-radius: 10px;
}

textarea.form-control {
    resize: vertical;
    min-height: 120px;
}

.card.border-info {
    border-width: 2px;
}
</style>

<?php include '../includes/footer.php'; ?>