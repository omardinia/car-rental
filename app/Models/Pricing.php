<?php
/**
 * Pricing Model
 *
 * Represents a pricing rule from the 'pricing' table.
 */

namespace App\Models;

class Pricing
{
    /**
     * @param int|null $id
     * @param int|null $vehicleId        FK to vehicles.id (nullable for category/global rules)
     * @param int|null $categoryId       FK to vehicle_categories.id (nullable)
     * @param string $startDate          Y-m-d (inclusive)
     * @param string $endDate            Y-m-d (exclusive)
     * @param float|null $dailyPriceOverride Overrides base daily price during this period
     * @param float $multiplier          Applied to the base daily price (default 1.00)
     * @param string|null $description
     * @param string|null $createdAt
     * @param string|null $updatedAt
     */
    public function __construct(
        private ?int $id = null,
        private ?int $vehicleId = null,
        private ?int $categoryId = null,
        private string $startDate = '',
        private string $endDate = '',
        private ?float $dailyPriceOverride = null,
        private float $multiplier = 1.00,
        private ?string $description = null,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getVehicleId(): ?int { return $this->vehicleId; }
    public function getCategoryId(): ?int { return $this->categoryId; }
    public function getStartDate(): string { return $this->startDate; }
    public function getEndDate(): string { return $this->endDate; }
    public function getDailyPriceOverride(): ?float { return $this->dailyPriceOverride; }
    public function getMultiplier(): float { return $this->multiplier; }
    public function getDescription(): ?string { return $this->description; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    // Setters
    public function setId(?int $id): void { $this->id = $id; }
    public function setVehicleId(?int $id): void { $this->vehicleId = $id; }
    public function setCategoryId(?int $id): void { $this->categoryId = $id; }
    public function setStartDate(string $date): void { $this->startDate = $date; }
    public function setEndDate(string $date): void { $this->endDate = $date; }
    public function setDailyPriceOverride(?float $price): void { $this->dailyPriceOverride = $price; }
    public function setMultiplier(float $mult): void { $this->multiplier = $mult; }
    public function setDescription(?string $desc): void { $this->description = $desc; }
    public function setCreatedAt(?string $dt): void { $this->createdAt = $dt; }
    public function setUpdatedAt(?string $dt): void { $this->updatedAt = $dt; }

    /**
     * Convert to array with snake_case keys matching the DB.
     */
    public function toArray(): array
    {
        return [
            'id'                    => $this->id,
            'vehicle_id'            => $this->vehicleId,
            'category_id'           => $this->categoryId,
            'start_date'            => $this->startDate,
            'end_date'              => $this->endDate,
            'daily_price_override'  => $this->dailyPriceOverride,
            'multiplier'            => $this->multiplier,
            'description'           => $this->description,
            'created_at'            => $this->createdAt,
            'updated_at'            => $this->updatedAt,
        ];
    }
}