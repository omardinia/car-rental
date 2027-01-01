<?php
/**
 * Admin Reports – Revenue (with Collected / Outstanding)
 */
$pageTitle = 'Revenue Report';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requirePermission('reports.view');

$pdo = Database::getConnection();
$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

// Filters
$dateFrom = get('date_from', date('Y-m-01'));
$dateTo   = get('date_to', date('Y-m-d'));
$groupBy  = get('group', 'day');
if (!in_array($groupBy, ['day','month','year'])) $groupBy = 'day';
$page    = max(1, (int)get('page', 1));
$perPage = 20;

// Total revenue in period
$totalStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(total_price),0)
     FROM bookings
     WHERE booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))
       AND pickup_date >= :from AND pickup_date <= :to"
);
$totalStmt->execute(['from'=>$dateFrom,'to'=>$dateTo]);
$totalRevenue = (float)$totalStmt->fetchColumn();

// Average revenue
$avgStmt = $pdo->prepare(
    "SELECT COALESCE(AVG(total_price),0)
     FROM bookings
     WHERE booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))
       AND pickup_date >= :from AND pickup_date <= :to"
);
$avgStmt->execute(['from'=>$dateFrom,'to'=>$dateTo]);
$avgRevenue = (float)$avgStmt->fetchColumn();

// Number of bookings in period
$countStmt = $pdo->prepare(
    "SELECT COUNT(*)
     FROM bookings
     WHERE booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))
       AND pickup_date >= :from AND pickup_date <= :to"
);
$countStmt->execute(['from'=>$dateFrom,'to'=>$dateTo]);
$bookingCount = (int)$countStmt->fetchColumn();

// --- NEW: Collected Revenue ---
$collectedStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(p.amount), 0)
     FROM payments p
     JOIN bookings b ON p.booking_id = b.id
     WHERE p.status = 'completed'
       AND b.pickup_date >= :from
       AND b.pickup_date <= :to
       AND b.booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))"
);
$collectedStmt->execute(['from' => $dateFrom, 'to' => $dateTo]);
$collectedRevenue = (float)$collectedStmt->fetchColumn();
$outstandingRevenue = max(0, $totalRevenue - $collectedRevenue);

// Grouped revenue data for chart / table (unchanged)
$selectExpr = "DATE(pickup_date) AS period";
$groupExpr  = "DATE(pickup_date)";
if ($groupBy === 'month') {
    $selectExpr = "DATE_FORMAT(pickup_date,'%Y-%m') AS period";
    $groupExpr  = "DATE_FORMAT(pickup_date,'%Y-%m')";
} elseif ($groupBy === 'year') {
    $selectExpr = "YEAR(pickup_date) AS period";
    $groupExpr  = "YEAR(pickup_date)";
}

$countSql = "SELECT COUNT(DISTINCT $groupExpr) FROM bookings WHERE booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed')) AND pickup_date >= :from AND pickup_date <= :to";
$countAll = $pdo->prepare($countSql);
$countAll->execute(['from'=>$dateFrom,'to'=>$dateTo]);
$totalPeriods = (int)$countAll->fetchColumn();
$totalPages = ceil($totalPeriods / $perPage);
$offset = ($page-1)*$perPage;

$dataSql = "SELECT $selectExpr, COUNT(id) AS booking_count, SUM(total_price) AS revenue
            FROM bookings
            WHERE booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))
              AND pickup_date >= :from AND pickup_date <= :to
            GROUP BY $groupExpr
            ORDER BY period DESC
            LIMIT :limit OFFSET :offset";
$dataStmt = $pdo->prepare($dataSql);
$dataStmt->bindValue(':from', $dateFrom);
$dataStmt->bindValue(':to', $dateTo);
$dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$dataStmt->execute();
$rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare chart data
$revenueValues = array_reverse(array_column($rows, 'revenue'));
$maxVal = !empty($revenueValues) ? max($revenueValues) : 1;
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
/* reuse existing styles */
.report-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
.report-header h2 { font-size: 1.8rem; font-weight: 700; margin-bottom: 0.25rem; }
.report-subtitle { color: var(--text-secondary); font-size: 0.95rem; }
.filter-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1rem 1.5rem; margin-bottom: 2rem; box-shadow: var(--shadow-sm); }
.filter-card form { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; }
.filter-card label { font-size: 0.85rem; color: var(--text-secondary); margin-right: 0.25rem; }
.filter-card input, .filter-card select { padding: 0.5rem; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-primary); }
.kpi-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
.kpi-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1.2rem 1.5rem; box-shadow: var(--shadow-sm); }
.kpi-card .kpi-label { font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.25rem; }
.kpi-card .kpi-value { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); line-height: 1.2; }
.chart-container { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 2rem; box-shadow: var(--shadow-sm); }
.chart-container h3 { margin-bottom: 1rem; font-weight: 600; }
.bar-chart { display: flex; align-items: flex-end; gap: 0.5rem; height: 200px; }
.bar-item { flex: 1; display: flex; flex-direction: column; align-items: center; }
.bar { width: 100%; max-width: 40px; background: var(--primary); border-radius: 4px 4px 0 0; transition: height 0.3s; }
.bar-label { margin-top: 0.25rem; font-size: 0.7rem; color: var(--text-muted); text-align: center; }
.table-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 2rem; }
.table-card table { width: 100%; border-collapse: collapse; }
.table-card th, .table-card td { padding: 0.8rem 1rem; text-align: left; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; }
.table-card th { background: var(--surface-hover); color: var(--text-secondary); text-transform: uppercase; font-weight: 600; font-size: 0.8rem; }
.table-card tbody tr:hover { background: var(--surface-hover); }
.pagination-row { display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 1rem; border-top: 1px solid var(--border-light); }
.pagination-row .pagination { display: flex; gap: 0.3rem; }
.pagination-row .pagination a { padding: 0.4rem 0.8rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px; color: var(--text-secondary); text-decoration: none; }
.pagination-row .pagination a.active { background: var(--primary); color: #fff; border-color: var(--primary); }
</style>

<div class="report-header">
    <div>
        <h2>Revenue Report</h2>
        <p class="report-subtitle">Detailed revenue analysis and performance over time</p>
    </div>
</div>

<!-- Filter Bar -->
<div class="filter-card">
    <form method="GET" action="">
        <label>From</label>
        <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>">
        <label>To</label>
        <input type="date" name="date_to" value="<?php echo e($dateTo); ?>">
        <label>Group by</label>
        <select name="group">
            <option value="day" <?php echo $groupBy==='day'?'selected':''; ?>>Day</option>
            <option value="month" <?php echo $groupBy==='month'?'selected':''; ?>>Month</option>
            <option value="year" <?php echo $groupBy==='year'?'selected':''; ?>>Year</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <a href="revenue.php" class="btn btn-link btn-sm">Reset</a>
    </form>
</div>

<!-- Existing KPI Cards -->
<div class="kpi-row">
    <div class="kpi-card">
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-value"><?php echo $currencySymbol . number_format($totalRevenue, 2); ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Average Revenue</div>
        <div class="kpi-value"><?php echo $currencySymbol . number_format($avgRevenue, 2); ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Bookings</div>
        <div class="kpi-value"><?php echo $bookingCount; ?></div>
    </div>
</div>

<!-- NEW: Collected / Outstanding KPI Cards -->
<div class="kpi-row">
    <div class="kpi-card">
        <div class="kpi-label">Collected Revenue</div>
        <div class="kpi-value" style="color:var(--success);"><?php echo $currencySymbol . number_format($collectedRevenue, 2); ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Outstanding</div>
        <div class="kpi-value" style="color:var(--danger);"><?php echo $currencySymbol . number_format($outstandingRevenue, 2); ?></div>
    </div>
</div>

<!-- Revenue Chart (unchanged) -->
<div class="chart-container">
    <h3>Revenue Over Time</h3>
    <?php if (!empty($revenueValues)): ?>
        <div class="bar-chart">
            <?php foreach ($revenueValues as $val):
                $height = round(($val / $maxVal) * 100);
            ?>
                <div class="bar-item">
                    <div class="bar" style="height:<?php echo $height; ?>%;"></div>
                    <div class="bar-label"><?php echo $currencySymbol . number_format($val,0); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align:center; padding:2rem; color:var(--text-muted);">
            <svg viewBox="0 0 24 24" width="48" height="48" stroke="currentColor" stroke-width="1.5" fill="none" style="margin-bottom:1rem;">
                <line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>
            </svg>
            <p>No revenue data available for this period. Try a different date range.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Detailed Table (unchanged) -->
<div class="table-card">
    <table>
        <thead>
            <tr><th>Period</th><th>Bookings</th><th>Revenue</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
            <tr>
                <td><?php echo e($row['period']); ?></td>
                <td><?php echo (int)$row['booking_count']; ?></td>
                <td><?php echo $currencySymbol . number_format((float)$row['revenue'],2); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
                <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:2rem;">No data for selected period.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php if ($totalPages > 1): ?>
        <div class="pagination-row">
            <div class="pagination">
                <?php $baseParams = $_GET; unset($baseParams['page']); ?>
                <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($baseParams, ['page'=>$page-1])); ?>">&laquo;</a>
                <?php endif; ?>
                <?php for ($i=1; $i<=$totalPages; $i++): ?>
                    <a href="?<?php echo http_build_query(array_merge($baseParams, ['page'=>$i])); ?>" class="<?php echo $i===$page?'active':''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($baseParams, ['page'=>$page+1])); ?>">&raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>