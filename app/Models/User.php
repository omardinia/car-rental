<?php
/**
 * User Model
 *
 * Represents an admin/staff user from the 'users' table.
 */

namespace App\Models;

class User
{
    /**
     * @param int|null $id
     * @param string $username
     * @param string $email
     * @param string $passwordHash  bcrypt hash
     * @param int $roleId           FK to roles.id
     * @param string $status        'active' or 'inactive'
     * @param string|null $lastLogin Y-m-d H:i:s
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        private ?int $id = null,
        private string $username = '',
        private string $email = '',
        private string $passwordHash = '',
        private int $roleId = 0,
        private string $status = 'active',
        private ?string $lastLogin = null,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function getRoleId(): int { return $this->roleId; }
    public function getStatus(): string { return $this->status; }
    public function getLastLogin(): ?string { return $this->lastLogin; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    // Setters
    public function setId(?int $id): void { $this->id = $id; }
    public function setUsername(string $val): void { $this->username = $val; }
    public function setEmail(string $val): void { $this->email = $val; }
    public function setPasswordHash(string $hash): void { $this->passwordHash = $hash; }
    public function setRoleId(int $id): void { $this->roleId = $id; }
    public function setStatus(string $val): void { $this->status = $val; }
    public function setLastLogin(?string $dt): void { $this->lastLogin = $dt; }
    public function setCreatedAt(?string $dt): void { $this->createdAt = $dt; }
    public function setUpdatedAt(?string $dt): void { $this->updatedAt = $dt; }

    /**
     * Return array representation (keys match DB columns).
     */
    public function toArray(): array
    {
        return [
            'id'            => $this->id,
            'username'      => $this->username,
            'email'         => $this->email,
            'password_hash' => $this->passwordHash,
            'role_id'       => $this->roleId,
            'status'        => $this->status,
            'last_login'    => $this->lastLogin,
            'created_at'    => $this->createdAt,
            'updated_at'    => $this->updatedAt,
        ];
    }
}