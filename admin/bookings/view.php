<?php
/**
 * View Booking – Professional Action Bar
 * Includes Generate Contract button.
 * No map. License info shown if permission.
 */

$pageTitle = 'View Booking';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/currency.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Repositories\BookingRepository;
use App\Services\VehicleService;
use App\Services\CustomerService;

requireLogin();
requirePermission('bookings.view');

$bookingRepo    = new BookingRepository();
$vehicleService = new VehicleService();
$customerService = new CustomerService();
$pdo            = Database::getConnection();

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

$vehicle  = $vehicleService->getVehicleById($booking->getVehicleId());
$customer = $customerService->getCustomerById($booking->getCustomerId());

$vehicleName  = $vehicle ? $vehicle->getBrand() . ' ' . $vehicle->getModel() . ' (' . $vehicle->getRegistrationNumber() . ')' : 'N/A';
$customerName = $customer ? $customer->getFirstName() . ' ' . $customer->getLastName() : 'N/A';
$customerPhone = $customer ? ($customer->getPhone() ?: '—') : '—';
$customerEmail = $customer ? ($customer->getEmail() ?: '—') : '—';
$customerLicense = $customer ? ($customer->getDrivingLicenseNumber() ?: null) : null;

// Booking status name
$statusName = 'Unknown';
$statusStmt = $pdo->prepare("SELECT display_name FROM booking_statuses WHERE id = :id");
if ($statusStmt->execute(['id' => $booking->getBookingStatusId()])) {
    $statusName = $statusStmt->fetchColumn() ?: 'Unknown';
}

// Determine if booking is completed/cancelled
$bookingFinished = ($statusName === 'Completed' || $statusName === 'Cancelled');
$isCancelled = ($statusName === 'Cancelled');

// Payment data
$totalPaid = 0.0;
$paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :bid AND status = 'completed'");
if ($paidStmt->execute(['bid' => $id])) {
    $totalPaid = (float)$paidStmt->fetchColumn();
}
$totalPrice = $booking->getTotalPrice();
$outstanding = max(0, $totalPrice - $totalPaid);
$paymentStatus = $booking->getPaymentStatus();

$payments = [];
$paymentsStmt = $pdo->prepare("SELECT * FROM payments WHERE booking_id = :bid ORDER BY paid_at DESC");
if ($paymentsStmt->execute(['bid' => $id])) {
    $payments = $paymentsStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Status history
$history = [];
$historyStmt = $pdo->prepare(
    "SELECT bsh.*, u.username AS changer_name,
            os.display_name AS old_status_name,
            ns.display_name AS new_status_name
     FROM booking_status_history bsh
     LEFT JOIN users u ON bsh.changed_by = u.id
     LEFT JOIN booking_statuses os ON bsh.old_status_id = os.id
     LEFT JOIN booking_statuses ns ON bsh.new_status_id = ns.id
     WHERE bsh.booking_id = :booking_id
     ORDER BY bsh.created_at ASC"
);
if ($historyStmt->execute(['booking_id' => $id])) {
    $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Change Status data ----------
$currentStatusName = '';
$statusNameRes = $pdo->prepare("SELECT name FROM booking_statuses WHERE id = :id");
if ($statusNameRes->execute(['id' => $booking->getBookingStatusId()])) {
    $currentStatusName = $statusNameRes->fetchColumn();
}

$allowedTransitions = [
    'pending'   => ['confirmed', 'cancelled'],
    'confirmed' => ['active', 'cancelled'],
    'active'    => ['overdue', 'completed'],
    'overdue'   => ['completed'],
    'completed' => [],
    'cancelled' => [],
];
$possibleStatuses = $allowedTransitions[$currentStatusName] ?? [];

$statusOptions = [];
$allStatusesStmt = $pdo->query("SELECT id, name, display_name FROM booking_statuses");
while ($row = $allStatusesStmt->fetch(PDO::FETCH_ASSOC)) {
    if (in_array($row['name'], $possibleStatuses)) {
        $statusOptions[] = $row;
    }
}

$pickupLoc = $booking->getPickupLocation();
$returnLoc = $booking->getReturnLocation();
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
.card-section {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--shadow-sm);
}
.card-section h3 { margin-bottom: 1rem; font-size: 1.1rem; font-weight: 600; }
.detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
.item { background: var(--surface-hover); padding: 0.6rem 0.8rem; border-radius: 8px; border: 1px solid var(--border-light); }
.item .label { font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.2rem; }
.item .value { font-size: 0.95rem; font-weight: 500; color: var(--text-primary); }
.status-badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; border: 1px solid; }

/* Modal styles (reused for Change Status and Payment) */
.modal-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(2px); z-index: 1000; align-items: center; justify-content: center; }
.modal-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); width: 500px; max-width: 95vw; max-height: 90vh; overflow-y: auto; padding: 0; animation: modalIn 0.2s ease; }
@keyframes modalIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
.modal-header { display: flex; justify-content: space-between; align-items: flex-start; padding: 1.5rem 1.5rem 1rem; border-bottom: 1px solid var(--border-light); }
.modal-header h3 { margin: 0; font-size: 1.15rem; font-weight: 600; }
.modal-subtitle { margin: 0.25rem 0 0; font-size: 0.85rem; color: var(--text-muted); }
.modal-close-btn { background: none; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0.25rem; cursor: pointer; color: var(--text-secondary); display: flex; align-items: center; justify-content: center; transition: background var(--transition), color var(--transition); }
.modal-close-btn:hover { background: var(--surface-hover); color: var(--text-primary); }
.modal-form { padding: 1.5rem; }
.modal-form .form-group { margin-bottom: 1rem; }
.modal-form label { font-weight: 600; margin-bottom: 0.25rem; display: block; color: var(--text-primary); font-size: 0.9rem; }
.modal-form select, .modal-form input { padding: 0.6rem 0.8rem; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--bg-card); color: var(--text-primary); font-size: 0.9rem; width: 100%; }
.modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem; }
.currency-input-wrapper { position: relative; display: flex; align-items: center; }
.currency-prefix { position: absolute; left: 0.8rem; color: var(--text-muted); font-size: 0.95rem; pointer-events: none; }
#modal-amount { padding-left: 2.2rem !important; width: 100%; }
@media (max-width: 500px) {
    .modal-form .form-row { grid-template-columns: 1fr; }
    .payment-overview { flex-direction: column; gap: 0.5rem; }
    .overview-item { display: flex; justify-content: space-between; text-align: left; }
}
</style>

<div class="page-actions">
    <h2>Booking <?php echo e($booking->getBookingReference()); ?></h2>
    <div class="action-bar">
        <?php if (!$bookingFinished && userHasPermission('bookings.edit')): ?>
            <a href="edit.php?id=<?php echo $booking->getId(); ?>" class="btn btn-primary">Edit Booking</a>
            <button type="button" class="btn btn-success" onclick="openPaymentModal()">Record Payment</button>
            <?php if (!empty($possibleStatuses)): ?>
            <button type="button" class="btn btn-warning" onclick="openStatusModal()">Change Status</button>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (!$bookingFinished && userHasPermission('bookings.cancel')): ?>
            <a href="cancel.php?id=<?php echo $booking->getId(); ?>" class="btn btn-danger">Cancel Booking</a>
        <?php endif; ?>
        <?php if (userHasPermission('bookings.view') && !$isCancelled): ?>
            <a href="contract.php?id=<?php echo $booking->getId(); ?>" target="_blank" class="btn btn-outline-primary">Generate Contract</a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-link">← Back</a>
    </div>
</div>

<!-- ===== RENTAL SECTION ===== -->
<div class="card-section">
    <h3>Rental</h3>
    <div class="detail-grid">
        <div class="item"><div class="label">Reference</div><div class="value"><?php echo e($booking->getBookingReference()); ?></div></div>
        <div class="item"><div class="label">Source</div><div class="value"><?php echo ucfirst($booking->getSource()); ?></div></div>
        <div class="item"><div class="label">Pickup Date</div><div class="value"><?php echo e(formatDate($booking->getPickupDate(), 'M d, Y')); ?></div></div>
        <div class="item"><div class="label">Return Date</div><div class="value"><?php echo e(formatDate($booking->getReturnDate(), 'M d, Y')); ?></div></div>
        <div class="item"><div class="label">Duration</div><div class="value"><?php echo rentalDays($booking->getPickupDate(), $booking->getReturnDate()); ?> days</div></div>
        <div class="item"><div class="label">Booking Status</div><div class="value"><span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $statusName)); ?>"><?php echo e($statusName); ?></span></div></div>
    </div>
</div>

<!-- ===== CUSTOMER & VEHICLE ===== -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
    <div class="card-section">
        <h3>Customer</h3>
        <div class="detail-grid" style="grid-template-columns:1fr;">
            <div class="item"><div class="label">Name</div><div class="value"><?php echo e($customerName); ?></div></div>
            <div class="item"><div class="label">Phone</div><div class="value"><?php echo e($customerPhone); ?></div></div>
            <div class="item"><div class="label">Email</div><div class="value"><?php echo e($customerEmail); ?></div></div>
            <?php if (userHasPermission('customers.view') && $customerLicense): ?>
            <div class="item"><div class="label">Driver's License</div><div class="value"><?php echo e($customerLicense); ?></div></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-section">
        <h3>Vehicle</h3>
        <div class="detail-grid" style="grid-template-columns:1fr;">
            <div class="item"><div class="label">Vehicle</div><div class="value"><?php echo e($vehicleName); ?></div></div>
            <?php if ($vehicle): ?>
            <div class="item"><div class="label">Transmission</div><div class="value"><?php echo ucfirst($vehicle->getTransmission()); ?></div></div>
            <div class="item"><div class="label">Fuel</div><div class="value"><?php echo ucfirst($vehicle->getFuelType()); ?></div></div>
            <div class="item"><div class="label">Daily Rate</div><div class="value"><?php echo formatCurrency($vehicle->getDailyPrice()); ?></div></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ===== LOCATION (text only) ===== -->
<div class="card-section">
    <h3>Location</h3>
    <div class="detail-grid">
        <div class="item"><div class="label">Pickup Location</div><div class="value"><?php echo $pickupLoc ? e($pickupLoc) : '—'; ?></div></div>
        <div class="item"><div class="label">Return Location</div><div class="value"><?php echo $returnLoc ? e($returnLoc) : '—'; ?></div></div>
    </div>
</div>

<!-- ===== PAYMENT ===== -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
    <div class="card-section">
        <h3>Payment Summary</h3>
        <div class="detail-grid" style="grid-template-columns:1fr;">
            <div class="item"><div class="label">Total Price</div><div class="value"><?php echo formatCurrency($totalPrice); ?></div></div>
            <div class="item"><div class="label">Paid</div><div class="value" style="color:var(--success);"><?php echo formatCurrency($totalPaid); ?></div></div>
            <div class="item"><div class="label">Outstanding</div><div class="value" style="color:<?php echo $outstanding > 0 ? 'var(--danger)' : 'var(--success)'; ?>;"><?php echo formatCurrency($outstanding); ?></div></div>
            <div class="item"><div class="label">Payment Status</div><div class="value"><span class="status-badge payment-<?php echo $paymentStatus; ?>"><?php echo ucfirst(str_replace('_', ' ', $paymentStatus)); ?></span></div></div>
        </div>
        <?php if ($outstanding > 0 && !$bookingFinished): ?>
            <button type="button" class="btn btn-success btn-sm" style="margin-top:1rem;" onclick="openPaymentModal()">Record Payment</button>
        <?php endif; ?>
    </div>
    <div class="card-section">
        <h3>Payment History</h3>
        <?php if (empty($payments)): ?>
            <p style="color:var(--text-muted);">No payments recorded.</p>
        <?php else: ?>
            <table class="table">
                <thead><tr><th>Date</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?php echo e($payment['paid_at']); ?></td>
                            <td><?php echo e(ucfirst(str_replace('_', ' ', $payment['payment_method']))); ?></td>
                            <td><?php echo formatCurrency($payment['amount']); ?></td>
                            <td><?php echo ucfirst($payment['status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- ===== STATUS HISTORY ===== -->
<div class="card-section">
    <h3>Status History</h3>
    <?php if (empty($history)): ?>
        <p style="color:var(--text-muted);">No status changes recorded.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Date</th><th>Old Status</th><th>New Status</th><th>Changed By</th><th>Reason</th></tr></thead>
            <tbody>
                <?php foreach ($history as $entry): ?>
                    <tr>
                        <td><?php echo e($entry['created_at']); ?></td>
                        <td><?php echo e($entry['old_status_name'] ?? '—'); ?></td>
                        <td><?php echo e($entry['new_status_name']); ?></td>
                        <td><?php echo e($entry['changer_name'] ?? 'System'); ?></td>
                        <td><?php echo e($entry['reason'] ?? ''); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- ================== CHANGE STATUS MODAL ================== -->
<?php if (!$bookingFinished && !empty($possibleStatuses)): ?>
<div id="status-modal" class="modal-overlay" onclick="if(event.target==this) closeStatusModal()">
    <div class="modal-card">
        <div class="modal-header">
            <div>
                <h3>Change Booking Status</h3>
                <p class="modal-subtitle">Current: <strong><?php echo e($statusName); ?></strong></p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeStatusModal()" aria-label="Close">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <form method="POST" action="status.php?id=<?php echo $booking->getId(); ?>" class="modal-form" id="status-form">
            <?php echo csrfField(); ?>
            <div class="form-group">
                <label for="status-new-status">New Status</label>
                <select id="status-new-status" name="new_status" required>
                    <option value="">— Select —</option>
                    <?php foreach ($statusOptions as $opt): ?>
                        <option value="<?php echo e($opt['name']); ?>"><?php echo e($opt['display_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="status-reason">Reason (optional)</label>
                <input type="text" id="status-reason" name="reason" placeholder="Short reason for change">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Status</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ================== RECORD PAYMENT MODAL ================== -->
<?php if ($outstanding > 0 && !$bookingFinished): ?>
<div id="payment-modal" class="modal-overlay" onclick="if(event.target==this) closePaymentModal()">
    <div class="modal-card">
        <div class="modal-header">
            <div>
                <h3>Record Payment</h3>
                <p class="modal-subtitle">Record a payment for this booking</p>
            </div>
            <button type="button" class="modal-close-btn" onclick="closePaymentModal()" aria-label="Close">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="payment-overview">
            <div class="overview-item">
                <span class="overview-label">Booking Total</span>
                <span class="overview-value"><?php echo formatCurrency($totalPrice); ?></span>
            </div>
            <div class="overview-item">
                <span class="overview-label">Already Paid</span>
                <span class="overview-value" style="color:var(--success);"><?php echo formatCurrency($totalPaid); ?></span>
            </div>
            <div class="overview-item">
                <span class="overview-label">Outstanding</span>
                <span class="overview-value" style="color:<?php echo $outstanding > 0 ? 'var(--danger)' : 'var(--success)'; ?>; font-weight:700;"><?php echo formatCurrency($outstanding); ?></span>
            </div>
        </div>
        <form method="POST" action="payment.php" class="modal-form" id="payment-form" novalidate>
            <?php echo csrfField(); ?>
            <input type="hidden" name="booking_id" value="<?php echo $booking->getId(); ?>">
            <div class="form-group">
                <label for="modal-amount">Amount to Pay *</label>
                <div class="currency-input-wrapper">
                    <span class="currency-prefix">DH</span>
                    <input type="text" id="modal-amount" name="amount" inputmode="decimal" placeholder="0.00" required>
                </div>
                <small style="color:var(--text-muted);">Enter any amount up to <?php echo formatCurrency($outstanding); ?></small>
                <span class="error" id="amount-error" style="display:none;"></span>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="modal-method">Payment Method</label>
                    <select id="modal-method" name="method" required>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="modal-date">Payment Date</label>
                    <input type="date" id="modal-date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label for="modal-reference">Reference / Note (optional)</label>
                <input type="text" id="modal-reference" name="reference" placeholder="e.g., receipt number">
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closePaymentModal()">Cancel</button>
                <button type="submit" class="btn btn-success">Record Payment</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openPaymentModal() { document.getElementById('payment-modal').style.display = 'flex'; }
function closePaymentModal() { document.getElementById('payment-modal').style.display = 'none'; }
function openStatusModal() { document.getElementById('status-modal').style.display = 'flex'; }
function closeStatusModal() { document.getElementById('status-modal').style.display = 'none'; }

document.getElementById('payment-form').addEventListener('submit', function(e) {
    const amountField = document.getElementById('modal-amount');
    const errorSpan = document.getElementById('amount-error');
    const rawValue = amountField.value.trim();
    const amount = parseFloat(rawValue);
    const outstanding = <?php echo $outstanding; ?>;
    errorSpan.style.display = 'none';
    errorSpan.textContent = '';
    if (rawValue === '' || isNaN(amount)) {
        e.preventDefault();
        errorSpan.textContent = 'Please enter a valid amount.';
        errorSpan.style.display = 'block';
        return;
    }
    if (amount <= 0) {
        e.preventDefault();
        errorSpan.textContent = 'Amount must be greater than zero.';
        errorSpan.style.display = 'block';
        return;
    }
    if (amount > outstanding) {
        e.preventDefault();
        errorSpan.textContent = 'Amount cannot exceed the outstanding balance of <?php echo formatCurrency($outstanding); ?>.';
        errorSpan.style.display = 'block';
        return;
    }
    amountField.value = amount.toFixed(2);
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>