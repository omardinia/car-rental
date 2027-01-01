<?php
/**
 * User Service
 *
 * Business logic for admin/staff user management.
 */

namespace App\Services;

require_once __DIR__ . '/../Repositories/UserRepository.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../../includes/validation.php';

use App\Repositories\UserRepository;
use App\Models\User;

class UserService
{
    private UserRepository $userRepo;

    public function __construct()
    {
        $this->userRepo = new UserRepository();
    }

    /**
     * Retrieve paginated list of users with optional filters.
     *
     * @param array $filters
     * @param int $page
     * @param int $perPage
     * @param string $sortBy
     * @param string $order
     * @return array
     */
    public function getUsers(array $filters = [], int $page = 1, int $perPage = 20, string $sortBy = 'id', string $order = 'asc'): array
    {
        return $this->userRepo->getAll($filters, $page, $perPage, $sortBy, $order);
    }

    /**
     * Find a user by ID.
     *
     * @param int $id
     * @return User|null
     */
    public function getUserById(int $id): ?User
    {
        return $this->userRepo->findById($id);
    }

    /**
     * Create a new user account.
     *
     * @param array $data Must include: username, email, password, role_id.
     *                    Optional: status (default 'active').
     * @return array ['success' => bool, 'user' => User|null, 'errors' => array]
     */
    public function createUser(array $data): array
    {
        $errors = [];

        // Validation
        if (empty($data['username'])) $errors['username'] = 'Username is required.';
        if (empty($data['email'])) $errors['email'] = 'Email is required.';
        elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Invalid email format.';
        if (empty($data['password'])) $errors['password'] = 'Password is required.';
        elseif (strlen($data['password']) < 8) $errors['password'] = 'Password must be at least 8 characters.';
        if (empty($data['role_id'])) $errors['role_id'] = 'Role is required.';

        // Check uniqueness (simple query – could be done in repo)
        if (empty($errors['username']) || empty($errors['email'])) {
            $existing = $this->userRepo->findByUsernameOrEmail($data['username']);
            if ($existing && $existing->getUsername() === $data['username']) {
                $errors['username'] = 'Username already taken.';
            }
            $existingEmail = $this->userRepo->findByUsernameOrEmail($data['email']);
            if ($existingEmail && $existingEmail->getEmail() === $data['email']) {
                $errors['email'] = 'Email already in use.';
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'user' => null, 'errors' => $errors];
        }

        // Hash password
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

        $user = new User(
            username:     $data['username'],
            email:        $data['email'],
            passwordHash: $passwordHash,
            roleId:       (int)$data['role_id'],
            status:       $data['status'] ?? 'active',
        );

        try {
            $newId = $this->userRepo->create($user);
            $user->setId($newId);
            return ['success' => true, 'user' => $user, 'errors' => []];
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                return ['success' => false, 'user' => null, 'errors' => ['general' => 'Duplicate entry.']];
            }
            throw $e;
        }
    }

    /**
     * Update an existing user.
     *
     * @param User $user The existing user object.
     * @param array $data Fields to update (username, email, role_id, status, password optionally).
     * @return array ['success' => bool, 'errors' => array]
     */
    public function updateUser(User $user, array $data): array
    {
        $errors = [];

        if (isset($data['username']) && empty($data['username'])) $errors['username'] = 'Username cannot be empty.';
        if (isset($data['email'])) {
            if (empty($data['email'])) $errors['email'] = 'Email cannot be empty.';
            elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Invalid email format.';
        }

        // Uniqueness checks if changing username/email
        if (!empty($data['username']) && $data['username'] !== $user->getUsername()) {
            $existing = $this->userRepo->findByUsernameOrEmail($data['username']);
            if ($existing && $existing->getId() !== $user->getId()) {
                $errors['username'] = 'Username already taken.';
            }
        }
        if (!empty($data['email']) && $data['email'] !== $user->getEmail()) {
            $existing = $this->userRepo->findByUsernameOrEmail($data['email']);
            if ($existing && $existing->getId() !== $user->getId()) {
                $errors['email'] = 'Email already in use.';
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Update fields
        if (isset($data['username'])) $user->setUsername($data['username']);
        if (isset($data['email'])) $user->setEmail($data['email']);
        if (isset($data['role_id'])) $user->setRoleId((int)$data['role_id']);
        if (isset($data['status'])) $user->setStatus($data['status']);
        // Password update
        if (!empty($data['password'])) {
            if (strlen($data['password']) < 8) {
                return ['success' => false, 'errors' => ['password' => 'Password must be at least 8 characters.']];
            }
            $user->setPasswordHash(password_hash($data['password'], PASSWORD_DEFAULT));
        }

        try {
            $this->userRepo->update($user);
            return ['success' => true, 'errors' => []];
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000) {
                return ['success' => false, 'errors' => ['general' => 'Duplicate entry.']];
            }
            throw $e;
        }
    }

    /**
     * Deactivate a user (soft‑delete).
     *
     * @param int $id
     * @return bool
     */
    public function deactivateUser(int $id): bool
    {
        return $this->userRepo->delete($id);
    }
}