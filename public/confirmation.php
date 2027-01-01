<?php
$pageTitle = 'Booking Confirmed';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/Repositories/BookingRepository.php';

use App\Repositories\BookingRepository;

$ref = trim(get('ref', ''));
$booking = null;
$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

if ($ref) {
    $bookingRepo = new BookingRepository();
    $booking = $bookingRepo->findByReference($ref);
}

require_once __DIR__ . '/partials/header.php';
?>

<style>
    /* Confirmation page background */
    .confirmation-wrapper {
        position: relative;
        min-height: 70vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background: url('<?php echo APP_URL; ?>/public/assets/images/confirmation-bg.jpg') center/cover no-repeat;
        background-color: #0f172a;
        padding: 3rem 2rem;
        overflow: hidden;
    }
    .confirmation-wrapper::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(135deg, rgba(15,23,42,0.85) 0%, rgba(30,41,59,0.75) 100%);
        z-index: 1;
    }
    .confirmation-card {
        position: relative;
        z-index: 2;
        background: var(--bg-surface);          /* uses theme variable – adapts to dark/light */
        color: var(--text-primary);
        border-radius: var(--radius-lg, 12px);
        padding: 2rem;
        max-width: 600px;
        width: 100%;
        text-align: center;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--border-light);
    }
    .confirmation-card h2 {
        font-size: 1.8rem;
        margin-top: 0;
        color: var(--text-primary);
    }
    .confirmation-card .ref-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary);
        margin: 1rem 0;
    }
    .confirmation-card p {
        color: var(--text-secondary);
    }
    .confirmation-card a.btn {
        margin-top: 1.5rem;
    }
</style>

<div class="confirmation-wrapper">
    <div class="confirmation-card">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="2" style="margin-bottom:1rem;">
            <circle cx="12" cy="12" r="10"/>
            <polyline points="16 10 11 15 8 12"/>
        </svg>
        <h2>Booking Confirmed!</h2>
        <p>Your booking reference is:</p>
        <div class="ref-number">
            <?php echo e($ref); ?>
        </div>

        <?php if ($booking): ?>
            <p><strong>Vehicle:</strong> <?php echo e($booking->getVehicleId()); // ideally fetch model, but basic ?></p>
            <p><strong>Pickup:</strong> <?php echo e(formatDate($booking->getPickupDate())); ?> – 
               <strong>Return:</strong> <?php echo e(formatDate($booking->getReturnDate())); ?></p>
            <p><strong>Total:</strong> <?php echo $currencySymbol . number_format($booking->getTotalPrice(), 2); ?></p>
        <?php endif; ?>
        <a href="index.php" class="btn btn-primary">Back to Home</a>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>