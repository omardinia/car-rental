<?php
$pageTitle = 'Customer Activity Report';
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
$verification = get('verification', '');
$page    = max(1, (int)get('page', 1));
$perPage = 15;

// Summary counts
$totalCustStmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE created_at >= :from AND created_at <= :to");
$totalCustStmt->execute(['from'=>$dateFrom.' 00:00:00', 'to'=>$dateTo.' 23:59:59']);
$totalCustomers = (int)$totalCustStmt->fetchColumn();

$activeCustStmt = $pdo->prepare("SELECT COUNT(DISTINCT customer_id) FROM bookings WHERE pickup_date >= :from AND pickup_date <= :to AND booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))");
$activeCustStmt->execute(['from'=>$dateFrom, 'to'=>$dateTo]);
$activeCustomers = (int)$activeCustStmt->fetchColumn();

// Customer list with booking counts
$where = 'WHERE 1=1';
$params = [];
if ($verification) { $where .= ' AND c.verification_status = :ver'; $params['ver'] = $verification; }

$countSql = "SELECT COUNT(*) FROM customers c $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = ceil($totalRows / $perPage);
$offset = ($page-1)*$perPage;

$sql = "SELECT c.id, c.first_name, c.last_name, c.email, c.verification_status, c.status, c.created_at,
               COUNT(b.id) AS booking_count, COALESCE(SUM(b.total_price),0) AS total_revenue
        FROM customers c
        LEFT JOIN bookings b ON c.id = b.customer_id AND b.pickup_date >= :dfrom AND b.pickup_date <= :dto AND b.booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ('active','completed'))
        $where
        GROUP BY c.id, c.first_name, c.last_name, c.email, c.verification_status, c.status, c.created_at
        ORDER BY booking_count DESC, c.created_at DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':dfrom', $dateFrom);
$stmt->bindValue(':dto', $dateTo);
foreach ($params as $k=>$v) $stmt->bindValue(":$k", $v);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* reuse same report-header, filter-card, kpi-row, table-card */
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
        <h2>Customer Activity Report</h2>
        <p class="report-subtitle">Customer overview, booking activity, and revenue</p>
    </div>
    <a href="<?php echo APP_URL; ?>/admin/reports/index.php" class="btn btn-secondary btn-sm">← Back to Reports</a>
</div>

<div class="filter-card">
    <form method="GET" action="">
        <label>From</label> <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>">
        <label>To</label>   <input type="date" name="date_to" value="<?php echo e($dateTo); ?>">
        <label>Verification</label>
        <select name="verification">
            <option value="">All</option>
            <option value="verified" <?php echo $verification==='verified'?'selected':''; ?>>Verified</option>
            <option value="pending"  <?php echo $verification==='pending'?'selected':''; ?>>Pending</option>
            <option value="rejected" <?php echo $verification==='rejected'?'selected':''; ?>>Rejected</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <a href="customers.php" class="btn btn-link btn-sm">Reset</a>
    </form>
</div>

<div class="kpi-row">
    <div class="kpi-card">
        <div class="kpi-label">New Customers</div>
        <div class="kpi-value"><?php echo $totalCustomers; ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Active Customers</div>
        <div class="kpi-value"><?php echo $activeCustomers; ?></div>
    </div>
</div>

<div class="table-card">
    <table>
        <thead><tr><th>Customer</th><th>Email</th><th>Verification</th><th>Status</th><th>Bookings</th><th>Revenue</th></tr></thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?php echo e($c['first_name'].' '.$c['last_name']); ?></td>
                <td><?php echo e($c['email']); ?></td>
                <td><span class="verification-badge verification-<?php echo e($c['verification_status']); ?>"><?php echo ucfirst($c['verification_status']); ?></span></td>
                <td><span class="status-badge status-<?php echo e($c['status']); ?>"><?php echo ucfirst($c['status']); ?></span></td>
                <td><?php echo (int)$c['booking_count']; ?></td>
                <td><?php echo $currencySymbol . number_format((float)$c['total_revenue'],2); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($customers)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:2rem;">No customer data for selected period.</td></tr>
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