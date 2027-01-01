<?php
/**
 * Reset All Application Data (Development / Demo Only)
 *
 * Preserves admin users, roles, permissions, categories,
 * booking statuses, and system settings.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Start output buffering to catch any accidental PHP warnings/notices
ob_start();

header('Content-Type: application/json');

// Authentication
if (!isLoggedIn()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$currentUser = currentUser();
if (!$currentUser || ($currentUser['role_id'] ?? 0) != 1) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Only administrators can reset data.']);
    exit;
}

// Only accept POST with correct action
$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['action']) || $input['action'] !== 'reset') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$pdo = Database::getConnection();

try {
    // Disable foreign key checks (outside of transaction to allow TRUNCATE)
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    $pdo->beginTransaction();

    // Truncate transactional tables
    $pdo->exec("TRUNCATE TABLE payments");
    $pdo->exec("TRUNCATE TABLE booking_status_history");
    $pdo->exec("TRUNCATE TABLE bookings");
    $pdo->exec("TRUNCATE TABLE customer_documents");
    $pdo->exec("TRUNCATE TABLE vehicles");
    $pdo->exec("TRUNCATE TABLE vehicle_maintenance");
    $pdo->exec("TRUNCATE TABLE blocked_dates");
    $pdo->exec("TRUNCATE TABLE customers");
    $pdo->exec("TRUNCATE TABLE audit_logs");
    $pdo->exec("TRUNCATE TABLE pricing");

    // Reset auto-increment counters
    $tablesToResetAI = [
        'bookings', 'booking_status_history', 'payments', 'customers', 'customer_documents',
        'vehicles', 'vehicle_maintenance', 'blocked_dates', 'pricing', 'audit_logs'
    ];
    foreach ($tablesToResetAI as $table) {
        $pdo->exec("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
    }

    $pdo->commit();
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo json_encode(['success' => true, 'message' => 'All application data has been successfully reset.']);
} catch (Exception $e) {
    // Rollback only if a transaction is active
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Ensure foreign key checks are re-enabled even after error
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();