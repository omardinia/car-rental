<?php
/**
 * Booking Model
 *
 * Represents a booking from the 'bookings' table.
 */

namespace App\Models;

class Booking
{
    /**
     * @param int|null $id
     * @param string $bookingReference  e.g., "CR-2026-000001"
     * @param int $vehicleId
     * @param int $customerId
     * @param string $pickupDate        Y-m-d
     * @param string $returnDate        Y-m-d
     * @param string|null $pickupLocation
     * @param string|null $returnLocation
     * @param float $basePrice
     * @param float $discount
     * @param float $additionalCharges
     * @param float $manualAdjustment
     * @param float $totalPrice
     * @param string $paymentStatus     'unpaid','partially_paid','paid','refunded'
     * @param int $bookingStatusId      FK to booking_statuses.id
     * @param string $source            'website','admin'
     * @param string|null $notes
     * @param int|null $createdBy       FK to users.id
     * @param string|null $createdAt    Y-m-d H:i:s
     * @param string|null $updatedAt    Y-m-d H:i:s
     */
    public function __construct(
        private ?int $id = null,
        private string $bookingReference = '',
        private int $vehicleId = 0,
        private int $customerId = 0,
        private string $pickupDate = '',
        private string $returnDate = '',
        private ?string $pickupLocation = null,
        private ?string $returnLocation = null,
        private float $basePrice = 0.0,
        private float $discount = 0.0,
        private float $additionalCharges = 0.0,
        private float $manualAdjustment = 0.0,
        private float $totalPrice = 0.0,
        private string $paymentStatus = 'unpaid',
        private int $bookingStatusId = 0,
        private string $source = 'website',
        private ?string $notes = null,
        private ?int $createdBy = null,
        private ?string $createdAt = null,
        private ?string $updatedAt = null,
    ) {
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getBookingReference(): string { return $this->bookingReference; }
    public function getVehicleId(): int { return $this->vehicleId; }
    public function getCustomerId(): int { return $this->customerId; }
    public function getPickupDate(): string { return $this->pickupDate; }
    public function getReturnDate(): string { return $this->returnDate; }
    public function getPickupLocation(): ?string { return $this->pickupLocation; }
    public function getReturnLocation(): ?string { return $this->returnLocation; }
    public function getBasePrice(): float { return $this->basePrice; }
    public function getDiscount(): float { return $this->discount; }
    public function getAdditionalCharges(): float { return $this->additionalCharges; }
    public function getManualAdjustment(): float { return $this->manualAdjustment; }
    public function getTotalPrice(): float { return $this->totalPrice; }
    public function getPaymentStatus(): string { return $this->paymentStatus; }
    public function getBookingStatusId(): int { return $this->bookingStatusId; }
    public function getSource(): string { return $this->source; }
    public function getNotes(): ?string { return $this->notes; }
    public function getCreatedBy(): ?int { return $this->createdBy; }
    public function getCreatedAt(): ?string { return $this->createdAt; }
    public function getUpdatedAt(): ?string { return $this->updatedAt; }

    // Setters
    public function setId(?int $id): void { $this->id = $id; }
    public function setBookingReference(string $ref): void { $this->bookingReference = $ref; }
    public function setVehicleId(int $id): void { $this->vehicleId = $id; }
    public function setCustomerId(int $id): void { $this->customerId = $id; }
    public function setPickupDate(string $date): void { $this->pickupDate = $date; }
    public function setReturnDate(string $date): void { $this->returnDate = $date; }
    public function setPickupLocation(?string $loc): void { $this->pickupLocation = $loc; }
    public function setReturnLocation(?string $loc): void { $this->returnLocation = $loc; }
    public function setBasePrice(float $price): void { $this->basePrice = $price; }
    public function setDiscount(float $disc): void { $this->discount = $disc; }
    public function setAdditionalCharges(float $charges): void { $this->additionalCharges = $charges; }
    public function setManualAdjustment(float $adj): void { $this->manualAdjustment = $adj; }
    public function setTotalPrice(float $total): void { $this->totalPrice = $total; }
    public function setPaymentStatus(string $status): void { $this->paymentStatus = $status; }
    public function setBookingStatusId(int $id): void { $this->bookingStatusId = $id; }
    public function setSource(string $source): void { $this->source = $source; }
    public function setNotes(?string $notes): void { $this->notes = $notes; }
    public function setCreatedBy(?int $userId): void { $this->createdBy = $userId; }
    public function setCreatedAt(?string $dt): void { $this->createdAt = $dt; }
    public function setUpdatedAt(?string $dt): void { $this->updatedAt = $dt; }

    /**
     * Convert to associative array (keys match DB columns).
     */
    public function toArray(): array
    {
        return [
            'id'                => $this->id,
            'booking_reference' => $this->bookingReference,
            'vehicle_id'        => $this->vehicleId,
            'customer_id'       => $this->customerId,
            'pickup_date'       => $this->pickupDate,
            'return_date'       => $this->returnDate,
            'pickup_location'   => $this->pickupLocation,
            'return_location'   => $this->returnLocation,
            'base_price'        => $this->basePrice,
            'discount'          => $this->discount,
            'additional_charges'=> $this->additionalCharges,
            'manual_adjustment' => $this->manualAdjustment,
            'total_price'       => $this->totalPrice,
            'payment_status'    => $this->paymentStatus,
            'booking_status_id' => $this->bookingStatusId,
            'source'            => $this->source,
            'notes'             => $this->notes,
            'created_by'        => $this->createdBy,
            'created_at'        => $this->createdAt,
            'updated_at'        => $this->updatedAt,
        ];
    }
}