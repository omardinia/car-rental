<?php
/**
 * Admin Customer Verification
 *
 * View and manage a customer's verification status and documents.
 * Requires 'customers.verify' permission.
 */

$pageTitle = 'Verify Customer';

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../app/Services/CustomerService.php';

use App\Services\CustomerService;

// Authentication & authorization
requireLogin();
requirePermission('customers.verify');

$customerService = new CustomerService();

$id = (int)get('id', 0);
if ($id <= 0) {
    setFlash('error', 'Invalid customer ID.');
    redirect('index.php');
}

$customer = $customerService->getCustomerById($id);
if (!$customer) {
    setFlash('error', 'Customer not found.');
    redirect('index.php');
}

// Handle status change
if (isPost()) {
    csrfCheck();

    $newStatus = post('verification_status', '');
    $reason    = trim(post('reason', ''));

    if (in_array($newStatus, ['pending', 'verified', 'rejected'])) {
        $success = $customerService->verifyCustomer($id, $newStatus);
        if ($success) {
            setFlash('success', "Customer verification status updated to '{$newStatus}'.");
        } else {
            setFlash('error', 'Failed to update verification status.');
        }
    } else {
        setFlash('error', 'Invalid verification status.');
    }

    redirect("verification.php?id={$id}");
}

// Fetch documents
$pdo = Database::getConnection();
$docStmt = $pdo->prepare("SELECT id, document_type, file_path, uploaded_at FROM customer_documents WHERE customer_id = :cid ORDER BY uploaded_at DESC");
$docStmt->execute(['cid' => $id]);
$documents = $docStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require_once __DIR__ . '/../partials/header.php'; ?>
<?php require_once __DIR__ . '/../partials/alerts.php'; ?>

<div class="page-actions">
    <h2>Customer Verification</h2>
    <div>
        <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">View Customer</a>
        <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-secondary">Edit Customer</a>
        <a href="index.php" class="btn btn-link">← Back to Customers</a>
    </div>
</div>

<div class="verification-detail">
    <h3><?php echo e($customer->getFirstName() . ' ' . $customer->getLastName()); ?></h3>
    <p><strong>Email:</strong> <?php echo e($customer->getEmail()); ?></p>
    <p><strong>License Number:</strong> <?php echo e($customer->getDrivingLicenseNumber() ?: '—'); ?></p>
    <p><strong>License Expiry:</strong> <?php echo $customer->getDrivingLicenseExpiry() ? e(formatDate($customer->getDrivingLicenseExpiry(), 'M d, Y')) : '—'; ?></p>

    <div class="current-status">
        <h4>Current Verification Status</h4>
        <span class="verification-badge verification-<?php echo e($customer->getVerificationStatus()); ?>">
            <?php echo ucfirst($customer->getVerificationStatus()); ?>
        </span>
    </div>

    <h4>Uploaded Documents</h4>
    <?php if (empty($documents)): ?>
        <p>No documents uploaded.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Filename</th>
                    <th>Uploaded</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td><?php echo e(ucfirst(str_replace('_', ' ', $doc['document_type']))); ?></td>
                        <td><?php echo e(basename($doc['file_path'])); ?></td>
                        <td><?php echo e($doc['uploaded_at']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="text-muted"><small>Documents are stored securely and cannot be accessed directly via the web. A download function will be added later.</small></p>
    <?php endif; ?>

    <h4>Change Verification Status</h4>
    <form method="POST" action="" class="form-inline">
        <?php echo csrfField(); ?>
        <input type="hidden" name="verification_status" value="pending">
        <button type="submit" class="btn btn-secondary">Mark as Pending</button>
    </form>
    <form method="POST" action="" class="form-inline" style="margin-top: 0.5rem;">
        <?php echo csrfField(); ?>
        <input type="hidden" name="verification_status" value="verified">
        <button type="submit" class="btn btn-success">Approve (Verified)</button>
    </form>
    <form method="POST" action="" class="form-inline" style="margin-top: 0.5rem;">
        <?php echo csrfField(); ?>
        <input type="hidden" name="verification_status" value="rejected">
        <div class="form-group" style="margin-right: 0.5rem;">
            <label for="reason">Rejection Reason:</label>
            <input type="text" id="reason" name="reason" placeholder="Optional reason...">
        </div>
        <button type="submit" class="btn btn-danger">Reject</button>
    </form>
</div>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>