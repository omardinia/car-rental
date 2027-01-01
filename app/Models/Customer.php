<?php
/**
 * Customer Model
 *
 * Represents a customer from the 'customers' table.
 */

namespace App\Models;

class Customer
{
    /**
     * @param int|null $id
     * @param string $firstName
     * @param string $lastName
     * @param string $email
     * @param string|null $phone
     * @param string|null $address
     * @param string|null $dateOfBirth
     * @param string|null $drivingLicenseNumber
     * @param string|null $drivingLicenseExpiry
     * @param string $verificationStatus 'pending','verified','rejected'
     * @param string|null $notes
     * @param string $status 'active','inactive'
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        private ?int $id = null,
        private string $firstName = '',
        private string $lastName = '',
        private string $email = '',
        private ?string $phone = null,
        private ?string $address = null,
        private ?string $dateOfBirth = null,
        private ?string $drivingLicenseNumber = null,
        private ?string $drivingLicenseExpiry = null,
        private string $verificationStatus = 'pending',
        private ?string $notes = null,
        private string $status = 'active',
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function getEmail(): string { return $this->email; }
    public function getPhone(): ?string { return $this->phone; }
    public function getAddress(): ?string { return $this->address; }
    public function getDateOfBirth(): ?string { return $this->dateOfBirth; }
    public function getDrivingLicenseNumber(): ?string { return $this->drivingLicenseNumber; }
    public function getDrivingLicenseExpiry(): ?string { return $this->drivingLicenseExpiry; }
    public function getVerificationStatus(): string { return $this->verificationStatus; }
    public function getNotes(): ?string { return $this->notes; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    // Setters
    public function setId(?int $id): void { $this->id = $id; }
    public function setFirstName(string $val): void { $this->firstName = $val; }
    public function setLastName(string $val): void { $this->lastName = $val; }
    public function setEmail(string $val): void { $this->email = $val; }
    public function setPhone(?string $val): void { $this->phone = $val; }
    public function setAddress(?string $val): void { $this->address = $val; }
    public function setDateOfBirth(?string $val): void { $this->dateOfBirth = $val; }
    public function setDrivingLicenseNumber(?string $val): void { $this->drivingLicenseNumber = $val; }
    public function setDrivingLicenseExpiry(?string $val): void { $this->drivingLicenseExpiry = $val; }
    public function setVerificationStatus(string $val): void { $this->verificationStatus = $val; }
    public function setNotes(?string $val): void { $this->notes = $val; }
    public function setStatus(string $val): void { $this->status = $val; }
    public function setCreatedAt(?string $val): void { $this->createdAt = $val; }
    public function setUpdatedAt(?string $val): void { $this->updatedAt = $val; }

    /**
     * Convert to array (keys match DB columns).
     */
    public function toArray(): array
    {
        return [
            'id'                     => $this->id,
            'first_name'             => $this->firstName,
            'last_name'              => $this->lastName,
            'email'                  => $this->email,
            'phone'                  => $this->phone,
            'address'                => $this->address,
            'date_of_birth'          => $this->dateOfBirth,
            'driving_license_number' => $this->drivingLicenseNumber,
            'driving_license_expiry' => $this->drivingLicenseExpiry,
            'verification_status'    => $this->verificationStatus,
            'notes'                  => $this->notes,
            'status'                 => $this->status,
            'created_at'             => $this->createdAt,
            'updated_at'             => $this->updatedAt,
        ];
    }
}