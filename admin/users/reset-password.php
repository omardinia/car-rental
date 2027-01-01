<?php
/**
 * Reset User Password (Admin Action)
 *
 * Step 1: verify admin's own password
 * Step 2: update the target user's password
 *
 * Requires 'users.edit' permission and admin authentication.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php'; // optional, but we rely on session auth

header('Content-Type: application/json');

// Must be logged in
if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

// Must have users.edit permission
if (!userHasPermission('users.edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Permission denied.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

if ($action === 'verify') {
    // Verify the requesting admin's password
    $adminPassword = $input['admin_password'] ?? '';
    $currentUser = currentUser();
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = :id");
    $stmt->execute(['id' => $currentUser['id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($adminPassword, $hash)) {
        echo json_encode(['success' => false, 'message' => 'Your password is incorrect.']);
        exit;
    }
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'reset') {
    // Reset the target user's password
    $userId = (int)($input['user_id'] ?? 0);
    $newPassword = $input['new_password'] ?? '';

    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID.']);
        exit;
    }

    if (strlen($newPassword) < 8) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        exit;
    }

    // Verify target user exists
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = :id");
    $stmt->execute(['id' => $userId]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'User not found.']);
        exit;
    }

    $hashed = password_hash($newPassword, PASSWORD_BCRYPT);

    $update = $pdo->prepare("UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id");
    $update->execute(['hash' => $hashed, 'id' => $userId]);

    // Audit log
    $adminUser = currentUser();
    $auditStmt = $pdo->prepare(
        "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, new_values, ip_address, created_at)
         VALUES (:uid, 'user.password_reset', 'user', :eid, :vals, :ip, NOW())"
    );
    $auditStmt->execute([
        'uid' => $adminUser['id'],
        'eid' => $userId,
        'vals' => json_encode(['performed_by' => $adminUser['username']]),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
    ]);

    echo json_encode(['success' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action.']);