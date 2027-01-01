<?php
/**
 * API — Create Public Booking
 *
 * POST /api/bookings.php
 * Body (JSON or form-data):
 * {
 *   "vehicle_id": 1,
 *   "pickup_date": "2026-09-01",
 *   "return_date": "2026-09-05",
 *   "pickup_location": "Main Branch",
 *   "return_location": "Main Branch",
 *   "discount": 0,
 *   "additional_charges": 0,
 *   "notes": "",
 *   // Customer details (instead of customer_id):
 *   "first_name": "John",
 *   "last_name": "Doe",
 *   "email": "john@example.com",
 *   "phone": "123456789",
 *   "address": "...",
 *   "date_of_birth": "1990-01-01",
 *   "driving_license_number": "DL123",
 *   "driving_license_expiry": "2027-01-01",
 *   "csrf_token": "..."
 * }
 *
 * Returns JSON on success:
 * {
 *   "success": true,
 *   "data": {
 *       "booking_reference": "CR-2026-000002",
 *       "booking_id": 10,
 *       "total_price": 225.00
 *   }
 * }
 */

header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../includes/bootstrap.php';
    require_once __DIR__ . '/../includes/csrf.php';
    require_once __DIR__ . '/../includes/validation.php';
    require_once __DIR__ . '/../app/Services/BookingService.php';
    require_once __DIR__ . '/../app/Services/CustomerService.php';

    use App\Services\BookingService;
    use App\Services\CustomerService;

    // Only POST requests
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
        exit;
    }

    // Parse input – accept JSON body or form-encoded
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    // CSRF token validation
    $csrfToken = $input['csrf_token'] ?? '';
    if (!csrfValidate($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    // ----- Customer details (instead of customer_id) -----
    $firstName = trim($input['first_name'] ?? '');
    $lastName  = trim($input['last_name'] ?? '');
    $email     = trim($input['email'] ?? '');
    $phone     = trim($input['phone'] ?? '');
    $address   = trim($input['address'] ?? '');
    $dob       = trim($input['date_of_birth'] ?? '');
    $licenseNum = trim($input['driving_license_number'] ?? '');
    $licenseExp = trim($input['driving_license_expiry'] ?? '');

    // ----- Booking details -----
    $vehicleId   = trim($input['vehicle_id'] ?? '');
    $pickupDate  = trim($input['pickup_date'] ?? '');
    $returnDate  = trim($input['return_date'] ?? '');
    $pickupLoc   = trim($input['pickup_location'] ?? '');
    $returnLoc   = trim($input['return_location'] ?? '');
    $discount    = trim($input['discount'] ?? '0');
    $additional  = trim($input['additional_charges'] ?? '0');
    $notes       = trim($input['notes'] ?? '');

    // Basic required field validation
    $errors = [];
    if ($vehicleId === '') $errors[] = 'vehicle_id is required.';
    if ($pickupDate === '') $errors[] = 'pickup_date is required.';
    if ($returnDate === '') $errors[] = 'return_date is required.';
    if ($firstName === '') $errors[] = 'first_name is required.';
    if ($lastName === '') $errors[] = 'last_name is required.';
    if ($email === '') $errors[] = 'email is required.';

    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
        exit;
    }

    // Validate IDs are positive integers
    if (!filter_var($vehicleId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'vehicle_id must be a positive integer.']);
        exit;
    }
    $vehicleId = (int)$vehicleId;

    // Validate dates
    $dateErrors = Validator::bookingDates($pickupDate, $returnDate);
    if (!empty($dateErrors)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => reset($dateErrors)]);
        exit;
    }

    // Validate numeric fields (discount and additional charges must be non‑negative)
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

    // ----- Create customer on the fly -----
    $customerService = new CustomerService();
    $customerData = [
        'first_name'             => $firstName,
        'last_name'              => $lastName,
        'email'                  => $email,
        'phone'                  => $phone,
        'address'                => $address,
        'date_of_birth'          => $dob,
        'driving_license_number' => $licenseNum,
        'driving_license_expiry' => $licenseExp,
    ];
    $custResult = $customerService->createCustomer($customerData);
    if (!$custResult['success']) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Customer creation failed.', 'errors' => $custResult['errors']]);
        exit;
    }
    $customerId = $custResult['customer']->getId();

    // ----- Create booking using the shared service -----
    $bookingData = [
        'vehicle_id'         => $vehicleId,
        'customer_id'        => $customerId,   // server‑generated
        'pickup_date'        => $pickupDate,
        'return_date'        => $returnDate,
        'pickup_location'    => $pickupLoc,
        'return_location'    => $returnLoc,
        'discount'           => $discount,
        'additional_charges' => $additional,
        'manual_adjustment'  => 0,       // never allowed from public
        'notes'              => $notes,
    ];

    $bookingService = new BookingService();
    $result = $bookingService->createPublicBooking($bookingData);

    if (!$result['success']) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => $result['errors']['availability'] ?? $result['errors']['system'] ?? 'Booking failed.', 'errors' => $result['errors']]);
        exit;
    }

    $booking = $result['booking'];

    echo json_encode([
        'success' => true,
        'data'    => [
            'booking_reference' => $booking->getBookingReference(),
            'booking_id'        => $booking->getId(),
            'total_price'       => $booking->getTotalPrice(),
        ],
    ]);

} catch (\Exception $e) {
    error_log('API bookings error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal error occurred.']);
}