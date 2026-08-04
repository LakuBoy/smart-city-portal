<?php
// Authentication check
require_once '../includes/config.php';
require_once '../includes/db_connection.php';

function createThumbnail(string $source, string $destination, int $maxWidth = 300): bool
{
    $info = getimagesize($source);
    if (!$info) return false;

    [$width, $height] = $info;
    $mime = $info['mime'];

    switch ($mime) {
        case 'image/jpeg':
            $srcImage = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $srcImage = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $srcImage = imagecreatefromgif($source);
            break;
        case 'image/webp':
            $srcImage = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }

    $ratio = $width / $height;
    $newWidth = $maxWidth;
    $newHeight = (int)($maxWidth / $ratio);

    $thumb = imagecreatetruecolor($newWidth, $newHeight);

    // Preserve transparency
    imagecolortransparent($thumb, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
    imagealphablending($thumb, false);
    imagesavealpha($thumb, true);

    imagecopyresampled($thumb, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    switch ($mime) {
        case 'image/jpeg':
            imagejpeg($thumb, $destination, 85);
            break;
        case 'image/png':
            imagepng($thumb, $destination);
            break;
        case 'image/gif':
            imagegif($thumb, $destination);
            break;
        case 'image/webp':
            imagewebp($thumb, $destination, 85);
            break;
    }

    imagedestroy($srcImage);
    imagedestroy($thumb);

    return true;
}


if (!isset($_SESSION['user_id'])) {
    header("Location: " . SITE_URL . "login.php");
    exit();
}

$page_title = "Submit Request";
$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';
$latitude = '';
$longitude = '';

/* Load settings */
$settings = [];
$res = $db->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $res->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

/* Enforce request limit */
$limit = (int)($settings['max_requests_per_user'] ?? 50);
$count = $db->query("SELECT COUNT(*) c FROM service_requests WHERE user_id=$user_id")
            ->fetch_assoc()['c'];

if ($count >= $limit) {
    $error_message = "You have reached the maximum allowed number of requests.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['category_id']) || empty($_POST['category_id'])) {
        $error_message = 'Please select a category';
    } else {
        $category_id = (int)$_POST['category_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $location = trim($_POST['location']);
        $priority = $_POST['priority'] ?? 'medium';
        $latitude = $_POST['latitude'] ?? null;
        $longitude = $_POST['longitude'] ?? null;
        
        if (empty($title) || empty($description) || empty($location)) {
            $error_message = 'Please fill in all required fields';
        } else if (empty($latitude) || empty($longitude)) {
            $error_message = 'Please get your location by clicking "Get My Location" button';
        } else {
            // Validate uploaded images
            $imageErrors = [];
            $validImages = [];
            
            if (!empty($_FILES['images']['name'][0])) {
                $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                foreach ($_FILES['images']['tmp_name'] as $index => $tmp_name) {
                    if ($_FILES['images']['error'][$index] !== UPLOAD_ERR_OK) {
                        if ($_FILES['images']['error'][$index] !== UPLOAD_ERR_NO_FILE) {
                            $imageErrors[] = "Error uploading file: " . $_FILES['images']['name'][$index];
                        }
                        continue;
                    }
                    
                    $file_name = $_FILES['images']['name'][$index];
                    $file_type = $_FILES['images']['type'][$index];
                    $file_size = $_FILES['images']['size'][$index];
                    
                    // Check file type
                    if (!in_array($file_type, $allowed_types)) {
                        $imageErrors[] = "Invalid file type for: " . $file_name . " (Allowed: JPG, PNG, GIF, WebP)";
                        continue;
                    }
                    
                    // Check file size
                    if ($file_size > $max_size) {
                        $imageErrors[] = "File too large: " . $file_name . " (Max 5MB)";
                        continue;
                    }
                    
                    // Additional security check
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $tmp_name);
                    finfo_close($finfo);
                    
                    if (!in_array($mime_type, $allowed_types)) {
                        $imageErrors[] = "Invalid file format for: " . $file_name;
                        continue;
                    }
                    
                    $validImages[] = [
                        'tmp_name' => $tmp_name,
                        'name' => $file_name,
                        'type' => $file_type
                    ];
                }
                
                // If there are image errors and no valid images, show error
                if (!empty($imageErrors) && empty($validImages)) {
                    $error_message = implode('<br>', $imageErrors);
                }
            }
            
            // Only proceed if no errors (or only warnings about images)
            if (empty($error_message)) {
                try {
                    // Begin transaction
                    $db->getConnection()->begin_transaction();
                    
                    // Check category column type
                    $check_sql = "SHOW COLUMNS FROM service_requests LIKE 'category'";
                    $check_result = $db->query($check_sql);
                    
                    if ($check_result->num_rows > 0) {
                        $cat_sql = "SELECT category_name FROM categories WHERE category_id = ?";
                        $cat_stmt = $db->preparedQuery($cat_sql, [$category_id]);
                        $cat_result = $cat_stmt->get_result();
                        
                        if ($cat_result->num_rows == 0) {
                            throw new Exception('Invalid category selected');
                        } else {
                            $category_row = $cat_result->fetch_assoc();
                            $category_name = $category_row['category_name'];
                            
                            $sql = "INSERT INTO service_requests 
                                    (user_id, category, title, description, location, priority, latitude, longitude) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                            
                            $stmt = $db->preparedQuery($sql, [
                                $user_id, $category_name, $title, $description, $location, $priority, $latitude, $longitude
                            ]);
                        }
                    } else {
                        $sql = "INSERT INTO service_requests 
                                (user_id, category_id, title, description, location, priority, latitude, longitude) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                        
                        $stmt = $db->preparedQuery($sql, [
                            $user_id, $category_id, $title, $description, $location, $priority, $latitude, $longitude
                        ]);
                    }
                    
                    if (!$stmt) {
                        throw new Exception('Failed to insert request');
                    }
                    
                    $request_id = $db->getConnection()->insert_id;
                    
                    // Log initial status
                    $log_sql = "INSERT INTO status_updates (request_id, updated_by, new_status, update_notes) 
                                VALUES (?, ?, 'pending', 'Request submitted by citizen')";
                    $db->preparedQuery($log_sql, [$request_id, $user_id]);
                    
                    // Handle image uploads
                    if (!empty($validImages)) {
                        $upload_dir = __DIR__ . '/../uploads/requests/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        foreach ($validImages as $index => $image) {
                            $ext = pathinfo($image['name'], PATHINFO_EXTENSION);
                            $safe_name = preg_replace('/[^a-zA-Z0-9\._-]/', '_', basename($image['name'], ".$ext"));
                            $new_name = 'req_' . $request_id . '_' . time() . '_' . $index . '_' . $safe_name . '.' . $ext;
                            $destination = $upload_dir . $new_name;
                            
                            // Create thumbnail directory if needed
                            $thumb_dir = $upload_dir . 'thumbs/';
                            if (!is_dir($thumb_dir)) {
                                mkdir($thumb_dir, 0755, true);
                            }
                            
                            if (move_uploaded_file($image['tmp_name'], $destination)) {
                                // Create thumbnail
                                createThumbnail($destination, $thumb_dir . $new_name, 300);
                                
                                $db->preparedQuery(
                                    "INSERT INTO service_request_images (request_id, filename, uploaded_at) VALUES (?, ?, NOW())", 
                                    [$request_id, $new_name]
                                );
                            }
                        }
                    }
                    
                    $db->getConnection()->commit();
                    
                    $success_message = 'Service request submitted successfully! Your request ID is #' . 
                                       str_pad($request_id, 6, '0', STR_PAD_LEFT);
                    
                    // Clear form data
                    if ($success_message) {
                        $title = $description = $location = '';
                        $latitude = $longitude = '';
                    }
                    
                } catch (Exception $e) {
                    $db->getConnection()->rollback();
                    $error_message = 'Error: ' . $e->getMessage();
                }
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Submit New Service Request</h4>
            </div>
            <div class="card-body">
                <?php if($success_message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                        <a href="view_requests.php" class="alert-link ms-2">View your requests</a>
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
                
                <?php if(!empty($imageErrors) && !empty($validImages)): ?>
                    <div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Some images were skipped due to errors, but your request was submitted.<br>
                        <?php echo implode('<br>', $imageErrors); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="requestForm" enctype="multipart/form-data">
                    <!-- Category Selection -->
                    <div class="mb-4">
                        <label class="form-label fw-bold"><i class="fas fa-tags me-2"></i>Issue Category *</label>
                        <div class="row">
                            <?php
                            $cat_sql = "SELECT * FROM categories ORDER BY category_name";
                            $cat_result = $db->query($cat_sql);
                            if ($cat_result->num_rows > 0):
                                while($category_row = $cat_result->fetch_assoc()):
                                    $icon_class = $category_row['icon_class'] ?? 'fa-question-circle';
                            ?>
                            <div class="col-md-4 mb-3">
                                <div class="form-check category-card">
                                    <input class="form-check-input" type="radio" name="category_id" 
                                           id="cat_<?php echo $category_row['category_id']; ?>" 
                                           value="<?php echo $category_row['category_id']; ?>" 
                                           <?php echo isset($_POST['category_id']) && $_POST['category_id'] == $category_row['category_id'] ? 'checked' : ''; ?>
                                           required>
                                    <label class="form-check-label w-100" for="cat_<?php echo $category_row['category_id']; ?>">
                                        <div class="card text-center h-100">
                                            <div class="card-body">
                                                <div class="category-icon mb-2">
                                                    <i class="fas <?php echo $icon_class; ?> fa-2x text-primary"></i>
                                                </div>
                                                <h6><?php echo ucfirst($category_row['category_name']); ?></h6>
                                                <small class="text-muted"><?php echo $category_row['description']; ?></small>
                                                <div class="mt-2"><small class="text-info">
                                                    <i class="fas fa-clock me-1"></i>
                                                    Avg: <?php echo $category_row['response_time_days']; ?> days
                                                </small></div>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            <?php endwhile; else: ?>
                                <div class="col-12"><div class="alert alert-warning">No categories found.</div></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Request Details -->
                    <div class="mb-3">
                        <label for="title" class="form-label fw-bold"><i class="fas fa-heading me-2"></i>Title of Issue *</label>
                        <input type="text" class="form-control" id="title" name="title" 
                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" 
                               required maxlength="200">
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label fw-bold"><i class="fas fa-align-left me-2"></i>Detailed Description *</label>
                        <textarea class="form-control" id="description" name="description" rows="5" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>

                    <!-- Location and Priority -->
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <label for="location" class="form-label fw-bold"><i class="fas fa-map-marker-alt me-2"></i>Location *</label>
                            <input type="text" class="form-control" id="location" name="location" 
                                   value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="priority" class="form-label fw-bold"><i class="fas fa-exclamation-circle me-2"></i>Priority</label>
                            <select class="form-select" id="priority" name="priority">
                                <option value="low" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'low') ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo (!isset($_POST['priority']) || $_POST['priority'] == 'medium') ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo (isset($_POST['priority']) && $_POST['priority'] == 'high') ? 'selected' : ''; ?>>High</option>
                            </select>
                        </div>
                    </div>

                    <!-- Image Upload -->
                    <div class="mb-4">
                        <label class="form-label fw-bold"><i class="fas fa-image me-2"></i>Upload Images</label>
                        <input type="file" name="images[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.gif,.webp" id="imageUpload">
                        <small class="text-muted">Max size 5MB each. You can upload multiple images (JPG, PNG, GIF, WebP).</small>
                        <div id="imagePreview" class="mt-2 row"></div>
                    </div>

                    <!-- Geolocation -->
                    <div class="card mb-4 border-primary">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-map-pin me-2"></i>Geolocation (Required)</h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>We need your location to address the issue.</div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Latitude *</label>
                                    <input type="text" class="form-control" id="latitude" name="latitude" 
                                           value="<?php echo isset($_POST['latitude']) ? htmlspecialchars($_POST['latitude']) : ''; ?>" 
                                           readonly required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Longitude *</label>
                                    <input type="text" class="form-control" id="longitude" name="longitude" 
                                           value="<?php echo isset($_POST['longitude']) ? htmlspecialchars($_POST['longitude']) : ''; ?>" 
                                           readonly required>
                                </div>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="button" id="getLocationBtn" class="btn btn-success btn-lg">
                                    <i class="fas fa-location-crosshairs me-2"></i>Get My Location
                                </button>
                            </div>
                            <div id="locationStatus" class="mt-3"></div>
                            <div id="mapPreview" class="mt-3" style="display: none;">
                                <h6>Location Preview:</h6>
                                <div id="map" style="height: 200px; border-radius: 8px; border: 1px solid #ddd;"></div>
                                <small class="text-muted">Accuracy: <span id="accuracy">--</span> meters</small>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="dashboard.php" class="btn btn-outline-secondary me-2"><i class="fas fa-arrow-left me-2"></i>Back</a>
                        <button type="submit" class="btn btn-primary btn-lg" id="submitBtn" 
                                <?php echo ($count >= $limit) ? 'disabled' : ''; ?>>
                            <i class="fas fa-paper-plane me-2"></i>Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
let map, marker;
document.addEventListener('DOMContentLoaded', function() {
    const getLocationBtn = document.getElementById('getLocationBtn');
    const latitudeInput = document.getElementById('latitude');
    const longitudeInput = document.getElementById('longitude');
    const locationStatus = document.getElementById('locationStatus');
    const mapPreview = document.getElementById('mapPreview');
    const submitBtn = document.getElementById('submitBtn');
    const accuracySpan = document.getElementById('accuracy');
    const imageUpload = document.getElementById('imageUpload');
    const imagePreview = document.getElementById('imagePreview');

    // Image preview functionality
    imageUpload.addEventListener('change', function() {
        imagePreview.innerHTML = '';
        const files = this.files;
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            if (!file.type.startsWith('image/')) continue;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const col = document.createElement('div');
                col.className = 'col-md-3 mb-2';
                col.innerHTML = `
                    <div class="image-preview-container">
                        <img src="${e.target.result}" class="img-thumbnail" alt="Preview">
                        <small class="d-block text-truncate">${file.name}</small>
                        <small class="text-muted">${(file.size / 1024 / 1024).toFixed(2)} MB</small>
                    </div>
                `;
                imagePreview.appendChild(col);
            }
            reader.readAsDataURL(file);
        }
    });

    getLocationBtn.addEventListener('click', function() {
        getLocationBtn.disabled = true;
        getLocationBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Getting Location...';
        
        if (!navigator.geolocation) {
            showError('Geolocation is not supported by your browser');
            getLocationBtn.disabled = false;
            getLocationBtn.innerHTML = '<i class="fas fa-location-crosshairs me-2"></i>Get My Location';
            return;
        }

        navigator.geolocation.getCurrentPosition(function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;
            const accuracy = position.coords.accuracy;
            latitudeInput.value = lat.toFixed(6);
            longitudeInput.value = lng.toFixed(6);
            accuracySpan.textContent = Math.round(accuracy);

            locationStatus.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>Location obtained successfully!</div>';

            if (!map) {
                mapPreview.style.display = 'block';
                map = L.map('map').setView([lat, lng], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { 
                    attribution: '© OpenStreetMap contributors' 
                }).addTo(map);
                
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function(e) {
                    const pos = marker.getLatLng();
                    latitudeInput.value = pos.lat.toFixed(6);
                    longitudeInput.value = pos.lng.toFixed(6);
                });
            } else {
                map.setView([lat, lng], 16);
                marker.setLatLng([lat, lng]);
            }

            submitBtn.disabled = false;
            getLocationBtn.disabled = false;
            getLocationBtn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Update Location';
        }, function(error) {
            getLocationBtn.disabled = false;
            getLocationBtn.innerHTML = '<i class="fas fa-location-crosshairs me-2"></i>Get My Location';
            let errorMessage;
            switch(error.code){
                case error.PERMISSION_DENIED: 
                    errorMessage = "Location permission denied. Please enable location services in your browser settings.";
                    break;
                case error.POSITION_UNAVAILABLE: 
                    errorMessage = "Position unavailable. Please check your internet connection.";
                    break;
                case error.TIMEOUT: 
                    errorMessage = "Location request timed out. Please try again.";
                    break;
                default: 
                    errorMessage = "Unknown error occurred.";
                    break;
            }
            showError(errorMessage);
        }, { 
            enableHighAccuracy: true, 
            timeout: 15000, 
            maximumAge: 0 
        });
    });

    // Check if latitude/longitude are already filled (from form submission with errors)
    if (latitudeInput.value && longitudeInput.value) {
        submitBtn.disabled = false;
    }

    function showError(msg) { 
        locationStatus.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>' + msg + '</div>'; 
    }
});
</script>

<style>
.category-card .card {
    transition: all 0.3s ease;
    cursor: pointer;
}

.category-card .card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.category-card .form-check-input:checked + label .card {
    border-color: #0d6efd;
    background-color: rgba(13, 110, 253, 0.05);
}

.category-icon {
    color: #0d6efd;
}

.image-preview-container {
    text-align: center;
}

.image-preview-container img {
    max-height: 100px;
    object-fit: cover;
}
</style>

<?php include '../includes/footer.php'; ?>