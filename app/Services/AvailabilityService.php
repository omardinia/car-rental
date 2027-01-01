<?php
/**
 * Availability Service
 *
 * Determines whether a vehicle can be rented for a given date range,
 * taking into account:
 *   1. Vehicle existence and active status.
 *   2. Overlapping maintenance records.
 *   3. Overlapping blocked dates (vehicle‑specific or fleet‑wide).
 *   4. Overlapping bookings with status pending, confirmed, active, or overdue.
 *
 * All checks use the half‑open interval [pickup_date, return_date).
 * The return date is not a rental day, so a booking ending on day X
 * makes the vehicle available from day X onward.
 */

namespace App\Services;

require_once __DIR__ . '/../Repositories/VehicleRepository.php';
require_once __DIR__ . '/../../includes/database.php';

use App\Repositories\VehicleRepository;
use PDO;

class AvailabilityService
{
    private VehicleRepository $vehicleRepo;
    private PDO $pdo;

    public function __construct()
    {
        $this->vehicleRepo = new VehicleRepository();
        $this->pdo = \Database::getConnection();
    }

    /**
     * Check if a vehicle is available for the requested period.
     *
     * @param int    $vehicleId
     * @param string $pickupDate  Y-m-d (inclusive)
     * @param string $returnDate  Y-m-d (exclusive)
     * @param int|null $excludeBookingId  Optional booking ID to ignore (for edits)
     * @return array [
     *   'available' => bool,
     *   'reason'    => string|null   // explanation if not available
     * ]
     */
    public function checkAvailability(
        int $vehicleId,
        string $pickupDate,
        string $returnDate,
        ?int $excludeBookingId = null
    ): array {
        // 1. Vehicle must exist and be active
        $vehicle = $this->vehicleRepo->findById($vehicleId);
        if (!$vehicle) {
            return ['available' => false, 'reason' => 'Vehicle not found.'];
        }
        if ($vehicle->getStatus() === 'inactive') {
            return ['available' => false, 'reason' => 'Vehicle is inactive.'];
        }

        // 2. No overlapping maintenance
        if ($this->hasMaintenanceOverlap($vehicleId, $pickupDate, $returnDate)) {
            return ['available' => false, 'reason' => 'Vehicle is under maintenance during this period.'];
        }

        // 3. No overlapping blocked dates
        if ($this->hasBlockedDateOverlap($vehicleId, $pickupDate, $returnDate)) {
            return ['available' => false, 'reason' => 'Dates are blocked for this vehicle.'];
        }

        // 4. No overlapping active/reserved bookings (including overdue)
        if ($this->hasBookingOverlap($vehicleId, $pickupDate, $returnDate, $excludeBookingId)) {
            return ['available' => false, 'reason' => 'Vehicle already booked for this period.'];
        }

        return ['available' => true, 'reason' => null];
    }

    /**
     * Check for maintenance records that overlap the rental period.
     */
    private function hasMaintenanceOverlap(int $vehicleId, string $pickupDate, string $returnDate): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM vehicle_maintenance
             WHERE vehicle_id = :vehicle_id
               AND start_date < :return_date
               AND end_date > :pickup_date"
        );
        $stmt->execute([
            'vehicle_id'  => $vehicleId,
            'pickup_date' => $pickupDate,
            'return_date' => $returnDate,
        ]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Check for blocked dates (vehicle‑specific or fleet‑wide) that overlap.
     */
    private function hasBlockedDateOverlap(int $vehicleId, string $pickupDate, string $returnDate): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM blocked_dates
             WHERE (vehicle_id = :vehicle_id OR vehicle_id IS NULL)
               AND start_date < :return_date
               AND end_date > :pickup_date"
        );
        $stmt->execute([
            'vehicle_id'  => $vehicleId,
            'pickup_date' => $pickupDate,
            'return_date' => $returnDate,
        ]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Check for overlapping bookings that have status pending, confirmed, active, or overdue.
     *
     * @param int      $vehicleId
     * @param string   $pickupDate
     * @param string   $returnDate
     * @param int|null $excludeBookingId  Optional booking ID to ignore (for edit scenarios)
     * @return bool
     */
    private function hasBookingOverlap(
        int $vehicleId,
        string $pickupDate,
        string $returnDate,
        ?int $excludeBookingId = null
    ): bool {
        // Build the list of status IDs that constitute an active conflict
        $statusNames = ['pending', 'confirmed', 'active', 'overdue'];
        $placeholders = implode(',', array_fill(0, count($statusNames), '?'));

        $sql = "SELECT COUNT(*) FROM bookings
                WHERE vehicle_id = ?
                  AND booking_status_id IN (SELECT id FROM booking_statuses WHERE name IN ($placeholders))
                  AND pickup_date < ?
                  AND return_date > ?";

        $params = array_merge(
            [$vehicleId],
            $statusNames,
            [$returnDate, $pickupDate]
        );

        if ($excludeBookingId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeBookingId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
}