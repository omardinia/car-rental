<?php
$pageTitle = 'Cancellation Statistics';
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
$source   = get('source', '');
$page     = max(1, (int)get('page', 1));
$perPage  = 15;

// Totals
$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE booking_status_id = (SELECT id FROM booking_statuses WHERE name='cancelled') AND pickup_date >= :from AND pickup_date <= :to");
$totalStmt->execute(['from'=>$dateFrom,'to'=>$dateTo]);
$totalCancelled = (int)$totalStmt->fetchColumn();

// Cancellation rate
$rateStmt = $pdo->prepare("SELECT SUM(CASE WHEN booking_status_id = (SELECT id FROM booking_statuses WHERE name='cancelled') THEN 1 ELSE 0 END) AS cancelled, COUNT(*) AS total FROM bookings WHERE pickup_date >= :from AND pickup_date <= :to");
$rateStmt->execute(['from'=>$dateFrom,'to'=>$dateTo]);
$rateRow = $rateStmt->fetch(PDO::FETCH_ASSOC);
$cancellationRate = $rateRow['total'] ? round(($rateRow['cancelled'] / $rateRow['total'])*100,1) : 0;

// Cancelled bookings list
$where = "WHERE b.booking_status_id = (SELECT id FROM booking_statuses WHERE name='cancelled')";
$params = [];
if ($dateFrom) { $where .= " AND b.pickup_date >= :dfrom"; $params['dfrom'] = $dateFrom; }
if ($dateTo)   { $where .= " AND b.pickup_date <= :dto"; $params['dto'] = $dateTo; }
if ($source)   { $where .= " AND b.source = :src"; $params['src'] = $source; }

$countSql = "SELECT COUNT(*) FROM bookings b $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalRows / $perPage);
$offset = ($page-1)*$perPage;

$sql = "SELECT b.id, b.booking_reference, b.pickup_date, b.return_date, b.total_price, b.source,
               CONCAT(c.first_name,' ',c.last_name) AS customer_name,
               CONCAT(v.brand,' ',v.model) AS vehicle_name,
               (SELECT bsh.reason FROM booking_status_history bsh WHERE bsh.booking_id = b.id AND bsh.new_status_id = (SELECT id FROM booking_statuses WHERE name='cancelled') ORDER BY bsh.created_at DESC LIMIT 1) AS cancel_reason,
               (SELECT u.username FROM booking_status_history bsh LEFT JOIN users u ON bsh.changed_by = u.id WHERE bsh.booking_id = b.id AND bsh.new_status_id = (SELECT id FROM booking_statuses WHERE name='cancelled') ORDER BY bsh.created_at DESC LIMIT 1) AS cancelled_by
        FROM bookings b
        JOIN customers c ON b.customer_id = c.id
        JOIN vehicles v ON b.vehicle_id = v.id
        $where
        ORDER BY b.created_at DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $k=>$v) $stmt->bindValue(":$k", $v);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$cancellations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* reuse same styles as previous reports */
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
</style>

<div class="report-header">
    <div>
        <h2>Cancellation Statistics</h2>
        <p class="report-subtitle">Cancellation overview and detailed records</p>
    </div>
    <a href="<?php echo APP_URL; ?>/admin/reports/index.php" class="btn btn-secondary btn-sm">← Back to Reports</a>
</div>

<div class="filter-card">
    <form method="GET" action="">
        <label>From</label> <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>">
        <label>To</label>   <input type="date" name="date_to" value="<?php echo e($dateTo); ?>">
        <label>Source</label>
        <select name="source">
            <option value="">All</option>
            <option value="website" <?php echo $source==='website'?'selected':''; ?>>Website</option>
            <option value="admin" <?php echo $source==='admin'?'selected':''; ?>>Admin</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <a href="cancellations.php" class="btn btn-link btn-sm">Reset</a>
    </form>
</div>

<div class="kpi-row">
    <div class="kpi-card">
        <div class="kpi-label">Cancelled Bookings</div>
        <div class="kpi-value"><?php echo $totalCancelled; ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Cancellation Rate</div>
        <div class="kpi-value"><?php echo $cancellationRate; ?>%</div>
    </div>
</div>

<div class="table-card">
    <table>
        <thead><tr><th>Reference</th><th>Customer</th><th>Vehicle</th><th>Dates</th><th>Source</th><th>Reason</th><th>Cancelled By</th></tr></thead>
        <tbody>
            <?php foreach ($cancellations as $c): ?>
            <tr>
                <td><?php echo e($c['booking_reference']); ?></td>
                <td><?php echo e($c['customer_name']); ?></td>
                <td><?php echo e($c['vehicle_name']); ?></td>
                <td><?php echo e($c['pickup_date'].' → '.$c['return_date']); ?></td>
                <td><?php echo ucfirst($c['source']); ?></td>
                <td><?php echo e($c['cancel_reason']?:'—'); ?></td>
                <td><?php echo e($c['cancelled_by']?:'System'); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($cancellations)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:2rem;">No cancellations found for selected period.</td></tr>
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