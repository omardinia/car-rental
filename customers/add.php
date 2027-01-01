<?php
// customers/add.php
// Add a new customer

$page_title = 'Ajouter un client';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

$errors = [];
$values = [
    'first_name'       => '',
    'last_name'        => '',
    'cin'              => '',
    'phone'            => '',
    'email'            => '',
    'address'          => '',
    'license_number'   => '',
    'license_expiry'   => '',
    'notes'            => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        redirect('index.php');
    }

    // Retrieve and trim
    $values = [
        'first_name'       => trim($_POST['first_name'] ?? ''),
        'last_name'        => trim($_POST['last_name'] ?? ''),
        'cin'              => trim($_POST['cin'] ?? ''),
        'phone'            => trim($_POST['phone'] ?? ''),
        'email'            => trim($_POST['email'] ?? ''),
        'address'          => trim($_POST['address'] ?? ''),
        'license_number'   => trim($_POST['license_number'] ?? ''),
        'license_expiry'   => trim($_POST['license_expiry'] ?? ''),
        'notes'            => trim($_POST['notes'] ?? ''),
    ];

    // Validation
    if (empty($values['first_name'])) {
        $errors['first_name'] = 'Le prénom est obligatoire.';
    }
    if (empty($values['last_name'])) {
        $errors['last_name'] = 'Le nom est obligatoire.';
    }
    if (empty($values['cin'])) {
        $errors['cin'] = 'Le CIN / passeport est obligatoire.';
    }
    if (empty($values['phone'])) {
        $errors['phone'] = 'Le téléphone est obligatoire.';
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $values['phone'])) {
        $errors['phone'] = 'Format de téléphone invalide.';
    }
    if (!empty($values['email']) && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Adresse email invalide.';
    }
    if (!empty($values['license_expiry']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['license_expiry'])) {
        $errors['license_expiry'] = 'Format de date invalide (AAAA-MM-JJ).';
    }

    // Duplicate CIN check
    if (empty($errors['cin'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE cin = :cin");
        $stmt->execute(['cin' => $values['cin']]);
        if ($stmt->fetchColumn() > 0) {
            $errors['cin'] = 'Ce CIN / passeport existe déjà.';
        }
    }

    if (empty($errors)) {
        // Insert
        $stmt = $pdo->prepare("INSERT INTO customers (first_name, last_name, cin, phone, email, address, license_number, license_expiry, notes) 
                               VALUES (:first_name, :last_name, :cin, :phone, :email, :address, :license_number, :license_expiry, :notes)");
        $stmt->execute([
            'first_name'       => $values['first_name'],
            'last_name'        => $values['last_name'],
            'cin'              => $values['cin'],
            'phone'            => $values['phone'],
            'email'            => $values['email'] ?: null,
            'address'          => $values['address'] ?: null,
            'license_number'   => $values['license_number'] ?: null,
            'license_expiry'   => $values['license_expiry'] ?: null,
            'notes'            => $values['notes'] ?: null,
        ]);

        set_flash('Client ajouté avec succès.', 'success');
        redirect('index.php');
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Ajouter un client</h1>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

    <div class="form-grid">
        <div class="form-group">
            <label for="first_name">Prénom <span class="required">*</span></label>
            <input type="text" id="first_name" name="first_name" value="<?= e($values['first_name']) ?>" required>
            <?php if (isset($errors['first_name'])): ?><span class="error"><?= e($errors['first_name']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="last_name">Nom <span class="required">*</span></label>
            <input type="text" id="last_name" name="last_name" value="<?= e($values['last_name']) ?>" required>
            <?php if (isset($errors['last_name'])): ?><span class="error"><?= e($errors['last_name']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="cin">CIN / Passeport <span class="required">*</span></label>
            <input type="text" id="cin" name="cin" value="<?= e($values['cin']) ?>" required>
            <?php if (isset($errors['cin'])): ?><span class="error"><?= e($errors['cin']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="phone">Téléphone <span class="required">*</span></label>
            <input type="text" id="phone" name="phone" value="<?= e($values['phone']) ?>" required>
            <?php if (isset($errors['phone'])): ?><span class="error"><?= e($errors['phone']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($values['email']) ?>">
            <?php if (isset($errors['email'])): ?><span class="error"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>
        <div class="form-group full-width">
            <label for="address">Adresse</label>
            <input type="text" id="address" name="address" value="<?= e($values['address']) ?>">
        </div>
        <div class="form-group">
            <label for="license_number">Numéro de permis</label>
            <input type="text" id="license_number" name="license_number" value="<?= e($values['license_number']) ?>">
        </div>
        <div class="form-group">
            <label for="license_expiry">Expiration permis</label>
            <input type="date" id="license_expiry" name="license_expiry" value="<?= e($values['license_expiry']) ?>">
            <?php if (isset($errors['license_expiry'])): ?><span class="error"><?= e($errors['license_expiry']) ?></span><?php endif; ?>
        </div>
        <div class="form-group full-width">
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3"><?= e($values['notes']) ?></textarea>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-success">Enregistrer</button>
        <a href="index.php" class="btn btn-secondary">Annuler</a>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>