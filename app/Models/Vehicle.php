<?php
/**
 * Vehicle Model
 *
 * Represents a vehicle from the 'vehicles' table.
 * All property names match the database columns.
 */

namespace App\Models;

class Vehicle
{
    /**
     * @param int|null $id                Vehicle ID (null if not yet persisted)
     * @param string   $brand             Manufacturer
     * @param string   $model             Model name
     * @param int      $year              Year of manufacture
     * @param string   $registrationNumber Registration plate
     * @param int|null $categoryId        FK to vehicle_categories (optional)
     * @param string   $transmission      'manual' or 'automatic'
     * @param string   $fuelType          'petrol','diesel','electric','hybrid'
     * @param int      $seats             Number of seats
     * @param int      $doors             Number of doors
     * @param string|null $description    Textual description
     * @param string|null $imagePath      Path to uploaded image
     * @param float    $dailyPrice        Base daily rental price
     * @param string   $status            'active','maintenance','inactive'
     * @param string|null $createdAt      Creation timestamp (Y-m-d H:i:s)
     * @param string|null $updatedAt      Last update timestamp
     */
    public function __construct(
        private ?int $id = null,
        private string $brand = '',
        private string $model = '',
        private int $year = 0,
        private string $registrationNumber = '',
        private ?int $categoryId = null,
        private string $transmission = 'manual',
        private string $fuelType = 'petrol',
        private int $seats = 5,
        private int $doors = 4,
        private ?string $description = null,
        private ?string $imagePath = null,
        private float $dailyPrice = 0.0,
        private string $status = 'active',
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
    }

    // ----------------------------------------------------------------
    // Getters (fluent API for read‑only access, but properties are private)
    // ----------------------------------------------------------------

    public function getId(): ?int { return $this->id; }
    public function getBrand(): string { return $this->brand; }
    public function getModel(): string { return $this->model; }
    public function getYear(): int { return $this->year; }
    public function getRegistrationNumber(): string { return $this->registrationNumber; }
    public function getCategoryId(): ?int { return $this->categoryId; }
    public function getTransmission(): string { return $this->transmission; }
    public function getFuelType(): string { return $this->fuelType; }
    public function getSeats(): int { return $this->seats; }
    public function getDoors(): int { return $this->doors; }
    public function getDescription(): ?string { return $this->description; }
    public function getImagePath(): ?string { return $this->imagePath; }
    public function getDailyPrice(): float { return $this->dailyPrice; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    // ----------------------------------------------------------------
    // Setters (for building or modifying after creation)
    // ----------------------------------------------------------------

    public function setId(?int $id): void { $this->id = $id; }
    public function setBrand(string $brand): void { $this->brand = $brand; }
    public function setModel(string $model): void { $this->model = $model; }
    public function setYear(int $year): void { $this->year = $year; }
    public function setRegistrationNumber(string $reg): void { $this->registrationNumber = $reg; }
    public function setCategoryId(?int $categoryId): void { $this->categoryId = $categoryId; }
    public function setTransmission(string $trans): void { $this->transmission = $trans; }
    public function setFuelType(string $fuel): void { $this->fuelType = $fuel; }
    public function setSeats(int $seats): void { $this->seats = $seats; }
    public function setDoors(int $doors): void { $this->doors = $doors; }
    public function setDescription(?string $desc): void { $this->description = $desc; }
    public function setImagePath(?string $path): void { $this->imagePath = $path; }
    public function setDailyPrice(float $price): void { $this->dailyPrice = $price; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setCreatedAt(?string $dt): void { $this->createdAt = $dt; }
    public function setUpdatedAt(?string $dt): void { $this->updatedAt = $dt; }

    /**
     * Convert the model to an associative array.
     * Useful for JSON serialization or passing to repositories.
     */
    public function toArray(): array
    {
        return [
            'id'                  => $this->id,
            'brand'               => $this->brand,
            'model'               => $this->model,
            'year'                => $this->year,
            'registration_number' => $this->registrationNumber,
            'category_id'         => $this->categoryId,
            'transmission'        => $this->transmission,
            'fuel_type'           => $this->fuelType,
            'seats'               => $this->seats,
            'doors'               => $this->doors,
            'description'         => $this->description,
            'image_path'          => $this->imagePath,
            'daily_price'         => $this->dailyPrice,
            'status'              => $this->status,
            'created_at'          => $this->createdAt,
            'updated_at'          => $this->updatedAt,
        ];
    }
}