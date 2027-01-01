<?php
/**
 * Rental Contract PDF Download
 * Uses Dompdf to generate a PDF from the contract template.
 */

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/currency.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';
require_once __DIR__ . '/../../app/Services/VehicleService.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Repositories\BookingRepository;
use App\Services\VehicleService;
use App\Services\CustomerService;

requireLogin();
requirePermission('bookings.view');

$bookingRepo    = new BookingRepository();
$vehicleService = new VehicleService();
$customerService = new CustomerService();
$pdo            = Database::getConnection();

$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid booking ID.');
    redirect('index.php');
}

$booking = $bookingRepo->findById($id);
if (!$booking) {
    setFlash('error', 'Booking not found.');
    redirect('index.php');
}

$vehicle  = $vehicleService->getVehicleById($booking->getVehicleId());
$customer = $customerService->getCustomerById($booking->getCustomerId());

if (!$vehicle || !$customer) {
    setFlash('error', 'Booking data is incomplete.');
    redirect('view.php?id=' . $id);
}

// Booking status
$statusName = 'Unknown';
$statusStmt = $pdo->prepare("SELECT name FROM booking_statuses WHERE id = :id");
if ($statusStmt->execute(['id' => $booking->getBookingStatusId()])) {
    $statusName = $statusStmt->fetchColumn() ?: 'Unknown';
}

if ($statusName === 'cancelled') {
    setFlash('error', 'A contract cannot be generated for a cancelled booking.');
    redirect('view.php?id=' . $id);
}

$isPending = ($statusName === 'pending');

// Payment totals
$totalPaid = 0.0;
$paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :bid AND status = 'completed'");
if ($paidStmt->execute(['bid' => $id])) {
    $totalPaid = (float)$paidStmt->fetchColumn();
}
$totalPrice = $booking->getTotalPrice();
$outstanding = max(0, $totalPrice - $totalPaid);
$paymentStatus = $booking->getPaymentStatus();

// Category name
$categoryName = '—';
if ($vehicle->getCategoryId()) {
    $catStmt = $pdo->prepare("SELECT name FROM vehicle_categories WHERE id = :id");
    $catStmt->execute(['id' => $vehicle->getCategoryId()]);
    $cat = $catStmt->fetchColumn();
    if ($cat) $categoryName = $cat;
}

// Settings
$companyName    = setting('company_name', 'Car Rental Company');
$companyEmail   = setting('company_email', '');
$companyPhone   = setting('company_phone', '');
$companyAddress = setting('company_address', '');
$siteLogo       = setting('site_logo', '');
$terms          = setting('terms_conditions', '');
$rentalPolicy   = setting('rental_policy', '');
$cancellationPolicy = setting('cancellation_policy', '');

$contractRef = $booking->getBookingReference();
$creationDate = date('d/m/Y');

// Display sources for PDF (local filesystem paths relative to ROOT_DIR)
$logoDisplaySrc = $siteLogo ? ltrim($siteLogo, '/') : '';
$vehicleDisplaySrc = $vehicle->getImagePath() ? ltrim($vehicle->getImagePath(), '/') : '';

// Helper
function displayContract($value) {
    return ($value !== '' && $value !== null) ? e($value) : '—';
}

// Include Dompdf autoload (manual install path)
$dompdfAutoload = __DIR__ . '/../../vendor/dompdf/autoload.inc.php';
if (!file_exists($dompdfAutoload)) {
    http_response_code(500);
    echo 'PDF library is not installed. Please contact administrator.';
    exit;
}
require_once $dompdfAutoload;

use Dompdf\Dompdf;
use Dompdf\Options;

// Start output buffering to capture template HTML
ob_start();
include __DIR__ . '/contract_template.php';
$html = ob_get_clean();

// Configure Dompdf
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false); // we use local file paths
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Sanitize filename
$safeRef = preg_replace('/[^A-Za-z0-9_-]/', '-', $booking->getBookingReference());
$filename = "Rental-Contract-{$safeRef}.pdf";

// Output PDF
$dompdf->stream($filename, array('Attachment' => 1));
exit;