<?php
namespace App\Repositories;

require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../Models/Vehicle.php';

use App\Models\Vehicle;
use PDO;

class VehicleRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = \Database::getConnection();
    }

    /**
     * Retrieve a paginated list of vehicles with optional filters.
     */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 20, string $sortBy = 'id', string $order = 'asc'): array
    {
        $allowedSort = ['id', 'brand', 'model', 'year', 'daily_price', 'status', 'created_at'];
        if (!in_array($sortBy, $allowedSort)) $sortBy = 'id';
        $order = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

        $whereClauses = [];
        $bindValues   = [];

        if (!empty($filters['status'])) {
            $whereClauses[] = "v.status = ?";
            $bindValues[]   = $filters['status'];
        }
        if (!empty($filters['category_id'])) {
            $whereClauses[] = "v.category_id = ?";
            $bindValues[]   = (int)$filters['category_id'];
        }
        if (!empty($filters['fuel_type'])) {
            $whereClauses[] = "v.fuel_type = ?";
            $bindValues[]   = $filters['fuel_type'];
        }
        if (!empty($filters['transmission'])) {
            $whereClauses[] = "v.transmission = ?";
            $bindValues[]   = $filters['transmission'];
        }
        if (!empty($filters['search'])) {
            $whereClauses[] = "(v.brand LIKE ? OR v.model LIKE ? OR v.registration_number LIKE ?)";
            $searchTerm = '%' . $filters['search'] . '%';
            $bindValues[] = $searchTerm;
            $bindValues[] = $searchTerm;
            $bindValues[] = $searchTerm;
        }
        if (!empty($filters['min_price'])) {
            $whereClauses[] = "v.daily_price >= ?";
            $bindValues[]   = (float)$filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $whereClauses[] = "v.daily_price <= ?";
            $bindValues[]   = (float)$filters['max_price'];
        }

        $whereSQL = '';
        if (!empty($whereClauses)) {
            $whereSQL = 'WHERE ' . implode(' AND ', $whereClauses);
        }

        $countSql = "SELECT COUNT(*) FROM vehicles v $whereSQL";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($bindValues);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $dataSql = "SELECT v.* FROM vehicles v $whereSQL ORDER BY v.{$sortBy} {$order} LIMIT ? OFFSET ?";
        $dataStmt = $this->pdo->prepare($dataSql);
        $allBindValues = array_merge($bindValues, [$perPage, $offset]);
        $dataStmt->execute($allBindValues);

        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        $vehicles = array_map([$this, 'mapRowToModel'], $rows);

        return [
            'vehicles' => $vehicles,
            'total'    => $total,
            'page'     => $page,
            'perPage'  => $perPage,
        ];
    }

    public function findById(int $id): ?Vehicle
    {
        $stmt = $this->pdo->prepare("SELECT * FROM vehicles WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->mapRowToModel($row) : null;
    }

    public function create(Vehicle $vehicle): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO vehicles 
             (brand, model, year, registration_number, category_id, transmission, fuel_type, 
              seats, doors, description, image_path, daily_price, status)
             VALUES 
             (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $vehicle->getBrand(),
            $vehicle->getModel(),
            $vehicle->getYear(),
            $vehicle->getRegistrationNumber(),
            $vehicle->getCategoryId(),
            $vehicle->getTransmission(),
            $vehicle->getFuelType(),
            $vehicle->getSeats(),
            $vehicle->getDoors(),
            $vehicle->getDescription(),
            $vehicle->getImagePath(),
            $vehicle->getDailyPrice(),
            $vehicle->getStatus(),
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(Vehicle $vehicle): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE vehicles SET
                brand = ?,
                model = ?,
                year = ?,
                registration_number = ?,
                category_id = ?,
                transmission = ?,
                fuel_type = ?,
                seats = ?,
                doors = ?,
                description = ?,
                image_path = ?,
                daily_price = ?,
                status = ?
            WHERE id = ?"
        );
        $stmt->execute([
            $vehicle->getBrand(),
            $vehicle->getModel(),
            $vehicle->getYear(),
            $vehicle->getRegistrationNumber(),
            $vehicle->getCategoryId(),
            $vehicle->getTransmission(),
            $vehicle->getFuelType(),
            $vehicle->getSeats(),
            $vehicle->getDoors(),
            $vehicle->getDescription(),
            $vehicle->getImagePath(),
            $vehicle->getDailyPrice(),
            $vehicle->getStatus(),
            $vehicle->getId(),
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Soft‑delete: set vehicle status to 'inactive'.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE vehicles SET status = 'inactive' WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Permanently delete a vehicle from the database.
     * Only call after ensuring no bookings/maintenance/blocked dates exist.
     */
    public function permanentlyDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM vehicles WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    private function mapRowToModel(array $row): Vehicle
    {
        return new Vehicle(
            id:                  (int)$row['id'],
            brand:               $row['brand'],
            model:               $row['model'],
            year:                (int)$row['year'],
            registrationNumber:  $row['registration_number'],
            categoryId:          $row['category_id'] ? (int)$row['category_id'] : null,
            transmission:        $row['transmission'],
            fuelType:            $row['fuel_type'],
            seats:               (int)$row['seats'],
            doors:               (int)$row['doors'],
            description:         $row['description'],
            imagePath:           $row['image_path'] ?? null,
            dailyPrice:          (float)$row['daily_price'],
            status:              $row['status'],
            createdAt:           $row['created_at'],
            updatedAt:           $row['updated_at']
        );
    }
}