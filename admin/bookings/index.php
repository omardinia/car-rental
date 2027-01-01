<?php
/**
 * Admin Bookings List – Standardized Statuses + Status Guide
 * Single "Pick a date" button with popup date pickers.
 * Now with cancel confirmation modal.
 */

$pageTitle = 'Bookings';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Repositories\BookingRepository;
use App\Services\VehicleService;
use App\Services\CustomerService;

requireLogin();
requirePermission('bookings.view');

$bookingRepo    = new BookingRepository();
$vehicleService = new VehicleService();
$customerService = new CustomerService();
$pdo = Database::getConnection();

// ----- Summary statistics (including overdue) -----
$statusStmt = $pdo->query("SELECT id, name, display_name FROM booking_statuses ORDER BY sort_order");
$statuses   = $statusStmt->fetchAll(PDO::FETCH_ASSOC);
$statusMap  = [];
foreach ($statuses as $s) {
    $statusMap[$s['id']] = $s['display_name'];
}

$totalBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$pendingCount  = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'pending')")->fetchColumn();
$confirmedCount= (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'confirmed')")->fetchColumn();
$activeCount   = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'active')")->fetchColumn();
$overdueCount  = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'overdue')")->fetchColumn();
$completedCount= (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'completed')")->fetchColumn();
$cancelledCount= (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'cancelled')")->fetchColumn();

// Filters & pagination (unchanged)
$search       = get('search', '');
$statusId     = get('status_id', '');
$source       = get('source', '');
$vehicleId    = get('vehicle_id', '');
$customerId   = get('customer_id', '');
$dateFrom     = get('date_from', '');
$dateTo       = get('date_to', '');
$page         = max(1, (int)get('page', 1));
$perPage      = 10;
$sortBy       = get('sort', 'created_at');
$order        = get('order', 'desc');

$filters = [];
if ($search !== '') $filters['search'] = $search;
if ($statusId !== '') $filters['booking_status_id'] = (int)$statusId;
if ($source !== '') $filters['source'] = $source;
if ($vehicleId !== '') $filters['vehicle_id'] = (int)$vehicleId;
if ($customerId !== '') $filters['customer_id'] = (int)$customerId;
if ($dateFrom !== '') $filters['date_from'] = $dateFrom;
if ($dateTo !== '') $filters['date_to'] = $dateTo;

$result = $bookingRepo->getAll($filters, $page, $perPage, $sortBy, $order);
$bookings   = $result['bookings'];
$total      = $result['total'];
$totalPages = ceil($total / $perPage);

$vehicleList = $vehicleService->getVehicles([], 1, 100);
$vehicles = $vehicleList['vehicles'];
$customerList = $customerService->getCustomers([], 1, 100);
$customers = $customerList['customers'];

$currentParams = $_GET;
unset($currentParams['page'], $currentParams['sort'], $currentParams['order']);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* Bookings page specific styles – consistent with redesigned pages */
    .bookings-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .bookings-header h2 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    .bookings-subtitle {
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

    /* Date filter button & popup */
    .date-filter-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.5rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--bg-card);
        color: var(--text-primary);
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s;
    }
    .date-filter-btn:hover {
        background: var(--surface-hover);
    }
    .date-filter-btn svg {
        width: 1rem;
        height: 1rem;
        stroke: currentColor;
    }

    .date-popup {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        z-index: 9999;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        padding: 1rem;
        display: none;
        width: 300px;
    }
    .date-popup.open { display: block; }

    /* Reuse custom-date-picker styles (copied from create booking) */
    .custom-date-picker {
        position: relative;
        width: 100%;
        margin-bottom: 0.5rem;
    }
    .custom-date-picker .date-display {
        display: flex;
        align-items: center;
        padding: 0.5rem 0.6rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--bg-main);
        color: var(--text-primary);
        font-size: 0.85rem;
        cursor: pointer;
        justify-content: space-between;
    }
    .custom-date-picker .date-display svg {
        width: 1rem;
        height: 1rem;
        stroke: var(--text-secondary);
    }
    .custom-date-picker .calendar-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        z-index: 10000;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        padding: 0.75rem;
        display: none;
        width: 260px;
    }
    .custom-date-picker.open .calendar-dropdown { display: block; }
    .calendar-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
    }
    .calendar-header select {
        padding: 0.2rem;
        border: 1px solid var(--border);
        border-radius: 4px;
        background: var(--bg-main);
        color: var(--text-primary);
        font-size: 0.8rem;
    }
    .calendar-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        text-align: center;
        gap: 1px;
    }
    .calendar-grid .day-name {
        font-weight: 600;
        font-size: 0.7rem;
        color: var(--text-muted);
        padding: 0.2rem 0;
    }
    .calendar-grid .day-cell {
        padding: 0.3rem 0;
        cursor: pointer;
        border-radius: 3px;
        font-size: 0.8rem;
        transition: background 0.15s;
        color: var(--text-primary);
    }
    .calendar-grid .day-cell:hover { background: var(--surface-hover); }
    .calendar-grid .day-cell.selected { background: var(--primary); color: #fff; }
    .calendar-grid .day-cell.empty { cursor: default; color: var(--text-muted); }

    .date-popup-actions {
        display: flex;
        gap: 0.5rem;
        margin-top: 0.75rem;
    }

    /* Bookings table card */
    .bookings-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    .bookings-table {
        width: 100%;
        border-collapse: collapse;
    }
    .bookings-table th, .bookings-table td {
        padding: 0.8rem 1rem;
        text-align: left;
        border-bottom: 1px solid var(--border-light);
        font-size: 0.9rem;
    }
    .bookings-table th {
        background: var(--surface-hover);
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        font-size: 0.8rem;
    }
    .bookings-table tbody tr:last-child td { border-bottom: none; }
    .bookings-table tbody tr:hover { background: var(--surface-hover); }

    /* Status badges */
    .status-badge {
        display: inline-block;
        padding: 0.15rem 0.5rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid;
    }
    .status-pending { background: rgba(234,179,8,0.15); color: var(--warning); border-color: var(--warning); }
    .status-confirmed { background: rgba(59,130,246,0.15); color: var(--info); border-color: var(--info); }
    .status-active { background: rgba(22,163,74,0.15); color: var(--success); border-color: var(--success); }
    .status-overdue { background: rgba(239,68,68,0.15); color: var(--danger); border-color: var(--danger); }
    .status-completed { background: rgba(100,116,139,0.15); color: var(--text-muted); border-color: var(--text-muted); }
    .status-cancelled { background: rgba(75,85,99,0.15); color: #6b7280; border-color: #6b7280; }

    /* Payment badges */
    .payment-paid { background: rgba(22,163,74,0.15); color: var(--success); border-color: var(--success); }
    .payment-partially_paid { background: rgba(234,179,8,0.15); color: #b45309; border-color: #b45309; }
    .payment-unpaid { background: rgba(239,68,68,0.15); color: var(--danger); border-color: var(--danger); }
    .payment-refunded { background: rgba(100,116,139,0.15); color: var(--text-muted); border-color: var(--text-muted); }

    /* Action icons */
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

    /* Cancel Modal */
    .cancel-modal-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 10000;
        align-items: center;
        justify-content: center;
    }
    .cancel-modal-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 2rem;
        max-width: 450px;
        width: 90%;
        box-shadow: var(--shadow-lg);
    }
    .cancel-modal-card h3 { margin-bottom: 0.5rem; }
    .cancel-modal-card .cancel-details {
        background: var(--surface-hover);
        border-radius: var(--radius-md);
        padding: 0.75rem;
        margin: 1rem 0;
        font-size: 0.9rem;
    }
    .cancel-modal-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 1.5rem;
    }
</style>

<div class="bookings-header">
    <div>
        <h2>Bookings</h2>
        <p class="bookings-subtitle">Manage rental reservations and statuses</p>
    </div>
    <div style="display:flex; gap:0.5rem;">
        <button type="button" class="btn btn-sm btn-outline" onclick="document.getElementById('statusGuideModal').style.display='flex'">Status Guide</button>
        <a href="create.php" class="btn-add">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
            Create Booking
        </a>
    </div>
</div>

<!-- Statistics Cards (with Overdue) -->
<div class="stats-row">
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/></svg></div>
        <div class="stat-body"><div class="stat-number"><?php echo $totalBookings; ?></div><div class="stat-label">Total</div></div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></div>
        <div class="stat-body"><div class="stat-number"><?php echo $pendingCount; ?></div><div class="stat-label">Pending</div></div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="16 10 11 15 8 12"/></svg></div>
        <div class="stat-body"><div class="stat-number"><?php echo $confirmedCount; ?></div><div class="stat-label">Confirmed</div></div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg></div>
        <div class="stat-body"><div class="stat-number"><?php echo $activeCount; ?></div><div class="stat-label">Active</div></div>
    </div>
    <div class="stat-item" style="border-left: 3px solid var(--danger);">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
        <div class="stat-body"><div class="stat-number" style="color:var(--danger)"><?php echo $overdueCount; ?></div><div class="stat-label">Overdue</div></div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="16 10 11 15 8 12"/></svg></div>
        <div class="stat-body"><div class="stat-number"><?php echo $completedCount; ?></div><div class="stat-label">Completed</div></div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
        <div class="stat-body"><div class="stat-number"><?php echo $cancelledCount; ?></div><div class="stat-label">Cancelled</div></div>
    </div>
</div>

<!-- Toolbar with auto‑submit and single date picker button -->
<form method="GET" action="" class="toolbar" id="filter-form">
    <div class="search-wrapper">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Booking reference...">
        <button type="submit" class="search-btn">Search</button>
    </div>

    <!-- Single Date Picker button -->
    <div style="position: relative;">
        <button type="button" class="date-filter-btn" id="dateFilterBtn" onclick="toggleDatePopup()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            <?php if ($dateFrom && $dateTo): ?>
                <?php echo e(formatDate($dateFrom)); ?> – <?php echo e(formatDate($dateTo)); ?>
            <?php else: ?>
                Pick a date
            <?php endif; ?>
        </button>
        <div class="date-popup" id="datePopup">
            <div class="custom-date-picker" id="from-picker">
                <div class="date-display" onclick="toggleFromPicker()">
                    <span class="date-text"><?php echo $dateFrom ? e($dateFrom) : 'From'; ?></span>
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <div class="calendar-dropdown"></div>
                <input type="hidden" name="date_from" value="<?php echo e($dateFrom); ?>">
            </div>
            <div class="custom-date-picker" id="to-picker">
                <div class="date-display" onclick="toggleToPicker()">
                    <span class="date-text"><?php echo $dateTo ? e($dateTo) : 'To'; ?></span>
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <div class="calendar-dropdown"></div>
                <input type="hidden" name="date_to" value="<?php echo e($dateTo); ?>">
            </div>
            <div class="date-popup-actions">
                <button type="button" class="btn btn-secondary btn-sm" onclick="toggleDatePopup()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
            </div>
        </div>
    </div>

    <select name="status_id" class="auto-submit">
        <option value="">All Status</option>
        <?php foreach ($statuses as $s): ?>
            <option value="<?php echo $s['id']; ?>" <?php echo $statusId == $s['id'] ? 'selected' : ''; ?>><?php echo e($s['display_name']); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="source" class="auto-submit">
        <option value="">All Sources</option>
        <option value="website" <?php echo $source === 'website' ? 'selected' : ''; ?>>Website</option>
        <option value="admin" <?php echo $source === 'admin' ? 'selected' : ''; ?>>Admin</option>
    </select>
    <select name="vehicle_id" class="auto-submit">
        <option value="">All Vehicles</option>
        <?php foreach ($vehicles as $v): ?>
            <option value="<?php echo $v->getId(); ?>" <?php echo $vehicleId == $v->getId() ? 'selected' : ''; ?>><?php echo e($v->getBrand() . ' ' . $v->getModel() . ' (' . $v->getRegistrationNumber() . ')'); ?></option>
        <?php endforeach; ?>
    </select>
    <select name="customer_id" class="auto-submit">
        <option value="">All Customers</option>
        <?php foreach ($customers as $c): ?>
            <option value="<?php echo $c->getId(); ?>" <?php echo $customerId == $c->getId() ? 'selected' : ''; ?>><?php echo e($c->getFirstName() . ' ' . $c->getLastName()); ?></option>
        <?php endforeach; ?>
    </select>
    <a href="index.php" class="btn btn-link btn-sm">Clear Filters</a>
</form>

<!-- Bookings Table -->
<?php if (empty($bookings)): ?>
    <div class="empty-state">
        <svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/></svg>
        <p>No bookings found. Try different filters or create a new booking.</p>
        <a href="create.php" class="btn btn-primary">Create Booking</a>
    </div>
<?php else: ?>
    <div class="bookings-card">
        <table class="bookings-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Vehicle</th>
                    <th>Customer</th>
                    <th>Pickup</th>
                    <th>Return</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Source</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): 
                    $v = $vehicleService->getVehicleById($booking->getVehicleId());
                    $c = $customerService->getCustomerById($booking->getCustomerId());
                    $vehicleName = $v ? $v->getBrand() . ' ' . $v->getModel() : 'N/A';
                    $customerName = $c ? $c->getFirstName() . ' ' . $c->getLastName() : 'N/A';
                    $statusName = $statusMap[$booking->getBookingStatusId()] ?? 'Unknown';
                    $statusClass = strtolower(str_replace(' ', '', $statusName));
                    $paymentStatus = $booking->getPaymentStatus();
                    $paymentLabel = ucfirst(str_replace('_', ' ', $paymentStatus));
                    $paymentClass = 'payment-' . $paymentStatus;
                    $isFinished = in_array($statusName, ['Completed', 'Cancelled']);
                    $pickupDate = formatDate($booking->getPickupDate());
                    $returnDate = formatDate($booking->getReturnDate());
                    $ref = e($booking->getBookingReference());
                ?>
                    <tr>
                        <td><?php echo $ref; ?></td>
                        <td><?php echo e($vehicleName); ?></td>
                        <td><?php echo e($customerName); ?></td>
                        <td><?php echo $pickupDate; ?></td>
                        <td><?php echo $returnDate; ?></td>
                        <td><span class="status-badge status-<?php echo $statusClass; ?>"><?php echo e($statusName); ?></span></td>
                        <td><span class="status-badge <?php echo $paymentClass; ?>"><?php echo e($paymentLabel); ?></span></td>
                        <td><?php echo ucfirst($booking->getSource()); ?></td>
                        <td class="actions">
                            <a href="view.php?id=<?php echo $booking->getId(); ?>" title="View">
                                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>
                            <?php if (!$isFinished): ?>
                            <a href="edit.php?id=<?php echo $booking->getId(); ?>" title="Edit">
                                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
                            <a href="#" class="cancel-booking-link" title="Cancel"
                               data-booking-id="<?php echo $booking->getId(); ?>"
                               data-booking-ref="<?php echo $ref; ?>"
                               data-customer="<?php echo e($customerName); ?>"
                               data-vehicle="<?php echo e($vehicleName); ?>"
                               data-dates="<?php echo $pickupDate . ' – ' . $returnDate; ?>">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            </a>
                            <a href="status.php?id=<?php echo $booking->getId(); ?>" title="Change Status">
                                <svg viewBox="0 0 24 24"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                            </a>
                            <?php endif; ?>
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

<!-- Cancel Booking Modal -->
<div id="cancelModal" class="cancel-modal-overlay" onclick="if(event.target==this)this.style.display='none'">
    <div class="cancel-modal-card">
        <h3>Cancel Booking</h3>
        <p>This will cancel this booking and make the vehicle available according to the booking and availability rules.</p>
        <div class="cancel-details">
            <p><strong>Reference:</strong> <span id="cancelRef"></span></p>
            <p><strong>Customer:</strong> <span id="cancelCustomer"></span></p>
            <p><strong>Vehicle:</strong> <span id="cancelVehicle"></span></p>
            <p><strong>Dates:</strong> <span id="cancelDates"></span></p>
        </div>
        <div class="cancel-modal-actions">
            <button type="button" class="btn btn-secondary" onclick="document.getElementById('cancelModal').style.display='none'">Go Back</button>
            <a href="#" id="cancelConfirmLink" class="btn btn-danger">Confirm Cancellation</a>
        </div>
    </div>
</div>

<!-- Status Guide Modal -->
<div id="statusGuideModal" class="cancel-modal-overlay" onclick="if(event.target==this)this.style.display='none'">
    <div class="cancel-modal-card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
            <h3>Booking Status Guide</h3>
            <button type="button" class="btn btn-sm btn-secondary" onclick="document.getElementById('statusGuideModal').style.display='none'">Close</button>
        </div>
        <div class="status-guide-item"><span class="badge badge-pending"></span><strong>Pending</strong> – Customer requested the rental, but it hasn't been approved yet.</div>
        <div class="status-guide-item"><span class="badge badge-confirmed"></span><strong>Confirmed</strong> – Admin approved the booking, but the rental hasn't started.</div>
        <div class="status-guide-item"><span class="badge badge-active"></span><strong>Active</strong> – Customer currently has the vehicle.</div>
        <div class="status-guide-item"><span class="badge badge-overdue"></span><strong>Overdue</strong> – The expected return time/date has passed and the vehicle hasn't been returned. The vehicle is still considered rented.</div>
        <div class="status-guide-item"><span class="badge badge-completed"></span><strong>Completed</strong> – Vehicle has actually been returned and the rental is finished.</div>
        <div class="status-guide-item"><span class="badge badge-cancelled"></span><strong>Cancelled</strong> – The booking was cancelled before completion.</div>
        <p style="margin-top:1rem; font-style:italic; color:var(--text-secondary);">Overdue does not mean the rental is completed. The vehicle remains rented until it is returned and the booking is marked Completed.</p>
    </div>
</div>

<script>
// ---------- Cancel Modal ----------
function openCancelModal(id, ref, customer, vehicle, dates) {
    document.getElementById('cancelRef').textContent = ref;
    document.getElementById('cancelCustomer').textContent = customer;
    document.getElementById('cancelVehicle').textContent = vehicle;
    document.getElementById('cancelDates').textContent = dates;
    document.getElementById('cancelConfirmLink').href = 'cancel.php?id=' + id + '&confirm=1';
    document.getElementById('cancelModal').style.display = 'flex';
}

document.querySelectorAll('.cancel-booking-link').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const id = this.dataset.bookingId;
        const ref = this.dataset.bookingRef;
        const customer = this.dataset.customer;
        const vehicle = this.dataset.vehicle;
        const dates = this.dataset.dates;
        openCancelModal(id, ref, customer, vehicle, dates);
    });
});

// ---------- Custom date picker (same as create/edit) ----------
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
        if (this.selectedDate && !isNaN(this.selectedDate.getTime())) {
            this.currentMonth = this.selectedDate.getMonth();
            this.currentYear = this.selectedDate.getFullYear();
        }
        this.render();
    }

    render() {
        const monthNames = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        const daysInMonth = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
        const firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();

        let html = '<div class="calendar-header">';
        html += `<select class="month-select">`;
        for (let i = 0; i < 12; i++) {
            html += `<option value="${i}" ${i === this.currentMonth ? 'selected' : ''}>${monthNames[i]}</option>`;
        }
        html += `</select>`;
        html += `<select class="year-select">`;
        const minYear = this.currentYear - 10;
        const maxYear = this.currentYear + 5;
        for (let y = maxYear; y >= minYear; y--) {
            html += `<option value="${y}" ${y === this.currentYear ? 'selected' : ''}>${y}</option>`;
        }
        html += `</select>`;
        html += '</div>';

        html += '<div class="calendar-grid">';
        ['Su','Mo','Tu','We','Th','Fr','Sa'].forEach(d => html += `<div class="day-name">${d}</div>`);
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
            let disabled = false;
            if (this.maxDate && date > this.maxDate) disabled = true;
            else if (this.minDate && date < this.minDate) disabled = true;
            if (disabled) classes += ' empty';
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

// Initialize pickers
const fromPicker = new CustomDatePicker(document.getElementById('from-picker'));
const toPicker = new CustomDatePicker(document.getElementById('to-picker'));

// Ensure 'to' date cannot be before 'from' date
document.querySelector('#from-picker input[type=hidden]').addEventListener('change', function() {
    if (this.value) {
        toPicker.minDate = new Date(this.value + 'T00:00:00');
        const toInput = document.querySelector('#to-picker input[type=hidden]');
        if (toInput.value && toInput.value < this.value) {
            toInput.value = '';
            document.querySelector('#to-picker .date-text').textContent = 'To';
            toPicker.selectedDate = null;
        }
    } else {
        toPicker.minDate = null;
    }
    toPicker.render();
});

function toggleFromPicker() {
    if (document.getElementById('from-picker').classList.contains('open')) {
        fromPicker.close();
    } else {
        fromPicker.open();
    }
}

function toggleToPicker() {
    if (document.getElementById('to-picker').classList.contains('open')) {
        toPicker.close();
    } else {
        toPicker.open();
    }
}

// Toggle main date popup
function toggleDatePopup() {
    const popup = document.getElementById('datePopup');
    popup.classList.toggle('open');
    // Close all inner pickers when closing the popup
    if (!popup.classList.contains('open')) {
        document.querySelectorAll('.custom-date-picker.open').forEach(p => p.classList.remove('open'));
    }
}

// Close popup when clicking outside
document.addEventListener('click', function(e) {
    const popup = document.getElementById('datePopup');
    const btn = document.getElementById('dateFilterBtn');
    if (popup && btn && !popup.contains(e.target) && e.target !== btn) {
        popup.classList.remove('open');
        document.querySelectorAll('.custom-date-picker.open').forEach(p => p.classList.remove('open'));
    }
});

// Auto‑submit on select/date change (excluding the new picker inputs)
document.querySelectorAll('#filter-form .auto-submit').forEach(function(el) {
    el.addEventListener('change', function() {
        document.getElementById('filter-form').submit();
    });
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>