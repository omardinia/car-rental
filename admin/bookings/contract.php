<?php
/**
 * Rental Contract Preview – Professional A4 Document
 * Includes Download PDF button.
 * PDF endpoint: contract_download.php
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
    setFlash('error', 'Booking data is incomplete (vehicle or customer missing).');
    redirect('view.php?id=' . $id);
}

// Booking status
$statusName = 'Unknown';
$statusStmt = $pdo->prepare("SELECT name FROM booking_statuses WHERE id = :id");
if ($statusStmt->execute(['id' => $booking->getBookingStatusId()])) {
    $statusName = $statusStmt->fetchColumn() ?: 'Unknown';
}

// Block cancelled bookings
if ($statusName === 'cancelled') {
    setFlash('error', 'A contract cannot be generated for a cancelled booking.');
    redirect('view.php?id=' . $id);
}

$isPending = ($statusName === 'pending');

// Payment totals (same logic as view.php)
$totalPaid = 0.0;
$paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :bid AND status = 'completed'");
if ($paidStmt->execute(['bid' => $id])) {
    $totalPaid = (float)$paidStmt->fetchColumn();
}
$totalPrice   = $booking->getTotalPrice();
$outstanding  = max(0, $totalPrice - $totalPaid);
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

// Helper for safe display
function displayContract($value) {
    return ($value !== '' && $value !== null) ? e($value) : '—';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Contract – <?php echo e($contractRef); ?></title>
    <style>
        /* ===== SCREEN ===== */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f5f6f8;
            padding: 30px 16px;
            color: #1f2937;
        }
        .no-print {
            max-width: 800px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.55rem 1.2rem;
            font-size: 0.9rem;
            font-weight: 600;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #1f2937;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s, border-color 0.15s, color 0.15s;
        }
        .btn:hover {
            background: #f3f4f6;
            border-color: #9ca3af;
        }
        .btn-primary {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
        }
        .btn-primary:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }
        .contract-container {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            padding: 55px 60px;
            border-radius: 4px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid #e5e7eb;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Company header */
        .contract-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #1f2937;
            padding-bottom: 18px;
            margin-bottom: 28px;
        }
        .contract-logo {
            max-height: 60px;
            max-width: 200px;
            object-fit: contain;
        }
        .company-info {
            text-align: right;
            font-size: 0.8rem;
            color: #4b5563;
        }
        .company-info strong {
            display: block;
            font-size: 1.2rem;
            color: #1f2937;
            margin-bottom: 4px;
        }

        /* Title and meta */
        .contract-title {
            text-align: center;
            margin-bottom: 10px;
        }
        .contract-title h1 {
            font-size: 1.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #1f2937;
        }
        .contract-meta {
            text-align: center;
            margin-bottom: 30px;
            font-size: 0.8rem;
            color: #6b7280;
        }
        .contract-meta span {
            margin: 0 8px;
        }

        /* Draft badge */
        .draft-badge {
            text-align: center;
            margin-bottom: 20px;
        }
        .draft-badge span {
            background: #f59e0b;
            color: #fff;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* Sections */
        .contract-section {
            margin-bottom: 28px;
            page-break-inside: avoid;
        }
        .contract-section h2 {
            font-size: 1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #1f2937;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 20px;
        }
        .info-row {
            display: flex;
            flex-direction: column;
        }
        .info-row .label {
            font-size: 0.7rem;
            text-transform: uppercase;
            color: #6b7280;
            font-weight: 600;
            letter-spacing: 0.4px;
        }
        .info-row .value {
            font-weight: 500;
            color: #1f2937;
        }

        /* Vehicle image */
        .vehicle-image {
            max-width: 160px;
            max-height: 100px;
            object-fit: cover;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            margin-top: 8px;
        }

        /* Payment summary */
        .payment-summary {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        .payment-summary td {
            padding: 6px 4px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.9rem;
        }
        .payment-summary td:first-child {
            font-weight: 600;
            color: #4b5563;
        }
        .payment-status {
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-paid { color: #16a34a; }
        .status-partially_paid { color: #d97706; }
        .status-unpaid { color: #dc2626; }
        .status-refunded { color: #6b7280; }

        /* Terms */
        .terms-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 18px;
            font-size: 0.8rem;
            line-height: 1.6;
            color: #4b5563;
            white-space: pre-line;
        }
        .terms-box strong {
            color: #1f2937;
            display: block;
            margin-bottom: 4px;
        }

        /* Signatures */
        .signature-row {
            display: flex;
            gap: 40px;
            margin-top: 45px;
            page-break-inside: avoid;
        }
        .signature-box {
            flex: 1;
        }
        .signature-line {
            border-bottom: 1px solid #9ca3af;
            height: 35px;
            margin-bottom: 6px;
        }
        .signature-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #1f2937;
        }
        .signature-sub {
            font-size: 0.8rem;
            color: #6b7280;
            margin-top: 2px;
        }

        /* Footer */
        .contract-footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            font-size: 0.7rem;
            color: #9ca3af;
            page-break-inside: avoid;
        }

        /* ===== PRINT ===== */
        @page {
            size: A4;
            margin: 12mm 14mm;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
            .contract-container {
                box-shadow: none;
                border: none;
                border-radius: 0;
                padding: 0;
                max-width: 100%;
            }
            .contract-section {
                page-break-inside: avoid;
            }
            .signature-row {
                page-break-inside: avoid;
            }
            .terms-box {
                page-break-inside: avoid;
            }
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 700px) {
            .contract-container {
                padding: 30px 24px;
            }
            .info-grid {
                grid-template-columns: 1fr;
            }
            .contract-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .company-info {
                text-align: left;
            }
            .signature-row {
                flex-direction: column;
                gap: 25px;
            }
            .no-print {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="view.php?id=<?php echo $booking->getId(); ?>" class="btn">← Back to Booking</a>
        <div>
            <button onclick="window.print()" class="btn btn-primary">Print Contract</button>
            <a href="contract_download.php?id=<?php echo $booking->getId(); ?>" class="btn btn-primary">Download PDF</a>
        </div>
    </div>

    <div class="contract-container">
        <?php if ($isPending): ?>
            <div class="draft-badge"><span>Draft / Pending</span></div>
        <?php endif; ?>

        <!-- Company Header -->
        <div class="contract-header">
            <div>
                <?php if ($siteLogo): ?>
                    <img src="<?php echo APP_URL . '/' . ltrim($siteLogo, '/'); ?>" alt="Logo" class="contract-logo">
                <?php else: ?>
                    <strong><?php echo e($companyName); ?></strong>
                <?php endif; ?>
            </div>
            <div class="company-info">
                <strong><?php echo e($companyName); ?></strong>
                <?php if ($companyAddress): ?><?php echo nl2br(e($companyAddress)); ?><br><?php endif; ?>
                <?php if ($companyPhone): ?>Tel: <?php echo e($companyPhone); ?><br><?php endif; ?>
                <?php if ($companyEmail): ?>Email: <?php echo e($companyEmail); ?><?php endif; ?>
            </div>
        </div>

        <!-- Title -->
        <div class="contract-title">
            <h1>Rental Agreement</h1>
        </div>
        <div class="contract-meta">
            <span>Contract Reference: <strong><?php echo e($contractRef); ?></strong></span>
            <span>Booking Reference: <strong><?php echo e($booking->getBookingReference()); ?></strong></span>
            <span>Date: <strong><?php echo e($creationDate); ?></strong></span>
        </div>

        <!-- Customer -->
        <div class="contract-section">
            <h2>Customer Information</h2>
            <div class="info-grid">
                <div class="info-row"><span class="label">Full Name</span><span class="value"><?php echo e($customer->getFirstName() . ' ' . $customer->getLastName()); ?></span></div>
                <div class="info-row"><span class="label">Phone</span><span class="value"><?php echo displayContract($customer->getPhone()); ?></span></div>
                <div class="info-row"><span class="label">Email</span><span class="value"><?php echo displayContract($customer->getEmail()); ?></span></div>
                <div class="info-row"><span class="label">Address</span><span class="value"><?php echo displayContract($customer->getAddress()); ?></span></div>
                <?php if ($customer->getDateOfBirth()): ?>
                <div class="info-row"><span class="label">Date of Birth</span><span class="value"><?php echo e(formatDate($customer->getDateOfBirth(), 'M d, Y')); ?></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="label">Driving License Number</span><span class="value"><?php echo displayContract($customer->getDrivingLicenseNumber()); ?></span></div>
                <?php if ($customer->getDrivingLicenseExpiry()): ?>
                <div class="info-row"><span class="label">License Expiry</span><span class="value"><?php echo e(formatDate($customer->getDrivingLicenseExpiry(), 'M d, Y')); ?></span></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Vehicle -->
        <div class="contract-section">
            <h2>Vehicle Information</h2>
            <div class="info-grid">
                <div class="info-row"><span class="label">Vehicle</span><span class="value"><?php echo e($vehicle->getBrand() . ' ' . $vehicle->getModel()); ?></span></div>
                <div class="info-row"><span class="label">Year</span><span class="value"><?php echo $vehicle->getYear(); ?></span></div>
                <div class="info-row"><span class="label">Registration</span><span class="value"><?php echo e($vehicle->getRegistrationNumber()); ?></span></div>
                <div class="info-row"><span class="label">Category</span><span class="value"><?php echo e($categoryName); ?></span></div>
                <div class="info-row"><span class="label">Transmission</span><span class="value"><?php echo ucfirst($vehicle->getTransmission()); ?></span></div>
                <div class="info-row"><span class="label">Fuel</span><span class="value"><?php echo ucfirst($vehicle->getFuelType()); ?></span></div>
                <div class="info-row"><span class="label">Seats / Doors</span><span class="value"><?php echo $vehicle->getSeats() . ' / ' . $vehicle->getDoors(); ?></span></div>
                <div class="info-row"><span class="label">Daily Rate</span><span class="value"><?php echo formatCurrency($vehicle->getDailyPrice()); ?></span></div>
            </div>
            <?php if ($vehicle->getImagePath()): ?>
                <img src="<?php echo APP_URL . '/' . ltrim($vehicle->getImagePath(), '/'); ?>" alt="Vehicle" class="vehicle-image">
            <?php endif; ?>
        </div>

        <!-- Rental Details -->
        <div class="contract-section">
            <h2>Rental Details</h2>
            <div class="info-grid">
                <div class="info-row"><span class="label">Pickup Date</span><span class="value"><?php echo e(formatDate($booking->getPickupDate(), 'M d, Y')); ?></span></div>
                <div class="info-row"><span class="label">Return Date</span><span class="value"><?php echo e(formatDate($booking->getReturnDate(), 'M d, Y')); ?></span></div>
                <div class="info-row"><span class="label">Pickup Location</span><span class="value"><?php echo displayContract($booking->getPickupLocation()); ?></span></div>
                <div class="info-row"><span class="label">Return Location</span><span class="value"><?php echo displayContract($booking->getReturnLocation()); ?></span></div>
                <div class="info-row"><span class="label">Duration</span><span class="value"><?php echo rentalDays($booking->getPickupDate(), $booking->getReturnDate()); ?> days</span></div>
                <div class="info-row"><span class="label">Total Price</span><span class="value"><?php echo formatCurrency($totalPrice); ?></span></div>
            </div>
        </div>

        <!-- Payment Summary -->
        <div class="contract-section">
            <h2>Payment Summary</h2>
            <table class="payment-summary">
                <tr><td>Total Rental Price</td><td><?php echo formatCurrency($totalPrice); ?></td></tr>
                <tr><td>Amount Paid</td><td><?php echo formatCurrency($totalPaid); ?></td></tr>
                <tr><td>Outstanding Balance</td><td><?php echo formatCurrency($outstanding); ?></td></tr>
                <tr>
                    <td>Payment Status</td>
                    <td class="payment-status status-<?php echo $paymentStatus; ?>"><?php echo strtoupper(str_replace('_', ' ', $paymentStatus)); ?></td>
                </tr>
            </table>
        </div>

        <!-- Terms & Conditions -->
        <div class="contract-section">
            <h2>Terms & Conditions</h2>
            <div class="terms-box">
                <?php if ($rentalPolicy): ?>
                    <strong>Rental Policy</strong><?php echo nl2br(e($rentalPolicy)); ?><br><br>
                <?php endif; ?>
                <?php if ($cancellationPolicy): ?>
                    <strong>Cancellation Policy</strong><?php echo nl2br(e($cancellationPolicy)); ?><br><br>
                <?php endif; ?>
                <?php if ($terms): ?>
                    <strong>Terms & Conditions</strong><?php echo nl2br(e($terms)); ?>
                <?php endif; ?>
                <?php if (!$rentalPolicy && !$cancellationPolicy && !$terms): ?>
                    <em>No additional terms provided.</em>
                <?php endif; ?>
            </div>
        </div>

        <!-- Signatures -->
        <div class="signature-row">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-label">Customer Signature</div>
                <div class="signature-sub">Name: ______________________ &nbsp; Date: ______________________</div>
            </div>
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-label">Authorized Representative</div>
                <div class="signature-sub">Name: ______________________ &nbsp; Date: ______________________</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="contract-footer">
            <?php echo e($companyName); ?>
            <?php if ($companyPhone || $companyEmail || $companyAddress): ?>
                &nbsp;•&nbsp; <?php echo e(trim($companyPhone . ' ' . $companyEmail . ' ' . $companyAddress)); ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>