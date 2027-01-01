<?php
$pageTitle = 'View Vehicle';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';

use App\Services\VehicleService;

requireLogin();
requirePermission('vehicles.view');

$vehicleService = new VehicleService();
$id = (int)get('id', 0);
if ($id <= 0) { setFlash('error', 'Invalid vehicle ID.'); redirect('index.php'); }

$vehicle = $vehicleService->getVehicleById($id);
if (!$vehicle) { setFlash('error', 'Vehicle not found.'); redirect('index.php'); }

$categoryName = 'None';
if ($vehicle->getCategoryId()) {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT name FROM vehicle_categories WHERE id = :id");
    $stmt->execute(['id' => $vehicle->getCategoryId()]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    $categoryName = $cat ? $cat['name'] : 'Unknown';
}

$imagePath = $vehicle->getImagePath();
$imageUrl  = null;
if ($imagePath && file_exists(ROOT_DIR . '/' . $imagePath)) {
    $imageUrl = APP_URL . '/' . ltrim($imagePath, '/');
}

// ---------- Occupancy information ----------
$occupancy = null;
$occStmt = $pdo->prepare(
    "SELECT b.booking_reference, b.pickup_date, b.return_date,
            bs.name AS booking_status_name,
            CONCAT(c.first_name,' ',c.last_name) AS customer_name
     FROM bookings b
     JOIN booking_statuses bs ON b.booking_status_id = bs.id
     JOIN customers c ON b.customer_id = c.id
     WHERE b.vehicle_id = :vid
       AND bs.name IN ('active','overdue','confirmed')
     ORDER BY FIELD(bs.name, 'active','overdue','confirmed'), b.pickup_date ASC
     LIMIT 1"
);
$occStmt->execute(['vid' => $id]);
$occupancy = $occStmt->fetch(PDO::FETCH_ASSOC);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>

<style>
    .vehicle-header {
        display: flex; align-items: center; gap: 1.5rem; margin-bottom: 2rem;
        background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md);
        padding: 1.5rem; box-shadow: var(--shadow-sm);
    }
    .vehicle-header img {
        width: 120px; height: 80px; object-fit: cover; border-radius: var(--radius-md);
    }
    .vehicle-header .info { flex: 1; }
    .vehicle-header h2 { font-size: 1.4rem; font-weight: 700; margin-bottom: 0.25rem; }
    .vehicle-header .badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; border: 1px solid; }
    .vehicle-header .actions { display: flex; gap: 0.5rem; margin-top: 0.5rem; }
    .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; }
    .info-card {
        background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md);
        padding: 1.5rem; box-shadow: var(--shadow-sm);
    }
    .info-card h3 { margin-bottom: 1rem; font-size: 1.1rem; font-weight: 600; }
    .info-card table { width: 100%; border-collapse: collapse; }
    .info-card table td { padding: 0.5rem 0; border-bottom: 1px solid var(--border-light); }
    .info-card table td:first-child { color: var(--text-secondary); font-weight: 500; width: 120px; }
    .info-card table tr:last-child td { border-bottom: none; }

    /* Occupancy specific */
    .occupancy-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.85rem;
        font-weight: 500;
    }
    .occupancy-dot {
        width: 8px; height: 8px; border-radius: 50%;
    }
    .dot-rented { background: #ea580c; }
    .dot-reserved { background: var(--info); }
    .dot-available { background: var(--success); }
    .dot-maintenance { background: var(--warning); }
    .dot-inactive { background: var(--danger); }
</style>

<div class="page-actions">
    <h2>Vehicle Details</h2>
    <a href="index.php" class="btn btn-link">← Back to Vehicles</a>
</div>

<!-- Vehicle Header -->
<div class="vehicle-header">
    <?php if ($imageUrl): ?>
        <img src="<?php echo e($imageUrl); ?>" alt="Vehicle">
    <?php else: ?>
        <div style="width:120px;height:80px;background:var(--surface-hover);border-radius:var(--radius-md);display:flex;align-items:center;justify-content:center;color:var(--text-muted);">No Image</div>
    <?php endif; ?>
    <div class="info">
        <h2><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?> (<?php echo $vehicle->getYear(); ?>)</h2>
        <span class="badge status-<?php echo $vehicle->getStatus(); ?>"><?php echo ucfirst($vehicle->getStatus()); ?></span>
        <div class="actions">
            <a href="edit.php?id=<?php echo $vehicle->getId(); ?>" class="btn btn-sm btn-primary">Edit</a>
            <?php if ($vehicle->getStatus() !== 'inactive'): ?>
                <a href="delete.php?id=<?php echo $vehicle->getId(); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this vehicle?');">Deactivate</a>
            <?php else: ?>
                <a href="activate.php?id=<?php echo $vehicle->getId(); ?>&confirm=1" class="btn btn-sm btn-success" onclick="return confirm('Reactivate this vehicle?');">Reactivate</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Information Cards -->
<div class="info-grid">
    <!-- General Information -->
    <div class="info-card">
        <h3>General Information</h3>
        <table>
            <tr><td>Brand</td><td><?php echo e($vehicle->getBrand()); ?></td></tr>
            <tr><td>Model</td><td><?php echo e($vehicle->getModel()); ?></td></tr>
            <tr><td>Year</td><td><?php echo $vehicle->getYear(); ?></td></tr>
            <tr><td>Category</td><td><?php echo e($categoryName); ?></td></tr>
            <tr><td>Registration</td><td><?php echo e($vehicle->getRegistrationNumber()); ?></td></tr>
        </table>
    </div>
    <!-- Specifications -->
    <div class="info-card">
        <h3>Specifications</h3>
        <table>
            <tr><td>Transmission</td><td><?php echo ucfirst($vehicle->getTransmission()); ?></td></tr>
            <tr><td>Fuel Type</td><td><?php echo ucfirst($vehicle->getFuelType()); ?></td></tr>
            <tr><td>Seats</td><td><?php echo $vehicle->getSeats(); ?></td></tr>
            <tr><td>Doors</td><td><?php echo $vehicle->getDoors(); ?></td></tr>
        </table>
    </div>
    <!-- Rental Information + Occupancy -->
    <div class="info-card">
        <h3>Rental Information</h3>
        <table>
            <tr><td>Daily Price</td><td><?php echo CURRENCY_SYMBOL . number_format($vehicle->getDailyPrice(), 2); ?></td></tr>
            <tr><td>Status</td><td><span class="badge status-<?php echo $vehicle->getStatus(); ?>"><?php echo ucfirst($vehicle->getStatus()); ?></span></td></tr>
            <tr><td>Current Status</td>
                <td>
                    <?php if ($vehicle->getStatus() === 'maintenance'): ?>
                        <span class="occupancy-badge"><span class="occupancy-dot dot-maintenance"></span> Maintenance</span>
                    <?php elseif ($vehicle->getStatus() === 'inactive'): ?>
                        <span class="occupancy-badge"><span class="occupancy-dot dot-inactive"></span> Inactive</span>
                    <?php elseif ($occupancy): ?>
                        <?php if ($occupancy['booking_status_name'] === 'active' || $occupancy['booking_status_name'] === 'overdue'): ?>
                            <div>
                                <span class="occupancy-badge"><span class="occupancy-dot dot-rented"></span> Currently Rented</span>
                                <div style="margin-top:0.5rem; font-size:0.9rem; color:var(--text-secondary);">
                                    <div><strong>Customer:</strong> <?php echo e($occupancy['customer_name']); ?></div>
                                    <div><strong>Reference:</strong> <?php echo e($occupancy['booking_reference']); ?></div>
                                    <div><strong>Pickup:</strong> <?php echo e(formatDate($occupancy['pickup_date'])); ?></div>
                                    <div><strong>Return:</strong> <?php echo e(formatDate($occupancy['return_date'])); ?> <?php if ($occupancy['booking_status_name'] === 'overdue'): ?><span style="color:var(--danger);">(Overdue)</span><?php endif; ?></div>
                                </div>
                            </div>
                        <?php elseif ($occupancy['booking_status_name'] === 'confirmed'): ?>
                            <div>
                                <span class="occupancy-badge"><span class="occupancy-dot dot-reserved"></span> Reserved</span>
                                <div style="margin-top:0.5rem; font-size:0.9rem; color:var(--text-secondary);">
                                    <div><strong>Customer:</strong> <?php echo e($occupancy['customer_name']); ?></div>
                                    <div><strong>Reference:</strong> <?php echo e($occupancy['booking_reference']); ?></div>
                                    <div><strong>Pickup:</strong> <?php echo e(formatDate($occupancy['pickup_date'])); ?></div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="occupancy-badge"><span class="occupancy-dot dot-available"></span> Available</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>
    <!-- Description -->
    <div class="info-card">
        <h3>Description</h3>
        <p><?php echo $vehicle->getDescription() ? e($vehicle->getDescription()) : 'No description.'; ?></p>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>