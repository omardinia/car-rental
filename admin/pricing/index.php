<?php
/**
 * Admin Pricing Rules List – Auto‑apply filters + polished Search UI
 */

$pageTitle = 'Pricing';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Repositories/PricingRepository.php';
require_once __DIR__ . '/../../app/Repositories/VehicleRepository.php';

use App\Repositories\PricingRepository;
use App\Repositories\VehicleRepository;

// Authentication & authorization
requireLogin();
requirePermission('settings.manage');

$pricingRepo  = new PricingRepository();
$vehicleRepo  = new VehicleRepository();
$pdo = Database::getConnection();

// ----- Summary statistics -----
$totalRulesStmt     = $pdo->query("SELECT COUNT(*) FROM pricing");
$totalRules         = (int)$totalRulesStmt->fetchColumn();

$globalRulesStmt    = $pdo->query("SELECT COUNT(*) FROM pricing WHERE vehicle_id IS NULL AND category_id IS NULL");
$globalRules        = (int)$globalRulesStmt->fetchColumn();

$vehicleRulesStmt   = $pdo->query("SELECT COUNT(*) FROM pricing WHERE vehicle_id IS NOT NULL");
$vehicleRules       = (int)$vehicleRulesStmt->fetchColumn();

$categoryRulesStmt  = $pdo->query("SELECT COUNT(*) FROM pricing WHERE category_id IS NOT NULL AND vehicle_id IS NULL");
$categoryRules      = (int)$categoryRulesStmt->fetchColumn();

// ----- Pagination & filters -----
$page    = max(1, (int)get('page', 1));
$perPage = 10;

// Search / filter parameters
$search   = get('search', '');
$scope    = get('scope', '');
$page     = max(1, (int)get('page', 1));
$perPage  = 10;

$filters = [];
if ($search !== '') $filters['search'] = $search;

// Fetch all for manual filtering (since repository doesn't natively support scope)
$result  = $pricingRepo->getAll([], 1, 1000);
$allRules = $result['rules'];

// Vehicles & categories for display names
$vehicles = $vehicleRepo->getAll([], 1, 200);
$vehicleMap = [];
foreach ($vehicles['vehicles'] as $v) {
    $vehicleMap[$v->getId()] = $v->getBrand() . ' ' . $v->getModel() . ' (' . $v->getRegistrationNumber() . ')';
}

$catStmt = $pdo->query("SELECT id, name FROM vehicle_categories ORDER BY name");
$categories = $catStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Apply filters manually
$filtered = [];
foreach ($allRules as $rule) {
    $ruleScope = '';
    if ($rule->getVehicleId()) $ruleScope = 'vehicle';
    elseif ($rule->getCategoryId()) $ruleScope = 'category';
    else $ruleScope = 'global';

    if ($scope && $scope !== $ruleScope) continue;
    if ($search && stripos($rule->getDescription() ?? '', $search) === false) continue;
    $filtered[] = $rule;
}

$totalFiltered = count($filtered);
$totalPages = ceil($totalFiltered / $perPage);
$offset = ($page - 1) * $perPage;
$rules = array_slice($filtered, $offset, $perPage);

$currentParams = $_GET;
unset($currentParams['page'], $currentParams['sort'], $currentParams['order']);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* Pricing page specific styles – consistent with Users page */
    .pricing-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .pricing-header h2 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    .pricing-subtitle {
        color: var(--text-secondary);
        font-size: 0.95rem;
    }
    .btn-add {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.55rem 1.3rem;
        font-weight: 600;
        border-radius: var(--radius-md);
        background: var(--primary);
        color: #fff;
        border: 1px solid var(--primary);
        text-decoration: none;
        transition: background 0.15s, border-color 0.15s;
    }
    .btn-add:hover {
        background: var(--primary-hover);
        border-color: var(--primary-hover);
        color: #fff;
        text-decoration: none;
    }
    .btn-add svg {
        width: 1rem;
        height: 1rem;
        stroke: #fff;
    }

    /* Statistics cards */
    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    .stat-item {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        padding: 1rem 1.2rem;
        display: flex;
        align-items: center;
        gap: 0.8rem;
        box-shadow: var(--shadow-sm);
    }
    .stat-icon {
        width: 2rem;
        height: 2rem;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        background: var(--surface-hover);
    }
    .stat-icon svg {
        width: 1.2rem;
        height: 1.2rem;
        stroke: var(--text-secondary);
    }
    .stat-body {
        line-height: 1.2;
    }
    .stat-number {
        font-weight: 700;
        font-size: 1.3rem;
        color: var(--text-primary);
    }
    .stat-label {
        font-size: 0.8rem;
        color: var(--text-muted);
        text-transform: uppercase;
    }

    /* Toolbar */
    .toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        align-items: center;
    }
    .toolbar input, .toolbar select {
        padding: 0.5rem 0.8rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--bg-card);
        color: var(--text-primary);
        font-size: 0.9rem;
    }
    .toolbar input::placeholder { color: var(--text-muted); }

    /* ---- POLISHED SEARCH BAR ---- */
    .toolbar .search-wrapper {
        position: relative;
        flex: 1;
        min-width: 200px;
        display: flex;
        align-items: stretch;
    }
    .toolbar .search-wrapper svg {
        position: absolute;
        left: 0.7rem;
        top: 50%;
        transform: translateY(-50%);
        width: 1rem;
        height: 1rem;
        stroke: var(--text-muted);
        pointer-events: none;
        z-index: 1;
    }
    .toolbar .search-wrapper input {
        flex: 1;
        padding: 0.5rem 0.8rem 0.5rem 2.2rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md) 0 0 var(--radius-md);
        background: var(--bg-card);
        color: var(--text-primary);
        font-size: 0.9rem;
        line-height: 1.5;
        border-right: none;
        outline: none;
    }
    .toolbar .search-wrapper input:focus {
        outline: 2px solid var(--primary);
        outline-offset: 2px;
        border-color: var(--border);
        box-shadow: none;
    }
    .search-btn {
        padding: 0.5rem 1rem;
        border: 1px solid var(--border);
        border-left: none;
        border-radius: 0 var(--radius-md) var(--radius-md) 0;
        background: var(--bg-card);
        color: var(--text-primary);
        font-weight: 600;
        font-size: 0.9rem;
        line-height: 1.5;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s;
        outline: none;
    }
    .search-btn:hover {
        background: var(--surface-hover);
    }
    .search-btn:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: 2px;
    }

    /* Pricing table card */
    .pricing-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    .pricing-table {
        width: 100%;
        border-collapse: collapse;
    }
    .pricing-table th, .pricing-table td {
        padding: 0.8rem 1rem;
        text-align: left;
        border-bottom: 1px solid var(--border-light);
        font-size: 0.9rem;
    }
    .pricing-table th {
        background: var(--surface-hover);
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        font-size: 0.8rem;
    }
    .pricing-table tbody tr:last-child td { border-bottom: none; }
    .pricing-table tbody tr:hover { background: var(--surface-hover); }

    /* Scope badges */
    .scope-badge {
        display: inline-block;
        padding: 0.15rem 0.5rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid;
    }
    .scope-vehicle { background: rgba(20,184,166,0.15); color: var(--primary); border-color: var(--primary); }
    .scope-category { background: rgba(245,158,11,0.15); color: var(--warning); border-color: var(--warning); }
    .scope-global { background: rgba(100,116,139,0.15); color: var(--text-muted); border-color: var(--text-muted); }

    /* Action buttons */
    .actions svg {
        width: 1.1rem;
        height: 1.1rem;
        cursor: pointer;
        stroke: var(--text-secondary);
        transition: stroke 0.15s;
        margin-left: 0.4rem;
    }
    .actions svg:hover { stroke: var(--text-primary); }
    .actions .delete-icon:hover { stroke: var(--danger); }

    /* Pagination */
    .pagination-wrapper {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.8rem 1rem;
        border-top: 1px solid var(--border-light);
    }
    .pagination-info {
        font-size: 0.85rem;
        color: var(--text-muted);
    }

    /* Empty state */
    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        background: var(--bg-card);
        border-radius: var(--radius-lg);
        border: 1px solid var(--border);
    }
    .empty-state svg { width: 3rem; height: 3rem; stroke: var(--text-muted); margin-bottom: 1rem; }
    .empty-state p { color: var(--text-secondary); margin-bottom: 1.5rem; }
</style>

<div class="pricing-header">
    <div>
        <h2>Pricing</h2>
        <p class="pricing-subtitle">Pricing rules and seasonal pricing configuration</p>
    </div>
    <a href="create.php" class="btn-add">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
        Add New Rule
    </a>
</div>

<!-- Statistics Cards -->
<div class="stats-row">
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $totalRules; ?></div>
            <div class="stat-label">Total Rules</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><line x1="4.93" y1="4.93" x2="9.17" y2="9.17"/><line x1="14.83" y1="14.83" x2="19.07" y2="19.07"/><line x1="14.83" y1="9.17" x2="19.07" y2="4.93"/><line x1="14.83" y1="9.17" x2="18.36" y2="5.64"/><line x1="4.93" y1="19.07" x2="9.17" y2="14.83"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $globalRules; ?></div>
            <div class="stat-label">Global</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $vehicleRules; ?></div>
            <div class="stat-label">Vehicle Specific</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $categoryRules; ?></div>
            <div class="stat-label">Category Specific</div>
        </div>
    </div>
</div>

<!-- Toolbar with auto‑submit and Search button -->
<form method="GET" action="" class="toolbar" id="filter-form">
    <div class="search-wrapper">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Search rules...">
        <button type="submit" class="search-btn">Search</button>
    </div>
    <select name="scope" class="auto-submit">
        <option value="">All Scopes</option>
        <option value="vehicle" <?php echo $scope === 'vehicle' ? 'selected' : ''; ?>>Vehicle</option>
        <option value="category" <?php echo $scope === 'category' ? 'selected' : ''; ?>>Category</option>
        <option value="global" <?php echo $scope === 'global' ? 'selected' : ''; ?>>Global</option>
    </select>
    <a href="index.php" class="btn btn-link btn-sm">Clear Filters</a>
</form>

<!-- Pricing Table -->
<?php if (empty($rules)): ?>
    <div class="empty-state">
        <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
        <p>No pricing rules found. Try changing your search or filters, or create a new rule.</p>
        <a href="create.php" class="btn btn-primary">Add Rule</a>
    </div>
<?php else: ?>
    <div class="pricing-card">
        <table class="pricing-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Scope</th>
                    <th>Target</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Override Price</th>
                    <th>Multiplier</th>
                    <th>Description</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rules as $rule): 
                    if ($rule->getVehicleId()) {
                        $scopeClass = 'scope-vehicle';
                        $scopeLabel = 'Vehicle';
                        $target = $vehicleMap[$rule->getVehicleId()] ?? 'Unknown';
                    } elseif ($rule->getCategoryId()) {
                        $scopeClass = 'scope-category';
                        $scopeLabel = 'Category';
                        $target = $categories[$rule->getCategoryId()] ?? 'Unknown';
                    } else {
                        $scopeClass = 'scope-global';
                        $scopeLabel = 'Global';
                        $target = 'All Vehicles';
                    }
                ?>
                <tr>
                    <td><?php echo $rule->getId(); ?></td>
                    <td><span class="scope-badge <?php echo $scopeClass; ?>"><?php echo $scopeLabel; ?></span></td>
                    <td><?php echo e($target); ?></td>
                    <td><?php echo e($rule->getStartDate()); ?></td>
                    <td><?php echo e($rule->getEndDate()); ?></td>
                    <td>
                        <?php echo $rule->getDailyPriceOverride() !== null 
                            ? CURRENCY_SYMBOL . number_format($rule->getDailyPriceOverride(), 2) 
                            : '<span style="color:var(--text-muted)">—</span>'; ?>
                    </td>
                    <td style="font-weight:600;"><?php echo number_format($rule->getMultiplier(), 2); ?>x</td>
                    <td><?php echo e($rule->getDescription() ?: '<span style="color:var(--text-muted)">—</span>'); ?></td>
                    <td class="actions">
                        <a href="edit.php?id=<?php echo $rule->getId(); ?>" title="Edit">
                            <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <a href="delete.php?id=<?php echo $rule->getId(); ?>" title="Delete" class="delete-icon" onclick="return confirm('Delete this rule?');">
                            <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <div class="pagination-wrapper">
                <div class="pagination-info">Page <?php echo $page; ?> of <?php echo $totalPages; ?></div>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($currentParams, ['page' => $page - 1])); ?>">&laquo;</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?<?php echo http_build_query(array_merge($currentParams, ['page' => $i])); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?php echo http_build_query(array_merge($currentParams, ['page' => $page + 1])); ?>">&raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<script>
// Auto‑submit on scope change
document.querySelectorAll('#filter-form .auto-submit').forEach(el => {
    el.addEventListener('change', () => document.getElementById('filter-form').submit());
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>