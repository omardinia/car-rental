<?php
/**
 * Admin Delete Vehicle (Permanent)
 *
 * Permanently removes a vehicle from the database.
 * The operation is blocked if the vehicle has existing bookings,
 * maintenance records, or blocked dates.
 * Requires 'vehicles.delete' permission.
 */

$pageTitle = 'Delete Vehicle';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Repositories/VehicleRepository.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';

use App\Repositories\VehicleRepository;
use App\Services\VehicleService;

// Authentication & authorization
requireLogin();
requirePermission('vehicles.delete');

$vehicleRepo = new VehicleRepository();
$vehicleService = new VehicleService();
$pdo = Database::getConnection();

$id = (int)post('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid vehicle ID.');
    redirect('index.php');
}

$vehicle = $vehicleRepo->findById($id);
if (!$vehicle) {
    setFlash('error', 'Vehicle not found.');
    redirect('index.php');
}

// Safety checks: do not delete if bookings, maintenance, or blocked dates exist
$bookingCount = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE vehicle_id = ?");
$bookingCount->execute([$id]);
$hasBookings = (int)$bookingCount->fetchColumn() > 0;

$maintCount = $pdo->prepare("SELECT COUNT(*) FROM vehicle_maintenance WHERE vehicle_id = ?");
$maintCount->execute([$id]);
$hasMaintenance = (int)$maintCount->fetchColumn() > 0;

$blockedCount = $pdo->prepare("SELECT COUNT(*) FROM blocked_dates WHERE vehicle_id = ?");
$blockedCount->execute([$id]);
$hasBlocked = (int)$blockedCount->fetchColumn() > 0;

if ($hasBookings || $hasMaintenance || $hasBlocked) {
    $reasons = [];
    if ($hasBookings) $reasons[] = 'existing bookings';
    if ($hasMaintenance) $reasons[] = 'maintenance records';
    if ($hasBlocked) $reasons[] = 'blocked dates';
    setFlash('error', 'Cannot delete vehicle: it has ' . implode(', ', $reasons) . '.');
    redirect('index.php');
}

// Safe to delete – perform permanent deletion
$deleted = $vehicleRepo->permanentlyDelete($id);
if ($deleted) {
    setFlash('success', 'Vehicle permanently deleted.');
} else {
    setFlash('error', 'Failed to delete vehicle.');
}
redirect('index.php');