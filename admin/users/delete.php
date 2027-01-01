<?php
/**
 * Admin Delete User (Permanent)
 *
 * Requires 'users.delete' permission.
 * Blocks deletion if the user has created bookings or audit logs
 * (preserves referential integrity).
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requirePermission('users.delete');

$pdo = Database::getConnection();
$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid user ID.');
    redirect('index.php');
}

$userStmt = $pdo->prepare("SELECT id, username, email FROM users WHERE id = :id");
$userStmt->execute(['id' => $id]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    setFlash('error', 'User not found.');
    redirect('index.php');
}

// Safety checks: do not delete if the user has bookings or audit logs referencing them
$bookingCount = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE created_by = :uid");
$bookingCount->execute(['uid' => $id]);
$hasBookings = (int)$bookingCount->fetchColumn() > 0;

$auditCount = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE user_id = :uid");
$auditCount->execute(['uid' => $id]);
$hasAudit = (int)$auditCount->fetchColumn() > 0;

// Also check if user is the last admin
$adminCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id = 1 AND status = 'active'")->fetchColumn();
$isAdmin = $userStmt->fetchColumn(); // not enough, but we already have the user data; need to fetch role
// Actually we didn't fetch role, let's do that
$roleStmt = $pdo->prepare("SELECT role_id FROM users WHERE id = :id");
$roleStmt->execute(['id' => $id]);
$userRole = (int)$roleStmt->fetchColumn();
$isLastAdmin = ($userRole === 1 && $adminCount <= 1);

if ($hasBookings || $hasAudit) {
    $reasons = [];
    if ($hasBookings) $reasons[] = 'created bookings';
    if ($hasAudit) $reasons[] = 'audit log entries';
    setFlash('error', 'Cannot delete user: they have ' . implode(', ', $reasons) . '.');
    redirect('index.php');
}

if ($isLastAdmin) {
    setFlash('error', 'Cannot delete the last administrator.');
    redirect('index.php');
}

$confirm = get('confirm', '') === '1';
if (!$confirm) {
    // Show confirmation page (we won't need it because we use modal; but just in case)
    redirect('index.php');
}

// Perform deletion
$deleteStmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
$deleteStmt->execute(['id' => $id]);

setFlash('success', 'User "' . e($user['username']) . '" has been deleted.');
redirect('index.php');