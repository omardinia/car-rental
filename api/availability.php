<?php
/**
 * API — Vehicle Availability
 *
 * GET /api/availability.php?vehicle_id=1&pickup_date=2026-09-01&return_date=2026-09-05
 *
 * Returns JSON:
 * {
 *   "success": true,
 *   "data": {
 *       "available": true,
 *       "reason": null
 *   }
 * }
 * Or on error:
 * {
 *   "success": false,
 *   "message": "Error description"
 * }
 */

// Set JSON content type
header('Content-Type: application/json');

try {
    // Bootstrap loads config, database, and starts session (session not strictly needed but harmless)
    require_once __DIR__ . '/../includes/bootstrap.php';
    require_once __DIR__ . '/../includes/validation.php';
    require_once __DIR__ . '/../app/Services/AvailabilityService.php';

    use App\Services\AvailabilityService;

    // Only allow GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed. Use GET.']);
        exit;
    }

    // Retrieve and trim input
    $vehicleId  = isset($_GET['vehicle_id']) ? trim($_GET['vehicle_id']) : '';
    $pickupDate = isset($_GET['pickup_date']) ? trim($_GET['pickup_date']) : '';
    $returnDate = isset($_GET['return_date']) ? trim($_GET['return_date']) : '';

    // Validate required presence
    $errors = [];
    if ($vehicleId === '') {
        $errors[] = 'vehicle_id is required.';
    }
    if ($pickupDate === '') {
        $errors[] = 'pickup_date is required.';
    }
    if ($returnDate === '') {
        $errors[] = 'return_date is required.';
    }
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        exit;
    }

    // Validate vehicle_id is a positive integer
    if (!filter_var($vehicleId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'vehicle_id must be a positive integer.']);
        exit;
    }
    $vehicleId = (int)$vehicleId;

    // Validate date formats and order using Validator
    $dateErrors = Validator::bookingDates($pickupDate, $returnDate);
    if (!empty($dateErrors)) {
        http_response_code(400);
        // Pick the first error message
        echo json_encode(['success' => false, 'message' => reset($dateErrors)]);
        exit;
    }

    // Use the shared service
    $availabilityService = new AvailabilityService();
    $result = $availabilityService->checkAvailability($vehicleId, $pickupDate, $returnDate);

    // Success – even if not available, it's a successful check
    echo json_encode([
        'success' => true,
        'data'    => [
            'available' => $result['available'],
            'reason'    => $result['reason'],
        ]
    ]);

} catch (\Exception $e) {
    // Log the real error, return generic message
    error_log('API availability error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal error occurred.']);
}