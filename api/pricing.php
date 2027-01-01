<?php
/**
 * API — Pricing Estimate
 *
 * GET /api/pricing.php?vehicle_id=1&pickup_date=2026-09-01&return_date=2026-09-05&discount=10&additional_charges=5
 *
 * Returns JSON:
 * {
 *   "success": true,
 *   "data": {
 *       "base_price": 225.00,
 *       "discount": 10.00,
 *       "additional_charges": 5.00,
 *       "manual_adjustment": 0.00,
 *       "total_price": 220.00,
 *       "rental_days": 5,
 *       "currency": "USD"
 *   }
 * }
 * Or on error:
 * {
 *   "success": false,
 *   "message": "Error description"
 * }
 */

header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../includes/bootstrap.php';
    require_once __DIR__ . '/../includes/validation.php';
    require_once __DIR__ . '/../app/Services/PricingService.php';

    use App\Services\PricingService;

    // Only GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed. Use GET.']);
        exit;
    }

    // Read and trim inputs
    $vehicleId   = trim($_GET['vehicle_id'] ?? '');
    $pickupDate  = trim($_GET['pickup_date'] ?? '');
    $returnDate  = trim($_GET['return_date'] ?? '');
    $discount    = trim($_GET['discount'] ?? '0');
    $additional  = trim($_GET['additional_charges'] ?? '0');
    // manual_adjustment is not accepted from public clients – force to 0
    $manual      = 0;

    // Required fields
    $errors = [];
    if ($vehicleId === '') $errors[] = 'vehicle_id is required.';
    if ($pickupDate === '') $errors[] = 'pickup_date is required.';
    if ($returnDate === '') $errors[] = 'return_date is required.';
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        exit;
    }

    // Validate vehicle_id
    if (!filter_var($vehicleId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'vehicle_id must be a positive integer.']);
        exit;
    }
    $vehicleId = (int)$vehicleId;

    // Validate date formats and order
    $dateErrors = Validator::bookingDates($pickupDate, $returnDate);
    if (!empty($dateErrors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => reset($dateErrors)]);
        exit;
    }

    // Validate numeric fields
    $discount = filter_var($discount, FILTER_VALIDATE_FLOAT);
    $additional = filter_var($additional, FILTER_VALIDATE_FLOAT);
    if ($discount === false || $discount < 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'discount must be a non-negative number.']);
        exit;
    }
    if ($additional === false || $additional < 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'additional_charges must be a non-negative number.']);
        exit;
    }

    $discount   = (float)$discount;
    $additional = (float)$additional;

    // Call the shared pricing service
    $pricingService = new PricingService();
    $breakdown = $pricingService->calculatePrice(
        $vehicleId,
        $pickupDate,
        $returnDate,
        $discount,
        $additional,
        $manual // always 0
    );

    // Success response
    echo json_encode([
        'success' => true,
        'data'    => $breakdown,
    ]);

} catch (\InvalidArgumentException $e) {
    // e.g., vehicle not found
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (\Exception $e) {
    error_log('API pricing error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal error occurred.']);
}