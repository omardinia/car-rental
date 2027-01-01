<?php
/**
 * Pricing Repository
 *
 * Handles database CRUD and queries for the 'pricing' table.
 */

namespace App\Repositories;

require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../Models/Pricing.php';

use App\Models\Pricing;
use PDO;

class PricingRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = \Database::getConnection();
    }

    /**
     * Retrieve all pricing rules (paginated, filtered).
     */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $where = [];
        $params = [];

        if (isset($filters['vehicle_id'])) {
            $where[] = "p.vehicle_id = :vehicle_id";
            $params['vehicle_id'] = (int)$filters['vehicle_id'];
        }
        if (isset($filters['category_id'])) {
            $where[] = "p.category_id = :category_id";
            $params['category_id'] = (int)$filters['category_id'];
        }
        if (!empty($filters['global'])) {
            $where[] = "p.vehicle_id IS NULL AND p.category_id IS NULL";
        }

        $whereClause = '';
        if (!empty($where)) {
            $whereClause = 'WHERE ' . implode(' AND ', $where);
        }

        $countSql = "SELECT COUNT(*) FROM pricing p $whereClause";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT p.* FROM pricing p $whereClause ORDER BY p.id DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rules = array_map([$this, 'mapRowToModel'], $rows);

        return [
            'rules'   => $rules,
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    /**
     * Find a pricing rule by its ID.
     */
    public function findById(int $id): ?Pricing
    {
        $stmt = $this->pdo->prepare("SELECT * FROM pricing WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->mapRowToModel($row) : null;
    }

    /**
     * Retrieve the best matching pricing rule for a specific vehicle on a given date.
     * Fixed: uses positional parameters to avoid duplicate named parameter errors.
     *
     * @param int      $vehicleId
     * @param int|null $categoryId
     * @param string   $date         Y-m-d
     * @return Pricing[]
     */
    public function findForVehicleAndDate(int $vehicleId, ?int $categoryId, string $date): array
    {
        $sql = "
            SELECT p.*, 
                CASE 
                    WHEN p.vehicle_id = ? THEN 1
                    WHEN p.category_id = ? THEN 2
                    ELSE 3
                END as priority
            FROM pricing p
            WHERE p.start_date <= ? AND p.end_date > ?
              AND (
                  p.vehicle_id = ?
                  OR p.category_id = ?
                  OR (p.vehicle_id IS NULL AND p.category_id IS NULL)
              )
            ORDER BY priority ASC, p.id DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $vehicleId,           // for WHEN p.vehicle_id = ?
            $categoryId,          // for WHEN p.category_id = ?
            $date,                // start_date <= ?
            $date,                // end_date > ?
            $vehicleId,           // p.vehicle_id = ?
            $categoryId,          // p.category_id = ?
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'mapRowToModel'], $rows);
    }

    /**
     * Create a new pricing rule and return its ID.
     */
    public function create(Pricing $pricing): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO pricing (vehicle_id, category_id, start_date, end_date,
             daily_price_override, multiplier, description)
             VALUES (:vehicle_id, :category_id, :start_date, :end_date,
             :override, :multiplier, :description)"
        );

        $stmt->execute([
            'vehicle_id'  => $pricing->getVehicleId(),
            'category_id' => $pricing->getCategoryId(),
            'start_date'  => $pricing->getStartDate(),
            'end_date'    => $pricing->getEndDate(),
            'override'    => $pricing->getDailyPriceOverride(),
            'multiplier'  => $pricing->getMultiplier(),
            'description' => $pricing->getDescription(),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Update an existing pricing rule.
     */
    public function update(Pricing $pricing): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE pricing SET
                vehicle_id = :vehicle_id,
                category_id = :category_id,
                start_date = :start_date,
                end_date = :end_date,
                daily_price_override = :override,
                multiplier = :multiplier,
                description = :description
            WHERE id = :id"
        );

        $stmt->execute([
            'vehicle_id'  => $pricing->getVehicleId(),
            'category_id' => $pricing->getCategoryId(),
            'start_date'  => $pricing->getStartDate(),
            'end_date'    => $pricing->getEndDate(),
            'override'    => $pricing->getDailyPriceOverride(),
            'multiplier'  => $pricing->getMultiplier(),
            'description' => $pricing->getDescription(),
            'id'          => $pricing->getId(),
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete a pricing rule (hard delete).
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM pricing WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Map a database row to a Pricing model.
     */
    private function mapRowToModel(array $row): Pricing
    {
        return new Pricing(
            id:                 (int)$row['id'],
            vehicleId:          $row['vehicle_id'] ? (int)$row['vehicle_id'] : null,
            categoryId:         $row['category_id'] ? (int)$row['category_id'] : null,
            startDate:          $row['start_date'],
            endDate:            $row['end_date'],
            dailyPriceOverride: $row['daily_price_override'] ? (float)$row['daily_price_override'] : null,
            multiplier:         (float)$row['multiplier'],
            description:        $row['description'],
            createdAt:          $row['created_at'],
            updatedAt:          $row['updated_at']
        );
    }
}