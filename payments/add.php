<?php
// payments/add.php
// Add a new payment – avec CSRF

$page_title = 'Ajouter un paiement';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

$errors = [];
$values = [
    'reservation_id' => '',
    'amount'         => '',
    'payment_method' => 'Espèces',
    'payment_date'   => date('Y-m-d'),
    'notes'          => '',
];

// Fetch valid reservations (exclude cancelled ones)
$reservations = $pdo->query("
    SELECT r.id, r.total_price,
           CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
           CONCAT(ca.brand, ' ', ca.model, ' (', ca.registration, ')') AS vehicle_info,
           r.start_date, r.end_date, r.status, r.payment_status,
           COALESCE(SUM(p.amount), 0) AS total_paid
    FROM reservations r
    JOIN customers c ON r.customer_id = c.id
    JOIN cars ca ON r.car_id = ca.id
    LEFT JOIN payments p ON r.id = p.reservation_id
    WHERE r.status != 'Annulée'
    GROUP BY r.id
    ORDER BY r.start_date DESC
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        redirect('index.php');
    }

    $values['reservation_id'] = (int)($_POST['reservation_id'] ?? 0);
    $values['amount']         = trim($_POST['amount'] ?? '');
    $values['payment_method'] = $_POST['payment_method'] ?? 'Espèces';
    $values['payment_date']   = trim($_POST['payment_date'] ?? '');
    $values['notes']          = trim($_POST['notes'] ?? '');

    // Validation
    if ($values['reservation_id'] <= 0) {
        $errors['reservation_id'] = 'Veuillez sélectionner une réservation.';
    }
    if (empty($values['amount']) || !is_numeric($values['amount']) || $values['amount'] <= 0) {
        $errors['amount'] = 'Le montant doit être un nombre positif.';
    }
    if (empty($values['payment_date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['payment_date'])) {
        $errors['payment_date'] = 'Date de paiement invalide.';
    }
    $allowed_methods = ['Espèces', 'Virement', 'Carte', 'Autre'];
    if (!in_array($values['payment_method'], $allowed_methods)) {
        $errors['payment_method'] = 'Méthode de paiement invalide.';
    }

    // Check remaining balance if reservation and amount are valid
    if (empty($errors['reservation_id']) && empty($errors['amount'])) {
        $stmt = $pdo->prepare("SELECT id, total_price FROM reservations WHERE id = :id");
        $stmt->execute(['id' => $values['reservation_id']]);
        $res = $stmt->fetch();
        if (!$res) {
            $errors['reservation_id'] = 'Réservation introuvable.';
        } else {
            $remaining = calc_remaining($values['reservation_id']);
            if ($values['amount'] > $remaining) {
                $errors['amount'] = 'Le montant dépasse le solde restant (reste : ' . number_format($remaining, 2, ',', ' ') . ' DH).';
            }
        }
    }

    if (empty($errors)) {
        // Insert payment
        $stmt = $pdo->prepare("INSERT INTO payments (reservation_id, amount, payment_method, payment_date, notes)
                               VALUES (:rid, :amount, :method, :pdate, :notes)");
        $stmt->execute([
            'rid'    => $values['reservation_id'],
            'amount' => $values['amount'],
            'method' => $values['payment_method'],
            'pdate'  => $values['payment_date'],
            'notes'  => $values['notes'] ?: null,
        ]);

        // Update reservation payment status
        $total_res = (float)$res['total_price'];
        $total_paid = calc_paid($values['reservation_id']);

        if ($total_paid >= $total_res) {
            $new_status = 'Payé';
        } elseif ($total_paid > 0) {
            $new_status = 'Partiellement payé';
        } else {
            $new_status = 'Non payé';
        }

        $pdo->prepare("UPDATE reservations SET payment_status = :pstatus WHERE id = :id")
            ->execute(['pstatus' => $new_status, 'id' => $values['reservation_id']]);

        set_flash('Paiement enregistré avec succès.', 'success');
        redirect('index.php');
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Ajouter un paiement</h1>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

    <div class="form-grid">
        <div class="form-group">
            <label for="reservation_id">Réservation <span class="required">*</span></label>
            <select id="reservation_id" name="reservation_id" required>
                <option value="">-- Sélectionner une réservation --</option>
                <?php foreach ($reservations as $r): 
                    $paid = (float)$r['total_paid'];
                    $remaining = (float)$r['total_price'] - $paid;
                ?>
                    <option value="<?= $r['id'] ?>" <?= $values['reservation_id'] == $r['id'] ? 'selected' : '' ?>>
                        #<?= $r['id'] ?> - <?= e($r['customer_name']) ?> 
                        (<?= e($r['vehicle_info']) ?>) 
                        - Total: <?= number_format($r['total_price'], 2, ',', ' ') ?> DH 
                        | Payé: <?= number_format($paid, 2, ',', ' ') ?> DH 
                        | Reste: <?= number_format($remaining, 2, ',', ' ') ?> DH
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['reservation_id'])): ?><span class="error"><?= e($errors['reservation_id']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="amount">Montant (DH) <span class="required">*</span></label>
            <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?= e($values['amount']) ?>" required>
            <?php if (isset($errors['amount'])): ?><span class="error"><?= e($errors['amount']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="payment_method">Méthode de paiement</label>
            <select id="payment_method" name="payment_method" required>
                <option value="Espèces" <?= $values['payment_method'] === 'Espèces' ? 'selected' : '' ?>>Espèces</option>
                <option value="Virement" <?= $values['payment_method'] === 'Virement' ? 'selected' : '' ?>>Virement</option>
                <option value="Carte" <?= $values['payment_method'] === 'Carte' ? 'selected' : '' ?>>Carte</option>
                <option value="Autre" <?= $values['payment_method'] === 'Autre' ? 'selected' : '' ?>>Autre</option>
            </select>
            <?php if (isset($errors['payment_method'])): ?><span class="error"><?= e($errors['payment_method']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="payment_date">Date de paiement <span class="required">*</span></label>
            <input type="date" id="payment_date" name="payment_date" value="<?= e($values['payment_date']) ?>" required>
            <?php if (isset($errors['payment_date'])): ?><span class="error"><?= e($errors['payment_date']) ?></span><?php endif; ?>
        </div>

        <div class="form-group full-width">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2"><?= e($values['notes']) ?></textarea>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-success">Enregistrer le paiement</button>
        <a href="index.php" class="btn btn-secondary">Annuler</a>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>