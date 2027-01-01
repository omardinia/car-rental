<?php
/**
 * Admin Customers Edit
 *
 * Edit an existing customer.
 * Requires 'customers.edit' permission.
 * Datepicker popup now solid (not transparent).
 */

$pageTitle = 'Edit Customer';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Services\CustomerService;

requireLogin();
requirePermission('customers.edit');

$customerService = new CustomerService();

$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid customer ID.');
    redirect('index.php');
}

$customer = $customerService->getCustomerById($id);
if (!$customer) {
    setFlash('error', 'Customer not found.');
    redirect('index.php');
}

$errors = [];
$old = [
    'first_name'             => $customer->getFirstName(),
    'last_name'              => $customer->getLastName(),
    'email'                  => $customer->getEmail(),
    'phone'                  => $customer->getPhone(),
    'address'                => $customer->getAddress(),
    'date_of_birth'          => $customer->getDateOfBirth(),
    'driving_license_number' => $customer->getDrivingLicenseNumber(),
    'driving_license_expiry' => $customer->getDrivingLicenseExpiry(),
    'verification_status'    => $customer->getVerificationStatus(),
];

if (isPost()) {
    csrfCheck();

    $data = [
        'first_name'             => trim(post('first_name', $customer->getFirstName())),
        'last_name'              => trim(post('last_name', $customer->getLastName())),
        'email'                  => trim(post('email', $customer->getEmail())),
        'phone'                  => trim(post('phone', $customer->getPhone())),
        'address'                => trim(post('address', $customer->getAddress())),
        'date_of_birth'          => trim(post('date_of_birth', $customer->getDateOfBirth())),
        'driving_license_number' => trim(post('driving_license_number', $customer->getDrivingLicenseNumber())),
        'driving_license_expiry' => trim(post('driving_license_expiry', $customer->getDrivingLicenseExpiry())),
        'verification_status'    => post('verification_status', $customer->getVerificationStatus()),
    ];

    $result = $customerService->updateCustomer($customer, $data);
    if ($result['success']) {
        setFlash('success', 'Customer updated successfully.');
        redirect('view.php?id=' . $customer->getId());
    } else {
        $errors = $result['errors'];
        $old = array_merge($old, $data);
    }
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
/* Ensure the datepicker popup has a solid background */
.calendar-overlay {
    display: flex;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.45);
    z-index: 10000;
    align-items: center;
    justify-content: center;
}
.calendar-popup {
    background: var(--bg-card);   /* solid card background – no transparency */
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-md);
    padding: 1.5rem;
    width: 340px;
    max-width: 95vw;
    animation: fadeIn 0.15s ease;
}
@keyframes fadeIn { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }

.calendar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}
.cal-month-label {
    font-weight: 600;
    font-size: 1.1rem;
    color: var(--text-primary);
}
.cal-nav {
    background: none;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    padding: 0.4rem;
    cursor: pointer;
    color: var(--text-secondary);
    display: flex;
    transition: background var(--transition), border-color var(--transition);
}
.cal-nav:hover {
    background: var(--surface-hover);
    border-color: var(--text-muted);
}

.cal-weekdays {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    font-size: 0.75rem;
    color: var(--text-muted);
    margin-bottom: 0.3rem;
}
.cal-days {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 2px;
}
.cal-day {
    aspect-ratio: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.1s;
    color: var(--text-primary);
}
.cal-day:hover:not(.disabled):not(.empty) {
    background: var(--surface-hover);
}
.cal-day.today {
    border: 1px solid var(--primary);
}
.cal-day.disabled {
    color: var(--text-muted);
    opacity: 0.5;
    cursor: not-allowed;
}
.cal-day.selected {
    background: var(--primary);
    color: #fff;
    font-weight: 600;
}

/* Form styles */
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}
.form-group {
    display: flex;
    flex-direction: column;
    margin-bottom: 1rem;
}
.form-group.full-width {
    grid-column: span 2;
}
.form-group label {
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: var(--text-primary);
    font-size: 0.9rem;
}
.form-group input,
.form-group select,
.form-group textarea {
    padding: 0.6rem 0.8rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    background: var(--bg-card);
    color: var(--text-primary);
    font-size: 0.9rem;
}
.error {
    color: var(--danger);
    font-size: 0.85rem;
    margin-top: 0.25rem;
}
</style>

<div class="page-actions">
    <h2>Edit Customer</h2>
    <a href="view.php?id=<?php echo $customer->getId(); ?>" class="btn btn-link">← Back to Customer</a>
</div>

<form method="POST" action="" class="form-grid">
    <?php echo csrfField(); ?>

    <div class="form-group">
        <label for="first_name">First Name *</label>
        <input type="text" id="first_name" name="first_name" value="<?php echo e($old['first_name'] ?? ''); ?>" required>
        <?php if (isset($errors['first_name'])): ?><span class="error"><?php echo e($errors['first_name']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="last_name">Last Name *</label>
        <input type="text" id="last_name" name="last_name" value="<?php echo e($old['last_name'] ?? ''); ?>" required>
        <?php if (isset($errors['last_name'])): ?><span class="error"><?php echo e($errors['last_name']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" value="<?php echo e($old['email'] ?? ''); ?>" required>
        <?php if (isset($errors['email'])): ?><span class="error"><?php echo e($errors['email']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="phone">Phone *</label>
        <input type="text" id="phone" name="phone" value="<?php echo e($old['phone'] ?? ''); ?>" required>
        <?php if (isset($errors['phone'])): ?><span class="error"><?php echo e($errors['phone']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="address">Address</label>
        <input type="text" id="address" name="address" value="<?php echo e($old['address'] ?? ''); ?>">
    </div>
    <div class="form-group">
        <label for="date_of_birth">Date of Birth *</label>
        <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo e($old['date_of_birth'] ?? ''); ?>" required>
        <?php if (isset($errors['date_of_birth'])): ?><span class="error"><?php echo e($errors['date_of_birth']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="driving_license_number">License Number</label>
        <input type="text" id="driving_license_number" name="driving_license_number" value="<?php echo e($old['driving_license_number'] ?? ''); ?>">
        <?php if (isset($errors['driving_license_number'])): ?><span class="error"><?php echo e($errors['driving_license_number']); ?></span><?php endif; ?>
    </div>
    <div class="form-group">
        <label for="driving_license_expiry">License Expiry</label>
        <input type="date" id="driving_license_expiry" name="driving_license_expiry" value="<?php echo e($old['driving_license_expiry'] ?? ''); ?>">
        <?php if (isset($errors['driving_license_expiry'])): ?><span class="error"><?php echo e($errors['driving_license_expiry']); ?></span><?php endif; ?>
    </div>
    <div class="form-group full-width">
        <button type="submit" class="btn btn-primary">Update Customer</button>
    </div>
</form>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>