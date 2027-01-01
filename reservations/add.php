<?php
// reservations/add.php
// Create a new reservation – avec CSRF et exclusion des véhicules en maintenance

$page_title = 'Nouvelle réservation';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

$errors = [];
$values = [
    'customer_id'    => '',
    'car_id'         => '',
    'start_date'     => '',
    'end_date'       => '',
    'deposit'        => '0',
    'additional_fees'=> '0',
    'status'         => 'En attente',
    'payment_status' => 'Non payé',
    'notes'          => '',
];

// Fetch customers for dropdown
$customers = $pdo->query("SELECT id, first_name, last_name FROM customers ORDER BY last_name, first_name")->fetchAll();

// Fetch vehicles – exclude maintenance (Disponible + Louée)
$cars = $pdo->query("SELECT id, brand, model, registration, price_per_day, status FROM cars WHERE status != 'Maintenance' ORDER BY brand, model")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        redirect('index.php');
    }

    $values['customer_id']     = (int)($_POST['customer_id'] ?? 0);
    $values['car_id']          = (int)($_POST['car_id'] ?? 0);
    $values['start_date']      = trim($_POST['start_date'] ?? '');
    $values['end_date']        = trim($_POST['end_date'] ?? '');
    $values['deposit']         = trim($_POST['deposit'] ?? '0');
    $values['additional_fees'] = trim($_POST['additional_fees'] ?? '0');
    $values['status']          = $_POST['status'] ?? 'En attente';
    $values['payment_status']  = $_POST['payment_status'] ?? 'Non payé';
    $values['notes']           = trim($_POST['notes'] ?? '');

    // Validation
    if ($values['customer_id'] <= 0) {
        $errors['customer_id'] = 'Veuillez sélectionner un client.';
    }
    if ($values['car_id'] <= 0) {
        $errors['car_id'] = 'Veuillez sélectionner un véhicule.';
    }
    if (empty($values['start_date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['start_date'])) {
        $errors['start_date'] = 'Date de début invalide.';
    }
    if (empty($values['end_date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['end_date'])) {
        $errors['end_date'] = 'Date de fin invalide.';
    }
    if (empty($errors['start_date']) && empty($errors['end_date']) && $values['start_date'] >= $values['end_date']) {
        $errors['end_date'] = 'La date de fin doit être postérieure à la date de début.';
    }

    // Validate financial fields
    if (!is_numeric($values['deposit']) || $values['deposit'] < 0) {
        $errors['deposit'] = 'La caution doit être un montant positif ou nul.';
    }
    if (!is_numeric($values['additional_fees']) || $values['additional_fees'] < 0) {
        $errors['additional_fees'] = 'Les frais additionnels doivent être un montant positif ou nul.';
    }

    // Validate statuses
    $allowed_statuses = ['En attente', 'Confirmée', 'En cours', 'Annulée'];
    if (!in_array($values['status'], $allowed_statuses)) {
        $errors['status'] = 'Statut de réservation invalide.';
    }
    $allowed_payment_statuses = ['Non payé', 'Partiellement payé', 'Payé'];
    if (!in_array($values['payment_status'], $allowed_payment_statuses)) {
        $errors['payment_status'] = 'Statut de paiement invalide.';
    }

    // If car and dates are valid, perform availability check and get car price
    $car = null;
    if (empty($errors['car_id']) && empty($errors['start_date']) && empty($errors['end_date'])) {
        // Fetch car
        $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = :id");
        $stmt->execute(['id' => $values['car_id']]);
        $car = $stmt->fetch();
        if (!$car) {
            $errors['car_id'] = 'Véhicule introuvable.';
        } elseif ($car['status'] === 'Maintenance') {
            // Additional server-side check
            $errors['car_id'] = 'Ce véhicule est en maintenance et ne peut pas être réservé.';
        } else {
            // Check availability (status already handled but also double-booking)
            if (!check_vehicle_availability($values['car_id'], $values['start_date'], $values['end_date'], null, true)) {
                $errors['car_id'] = 'Ce véhicule est déjà réservé pendant cette période.';
            }
        }
    }

    if (empty($errors)) {
        // Use the car's price per day (ignore user input to avoid manipulation)
        $price_per_day = (float)$car['price_per_day'];
        $days = calc_days($values['start_date'], $values['end_date']);
        $total = calc_total($price_per_day, $days, (float)$values['additional_fees']);

        // Insert reservation
        $stmt = $pdo->prepare("INSERT INTO reservations (customer_id, car_id, start_date, end_date, price_per_day, deposit, additional_fees, total_price, status, payment_status, notes)
                               VALUES (:cid, :caid, :start, :end, :ppd, :deposit, :addfees, :total, :status, :pstatus, :notes)");
        $stmt->execute([
            'cid'       => $values['customer_id'],
            'caid'      => $values['car_id'],
            'start'     => $values['start_date'],
            'end'       => $values['end_date'],
            'ppd'       => $price_per_day,
            'deposit'   => $values['deposit'],
            'addfees'   => $values['additional_fees'],
            'total'     => $total,
            'status'    => $values['status'],
            'pstatus'   => $values['payment_status'],
            'notes'     => $values['notes'] ?: null,
        ]);

        // Update vehicle status if reservation is active (Confirmée or En cours)
        if (in_array($values['status'], ['Confirmée', 'En cours'])) {
            $pdo->prepare("UPDATE cars SET status = 'Louée' WHERE id = :id AND status = 'Disponible'")
                ->execute(['id' => $values['car_id']]);
        }

        set_flash('Réservation créée avec succès.', 'success');
        redirect('index.php');
    }
}

// For pre-selecting car price in form if a car was chosen and post failed, we can fetch it again
$selected_car_price = '';
if (!empty($values['car_id'])) {
    $tmp = $pdo->prepare("SELECT price_per_day FROM cars WHERE id = :id");
    $tmp->execute(['id' => $values['car_id']]);
    $selected_car_price = $tmp->fetchColumn();
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Nouvelle réservation</h1>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

    <div class="form-grid">
        <div class="form-group">
            <label for="customer_id">Client <span class="required">*</span></label>
            <select id="customer_id" name="customer_id" required>
                <option value="">-- Sélectionner un client --</option>
                <?php foreach ($customers as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $values['customer_id'] == $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['first_name'] . ' ' . $c['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['customer_id'])): ?><span class="error"><?= e($errors['customer_id']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="car_id">Véhicule <span class="required">*</span></label>
            <select id="car_id" name="car_id" required>
                <option value="">-- Sélectionner un véhicule --</option>
                <?php foreach ($cars as $car): ?>
                    <option value="<?= $car['id'] ?>" <?= $values['car_id'] == $car['id'] ? 'selected' : '' ?>>
                        <?= e($car['brand'] . ' ' . $car['model'] . ' (' . $car['registration'] . ') - ' . number_format($car['price_per_day'], 2, ',', ' ') . ' DH/jour') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['car_id'])): ?><span class="error"><?= e($errors['car_id']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="start_date">Date de début <span class="required">*</span></label>
            <input type="date" id="start_date" name="start_date" value="<?= e($values['start_date']) ?>" required>
            <?php if (isset($errors['start_date'])): ?><span class="error"><?= e($errors['start_date']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="end_date">Date de fin <span class="required">*</span></label>
            <input type="date" id="end_date" name="end_date" value="<?= e($values['end_date']) ?>" required>
            <?php if (isset($errors['end_date'])): ?><span class="error"><?= e($errors['end_date']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label>Prix par jour (DH)</label>
            <input type="text" value="<?= $selected_car_price !== '' ? number_format($selected_car_price, 2, ',', ' ') : '' ?>" readonly>
            <small>Défini automatiquement selon le véhicule sélectionné.</small>
        </div>

        <div class="form-group">
            <label for="deposit">Caution (DH)</label>
            <input type="number" id="deposit" name="deposit" step="0.01" min="0" value="<?= e($values['deposit']) ?>">
            <?php if (isset($errors['deposit'])): ?><span class="error"><?= e($errors['deposit']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="additional_fees">Frais additionnels (DH)</label>
            <input type="number" id="additional_fees" name="additional_fees" step="0.01" min="0" value="<?= e($values['additional_fees']) ?>">
            <?php if (isset($errors['additional_fees'])): ?><span class="error"><?= e($errors['additional_fees']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="status">Statut de réservation</label>
            <select id="status" name="status" required>
                <option value="En attente" <?= $values['status'] === 'En attente' ? 'selected' : '' ?>>En attente</option>
                <option value="Confirmée" <?= $values['status'] === 'Confirmée' ? 'selected' : '' ?>>Confirmée</option>
                <option value="En cours" <?= $values['status'] === 'En cours' ? 'selected' : '' ?>>En cours</option>
                <option value="Annulée" <?= $values['status'] === 'Annulée' ? 'selected' : '' ?>>Annulée</option>
            </select>
            <?php if (isset($errors['status'])): ?><span class="error"><?= e($errors['status']) ?></span><?php endif; ?>
        </div>

        <div class="form-group">
            <label for="payment_status">Paiement</label>
            <select id="payment_status" name="payment_status" required>
                <option value="Non payé" <?= $values['payment_status'] === 'Non payé' ? 'selected' : '' ?>>Non payé</option>
                <option value="Partiellement payé" <?= $values['payment_status'] === 'Partiellement payé' ? 'selected' : '' ?>>Partiellement payé</option>
                <option value="Payé" <?= $values['payment_status'] === 'Payé' ? 'selected' : '' ?>>Payé</option>
            </select>
            <?php if (isset($errors['payment_status'])): ?><span class="error"><?= e($errors['payment_status']) ?></span><?php endif; ?>
        </div>

        <div class="form-group full-width">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3"><?= e($values['notes']) ?></textarea>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-success">Créer la réservation</button>
        <a href="index.php" class="btn btn-secondary">Annuler</a>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>