<?php
/**
 * Booking Repository
 *
 * Handles database CRUD and queries for the 'bookings' table.
 */

namespace App\Repositories;

require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../Models/Booking.php';

use App\Models\Booking;
use PDO;

class BookingRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = \Database::getConnection();
    }

    /**
     * Retrieve a paginated list of bookings with optional filters and sorting.
     *
     * @param array $filters  Associative array of filters:
     *   - booking_status_id (int)
     *   - vehicle_id        (int)
     *   - customer_id       (int)
     *   - source            (string) 'website','admin'
     *   - payment_status    (string) 'unpaid','paid', etc.
     *   - search            (string) searches booking_reference
     *   - date_from         (string) Y-m-d pickup start
     *   - date_to           (string) Y-m-d pickup end
     * @param int   $page    Page number (1-based)
     * @param int   $perPage Records per page
     * @param string $sortBy Column to sort by (default 'created_at')
     * @param string $order  'asc' or 'desc' (default 'desc')
     * @return array {
     *   'bookings' => Booking[],
     *   'total'    => int,
     *   'page'     => int,
     *   'perPage'  => int
     * }
     */
    public function getAll(array $filters = [], int $page = 1, int $perPage = 20, string $sortBy = 'created_at', string $order = 'desc'): array
    {
        $allowedSortColumns = ['id', 'booking_reference', 'pickup_date', 'return_date', 'total_price', 'created_at', 'booking_status_id'];
        if (!in_array($sortBy, $allowedSortColumns)) {
            $sortBy = 'created_at';
        }
        $order = strtolower($order) === 'asc' ? 'ASC' : 'DESC';

        $where = [];
        $params = [];

        if (!empty($filters['booking_status_id'])) {
            $where[] = "b.booking_status_id = :status_id";
            $params['status_id'] = (int)$filters['booking_status_id'];
        }

        if (!empty($filters['vehicle_id'])) {
            $where[] = "b.vehicle_id = :vehicle_id";
            $params['vehicle_id'] = (int)$filters['vehicle_id'];
        }

        if (!empty($filters['customer_id'])) {
            $where[] = "b.customer_id = :customer_id";
            $params['customer_id'] = (int)$filters['customer_id'];
        }

        if (!empty($filters['source'])) {
            $where[] = "b.source = :source";
            $params['source'] = $filters['source'];
        }

        if (!empty($filters['payment_status'])) {
            $where[] = "b.payment_status = :payment_status";
            $params['payment_status'] = $filters['payment_status'];
        }

        if (!empty($filters['search'])) {
            $where[] = "b.booking_reference LIKE :search";
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['date_from'])) {
            $where[] = "b.pickup_date >= :date_from";
            $params['date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = "b.pickup_date <= :date_to";
            $params['date_to'] = $filters['date_to'];
        }

        $whereClause = '';
        if (!empty($where)) {
            $whereClause = 'WHERE ' . implode(' AND ', $where);
        }

        // Count total matching records
        $countSql = "SELECT COUNT(*) FROM bookings b $whereClause";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Pagination
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT b.*
                FROM bookings b
                $whereClause
                ORDER BY b.{$sortBy} {$order}
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue(":$key", $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $bookings = array_map([$this, 'mapRowToModel'], $rows);

        return [
            'bookings' => $bookings,
            'total'    => $total,
            'page'     => $page,
            'perPage'  => $perPage,
        ];
    }

    /**
     * Find a booking by ID.
     *
     * @param int $id
     * @return Booking|null
     */
    public function findById(int $id): ?Booking
    {
        $stmt = $this->pdo->prepare("SELECT * FROM bookings WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->mapRowToModel($row) : null;
    }

    /**
     * Find a booking by its unique reference.
     *
     * @param string $reference
     * @return Booking|null
     */
    public function findByReference(string $reference): ?Booking
    {
        $stmt = $this->pdo->prepare("SELECT * FROM bookings WHERE booking_reference = :ref");
        $stmt->execute(['ref' => $reference]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->mapRowToModel($row) : null;
    }

    /**
     * Generate a unique booking reference in the format CR-YYYY-XXXXXX.
     *
     * @return string
     */
    public function generateReference(): string
    {
        $year = date('Y');
        // Get the last inserted reference for this year (could be improved with a sequence table)
        $stmt = $this->pdo->prepare(
            "SELECT MAX(booking_reference) FROM bookings WHERE booking_reference LIKE :pattern"
        );
        $stmt->execute(['pattern' => "CR-{$year}-%"]);
        $maxRef = $stmt->fetchColumn();

        if ($maxRef) {
            $parts = explode('-', $maxRef);
            $num = (int)end($parts) + 1;
        } else {
            $num = 1;
        }

        return sprintf('CR-%s-%06d', $year, $num);
    }

    /**
     * Create a new booking and return its ID.
     *
     * @param Booking $booking
     * @return int
     */
    public function create(Booking $booking): int
    {
        // If no reference, generate one
        if (empty($booking->getBookingReference())) {
            $booking->setBookingReference($this->generateReference());
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO bookings
             (booking_reference, vehicle_id, customer_id, pickup_date, return_date,
              pickup_location, return_location, base_price, discount, additional_charges,
              manual_adjustment, total_price, payment_status, booking_status_id, source,
              notes, created_by)
             VALUES
             (:ref, :vehicle_id, :customer_id, :pickup_date, :return_date,
              :pickup_location, :return_location, :base_price, :discount, :additional_charges,
              :manual_adjustment, :total_price, :payment_status, :booking_status_id, :source,
              :notes, :created_by)"
        );

        $stmt->execute([
            'ref'               => $booking->getBookingReference(),
            'vehicle_id'        => $booking->getVehicleId(),
            'customer_id'       => $booking->getCustomerId(),
            'pickup_date'       => $booking->getPickupDate(),
            'return_date'       => $booking->getReturnDate(),
            'pickup_location'   => $booking->getPickupLocation(),
            'return_location'   => $booking->getReturnLocation(),
            'base_price'        => $booking->getBasePrice(),
            'discount'          => $booking->getDiscount(),
            'additional_charges'=> $booking->getAdditionalCharges(),
            'manual_adjustment' => $booking->getManualAdjustment(),
            'total_price'       => $booking->getTotalPrice(),
            'payment_status'    => $booking->getPaymentStatus(),
            'booking_status_id' => $booking->getBookingStatusId(),
            'source'            => $booking->getSource(),
            'notes'             => $booking->getNotes(),
            'created_by'        => $booking->getCreatedBy(),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Update an existing booking. Returns true if a row was affected.
     *
     * @param Booking $booking
     * @return bool
     */
    public function update(Booking $booking): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE bookings SET
                vehicle_id = :vehicle_id,
                customer_id = :customer_id,
                pickup_date = :pickup_date,
                return_date = :return_date,
                pickup_location = :pickup_location,
                return_location = :return_location,
                base_price = :base_price,
                discount = :discount,
                additional_charges = :additional_charges,
                manual_adjustment = :manual_adjustment,
                total_price = :total_price,
                payment_status = :payment_status,
                booking_status_id = :booking_status_id,
                notes = :notes
            WHERE id = :id"
        );

        $stmt->execute([
            'vehicle_id'        => $booking->getVehicleId(),
            'customer_id'       => $booking->getCustomerId(),
            'pickup_date'       => $booking->getPickupDate(),
            'return_date'       => $booking->getReturnDate(),
            'pickup_location'   => $booking->getPickupLocation(),
            'return_location'   => $booking->getReturnLocation(),
            'base_price'        => $booking->getBasePrice(),
            'discount'          => $booking->getDiscount(),
            'additional_charges'=> $booking->getAdditionalCharges(),
            'manual_adjustment' => $booking->getManualAdjustment(),
            'total_price'       => $booking->getTotalPrice(),
            'payment_status'    => $booking->getPaymentStatus(),
            'booking_status_id' => $booking->getBookingStatusId(),
            'notes'             => $booking->getNotes(),
            'id'                => $booking->getId(),
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Update only the status of a booking (use service for status transitions).
     *
     * @param int $bookingId
     * @param int $statusId
     * @return bool
     */
    public function updateStatus(int $bookingId, int $statusId): bool
    {
        $stmt = $this->pdo->prepare("UPDATE bookings SET booking_status_id = :status_id WHERE id = :id");
        $stmt->execute(['status_id' => $statusId, 'id' => $bookingId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Map a database row to a Booking model.
     *
     * @param array $row
     * @return Booking
     */
    private function mapRowToModel(array $row): Booking
    {
        return new Booking(
            id:                (int)$row['id'],
            bookingReference:  $row['booking_reference'],
            vehicleId:         (int)$row['vehicle_id'],
            customerId:        (int)$row['customer_id'],
            pickupDate:        $row['pickup_date'],
            returnDate:        $row['return_date'],
            pickupLocation:    $row['pickup_location'],
            returnLocation:    $row['return_location'],
            basePrice:         (float)$row['base_price'],
            discount:          (float)$row['discount'],
            additionalCharges: (float)$row['additional_charges'],
            manualAdjustment:  (float)$row['manual_adjustment'],
            totalPrice:        (float)$row['total_price'],
            paymentStatus:     $row['payment_status'],
            bookingStatusId:   (int)$row['booking_status_id'],
            source:            $row['source'],
            notes:             $row['notes'],
            createdBy:         $row['created_by'] ? (int)$row['created_by'] : null,
            createdAt:         $row['created_at'],
            updatedAt:         $row['updated_at']
        );
    }
}