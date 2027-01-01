<?php
// reservations/edit.php
// Edit an existing reservation – avec conservation de l'ID via POST

$page_title = 'Modifier une réservation';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

$errors = [];

// Récupérer l'ID depuis GET (affichage initial) ou POST (traitement du formulaire)
$id = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
} else {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
}

if ($id <= 0) {
    set_flash('Réservation introuvable.', 'error');
    redirect('index.php');
}

// Fetch the reservation
$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = :id");
$stmt->execute(['id' => $id]);
$reservation = $stmt->fetch();

if (!$reservation) {
    set_flash('Réservation introuvable.', 'error');
    redirect('index.php');
}

// Store original car_id and status for vehicle updates later
$old_car_id  = $reservation['car_id'];
$old_status  = $reservation['status'];

// Fetch customers for dropdown
$customers = $pdo->query("SELECT id, first_name, last_name FROM customers ORDER BY last_name, first_name")->fetchAll();

// Fetch vehicles – exclude maintenance, except the currently selected car
$stmt = $pdo->prepare("SELECT id, brand, model, registration, price_per_day, status FROM cars WHERE status != 'Maintenance' OR id = :current_id ORDER BY brand, model");
$stmt->execute(['current_id' => $old_car_id]);
$cars = $stmt->fetchAll();

// Set default values from DB
$values = [
    'customer_id'     => $reservation['customer_id'],
    'car_id'          => $reservation['car_id'],
    'start_date'      => $reservation['start_date'],
    'end_date'        => $reservation['end_date'],
    'price_per_day'   => $reservation['price_per_day'],
    'deposit'         => $reservation['deposit'],
    'additional_fees' => $reservation['additional_fees'],
    'status'          => $reservation['status'],
    'payment_status'  => $reservation['payment_status'],
    'notes'           => $reservation['notes'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        redirect('index.php');
    }

    // Retrieve from POST
    $values['customer_id']     = (int)($_POST['customer_id'] ?? 0);
    $values['car_id']          = (int)($_POST['car_id'] ?? 0);
    $values['start_date']      = trim($_POST['start_date'] ?? '');
    $values['end_date']        = trim($_POST['end_date'] ?? '');
    $values['price_per_day']   = trim($_POST['price_per_day'] ?? '0');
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
    if (!is_numeric($values['price_per_day']) || $values['price_per_day'] <= 0) {
        $errors['price_per_day'] = 'Prix par jour invalide.';
    }
    if (!is_numeric($values['deposit']) || $values['deposit'] < 0) {
        $errors['deposit'] = 'La caution doit être un montant positif ou nul.';
    }
    if (!is_numeric($values['additional_fees']) || $values['additional_fees'] < 0) {
        $errors['additional_fees'] = 'Frais additionnels invalides.';
    }
    $allowed_statuses = ['En attente', 'Confirmée', 'En cours', 'Terminée', 'Annulée'];
    if (!in_array($values['status'], $allowed_statuses)) {
        $errors['status'] = 'Statut de réservation invalide.';
    }
    $allowed_payment_statuses = ['Non payé', 'Partiellement payé', 'Payé'];
    if (!in_array($values['payment_status'], $allowed_payment_statuses)) {
        $errors['payment_status'] = 'Statut de paiement invalide.';
    }

    // Double‑booking check (exclude current reservation)
    if (empty($errors['car_id']) && empty($errors['start_date']) && empty($errors['end_date'])) {
        // Fetch the selected car
        $stmt = $pdo->prepare("SELECT id, status FROM cars WHERE id = :id");
        $stmt->execute(['id' => $values['car_id']]);
        $selected_car = $stmt->fetch();
        if (!$selected_car) {
            $errors['car_id'] = 'Véhicule introuvable.';
        } elseif ($selected_car['status'] === 'Maintenance' && $values['car_id'] != $old_car_id) {
            // Changing to a maintenance vehicle is forbidden
            $errors['car_id'] = 'Ce véhicule est en maintenance et ne peut pas être réservé.';
        } else {
            // Call the reusable availability function with exclusion
            if (!check_vehicle_availability($values['car_id'], $values['start_date'], $values['end_date'], $id, true)) {
                $errors['car_id'] = 'Ce véhicule est déjà réservé pendant cette période.';
            }
        }
    }

    if (empty($errors)) {
        // Recalculate total
        $days = calc_days($values['start_date'], $values['end_date']);
        $total_price = calc_total((float)$values['price_per_day'], $days, (float)$values['additional_fees']);

        // Update reservation
        $stmt = $pdo->prepare("UPDATE reservations SET 
            customer_id = :cid, car_id = :carid, start_date = :start, end_date = :end,
            price_per_day = :ppd, deposit = :deposit, additional_fees = :addfees,
            total_price = :total, status = :status, payment_status = :pstatus, notes = :notes
            WHERE id = :id");
        $stmt->execute([
            'cid'       => $values['customer_id'],
            'carid'     => $values['car_id'],
            'start'     => $values['start_date'],
            'end'       => $values['end_date'],
            'ppd'       => $values['price_per_day'],
            'deposit'   => $values['deposit'],
            'addfees'   => $values['additional_fees'],
            'total'     => $total_price,
            'status'    => $values['status'],
            'pstatus'   => $values['payment_status'],
            'notes'     => $values['notes'] ?: null,
            'id'        => $id,
        ]);

        // Update vehicle statuses
        if ($old_car_id != $values['car_id']) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE car_id = :cid AND id != :id AND status IN ('Confirmée','En cours')");
            $stmt->execute(['cid' => $old_car_id, 'id' => $id]);
            if ($stmt->fetchColumn() == 0) {
                $pdo->prepare("UPDATE cars SET status = 'Disponible' WHERE id = :id AND status != 'Maintenance'")
                    ->execute(['id' => $old_car_id]);
            }
        }

        if (in_array($values['status'], ['Confirmée', 'En cours'])) {
            $pdo->prepare("UPDATE cars SET status = 'Louée' WHERE id = :id AND status = 'Disponible'")
                ->execute(['id' => $values['car_id']]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE car_id = :cid AND id != :id AND status IN ('Confirmée','En cours')");
            $stmt->execute(['cid' => $values['car_id'], 'id' => $id]);
            if ($stmt->fetchColumn() == 0) {
                $pdo->prepare("UPDATE cars SET status = 'Disponible' WHERE id = :id AND status != 'Maintenance'")
                    ->execute(['id' => $values['car_id']]);
            }
        }

        set_flash('Réservation modifiée avec succès.', 'success');
        redirect('index.php');
    }
}

// For displaying car's current price as reference
$selected_car_price = '';
if (!empty($values['car_id'])) {
    $tmp = $pdo->prepare("SELECT price_per_day FROM cars WHERE id = :id");
    $tmp->execute(['id' => $values['car_id']]);
    $selected_car_price = $tmp->fetchColumn();
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Modifier la réservation</h1>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
    <input type="hidden" name="id" value="<?= $id ?>">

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
                        <?= $car['status'] === 'Maintenance' ? ' (Actuellement en maintenance)' : '' ?>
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
            <label for="price_per_day">Prix par jour (DH) <span class="required">*</span></label>
            <input type="number" id="price_per_day" name="price_per_day" step="0.01" min="0.01" value="<?= e($values['price_per_day']) ?>" required>
            <small>Prix actuel du véhicule : <?= number_format($selected_car_price, 2, ',', ' ') ?> DH</small>
            <?php if (isset($errors['price_per_day'])): ?><span class="error"><?= e($errors['price_per_day']) ?></span><?php endif; ?>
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
                <option value="Terminée" <?= $values['status'] === 'Terminée' ? 'selected' : '' ?>>Terminée</option>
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
        <button type="submit" class="btn btn-success">Enregistrer les modifications</button>
        <a href="index.php" class="btn btn-secondary">Annuler</a>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>