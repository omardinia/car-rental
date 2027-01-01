<?php
/**
 * Admin Vehicles List – Modern UI with Absolute Image URLs
 * Fixed image display, action menu, Reactivate + Delete, confirmation modal.
 * Currency: DH only.
 */

$pageTitle = 'Vehicles';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/currency.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';

use App\Services\VehicleService;

// Authentication & authorization
requireLogin();
requirePermission('vehicles.view');

$vehicleService = new VehicleService();
$pdo = Database::getConnection();

// ----- Summary KPI Data -----
$totalFleet = (int)$pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
$totalActive = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'active'")->fetchColumn();
$totalMaintenance = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'maintenance'")->fetchColumn();

// ----- Existing filter/search/pagination logic (unchanged) -----
$search       = get('search', '');
$status       = get('status', '');
$categoryId   = get('category_id', '');
$fuelType     = get('fuel_type', '');
$transmission = get('transmission', '');
$minPrice     = get('min_price', '');
$maxPrice     = get('max_price', '');
$page         = max(1, (int)get('page', 1));
$perPage      = 12;
$sortBy       = get('sort', 'id');
$order        = get('order', 'asc');

$filters = [];
if ($search !== '') $filters['search'] = $search;
if ($status !== '') $filters['status'] = $status;
if ($categoryId !== '') $filters['category_id'] = $categoryId;
if ($fuelType !== '') $filters['fuel_type'] = $fuelType;
if ($transmission !== '') $filters['transmission'] = $transmission;
if ($minPrice !== '') $filters['min_price'] = $minPrice;
if ($maxPrice !== '') $filters['max_price'] = $maxPrice;

$result = $vehicleService->getVehicles($filters, $page, $perPage, $sortBy, $order);
$vehicles   = $result['vehicles'];
$total      = $result['total'];
$totalPages = ceil($total / $perPage);

// Categories for dropdown
$catStmt = $pdo->query("SELECT id, name FROM vehicle_categories ORDER BY name");
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
$catNames = [];
foreach ($categories as $cat) { $catNames[$cat['id']] = $cat['name']; }

/**
 * Helper to build absolute image URL from relative database path.
 */
function getVehicleImageUrl($imagePath): ?string
{
    if (!$imagePath) return null;
    return APP_URL . '/' . ltrim($imagePath, '/');
}

// ---------- Occupancy data (active / overdue / confirmed) ----------
$occupancyStmt = $pdo->query(
    "SELECT b.vehicle_id, b.booking_reference, b.pickup_date, b.return_date,
            bs.name AS booking_status_name,
            CONCAT(c.first_name,' ',c.last_name) AS customer_name
     FROM bookings b
     JOIN booking_statuses bs ON b.booking_status_id = bs.id
     JOIN customers c ON b.customer_id = c.id
     WHERE bs.name IN ('active','overdue','confirmed')
     ORDER BY FIELD(bs.name, 'active','overdue','confirmed'), b.pickup_date ASC"
);
$occupancyRows = $occupancyStmt->fetchAll(PDO::FETCH_ASSOC);

// Group by vehicle_id, pick first (highest priority)
$occupancyMap = [];
foreach ($occupancyRows as $row) {
    $vid = (int)$row['vehicle_id'];
    if (!isset($occupancyMap[$vid])) {
        $occupancyMap[$vid] = $row;
    }
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* ---------- Vehicles Redesign (Spacing Refined) ---------- */
    .vehicles-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1.5rem;
    }
    .vehicles-header-left h2 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    .vehicles-subtitle {
        color: var(--text-secondary);
        font-size: 0.95rem;
        margin-bottom: 0.75rem;
    }
    .vehicles-kpi {
        display: flex;
        gap: 0.6rem;
        flex-wrap: wrap;
    }
    .kpi-chip {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: 20px;
        padding: 0.3rem 0.9rem;
        font-size: 0.8rem;
        color: var(--text-secondary);
        white-space: nowrap;
    }
    .kpi-chip strong {
        color: var(--text-primary);
        font-size: 0.9rem;
        margin-right: 0.2rem;
    }
    .kpi-chip.active strong { color: var(--success); }
    .kpi-chip.maintenance strong { color: var(--warning); }

    .btn-add {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.55rem 1.3rem;
        font-weight: 600;
        border-radius: var(--radius-md);
        background: var(--primary);
        color: #fff;
        border: none;
        text-decoration: none;
        transition: background 0.15s, box-shadow 0.15s;
    }
    .btn-add:hover {
        background: var(--primary-hover);
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        color: #fff;
        text-decoration: none;
    }
    .btn-add svg { width: 1rem; height: 1rem; stroke: #fff; }

    .toolbar-unified {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.6rem;
        margin-bottom: 1.8rem;
        background: var(--bg-card);
        padding: 0.8rem 1rem;
        border-radius: var(--radius-md);
        border: 1px solid var(--border);
    }
    .search-box {
        flex: 1;
        min-width: 180px;
        display: flex;
        align-items: stretch;
        position: relative;
    }
    .search-box svg {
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
    .search-box input {
        flex: 1;
        padding: 0.5rem 0.8rem 0.5rem 2.2rem;
        border: 1px solid var(--border);
        border-radius: 20px 0 0 20px;
        background: var(--bg-main);
        color: var(--text-primary);
        font-size: 0.9rem;
        line-height: 1.5;
        border-right: none;
        outline: none;
    }
    .search-box input::placeholder { color: var(--text-muted); }
    .search-box input:focus {
        outline: 2px solid var(--primary);
        outline-offset: 2px;
        border-color: var(--border);
        box-shadow: none;
    }
    .search-btn {
        padding: 0.5rem 1rem;
        border: 1px solid var(--border);
        border-left: none;
        border-radius: 0 20px 20px 0;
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
    .search-btn:hover { background: var(--surface-hover); }
    .search-btn:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: 2px;
    }

    .toolbar-unified select,
    .toolbar-unified .price-input {
        padding: 0.5rem 0.8rem;
        border: 1px solid var(--border);
        border-radius: 20px;
        background: var(--bg-main);
        color: var(--text-primary);
        font-size: 0.85rem;
        height: 2.2rem;
    }
    .price-input { width: 90px; }
    .view-toggle {
        display: flex;
        gap: 0.25rem;
        margin-left: auto;
    }
    .view-toggle button {
        padding: 0.4rem 0.6rem;
        border: 1px solid var(--border);
        border-radius: 6px;
        background: var(--bg-card);
        color: var(--text-secondary);
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }
    .view-toggle button.active {
        background: var(--primary);
        border-color: var(--primary);
        color: #fff;
    }
    .view-toggle button:hover:not(.active) { background: var(--surface-hover); }

    .vehicles-data-container { position: relative; }

    .table-view { display: block; }
    .grid-view { display: none; }

    .vehicles-table-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: visible;
    }
    .vehicles-table { width: 100%; border-collapse: collapse; }
    .vehicles-table th, .vehicles-table td {
        padding: 0.8rem 1rem;
        text-align: left;
        border-bottom: 1px solid var(--border-light);
        font-size: 0.9rem;
    }
    .vehicles-table th {
        background: var(--surface-hover);
        color: var(--text-secondary);
        text-transform: uppercase;
        font-weight: 600;
        font-size: 0.8rem;
    }
    .vehicles-table tbody tr:last-child td { border-bottom: none; }
    .vehicles-table tbody tr:hover { background: var(--surface-hover); }

    .vehicle-thumb {
        width: 42px;
        height: 32px;
        border-radius: 4px;
        object-fit: cover;
    }
    .thumb-placeholder {
        width: 42px;
        height: 32px;
        background: var(--surface-hover);
        border-radius: 4px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
    }
    .status-badge {
        display: inline-block;
        padding: 0.2rem 0.6rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid;
    }
    .status-active { background: rgba(22,163,74,0.15); color: var(--success); border-color: var(--success); }
    .status-maintenance { background: rgba(245,158,11,0.15); color: var(--warning); border-color: var(--warning); }
    .status-inactive { background: rgba(239,68,68,0.15); color: var(--danger); border-color: var(--danger); }

    /* Occupancy badges */
    .occupancy-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: var(--text-secondary);
        margin-top: 0.2rem;
    }
    .occupancy-badge .dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .dot-rented { background: #ea580c; }
    .dot-reserved { background: var(--info); }
    .dot-available { background: var(--success); }
    .dot-maintenance { background: var(--warning); }
    .dot-inactive { background: var(--danger); }

    .action-menu {
        display: inline-block;
        position: relative;
    }
    .action-menu-btn {
        background: none; border: none; color: var(--text-secondary);
        font-size: 1.2rem; cursor: pointer; padding: 0.2rem 0.4rem;
    }
    .action-menu-dropdown {
        display: none;
        position: absolute;
        right: 0;
        top: 100%;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        min-width: 150px;
        box-shadow: var(--shadow-md);
        z-index: 9999;
    }
    .action-menu-dropdown a {
        display: block; padding: 0.5rem 1rem; color: var(--text-primary);
        text-decoration: none; font-size: 0.85rem; transition: background 0.15s;
    }
    .action-menu-dropdown a:hover { background: var(--surface-hover); }
    .action-menu-dropdown.show { display: block; }

    .modal-overlay {
        display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;
    }
    .modal-card {
        background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-lg);
        padding: 2rem; max-width: 450px; width: 90%; box-shadow: var(--shadow-lg);
    }
    .modal-card h3 { margin-bottom: 1rem; }
    .modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem; }

    .vehicles-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1rem;
    }
    .vehicle-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        overflow: hidden;
        transition: box-shadow 0.15s;
        display: flex;
        flex-direction: column;
    }
    .vehicle-card:hover { box-shadow: var(--shadow-md); }
    .vehicle-card-img { width: 100%; height: 160px; object-fit: cover; }
    .vehicle-card-body {
        padding: 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
        flex: 1;
    }
    .vehicle-card-title { font-size: 1.05rem; }
    .vehicle-card-specs { font-size: 0.8rem; color: var(--text-secondary); }
    .vehicle-card-price { font-weight: 700; font-size: 1.1rem; color: var(--primary); }
    .vehicle-card-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: auto;
        padding-top: 0.5rem;
    }
    .vehicle-card-actions a {
        flex: 1;
        text-align: center;
        padding: 0.4rem 0.6rem;
        font-size: 0.8rem;
    }

    .pagination-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: 0.7rem 1rem; border-top: 1px solid var(--border-light);
    }
    .pagination-info { font-size: 0.85rem; color: var(--text-muted); }

    .empty-state {
        text-align: center; padding: 3rem 2rem;
        background: var(--bg-card); border-radius: var(--radius-lg);
        border: 1px solid var(--border);
    }
    .empty-state svg { width: 3rem; height: 3rem; stroke: var(--text-muted); margin-bottom: 1rem; }
    .empty-state p { color: var(--text-secondary); margin-bottom: 1.5rem; }
</style>

<div class="vehicles-header">
    <div class="vehicles-header-left">
        <h2>Vehicles</h2>
        <p class="vehicles-subtitle">Manage, track, and update your rental fleet</p>
        <div class="vehicles-kpi">
            <div class="kpi-chip"><strong><?php echo $totalFleet; ?></strong> Total Fleet</div>
            <div class="kpi-chip active"><strong><?php echo $totalActive; ?></strong> Active</div>
            <div class="kpi-chip maintenance"><strong><?php echo $totalMaintenance; ?></strong> Maintenance</div>
        </div>
    </div>
    <a href="create.php" class="btn-add">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
        Add New Vehicle
    </a>
</div>

<form method="GET" action="" class="toolbar-unified" id="filter-form">
    <div class="search-box">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Search vehicles...">
        <button type="submit" class="search-btn">Search</button>
    </div>
    <select name="status" class="auto-submit">
        <option value="">All Status</option>
        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="maintenance" <?php echo $status === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
    </select>
    <select name="category_id" class="auto-submit">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?php echo $cat['id']; ?>" <?php echo $categoryId == $cat['id'] ? 'selected' : ''; ?>><?php echo e($cat['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="fuel_type" class="auto-submit">
        <option value="">Fuel</option>
        <?php foreach (['petrol', 'diesel', 'electric', 'hybrid'] as $ft): ?>
            <option value="<?php echo $ft; ?>" <?php echo $fuelType === $ft ? 'selected' : ''; ?>><?php echo ucfirst($ft); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="transmission" class="auto-submit">
        <option value="">Transmission</option>
        <option value="manual" <?php echo $transmission === 'manual' ? 'selected' : ''; ?>>Manual</option>
        <option value="automatic" <?php echo $transmission === 'automatic' ? 'selected' : ''; ?>>Automatic</option>
    </select>
    <input type="number" name="min_price" class="price-input auto-submit" placeholder="Min price" value="<?php echo e($minPrice); ?>">
    <input type="number" name="max_price" class="price-input auto-submit" placeholder="Max price" value="<?php echo e($maxPrice); ?>">
    <a href="index.php" class="btn btn-sm btn-link">Clear Filters</a>

    <div class="view-toggle">
        <button id="btn-table-view" type="button" class="active" title="Table View">
            <svg width="16" height="16" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 3v18"/></svg>
        </button>
        <button id="btn-grid-view" type="button" title="Grid View">
            <svg width="16" height="16" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
        </button>
    </div>
</form>

<div class="vehicles-data-container">
    <div id="table-view" class="table-view">
        <?php if (empty($vehicles)): ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
                <p>No vehicles found. Try adjusting filters or add a new vehicle.</p>
                <a href="create.php" class="btn btn-primary">Add Vehicle</a>
            </div>
        <?php else: ?>
            <div class="vehicles-table-card">
                <table class="vehicles-table">
                    <thead>
                        <tr>
                            <th>Vehicle</th>
                            <th>Category</th>
                            <th>Transmission</th>
                            <th>Fuel</th>
                            <th>Daily Price</th>
                            <th>Status</th>
                            <th>Occupancy</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vehicles as $v):
                            $vid = $v->getId();
                            $catName = $v->getCategoryId() ? ($catNames[$v->getCategoryId()] ?? 'N/A') : '—';
                            $imgUrl = getVehicleImageUrl($v->getImagePath());
                            $occ = $occupancyMap[$vid] ?? null;
                            // Determine occupancy display
                            $occStatus = '';
                            $occText = '';
                            if ($v->getStatus() === 'maintenance') {
                                $occStatus = 'maintenance';
                                $occText = 'Maintenance';
                            } elseif ($v->getStatus() === 'inactive') {
                                $occStatus = 'inactive';
                                $occText = 'Inactive';
                            } elseif ($occ) {
                                if ($occ['booking_status_name'] === 'active' || $occ['booking_status_name'] === 'overdue') {
                                    $occStatus = 'rented';
                                    $occText = $occ['customer_name'] . ' (' . $occ['booking_reference'] . ')';
                                    if ($occ['booking_status_name'] === 'overdue') {
                                        $occText .= ' - Overdue';
                                    }
                                } elseif ($occ['booking_status_name'] === 'confirmed') {
                                    $occStatus = 'reserved';
                                    $occText = 'Reserved - ' . $occ['customer_name'];
                                }
                            } else {
                                $occStatus = 'available';
                                $occText = 'Available';
                            }
                        ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:0.6rem;">
                                    <?php if ($imgUrl): ?>
                                        <img src="<?php echo e($imgUrl); ?>" class="vehicle-thumb" alt="">
                                    <?php else: ?>
                                        <div class="thumb-placeholder">
                                            <svg width="14" height="14" viewBox="0 0 24 24"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo e($v->getBrand() . ' ' . $v->getModel()); ?></strong>
                                        <div style="font-size:0.8rem; color:var(--text-muted)"><?php echo e($v->getRegistrationNumber()); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo e($catName); ?></td>
                            <td><?php echo ucfirst($v->getTransmission()); ?></td>
                            <td><?php echo ucfirst($v->getFuelType()); ?></td>
                            <td><?php echo formatCurrency($v->getDailyPrice()); ?></td>
                            <td><span class="status-badge status-<?php echo $v->getStatus(); ?>"><?php echo ucfirst($v->getStatus()); ?></span></td>
                            <td>
                                <span class="occupancy-badge">
                                    <span class="dot dot-<?php echo $occStatus; ?>"></span>
                                    <?php echo e($occText); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-menu">
                                    <button class="action-menu-btn" data-vehicle-id="<?php echo $v->getId(); ?>">⋮</button>
                                    <div class="action-menu-dropdown" id="menu-<?php echo $v->getId(); ?>">
                                        <a href="view.php?id=<?php echo $v->getId(); ?>">View</a>
                                        <a href="edit.php?id=<?php echo $v->getId(); ?>">Edit</a>
                                        <?php if ($v->getStatus() === 'inactive'): ?>
                                            <a href="#" onclick="if(confirm('Reactivate this vehicle?')) window.location='activate.php?id=<?php echo $v->getId(); ?>&confirm=1'">Reactivate</a>
                                        <?php else: ?>
                                            <a href="delete.php?id=<?php echo $v->getId(); ?>">Deactivate</a>
                                        <?php endif; ?>
                                        <a href="#" class="delete-vehicle-link" data-vehicle-id="<?php echo $v->getId(); ?>" data-vehicle-name="<?php echo e($v->getBrand() . ' ' . $v->getModel()); ?>">Delete</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination-row">
                        <div class="pagination-info">Page <?php echo $page; ?> of <?php echo $totalPages; ?></div>
                        <div class="pagination">
                            <?php $baseParams = $_GET; unset($baseParams['page']); ?>
                            <?php if ($page > 1): ?>
                                <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $page - 1])); ?>" class="btn btn-sm">&laquo;</a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $i])); ?>" class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : ''; ?>"><?php echo $i; ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $totalPages): ?>
                                <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $page + 1])); ?>" class="btn btn-sm">&raquo;</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="grid-view" class="grid-view">
        <?php if (empty($vehicles)): ?>
            <div class="empty-state">
                <svg viewBox="0 0 24 24"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
                <p>No vehicles found.</p>
            </div>
        <?php else: ?>
            <div class="vehicles-grid">
                <?php foreach ($vehicles as $v):
                    $vid = $v->getId();
                    $catName = $v->getCategoryId() ? ($catNames[$v->getCategoryId()] ?? 'N/A') : '—';
                    $imgUrl = getVehicleImageUrl($v->getImagePath());
                    $occ = $occupancyMap[$vid] ?? null;
                    $occStatus = '';
                    $occText = '';
                    if ($v->getStatus() === 'maintenance') {
                        $occStatus = 'maintenance';
                        $occText = 'Maintenance';
                    } elseif ($v->getStatus() === 'inactive') {
                        $occStatus = 'inactive';
                        $occText = 'Inactive';
                    } elseif ($occ) {
                        if ($occ['booking_status_name'] === 'active' || $occ['booking_status_name'] === 'overdue') {
                            $occStatus = 'rented';
                            $occText = $occ['customer_name'] . ' (' . $occ['booking_reference'] . ')';
                            if ($occ['booking_status_name'] === 'overdue') {
                                $occText .= ' - Overdue';
                            }
                        } elseif ($occ['booking_status_name'] === 'confirmed') {
                            $occStatus = 'reserved';
                            $occText = 'Reserved - ' . $occ['customer_name'];
                        }
                    } else {
                        $occStatus = 'available';
                        $occText = 'Available';
                    }
                ?>
                <div class="vehicle-card">
                    <?php if ($imgUrl): ?>
                        <img src="<?php echo e($imgUrl); ?>" class="vehicle-card-img" alt="">
                    <?php else: ?>
                        <div style="height:160px; background:var(--surface-hover); display:flex; align-items:center; justify-content:center;">
                            <svg width="40" height="40" viewBox="0 0 24 24" stroke="var(--text-muted)" fill="none"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
                        </div>
                    <?php endif; ?>
                    <div class="vehicle-card-body">
                        <div class="vehicle-card-title"><?php echo e($v->getBrand() . ' ' . $v->getModel()); ?></div>
                        <div class="vehicle-card-specs">
                            <?php echo $v->getYear(); ?> &bull; <?php echo ucfirst($v->getTransmission()); ?> &bull; <?php echo ucfirst($v->getFuelType()); ?>
                        </div>
                        <div class="vehicle-card-price"><?php echo formatCurrency($v->getDailyPrice()); ?>/day</div>
                        <span class="status-badge status-<?php echo $v->getStatus(); ?>"><?php echo ucfirst($v->getStatus()); ?></span>
                        <span class="occupancy-badge">
                            <span class="dot dot-<?php echo $occStatus; ?>"></span>
                            <?php echo e($occText); ?>
                        </span>
                        <div class="vehicle-card-actions">
                            <a href="view.php?id=<?php echo $v->getId(); ?>" class="btn btn-sm">View</a>
                            <a href="edit.php?id=<?php echo $v->getId(); ?>" class="btn btn-sm btn-primary">Edit</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($totalPages > 1): ?>
                <div style="margin-top:1.5rem;" class="pagination">
                    <?php $baseParams = $_GET; unset($baseParams['page']); ?>
                    <?php if ($page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $page - 1])); ?>" class="btn btn-sm">&laquo;</a>
                    <?php endif; ?>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $i])); ?>" class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : ''; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?<?php echo http_build_query(array_merge($baseParams, ['page' => $page + 1])); ?>" class="btn btn-sm">&raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="modal-overlay">
    <div class="modal-card">
        <h3>Permanently Delete Vehicle</h3>
        <p>You are about to <strong style="color:var(--danger);">permanently delete</strong> <span id="delete-vehicle-name"></span>.</p>
        <p style="color:var(--danger);">This action cannot be undone. If the vehicle has existing bookings or maintenance records, the deletion will be blocked.</p>
        <form method="POST" action="delete-vehicle.php" id="delete-form">
            <input type="hidden" name="id" id="delete-vehicle-id">
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete Permanently</button>
            </div>
        </form>
    </div>
</div>

<script>
// View toggle
const btnTable = document.getElementById('btn-table-view');
const btnGrid = document.getElementById('btn-grid-view');
const tableView = document.getElementById('table-view');
const gridView = document.getElementById('grid-view');

function setView(view) {
    if (view === 'grid') {
        tableView.style.display = 'none';
        gridView.style.display = 'block';
        btnTable.classList.remove('active');
        btnGrid.classList.add('active');
        localStorage.setItem('vehiclesView', 'grid');
    } else {
        tableView.style.display = 'block';
        gridView.style.display = 'none';
        btnTable.classList.add('active');
        btnGrid.classList.remove('active');
        localStorage.setItem('vehiclesView', 'table');
    }
}

btnTable.addEventListener('click', () => setView('table'));
btnGrid.addEventListener('click', () => setView('grid'));
const savedView = localStorage.getItem('vehiclesView') || 'table';
setView(savedView);

// Auto‑submit on filter change
document.querySelectorAll('#filter-form .auto-submit').forEach(el => {
    el.addEventListener('change', () => document.getElementById('filter-form').submit());
});

// ---------- Fixed action menu ----------
let activeMenu = null;

document.querySelectorAll('.action-menu-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        const vehicleId = this.dataset.vehicleId;
        const dropdown = document.getElementById('menu-' + vehicleId);
        if (!dropdown) return;

        if (activeMenu === dropdown) {
            closeActiveMenu();
            return;
        }

        closeActiveMenu();

        document.body.appendChild(dropdown);
        dropdown.classList.add('show');

        const rect = this.getBoundingClientRect();
        dropdown.style.position = 'fixed';
        dropdown.style.top = rect.bottom + 'px';
        dropdown.style.left = rect.left + 'px';
        dropdown.style.right = 'auto';
        dropdown.style.bottom = 'auto';

        const dropdownRect = dropdown.getBoundingClientRect();
        if (dropdownRect.bottom > window.innerHeight) {
            dropdown.style.top = (rect.top - dropdownRect.height) + 'px';
        }
        if (dropdownRect.right > window.innerWidth) {
            dropdown.style.left = (window.innerWidth - dropdownRect.width - 5) + 'px';
        }

        activeMenu = dropdown;
    });
});

document.addEventListener('click', function(e) {
    if (activeMenu && !e.target.closest('.action-menu')) {
        closeActiveMenu();
    }
});

function closeActiveMenu() {
    if (activeMenu) {
        activeMenu.classList.remove('show');
        const vehicleId = activeMenu.id.replace('menu-', '');
        const originalBtn = document.querySelector('.action-menu-btn[data-vehicle-id="' + vehicleId + '"]');
        if (originalBtn) {
            originalBtn.parentElement.appendChild(activeMenu);
        }
        activeMenu = null;
    }
}

// ---------- Delete modal ----------
function openDeleteModal(id, name) {
    document.getElementById('delete-vehicle-id').value = id;
    document.getElementById('delete-vehicle-name').textContent = name;
    document.getElementById('delete-modal').style.display = 'flex';
}

function closeDeleteModal() {
    document.getElementById('delete-modal').style.display = 'none';
}

document.querySelectorAll('.delete-vehicle-link').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const id = this.dataset.vehicleId;
        const name = this.dataset.vehicleName;
        openDeleteModal(id, name);
    });
});

document.getElementById('delete-modal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>