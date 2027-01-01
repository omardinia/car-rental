<?php
$pageTitle = 'Our Vehicles';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/currency.php';
require_once __DIR__ . '/../app/Services/VehicleService.php';
require_once __DIR__ . '/../app/Services/AvailabilityService.php';
require_once __DIR__ . '/../includes/validation.php';

use App\Services\VehicleService;
use App\Services\AvailabilityService;

$vehicleService = new VehicleService();
$availabilityService = new AvailabilityService();

$pickupDate = get('pickup_date', '');
$returnDate = get('return_date', '');
$categoryId = get('category_id', '');
$search     = get('search', '');
$page       = max(1, (int)get('page', 1));
$perPage    = 12;

$validDates = false;
if ($pickupDate && $returnDate && Validator::bookingDates($pickupDate, $returnDate) === []) {
    $validDates = true;
}

$filters = [];
if ($categoryId) $filters['category_id'] = (int)$categoryId;
if ($search) $filters['search'] = $search;

$result = $vehicleService->getVehicles($filters, $page, $perPage, 'id', 'asc');
$allVehicles = $result['vehicles'];
$total = $result['total'];
$totalPages = ceil($total / $perPage);

// Keep only active and maintenance vehicles
$vehicles = [];
foreach ($allVehicles as $v) {
    if ($v->getStatus() !== 'inactive') {
        $vehicles[] = $v;
    }
}

// Build availability map for each vehicle
$availabilityMap = [];
foreach ($vehicles as $v) {
    $vid = $v->getId();
    $availabilityMap[$vid] = [
        'available' => true,
        'reason'    => null,
        'customer_name' => null,
        'booking_ref'   => null,
    ];

    if ($v->getStatus() === 'maintenance') {
        $availabilityMap[$vid]['available'] = false;
        $availabilityMap[$vid]['reason'] = 'Maintenance';
        continue;
    }

    // Check active/overdue bookings regardless of dates
    $pdo = Database::getConnection();
    $activeStatusIds = $pdo->query("SELECT id FROM booking_statuses WHERE name IN ('active','overdue')")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($activeStatusIds)) {
        $placeholders = implode(',', array_fill(0, count($activeStatusIds), '?'));
        $stmt = $pdo->prepare("SELECT b.booking_reference, c.first_name, c.last_name FROM bookings b JOIN customers c ON b.customer_id = c.id WHERE b.vehicle_id = ? AND b.booking_status_id IN ($placeholders) LIMIT 1");
        $stmt->execute(array_merge([$vid], $activeStatusIds));
        $activeBooking = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($activeBooking) {
            $availabilityMap[$vid]['available'] = false;
            $availabilityMap[$vid]['reason'] = 'Currently Rented';
            $availabilityMap[$vid]['customer_name'] = $activeBooking['first_name'] . ' ' . $activeBooking['last_name'];
            $availabilityMap[$vid]['booking_ref'] = $activeBooking['booking_reference'];
        }
    }

    // If dates selected, run full availability check
    if ($validDates && $availabilityMap[$vid]['available']) {
        $check = $availabilityService->checkAvailability($vid, $pickupDate, $returnDate);
        if (!$check['available']) {
            $availabilityMap[$vid]['available'] = false;
            $availabilityMap[$vid]['reason'] = 'Unavailable for selected dates';
        }
    }
}

$pdo = Database::getConnection();
$catStmt = $pdo->query("SELECT id, name FROM vehicle_categories ORDER BY name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/partials/header.php';
?>

<section class="section">
    <h2>Our Vehicles</h2>

    <form id="vehicleSearchForm" method="GET" action="" class="filter-bar">
        <div class="datepicker-container">
            <input type="hidden" name="pickup_date" data-pickup value="<?php echo e($pickupDate); ?>">
            <input type="hidden" name="return_date" data-return value="<?php echo e($returnDate); ?>">
            <div class="datepicker-display">
                <?php if ($pickupDate && $returnDate): ?>
                    <span><?php echo e(formatDate($pickupDate, 'M d, Y')); ?></span>
                    <span class="date-arrow">→</span>
                    <span><?php echo e(formatDate($returnDate, 'M d, Y')); ?></span>
                <?php else: ?>
                    <span>Select pickup</span>
                    <span class="date-arrow">→</span>
                    <span>Select return</span>
                <?php endif; ?>
            </div>
        </div>
        <select name="category_id">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId == $cat['id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Search..." autocomplete="off">
        <input type="hidden" name="page" value="1">
        <button type="submit" class="btn btn-primary">Search</button>
        <button type="button" class="btn btn-secondary" id="clearFiltersBtn">Clear Filters</button>
    </form>

    <?php if ($validDates): ?>
        <div style="margin-bottom:1.5rem; padding:0.75rem 1rem; background:var(--bg-surface); border:1px solid var(--border); border-radius:var(--radius-md);">
            <span style="font-weight:600; color:var(--text-primary);">Available vehicles for <?php echo e(formatDate($pickupDate)); ?> → <?php echo e(formatDate($returnDate)); ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($vehicles)): ?>
        <div class="empty-state">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1.5" style="margin-bottom:1rem;">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <p>No vehicles found. Try changing your dates or filters.</p>
        </div>
    <?php else: ?>
        <div class="vehicle-grid">
            <?php foreach ($vehicles as $vehicle):
                $vid = $vehicle->getId();
                $av = $availabilityMap[$vid];
                $isAvailable = $av['available'];
            ?>
                <div class="vehicle-card <?php echo !$isAvailable ? 'vehicle-unavailable' : ''; ?>">
                    <?php if ($vehicle->getImagePath()): ?>
                        <img src="<?php echo APP_URL . '/' . ltrim($vehicle->getImagePath(), '/'); ?>" alt="<?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?>">
                    <?php else: ?>
                        <div class="no-image-placeholder">No Image</div>
                    <?php endif; ?>
                    <div class="card-body">
                        <h3><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?></h3>
                        <div class="specs"><?php echo $vehicle->getYear(); ?> &bull; <?php echo ucfirst($vehicle->getTransmission()); ?> &bull; <?php echo ucfirst($vehicle->getFuelType()); ?></div>
                        <div class="price"><?php echo formatCurrency($vehicle->getDailyPrice()); ?>/day</div>

                        <?php if ($isAvailable): ?>
                            <a href="vehicle.php?id=<?php echo $vehicle->getId(); ?>&pickup_date=<?php echo urlencode($pickupDate); ?>&return_date=<?php echo urlencode($returnDate); ?>" class="btn btn-primary btn-block">View Details</a>
                        <?php else: ?>
                            <span class="unavailable-badge"><?php echo e($av['reason']); ?></span>
                            <button class="btn btn-primary btn-block" disabled>Not Available</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php $baseParams = $_GET; unset($baseParams['page']); ?>
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $page-1])); ?>" class="btn btn-sm">&laquo;</a>
                <?php endif; ?>
                <?php for ($i=1; $i<=$totalPages; $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $i])); ?>" class="btn btn-sm <?php echo $i===$page?'btn-primary':''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $page+1])); ?>" class="btn btn-sm">&raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<style>
    .vehicle-unavailable {
        opacity: 0.7;
        border-color: var(--text-muted);
    }
    .unavailable-badge {
        display: inline-block;
        padding: 0.3rem 0.6rem;
        background: var(--bg-surface);
        color: var(--text-muted);
        border-radius: var(--radius-sm);
        font-size: 0.85rem;
        margin: 0.5rem 0;
    }
    .vehicle-card button:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }
</style>

<script>
document.getElementById('clearFiltersBtn').addEventListener('click', function() {
    const form = document.getElementById('vehicleSearchForm');
    form.reset();
    form.querySelector('input[name="pickup_date"]').value = '';
    form.querySelector('input[name="return_date"]').value = '';
    form.submit();
});
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>