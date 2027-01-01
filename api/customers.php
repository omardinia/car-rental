<?php
/**
 * API — Create Customer (Public Registration)
 *
 * POST /api/customers.php
 * Body (JSON or form-data):
 * {
 *   "first_name": "John",
 *   "last_name": "Doe",
 *   "email": "john@example.com",
 *   "phone": "1234567890",
 *   "address": "123 Main St",
 *   "date_of_birth": "1990-01-01",
 *   "driving_license_number": "DL12345",
 *   "driving_license_expiry": "2027-01-01",
 *   "notes": "",
 *   "csrf_token": "..."
 * }
 *
 * Returns JSON on success:
 * {
 *   "success": true,
 *   "data": {
 *       "customer_id": 5,
 *       "first_name": "John",
 *       "last_name": "Doe",
 *       "email": "john@example.com",
 *       "verification_status": "pending"
 *   }
 * }
 */

header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../includes/bootstrap.php';
    require_once __DIR__ . '/../includes/csrf.php';
    require_once __DIR__ . '/../includes/validation.php';
    require_once __DIR__ . '/../app/Services/CustomerService.php';

    use App\Services\CustomerService;

    // Only POST requests allowed
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed. Use POST.']);
        exit;
    }

    // Accept JSON or form-encoded input
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    // CSRF check
    $csrfToken = $input['csrf_token'] ?? '';
    if (!csrfValidate($csrfToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }

    // Gather and trim fields
    $firstName   = trim($input['first_name'] ?? '');
    $lastName    = trim($input['last_name'] ?? '');
    $email       = trim($input['email'] ?? '');
    $phone       = trim($input['phone'] ?? '');
    $address     = trim($input['address'] ?? '');
    $dob         = trim($input['date_of_birth'] ?? '');
    $licenseNum  = trim($input['driving_license_number'] ?? '');
    $licenseExp  = trim($input['driving_license_expiry'] ?? '');
    $notes       = trim($input['notes'] ?? '');

    // Build data array for service (the service expects these keys)
    $customerData = [
        'first_name'             => $firstName,
        'last_name'              => $lastName,
        'email'                  => $email,
        'phone'                  => $phone,
        'address'                => $address,
        'date_of_birth'          => $dob,
        'driving_license_number' => $licenseNum,
        'driving_license_expiry' => $licenseExp,
        'notes'                  => $notes,
        // verification_status is forced to 'pending' by the service
    ];

    $customerService = new CustomerService();
    $result = $customerService->createCustomer($customerData);

    if (!$result['success']) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Validation failed.', 'errors' => $result['errors']]);
        exit;
    }

    $customer = $result['customer'];

    // Return limited public information (no license number, no documents)
    echo json_encode([
        'success' => true,
        'data'    => [
            'customer_id'         => $customer->getId(),
            'first_name'          => $customer->getFirstName(),
            'last_name'           => $customer->getLastName(),
            'email'               => $customer->getEmail(),
            'phone'               => $customer->getPhone(),
            'verification_status' => $customer->getVerificationStatus(),
        ],
    ]);

} catch (\Exception $e) {
    error_log('API customers error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An internal error occurred.']);
}