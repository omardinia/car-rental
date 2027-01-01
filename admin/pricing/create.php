<?php
/**
 * Admin Pricing — Create Rule
 *
 * Allows adding a new pricing rule.
 * Requires 'settings.manage' permission.
 */

$pageTitle = 'Add Pricing Rule';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../app/Repositories/PricingRepository.php';
require_once __DIR__ . '/../../app/Models/Pricing.php';

use App\Repositories\PricingRepository;
use App\Models\Pricing;

// Authentication & authorization
requireLogin();
requirePermission('settings.manage');

$pricingRepo = new PricingRepository();
$pdo = Database::getConnection();

// Fetch active vehicles and categories for dropdowns
$vehicleStmt = $pdo->query("SELECT id, CONCAT(brand,' ',model,' (',registration_number,')') AS display FROM vehicles WHERE status = 'active' ORDER BY brand, model");
$vehicles = $vehicleStmt->fetchAll(PDO::FETCH_ASSOC);

$catStmt = $pdo->query("SELECT id, name FROM vehicle_categories ORDER BY name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$old = [];

if (isPost()) {
    csrfCheck();

    // Gather and trim inputs
    $vehicleId   = trim(post('vehicle_id', ''));
    $categoryId  = trim(post('category_id', ''));
    $startDate   = trim(post('start_date', ''));
    $endDate     = trim(post('end_date', ''));
    $override    = trim(post('daily_price_override', ''));
    $multiplier  = trim(post('multiplier', '1.00'));
    $description = trim(post('description', ''));

    // Basic presence checks
    if ($startDate === '') $errors['start_date'] = 'Start date is required.';
    if ($endDate === '')   $errors['end_date']   = 'End date is required.';

    // Validate date format and order
    if (empty($errors['start_date']) && empty($errors['end_date'])) {
        $dateErr = Validator::bookingDates($startDate, $endDate);
        if (!empty($dateErr)) {
            $errors = array_merge($errors, $dateErr);
        }
    }

    // Validate multiplier
    if ($multiplier !== '' && (!is_numeric($multiplier) || $multiplier < 0)) {
        $errors['multiplier'] = 'Multiplier must be a non‑negative number.';
    }

    // Validate override price
    if ($override !== '') {
        if (!is_numeric($override) || $override < 0) {
            $errors['daily_price_override'] = 'Override price must be a non‑negative number.';
        }
    }

    // Vehicle ID / Category ID: both can be empty (global rule), but if both are set it's fine
    // No strict validation needed.

    // If no errors so far, check for overlapping rules of the same specificity
    if (empty($errors)) {
        // Determine the specificity level: vehicle > category > global
        $vehicleIdVal  = ($vehicleId !== '') ? (int)$vehicleId : null;
        $categoryIdVal = ($categoryId !== '') ? (int)$categoryId : null;

        // Build a query to find conflicting rules
        // Overlap condition: existing.start_date < new.end_date AND existing.end_date > new.start_date
        // And same vehicle_id if vehicle-specific, same category_id if category-specific, else global.
        $conflictWhere = '';
        $params = ['start' => $startDate, 'end' => $endDate];

        if ($vehicleIdVal !== null) {
            $conflictWhere = "AND p.vehicle_id = :vid";
            $params['vid'] = $vehicleIdVal;
        } elseif ($categoryIdVal !== null) {
            $conflictWhere = "AND p.category_id = :cid AND p.vehicle_id IS NULL";
            $params['cid'] = $categoryIdVal;
        } else {
            $conflictWhere = "AND p.vehicle_id IS NULL AND p.category_id IS NULL";
        }

        $checkSql = "SELECT COUNT(*) FROM pricing p
                     WHERE p.start_date < :end AND p.end_date > :start
                     $conflictWhere";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute($params);
        if ($checkStmt->fetchColumn() > 0) {
            $errors['date_range'] = 'A pricing rule of the same type already exists for this period.';
        }
    }

    // If still no errors, create the rule
    if (empty($errors)) {
        $multiplierVal = ($multiplier !== '') ? (float)$multiplier : 1.0;
        $overrideVal   = ($override !== '') ? (float)$override : null;

        $pricing = new Pricing(
            vehicleId:          ($vehicleId !== '') ? (int)$vehicleId : null,
            categoryId:         ($categoryId !== '') ? (int)$categoryId : null,
            startDate:          $startDate,
            endDate:            $endDate,
            dailyPriceOverride: $overrideVal,
            multiplier:         $multiplierVal,
            description:        $description ?: null
        );

        try {
            $newId = $pricingRepo->create($pricing);
            setFlash('success', 'Pricing rule created successfully.');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $errors['general'] = 'A database error occurred (possible duplicate rule).';
            } else {
                throw $e;
            }
        }
    }

    // Repopulate old values on failure
    $old = [
        'vehicle_id'           => $vehicleId,
        'category_id'          => $categoryId,
        'start_date'           => $startDate,
        'end_date'             => $endDate,
        'daily_price_override' => $override,
        'multiplier'           => $multiplier,
        'description'          => $description,
    ];
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="page-actions">
    <h2>Add Pricing Rule</h2>
    <a href="index.php" class="btn btn-link">← Back to Pricing</a>
</div>

<form method="POST" action="" class="form-grid">
    <?php echo csrfField(); ?>

    <div class="form-group">
        <label for="vehicle_id">Vehicle (leave empty for category/global rule)</label>
        <select id="vehicle_id" name="vehicle_id">
            <option value="">— None —</option>
            <?php foreach ($vehicles as $v): ?>
                <option value="<?php echo $v['id']; ?>" <?php echo (isset($old['vehicle_id']) && $old['vehicle_id'] == $v['id']) ? 'selected' : ''; ?>><?php echo e($v['display']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="category_id">Category (leave empty if vehicle rule or global)</label>
        <select id="category_id" name="category_id">
            <option value="">— None —</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo (isset($old['category_id']) && $old['category_id'] == $cat['id']) ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="start_date">Start Date *</label>
        <input type="date" id="start_date" name="start_date" value="<?php echo e($old['start_date'] ?? ''); ?>" required>
        <?php if (isset($errors['start_date'])): ?><span class="error"><?php echo e($errors['start_date']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="end_date">End Date *</label>
        <input type="date" id="end_date" name="end_date" value="<?php echo e($old['end_date'] ?? ''); ?>" required>
        <?php if (isset($errors['end_date'])): ?><span class="error"><?php echo e($errors['end_date']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="multiplier">Multiplier (e.g., 1.10 for 10% increase)</label>
        <input type="number" id="multiplier" name="multiplier" value="<?php echo e($old['multiplier'] ?? '1.00'); ?>" step="0.01" min="0">
        <?php if (isset($errors['multiplier'])): ?><span class="error"><?php echo e($errors['multiplier']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="daily_price_override">Override Daily Price (leave blank to use multiplier)</label>
        <input type="number" id="daily_price_override" name="daily_price_override" value="<?php echo e($old['daily_price_override'] ?? ''); ?>" step="0.01" min="0">
        <?php if (isset($errors['daily_price_override'])): ?><span class="error"><?php echo e($errors['daily_price_override']); ?></span><?php endif; ?>
    </div>

    <div class="form-group full-width">
        <label for="description">Description</label>
        <input type="text" id="description" name="description" value="<?php echo e($old['description'] ?? ''); ?>">
    </div>

    <?php if (isset($errors['date_range'])): ?>
        <div class="alert alert-warning"><?php echo e($errors['date_range']); ?></div>
    <?php endif; ?>

    <div class="form-group full-width">
        <button type="submit" class="btn btn-primary">Create Rule</button>
    </div>
</form>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>