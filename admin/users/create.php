<?php
/**
 * Admin Users Create
 *
 * Create a new admin/staff user.
 * Requires 'users.create' permission.
 */

$pageTitle = 'Add New User';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Services/UserService.php';

use App\Services\UserService;

// Authentication & authorization
requireLogin();
requirePermission('users.create');

$userService = new UserService();
$errors = [];
$old = [];

// Fetch roles for dropdown
$pdo = Database::getConnection();
$roleStmt = $pdo->query("SELECT id, name FROM roles ORDER BY id");
$roles = $roleStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if (isPost()) {
    csrfCheck();

    $data = [
        'username' => trim(post('username', '')),
        'email'    => trim(post('email', '')),
        'password' => post('password', ''),
        'role_id'  => post('role_id', ''),
        'status'   => post('status', 'active'),
    ];

    $result = $userService->createUser($data);

    if ($result['success']) {
        setFlash('success', 'User created successfully.');
        redirect('index.php');
    } else {
        $errors = $result['errors'];
        $old = $data;
    }
}
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="page-actions">
    <h2>Add New User</h2>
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
        <label for="password">Password * (min 8 characters)</label>
        <input type="password" id="password" name="password" required>
        <?php if (isset($errors['password'])): ?><span class="error"><?php echo e($errors['password']); ?></span><?php endif; ?>
    </div>

    <div class="form-group">
        <label for="role_id">Role *</label>
        <select id="role_id" name="role_id" required>
            <option value="">Select role...</option>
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
        <button type="submit" class="btn btn-primary">Create User</button>
    </div>
</form>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>