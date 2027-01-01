<?php
/**
 * Audit Service
 *
 * Centralized audit logging for significant data operations.
 * Inserts immutable entries into the 'audit_logs' table.
 */

namespace App\Services;

require_once __DIR__ . '/../../includes/database.php';

use PDO;

class AuditService
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = \Database::getConnection();
    }

    /**
     * Log an audit entry.
     *
     * @param int|null $userId    The ID of the user performing the action (null if system/guest).
     * @param string   $action    The action performed (e.g., 'vehicle.created', 'booking.cancelled').
     * @param string   $entityType The type of entity affected (e.g., 'vehicle', 'booking').
     * @param int|null $entityId   The primary key of the entity (null if not applicable).
     * @param array|null $oldValues Associative array of old values (optional).
     * @param array|null $newValues Associative array of new values (optional).
     * @param string|null $ipAddress The IP address of the requestor (default from $_SERVER).
     * @return bool True if inserted successfully.
     */
    public function log(
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null
    ): bool {
        if ($ipAddress === null) {
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address)
             VALUES (:user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip_address)"
        );

        return $stmt->execute([
            'user_id'     => $userId,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'old_values'  => $oldValues ? json_encode($oldValues) : null,
            'new_values'  => $newValues ? json_encode($newValues) : null,
            'ip_address'  => $ipAddress,
        ]);
    }
}