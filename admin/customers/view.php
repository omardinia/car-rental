<?php
/**
 * Admin View Customer – with Financial Summary and Notes
 * Currency: DH only.
 */
$pageTitle = 'View Customer';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/currency.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';

use App\Services\CustomerService;
use App\Repositories\BookingRepository;

requireLogin();
requirePermission('customers.view');

$customerService = new CustomerService();
$bookingRepo     = new BookingRepository();
$pdo             = Database::getConnection();

$id = (int)get('id', 0);
if ($id <= 0) { setFlash('error', 'Invalid customer ID.'); redirect('index.php'); }

$customer = $customerService->getCustomerById($id);
if (!$customer) { setFlash('error', 'Customer not found.'); redirect('index.php'); }

// --- Handle Notes Save (POST) ---
if (isPost() && userHasPermission('customers.edit')) {
    csrfCheck();
    $newNotes = trim(post('notes', ''));
    $customer->setNotes($newNotes);
    $customerRepo = new \App\Repositories\CustomerRepository();
    $customerRepo->update($customer);
    setFlash('success', 'Notes updated.');
    redirect('view.php?id=' . $id);
}

// Customer statistics
$stats = [];
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = :cid");
$stmt->execute(['cid' => $id]);
$stats['total_bookings'] = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = :cid AND booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'active')");
$stmt->execute(['cid' => $id]);
$stats['active_bookings'] = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = :cid AND booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'completed')");
$stmt->execute(['cid' => $id]);
$stats['completed_bookings'] = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = :cid AND booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'cancelled')");
$stmt->execute(['cid' => $id]);
$stats['cancelled_bookings'] = (int)$stmt->fetchColumn();

// --- Financial summary ---
$totalBookingValueStmt = $pdo->prepare("SELECT COALESCE(SUM(total_price),0) FROM bookings WHERE customer_id = :cid");
$totalBookingValueStmt->execute(['cid' => $id]);
$totalBookingValue = (float)$totalBookingValueStmt->fetchColumn();

$totalPaidStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(p.amount),0)
     FROM payments p
     JOIN bookings b ON p.booking_id = b.id
     WHERE b.customer_id = :cid AND p.status = 'completed'"
);
$totalPaidStmt->execute(['cid' => $id]);
$totalPaid = (float)$totalPaidStmt->fetchColumn();

$outstanding = max(0, $totalBookingValue - $totalPaid);

// Booking history
$bookingResult = $bookingRepo->getAll(['customer_id' => $id], 1, 50, 'created_at', 'desc');
$bookings      = $bookingResult['bookings'];

// Status map
$statusMap = [];
$statusRes = $pdo->query("SELECT id, display_name FROM booking_statuses");
while ($row = $statusRes->fetch(PDO::FETCH_ASSOC)) {
    $statusMap[$row['id']] = $row['display_name'];
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
.customer-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
.customer-header h2 { font-size: 1.8rem; font-weight: 700; margin-bottom: 0.25rem; }
.customer-subtitle { color: var(--text-secondary); font-size: 0.95rem; }
.card-section { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm); }
.card-section h3 { margin-bottom: 1rem; font-size: 1.1rem; font-weight: 600; }
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; }
.info-item { background: var(--surface-hover); padding: 0.6rem 0.8rem; border-radius: 8px; border: 1px solid var(--border-light); }
.info-item .label { font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.2rem; }
.info-item .value { font-size: 0.95rem; font-weight: 500; color: var(--text-primary); }
.stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 0.75rem; margin-bottom: 1rem; }
.stat-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1rem; text-align: center; box-shadow: var(--shadow-sm); }
.stat-card .stat-value { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); }
.stat-card .stat-label { font-size: 0.8rem; color: var(--text-muted); text-transform: uppercase; }
.table-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); box-shadow: var(--shadow-sm); overflow: hidden; }
.table-card table { width: 100%; border-collapse: collapse; }
.table-card th, .table-card td { padding: 0.8rem 1rem; text-align: left; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; }
.table-card th { background: var(--surface-hover); color: var(--text-secondary); text-transform: uppercase; font-weight: 600; font-size: 0.8rem; }
.table-card tbody tr:hover { background: var(--surface-hover); }
.status-badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600; border: 1px solid; }
.notes-textarea { width: 100%; padding: 0.75rem; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--bg-card); color: var(--text-primary); font-size: 0.9rem; resize: vertical; min-height: 100px; }
</style>

<div class="customer-header">
    <div>
        <h2><?php echo e($customer->getFirstName() . ' ' . $customer->getLastName()); ?></h2>
        <p class="customer-subtitle">Customer since <?php echo $customer->getCreatedAt() ? e(formatDate($customer->getCreatedAt(), 'M d, Y')) : 'N/A'; ?></p>
    </div>
    <div>
        <a href="edit.php?id=<?php echo $customer->getId(); ?>" class="btn btn-primary btn-sm">Edit Customer</a>
        <a href="index.php" class="btn btn-secondary btn-sm">← Back</a>
    </div>
</div>

<!-- Statistics Row -->
<div class="stats-row">
    <div class="stat-card"><div class="stat-value"><?php echo $stats['total_bookings']; ?></div><div class="stat-label">Total Bookings</div></div>
    <div class="stat-card"><div class="stat-value"><?php echo $stats['active_bookings']; ?></div><div class="stat-label">Active</div></div>
    <div class="stat-card"><div class="stat-value"><?php echo $stats['completed_bookings']; ?></div><div class="stat-label">Completed</div></div>
    <div class="stat-card"><div class="stat-value"><?php echo $stats['cancelled_bookings']; ?></div><div class="stat-label">Cancelled</div></div>
</div>

<!-- Personal Information + Driver's License -->
<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
    <div class="card-section">
        <h3>Personal Information</h3>
        <div class="info-grid" style="grid-template-columns:1fr;">
            <div class="info-item"><div class="label">Full Name</div><div class="value"><?php echo e($customer->getFirstName() . ' ' . $customer->getLastName()); ?></div></div>
            <?php if ($customer->getDateOfBirth()): ?>
                <div class="info-item"><div class="label">Date of Birth</div><div class="value"><?php echo e(formatDate($customer->getDateOfBirth(), 'M d, Y')); ?></div></div>
                <div class="info-item"><div class="label">Age</div><div class="value"><?php echo (new DateTime())->diff(new DateTime($customer->getDateOfBirth()))->y; ?> years</div></div>
            <?php endif; ?>
            <div class="info-item"><div class="label">Email</div><div class="value"><a href="mailto:<?php echo e($customer->getEmail()); ?>"><?php echo e($customer->getEmail()); ?></a></div></div>
            <div class="info-item"><div class="label">Phone</div><div class="value"><a href="tel:<?php echo e($customer->getPhone()); ?>"><?php echo e($customer->getPhone() ?: '—'); ?></a></div></div>
            <div class="info-item"><div class="label">Address</div><div class="value"><?php echo e($customer->getAddress() ?: '—'); ?></div></div>
            <div class="info-item"><div class="label">Verification</div><div class="value"><span class="verification-badge verification-<?php echo $customer->getVerificationStatus(); ?>"><?php echo ucfirst($customer->getVerificationStatus()); ?></span></div></div>
        </div>
    </div>

    <div class="card-section">
        <h3>Driver's License</h3>
        <?php if ($customer->getDrivingLicenseNumber()): ?>
            <div class="info-grid" style="grid-template-columns:1fr;">
                <div class="info-item"><div class="label">License Number</div><div class="value"><?php echo e($customer->getDrivingLicenseNumber()); ?></div></div>
                <?php if ($customer->getDrivingLicenseExpiry()): ?>
                    <div class="info-item"><div class="label">Expiry Date</div><div class="value"><?php echo e(formatDate($customer->getDrivingLicenseExpiry(), 'M d, Y')); ?></div></div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p style="color:var(--text-muted);">No license information on file.</p>
        <?php endif; ?>
    </div>
</div>

<!-- FINANCIAL SUMMARY -->
<div class="card-section">
    <h3>Financial Summary</h3>
    <table class="detail-table">
        <tr><th>Total Booking Value</th><td><?php echo formatCurrency($totalBookingValue); ?></td></tr>
        <tr><th>Amount Paid</th><td style="color:var(--success);"><?php echo formatCurrency($totalPaid); ?></td></tr>
        <tr><th>Outstanding</th><td style="color:<?php echo $outstanding > 0 ? 'var(--danger)' : 'var(--success)'; ?>;"><?php echo formatCurrency($outstanding); ?></td></tr>
    </table>
</div>

<!-- Notes -->
<div class="card-section">
    <h3>Notes</h3>
    <?php if (userHasPermission('customers.edit')): ?>
        <form method="POST" action="">
            <?php echo csrfField(); ?>
            <textarea name="notes" class="notes-textarea" placeholder="Add internal notes about this customer..."><?php echo e($customer->getNotes()); ?></textarea>
            <button type="submit" class="btn btn-primary btn-sm" style="margin-top:0.75rem;">Save Notes</button>
        </form>
    <?php else: ?>
        <p><?php echo $customer->getNotes() ? e($customer->getNotes()) : 'No notes.'; ?></p>
    <?php endif; ?>
</div>

<!-- Booking History -->
<div class="card-section">
    <h3>Booking History</h3>
    <?php if (empty($bookings)): ?>
        <p style="color:var(--text-muted);">No bookings found for this customer.</p>
    <?php else: ?>
        <div class="table-card">
            <table>
                <thead>
                    <tr><th>Reference</th><th>Vehicle</th><th>Pickup</th><th>Return</th><th>Status</th><th>Total</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): 
                        $v = $pdo->prepare("SELECT CONCAT(brand,' ',model) AS name FROM vehicles WHERE id=:id");
                        $v->execute(['id' => $b->getVehicleId()]);
                        $vehicleName = $v->fetchColumn() ?: 'N/A';
                        $statusName = $statusMap[$b->getBookingStatusId()] ?? 'Unknown';
                        $statusClass = strtolower(str_replace(' ', '', $statusName));
                    ?>
                        <tr>
                            <td><?php echo e($b->getBookingReference()); ?></td>
                            <td><?php echo e($vehicleName); ?></td>
                            <td><?php echo e(formatDate($b->getPickupDate(), 'M d, Y')); ?></td>
                            <td><?php echo e(formatDate($b->getReturnDate(), 'M d, Y')); ?></td>
                            <td><span class="status-badge status-<?php echo $statusClass; ?>"><?php echo e($statusName); ?></span></td>
                            <td><?php echo formatCurrency($b->getTotalPrice()); ?></td>
                            <td><a href="../bookings/view.php?id=<?php echo $b->getId(); ?>" class="btn btn-sm">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>