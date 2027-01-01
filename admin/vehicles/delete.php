<?php
/**
 * Admin Deactivate Vehicle
 *
 * Deactivates a vehicle (soft‑delete) after confirmation.
 * Requires 'vehicles.delete' permission.
 */

$pageTitle = 'Deactivate Vehicle';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';

use App\Services\VehicleService;

// Authentication & authorization
requireLogin();
requirePermission('vehicles.delete');

$vehicleService = new VehicleService();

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

// If confirmation is received (via POST or a confirm GET parameter)
$confirm = get('confirm', '') === '1';

if ($confirm) {
    // Perform deactivation
    $success = $vehicleService->deactivateVehicle($id);
    if ($success) {
        setFlash('success', 'Vehicle deactivated successfully.');
    } else {
        setFlash('error', 'Failed to deactivate vehicle.');
    }
    redirect('index.php');
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="confirmation-box">
    <h3>Are you sure you want to deactivate this vehicle?</h3>
    <p><strong><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?> (<?php echo e($vehicle->getRegistrationNumber()); ?>)</strong></p>
    <p>Deactivating this vehicle will make it unavailable for new bookings, but existing history will be preserved.</p>
    
    <div class="confirmation-actions">
        <a href="delete.php?id=<?php echo $vehicle->getId(); ?>&confirm=1" class="btn btn-danger">Yes, Deactivate</a>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>