<?php
/**
 * API — Vehicle Listing
 *
 * GET /api/vehicles.php
 * Optional parameters:
 *   pickup_date, return_date   – if both present, only available vehicles are returned
 *   category_id                – filter by vehicle category
 *   search                     – free‑text search (brand, model, registration)
 *
 * Returns JSON:
 * {
 *   "success": true,
 *   "data": [
 *       {
 *           "id": 1,
 *           "brand": "Toyota",
 *           "model": "Yaris",
 *           "year": 2024,
 *           "registration_number": "ABC-1234",
 *           "category_id": 1,
 *           "transmission": "automatic",
 *           "fuel_type": "petrol",
 *           "seats": 5,
 *           "doors": 4,
 *           "description": "...",
 *           "image_path": "...",
 *           "daily_price": 45.00,
 *           "status": "active",
 *           "available": true          // only present when dates are given
 *       },
 *       ...
 *   ]
 * }
 */

header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../includes/bootstrap.php';
    require_once __DIR__ . '/../includes/validation.php';
    require_once __DIR__ . '/../app/Services/VehicleService.php';
    require_once __DIR__ . '/../app/Services/AvailabilityService.php';

    use App\Services\VehicleService;
    use App\Services\AvailabilityService;

    // Only GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed. Use GET.']);
        exit;
    }

    // Read optional parameters
    $pickupDate  = trim($_GET['pickup_date'] ?? '');
    $returnDate  = trim($_GET['return_date'] ?? '');
    $categoryId  = isset($_GET['category_id']) ? trim($_GET['category_id']) : '';
    $search      = trim($_GET['search'] ?? '');

    // If either pickup or return is given, both must be valid
    $checkAvailability = false;
    if ($pickupDate !== '' || $returnDate !== '') {
        if ($pickupDate === '' || $returnDate === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Both pickup_date and return_date are required for availability filtering.']);
            exit;
        }
        // Validate dates
        $dateErrors = Validator::bookingDates($pickupDate, $returnDate);
        if (!empty($dateErrors)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => reset($dateErrors)]);
            exit;
        }
        $checkAvailability = true;
    }

    // Validate category_id if provided
    if ($categoryId !== '') {
        if (!filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'category_id must be a positive integer.']);
            exit;
        }
        $categoryId = (int)$categoryId;
    } else {
        $categoryId = null;
    }

    // Build filters for VehicleService (only active vehicles for public API)
    $filters = ['status' => 'active'];
    if ($categoryId) {
        $filters['category_id'] = $categoryId;
    }
    if ($search !== '') {
        $filters['search'] = $search;
    }

    $vehicleService = new VehicleService();
    $result = $vehicleService->getVehicles($filters, 1, 100); // retrieve up to 100
    $vehicles = $result['vehicles'];

    // If dates provided, check availability for each vehicle and filter
    $availabilityService = null;
    if ($checkAvailability) {
        $availabilityService = new AvailabilityService();
        $filtered = [];
        foreach ($vehicles as $vehicle) {
            $avail = $availabilityService->checkAvailability($vehicle->getId(), $pickupDate, $returnDate);
            if ($avail['available']) {
                $vehicleData = $vehicle->toArray();
                $vehicleData['available'] = true;
                $filtered[] = $vehicleData;
            }
        }
        $vehiclesData = $filtered;
    } else {
        $vehiclesData = array_map(function ($vehicle) {
            $data = $vehicle->toArray();
            $data['available'] = null; // not checked
            return $data;
        }, $vehicles);
    }

    // Success response
    echo json_encode([
        'success' => true,
        'data'    => $vehiclesData,
        'count'   => count($vehiclesData),
    ]);

} catch (\Exception $e) {
    error_log('API vehicles error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal error occurred.']);
}