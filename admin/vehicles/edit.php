<?php
/**
 * Admin Vehicles Edit – Professional Layout
 * Now with image upload support and current image preview.
 */
$pageTitle = 'Edit Vehicle';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';

use App\Services\VehicleService;

requireLogin();
requirePermission('vehicles.edit');

$vehicleService = new VehicleService();
$errors = [];

$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid vehicle ID.');
    redirect('index.php');
}

$vehicle = $vehicleService->getVehicleById($id);
if (!$vehicle) {
    setFlash('error', 'Vehicle not found.');
    redirect('index.php');
}

$old = $vehicle->toArray();

if (isPost()) {
    csrfCheck();

    $data = [
        'brand'               => trim(post('brand', $vehicle->getBrand())),
        'model'               => trim(post('model', $vehicle->getModel())),
        'year'                => post('year', $vehicle->getYear()),
        'registration_number' => trim(post('registration_number', $vehicle->getRegistrationNumber())),
        'category_id'         => post('category_id', $vehicle->getCategoryId()),
        'transmission'        => post('transmission', $vehicle->getTransmission()),
        'fuel_type'           => post('fuel_type', $vehicle->getFuelType()),
        'seats'               => post('seats', $vehicle->getSeats()),
        'doors'               => post('doors', $vehicle->getDoors()),
        'description'         => trim(post('description', $vehicle->getDescription())),
        'daily_price'         => post('daily_price', $vehicle->getDailyPrice()),
        'status'              => post('status', $vehicle->getStatus()),
    ];

    // Image upload (if a new file is provided)
    if (!empty($_FILES['image']['name'])) {
        $upload = handleVehicleImageUpload($_FILES['image']);
        if ($upload['success']) {
            $data['image_path'] = $upload['path'];
        } else {
            $errors['image'] = $upload['error'];
        }
    } else {
        // Keep the existing image
        $data['image_path'] = $vehicle->getImagePath();
    }

    if (empty($errors)) {
        $result = $vehicleService->updateVehicle($vehicle, $data);
        if ($result['success']) {
            setFlash('success', 'Vehicle updated successfully.');
            redirect('index.php');
        } else {
            $errors = $result['errors'];
        }
    }

    $old = array_merge($old, $data);
}

// For category dropdown
$pdo = Database::getConnection();
$catStmt = $pdo->query("SELECT id, name FROM vehicle_categories ORDER BY name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Image URL for preview
$currentImageUrl = $vehicle->getImagePath() ? APP_URL . '/' . ltrim($vehicle->getImagePath(), '/') : null;

function handleVehicleImageUpload(array $file): array {
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $allowedExt  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $maxSize     = 5 * 1024 * 1024;

    if ($file['error'] !== UPLOAD_ERR_OK) return ['success' => false, 'error' => 'Upload failed.'];
    if ($file['size'] > $maxSize) return ['success' => false, 'error' => 'File too large.'];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMime)) return ['success' => false, 'error' => 'Invalid file type.'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt)) return ['success' => false, 'error' => 'Invalid file extension.'];

    $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
    $destDir  = VEHICLE_UPLOADS_DIR;
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $destPath = $destDir . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) return ['success' => false, 'error' => 'Could not save file.'];

    return ['success' => true, 'path' => 'uploads/vehicles/' . $safeName];
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    .section-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--shadow-sm);
    }
    .section-card h3 {
        margin-bottom: 1rem;
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--text-primary);
    }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .form-group { display: flex; flex-direction: column; }
    .form-group.full-width { grid-column: span 2; }
    .form-group label { font-weight: 600; margin-bottom: 0.25rem; color: var(--text-primary); font-size: 0.9rem; }
    .form-group input, .form-group select, .form-group textarea {
        padding: 0.6rem 0.8rem; border: 1px solid var(--border); border-radius: var(--radius-md);
        background: var(--bg-card); color: var(--text-primary); font-size: 0.9rem;
    }
    .image-upload-area {
        border: 2px dashed var(--border); border-radius: var(--radius-md); padding: 2rem;
        text-align: center; background: var(--bg-main); cursor: pointer; transition: border-color 0.2s;
    }
    .image-upload-area:hover { border-color: var(--primary); }
    .image-upload-area input { display: none; }
    .preview-img { max-width: 100%; max-height: 200px; margin-top: 1rem; border-radius: var(--radius-md); }
    .current-image-preview {
        margin-bottom: 1rem;
        text-align: center;
    }
    .current-image-preview img {
        max-width: 200px;
        max-height: 150px;
        border-radius: var(--radius-md);
        border: 1px solid var(--border);
    }
    @media (max-width: 768px) {
        .form-grid { grid-template-columns: 1fr; }
        .form-group.full-width { grid-column: span 1; }
    }
</style>

<div class="page-actions">
    <h2>Edit Vehicle</h2>
    <a href="index.php" class="btn btn-link">← Back to Vehicles</a>
</div>

<form method="POST" action="" enctype="multipart/form-data">
    <?php echo csrfField(); ?>

    <!-- Vehicle Information -->
    <div class="section-card">
        <h3>Vehicle Information</h3>
        <div class="form-grid">
            <div class="form-group">
                <label for="brand">Brand *</label>
                <input type="text" id="brand" name="brand" value="<?php echo e($old['brand'] ?? ''); ?>" required>
                <?php if (isset($errors['brand'])): ?><span class="error"><?php echo e($errors['brand']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="model">Model *</label>
                <input type="text" id="model" name="model" value="<?php echo e($old['model'] ?? ''); ?>" required>
                <?php if (isset($errors['model'])): ?><span class="error"><?php echo e($errors['model']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="year">Year *</label>
                <input type="number" id="year" name="year" value="<?php echo e($old['year'] ?? ''); ?>" min="2000" max="<?php echo date('Y')+1; ?>" required>
                <?php if (isset($errors['year'])): ?><span class="error"><?php echo e($errors['year']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="registration_number">Registration Number *</label>
                <input type="text" id="registration_number" name="registration_number" value="<?php echo e($old['registration_number'] ?? ''); ?>" required>
                <?php if (isset($errors['registration_number'])): ?><span class="error"><?php echo e($errors['registration_number']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo (isset($old['category_id']) && $old['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><span class="error"><?php echo e($errors['category_id']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" <?php echo (isset($old['status']) && $old['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                    <option value="maintenance" <?php echo (isset($old['status']) && $old['status'] === 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                    <option value="inactive" <?php echo (isset($old['status']) && $old['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Vehicle Specifications -->
    <div class="section-card">
        <h3>Specifications</h3>
        <div class="form-grid">
            <div class="form-group">
                <label for="fuel_type">Fuel Type</label>
                <select id="fuel_type" name="fuel_type">
                    <option value="petrol" <?php echo (isset($old['fuel_type']) && $old['fuel_type'] === 'petrol') ? 'selected' : ''; ?>>Petrol</option>
                    <option value="diesel" <?php echo (isset($old['fuel_type']) && $old['fuel_type'] === 'diesel') ? 'selected' : ''; ?>>Diesel</option>
                    <option value="electric" <?php echo (isset($old['fuel_type']) && $old['fuel_type'] === 'electric') ? 'selected' : ''; ?>>Electric</option>
                    <option value="hybrid" <?php echo (isset($old['fuel_type']) && $old['fuel_type'] === 'hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                </select>
            </div>
            <div class="form-group">
                <label for="transmission">Transmission</label>
                <select id="transmission" name="transmission">
                    <option value="manual" <?php echo (isset($old['transmission']) && $old['transmission'] === 'manual') ? 'selected' : ''; ?>>Manual</option>
                    <option value="automatic" <?php echo (isset($old['transmission']) && $old['transmission'] === 'automatic') ? 'selected' : ''; ?>>Automatic</option>
                </select>
            </div>
            <div class="form-group">
                <label for="seats">Seats</label>
                <input type="number" id="seats" name="seats" value="<?php echo e($old['seats'] ?? '5'); ?>" min="1" max="20">
            </div>
            <div class="form-group">
                <label for="doors">Doors</label>
                <input type="number" id="doors" name="doors" value="<?php echo e($old['doors'] ?? '4'); ?>" min="1" max="7">
            </div>
        </div>
    </div>

    <!-- Rental Information -->
    <div class="section-card">
        <h3>Rental Information</h3>
        <div class="form-grid">
            <div class="form-group">
                <label for="daily_price">Daily Price *</label>
                <input type="number" id="daily_price" name="daily_price" value="<?php echo e($old['daily_price'] ?? ''); ?>" step="0.01" min="0" required>
                <?php if (isset($errors['daily_price'])): ?><span class="error"><?php echo e($errors['daily_price']); ?></span><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Vehicle Image -->
    <div class="section-card">
        <h3>Vehicle Image</h3>
        <?php if ($currentImageUrl): ?>
        <div class="current-image-preview">
            <p style="margin-bottom:0.5rem; color:var(--text-secondary);">Current Image:</p>
            <img src="<?php echo e($currentImageUrl); ?>" alt="Current vehicle image">
        </div>
        <?php endif; ?>
        <div class="image-upload-area" onclick="document.getElementById('image').click();">
            <svg viewBox="0 0 24 24" width="32" height="32" stroke="var(--text-secondary)" fill="none" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
            <p style="margin-top:0.5rem; color:var(--text-secondary);">Click to upload a new image<br>JPG, PNG or WebP (max. 5 MB)<br><small>Leave empty to keep the current image</small></p>
            <input type="file" id="image" name="image" accept="image/*" onchange="previewImage(this)">
            <img id="image-preview" class="preview-img" style="display:none;">
        </div>
        <?php if (isset($errors['image'])): ?><span class="error"><?php echo e($errors['image']); ?></span><?php endif; ?>
    </div>

    <!-- Description -->
    <div class="section-card">
        <h3>Additional Information</h3>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"><?php echo e($old['description'] ?? ''); ?></textarea>
        </div>
    </div>

    <div class="form-group" style="margin-top:1rem;">
        <button type="submit" class="btn btn-primary">Update Vehicle</button>
    </div>
</form>

<script>
    function previewImage(input) {
        const preview = document.getElementById('image-preview');
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            preview.style.display = 'none';
        }
    }
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>