<?php
/**
 * Booking Service
 *
 * Shared booking engine used by both admin and public website.
 * Now enforces payment‑before‑completion rule.
 */

namespace App\Services;

require_once __DIR__ . '/../Repositories/BookingRepository.php';
require_once __DIR__ . '/../Repositories/VehicleRepository.php';
require_once __DIR__ . '/../Repositories/CustomerRepository.php';
require_once __DIR__ . '/AvailabilityService.php';
require_once __DIR__ . '/PricingService.php';
require_once __DIR__ . '/AuditService.php';
require_once __DIR__ . '/../../includes/validation.php';
require_once __DIR__ . '/../../includes/database.php';
require_once __DIR__ . '/../../includes/config.php';

use App\Repositories\BookingRepository;
use App\Repositories\VehicleRepository;
use App\Repositories\CustomerRepository;
use App\Models\Booking;
use PDO;
use PDOException;

class BookingService
{
    private BookingRepository $bookingRepo;
    private AvailabilityService $availabilityService;
    private PricingService $pricingService;
    private VehicleRepository $vehicleRepo;
    private CustomerRepository $customerRepo;
    private AuditService $auditService;
    private PDO $pdo;

    private array $statusMap = [];

    private const STATUS_TRANSITIONS = [
        'pending'   => ['confirmed', 'cancelled'],
        'confirmed' => ['active', 'cancelled'],
        'active'    => ['overdue', 'completed'],
        'overdue'   => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function __construct()
    {
        $this->bookingRepo         = new BookingRepository();
        $this->availabilityService = new AvailabilityService();
        $this->pricingService      = new PricingService();
        $this->vehicleRepo         = new VehicleRepository();
        $this->customerRepo        = new CustomerRepository();
        $this->auditService        = new AuditService();
        $this->pdo                 = \Database::getConnection();
        $this->loadStatusMap();
    }

    private function loadStatusMap(): void
    {
        $stmt = $this->pdo->query("SELECT id, name FROM booking_statuses");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->statusMap[$row['name']] = (int)$row['id'];
        }
    }

    private function getStatusId(string $name): int
    {
        if (!isset($this->statusMap[$name])) {
            throw new \InvalidArgumentException("Unknown booking status '$name'.");
        }
        return $this->statusMap[$name];
    }

    // ============================================================
    // PUBLIC / ADMIN BOOKING CREATION
    // ============================================================

    public function createAdminBooking(array $data, ?int $createdBy = null): array
    {
        $data['source'] = 'admin';
        return $this->createBooking($data, $createdBy, true);
    }

    public function createPublicBooking(array $data): array
    {
        $data['source'] = 'website';
        $data['manual_adjustment'] = 0;
        return $this->createBooking($data, null, false);
    }

    private function createBooking(array $data, ?int $createdBy, bool $isAdmin): array
    {
        $errors = $this->validateBookingData($data, $isAdmin);
        if (!empty($errors)) {
            return $this->failure(null, $errors);
        }

        $vehicleId  = (int)$data['vehicle_id'];
        $customerId = (int)$data['customer_id'];
        $pickupDate = $data['pickup_date'];
        $returnDate = $data['return_date'];
        $discount          = (float)($data['discount'] ?? 0);
        $additionalCharges = (float)($data['additional_charges'] ?? 0);
        $manualAdjustment  = $isAdmin ? (float)($data['manual_adjustment'] ?? 0) : 0;

        $avail = $this->availabilityService->checkAvailability($vehicleId, $pickupDate, $returnDate);
        if (!$avail['available']) {
            return $this->failure(null, ['availability' => $avail['reason']]);
        }

        try {
            $this->pdo->beginTransaction();

            $lockStmt = $this->pdo->prepare("SELECT id FROM vehicles WHERE id = :id FOR UPDATE");
            $lockStmt->execute(['id' => $vehicleId]);

            $avail = $this->availabilityService->checkAvailability($vehicleId, $pickupDate, $returnDate);
            if (!$avail['available']) {
                $this->pdo->rollBack();
                return $this->failure(null, ['availability' => 'Vehicle no longer available.']);
            }

            $priceBreakdown = $this->pricingService->calculatePrice(
                $vehicleId,
                $pickupDate,
                $returnDate,
                $discount,
                $additionalCharges,
                $manualAdjustment
            );

            $statusName = $isAdmin ? 'confirmed' : 'pending';
            $statusId   = $this->getStatusId($statusName);

            $booking = new Booking(
                vehicleId:         $vehicleId,
                customerId:        $customerId,
                pickupDate:        $pickupDate,
                returnDate:        $returnDate,
                pickupLocation:    $data['pickup_location'] ?? null,
                returnLocation:    $data['return_location'] ?? null,
                basePrice:         $priceBreakdown['base_price'],
                discount:          $discount,
                additionalCharges: $additionalCharges,
                manualAdjustment:  $manualAdjustment,
                totalPrice:        $priceBreakdown['total_price'],
                bookingStatusId:   $statusId,
                source:            $data['source'],
                notes:             $data['notes'] ?? null,
                createdBy:         $createdBy,
            );

            $newId = $this->bookingRepo->create($booking);
            $booking->setId($newId);

            $this->insertStatusHistory($newId, null, $statusId, $createdBy);

            $this->auditService->log(
                userId:     $createdBy,
                action:     $isAdmin ? 'booking.admin_created' : 'booking.public_created',
                entityType: 'booking',
                entityId:   $newId,
                newValues:  [
                    'booking_reference' => $booking->getBookingReference(),
                    'vehicle_id'        => $vehicleId,
                    'customer_id'       => $customerId,
                    'pickup_date'       => $pickupDate,
                    'return_date'       => $returnDate,
                    'total_price'       => $priceBreakdown['total_price'],
                ]
            );

            $this->pdo->commit();

            return [
                'success' => true,
                'booking' => $booking,
                'errors'  => [],
            ];

        } catch (\Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            return $this->failure(null, ['system' => $e->getMessage()]);
        }
    }

    // ============================================================
    // STATUS MANAGEMENT – now enforces payment‑before‑completion
    // ============================================================

    /**
     * Change the status of a booking.
     * When moving to 'completed', the booking must be fully paid.
     *
     * @param int    $bookingId
     * @param string $newStatusName
     * @param string|null $reason
     * @param int|null $userId
     * @return array ['success' => bool, 'message' => string, 'details' => array|null]
     */
    public function changeStatus(int $bookingId, string $newStatusName, ?string $reason = null, ?int $userId = null): array
    {
        $booking = $this->bookingRepo->findById($bookingId);
        if (!$booking) {
            return ['success' => false, 'message' => 'Booking not found.'];
        }

        $currentStatusId   = $booking->getBookingStatusId();
        $currentStatusName = array_search($currentStatusId, $this->statusMap);
        if ($currentStatusName === false) {
            return ['success' => false, 'message' => 'Invalid current status.'];
        }

        $allowed = self::STATUS_TRANSITIONS[$currentStatusName] ?? [];
        if (!in_array($newStatusName, $allowed, true)) {
            return ['success' => false, 'message' => "Transition from '$currentStatusName' to '$newStatusName' is not allowed."];
        }

        // ---------- Payment check for completion ----------
        if ($newStatusName === 'completed') {
            // Fetch total paid from payments table
            $paidStmt = $this->pdo->prepare(
                "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :bid AND status = 'completed'"
            );
            $paidStmt->execute(['bid' => $bookingId]);
            $totalPaid = (float)$paidStmt->fetchColumn();

            $totalPrice = $booking->getTotalPrice();
            $outstanding = max(0, $totalPrice - $totalPaid);

            if ($outstanding > 0) {
                return [
                    'success' => false,
                    'message' => 'This booking cannot be completed because the payment has not been fully settled.',
                    'details' => [
                        'total_price'  => $totalPrice,
                        'paid'         => $totalPaid,
                        'outstanding'  => $outstanding,
                    ]
                ];
            }
        }

        $newStatusId = $this->getStatusId($newStatusName);

        try {
            $this->bookingRepo->updateStatus($bookingId, $newStatusId);
            $this->insertStatusHistory($bookingId, $currentStatusId, $newStatusId, $userId, $reason);

            $this->auditService->log(
                userId:     $userId,
                action:     'booking.status_changed',
                entityType: 'booking',
                entityId:   $bookingId,
                oldValues:  ['status' => $currentStatusName],
                newValues:  ['status' => $newStatusName, 'reason' => $reason],
            );

            return ['success' => true, 'message' => 'Status updated.'];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    // ============================================================
    // UPDATE BOOKING DETAILS (admin, for pending/confirmed)
    // ============================================================

    public function updateBooking(Booking $booking, array $data, ?int $userId = null): array
    {
        $currentStatusName = array_search($booking->getBookingStatusId(), $this->statusMap);
        if (!in_array($currentStatusName, ['pending', 'confirmed'])) {
            return $this->failure(null, ['status' => 'Can only edit bookings that are pending or confirmed.']);
        }

        $validateData = array_merge($booking->toArray(), $data);
        $errors = $this->validateBookingData($validateData, true);
        if (!empty($errors)) {
            return $this->failure(null, $errors);
        }

        $newPickup = $data['pickup_date'] ?? $booking->getPickupDate();
        $newReturn = $data['return_date'] ?? $booking->getReturnDate();
        $vehicleId = $booking->getVehicleId();

        $datesChanged = ($newPickup !== $booking->getPickupDate() || $newReturn !== $booking->getReturnDate());
        if ($datesChanged) {
            $avail = $this->availabilityService->checkAvailability(
                $vehicleId,
                $newPickup,
                $newReturn,
                $booking->getId()
            );
            if (!$avail['available']) {
                return $this->failure(null, ['availability' => $avail['reason']]);
            }
        }

        $discount    = (float)($data['discount'] ?? $booking->getDiscount());
        $additional  = (float)($data['additional_charges'] ?? $booking->getAdditionalCharges());
        $manual      = (float)($data['manual_adjustment'] ?? $booking->getManualAdjustment());

        $priceBreakdown = $this->pricingService->calculatePrice(
            $vehicleId,
            $newPickup,
            $newReturn,
            $discount,
            $additional,
            $manual
        );

        $booking->setPickupDate($newPickup);
        $booking->setReturnDate($newReturn);
        if (isset($data['pickup_location'])) $booking->setPickupLocation($data['pickup_location']);
        if (isset($data['return_location'])) $booking->setReturnLocation($data['return_location']);
        $booking->setBasePrice($priceBreakdown['base_price']);
        $booking->setDiscount($discount);
        $booking->setAdditionalCharges($additional);
        $booking->setManualAdjustment($manual);
        $booking->setTotalPrice($priceBreakdown['total_price']);
        if (isset($data['notes'])) $booking->setNotes($data['notes']);

        $this->bookingRepo->update($booking);

        $this->auditService->log(
            userId:     $userId,
            action:     'booking.updated',
            entityType: 'booking',
            entityId:   $booking->getId(),
            newValues:  $booking->toArray()
        );

        return ['success' => true, 'errors' => []];
    }

    // ============================================================
    // PRIVATE HELPERS
    // ============================================================

    private function validateBookingData(array $data, bool $isAdmin): array
    {
        $errors = [];

        if (empty($data['vehicle_id'])) $errors['vehicle_id'] = 'Vehicle is required.';
        if (empty($data['customer_id'])) $errors['customer_id'] = 'Customer is required.';

        if (empty($data['pickup_date'])) $errors['pickup_date'] = 'Pickup date is required.';
        if (empty($data['return_date'])) $errors['return_date'] = 'Return date is required.';
        if (!isset($errors['pickup_date']) && !isset($errors['return_date'])) {
            $dateErrors = \Validator::bookingDates($data['pickup_date'], $data['return_date']);
            $errors = array_merge($errors, $dateErrors);
        }

        if (empty($errors['vehicle_id'])) {
            $v = $this->vehicleRepo->findById((int)$data['vehicle_id']);
            if (!$v) {
                $errors['vehicle_id'] = 'Vehicle not found.';
            } elseif ($v->getStatus() === 'inactive') {
                $errors['vehicle_id'] = 'Vehicle is inactive.';
            }
        }

        if (empty($errors['customer_id'])) {
            $c = $this->customerRepo->findById((int)$data['customer_id']);
            if (!$c) {
                $errors['customer_id'] = 'Customer not found.';
            }
        }

        return $errors;
    }

    private function insertStatusHistory(int $bookingId, ?int $oldStatusId, int $newStatusId, ?int $changedBy, ?string $reason = null): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO booking_status_history (booking_id, old_status_id, new_status_id, changed_by, reason)
             VALUES (:bid, :old, :new, :changer, :reason)"
        );
        $stmt->execute([
            'bid'     => $bookingId,
            'old'     => $oldStatusId,
            'new'     => $newStatusId,
            'changer' => $changedBy,
            'reason'  => $reason,
        ]);
    }

    private function failure(?Booking $booking, array $errors): array
    {
        return [
            'success' => false,
            'booking' => $booking,
            'errors'  => $errors,
        ];
    }
}