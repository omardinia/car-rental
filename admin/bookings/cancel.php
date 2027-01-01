<?php
/**
 * Cancel Booking – Professional Confirmation Modal / Page
 */
$pageTitle = 'Cancel Booking';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';
require_once __DIR__ . '/../../app/Services/BookingService.php';

use App\Repositories\BookingRepository;
use App\Services\BookingService;

requireLogin();
requirePermission('bookings.cancel');

$bookingRepo    = new BookingRepository();
$bookingService = new BookingService();
$pdo = Database::getConnection();

$id = (int)get('id', 0);
if ($id <= 0) { setFlash('error', 'Invalid booking ID.'); redirect('index.php'); }

$booking = $bookingRepo->findById($id);
if (!$booking) { setFlash('error', 'Booking not found.'); redirect('index.php'); }

// Fetch related names for display
$vStmt = $pdo->prepare("SELECT CONCAT(brand,' ',model) AS name FROM vehicles WHERE id=:id");
$vStmt->execute(['id' => $booking->getVehicleId()]);
$vehicleName = $vStmt->fetchColumn() ?: 'N/A';

$cStmt = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) AS name FROM customers WHERE id=:id");
$cStmt->execute(['id' => $booking->getCustomerId()]);
$customerName = $cStmt->fetchColumn() ?: 'N/A';

$statusStmt = $pdo->prepare("SELECT display_name FROM booking_statuses WHERE id = :id");
$statusStmt->execute(['id' => $booking->getBookingStatusId()]);
$currentStatus = $statusStmt->fetchColumn() ?: 'Unknown';

$error = '';

if (isPost()) {
    csrfCheck();
    $reason = trim(post('reason', ''));
    $userId = currentUser()['id'] ?? null;
    $result = $bookingService->changeStatus($booking->getId(), 'cancelled', $reason, $userId);
    if ($result['success']) {
        setFlash('success', 'Booking ' . $booking->getBookingReference() . ' has been cancelled.');
        redirect('view.php?id=' . $booking->getId());
    } else {
        $error = $result['message'];
    }
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="page-actions">
    <h2>Cancel Booking</h2>
    <a href="view.php?id=<?php echo $booking->getId(); ?>" class="btn btn-link">← Back to Booking</a>
</div>

<div class="confirmation-box" style="max-width:500px; margin:0 auto;">
    <h3 style="color:var(--danger);">Cancel Booking</h3>
    <p>Are you sure you want to cancel this booking?</p>

    <div class="booking-summary" style="background:var(--surface-hover); padding:1rem; border-radius:8px; margin:1rem 0;">
        <p><strong>Reference:</strong> <?php echo e($booking->getBookingReference()); ?></p>
        <p><strong>Customer:</strong> <?php echo e($customerName); ?></p>
        <p><strong>Vehicle:</strong> <?php echo e($vehicleName); ?></p>
        <p><strong>Dates:</strong> <?php echo e(formatDate($booking->getPickupDate())); ?> → <?php echo e(formatDate($booking->getReturnDate())); ?></p>
        <p><strong>Current Status:</strong> <?php echo e($currentStatus); ?></p>
    </div>

    <p style="color:var(--text-secondary);">This action will change the booking status to <strong>Cancelled</strong>. If a refund is required, please process it separately.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <?php echo csrfField(); ?>
        <div class="form-group">
            <label for="reason">Reason (optional)</label>
            <input type="text" id="reason" name="reason" class="full-width" placeholder="e.g., customer request">
        </div>
        <div class="confirmation-actions" style="display:flex; gap:1rem; justify-content:center; margin-top:1.5rem;">
            <button type="submit" class="btn btn-danger">Yes, Cancel Booking</button>
            <a href="view.php?id=<?php echo $booking->getId(); ?>" class="btn btn-secondary">Keep Booking</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>