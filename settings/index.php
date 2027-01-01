<?php
// settings/index.php
// Edit company settings – avec CSRF

$page_title = 'Paramètres';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Fetch current settings
$stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
$settings = $stmt->fetch();

if (!$settings) {
    $pdo->exec("INSERT INTO settings (id) VALUES (1) ON DUPLICATE KEY UPDATE id=id");
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $settings = $stmt->fetch();
}

$errors = [];
$values = [
    'company_name' => $settings['company_name'],
    'address'      => $settings['address'],
    'phone'        => $settings['phone'],
    'email'        => $settings['email'],
    'currency'     => $settings['currency'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
        redirect('index.php');
    }

    $values['company_name'] = trim($_POST['company_name'] ?? '');
    $values['address']      = trim($_POST['address'] ?? '');
    $values['phone']        = trim($_POST['phone'] ?? '');
    $values['email']        = trim($_POST['email'] ?? '');
    $values['currency']     = trim($_POST['currency'] ?? '');

    // Basic validation
    if (empty($values['company_name'])) {
        $errors['company_name'] = 'Le nom de l\'agence est obligatoire.';
    }
    if (empty($values['address'])) {
        $errors['address'] = 'L\'adresse est obligatoire.';
    }
    if (empty($values['phone'])) {
        $errors['phone'] = 'Le téléphone est obligatoire.';
    }
    if (empty($values['email'])) {
        $errors['email'] = 'L\'email est obligatoire.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Adresse email invalide.';
    }
    if (empty($values['currency'])) {
        $errors['currency'] = 'La devise est obligatoire.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE settings SET 
            company_name = :name,
            address = :address,
            phone = :phone,
            email = :email,
            currency = :currency
            WHERE id = 1");
        $stmt->execute([
            'name'     => $values['company_name'],
            'address'  => $values['address'],
            'phone'    => $values['phone'],
            'email'    => $values['email'],
            'currency' => $values['currency'],
        ]);
        set_flash('Paramètres mis à jour avec succès.', 'success');
        redirect('index.php');
    }
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Paramètres de l'agence</h1>

<form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

    <div class="form-grid">
        <div class="form-group">
            <label for="company_name">Nom de l'agence <span class="required">*</span></label>
            <input type="text" id="company_name" name="company_name" value="<?= e($values['company_name']) ?>" required>
            <?php if (isset($errors['company_name'])): ?><span class="error"><?= e($errors['company_name']) ?></span><?php endif; ?>
        </div>
        <div class="form-group full-width">
            <label for="address">Adresse <span class="required">*</span></label>
            <input type="text" id="address" name="address" value="<?= e($values['address']) ?>" required>
            <?php if (isset($errors['address'])): ?><span class="error"><?= e($errors['address']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="phone">Téléphone <span class="required">*</span></label>
            <input type="text" id="phone" name="phone" value="<?= e($values['phone']) ?>" required>
            <?php if (isset($errors['phone'])): ?><span class="error"><?= e($errors['phone']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="email">Email <span class="required">*</span></label>
            <input type="email" id="email" name="email" value="<?= e($values['email']) ?>" required>
            <?php if (isset($errors['email'])): ?><span class="error"><?= e($errors['email']) ?></span><?php endif; ?>
        </div>
        <div class="form-group">
            <label for="currency">Devise par défaut <span class="required">*</span></label>
            <input type="text" id="currency" name="currency" value="<?= e($values['currency']) ?>" maxlength="10" required>
            <small>Ex: MAD, DH, EUR</small>
            <?php if (isset($errors['currency'])): ?><span class="error"><?= e($errors['currency']) ?></span><?php endif; ?>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn btn-success">Enregistrer les modifications</button>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>