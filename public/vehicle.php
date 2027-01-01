<?php
$pageTitle = 'Vehicle Details';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../app/Services/VehicleService.php';
require_once __DIR__ . '/../app/Services/PricingService.php';
require_once __DIR__ . '/../app/Services/AvailabilityService.php';
require_once __DIR__ . '/../includes/validation.php';

use App\Services\VehicleService;
use App\Services\PricingService;
use App\Services\AvailabilityService;

$vehicleService = new VehicleService();
$pricingService = new PricingService();
$availabilityService = new AvailabilityService();

$id = (int)get('id', 0);
if ($id <= 0) { die('Invalid vehicle ID.'); }
$vehicle = $vehicleService->getVehicleById($id);
if (!$vehicle) { die('Vehicle not found.'); }

$pickupDate = get('pickup_date', '');
$returnDate = get('return_date', '');
$priceEstimate = null;
$available = null;

if ($pickupDate && $returnDate && Validator::bookingDates($pickupDate, $returnDate) === []) {
    $avail = $availabilityService->checkAvailability($id, $pickupDate, $returnDate);
    $available = $avail['available'];
    if ($available) {
        $priceEstimate = $pricingService->calculatePrice($id, $pickupDate, $returnDate);
    }
}

$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';
$categoryName = '';
if ($vehicle->getCategoryId()) {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT name FROM vehicle_categories WHERE id = :id");
    $stmt->execute(['id' => $vehicle->getCategoryId()]);
    $categoryName = $stmt->fetchColumn() ?: 'Uncategorized';
}

require_once __DIR__ . '/partials/header.php';
?>

<div class="section">
    <div class="vehicle-detail-layout">
        <div class="detail-image">
            <?php if ($vehicle->getImagePath()): ?>
                <img src="<?php echo APP_URL . '/' . ltrim($vehicle->getImagePath(), '/'); ?>" alt="<?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?>">
            <?php else: ?>
                <div class="no-image-placeholder" style="height:250px;">No Image</div>
            <?php endif; ?>
        </div>
        <div class="detail-info">
            <h1><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?></h1>
            <p class="specs-line"><?php echo $vehicle->getYear(); ?> &bull; <?php echo ucfirst($vehicle->getTransmission()); ?> &bull; <?php echo ucfirst($vehicle->getFuelType()); ?></p>
            <div class="price-large"><?php echo $currencySymbol . number_format($vehicle->getDailyPrice(), 2); ?><small>/day</small></div>

            <?php if ($pickupDate && $returnDate): ?>
                <?php if ($available): ?>
                    <div class="alert alert-success" style="margin-top:1rem;">Available for your dates</div>
                    <?php if ($priceEstimate): ?>
                        <p style="margin-top:0.5rem;">Estimated total: <strong><?php echo $currencySymbol . number_format($priceEstimate['total_price'], 2); ?></strong> for <?php echo $priceEstimate['rental_days']; ?> day(s)</p>
                    <?php endif; ?>
                    <a href="booking.php?vehicle_id=<?php echo $id; ?>&pickup_date=<?php echo urlencode($pickupDate); ?>&return_date=<?php echo urlencode($returnDate); ?>" class="btn btn-primary btn-block" style="margin-top:1.5rem;">Book Now</a>
                <?php else: ?>
                    <div class="unavailable-card">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1.5" style="margin-bottom:1rem;">
                            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <h3>This vehicle isn't available for your selected dates.</h3>
                        <p style="color:var(--text-secondary); margin:0.5rem 0 1.5rem;">
                            <strong>Pickup:</strong> <?php echo e(formatDate($pickupDate)); ?> &nbsp;|&nbsp; <strong>Return:</strong> <?php echo e(formatDate($returnDate)); ?>
                        </p>
                        <div class="unavailable-actions">
                            <a href="vehicles.php?pickup_date=<?php echo urlencode($pickupDate); ?>&return_date=<?php echo urlencode($returnDate); ?>" class="btn btn-primary">View Other Available Cars</a>
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('pickup_date').value=''; document.getElementById('return_date').value=''; document.getElementById('pickup_date').focus(); window.history.replaceState({}, '', 'vehicle.php?id=<?php echo $id; ?>');">Choose Different Dates</button>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- No dates selected: show unified date picker -->
                <p style="color:var(--text-secondary); margin-top:1rem;">Select dates to check availability and book.</p>
                <form id="date-form" action="" method="GET" style="margin-top:1rem;">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <div style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
                        <div class="datepicker-container">
                            <input type="hidden" name="pickup_date" id="pickup_date" data-pickup>
                            <input type="hidden" name="return_date" id="return_date" data-return>
                            <div class="datepicker-display">
                                <span>Select pickup</span>
                                <span class="date-arrow">→</span>
                                <span>Select return</span>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary" style="margin-top:0;">Check Availability</button>
                    </div>
                </form>
            <?php endif; ?>

            <div style="margin-top:2rem; display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;">
                <div class="card"><strong>Category:</strong> <?php echo e($categoryName); ?></div>
                <div class="card"><strong>Registration:</strong> <?php echo e($vehicle->getRegistrationNumber()); ?></div>
                <div class="card"><strong>Seats:</strong> <?php echo $vehicle->getSeats(); ?></div>
                <div class="card"><strong>Doors:</strong> <?php echo $vehicle->getDoors(); ?></div>
            </div>
            <?php if ($vehicle->getDescription()): ?>
                <p style="margin-top:1rem;"><?php echo nl2br(e($vehicle->getDescription())); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.unavailable-card {
    background: var(--bg-surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 2rem;
    text-align: center;
    margin-top: 1.5rem;
}
.unavailable-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    flex-wrap: wrap;
}
@media (max-width: 500px) {
    .unavailable-actions { flex-direction: column; }
}
</style>

<?php require_once __DIR__ . '/partials/footer.php'; ?>