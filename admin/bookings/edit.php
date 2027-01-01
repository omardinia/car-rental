<?php
/**
 * Edit Booking – Professional Redesign
 * CustomDatePicker with solid background (uses --bg-card).
 */
$pageTitle = 'Edit Booking';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';
require_once __DIR__ . '/../../app/Services/BookingService.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Repositories\BookingRepository;
use App\Services\BookingService;
use App\Services\VehicleService;
use App\Services\CustomerService;

requireLogin();
requirePermission('bookings.edit');

$bookingRepo    = new BookingRepository();
$bookingService = new BookingService();
$vehicleService = new VehicleService();
$customerService = new CustomerService();
$pdo = Database::getConnection();
$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

$id = (int)get('id', 0);
if ($id <= 0) { setFlash('error', 'Invalid booking ID.'); redirect('index.php'); }
$booking = $bookingRepo->findById($id);
if (!$booking) { setFlash('error', 'Booking not found.'); redirect('index.php'); }

$statusMap = [];
$statusRes = $pdo->query("SELECT id, name FROM booking_statuses");
while ($row = $statusRes->fetch(PDO::FETCH_ASSOC)) {
    $statusMap[$row['id']] = $row['name'];
}
$currentStatusName = $statusMap[$booking->getBookingStatusId()] ?? '';
if (!in_array($currentStatusName, ['pending', 'confirmed'])) {
    setFlash('error', 'Bookings can only be edited while pending or confirmed.');
    redirect('view.php?id=' . $id);
}

$vehicle  = $vehicleService->getVehicleById($booking->getVehicleId());
$customer = $customerService->getCustomerById($booking->getCustomerId());
$vehicleName  = $vehicle ? $vehicle->getBrand() . ' ' . $vehicle->getModel() . ' (' . $vehicle->getRegistrationNumber() . ')' : 'N/A';
$customerName = $customer ? $customer->getFirstName() . ' ' . $customer->getLastName() : 'N/A';

$errors = [];
$old = $booking->toArray();

if (isPost()) {
    csrfCheck();
    $data = [
        'pickup_date'        => trim(post('pickup_date', $booking->getPickupDate())),
        'return_date'        => trim(post('return_date', $booking->getReturnDate())),
        'pickup_location'    => trim(post('pickup_location', $booking->getPickupLocation())),
        'return_location'    => trim(post('return_location', $booking->getReturnLocation())),
        'discount'           => post('discount', $booking->getDiscount()),
        'additional_charges' => post('additional_charges', $booking->getAdditionalCharges()),
        'manual_adjustment'  => post('manual_adjustment', $booking->getManualAdjustment()),
        'notes'              => trim(post('notes', $booking->getNotes())),
    ];
    $userId = currentUser()['id'] ?? null;
    $result = $bookingService->updateBooking($booking, $data, $userId);
    if ($result['success']) {
        setFlash('success', 'Booking updated successfully.');
        redirect('view.php?id=' . $booking->getId());
    } else {
        $errors = $result['errors'];
        $old = array_merge($old, $data);
    }
}

$paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :bid AND status = 'completed'");
$paidStmt->execute(['bid' => $id]);
$totalPaid = (float)$paidStmt->fetchColumn();
$totalPrice = $booking->getTotalPrice();
$outstanding = max(0, $totalPrice - $totalPaid);
$paymentStatus = $booking->getPaymentStatus();
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
.card-section { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: var(--shadow-sm); }
.card-section h3 { margin-bottom: 1rem; font-size: 1.1rem; font-weight: 600; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.form-group { display: flex; flex-direction: column; }
.form-group.full-width { grid-column: span 2; }
.form-group label { font-weight: 600; margin-bottom: 0.25rem; color: var(--text-primary); font-size: 0.9rem; }
.form-group input, .form-group select, .form-group textarea { padding: 0.6rem 0.8rem; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--bg-card); color: var(--text-primary); font-size: 0.9rem; }
@media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: span 1; } }

.custom-date-picker {
    position: relative;
    display: inline-block;
    width: 100%;
}
.custom-date-picker .date-display {
    display: flex;
    align-items: center;
    padding: 0.6rem 0.8rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    background: var(--bg-card);
    color: var(--text-primary);
    font-size: 0.9rem;
    cursor: pointer;
    width: 100%;
    box-sizing: border-box;
    justify-content: space-between;
}
.custom-date-picker .date-display svg {
    width: 1.2rem;
    height: 1.2rem;
    stroke: var(--text-secondary);
    flex-shrink: 0;
}
.custom-date-picker .calendar-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    z-index: 1000;
    background: var(--bg-card);   /* solid, no transparency */
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-lg);
    padding: 1rem;
    display: none;
    width: 280px;
    max-width: calc(100vw - 2rem);
}
.custom-date-picker.open .calendar-dropdown {
    display: block;
}
.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
}
.calendar-header select {
    padding: 0.3rem;
    border: 1px solid var(--border);
    border-radius: 4px;
    background: var(--bg-main);
    color: var(--text-primary);
    font-size: 0.85rem;
}
.calendar-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    gap: 2px;
}
.calendar-grid .day-name {
    font-weight: 600;
    font-size: 0.75rem;
    color: var(--text-muted);
    padding: 0.25rem 0;
}
.calendar-grid .day-cell {
    padding: 0.4rem 0;
    cursor: pointer;
    border-radius: 4px;
    font-size: 0.85rem;
    transition: background 0.15s;
    color: var(--text-primary);
}
.calendar-grid .day-cell:hover {
    background: var(--surface-hover);
}
.calendar-grid .day-cell.selected {
    background: var(--primary);
    color: #fff;
}
.calendar-grid .day-cell.empty {
    cursor: default;
    color: var(--text-muted);
}

/* MODAL STYLES (unchanged) */
.modal-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); backdrop-filter: blur(2px); z-index: 1000; align-items: center; justify-content: center; }
.modal-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg); width: 480px; max-width: 95vw; max-height: 90vh; overflow-y: auto; padding: 0; animation: modalIn 0.2s ease; }
@keyframes modalIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
.modal-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem 0.75rem; border-bottom: 1px solid var(--border-light); }
.modal-header h3 { margin: 0; font-size: 1.15rem; font-weight: 600; }
.modal-close-btn { background: none; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 0.25rem; cursor: pointer; color: var(--text-secondary); display: flex; align-items: center; justify-content: center; transition: background var(--transition), color var(--transition); }
.modal-close-btn:hover { background: var(--surface-hover); color: var(--text-primary); }
.payment-overview { padding: 1rem 1.5rem; display: flex; justify-content: space-between; background: var(--surface-hover); border-bottom: 1px solid var(--border-light); }
.overview-item { text-align: center; }
.overview-label { display: block; font-size: 0.75rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.2rem; }
.overview-value { font-size: 1rem; font-weight: 600; color: var(--text-primary); }
.modal-form { padding: 1.5rem 1.5rem 2rem; }
.modal-form .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2.5rem; }
@media (max-width: 500px) { .modal-form .form-row { grid-template-columns: 1fr; } .payment-overview { flex-direction: column; gap: 0.5rem; } .overview-item { display: flex; justify-content: space-between; text-align: left; } }
</style>

<div class="page-actions">
    <h2>Edit Booking <?php echo e($booking->getBookingReference()); ?></h2>
    <?php
    $ref = get('from', 'view');
    if ($ref === 'list') {
        $backUrl = 'index.php';
        $backText = '← Back to Bookings';
    } else {
        $backUrl = 'view.php?id=' . $booking->getId();
        $backText = '← Back to Booking';
    }
    ?>
    <a href="<?php echo $backUrl; ?>" class="btn btn-link"><?php echo e($backText); ?></a>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
    <div class="card-section">
        <h3>Customer</h3>
        <p><strong><?php echo e($customerName); ?></strong></p>
        <?php if ($customer): ?>
            <p style="color:var(--text-secondary);"><?php echo e($customer->getEmail()); ?><br><?php echo e($customer->getPhone()); ?></p>
        <?php endif; ?>
    </div>
    <div class="card-section">
        <h3>Vehicle</h3>
        <p><strong><?php echo e($vehicleName); ?></strong></p>
        <?php if ($vehicle): ?>
            <p style="color:var(--text-secondary);"><?php echo e($vehicle->getTransmission()); ?> | <?php echo e($vehicle->getFuelType()); ?> | <?php echo $currencySymbol . number_format($vehicle->getDailyPrice(), 2); ?>/day</p>
        <?php endif; ?>
    </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; margin-bottom:1.5rem;">
    <div class="card-section">
        <h3>Payment Summary</h3>
        <table class="detail-table">
            <tr><th>Total Price</th><td><?php echo $currencySymbol . number_format($totalPrice, 2); ?></td></tr>
            <tr><th>Paid</th><td style="color:var(--success);"><?php echo $currencySymbol . number_format($totalPaid, 2); ?></td></tr>
            <tr><th>Outstanding</th><td style="color:<?php echo $outstanding > 0 ? 'var(--danger)' : 'var(--success)'; ?>;"><?php echo $currencySymbol . number_format($outstanding, 2); ?></td></tr>
            <tr><th>Status</th><td><span class="status-badge payment-<?php echo $paymentStatus; ?>"><?php echo ucfirst(str_replace('_', ' ', $paymentStatus)); ?></span></td></tr>
        </table>
        <?php if ($outstanding > 0): ?>
            <button type="button" class="btn btn-success btn-sm" style="margin-top:1rem;" onclick="openPaymentModal()">Record Payment</button>
        <?php endif; ?>
    </div>
    <div class="card-section">
        <h3>Current Total</h3>
        <div style="font-size:1.5rem; font-weight:700; color:var(--primary);"><?php echo $currencySymbol . number_format($totalPrice, 2); ?></div>
    </div>
</div>

<form method="POST" action="">
    <?php echo csrfField(); ?>
    <div class="card-section">
        <h3>Rental Period</h3>
        <div class="form-grid">
            <div class="form-group">
                <label>Pickup Date *</label>
                <div class="custom-date-picker" id="pickup-date-picker">
                    <div class="date-display" onclick="togglePicker('pickup')">
                        <span class="date-text"><?php echo e($old['pickup_date'] ?? ''); ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </div>
                    <div class="calendar-dropdown"></div>
                    <input type="hidden" name="pickup_date" value="<?php echo e($old['pickup_date'] ?? ''); ?>">
                </div>
                <?php if (isset($errors['pickup_date'])): ?><span class="error"><?php echo e($errors['pickup_date']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Return Date *</label>
                <div class="custom-date-picker" id="return-date-picker">
                    <div class="date-display" onclick="togglePicker('return')">
                        <span class="date-text"><?php echo e($old['return_date'] ?? ''); ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    </div>
                    <div class="calendar-dropdown"></div>
                    <input type="hidden" name="return_date" value="<?php echo e($old['return_date'] ?? ''); ?>">
                </div>
                <?php if (isset($errors['return_date'])): ?><span class="error"><?php echo e($errors['return_date']); ?></span><?php endif; ?>
            </div>
            <div class="form-group">
                <label for="pickup_location">Pickup Location</label>
                <input type="text" id="pickup_location" name="pickup_location" value="<?php echo e($old['pickup_location'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="return_location">Return Location</label>
                <input type="text" id="return_location" name="return_location" value="<?php echo e($old['return_location'] ?? ''); ?>">
            </div>
        </div>
    </div>

    <div class="card-section">
        <h3>Pricing Adjustments</h3>
        <div class="form-grid">
            <div class="form-group">
                <label for="discount">Discount (<?php echo $currencySymbol; ?>)</label>
                <input type="number" id="discount" name="discount" value="<?php echo e($old['discount'] ?? '0.00'); ?>" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label for="additional_charges">Additional Charges (<?php echo $currencySymbol; ?>)</label>
                <input type="number" id="additional_charges" name="additional_charges" value="<?php echo e($old['additional_charges'] ?? '0.00'); ?>" step="0.01" min="0">
            </div>
            <div class="form-group">
                <label for="manual_adjustment">Manual Adjustment (<?php echo $currencySymbol; ?>)</label>
                <input type="number" id="manual_adjustment" name="manual_adjustment" value="<?php echo e($old['manual_adjustment'] ?? '0.00'); ?>" step="0.01">
            </div>
        </div>
    </div>

    <div class="card-section">
        <h3>Notes</h3>
        <div class="form-group">
            <textarea name="notes" rows="3"><?php echo e($old['notes'] ?? ''); ?></textarea>
        </div>
    </div>

    <?php if (!empty($errors['availability'])): ?>
        <div class="alert alert-warning"><?php echo e($errors['availability']); ?></div>
    <?php endif; ?>

    <div style="display:flex; gap:1rem; margin-top:1rem;">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="<?php echo $backUrl; ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<div id="payment-modal" class="modal-overlay" onclick="if(event.target==this) closePaymentModal()">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Record Payment</h3>
            <button type="button" class="modal-close-btn" onclick="closePaymentModal()" aria-label="Close">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="payment-overview">
            <div class="overview-item">
                <span class="overview-label">Booking Total</span>
                <span class="overview-value"><?php echo $currencySymbol . number_format($totalPrice, 2); ?></span>
            </div>
            <div class="overview-item">
                <span class="overview-label">Already Paid</span>
                <span class="overview-value" style="color:var(--success);"><?php echo $currencySymbol . number_format($totalPaid, 2); ?></span>
            </div>
            <div class="overview-item">
                <span class="overview-label">Outstanding</span>
                <span class="overview-value" style="color:<?php echo $outstanding > 0 ? 'var(--danger)' : 'var(--success)'; ?>; font-weight:700;"><?php echo $currencySymbol . number_format($outstanding, 2); ?></span>
            </div>
        </div>

        <form method="POST" action="payment.php" class="modal-form">
            <?php echo csrfField(); ?>
            <input type="hidden" name="booking_id" value="<?php echo $booking->getId(); ?>">

            <div class="form-group">
                <label for="modal-amount">Amount to Pay *</label>
                <input type="number" id="modal-amount" name="amount" step="0.01" min="0.01" max="<?php echo $outstanding; ?>" required placeholder="0.00">
                <small style="color:var(--text-muted);">Max: <?php echo $currencySymbol . number_format($outstanding, 2); ?></small>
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
                <button type="submit" class="btn btn-success">Record Payment</button>
                <button type="button" class="btn btn-secondary" onclick="closePaymentModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
class CustomDatePicker {
    constructor(container, options = {}) {
        this.container = container;
        this.hiddenInput = container.querySelector('input[type=hidden]');
        this.displayText = container.querySelector('.date-text');
        this.dropdown = container.querySelector('.calendar-dropdown');
        this.minDate = options.minDate || null;
        this.maxDate = options.maxDate || null;
        this.today = new Date();
        this.currentMonth = this.today.getMonth();
        this.currentYear = this.today.getFullYear();
        this.selectedDate = this.hiddenInput.value ? new Date(this.hiddenInput.value + 'T00:00:00') : null;
        if (this.selectedDate && !isNaN(this.selectedDate.getTime())) {
            this.currentMonth = this.selectedDate.getMonth();
            this.currentYear = this.selectedDate.getFullYear();
        }
        this.render();
    }

    render() {
        const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        const daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
        const firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();

        let html = '<div class="calendar-header">';
        html += `<select class="month-select">`;
        for (let i = 0; i < 12; i++) {
            html += `<option value="${i}" ${i === this.currentMonth ? 'selected' : ''}>${monthNames[i]}</option>`;
        }
        html += `</select>`;
        html += `<select class="year-select">`;
        const minYear = this.minDate ? this.minDate.getFullYear() : this.currentYear - 10;
        const maxYear = this.maxDate ? this.maxDate.getFullYear() : this.currentYear + 5;
        for (let y = maxYear; y >= minYear; y--) {
            html += `<option value="${y}" ${y === this.currentYear ? 'selected' : ''}>${y}</option>`;
        }
        html += `</select>`;
        html += '</div>';

        html += '<div class="calendar-grid">';
        ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].forEach(d => html += `<div class="day-name">${d}</div>`);
        for (let i = 0; i < firstDay; i++) {
            html += '<div class="day-cell empty"></div>';
        }
        for (let d = 1; d <= daysInMonth; d++) {
            const date = new Date(this.currentYear, this.currentMonth, d);
            const dateStr = date.toISOString().split('T')[0];
            let classes = 'day-cell';
            if (this.selectedDate && dateStr === this.selectedDate.toISOString().split('T')[0]) {
                classes += ' selected';
            }
            let disabled = false;
            if (this.maxDate && date > this.maxDate) disabled = true;
            else if (this.minDate && date < this.minDate) disabled = true;
            if (disabled) classes += ' empty';
            html += `<div class="${classes}" data-date="${dateStr}">${d}</div>`;
        }
        html += '</div>';

        this.dropdown.innerHTML = html;

        this.dropdown.querySelector('.month-select').addEventListener('change', (e) => {
            this.currentMonth = parseInt(e.target.value);
            this.render();
        });
        this.dropdown.querySelector('.year-select').addEventListener('change', (e) => {
            this.currentYear = parseInt(e.target.value);
            this.render();
        });
        this.dropdown.querySelectorAll('.day-cell:not(.empty)').forEach(cell => {
            cell.addEventListener('click', (e) => {
                const dateStr = cell.dataset.date;
                this.setDate(dateStr);
                this.container.classList.remove('open');
            });
        });
    }

    setDate(dateStr) {
        this.selectedDate = new Date(dateStr + 'T00:00:00');
        this.hiddenInput.value = dateStr;
        this.displayText.textContent = dateStr;
        this.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
    }

    open() {
        document.querySelectorAll('.custom-date-picker.open').forEach(p => {
            if (p !== this.container) p.classList.remove('open');
        });
        this.container.classList.add('open');
        this.render();
    }

    close() {
        this.container.classList.remove('open');
    }
}

let pickupPicker = new CustomDatePicker(document.getElementById('pickup-date-picker'), {
    minDate: new Date()
});
let returnPicker = new CustomDatePicker(document.getElementById('return-date-picker'), {
    minDate: new Date(<?php echo json_encode($old['pickup_date'] ?? date('Y-m-d')); ?>)
});

const pickupHidden = document.querySelector('#pickup-date-picker input[type=hidden]');
pickupHidden.addEventListener('change', function() {
    const newPickup = this.value;
    if (newPickup) {
        const pickupDate = new Date(newPickup + 'T00:00:00');
        returnPicker.minDate = pickupDate;
        const returnInput = document.querySelector('#return-date-picker input[type=hidden]');
        if (returnInput && returnInput.value && returnInput.value < newPickup) {
            returnInput.value = '';
            document.querySelector('#return-date-picker .date-text').textContent = 'Select date';
            returnPicker.selectedDate = null;
        }
    } else {
        returnPicker.minDate = new Date();
    }
    returnPicker.render();
});

function togglePicker(type) {
    if (type === 'pickup') {
        if (document.getElementById('pickup-date-picker').classList.contains('open')) {
            pickupPicker.close();
        } else {
            pickupPicker.open();
        }
    } else {
        if (document.getElementById('return-date-picker').classList.contains('open')) {
            returnPicker.close();
        } else {
            returnPicker.open();
        }
    }
}

document.addEventListener('click', function(event) {
    if (!event.target.closest('.custom-date-picker')) {
        document.querySelectorAll('.custom-date-picker.open').forEach(p => p.classList.remove('open'));
    }
});

function openPaymentModal() { document.getElementById('payment-modal').style.display = 'flex'; }
function closePaymentModal() { document.getElementById('payment-modal').style.display = 'none'; }
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>