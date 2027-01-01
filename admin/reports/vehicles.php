<?php
$pageTitle = 'Vehicle Utilisation Report';
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requirePermission('reports.view');

$pdo = Database::getConnection();
$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

$dateFrom = get('date_from', date('Y-m-01'));
$dateTo   = get('date_to', date('Y-m-d'));
$status   = get('status', 'all');
$page     = max(1, (int)get('page', 1));
$perPage  = 15;

$vehicleWhere = '';
$params = [];
if ($status !== 'all') {
    $vehicleWhere = "WHERE v.status = :vstatus";
    $params['vstatus'] = $status;
}

// Total vehicles
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM vehicles v $vehicleWhere");
$countStmt->execute($params);
$totalVehicles = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalVehicles / $perPage);
$offset = ($page-1)*$perPage;

// Vehicle utilisation data
$sql = "SELECT v.id, v.brand, v.model, v.registration_number, v.status, v.daily_price,
               COUNT(b.id) AS booking_count,
               COALESCE(SUM(DATEDIFF(b.return_date, b.pickup_date)),0) AS total_days,
               COALESCE(SUM(b.total_price),0) AS total_revenue
        FROM vehicles v
        LEFT JOIN bookings b ON v.id = b.vehicle_id AND b.pickup_date >= :dfrom AND b.pickup_date <= :dto AND b.booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))
        $vehicleWhere
        GROUP BY v.id
        ORDER BY booking_count DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':dfrom', $dateFrom);
$stmt->bindValue(':dto', $dateTo);
foreach ($params as $k=>$v) $stmt->bindValue(":$k", $v);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fleet summary
$summaryStmt = $pdo->prepare("SELECT COUNT(DISTINCT b.vehicle_id) AS rented, COALESCE(SUM(DATEDIFF(b.return_date, b.pickup_date)),0) AS total_days, COALESCE(SUM(b.total_price),0) AS total_revenue FROM bookings b WHERE b.pickup_date >= :dfrom AND b.pickup_date <= :dto AND b.booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))");
$summaryStmt->execute(['dfrom'=>$dateFrom,'dto'=>$dateTo]);
$fleetSummary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

$periodDays = max(1, (strtotime($dateTo) - strtotime($dateFrom)) / 86400 + 1);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* reuse same styles */
    .report-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
    .report-header h2 { font-size: 1.8rem; font-weight: 700; margin-bottom: 0.25rem; }
    .report-subtitle { color: var(--text-secondary); font-size: 0.95rem; }
    .filter-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1rem 1.5rem; margin-bottom: 2rem; box-shadow: var(--shadow-sm); }
    .filter-card form { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; }
    .filter-card label { font-size: 0.85rem; color: var(--text-secondary); margin-right: 0.25rem; }
    .filter-card input, .filter-card select { padding: 0.5rem; border: 1px solid var(--border); border-radius: var(--radius-sm); background: var(--bg-card); color: var(--text-primary); }
    .kpi-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .kpi-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 1.2rem 1.5rem; box-shadow: var(--shadow-sm); }
    .kpi-card .kpi-label { font-size: 0.8rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 0.25rem; }
    .kpi-card .kpi-value { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); line-height: 1.2; }
    .table-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius-md); box-shadow: var(--shadow-sm); overflow: hidden; margin-bottom: 2rem; }
    .table-card table { width: 100%; border-collapse: collapse; }
    .table-card th, .table-card td { padding: 0.8rem 1rem; text-align: left; border-bottom: 1px solid var(--border-light); font-size: 0.9rem; }
    .table-card th { background: var(--surface-hover); color: var(--text-secondary); text-transform: uppercase; font-weight: 600; font-size: 0.8rem; }
    .table-card tbody tr:hover { background: var(--surface-hover); }
    .pagination-row { display: flex; justify-content: space-between; align-items: center; padding: 0.8rem 1rem; border-top: 1px solid var(--border-light); }
    .pagination-row .pagination { display: flex; gap: 0.3rem; }
    .pagination-row .pagination a { padding: 0.4rem 0.8rem; background: var(--bg-card); border: 1px solid var(--border); border-radius: 4px; color: var(--text-secondary); text-decoration: none; }
    .pagination-row .pagination a.active { background: var(--primary); color: #fff; border-color: var(--primary); }
    .progress-bar { height: 8px; background: var(--surface-hover); border-radius: 4px; overflow: hidden; }
    .progress-fill { height: 100%; border-radius: 4px; background: var(--primary); }
</style>

<div class="report-header">
    <div>
        <h2>Vehicle Utilisation Report</h2>
        <p class="report-subtitle">Fleet performance, usage, and utilisation metrics</p>
    </div>
    <a href="<?php echo APP_URL; ?>/admin/reports/index.php" class="btn btn-secondary btn-sm">← Back to Reports</a>
</div>

<div class="filter-card">
    <form method="GET" action="">
        <label>From</label> <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>">
        <label>To</label>   <input type="date" name="date_to" value="<?php echo e($dateTo); ?>">
        <label>Status</label>
        <select name="status">
            <option value="all" <?php echo $status==='all'?'selected':''; ?>>All</option>
            <option value="active" <?php echo $status==='active'?'selected':''; ?>>Active</option>
            <option value="maintenance" <?php echo $status==='maintenance'?'selected':''; ?>>Maintenance</option>
            <option value="inactive" <?php echo $status==='inactive'?'selected':''; ?>>Inactive</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <a href="vehicles.php" class="btn btn-link btn-sm">Reset</a>
    </form>
</div>

<div class="kpi-row">
    <div class="kpi-card">
        <div class="kpi-label">Vehicles Rented</div>
        <div class="kpi-value"><?php echo (int)$fleetSummary['rented']; ?> / <?php echo $totalVehicles; ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total Rental Days</div>
        <div class="kpi-value"><?php echo (int)$fleetSummary['total_days']; ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Fleet Revenue</div>
        <div class="kpi-value"><?php echo $currencySymbol . number_format((float)$fleetSummary['total_revenue'],2); ?></div>
    </div>
</div>

<div class="table-card">
    <table>
        <thead><tr><th>Vehicle</th><th>Registration</th><th>Status</th><th>Bookings</th><th>Days</th><th>Utilisation</th><th>Revenue</th></tr></thead>
        <tbody>
            <?php foreach ($vehicles as $v): 
                $utilPercent = $periodDays ? min(round(($v['total_days']/$periodDays)*100,1),100) : 0;
            ?>
            <tr>
                <td><?php echo e($v['brand'].' '.$v['model']); ?></td>
                <td><?php echo e($v['registration_number']); ?></td>
                <td><span class="status-badge status-<?php echo e($v['status']); ?>"><?php echo ucfirst($v['status']); ?></span></td>
                <td><?php echo (int)$v['booking_count']; ?></td>
                <td><?php echo (int)$v['total_days']; ?></td>
                <td>
                    <div class="progress-bar" style="width:120px;">
                        <div class="progress-fill" style="width:<?php echo $utilPercent; ?>%;"></div>
                    </div>
                    <?php echo $utilPercent; ?>%
                </td>
                <td><?php echo $currencySymbol . number_format((float)$v['total_revenue'],2); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($vehicles)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:2rem;">No vehicles found.</td></tr>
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