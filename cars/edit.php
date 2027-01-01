<?php
// cars/edit.php
// Edit an existing vehicle – avec conservation de l'ID via POST

$page_title = 'Modifier un véhicule';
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
    set_flash('Véhicule introuvable.', 'error');
    redirect('index.php');
}

// Fetch vehicle
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = :id");
$stmt->execute(['id' => $id]);
$car = $stmt->fetch();

if (!$car) {
    set_flash('Véhicule introuvable.', 'error');
    redirect('index.php');
}

// Default values from database
$values = [
    'brand'            => $car['brand'],
    'model'            => $car['model'],
    'year'             => $car['year'],
    'registration'     => $car['registration'],
    'color'            => $car['color'],
    'mileage'          => $car['mileage'],
    'price_per_day'    => $car['price_per_day'],
    'status'           => $car['status'],
    'insurance_expiry' => $car['insurance_expiry'],
    'notes'            => $car['notes'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        redirect('index.php');
    }

    // Retrieve from POST
    $values = [
        'brand'            => trim($_POST['brand'] ?? ''),
        'model'            => trim($_POST['model'] ?? ''),
        'year'             => trim($_POST['year'] ?? ''),
        'registration'     => trim($_POST['registration'] ?? ''),
        'color'            => trim($_POST['color'] ?? ''),
        'mileage'          => trim($_POST['mileage'] ?? ''),
        'price_per_day'    => trim($_POST['price_per_day'] ?? ''),
        'status'           => $_POST['status'] ?? 'Disponible',
        'insurance_expiry' => trim($_POST['insurance_expiry'] ?? ''),
        'notes'            => trim($_POST['notes'] ?? ''),
    ];

    // Validation (same as add, but with id for registration check)
    if (empty($values['brand'])) {
        $errors['brand'] = 'La marque est obligatoire.';
    }
    if (empty($values['model'])) {
        $errors['model'] = 'Le modèle est obligatoire.';
    }
    if (empty($values['year']) || !is_numeric($values['year']) || $values['year'] < 2000 || $values['year'] > 2100) {
        $errors['year'] = 'Année invalide.';
    }
    if (empty($values['registration'])) {
        $errors['registration'] = 'L\'immatriculation est obligatoire.';
    }
    if ($values['mileage'] === '' || !is_numeric($values['mileage']) || $values['mileage'] < 0) {
        $errors['mileage'] = 'Kilométrage invalide.';
    }
    if (empty($values['price_per_day']) || !is_numeric($values['price_per_day']) || $values['price_per_day'] <= 0) {
        $errors['price_per_day'] = 'Le prix par jour doit être supérieur à 0.';
    }
    $allowed_statuses = ['Disponible', 'Louée', 'Maintenance'];
    if (!in_array($values['status'], $allowed_statuses)) {
        $errors['status'] = 'Statut invalide.';
    }
    if (!empty($values['insurance_expiry']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['insurance_expiry'])) {
        $errors['insurance_expiry'] = 'Format de date invalide (AAAA-MM-JJ).';
    }

    // Check unique registration excluding current car
    if (empty($errors['registration'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM cars WHERE registration = :reg AND id != :id");
        $stmt->execute(['reg' => $values['registration'], 'id' => $id]);
        if ($stmt->fetchColumn() > 0) {
            $errors['registration'] = 'Cette immatriculation existe déjà.';
        }
    }

    if (empty($errors)) {
        // Update
        $stmt = $pdo->prepare("UPDATE cars SET brand=:brand, model=:model, year=:year, registration=:registration, 
                               color=:color, mileage=:mileage, price_per_day=:price_per_day, status=:status, 
                               insurance_expiry=:insurance_expiry, notes=:notes WHERE id=:id");
        $stmt->execute([
            'brand'            => $values['brand'],
            'model'            => $values['model'],
            'year'             => $values['year'],
            'registration'     => $values['registration'],
            'color'            => $values['color'],
            'mileage'          => $values['mileage'],
            'price_per_day'    => $values['price_per_day'],
            'status'           => $values['status'],
            'insurance_expiry' => $values['insurance_expiry'] ?: null,
            'notes'            => $values['notes'],
            'id'               => $id,
        ]);

        set_flash('Véhicule modifié avec succès.', 'success');
        redirect('index.php');
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Modifier le véhicule</h1>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="form-grid">
        <div class="form-group">
            <label for="brand">Marque <span class="required">*</span></label>
            <input type="text" id="brand" name="brand" value="<?= e($values['brand']) ?>" required>
            <?php if (isset($errors['brand'])): ?><span class="error"><?= e($errors['brand']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="model">Modèle <span class="required">*</span></label>
            <input type="text" id="model" name="model" value="<?= e($values['model']) ?>" required>
            <?php if (isset($errors['model'])): ?><span class="error"><?= e($errors['model']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="year">Année <span class="required">*</span></label>
            <input type="number" id="year" name="year" min="2000" max="2100" value="<?= e($values['year']) ?>" required>
            <?php if (isset($errors['year'])): ?><span class="error"><?= e($errors['year']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="registration">Immatriculation <span class="required">*</span></label>
            <input type="text" id="registration" name="registration" value="<?= e($values['registration']) ?>" required>
            <?php if (isset($errors['registration'])): ?><span class="error"><?= e($errors['registration']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="color">Couleur</label>
            <input type="text" id="color" name="color" value="<?= e($values['color']) ?>">
        </div>
        <div class="form-group">
            <label for="mileage">Kilométrage <span class="required">*</span></label>
            <input type="number" id="mileage" name="mileage" min="0" value="<?= e($values['mileage']) ?>" required>
            <?php if (isset($errors['mileage'])): ?><span class="error"><?= e($errors['mileage']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="price_per_day">Prix par jour (DH) <span class="required">*</span></label>
            <input type="number" id="price_per_day" name="price_per_day" step="0.01" min="0.01" value="<?= e($values['price_per_day']) ?>" required>
            <?php if (isset($errors['price_per_day'])): ?><span class="error"><?= e($errors['price_per_day']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="status">Statut <span class="required">*</span></label>
            <select id="status" name="status" required>
                <option value="Disponible" <?= $values['status'] === 'Disponible' ? 'selected' : '' ?>>Disponible</option>
                <option value="Louée" <?= $values['status'] === 'Louée' ? 'selected' : '' ?>>Louée</option>
                <option value="Maintenance" <?= $values['status'] === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
            </select>
            <?php if (isset($errors['status'])): ?><span class="error"><?= e($errors['status']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="insurance_expiry">Expiration assurance</label>
            <input type="date" id="insurance_expiry" name="insurance_expiry" value="<?= e($values['insurance_expiry']) ?>">
            <?php if (isset($errors['insurance_expiry'])): ?><span class="error"><?= e($errors['insurance_expiry']) ?></span><?php endif; ?>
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