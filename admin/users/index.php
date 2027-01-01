<?php
/**
 * Admin Users List – Modern Professional Redesign
 * Auto‑apply filters + polished Search UI
 * Now with Delete User modal.
 */

$pageTitle = 'Users';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../app/Services/UserService.php';

use App\Services\UserService;

// Authentication & authorization
requireLogin();
requirePermission('users.view');

$userService = new UserService();
$pdo = Database::getConnection();

// ---------- Summary statistics ----------
$totalUsersStmt     = $pdo->query("SELECT COUNT(*) FROM users");
$totalUsers         = (int)$totalUsersStmt->fetchColumn();

$activeUsersStmt    = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'");
$activeUsers        = (int)$activeUsersStmt->fetchColumn();

$adminCountStmt     = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 1"); // admin role
$adminCount         = (int)$adminCountStmt->fetchColumn();

$inactiveUsersStmt  = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'inactive'");
$inactiveUsers      = (int)$inactiveUsersStmt->fetchColumn();

// ---------- Filter / search / pagination ----------
$search = get('search', '');
$status = get('status', '');
$roleId = get('role_id', '');
$page   = max(1, (int)get('page', 1));
$perPage = 10;
$sortBy  = get('sort', 'id');
$order   = get('order', 'asc');

$filters = [];
if ($search !== '') $filters['search'] = $search;
if ($status !== '') $filters['status'] = $status;
if ($roleId !== '') $filters['role_id'] = $roleId;

$result = $userService->getUsers($filters, $page, $perPage, $sortBy, $order);
$users       = $result['users'];
$total       = $result['total'];
$totalPages  = ceil($total / $perPage);

// Roles for dropdown / badge
$roleStmt = $pdo->query("SELECT id, name FROM roles ORDER BY id");
$roles    = $roleStmt->fetchAll(PDO::FETCH_ASSOC);
$roleNames = [];
foreach ($roles as $r) $roleNames[$r['id']] = $r['name'];

$currentParams = $_GET;
unset($currentParams['page'], $currentParams['sort'], $currentParams['order']);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    .users-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .users-header h2 {
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 0.2rem;
    }
    .users-subtitle {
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

    /* User table */
    .user-table-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-sm);
    }
    .table {
        width: 100%;
        border-collapse: collapse;
    }
    .table th, .table td {
        padding: 0.8rem 1rem;
        text-align: left;
        border-bottom: 1px solid var(--border-light);
        font-size: 0.9rem;
    }
    .table th {
        background: var(--surface-hover);
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        font-size: 0.8rem;
    }
    .table tbody tr:last-child td { border-bottom: none; }
    .table tbody tr:hover { background: var(--surface-hover); }

    .user-identity {
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }
    .avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--primary);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.8rem;
        text-transform: uppercase;
    }
    .role-badge {
        display: inline-block;
        padding: 0.15rem 0.5rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid;
    }
    .role-Admin { background: rgba(20,184,166,0.15); color: var(--primary); border-color: var(--primary); }
    .role-Manager { background: rgba(59,130,246,0.15); color: var(--info); border-color: var(--info); }
    .role-Staff { background: rgba(100,116,139,0.15); color: var(--text-muted); border-color: var(--text-muted); }

    .status-indicator {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        font-size: 0.85rem;
    }
    .status-indicator .dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: var(--success);
    }
    .status-indicator.inactive .dot { background: var(--danger); }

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

    /* Delete modal */
    .modal-overlay {
        display: none;
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0,0,0,0.5);
        z-index: 10000;
        align-items: center;
        justify-content: center;
    }
    .modal-card {
        background: var(--bg-card);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 2rem;
        max-width: 450px;
        width: 90%;
        box-shadow: var(--shadow-lg);
    }
    .modal-card h3 { margin-bottom: 0.5rem; }
    .modal-card .user-details {
        background: var(--surface-hover);
        border-radius: var(--radius-md);
        padding: 0.75rem;
        margin: 1rem 0;
        font-size: 0.9rem;
    }
    .modal-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 1.5rem;
    }
</style>

<div class="users-header">
    <div>
        <h2>Users</h2>
        <p class="users-subtitle">Manage system users, roles, and account access.</p>
    </div>
    <a href="create.php" class="btn-add">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Add User
    </a>
</div>

<!-- Statistics Cards -->
<div class="stats-row">
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $totalUsers; ?></div>
            <div class="stat-label">Total Users</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $activeUsers; ?></div>
            <div class="stat-label">Active Users</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $adminCount; ?></div>
            <div class="stat-label">Administrators</div>
        </div>
    </div>
    <div class="stat-item">
        <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="18" y1="6" x2="12" y2="12"/><line x1="12" y1="6" x2="18" y2="12"/></svg></div>
        <div class="stat-body">
            <div class="stat-number"><?php echo $inactiveUsers; ?></div>
            <div class="stat-label">Inactive</div>
        </div>
    </div>
</div>

<!-- Toolbar with auto‑submit and Search button -->
<form method="GET" action="" class="toolbar" id="filter-form">
    <div class="search-wrapper">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Search users...">
        <button type="submit" class="search-btn">Search</button>
    </div>
    <select name="status" class="auto-submit">
        <option value="">All Status</option>
        <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
        <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
    </select>
    <select name="role_id" class="auto-submit">
        <option value="">All Roles</option>
        <?php foreach ($roles as $role): ?>
            <option value="<?php echo $role['id']; ?>" <?php echo $roleId == $role['id'] ? 'selected' : ''; ?>><?php echo e($role['name']); ?></option>
        <?php endforeach; ?>
    </select>
    <a href="index.php" class="btn btn-link btn-sm">Clear Filters</a>
</form>

<!-- Users Table -->
<?php if (empty($users)): ?>
    <div class="empty-state">
        <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        <p>No users found. Try changing your search or filters, or create a new user.</p>
        <a href="create.php" class="btn btn-primary">Add User</a>
    </div>
<?php else: ?>
    <div class="user-table-card">
        <table class="table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user):
                    $initials = strtoupper(substr($user->getUsername(), 0, 1));
                    $roleName = $roleNames[$user->getRoleId()] ?? 'Unknown';
                    $isActive = $user->getStatus() === 'active';
                ?>
                <tr>
                    <td>
                        <div class="user-identity">
                            <div class="avatar"><?php echo e($initials); ?></div>
                            <div>
                                <strong><?php echo e($user->getUsername()); ?></strong>
                                <div style="font-size:0.8rem; color:var(--text-muted);"><?php echo e($user->getEmail()); ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?php echo e($user->getEmail()); ?></td>
                    <td><span class="role-badge role-<?php echo e($roleName); ?>"><?php echo e($roleName); ?></span></td>
                    <td>
                        <span class="status-indicator <?php echo $isActive ? '' : 'inactive'; ?>">
                            <span class="dot"></span> <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                        </span>
                    </td>
                    <td><?php echo $user->getLastLogin() ? e(date('M d, Y', strtotime($user->getLastLogin()))) : 'Never'; ?></td>
                    <td class="actions">
                        <a href="edit.php?id=<?php echo $user->getId(); ?>" title="Edit">
                            <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </a>
                        <a href="#" class="delete-user-link" title="Delete"
                           data-user-id="<?php echo $user->getId(); ?>"
                           data-username="<?php echo e($user->getUsername()); ?>"
                           data-email="<?php echo e($user->getEmail()); ?>"
                           data-role="<?php echo e($roleName); ?>">
                            <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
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

<!-- Delete User Modal -->
<div id="deleteUserModal" class="modal-overlay">
    <div class="modal-card">
        <h3>Delete User?</h3>
        <p>This action will permanently remove this user account.</p>
        <div class="user-details">
            <p><strong>Username:</strong> <span id="deleteUsername"></span></p>
            <p><strong>Email:</strong> <span id="deleteEmail"></span></p>
            <p><strong>Role:</strong> <span id="deleteRole"></span></p>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
            <button type="button" id="deleteConfirmBtn" class="btn btn-danger">Delete User</button>
        </div>
    </div>
</div>

<script>
// Delete modal functions
function openDeleteModal(id, username, email, role) {
    document.getElementById('deleteUsername').textContent = username;
    document.getElementById('deleteEmail').textContent = email;
    document.getElementById('deleteRole').textContent = role;
    document.getElementById('deleteUserModal').style.display = 'flex';
    document.getElementById('deleteConfirmBtn').onclick = function() {
        window.location.href = 'delete.php?id=' + id + '&confirm=1';
    };
}

function closeDeleteModal() {
    document.getElementById('deleteUserModal').style.display = 'none';
}

// Attach event listeners to all delete links
document.querySelectorAll('.delete-user-link').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const id = this.dataset.userId;
        const username = this.dataset.username;
        const email = this.dataset.email;
        const role = this.dataset.role;
        openDeleteModal(id, username, email, role);
    });
});

// Close modal on overlay click
document.getElementById('deleteUserModal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});

// Auto‑submit on select change
document.querySelectorAll('#filter-form .auto-submit').forEach(el => {
    el.addEventListener('change', () => document.getElementById('filter-form').submit());
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>