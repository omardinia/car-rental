<?php
/**
 * Admin Bookings Create
 * CustomDatePicker with solid background (uses --bg-card).
 * Currency: DH only.
 */

$pageTitle = 'Create Booking';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/currency.php';
require_once __DIR__ . '/../../app/Services/BookingService.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Services\BookingService;
use App\Services\VehicleService;
use App\Services\CustomerService;

requireLogin();
requirePermission('bookings.create');

$bookingService  = new BookingService();
$vehicleService  = new VehicleService();
$customerService = new CustomerService();

$errors = [];
$old = [];

$vehicleResult = $vehicleService->getVehicles(['status' => 'active'], 1, 100);
$vehicles = $vehicleResult['vehicles'];

$customerResult = $customerService->getCustomers(['status' => 'active'], 1, 100);
$customers = $customerResult['customers'];

if (isPost()) {
    csrfCheck();

    $data = [
        'vehicle_id'         => post('vehicle_id', ''),
        'customer_id'        => post('customer_id', ''),
        'pickup_date'        => post('pickup_date', ''),
        'return_date'        => post('return_date', ''),
        'pickup_location'    => trim(post('pickup_location', '')),
        'return_location'    => trim(post('return_location', '')),
        'discount'           => post('discount', 0),
        'additional_charges' => post('additional_charges', 0),
        'manual_adjustment'  => post('manual_adjustment', 0),
        'notes'              => trim(post('notes', '')),
    ];

    $createdBy = currentUser()['id'] ?? null;

    $result = $bookingService->createAdminBooking($data, $createdBy);

    if ($result['success']) {
        $booking = $result['booking'];
        setFlash('success', 'Booking created successfully. Reference: ' . $booking->getBookingReference());
        redirect('view.php?id=' . $booking->getId());
    } else {
        $errors = $result['errors'];
        $old = $data;
    }
} else {
    $old = [
        'discount' => 0,
        'additional_charges' => 0,
        'manual_adjustment' => 0,
    ];
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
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
    background: var(--bg-card);   /* solid admin card background */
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
</style>

<div class="page-actions">
    <h2>Create Booking</h2>
    <a href="index.php" class="btn btn-link">← Back to Bookings</a>
</div>

<form method="POST" action="" class="form-grid">
    <?php echo csrfField(); ?>

    <div class="form-group">
        <label for="customer_id">Customer *</label>
        <select id="customer_id" name="customer_id" required>
            <option value="">Select customer...</option>
            <?php foreach ($customers as $c): ?>
                <option value="<?php echo $c->getId(); ?>" <?php echo (isset($old['customer_id']) && $old['customer_id'] == $c->getId()) ? 'selected' : ''; ?>>
                    <?php echo e($c->getFirstName() . ' ' . $c->getLastName() . ' (' . $c->getEmail() . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['customer_id'])): ?><span class="error"><?php echo e($errors['customer_id']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="vehicle_id">Vehicle *</label>
        <select id="vehicle_id" name="vehicle_id" required>
            <option value="">Select vehicle...</option>
            <?php foreach ($vehicles as $v): ?>
                <option value="<?php echo $v->getId(); ?>" <?php echo (isset($old['vehicle_id']) && $old['vehicle_id'] == $v->getId()) ? 'selected' : ''; ?>>
                    <?php echo e($v->getBrand() . ' ' . $v->getModel() . ' (' . $v->getRegistrationNumber() . ') - ' . formatCurrency($v->getDailyPrice()) . '/day'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['vehicle_id'])): ?><span class="error"><?php echo e($errors['vehicle_id']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Pickup Date *</label>
        <div class="custom-date-picker" id="pickup-date-picker">
            <div class="date-display" onclick="togglePicker('pickup')">
                <span class="date-text"><?php echo e($old['pickup_date'] ?? 'Select date'); ?></span>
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
                <span class="date-text"><?php echo e($old['return_date'] ?? 'Select date'); ?></span>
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

    <div class="form-group">
        <label for="discount">Discount (DH)</label>
        <input type="number" id="discount" name="discount" value="<?php echo e($old['discount'] ?? '0.00'); ?>" step="0.01" min="0">
    </div>
    <div class="form-group">
        <label for="additional_charges">Additional Charges (DH)</label>
        <input type="number" id="additional_charges" name="additional_charges" value="<?php echo e($old['additional_charges'] ?? '0.00'); ?>" step="0.01" min="0">
    </div>
    <div class="form-group">
        <label for="manual_adjustment">Manual Adjustment (DH)</label>
        <input type="number" id="manual_adjustment" name="manual_adjustment" value="<?php echo e($old['manual_adjustment'] ?? '0.00'); ?>" step="0.01">
        <small>Use +/- for adjustments</small>
    </div>

    <div class="form-group full-width">
        <label for="notes">Notes</label>
        <textarea id="notes" name="notes" rows="3"><?php echo e($old['notes'] ?? ''); ?></textarea>
    </div>

    <?php if (!empty($errors) && isset($errors['availability'])): ?>
        <div class="alert alert-warning"><?php echo e($errors['availability']); ?></div>
    <?php endif; ?>

    <div class="form-group full-width">
        <button type="submit" class="btn btn-primary">Create Booking</button>
    </div>
</form>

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
    minDate: new Date()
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
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>