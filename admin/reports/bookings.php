<?php
$pageTitle = 'Bookings Report';
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';

use App\Repositories\BookingRepository;

requireLogin();
requirePermission('reports.view');

$bookingRepo = new BookingRepository();
$pdo = Database::getConnection();
$currencySymbol = defined('CURRENCY_SYMBOL') ? CURRENCY_SYMBOL : '$';

$dateFrom   = get('date_from', date('Y-m-01'));
$dateTo     = get('date_to', date('Y-m-d'));
$statusId   = get('status_id', '');
$source     = get('source', '');
$page       = max(1, (int)get('page', 1));
$perPage    = 15;

$filters = [];
if ($dateFrom) $filters['date_from'] = $dateFrom;
if ($dateTo)   $filters['date_to']   = $dateTo;
if ($statusId) $filters['booking_status_id'] = (int)$statusId;
if ($source)   $filters['source'] = $source;

$result = $bookingRepo->getAll($filters, $page, $perPage, 'pickup_date', 'desc');
$bookings   = $result['bookings'];
$total      = $result['total'];
$totalPages = ceil($total / $perPage);

// Summary counts per status
$summaryStmt = $pdo->prepare("SELECT bs.display_name, COUNT(b.id) AS cnt FROM booking_statuses bs LEFT JOIN bookings b ON b.booking_status_id = bs.id AND b.pickup_date >= :from AND b.pickup_date <= :to GROUP BY bs.id, bs.display_name ORDER BY bs.sort_order");
$summaryStmt->execute(['from'=>$dateFrom, 'to'=>$dateTo]);
$statusSummary = $summaryStmt->fetchAll(PDO::FETCH_KEY_PAIR);

$statuses = $pdo->query("SELECT id, display_name FROM booking_statuses ORDER BY sort_order")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* reuse same .report-header, .filter-card, .kpi-row, .kpi-card, .table-card styles as in revenue */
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
        <h2>Bookings Report</h2>
        <p class="report-subtitle">Booking statistics and detailed records</p>
    </div>
    <a href="<?php echo APP_URL; ?>/admin/reports/index.php" class="btn btn-secondary btn-sm">← Back to Reports</a>
</div>

<div class="filter-card">
    <form method="GET" action="">
        <label>From</label> <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>">
        <label>To</label>   <input type="date" name="date_to" value="<?php echo e($dateTo); ?>">
        <label>Status</label>
        <select name="status_id">
            <option value="">All</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?php echo $s['id']; ?>" <?php echo ($statusId==$s['id'])?'selected':''; ?>><?php echo e($s['display_name']); ?></option>
            <?php endforeach; ?>
        </select>
        <label>Source</label>
        <select name="source">
            <option value="">All</option>
            <option value="website" <?php echo $source==='website'?'selected':''; ?>>Website</option>
            <option value="admin" <?php echo $source==='admin'?'selected':''; ?>>Admin</option>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Apply</button>
        <a href="bookings.php" class="btn btn-link btn-sm">Reset</a>
    </form>
</div>

<div class="kpi-row">
    <?php foreach ($statusSummary as $name => $count): ?>
        <div class="kpi-card">
            <div class="kpi-label"><?php echo e($name); ?></div>
            <div class="kpi-value"><?php echo (int)$count; ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="table-card">
    <table>
        <thead>
            <tr><th>Reference</th><th>Vehicle</th><th>Customer</th><th>Pickup</th><th>Return</th><th>Total</th><th>Status</th><th>Source</th></tr>
        </thead>
        <tbody>
            <?php foreach ($bookings as $b):
                $vName = ''; $cName = '';
                $v = $pdo->prepare("SELECT CONCAT(brand,' ',model) AS name FROM vehicles WHERE id=:id");
                $v->execute(['id'=>$b->getVehicleId()]); $vName = $v->fetchColumn()?:'N/A';
                $c = $pdo->prepare("SELECT CONCAT(first_name,' ',last_name) AS name FROM customers WHERE id=:id");
                $c->execute(['id'=>$b->getCustomerId()]); $cName = $c->fetchColumn()?:'N/A';
                $statusName = '';
                foreach ($statuses as $s) if ($s['id']==$b->getBookingStatusId()) { $statusName = $s['display_name']; break; }
            ?>
            <tr>
                <td><?php echo e($b->getBookingReference()); ?></td>
                <td><?php echo e($vName); ?></td>
                <td><?php echo e($cName); ?></td>
                <td><?php echo e($b->getPickupDate()); ?></td>
                <td><?php echo e($b->getReturnDate()); ?></td>
                <td><?php echo $currencySymbol . number_format($b->getTotalPrice(),2); ?></td>
                <td><span class="status-badge status-<?php echo strtolower(str_replace(' ','',$statusName)); ?>"><?php echo e($statusName); ?></span></td>
                <td><?php echo ucfirst($b->getSource()); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($bookings)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:2rem;">No bookings found.</td></tr>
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