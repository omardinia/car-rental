<?php
/**
 * User Repository
 *
 * Handles database CRUD and queries for the 'users' table.
 */

namespace App\Repositories;

require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../Models/User.php';

use App\Models\User;
use PDO;

class UserRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = \Database::getConnection();
    }

    /**
     * Retrieve a paginated list of users with optional filters and sorting.
     *
     * @param array $filters  Associative array of filters:
     *   - status  (string) 'active','inactive'
     *   - role_id (int)
     *   - search  (string) searches username, email
     * @param int   $page    Page number (1-based)
     * @param int   $perPage Records per page
     * @param string $sortBy Column to sort by (default 'id')
     * @param string $order  'asc' or 'desc'
     * @return array {
     *   'users'   => User[],
     *   'total'   => int,
     *   'page'    => int,
     *   'perPage' => int
     * }
     */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 20, string $sortBy = 'id', string $order = 'asc'): array
    {
        $allowedSortColumns = ['id', 'username', 'email', 'status', 'created_at', 'last_login'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'id';
        }
        $order = strtolower($order) === 'desc' ? 'DESC' : 'ASC';

        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = "u.status = :status";
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['role_id'])) {
            $where[] = "u.role_id = :role_id";
            $params['role_id'] = (int)$filters['role_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = "(u.username LIKE :search OR u.email LIKE :search)";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        $whereClause = '';
        if (!empty($where)) {
            $whereClause = 'WHERE ' . implode(' AND ', $where);
        }

        // Count total matching records
        $countSql = "SELECT COUNT(*) FROM users u $whereClause";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $offset = ($page - 1) * $perPage;

        $sql = "SELECT u.*
                FROM users u
                $whereClause
                ORDER BY u.{$sortBy} {$order}
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $users = array_map([$this, 'mapRowToModel'], $rows);

        return [
            'users'   => $users,
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    /**
     * Find a user by ID.
     *
     * @param int $id
     * @return User|null
     */
    public function findById(int $id): ?User
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->mapRowToModel($row) : null;
    }

    /**
     * Find a user by username or email (used for login).
     *
     * @param string $login Username or email
     * @return User|null
     */
    public function findByUsernameOrEmail(string $login): ?User
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM users WHERE username = :login OR email = :login2 LIMIT 1"
        );
        $stmt->execute(['login' => $login, 'login2' => $login]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->mapRowToModel($row) : null;
    }

    /**
     * Create a new user. The password must already be hashed.
     *
     * @param User $user
     * @return int The new user ID.
     */
    public function create(User $user): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (username, email, password_hash, role_id, status)
             VALUES (:username, :email, :password_hash, :role_id, :status)"
        );

        $stmt->execute([
            'username'      => $user->getUsername(),
            'email'         => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'role_id'       => $user->getRoleId(),
            'status'        => $user->getStatus(),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Update an existing user. Returns true if a row was affected.
     *
     * @param User $user
     * @return bool
     */
    public function update(User $user): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE users SET
                username = :username,
                email = :email,
                password_hash = :password_hash,
                role_id = :role_id,
                status = :status
            WHERE id = :id"
        );

        $stmt->execute([
            'username'      => $user->getUsername(),
            'email'         => $user->getEmail(),
            'password_hash' => $user->getPasswordHash(),
            'role_id'       => $user->getRoleId(),
            'status'        => $user->getStatus(),
            'id'            => $user->getId(),
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Soft-delete a user by setting status to 'inactive'.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Map a database row to a User model.
     *
     * @param array $row
     * @return User
     */
    private function mapRowToModel(array $row): User
    {
        return new User(
            id:           (int)$row['id'],
            username:     $row['username'],
            email:        $row['email'],
            passwordHash: $row['password_hash'],
            roleId:       (int)$row['role_id'],
            status:       $row['status'],
            lastLogin:    $row['last_login'],
            createdAt:    $row['created_at'],
            updatedAt:    $row['updated_at']
        );
    }
}