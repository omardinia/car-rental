<?php
/**
 * Admin Activate Vehicle
 *
 * Reactivates a previously deactivated (inactive) vehicle.
 * Requires 'vehicles.edit' permission (or you may change to a specific permission).
 */

$pageTitle = 'Activate Vehicle';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';

use App\Services\VehicleService;

// Authentication & authorization
requireLogin();
requirePermission('vehicles.edit'); // using edit permission; adjust if needed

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

// Only allow reactivation of inactive vehicles
if ($vehicle->getStatus() !== 'inactive') {
    setFlash('error', 'Only inactive vehicles can be reactivated.');
    redirect('index.php');
}

$confirm = get('confirm', '') === '1';

if ($confirm) {
    // Set the vehicle status to active
    $vehicle->setStatus('active');
    $updateResult = $vehicleService->updateVehicle($vehicle, []);

    if ($updateResult['success']) {
        setFlash('success', 'Vehicle reactivated successfully.');
    } else {
        setFlash('error', 'Failed to reactivate vehicle.');
    }
    redirect('index.php');
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="confirmation-box">
    <h3>Reactivate this vehicle?</h3>
    <p><strong><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?> (<?php echo e($vehicle->getRegistrationNumber()); ?>)</strong></p>
    <p>Reactivating will make the vehicle available for new bookings again.</p>

    <div class="confirmation-actions">
        <a href="activate.php?id=<?php echo $vehicle->getId(); ?>&confirm=1" class="btn btn-success">Yes, Reactivate</a>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
