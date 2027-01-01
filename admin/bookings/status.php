<?php
/**
 * Admin Change Booking Status – Professional Redesign
 * Now warns when completing an unpaid booking.
 */

$pageTitle = 'Change Booking Status';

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
requirePermission('bookings.edit');

$bookingRepo    = new BookingRepository();
$bookingService = new BookingService();

$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid booking ID.');
    redirect('index.php');
}

$booking = $bookingRepo->findById($id);
if (!$booking) {
    setFlash('error', 'Booking not found.');
    redirect('index.php');
}

$pdo = Database::getConnection();
$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

// Get all booking statuses
$statuses = [];
$res = $pdo->query("SELECT id, name, display_name FROM booking_statuses ORDER BY sort_order");
while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
    $statuses[$row['id']] = $row;
}

$currentStatusId   = $booking->getBookingStatusId();
$currentStatusName = $statuses[$currentStatusId]['name'] ?? 'unknown';
$currentDisplay    = $statuses[$currentStatusId]['display_name'] ?? 'Unknown';

// Allowed transitions
$allowedTransitions = [
    'pending'   => ['confirmed', 'cancelled'],
    'confirmed' => ['active', 'cancelled'],
    'active'    => ['overdue', 'completed'],
    'overdue'   => ['completed'],
    'completed' => [],
    'cancelled' => [],
];
$possibleStatuses = $allowedTransitions[$currentStatusName] ?? [];

// Payment check – warn if trying to complete an unpaid booking
$paymentWarning = false;
$paymentDetails = ['total_price' => 0, 'paid' => 0, 'outstanding' => 0];

if (in_array('completed', $possibleStatuses)) {
    $paidStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :bid AND status = 'completed'"
    );
    $paidStmt->execute(['bid' => $id]);
    $totalPaid = (float)$paidStmt->fetchColumn();
    $totalPrice = $booking->getTotalPrice();
    $outstanding = max(0, $totalPrice - $totalPaid);

    if ($outstanding > 0) {
        $paymentWarning = true;
        $paymentDetails = [
            'total_price' => $totalPrice,
            'paid'        => $totalPaid,
            'outstanding' => $outstanding,
        ];
    }
}

$error = '';

if (isPost()) {
    csrfCheck();

    $newStatusName = trim(post('new_status', ''));
    $reason        = trim(post('reason', ''));
    $userId        = currentUser()['id'] ?? null;

    if (!in_array($newStatusName, $possibleStatuses)) {
        $error = 'Invalid or disallowed status transition.';
    } else {
        $result = $bookingService->changeStatus($booking->getId(), $newStatusName, $reason, $userId);

        if ($result['success']) {
            $newStatusDisplay = '';
            foreach ($statuses as $s) {
                if ($s['name'] === $newStatusName) {
                    $newStatusDisplay = $s['display_name'];
                    break;
                }
            }
            setFlash('success', 'Booking status changed to "' . $newStatusDisplay . '".');
            redirect('view.php?id=' . $booking->getId());
        } else {
            $error = $result['message'];
            // If the service returned payment details, show them
            if (!empty($result['details'])) {
                $paymentWarning = true;
                $paymentDetails = $result['details'];
            }
        }
    }
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="page-actions">
    <h2>Change Status: Booking <?php echo e($booking->getBookingReference()); ?></h2>
    <a href="view.php?id=<?php echo $booking->getId(); ?>" class="btn btn-link">← Back to Booking</a>
</div>

<div class="card-section">
    <h3>Current Status</h3>
    <p style="margin-bottom:1.5rem;">
        <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $currentDisplay)); ?>">
            <?php echo e($currentDisplay); ?>
        </span>
    </p>

    <?php if ($paymentWarning): ?>
    <div class="alert alert-warning" style="margin-bottom:1.5rem;">
        <strong>Payment Required</strong>
        <p>This booking cannot be completed because the payment has not been fully settled.</p>
        <div style="background:var(--surface-hover); padding:0.75rem; border-radius:var(--radius-md); margin:0.75rem 0;">
            <div style="display:flex; justify-content:space-between; padding:0.3rem 0;">
                <span>Total Price:</span>
                <strong><?php echo $currencySymbol . number_format($paymentDetails['total_price'], 2); ?></strong>
            </div>
            <div style="display:flex; justify-content:space-between; padding:0.3rem 0; color:var(--success);">
                <span>Already Paid:</span>
                <strong><?php echo $currencySymbol . number_format($paymentDetails['paid'], 2); ?></strong>
            </div>
            <div style="display:flex; justify-content:space-between; padding:0.3rem 0; color:var(--danger); font-weight:600;">
                <span>Remaining Balance:</span>
                <strong><?php echo $currencySymbol . number_format($paymentDetails['outstanding'], 2); ?></strong>
            </div>
        </div>
        <a href="view.php?id=<?php echo $booking->getId(); ?>" class="btn btn-success btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            Go to Payment
        </a>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo e($error); ?></div>
    <?php endif; ?>

    <?php if (empty($possibleStatuses)): ?>
        <p>No further status changes can be made for this booking.</p>
    <?php else: ?>
        <form method="POST" action="">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="new_status">New Status</label>
                <select id="new_status" name="new_status" required class="form-control">
                    <option value="">Select new status...</option>
                    <?php foreach ($possibleStatuses as $name): 
                        $displayName = '';
                        foreach ($statuses as $s) {
                            if ($s['name'] === $name) {
                                $displayName = $s['display_name'];
                                break;
                            }
                        }
                    ?>
                        <option value="<?php echo e($name); ?>"><?php echo e($displayName); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="reason">Reason (optional)</label>
                <input type="text" id="reason" name="reason" class="form-control" placeholder="e.g., Customer called to confirm">
            </div>
            <div class="form-group" style="display:flex; gap:1rem; margin-top:1.5rem;">
                <button type="submit" class="btn btn-primary">Update Status</button>
                <a href="view.php?id=<?php echo $booking->getId(); ?>" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>