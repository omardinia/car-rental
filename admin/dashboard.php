<?php
/**
 * Admin Dashboard – Modern Premium Layout
 * Automatic Overdue Detection (Active → Overdue)
 * Now uses formatCurrency() for multi‑currency support.
 */

$pageTitle = 'Dashboard';

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/currency.php';   // currency helper

requireLogin();

$pdo = Database::getConnection();

// ------------------------------------------------------------
// AUTOMATIC OVERDUE DETECTION (Active → Overdue)
// ------------------------------------------------------------
$today = date('Y-m-d');
$sessionKey = 'auto_overdue_ran_' . $today;

if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION[$sessionKey])) {
    $activeStatusId = $pdo->query("SELECT id FROM booking_statuses WHERE name = 'active'")->fetchColumn();
    $overdueStatusId = $pdo->query("SELECT id FROM booking_statuses WHERE name = 'overdue'")->fetchColumn();

    if ($activeStatusId && $overdueStatusId) {
        $overdueStmt = $pdo->prepare(
            "SELECT id FROM bookings WHERE booking_status_id = :active_id AND return_date <= :today"
        );
        $overdueStmt->execute(['active_id' => $activeStatusId, 'today' => $today]);
        $overdueBookingIds = $overdueStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($overdueBookingIds)) {
            require_once __DIR__ . '/../app/Services/BookingService.php';
            $bookingService = new \App\Services\BookingService();
            foreach ($overdueBookingIds as $bookingId) {
                $bookingService->changeStatus(
                    $bookingId,
                    'overdue',
                    'Automatic status change: rental became overdue because the return date/time was reached.'
                );
            }
        }
    }
    $_SESSION[$sessionKey] = true;
}

// ---------- KPI data ----------
$vehicleCounts = [];
$stmt = $pdo->query("SELECT status, COUNT(*) AS cnt FROM vehicles GROUP BY status");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $vehicleCounts[$row['status']] = (int)$row['cnt'];
}
$totalVehicles   = array_sum($vehicleCounts);
$activeVehicles  = $vehicleCounts['active'] ?? 0;
$maintVehicles   = $vehicleCounts['maintenance'] ?? 0;

$rentedStmt = $pdo->query("SELECT COUNT(DISTINCT vehicle_id) FROM bookings WHERE booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','overdue'))");
$rentedVehicles = (int)$rentedStmt->fetchColumn();
$availableVehicles = $activeVehicles - $rentedVehicles;

$todayPickupsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE pickup_date = CURDATE()");
$todayPickupsStmt->execute();
$todayPickups = (int)$todayPickupsStmt->fetchColumn();

$todayReturnsStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE return_date = CURDATE()");
$todayReturnsStmt->execute();
$todayReturns = (int)$todayReturnsStmt->fetchColumn();

$pendingStmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'pending')");
$pendingBookings = (int)$pendingStmt->fetchColumn();

$confirmedStmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'confirmed')");
$confirmedBookings = (int)$confirmedStmt->fetchColumn();

$overdueStmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'overdue')");
$overdueCount = (int)$overdueStmt->fetchColumn();

$activeRentalsStmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'active')");
$activeRentals = (int)$activeRentalsStmt->fetchColumn();

$completedStmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'completed')");
$completedCount = (int)$completedStmt->fetchColumn();

$collectedRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed'")->fetchColumn();

// Last 7 days collected revenue (in MAD)
$sevenDaysRevenue = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i day"));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed' AND DATE(paid_at) = :d");
    $stmt->execute(['d' => $date]);
    $sevenDaysRevenue[$date] = (float)$stmt->fetchColumn();
}

// Recent bookings (last 5)
$recentBookingsStmt = $pdo->query(
    "SELECT b.id, b.booking_reference, b.pickup_date, b.return_date, b.total_price, bs.display_name AS status_name,
            CONCAT(c.first_name,' ',c.last_name) AS customer_name,
            CONCAT(v.brand,' ',v.model) AS vehicle_name
     FROM bookings b
     JOIN booking_statuses bs ON b.booking_status_id = bs.id
     JOIN customers c ON b.customer_id = c.id
     JOIN vehicles v ON b.vehicle_id = v.id
     ORDER BY b.created_at DESC LIMIT 5"
);
$recentBookings = $recentBookingsStmt->fetchAll(PDO::FETCH_ASSOC);

// Fleet status for progress bars
$reservedStmt = $pdo->query("SELECT COUNT(DISTINCT vehicle_id) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name = 'confirmed')");
$reservedVehicles = (int)$reservedStmt->fetchColumn();
?>
<?php require_once __DIR__ . '/partials/header.php'; ?>
<?php require_once __DIR__ . '/partials/alerts.php'; ?>

<div class="dash-header">
    <div class="dash-header-left">
        <h2>Dashboard</h2>
        <p class="dash-subtitle">Overview of your rental business</p>
    </div>
    <div class="dash-header-right">
        <span class="dash-date"><?php echo date('l, F j, Y'); ?></span>
        <span class="dash-updated">Last updated just now</span>
    </div>
</div>

<!-- KPI Cards -->
<div class="dash-kpi-grid">
    <!-- Total Vehicles -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--info)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/>
                <circle cx="6.5" cy="16.5" r="2.5"/>
                <circle cx="16.5" cy="16.5" r="2.5"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Total Vehicles</div>
            <div class="kpi-number"><?php echo $totalVehicles; ?></div>
            <div class="kpi-sub">Fleet size</div>
        </div>
    </div>
    <!-- Available -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--success)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="16 10 11 15 8 12"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Available</div>
            <div class="kpi-number" style="color:var(--success)"><?php echo $availableVehicles; ?></div>
            <div class="kpi-sub"><?php echo $totalVehicles ? round(($availableVehicles/$totalVehicles)*100) : 0; ?>% of fleet</div>
        </div>
    </div>
    <!-- Rented (Active + Overdue) -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:#ea580c">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <line x1="22" y1="11" x2="16" y2="11"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Rented</div>
            <div class="kpi-number"><?php echo $rentedVehicles; ?></div>
            <div class="kpi-sub">Currently on rent</div>
        </div>
    </div>
    <!-- In Maintenance -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--warning)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">In Maintenance</div>
            <div class="kpi-number"><?php echo $maintVehicles; ?></div>
            <div class="kpi-sub">Needs attention</div>
        </div>
    </div>
    <!-- Today's Pickups -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--info)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                <line x1="16" y1="2" x2="16" y2="6"/>
                <line x1="8" y1="2" x2="8" y2="6"/>
                <line x1="3" y1="10" x2="21" y2="10"/>
                <line x1="12" y1="14" x2="12" y2="18"/>
                <line x1="9" y1="16" x2="15" y2="16"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Today's Pickups</div>
            <div class="kpi-number"><?php echo $todayPickups; ?></div>
            <div class="kpi-sub"><?php echo $todayPickups ? 'Scheduled' : 'No pickups today'; ?></div>
        </div>
    </div>
    <!-- Today's Returns -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--success)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="23 4 23 10 17 10"/>
                <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Today's Returns</div>
            <div class="kpi-number"><?php echo $todayReturns; ?></div>
            <div class="kpi-sub"><?php echo $todayReturns ? 'Expected' : 'No returns today'; ?></div>
        </div>
    </div>
    <!-- Pending Bookings -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:#8b5cf6">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect width="18" height="18" x="3" y="3" rx="2"/>
                <path d="M9 12h6"/>
                <path d="M12 9v6"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Pending Bookings</div>
            <div class="kpi-number"><?php echo $pendingBookings; ?></div>
            <div class="kpi-sub">Awaiting confirmation</div>
        </div>
    </div>
    <!-- Confirmed -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--info)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Confirmed</div>
            <div class="kpi-number"><?php echo $confirmedBookings; ?></div>
            <div class="kpi-sub">Upcoming rentals</div>
        </div>
    </div>
    <!-- Active Rentals -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:#10b981">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/>
                <circle cx="6.5" cy="16.5" r="2.5"/>
                <circle cx="16.5" cy="16.5" r="2.5"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Active Rentals</div>
            <div class="kpi-number"><?php echo $activeRentals; ?></div>
            <div class="kpi-sub">Currently out</div>
        </div>
    </div>
    <!-- Overdue -->
    <div class="dash-kpi-card" style="border-left: 3px solid var(--danger);">
        <span class="kpi-icon" style="color:var(--danger)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12 6 12 12 16 14"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Overdue</div>
            <div class="kpi-number" style="color:var(--danger)"><?php echo $overdueCount; ?></div>
            <div class="kpi-sub">Return date passed</div>
        </div>
    </div>
    <!-- Completed -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--text-muted)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="16 10 11 15 8 12"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Completed</div>
            <div class="kpi-number"><?php echo $completedCount; ?></div>
            <div class="kpi-sub">Finished rentals</div>
        </div>
    </div>
    <!-- Collected Revenue -->
    <div class="dash-kpi-card">
        <span class="kpi-icon" style="color:var(--accent-gold)">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="1" x2="12" y2="23"/>
                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </span>
        <div class="kpi-body">
            <div class="kpi-label">Collected Revenue</div>
            <div class="kpi-number" style="color:var(--accent-gold)"><?php echo formatCurrency($collectedRevenue); ?></div>
            <div class="kpi-sub">Actual payments received</div>
        </div>
    </div>
</div>

<!-- Revenue Chart + Rental Activity -->
<div class="dash-analytics-row">
    <div class="dash-card dash-card-revenue">
        <div class="card-header">
            <h3>Revenue Overview</h3>
            <span class="card-total"><?php echo formatCurrency($collectedRevenue); ?></span>
        </div>
        <div class="revenue-chart">
            <?php
            $maxVal = max(max($sevenDaysRevenue), 1);
            foreach ($sevenDaysRevenue as $date => $val):
                $height = round(($val / $maxVal) * 100);
                $day = date('D', strtotime($date));
            ?>
                <div class="chart-bar-item">
                    <div class="chart-bar" style="height:<?php echo $height; ?>%" title="<?php echo formatCurrency($val); ?>"></div>
                    <span class="chart-label"><?php echo $day; ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="dash-card dash-card-activity">
        <h3>Rental Activity</h3>
        <div class="activity-list">
            <div class="activity-item">
                <span class="act-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/>
                        <circle cx="6.5" cy="16.5" r="2.5"/>
                        <circle cx="16.5" cy="16.5" r="2.5"/>
                    </svg>
                </span>
                <span class="act-label">Active Rentals</span>
                <span class="act-num"><?php echo $activeRentals; ?></span>
            </div>
            <div class="activity-item">
                <span class="act-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <polyline points="12 6 12 12 16 14"/>
                    </svg>
                </span>
                <span class="act-label">Overdue</span>
                <span class="act-num" style="color:var(--danger)"><?php echo $overdueCount; ?></span>
            </div>
            <div class="activity-item">
                <span class="act-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </span>
                <span class="act-label">Upcoming Pickups</span>
                <span class="act-num"><?php echo $confirmedBookings + $pendingBookings; ?></span>
            </div>
            <div class="activity-item">
                <span class="act-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"/>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                    </svg>
                </span>
                <span class="act-label">Today's Returns</span>
                <span class="act-num"><?php echo $todayReturns; ?></span>
            </div>
            <div class="activity-item">
                <span class="act-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2"/>
                        <path d="M9 12h6"/>
                    </svg>
                </span>
                <span class="act-label">Pending Bookings</span>
                <span class="act-num"><?php echo $pendingBookings; ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Recent Bookings -->
<div class="dash-card dash-card-bookings">
    <div class="card-header">
        <h3>Recent Bookings</h3>
        <a href="bookings/index.php" class="btn btn-sm">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Pickup</th>
                    <th>Return</th>
                    <th>Status</th>
                    <th>Amount</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentBookings as $b): ?>
                <tr>
                    <td><?php echo e($b['booking_reference']); ?></td>
                    <td><?php echo e($b['customer_name']); ?></td>
                    <td><?php echo e($b['vehicle_name']); ?></td>
                    <td><?php echo e(date('M d', strtotime($b['pickup_date']))); ?></td>
                    <td><?php echo e(date('M d', strtotime($b['return_date']))); ?></td>
                    <td><span class="status-badge status-<?php echo strtolower($b['status_name']); ?>"><?php echo e($b['status_name']); ?></span></td>
                    <td><?php echo formatCurrency($b['total_price']); ?></td>
                    <td><a href="bookings/view.php?id=<?php echo $b['id']; ?>" class="btn btn-sm">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg> View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($recentBookings)): ?>
                <tr><td colspan="8" class="empty-row">No bookings yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Fleet Status + Quick Actions -->
<div class="dash-bottom-row">
    <div class="dash-card dash-fleet">
        <h3>Fleet Status</h3>
        <div class="fleet-bars">
            <?php
            $statuses = [
                'Available'    => ['count' => $availableVehicles, 'total' => $totalVehicles, 'color' => 'var(--success)'],
                'Rented'       => ['count' => $rentedVehicles, 'total' => $totalVehicles, 'color' => '#ea580c'],
                'Maintenance'  => ['count' => $maintVehicles, 'total' => $totalVehicles, 'color' => 'var(--warning)'],
                'Reserved'     => ['count' => $reservedVehicles, 'total' => $totalVehicles, 'color' => 'var(--info)'],
            ];
            foreach ($statuses as $name => $data):
                $percent = $data['total'] ? round(($data['count']/$data['total'])*100) : 0;
            ?>
                <div class="fleet-item">
                    <div class="fleet-label"><?php echo $name; ?></div>
                    <div class="fleet-bar-track">
                        <div class="fleet-bar-fill" style="width:<?php echo $percent; ?>%; background:<?php echo $data['color']; ?>"></div>
                    </div>
                    <div class="fleet-count"><?php echo $data['count']; ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="dash-card dash-actions">
        <h3>Quick Actions</h3>
        <div class="actions-grid">
            <a href="vehicles/create.php" class="action-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="16"/>
                    <line x1="8" y1="12" x2="16" y2="12"/>
                </svg> Add Vehicle
            </a>
            <a href="bookings/create.php" class="action-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="12" y1="8" x2="12" y2="16"/>
                    <line x1="8" y1="12" x2="16" y2="12"/>
                </svg> New Booking
            </a>
            <a href="customers/create.php" class="action-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <line x1="19" y1="8" x2="19" y2="14"/>
                    <line x1="22" y1="11" x2="16" y2="11"/>
                </svg> Add Customer
            </a>
            <a href="reports/index.php" class="action-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="20" x2="18" y2="10"/>
                    <line x1="12" y1="20" x2="12" y2="4"/>
                    <line x1="6" y1="20" x2="6" y2="14"/>
                </svg> View Reports
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>