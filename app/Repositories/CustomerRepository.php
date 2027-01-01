<?php
/**
 * Customer Repository
 *
 * Handles database CRUD and queries for the 'customers' table.
 */

namespace App\Repositories;

require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../Models/Customer.php';

use App\Models\Customer;
use PDO;

class CustomerRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = \Database::getConnection();
    }

    /**
     * Retrieve a paginated list of customers with optional filters and sorting.
     *
     * @param array $filters  Associative array of filters:
     *   - status              (string) 'active','inactive'
     *   - verification_status (string) 'pending','verified','rejected'
     *   - search              (string) searches first_name, last_name, email, phone
     * @param int   $page     Page number (1-based).
     * @param int   $perPage  Records per page.
     * @param string $sortBy  Column to sort by (default 'id').
     * @param string $order   'asc' or 'desc' (default 'asc').
     * @return array {
     *   'customers' => Customer[],
     *   'total'     => int,
     *   'page'      => int,
     *   'perPage'   => int
     * }
     */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 20, string $sortBy = 'id', string $order = 'asc'): array
    {
        $allowedSortColumns = ['id', 'first_name', 'last_name', 'email', 'verification_status', 'status', 'created_at'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'id';
        }
        $order = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

        $where = [];
        $params = [];

        // Apply filters
        if (!empty($filters['status'])) {
            $where[] = "c.status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['verification_status'])) {
            $where[] = "c.verification_status = :ver_status";
            $params['ver_status'] = $filters['verification_status'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(c.first_name LIKE :search OR c.last_name LIKE :search OR c.email LIKE :search OR c.phone LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = '';
        if (!empty($where)) {
            $whereClause = 'WHERE ' . implode(' AND ', $where);
        }

        // Count total matching records
        $countSql = "SELECT COUNT(*) FROM customers c $whereClause";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Pagination
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT c.*
                FROM customers c
                $whereClause
                ORDER BY c.{$sortBy} {$order}
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $customers = array_map([$this, 'mapRowToModel'], $rows);

        return [
            'customers' => $customers,
            'total'     => $total,
            'page'      => $page,
            'perPage'   => $perPage,
        ];
    }

    /**
     * Find a customer by ID.
     *
     * @param int $id
     * @return Customer|null
     */
    public function findById(int $id): ?Customer
    {
        $stmt = $this->pdo->prepare("SELECT * FROM customers WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->mapRowToModel($row) : null;
    }

    /**
     * Insert a new customer and return the new ID.
     *
     * @param Customer $customer
     * @return int
     */
    public function create(Customer $customer): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO customers
             (first_name, last_name, email, phone, address, date_of_birth,
              driving_license_number, driving_license_expiry, verification_status, notes, status)
             VALUES
             (:first_name, :last_name, :email, :phone, :address, :dob,
              :license_num, :license_exp, :ver_status, :notes, :status)"
        );

        $stmt->execute([
            'first_name'  => $customer->getFirstName(),
            'last_name'   => $customer->getLastName(),
            'email'       => $customer->getEmail(),
            'phone'       => $customer->getPhone(),
            'address'     => $customer->getAddress(),
            'dob'         => $customer->getDateOfBirth(),
            'license_num' => $customer->getDrivingLicenseNumber(),
            'license_exp' => $customer->getDrivingLicenseExpiry(),
            'ver_status'  => $customer->getVerificationStatus(),
            'notes'       => $customer->getNotes(),
            'status'      => $customer->getStatus(),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Update an existing customer. Returns true if a row was affected.
     *
     * @param Customer $customer
     * @return bool
     */
    public function update(Customer $customer): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE customers SET
                first_name = :first_name,
                last_name = :last_name,
                email = :email,
                phone = :phone,
                address = :address,
                date_of_birth = :dob,
                driving_license_number = :license_num,
                driving_license_expiry = :license_exp,
                verification_status = :ver_status,
                notes = :notes,
                status = :status
            WHERE id = :id"
        );

        $stmt->execute([
            'first_name'  => $customer->getFirstName(),
            'last_name'   => $customer->getLastName(),
            'email'       => $customer->getEmail(),
            'phone'       => $customer->getPhone(),
            'address'     => $customer->getAddress(),
            'dob'         => $customer->getDateOfBirth(),
            'license_num' => $customer->getDrivingLicenseNumber(),
            'license_exp' => $customer->getDrivingLicenseExpiry(),
            'ver_status'  => $customer->getVerificationStatus(),
            'notes'       => $customer->getNotes(),
            'status'      => $customer->getStatus(),
            'id'          => $customer->getId(),
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Soft-delete a customer by setting status to 'inactive'.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE customers SET status = 'inactive' WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Map a database row to a Customer model.
     *
     * @param array $row
     * @return Customer
     */
    private function mapRowToModel(array $row): Customer
    {
        return new Customer(
            id:                    (int)$row['id'],
            firstName:             $row['first_name'],
            lastName:              $row['last_name'],
            email:                 $row['email'],
            phone:                 $row['phone'],
            address:               $row['address'],
            dateOfBirth:           $row['date_of_birth'],
            drivingLicenseNumber:  $row['driving_license_number'],
            drivingLicenseExpiry:  $row['driving_license_expiry'],
            verificationStatus:    $row['verification_status'],
            notes:                 $row['notes'],
            status:                $row['status'],
            createdAt:             $row['created_at'],
            updatedAt:             $row['updated_at']
        );
    }
}