<?php
/**
 * Record Payment – Admin
 * Processes the payment form submission.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Repositories/BookingRepository.php';

use App\Repositories\BookingRepository;

requireLogin();
requirePermission('bookings.edit');

$bookingRepo = new BookingRepository();
$pdo = Database::getConnection();

if (!isPost()) {
    redirect('index.php');
}

csrfCheck();

$bookingId = (int)post('booking_id', 0);
if ($bookingId <= 0) {
    setFlash('error', 'Invalid booking ID.');
    redirect('index.php');
}

$booking = $bookingRepo->findById($bookingId);
if (!$booking) {
    setFlash('error', 'Booking not found.');
    redirect('index.php');
}

$amount       = trim(post('amount', ''));
$method       = trim(post('method', ''));
$paymentDate  = trim(post('payment_date', date('Y-m-d')));
$reference    = trim(post('reference', ''));

// Validation
$errors = [];
if (!is_numeric($amount) || $amount <= 0) {
    $errors[] = 'Amount must be a positive number.';
}
if (!in_array($method, ['cash', 'card', 'bank_transfer', 'other'])) {
    $errors[] = 'Invalid payment method.';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
    $errors[] = 'Invalid payment date format.';
}

if (empty($errors)) {
    $amount = (float)$amount;

    // Calculate already paid
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :bid AND status = 'completed'");
    $stmt->execute(['bid' => $bookingId]);
    $alreadyPaid = (float)$stmt->fetchColumn();

    $totalPrice = $booking->getTotalPrice();
    $outstanding = max(0, $totalPrice - $alreadyPaid);

    if ($amount > $outstanding) {
        $errors[] = 'Amount exceeds outstanding balance (' . number_format($outstanding, 2) . ').';
    }

    if (empty($errors)) {
        // Insert payment
        $stmt = $pdo->prepare(
            "INSERT INTO payments (booking_id, amount, payment_method, transaction_ref, status, paid_at)
             VALUES (:bid, :amount, :method, :ref, 'completed', :paid_at)"
        );
        $stmt->execute([
            'bid'     => $bookingId,
            'amount'  => $amount,
            'method'  => $method,
            'ref'     => $reference,
            'paid_at' => $paymentDate . ' 00:00:00',
        ]);

        // Update booking payment_status
        $newTotalPaid = $alreadyPaid + $amount;
        if ($newTotalPaid <= 0) {
            $newStatus = 'unpaid';
        } elseif ($newTotalPaid < $totalPrice) {
            $newStatus = 'partially_paid';
        } else {
            $newStatus = 'paid';
        }
        $stmt = $pdo->prepare("UPDATE bookings SET payment_status = :status WHERE id = :id");
        $stmt->execute(['status' => $newStatus, 'id' => $bookingId]);

        setFlash('success', 'Payment recorded. Status: ' . ucfirst(str_replace('_', ' ', $newStatus)));
        redirect('view.php?id=' . $bookingId);
    }
}

if (!empty($errors)) {
    setFlash('error', implode('<br>', $errors));
    redirect('view.php?id=' . $bookingId);
}