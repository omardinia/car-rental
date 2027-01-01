<?php
$pageTitle = 'Book Your Car';

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../app/Services/VehicleService.php';
require_once __DIR__ . '/../app/Services/CustomerService.php';
require_once __DIR__ . '/../app/Services/BookingService.php';
require_once __DIR__ . '/../app/Services/AvailabilityService.php';
require_once __DIR__ . '/../app/Services/PricingService.php';
require_once __DIR__ . '/../includes/validation.php';

use App\Services\VehicleService;
use App\Services\CustomerService;
use App\Services\BookingService;
use App\Services\AvailabilityService;
use App\Services\PricingService;

$vehicleService      = new VehicleService();
$customerService     = new CustomerService();
$bookingService      = new BookingService();
$availabilityService = new AvailabilityService();
$pricingService      = new PricingService();

$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

$vehicleId  = (int)get('vehicle_id', 0);
$pickupDate = get('pickup_date', '');
$returnDate = get('return_date', '');

$errors        = [];
$vehicle       = null;
$priceEstimate = null;
$available     = false;

// Validate vehicle and dates
if ($vehicleId <= 0 || $pickupDate === '' || $returnDate === '') {
    $errors[] = 'Please select a vehicle and dates.';
} else {
    $vehicle = $vehicleService->getVehicleById($vehicleId);
    if (!$vehicle) {
        $errors[] = 'Vehicle not found.';
    } else {
        $dateErrors = Validator::bookingDates($pickupDate, $returnDate);
        if (!empty($dateErrors)) {
            $errors = array_merge($errors, $dateErrors);
        } else {
            $avail = $availabilityService->checkAvailability($vehicleId, $pickupDate, $returnDate);
            $available = $avail['available'];
            if (!$available) {
                $errors[] = 'Vehicle is not available for the selected dates.';
            }
            $priceEstimate = $pricingService->calculatePrice($vehicleId, $pickupDate, $returnDate);
        }
    }
}

$formErrors = [];
$formData   = [];

if (isPost() && $vehicle && $available && empty($errors)) {
    csrfCheck();

    // Collect customer data
    $customerData = [
        'first_name'             => trim(post('first_name', '')),
        'last_name'              => trim(post('last_name', '')),
        'email'                  => trim(post('email', '')),
        'phone'                  => trim(post('phone', '')),
        'address'                => trim(post('city', '')),      // city stored in address field
        'date_of_birth'          => trim(post('date_of_birth', '')),
        'driving_license_number' => trim(post('driving_license_number', '')),
        'driving_license_expiry' => trim(post('driving_license_expiry', '')),
    ];

    // --- Server‑side validation -------------------------------------------
    $serverErrors = [];

    // Required fields
    if ($customerData['first_name'] === '') {
        $serverErrors['first_name'] = 'First name is required.';
    }
    if ($customerData['last_name'] === '') {
        $serverErrors['last_name'] = 'Last name is required.';
    }
    if ($customerData['email'] === '') {
        $serverErrors['email'] = 'Email is required.';
    } elseif (!filter_var($customerData['email'], FILTER_VALIDATE_EMAIL)) {
        $serverErrors['email'] = 'Please enter a valid email address.';
    }
    if ($customerData['phone'] === '') {
        $serverErrors['phone'] = 'Phone number is required.';
    } else {
        $phoneErr = Validator::phone($customerData['phone'], 'Phone');
        if ($phoneErr) {
            $serverErrors['phone'] = $phoneErr;
        }
    }
    if ($customerData['date_of_birth'] === '') {
        $serverErrors['date_of_birth'] = 'Date of birth is required.';
    } else {
        $dob = DateTime::createFromFormat('Y-m-d', $customerData['date_of_birth']);
        if (!$dob || $dob->format('Y-m-d') !== $customerData['date_of_birth']) {
            $serverErrors['date_of_birth'] = 'Invalid date format.';
        } else {
            $today = new DateTime();
            $age = $dob->diff($today)->y;
            if ($dob->format('md') > $today->format('md')) {
                $age--;
            }
            if ($age < 18) {
                $serverErrors['date_of_birth'] = 'You must be at least 18 years old to book.';
            }
        }
    }
    // License number now required
    if ($customerData['driving_license_number'] === '') {
        $serverErrors['driving_license_number'] = 'Driver\'s license number is required.';
    }
    // License expiry required and must be in the future
    if ($customerData['driving_license_expiry'] === '') {
        $serverErrors['driving_license_expiry'] = 'License expiry date is required.';
    } else {
        $expiry = DateTime::createFromFormat('Y-m-d', $customerData['driving_license_expiry']);
        if (!$expiry || $expiry->format('Y-m-d') !== $customerData['driving_license_expiry']) {
            $serverErrors['driving_license_expiry'] = 'Invalid date format.';
        } else {
            $today = new DateTime();
            if ($expiry < $today) {
                $serverErrors['driving_license_expiry'] = 'Your driving license has expired.';
            }
        }
    }
    if ($customerData['address'] === '') {   // city
        $serverErrors['city'] = 'City is required.';
    }

    if (!empty($serverErrors)) {
        $formErrors = $serverErrors;
        $formData   = $customerData;
    } else {
        // Create customer via service
        $custResult = $customerService->createCustomer($customerData);
        if (!$custResult['success']) {
            $formErrors = $custResult['errors'];
            $formData   = $customerData;
        } else {
            $customerId = $custResult['customer']->getId();
            $bookingData = [
                'vehicle_id'         => $vehicleId,
                'customer_id'        => $customerId,
                'pickup_date'        => $pickupDate,
                'return_date'        => $returnDate,
                'pickup_location'    => trim(post('pickup_location', '')),
                'return_location'    => trim(post('return_location', '')),
                'discount'           => (float)post('discount', 0),
                'additional_charges' => (float)post('additional_charges', 0),
                'manual_adjustment'  => 0,
                'notes'              => trim(post('notes', '')),
            ];

            $bookingResult = $bookingService->createPublicBooking($bookingData);
            if ($bookingResult['success']) {
                $confirmationUrl = APP_URL . '/public/confirmation.php?ref=' . urlencode($bookingResult['booking']->getBookingReference());
                redirect($confirmationUrl);
            } else {
                $formErrors = $bookingResult['errors'];
                $formData   = $customerData;
            }
        }
    }
}

// Generate CSRF token for the form
$csrfToken = csrfGenerate();

require_once __DIR__ . '/partials/header.php';
?>

<style>
/* Custom date picker – uses theme variables so it works in light & dark mode */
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
    background: var(--bg-surface);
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
    background: var(--bg-elevated);   /* solid card – matches theme */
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
.input-error {
    border-color: var(--danger) !important;
}
.error {
    color: var(--danger);
    font-size: 0.8rem;
    margin-top: 0.25rem;
    display: block;
}
</style>

<div class="section" style="max-width:1000px;">
    <h2>Complete Your Booking</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
    <?php elseif (!empty($formErrors)): ?>
        <div class="alert alert-error">Please fix the errors below.</div>
    <?php endif; ?>

    <?php if ($vehicle && $available): ?>
        <div class="booking-layout">
            <div class="booking-form">
                <div class="vehicle-summary">
                    <?php if ($vehicle->getImagePath()): ?>
                        <img src="<?php echo APP_URL . '/' . ltrim($vehicle->getImagePath(), '/'); ?>" alt="<?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?>">
                    <?php else: ?>
                        <div class="no-image-summary">No Image</div>
                    <?php endif; ?>
                    <div>
                        <strong><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?></strong>
                        <p><?php echo e(formatDate($pickupDate)); ?> – <?php echo e(formatDate($returnDate)); ?> (<?php echo $priceEstimate['rental_days'] ?? 0; ?> days)</p>
                    </div>
                </div>

                <div class="card">
                    <h3>Your Details</h3>
                    <form id="bookingForm" method="POST" action="">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo e($csrfToken); ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="first_name">First Name *</label>
                                <input type="text" id="first_name" name="first_name" value="<?php echo e($formData['first_name'] ?? ''); ?>" required>
                                <span class="error" id="err_first_name"><?php echo isset($formErrors['first_name']) ? e($formErrors['first_name']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label for="last_name">Last Name *</label>
                                <input type="text" id="last_name" name="last_name" value="<?php echo e($formData['last_name'] ?? ''); ?>" required>
                                <span class="error" id="err_last_name"><?php echo isset($formErrors['last_name']) ? e($formErrors['last_name']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" value="<?php echo e($formData['email'] ?? ''); ?>" required>
                                <span class="error" id="err_email"><?php echo isset($formErrors['email']) ? e($formErrors['email']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label for="phone">Phone *</label>
                                <input type="text" id="phone" name="phone" value="<?php echo e($formData['phone'] ?? ''); ?>" required>
                                <span class="error" id="err_phone"><?php echo isset($formErrors['phone']) ? e($formErrors['phone']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label for="city">City *</label>
                                <input type="text" id="city" name="city" value="<?php echo e($formData['address'] ?? ''); ?>" placeholder="Enter your city" required>
                                <span class="error" id="err_city"><?php echo isset($formErrors['city']) ? e($formErrors['city']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label>Date of Birth *</label>
                                <div class="custom-date-picker" id="dob-picker">
                                    <div class="date-display" onclick="togglePicker('dob')">
                                        <span class="date-text"><?php echo e($formData['date_of_birth'] ?? 'Select date'); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    </div>
                                    <div class="calendar-dropdown"></div>
                                    <input type="hidden" id="date_of_birth" name="date_of_birth" value="<?php echo e($formData['date_of_birth'] ?? ''); ?>">
                                </div>
                                <span class="error" id="err_date_of_birth"><?php echo isset($formErrors['date_of_birth']) ? e($formErrors['date_of_birth']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label for="driving_license_number">Driver's License Number *</label>
                                <input type="text" id="driving_license_number" name="driving_license_number" value="<?php echo e($formData['driving_license_number'] ?? ''); ?>" required>
                                <span class="error" id="err_driving_license_number"><?php echo isset($formErrors['driving_license_number']) ? e($formErrors['driving_license_number']) : ''; ?></span>
                            </div>
                            <div class="form-group">
                                <label>License Expiry Date *</label>
                                <div class="custom-date-picker" id="expiry-picker">
                                    <div class="date-display" onclick="togglePicker('expiry')">
                                        <span class="date-text"><?php echo e($formData['driving_license_expiry'] ?? 'Select date'); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                    </div>
                                    <div class="calendar-dropdown"></div>
                                    <input type="hidden" id="driving_license_expiry" name="driving_license_expiry" value="<?php echo e($formData['driving_license_expiry'] ?? ''); ?>">
                                </div>
                                <span class="error" id="err_driving_license_expiry"><?php echo isset($formErrors['driving_license_expiry']) ? e($formErrors['driving_license_expiry']) : ''; ?></span>
                            </div>
                            <div class="form-group full-width">
                                <label for="notes">Notes / Special Requests</label>
                                <textarea id="notes" name="notes" rows="2"><?php echo e($formData['notes'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        <button type="submit" id="confirmBookingBtn" class="btn btn-primary btn-block" style="margin-top:1rem;">
                            Confirm Booking
                        </button>
                    </form>
                </div>
            </div>

            <!-- Booking Summary Sidebar (unchanged) -->
            <div class="booking-summary">
                <div class="card">
                    <h3>Booking Summary</h3>
                    <div class="summary-item"><span>Vehicle</span><span><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?></span></div>
                    <div class="summary-item"><span>Pickup</span><span><?php echo e(formatDate($pickupDate)); ?></span></div>
                    <div class="summary-item"><span>Return</span><span><?php echo e(formatDate($returnDate)); ?></span></div>
                    <div class="summary-item"><span>Duration</span><span><?php echo $priceEstimate['rental_days'] ?? 0; ?> days</span></div>
                    <div class="summary-item"><span>Daily Rate</span><span><?php echo $currencySymbol . number_format($vehicle->getDailyPrice(), 2); ?></span></div>
                    <div class="summary-item"><span>Base Price</span><span><?php echo $currencySymbol . number_format($priceEstimate['base_price'] ?? 0, 2); ?></span></div>
                    <div class="summary-item"><span>Discount</span><span>-<?php echo $currencySymbol . number_format($priceEstimate['discount'] ?? 0, 2); ?></span></div>
                    <div class="summary-item"><span>Additional</span><span><?php echo $currencySymbol . number_format($priceEstimate['additional_charges'] ?? 0, 2); ?></span></div>
                    <div class="summary-total">Total: <?php echo $currencySymbol . number_format($priceEstimate['total_price'] ?? 0, 2); ?></div>
                </div>
            </div>
        </div>
    <?php elseif ($vehicle && !$available): ?>
        <p>This vehicle is not available for the selected period. <a href="vehicles.php">Search again</a>.</p>
    <?php endif; ?>
</div>

<script>
// Custom date picker – themed and fully functional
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
        if (this.selectedDate) {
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
        const minYear = this.minDate ? this.minDate.getFullYear() : this.currentYear - 100;
        const maxYear = this.maxDate ? this.maxDate.getFullYear() : this.currentYear + 10;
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
            if (this.maxDate && date > this.maxDate) {
                classes += ' empty';
            } else if (this.minDate && date < this.minDate) {
                classes += ' empty';
            }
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

// Initialize pickers with date constraints
let dobPicker = new CustomDatePicker(document.getElementById('dob-picker'), {
    maxDate: new Date()                // no future dates for DOB
});
let expiryPicker = new CustomDatePicker(document.getElementById('expiry-picker'), {
    minDate: new Date()                // no past dates for expiry
});

function togglePicker(type) {
    if (type === 'dob') {
        if (document.getElementById('dob-picker').classList.contains('open')) {
            dobPicker.close();
        } else {
            dobPicker.open();
        }
    } else {
        if (document.getElementById('expiry-picker').classList.contains('open')) {
            expiryPicker.close();
        } else {
            expiryPicker.open();
        }
    }
}

// Close picker when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.custom-date-picker')) {
        document.querySelectorAll('.custom-date-picker.open').forEach(p => p.classList.remove('open'));
    }
});

// Client‑side validation
const form = document.getElementById('bookingForm');
const btn  = document.getElementById('confirmBookingBtn');

function setError(fieldId, message) {
    const errSpan = document.getElementById('err_' + fieldId);
    if (errSpan) errSpan.textContent = message;
    const input = document.getElementById(fieldId);
    if (input) input.classList.add('input-error');
}
function clearError(fieldId) {
    const errSpan = document.getElementById('err_' + fieldId);
    if (errSpan) errSpan.textContent = '';
    const input = document.getElementById(fieldId);
    if (input) input.classList.remove('input-error');
}
function clearAllErrors() {
    ['first_name','last_name','email','phone','city','date_of_birth','driving_license_number','driving_license_expiry'].forEach(clearError);
}

function isEmailValid(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}
function isPhoneValid(phone) {
    const digits = phone.replace(/\D/g, '');
    return digits.length >= 7;
}
function isLicenseExpired(expiryStr) {
    if (!expiryStr) return true;
    const today = new Date();
    today.setHours(0,0,0,0);
    const expiry = new Date(expiryStr + 'T00:00:00');
    return expiry < today;
}

form.addEventListener('submit', function (e) {
    clearAllErrors();
    let valid = true;

    const firstName = document.getElementById('first_name').value.trim();
    const lastName  = document.getElementById('last_name').value.trim();
    const email     = document.getElementById('email').value.trim();
    const phone     = document.getElementById('phone').value.trim();
    const city      = document.getElementById('city').value.trim();
    const dob       = document.getElementById('date_of_birth').value;
    const license   = document.getElementById('driving_license_number').value.trim();
    const expiry    = document.getElementById('driving_license_expiry').value;

    if (!firstName) { setError('first_name', 'First name is required.'); valid = false; }
    if (!lastName)  { setError('last_name', 'Last name is required.'); valid = false; }
    if (!email)     { setError('email', 'Email is required.'); valid = false; }
    else if (!isEmailValid(email)) { setError('email', 'Invalid email format.'); valid = false; }
    if (!phone)     { setError('phone', 'Phone number is required.'); valid = false; }
    else if (!isPhoneValid(phone)) { setError('phone', 'Phone must contain at least 7 digits.'); valid = false; }
    if (!city)      { setError('city', 'City is required.'); valid = false; }
    if (!dob)       { setError('date_of_birth', 'Date of birth is required.'); valid = false; }
    if (!license)   { setError('driving_license_number', 'Driver\'s license number is required.'); valid = false; }
    if (!expiry)    { setError('driving_license_expiry', 'License expiry date is required.'); valid = false; }
    else if (isLicenseExpired(expiry)) { setError('driving_license_expiry', 'Your driving license has expired.'); valid = false; }

    if (!valid) {
        e.preventDefault();
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Processing Booking...';
});
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>