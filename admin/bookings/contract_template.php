<?php
/**
 * Rental Contract Template
 *
 * Contains only the contract document markup and styles.
 * Must be included after the following variables are set:
 *
 * $booking, $vehicle, $customer,
 * $companyName, $companyEmail, $companyPhone, $companyAddress,
 * $logoDisplaySrc, $vehicleDisplaySrc,
 * $terms, $rentalPolicy, $cancellationPolicy,
 * $totalPrice, $totalPaid, $outstanding, $paymentStatus,
 * $isPending, $contractRef, $creationDate, $categoryName
 */
?>
<style>
    /* ===== CONTRACT STYLES ===== */
    .contract-container {
        max-width: 800px;
        margin: 0 auto;
        background: #ffffff;
        padding: 55px 60px;
        border-radius: 4px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        border: 1px solid #e5e7eb;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        font-size: 0.9rem;
        line-height: 1.5;
        color: #1f2937;
    }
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
    .vehicle-image {
        max-width: 160px;
        max-height: 100px;
        object-fit: cover;
        border: 1px solid #e5e7eb;
        border-radius: 4px;
        margin-top: 8px;
    }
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
    .contract-footer {
        text-align: center;
        margin-top: 40px;
        padding-top: 12px;
        border-top: 1px solid #e5e7eb;
        font-size: 0.7rem;
        color: #9ca3af;
        page-break-inside: avoid;
    }
    @media (max-width: 700px) {
        .contract-container { padding: 30px 24px; }
        .info-grid { grid-template-columns: 1fr; }
        .contract-header { flex-direction: column; align-items: flex-start; gap: 10px; }
        .company-info { text-align: left; }
        .signature-row { flex-direction: column; gap: 25px; }
    }
</style>

<div class="contract-container">
    <?php if ($isPending): ?>
        <div class="draft-badge"><span>Draft / Pending</span></div>
    <?php endif; ?>

    <!-- Company Header -->
    <div class="contract-header">
        <div>
            <?php if ($logoDisplaySrc): ?>
                <img src="<?php echo e($logoDisplaySrc); ?>" alt="Logo" class="contract-logo">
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
            <div class="info-row"><span class="label">Phone</span><span class="value"><?php echo $customer->getPhone() ? e($customer->getPhone()) : '—'; ?></span></div>
            <div class="info-row"><span class="label">Email</span><span class="value"><?php echo $customer->getEmail() ? e($customer->getEmail()) : '—'; ?></span></div>
            <div class="info-row"><span class="label">Address</span><span class="value"><?php echo $customer->getAddress() ? e($customer->getAddress()) : '—'; ?></span></div>
            <?php if ($customer->getDateOfBirth()): ?>
            <div class="info-row"><span class="label">Date of Birth</span><span class="value"><?php echo e(formatDate($customer->getDateOfBirth(), 'M d, Y')); ?></span></div>
            <?php endif; ?>
            <div class="info-row"><span class="label">Driving License Number</span><span class="value"><?php echo $customer->getDrivingLicenseNumber() ? e($customer->getDrivingLicenseNumber()) : '—'; ?></span></div>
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
        <?php if ($vehicleDisplaySrc): ?>
            <img src="<?php echo e($vehicleDisplaySrc); ?>" alt="Vehicle" class="vehicle-image">
        <?php endif; ?>
    </div>

    <!-- Rental Details -->
    <div class="contract-section">
        <h2>Rental Details</h2>
        <div class="info-grid">
            <div class="info-row"><span class="label">Pickup Date</span><span class="value"><?php echo e(formatDate($booking->getPickupDate(), 'M d, Y')); ?></span></div>
            <div class="info-row"><span class="label">Return Date</span><span class="value"><?php echo e(formatDate($booking->getReturnDate(), 'M d, Y')); ?></span></div>
            <div class="info-row"><span class="label">Pickup Location</span><span class="value"><?php echo $booking->getPickupLocation() ? e($booking->getPickupLocation()) : '—'; ?></span></div>
            <div class="info-row"><span class="label">Return Location</span><span class="value"><?php echo $booking->getReturnLocation() ? e($booking->getReturnLocation()) : '—'; ?></span></div>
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

    <!-- Terms -->
    <div class="contract-section">
        <h2>Terms & Conditions</h2>
        <div class="terms-box">
            <?php if ($rentalPolicy): ?><strong>Rental Policy</strong><?php echo nl2br(e($rentalPolicy)); ?><br><br><?php endif; ?>
            <?php if ($cancellationPolicy): ?><strong>Cancellation Policy</strong><?php echo nl2br(e($cancellationPolicy)); ?><br><br><?php endif; ?>
            <?php if ($terms): ?><strong>Terms & Conditions</strong><?php echo nl2br(e($terms)); ?><?php endif; ?>
            <?php if (!$rentalPolicy && !$cancellationPolicy && !$terms): ?><em>No additional terms provided.</em><?php endif; ?>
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