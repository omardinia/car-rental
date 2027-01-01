<?php
/**
 * Admin Reports — Professional Redesign
 * Same queries, new presentation.
 */

$pageTitle = 'Reports';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

// Authentication & authorization
requireLogin();
requirePermission('reports.view');

$pdo = Database::getConnection();
$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

// ---------- Quick summary queries (unchanged) ----------
$revenueStmt = $pdo->query(
    "SELECT COALESCE(SUM(total_price), 0)
     FROM bookings
     WHERE booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))"
);
$totalRevenue = (float)$revenueStmt->fetchColumn();

$bookingCounts = [];
$statusCountStmt = $pdo->query(
    "SELECT bs.display_name, COUNT(b.id) AS cnt
     FROM booking_statuses bs
     LEFT JOIN bookings b ON b.booking_status_id = bs.id
     GROUP BY bs.id, bs.display_name
     ORDER BY bs.sort_order"
);
while ($row = $statusCountStmt->fetch(PDO::FETCH_ASSOC)) {
    $bookingCounts[$row['display_name']] = (int)$row['cnt'];
}

$rentedStmt = $pdo->query(
    "SELECT COUNT(DISTINCT vehicle_id)
     FROM bookings
     WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'active')"
);
$currentlyRented = (int)$rentedStmt->fetchColumn();

$totalVehiclesStmt = $pdo->query("SELECT COUNT(*) FROM vehicles");
$totalVehicles = (int)$totalVehiclesStmt->fetchColumn();

$activeCustomersStmt = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'active'");
$activeCustomers = (int)$activeCustomersStmt->fetchColumn();

$todayPickupsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE pickup_date = CURDATE()");
$todayPickupsStmt->execute();
$todayPickups = (int)$todayPickupsStmt->fetchColumn();

$todayReturnsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE return_date = CURDATE()");
$todayReturnsStmt->execute();
$todayReturns = (int)$todayReturnsStmt->fetchColumn();

// Utilisation percentage
$utilizationPercent = $totalVehicles > 0 ? round(($currentlyRented / $totalVehicles) * 100, 1) : 0;
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* Reports Page specific styles */
    .reports-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .reports-header h2 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    .reports-subtitle {
        color: var(--text-secondary);
        font-size: 0.95rem;
    }

    /* KPI Cards */
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    .kpi-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        padding: 1.2rem 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        box-shadow: var(--shadow-sm);
        transition: box-shadow 0.15s;
    }
    .kpi-card:hover {
        box-shadow: var(--shadow-md);
    }
    .kpi-icon-circle {
        width: 3rem;
        height: 3rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--surface-hover);
    }
    .kpi-icon-circle svg {
        width: 1.5rem;
        height: 1.5rem;
    }
    .kpi-body {
        flex: 1;
    }
    .kpi-label {
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--text-muted);
        margin-bottom: 0.2rem;
    }
    .kpi-value {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--text-primary);
        line-height: 1.2;
    }
    .kpi-sub {
        font-size: 0.8rem;
        color: var(--text-secondary);
    }

    /* Section */
    .report-section {
        margin-bottom: 2rem;
    }
    .section-header {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        margin-bottom: 1rem;
        flex-wrap: wrap;
    }
    .section-header h3 {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--text-primary);
    }

    /* Booking status row */
    .status-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 0.75rem;
    }
    .status-item {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        padding: 1rem;
        text-align: center;
        box-shadow: var(--shadow-sm);
    }
    .status-item .status-name {
        font-size: 0.8rem;
        text-transform: uppercase;
        color: var(--text-muted);
        margin-bottom: 0.25rem;
    }
    .status-item .status-count {
        font-size: 1.6rem;
        font-weight: 700;
        color: var(--text-primary);
    }

    /* Progress bar */
    .progress-container {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        padding: 1.2rem 1.5rem;
        box-shadow: var(--shadow-sm);
    }
    .progress-label {
        display: flex;
        justify-content: space-between;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--text-primary);
    }
    .progress-bar {
        height: 10px;
        background: var(--surface-hover);
        border-radius: 5px;
        overflow: hidden;
    }
    .progress-fill {
        height: 100%;
        border-radius: 5px;
        background: var(--primary);
        transition: width 0.3s ease;
    }
    .progress-text {
        margin-top: 0.25rem;
        font-size: 0.85rem;
        color: var(--text-secondary);
    }

    /* ====== Redesigned Report Navigation Cards ====== */
    .report-nav-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
    }
    .report-nav-card {
        display: flex;
        align-items: center;
        gap: 1rem;
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        padding: 1.2rem 1.5rem;
        text-decoration: none;
        color: var(--text-primary);
        transition: background 0.15s, border-color 0.15s, box-shadow 0.15s;
    }
    .report-nav-card:hover {
        background: var(--surface-hover);
        border-color: var(--primary);
        box-shadow: var(--shadow-sm);
    }
    .report-nav-card:focus-visible {
        outline: 2px solid var(--primary);
        outline-offset: 2px;
    }
    .report-nav-icon {
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 8px;
        background: var(--surface-hover);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: background 0.15s;
    }
    .report-nav-card:hover .report-nav-icon {
        background: var(--primary-bg);
    }
    .report-nav-icon svg {
        width: 1.2rem;
        height: 1.2rem;
        stroke: var(--text-secondary);
        transition: stroke 0.15s, transform 0.15s;
    }
    .report-nav-card:hover .report-nav-icon svg {
        stroke: var(--primary);
        transform: translateX(2px);
    }
    .report-nav-content {
        flex: 1;
    }
    .report-nav-title {
        font-weight: 600;
        font-size: 0.95rem;
        margin-bottom: 0.15rem;
    }
    .report-nav-desc {
        font-size: 0.8rem;
        color: var(--text-muted);
    }
    .report-nav-arrow {
        font-size: 1.2rem;
        color: var(--text-muted);
        transition: transform 0.15s, color 0.15s;
        flex-shrink: 0;
    }
    .report-nav-card:hover .report-nav-arrow {
        transform: translateX(4px);
        color: var(--primary);
    }

    @media (max-width: 768px) {
        .report-nav-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<!-- Page Header -->
<div class="reports-header">
    <div>
        <h2>Reports</h2>
        <p class="reports-subtitle">Comprehensive overview of your rental business performance</p>
    </div>
    <div style="color: var(--text-secondary); font-size: 0.9rem;">
        <?php echo date('l, F j, Y'); ?>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon-circle" style="background: rgba(15,118,110,0.1); color: var(--primary);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Total Revenue</div>
            <div class="kpi-value"><?php echo $currencySymbol . number_format($totalRevenue, 2); ?></div>
            <div class="kpi-sub">From active &amp; completed bookings</div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon-circle" style="background: rgba(37,99,235,0.1); color: var(--info);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Active Rentals</div>
            <div class="kpi-value"><?php echo $currentlyRented; ?></div>
            <div class="kpi-sub">Out of <?php echo $totalVehicles; ?> vehicles</div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon-circle" style="background: rgba(22,163,74,0.1); color: var(--success);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Active Customers</div>
            <div class="kpi-value"><?php echo $activeCustomers; ?></div>
            <div class="kpi-sub">Verified &amp; active</div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon-circle" style="background: rgba(245,158,11,0.1); color: var(--warning);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/></svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Today's Pickups</div>
            <div class="kpi-value"><?php echo $todayPickups; ?></div>
            <div class="kpi-sub"><?php echo $todayPickups > 0 ? 'Scheduled' : 'None'; ?></div>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon-circle" style="background: rgba(100,116,139,0.15); color: var(--text-secondary);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
        </div>
        <div class="kpi-body">
            <div class="kpi-label">Today's Returns</div>
            <div class="kpi-value"><?php echo $todayReturns; ?></div>
            <div class="kpi-sub"><?php echo $todayReturns > 0 ? 'Expected' : 'None'; ?></div>
        </div>
    </div>
</div>

<!-- Booking Performance -->
<div class="report-section">
    <div class="section-header">
        <h3>Booking Performance</h3>
    </div>
    <div class="status-grid">
        <?php
        $statusColors = [
            'Pending'   => 'var(--info)',
            'Confirmed' => 'var(--success)',
            'Active'    => 'var(--primary)',
            'Completed' => 'var(--text-secondary)',
            'Cancelled' => 'var(--danger)',
            'Rejected'  => 'var(--warning)',
        ];
        foreach ($bookingCounts as $name => $count):
            $color = $statusColors[$name] ?? 'var(--text-muted)';
        ?>
        <div class="status-item">
            <div class="status-name"><?php echo e($name); ?></div>
            <div class="status-count" style="color:<?php echo $color; ?>"><?php echo $count; ?></div>
        </div>
        <?php endforeach; ?>
        <?php if (empty($bookingCounts)): ?>
            <div class="status-item">
                <div class="status-name">No data</div>
                <div class="status-count">—</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Fleet Utilization -->
<div class="report-section">
    <div class="section-header">
        <h3>Fleet Utilisation</h3>
    </div>
    <div class="progress-container">
        <div class="progress-label">
            <span>Rented Vehicles</span>
            <span><?php echo $currentlyRented; ?> / <?php echo $totalVehicles; ?></span>
        </div>
        <div class="progress-bar">
            <div class="progress-fill" style="width: <?php echo $utilizationPercent; ?>%;"></div>
        </div>
        <div class="progress-text"><?php echo $utilizationPercent; ?>% of fleet currently on rent</div>
    </div>
</div>

<!-- ====== REDESIGNED DETAILED REPORTS NAVIGATION ====== -->
<div class="report-section">
    <div class="section-header">
        <h3>Detailed Reports</h3>
    </div>
    <div class="report-nav-grid">
        <a href="revenue.php" class="report-nav-card">
            <span class="report-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
                </svg>
            </span>
            <span class="report-nav-content">
                <span class="report-nav-title">Revenue Report</span>
                <span class="report-nav-desc">Detailed revenue analysis and trends</span>
            </span>
            <span class="report-nav-arrow">→</span>
        </a>
        <a href="bookings.php" class="report-nav-card">
            <span class="report-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/><path d="M9 3v18"/>
                </svg>
            </span>
            <span class="report-nav-content">
                <span class="report-nav-title">Bookings Report</span>
                <span class="report-nav-desc">Booking statistics and overview</span>
            </span>
            <span class="report-nav-arrow">→</span>
        </a>
        <a href="vehicles.php" class="report-nav-card">
            <span class="report-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/>
                </svg>
            </span>
            <span class="report-nav-content">
                <span class="report-nav-title">Vehicle Utilisation Report</span>
                <span class="report-nav-desc">Fleet usage and utilisation</span>
            </span>
            <span class="report-nav-arrow">→</span>
        </a>
        <a href="customers.php" class="report-nav-card">
            <span class="report-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </span>
            <span class="report-nav-content">
                <span class="report-nav-title">Customer Activity Report</span>
                <span class="report-nav-desc">Customer activity overview</span>
            </span>
            <span class="report-nav-arrow">→</span>
        </a>
        <a href="cancellations.php" class="report-nav-card">
            <span class="report-nav-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
            </span>
            <span class="report-nav-content">
                <span class="report-nav-title">Cancellation Statistics</span>
                <span class="report-nav-desc">Cancellation and rejection statistics</span>
            </span>
            <span class="report-nav-arrow">→</span>
        </a>
    </div>
</div>
<!-- ====== END REDESIGNED DETAILED REPORTS NAVIGATION ====== -->

<?php require_once __DIR__ . '/../partials/footer.php'; ?>