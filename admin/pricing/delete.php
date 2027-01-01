<?php
/**
 * Admin Pricing — Delete Rule
 *
 * Permanently deletes a pricing rule after confirmation.
 * Requires 'settings.manage' permission.
 */

$pageTitle = 'Delete Pricing Rule';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Repositories/PricingRepository.php';

use App\Repositories\PricingRepository;

// Authentication & authorization
requireLogin();
requirePermission('settings.manage');

$pricingRepo = new PricingRepository();

// Get rule ID
$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid pricing rule ID.');
    redirect('index.php');
}

$rule = $pricingRepo->findById($id);
if (!$rule) {
    setFlash('error', 'Pricing rule not found.');
    redirect('index.php');
}

// Handle confirmed deletion (POST with CSRF)
if (isPost()) {
    csrfCheck();

    $deleted = $pricingRepo->delete($id);
    if ($deleted) {
        setFlash('success', 'Pricing rule deleted successfully.');
    } else {
        setFlash('error', 'Failed to delete the pricing rule.');
    }
    redirect('index.php');
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="confirmation-box">
    <h3>Are you sure you want to delete this pricing rule?</h3>
    
    <p>
        <strong><?php echo e($rule->getDescription() ?: 'Rule #' . $rule->getId()); ?></strong><br>
        <?php if ($rule->getVehicleId()): ?>
            Vehicle‑specific (ID <?php echo $rule->getVehicleId(); ?>)
        <?php elseif ($rule->getCategoryId()): ?>
            Category‑specific (ID <?php echo $rule->getCategoryId(); ?>)
        <?php else: ?>
            Global rule
        <?php endif; ?>
        <br>
        <?php echo e($rule->getStartDate()); ?> – <?php echo e($rule->getEndDate()); ?>
        <?php if ($rule->getDailyPriceOverride()): ?>
            | Override: <?php echo CURRENCY_SYMBOL . number_format($rule->getDailyPriceOverride(), 2); ?>
        <?php else: ?>
            | Multiplier: <?php echo $rule->getMultiplier(); ?>
        <?php endif; ?>
    </p>

    <p>This action cannot be undone. The rule will be permanently removed.</p>

    <div class="confirmation-actions">
        <form method="POST" action="">
            <?php echo csrfField(); ?>
            <button type="submit" class="btn btn-danger">Yes, Delete Rule</button>
        </form>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </div>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>