<?php
/**
 * Admin Users Edit – array‑based, with separate password reset workflow
 */

$pageTitle = 'Edit User';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Services/UserService.php';

use App\Services\UserService;

// Authentication & authorization
requireLogin();
requirePermission('users.edit');

$userService = new UserService();
$pdo = Database::getConnection();

$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid user ID.');
    redirect('index.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $id]);
$userRow = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$userRow) {
    setFlash('error', 'User not found.');
    redirect('index.php');
}

$errors = [];
$old = [
    'username' => $userRow['username'],
    'email'    => $userRow['email'],
    'role_id'  => (int)$userRow['role_id'],
    'status'   => $userRow['status'],
];

$roleStmt = $pdo->query("SELECT id, name FROM roles ORDER BY id");
$roles = $roleStmt->fetchAll(PDO::FETCH_ASSOC);

if (isPost()) {
    csrfCheck();

    $data = [
        'username' => trim(post('username', $userRow['username'])),
        'email'    => trim(post('email', $userRow['email'])),
        'role_id'  => post('role_id', $userRow['role_id']),
        'status'   => post('status', $userRow['status']),
    ];

    $userObj = new \App\Models\User(
        id: (int)$userRow['id'],
        username: $userRow['username'],
        email: $userRow['email'],
        passwordHash: $userRow['password_hash'],
        roleId: (int)$userRow['role_id'],
        status: $userRow['status'],
        lastLogin: $userRow['last_login'],
        createdAt: $userRow['created_at'],
        updatedAt: $userRow['updated_at']
    );

    $result = $userService->updateUser($userObj, $data);

    if ($result['success']) {
        setFlash('success', 'User updated successfully.');
        redirect('index.php');
    } else {
        $errors = $result['errors'];
        $old = array_merge($old, $data);
    }
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<style>
    /* Modal for password reset */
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
    .modal-card h3 {
        margin-bottom: 1rem;
    }
    .modal-card .form-group {
        margin-bottom: 1rem;
    }
    .modal-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        margin-top: 1.5rem;
    }
    .password-field-wrapper {
        position: relative;
    }
    .password-field-wrapper .toggle-pw {
        position: absolute;
        top: 50%;
        right: 0.75rem;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: var(--text-secondary);
        display: flex;
        align-items: center;
    }
    .password-field-wrapper .toggle-pw:hover { color: var(--text-primary); }
    .password-field-wrapper .toggle-pw svg { width: 1rem; height: 1rem; }
</style>

<div class="page-actions">
    <h2>Edit User #<?php echo (int)$userRow['id']; ?></h2>
    <a href="index.php" class="btn btn-link">← Back to Users</a>
</div>

<form method="POST" action="" class="form-grid">
    <?php echo csrfField(); ?>

    <div class="form-group">
        <label for="username">Username *</label>
        <input type="text" id="username" name="username" value="<?php echo e($old['username'] ?? ''); ?>" required>
        <?php if (isset($errors['username'])): ?><span class="error"><?php echo e($errors['username']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" value="<?php echo e($old['email'] ?? ''); ?>" required>
        <?php if (isset($errors['email'])): ?><span class="error"><?php echo e($errors['email']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Password</label>
        <div style="display:flex; align-items:center; gap:0.5rem;">
            <input type="password" value="********" readonly disabled style="flex:1;">
            <button type="button" class="btn btn-sm btn-outline" onclick="openResetModal()">
                Reset Password
            </button>
        </div>
    </div>

    <div class="form-group">
        <label for="role_id">Role</label>
        <select id="role_id" name="role_id" required>
            <?php foreach ($roles as $role): ?>
                <option value="<?php echo $role['id']; ?>" <?php echo (isset($old['role_id']) && $old['role_id'] == $role['id']) ? 'selected' : ''; ?>><?php echo e($role['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['role_id'])): ?><span class="error"><?php echo e($errors['role_id']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="active" <?php echo (isset($old['status']) && $old['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo (isset($old['status']) && $old['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
        </select>
    </div>

    <div class="form-group full-width">
        <button type="submit" class="btn btn-primary">Update User</button>
    </div>
</form>

<!-- Password Reset Modal -->
<div id="resetModal" class="modal-overlay">
    <div class="modal-card">
        <!-- Step 1: Verify Admin Password -->
        <div id="resetStep1">
            <h3>Verify Your Password</h3>
            <p>Enter your administrator password to continue.</p>
            <div class="form-group password-field-wrapper">
                <input type="password" id="adminPassword" class="form-control" placeholder="Your current password" autocomplete="current-password">
                <button type="button" class="toggle-pw" onclick="togglePass('adminPassword', this)">
                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <div id="step1Error" class="error" style="display:none;"></div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeResetModal()">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="verifyAdminPassword()">Continue</button>
            </div>
        </div>
        <!-- Step 2: Set New Password -->
        <div id="resetStep2" style="display:none;">
            <h3>Reset User Password</h3>
            <p>Set a temporary password for <?php echo e($userRow['username']); ?>.</p>
            <div class="form-group password-field-wrapper">
                <label for="newPassword">New Password (min 8 characters)</label>
                <input type="password" id="newPassword" class="form-control" placeholder="New password">
                <button type="button" class="toggle-pw" onclick="togglePass('newPassword', this)">
                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <div class="form-group password-field-wrapper">
                <label for="confirmPassword">Confirm Password</label>
                <input type="password" id="confirmPassword" class="form-control" placeholder="Confirm new password">
                <button type="button" class="toggle-pw" onclick="togglePass('confirmPassword', this)">
                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </div>
            <div id="step2Error" class="error" style="display:none;"></div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="closeResetModal()">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="resetPassword()">Set Password</button>
            </div>
        </div>
    </div>
</div>

<script>
function openResetModal() {
    document.getElementById('resetModal').style.display = 'flex';
    document.getElementById('resetStep1').style.display = 'block';
    document.getElementById('resetStep2').style.display = 'none';
    document.getElementById('adminPassword').value = '';
    document.getElementById('step1Error').style.display = 'none';
}

function closeResetModal() {
    document.getElementById('resetModal').style.display = 'none';
}

function verifyAdminPassword() {
    const adminPassword = document.getElementById('adminPassword').value;
    fetch('reset-password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ action: 'verify', admin_password: adminPassword })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('resetStep1').style.display = 'none';
            document.getElementById('resetStep2').style.display = 'block';
            document.getElementById('step1Error').style.display = 'none';
        } else {
            document.getElementById('step1Error').textContent = data.message;
            document.getElementById('step1Error').style.display = 'block';
        }
    });
}

function resetPassword() {
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    if (newPassword.length < 8) {
        document.getElementById('step2Error').textContent = 'Password must be at least 8 characters.';
        document.getElementById('step2Error').style.display = 'block';
        return;
    }
    if (newPassword !== confirmPassword) {
        document.getElementById('step2Error').textContent = 'Passwords do not match.';
        document.getElementById('step2Error').style.display = 'block';
        return;
    }
    fetch('reset-password.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ action: 'reset', user_id: <?php echo $id; ?>, new_password: newPassword })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Password has been reset successfully.');
            closeResetModal();
        } else {
            document.getElementById('step2Error').textContent = data.message;
            document.getElementById('step2Error').style.display = 'block';
        }
    });
}

function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    const svg = btn.querySelector('svg');
    if (input.type === 'password') {
        input.type = 'text';
        svg.innerHTML = `<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>`;
    } else {
        input.type = 'password';
        svg.innerHTML = `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>`;
    }
}

// Close modal on overlay click
document.getElementById('resetModal').addEventListener('click', function(e) {
    if (e.target === this) closeResetModal();
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>