<?php
$pageTitle = 'Home';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/currency.php';
require_once __DIR__ . '/../app/Services/VehicleService.php';
require_once __DIR__ . '/../app/Services/AvailabilityService.php';

use App\Services\VehicleService;
use App\Services\AvailabilityService;

$vehicleService = new VehicleService();
$availabilityService = new AvailabilityService();

// Fetch all vehicles (active and maintenance); inactive will be excluded later
$featuredResult = $vehicleService->getVehicles([], 1, 100, 'id', 'asc');
$allVehicles = $featuredResult['vehicles'];

$pdo = Database::getConnection();
$featuredVehicles = [];

// Active/overdue status IDs
$activeStatusIds = $pdo->query("SELECT id FROM booking_statuses WHERE name IN ('active','overdue')")->fetchAll(PDO::FETCH_COLUMN);
$activePlaceholders = implode(',', array_fill(0, count($activeStatusIds), '?'));

foreach ($allVehicles as $v) {
    if ($v->getStatus() === 'inactive') continue;

    $vid = $v->getId();
    $isAvailable = true;
    $reason = null;

    if ($v->getStatus() === 'maintenance') {
        $isAvailable = false;
        $reason = 'Maintenance';
    } elseif (!empty($activeStatusIds)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE vehicle_id = ? AND booking_status_id IN ($activePlaceholders)");
        $stmt->execute(array_merge([$vid], $activeStatusIds));
        if ($stmt->fetchColumn() > 0) {
            $isAvailable = false;
            $reason = 'Currently Rented';
        }
    }

    $featuredVehicles[] = [
        'vehicle'   => $v,
        'available' => $isAvailable,
        'reason'    => $reason,
    ];

    if (count($featuredVehicles) >= 3) break;
}

require_once __DIR__ . '/partials/header.php';
?>

<style>
    /* Hero background image + dark overlay */
    .hero {
        position: relative;
        background: url('<?php echo APP_URL; ?>/public/assets/images/hero-bg.jpg') center/cover no-repeat;
        background-color: #0f172a;
        color: #fff;
        text-align: center;
        padding: 6rem 2rem 4rem;
        overflow: hidden;
    }
    .hero::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: linear-gradient(135deg, rgba(15,23,42,0.85) 0%, rgba(30,41,59,0.75) 100%);
        z-index: 1;
    }
    .hero > * {
        position: relative;
        z-index: 2;
    }
    .hero h1 {
        font-size: 2.8rem;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 1rem;
    }
    .hero p {
        font-size: 1.15rem;
        color: #cbd5e1;
        margin-bottom: 2rem;
    }
    .hero-actions {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 1.5rem;
    }
    .btn-cta {
        display: inline-block;
        padding: 0.75rem 2.5rem;
        background: var(--primary, #14b8a6);
        color: #fff;
        border-radius: var(--radius-md, 8px);
        font-weight: 600;
        text-decoration: none;
        transition: background 0.15s;
    }
    .btn-cta:hover {
        background: var(--primary-hover, #0d9488);
    }
    .quick-search-form {
        display: flex;
        align-items: center;
        gap: 1rem;
        background: rgba(255,255,255,0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.2);
        border-radius: var(--radius-lg, 12px);
        padding: 0.8rem 1.2rem;
    }
    .datepicker-display span {
        color: #fff;
    }
    .date-arrow {
        margin: 0 0.5rem;
        color: #94a3b8;
    }
    /* Preserve existing hero responsiveness */
    @media (max-width: 600px) {
        .hero h1 { font-size: 2rem; }
        .quick-search-form { flex-direction: column; }
    }

    /* Availability badge for featured vehicles */
    .unavailable-badge {
        display: inline-block;
        padding: 0.3rem 0.6rem;
        background: var(--bg-surface);
        color: var(--text-muted);
        border-radius: var(--radius-sm);
        font-size: 0.85rem;
        margin: 0.5rem 0;
    }
    .vehicle-card.unavailable {
        opacity: 0.75;
    }
    .vehicle-card.unavailable .btn {
        cursor: not-allowed;
        opacity: 0.6;
    }
</style>

<section class="hero">
    <h1>Rent the right car.<br>Drive with confidence.</h1>
    <p>Choose from our premium fleet for your next journey.</p>
    <div class="hero-actions">
        <a href="vehicles.php" class="btn-cta">Browse Vehicles</a>
        <div class="quick-search">
            <form action="vehicles.php" method="GET" class="quick-search-form">
                <div class="datepicker-container">
                    <input type="hidden" name="pickup_date" data-pickup>
                    <input type="hidden" name="return_date" data-return>
                    <div class="datepicker-display">
                        <span>Select pickup</span>
                        <span class="date-arrow">→</span>
                        <span>Select return</span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Search Cars</button>
            </form>
        </div>
    </div>
</section>

<section class="section">
    <h2>Featured Vehicles</h2>
    <?php if (empty($featuredVehicles)): ?>
        <p style="color: var(--text-secondary);">No vehicles available at the moment.</p>
    <?php else: ?>
        <div class="vehicle-grid">
            <?php foreach ($featuredVehicles as $item): 
                $vehicle = $item['vehicle'];
                $isAvailable = $item['available'];
                $reason = $item['reason'];
            ?>
                <div class="vehicle-card <?php echo !$isAvailable ? 'unavailable' : ''; ?>">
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
                            <a href="vehicle.php?id=<?php echo $vehicle->getId(); ?>" class="btn btn-primary btn-block">View Details</a>
                        <?php else: ?>
                            <span class="unavailable-badge"><?php echo e($reason ?: 'Not Available'); ?></span>
                            <button class="btn btn-primary btn-block" disabled>Not Available</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>