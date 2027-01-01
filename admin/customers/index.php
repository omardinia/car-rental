<?php
/**
 * Admin Customers List – Professional Redesign
 * Auto‑apply filters + polished Search UI
 */

$pageTitle = 'Customers';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Services\CustomerService;

// Authentication & authorization
requireLogin();
requirePermission('customers.view');

$customerService = new CustomerService();
$pdo = Database::getConnection();

// ----- Summary statistics -----
$totalCustomersStmt   = $pdo->query("SELECT COUNT(*) FROM customers");
$totalCustomers       = (int)$totalCustomersStmt->fetchColumn();

$activeCustomersStmt  = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'active'");
$activeCustomers      = (int)$activeCustomersStmt->fetchColumn();

$verifiedStmt         = $pdo->query("SELECT COUNT(*) FROM customers WHERE verification_status = 'verified'");
$verifiedCustomers    = (int)$verifiedStmt->fetchColumn();

$pendingStmt          = $pdo->query("SELECT COUNT(*) FROM customers WHERE verification_status = 'pending'");
$pendingCustomers     = (int)$pendingStmt->fetchColumn();

// ----- Filters / search / pagination -----
$search             = get('search', '');
$status             = get('status', '');
$verificationStatus = get('verification_status', '');
$page               = max(1, (int)get('page', 1));
$perPage            = 10;
$sortBy             = get('sort', 'id');
$order              = get('order', 'asc');

// Build filters
$filters = [];
if ($search !== '') $filters['search'] = $search;
if ($status !== '') $filters['status'] = $status;
if ($verificationStatus !== '') $filters['verification_status'] = $verificationStatus;

// Fetch customers
$result = $customerService->getCustomers($filters, $page, $perPage, $sortBy, $order);
$customers  = $result['customers'];
$total      = $result['total'];
$totalPages = ceil($total / $perPage);

// Preserve current query for sorting/pagination links
$currentParams = $_GET;
unset($currentParams['page'], $currentParams['sort'], $currentParams['order']);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* Customers page specific styles – consistent with Users/Pricing */
    .customers-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .customers-header h2 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    .customers-subtitle {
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

    /* Customers table card */
    .customers-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    .customers-table {
        width: 100%;
        border-collapse: collapse;
    }
    .customers-table th, .customers-table td {
        padding: 0.8rem 1rem;
        text-align: left;
        border-bottom: 1px solid var(--border-light);
        font-size: 0.9rem;
    }
    .customers-table th {
        background: var(--surface-hover);
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        font-size: 0.8rem;
    }
    .customers-table tbody tr:last-child td { border-bottom: none; }
    .customers-table tbody tr:hover { background: var(--surface-hover); }

    /* Verification badges */
    .verification-badge {
        display: inline-block;
        padding: 0.15rem 0.5rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid;
    }
    .verification-verified { background: rgba(22,163,74,0.15); color: var(--success); border-color: var(--success); }
    .verification-pending { background: rgba(59,130,246,0.15); color: var(--info); border-color: var(--info); }
    .verification-rejected { background: rgba(239,68,68,0.15); color: var(--danger); border-color: var(--danger); }

    /* Status badges */
    .status-badge {
        display: inline-block;
        padding: 0.15rem 0.5rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid;
    }
    .status-active { background: var(--success-bg); color: var(--success); border-color: var(--success); }
    .status-inactive { background: var(--danger-bg); color: var(--danger); border-color: var(--danger); }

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

<div class="customers-header">
    <div>
        <h2>Customers</h2>
        <p class="customers-subtitle">Manage customer records and verification</p>
    </div>
    <a href="create.php" class="btn-add">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Add Customer
    </a>
</div>

<!-- Statistics Cards -->
<div class="stats-row">
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $totalCustomers; ?></div>
            <div class="stat-label">Total Customers</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $activeCustomers; ?></div>
            <div class="stat-label">Active Customers</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="16 10 11 15 8 12"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $verifiedCustomers; ?></div>
            <div class="stat-label">Verified</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 12h6"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $pendingCustomers; ?></div>
            <div class="stat-label">Pending Verification</div>
        </div>
    </div>
</div>

<!-- Toolbar with auto‑submit and Search button -->
<form method="GET" action="" class="toolbar" id="filter-form">
    <div class="search-wrapper">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Search customers...">
        <button type="submit" class="search-btn">Search</button>
    </div>
    <select name="status" class="auto-submit">
        <option value="">All Status</option>
        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
    </select>
    <select name="verification_status" class="auto-submit">
        <option value="">All Verification</option>
        <option value="verified" <?php echo $verificationStatus === 'verified' ? 'selected' : ''; ?>>Verified</option>
        <option value="pending" <?php echo $verificationStatus === 'pending' ? 'selected' : ''; ?>>Pending</option>
        <option value="rejected" <?php echo $verificationStatus === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
    </select>
    <a href="index.php" class="btn btn-link btn-sm">Clear Filters</a>
</form>

<!-- Customers Table -->
<?php if (empty($customers)): ?>
    <div class="empty-state">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <p>No customers found. Try changing your search or filters, or add a new customer.</p>
        <a href="create.php" class="btn btn-primary">Add Customer</a>
    </div>
<?php else: ?>
    <div class="customers-card">
        <table class="customers-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Verification</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><?php echo $customer->getId(); ?></td>
                        <td><?php echo e($customer->getFirstName() . ' ' . $customer->getLastName()); ?></td>
                        <td><?php echo e($customer->getEmail()); ?></td>
                        <td><?php echo e($customer->getPhone() ?: '<span style="color:var(--text-muted)">—</span>'); ?></td>
                        <td>
                            <span class="verification-badge verification-<?php echo $customer->getVerificationStatus(); ?>">
                                <?php echo ucfirst($customer->getVerificationStatus()); ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?php echo $customer->getStatus(); ?>">
                                <?php echo ucfirst($customer->getStatus()); ?>
                            </span>
                        </td>
                        <td class="actions">
                            <a href="view.php?id=<?php echo $customer->getId(); ?>" title="View">
                                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </a>
                            <a href="edit.php?id=<?php echo $customer->getId(); ?>" title="Edit">
                                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
                            <a href="verification.php?id=<?php echo $customer->getId(); ?>" title="Verify">
                                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="16 10 11 15 8 12"/></svg>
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
// Auto‑submit on select/date change
document.querySelectorAll('#filter-form .auto-submit').forEach(el => {
    el.addEventListener('change', () => document.getElementById('filter-form').submit());
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>