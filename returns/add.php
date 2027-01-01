<?php
// returns/add.php
// Record a vehicle return – avec conservation de reservation_id via POST

$page_title = 'Retourner un véhicule';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

$errors = [];

// Récupérer l'ID de la réservation depuis GET (affichage) ou POST (traitement)
$reservation_id = 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservation_id = isset($_POST['reservation_id']) ? (int)$_POST['reservation_id'] : 0;
} else {
    $reservation_id = isset($_GET['reservation_id']) ? (int)$_GET['reservation_id'] : 0;
}

// Default values
$values = [
    'return_date'       => date('Y-m-d'),
    'return_time'       => date('H:i'),
    'final_mileage'     => '',
    'fuel_level'        => 'Plein',
    'damage'            => '',
    'additional_charges'=> '0',
    'notes'             => '',
];

// Fetch reservation details if ID is provided
$reservation = null;
$car = null;
$customer_name = '';
if ($reservation_id > 0) {
    $stmt = $pdo->prepare("
        SELECT r.*, CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               ca.id AS car_id, ca.brand, ca.model, ca.registration, ca.mileage AS current_mileage, ca.status AS car_status
        FROM reservations r
        JOIN customers c ON r.customer_id = c.id
        JOIN cars ca ON r.car_id = ca.id
        WHERE r.id = :rid
    ");
    $stmt->execute(['rid' => $reservation_id]);
    $reservation = $stmt->fetch();

    if (!$reservation) {
        set_flash('Réservation introuvable.', 'error');
        redirect('index.php');
    }

    if ($reservation['status'] !== 'En cours') {
        set_flash('Cette réservation n\'est pas en cours et ne peut être retournée.', 'error');
        redirect('index.php');
    }

    // Check if a return already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM returns WHERE reservation_id = :rid");
    $stmt->execute(['rid' => $reservation_id]);
    if ($stmt->fetchColumn() > 0) {
        set_flash('Ce véhicule a déjà été retourné.', 'error');
        redirect('index.php');
    }

    $car = [
        'id' => $reservation['car_id'],
        'brand' => $reservation['brand'],
        'model' => $reservation['model'],
        'registration' => $reservation['registration'],
        'current_mileage' => $reservation['current_mileage'],
        'status' => $reservation['car_status'],
    ];
    $customer_name = $reservation['customer_name'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        redirect('index.php');
    }

    $values['return_date']        = trim($_POST['return_date'] ?? '');
    $values['return_time']        = trim($_POST['return_time'] ?? '');
    $values['final_mileage']      = trim($_POST['final_mileage'] ?? '');
    $values['fuel_level']         = $_POST['fuel_level'] ?? 'Plein';
    $values['damage']             = trim($_POST['damage'] ?? '');
    $values['additional_charges'] = trim($_POST['additional_charges'] ?? '0');
    $values['notes']              = trim($_POST['notes'] ?? '');

    // Basic validation
    if (empty($values['return_date']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['return_date'])) {
        $errors['return_date'] = 'Date de retour invalide.';
    }
    if (empty($values['return_time']) || !preg_match('/^\d{2}:\d{2}$/', $values['return_time'])) {
        $errors['return_time'] = 'Heure de retour invalide (format HH:MM).';
    }
    if (!is_numeric($values['final_mileage']) || $values['final_mileage'] < 0) {
        $errors['final_mileage'] = 'Kilométrage invalide.';
    }
    $allowed_fuel = ['Plein','3/4','1/2','1/4','Vide'];
    if (!in_array($values['fuel_level'], $allowed_fuel)) {
        $errors['fuel_level'] = 'Niveau de carburant invalide.';
    }
    if (!is_numeric($values['additional_charges']) || $values['additional_charges'] < 0) {
        $errors['additional_charges'] = 'Frais additionnels invalides.';
    }

    // Final mileage must be >= car's current mileage
    if (empty($errors['final_mileage']) && $reservation) {
        $current_mileage = (int)$car['current_mileage'];
        if ((int)$values['final_mileage'] < $current_mileage) {
            $errors['final_mileage'] = 'Le kilométrage final ne peut pas être inférieur au kilométrage actuel (' . number_format($current_mileage, 0, ',', ' ') . ' km).';
        }
    }

    if (empty($errors)) {
        // Start transaction
        $pdo->beginTransaction();
        try {
            // Insert return record
            $stmt = $pdo->prepare("INSERT INTO returns (reservation_id, return_date, return_time, final_mileage, fuel_level, damage, additional_charges, notes)
                                   VALUES (:rid, :rdate, :rtime, :fmileage, :fuel, :damage, :addcharges, :notes)");
            $stmt->execute([
                'rid'        => $reservation_id,
                'rdate'      => $values['return_date'],
                'rtime'      => $values['return_time'],
                'fmileage'   => $values['final_mileage'],
                'fuel'       => $values['fuel_level'],
                'damage'     => $values['damage'] ?: null,
                'addcharges' => $values['additional_charges'],
                'notes'      => $values['notes'] ?: null,
            ]);

            // Update reservation status to Terminée
            $pdo->prepare("UPDATE reservations SET status = 'Terminée' WHERE id = :rid")
                ->execute(['rid' => $reservation_id]);

            // Update vehicle status to Disponible ONLY if currently Louée
            // (preserves Maintenance if the car was manually set to that status)
            $pdo->prepare("UPDATE cars SET status = 'Disponible' WHERE id = :cid AND status = 'Louée'")
                ->execute(['cid' => $car['id']]);

            // Update car's mileage to final mileage
            $pdo->prepare("UPDATE cars SET mileage = :mileage WHERE id = :cid")
                ->execute(['mileage' => $values['final_mileage'], 'cid' => $car['id']]);

            $pdo->commit();
            set_flash('Retour enregistré avec succès.', 'success');
            redirect('index.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('Erreur lors de l\'enregistrement du retour.', 'error');
            redirect('index.php');
        }
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Retourner le véhicule</h1>

<?php if ($reservation): ?>
<div class="info-box">
    <p><strong>Client :</strong> <?= e($customer_name) ?></p>
    <p><strong>Véhicule :</strong> <?= e($car['brand'] . ' ' . $car['model'] . ' (' . $car['registration'] . ')') ?></p>
    <p><strong>Kilométrage actuel :</strong> <?= number_format($car['current_mileage'], 0, ',', ' ') ?> km</p>
    <p><strong>Dates de location :</strong> <?= format_date($reservation['start_date']) ?> → <?= format_date($reservation['end_date']) ?></p>
</div>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
    <input type="hidden" name="reservation_id" value="<?= $reservation_id ?>">

    <div class="form-grid">
        <div class="form-group">
            <label for="return_date">Date de retour <span class="required">*</span></label>
            <input type="date" id="return_date" name="return_date" value="<?= e($values['return_date']) ?>" required>
            <?php if (isset($errors['return_date'])): ?><span class="error"><?= e($errors['return_date']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="return_time">Heure de retour <span class="required">*</span></label>
            <input type="time" id="return_time" name="return_time" value="<?= e($values['return_time']) ?>" required>
            <?php if (isset($errors['return_time'])): ?><span class="error"><?= e($errors['return_time']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="final_mileage">Kilométrage final <span class="required">*</span></label>
            <input type="number" id="final_mileage" name="final_mileage" min="0" value="<?= e($values['final_mileage']) ?>" required>
            <?php if (isset($errors['final_mileage'])): ?><span class="error"><?= e($errors['final_mileage']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="fuel_level">Niveau de carburant</label>
            <select id="fuel_level" name="fuel_level" required>
                <option value="Plein" <?= $values['fuel_level'] === 'Plein' ? 'selected' : '' ?>>Plein</option>
                <option value="3/4" <?= $values['fuel_level'] === '3/4' ? 'selected' : '' ?>>3/4</option>
                <option value="1/2" <?= $values['fuel_level'] === '1/2' ? 'selected' : '' ?>>1/2</option>
                <option value="1/4" <?= $values['fuel_level'] === '1/4' ? 'selected' : '' ?>>1/4</option>
                <option value="Vide" <?= $values['fuel_level'] === 'Vide' ? 'selected' : '' ?>>Vide</option>
            </select>
            <?php if (isset($errors['fuel_level'])): ?><span class="error"><?= e($errors['fuel_level']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="damage">Dommages constatés</label>
            <textarea id="damage" name="damage" rows="3"><?= e($values['damage']) ?></textarea>
        </div>
        <div class="form-group">
            <label for="additional_charges">Frais supplémentaires (DH)</label>
            <input type="number" id="additional_charges" name="additional_charges" step="0.01" min="0" value="<?= e($values['additional_charges']) ?>">
            <?php if (isset($errors['additional_charges'])): ?><span class="error"><?= e($errors['additional_charges']) ?></span><?php endif; ?>
        </div>
        <div class="form-group full-width">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="2"><?= e($values['notes']) ?></textarea>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-success">Enregistrer le retour</button>
        <a href="index.php" class="btn btn-secondary">Annuler</a>
    </div>
</form>
<?php else: ?>
    <p>Aucune réservation sélectionnée.</p>
    <a href="index.php" class="btn btn-secondary">Retour à la liste</a>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>