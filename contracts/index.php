<?php
// contracts/index.php
// Printable rental contract – données agence depuis la table settings

$page_title = 'Contrat de location';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Validate reservation ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    set_flash('Veuillez sélectionner une réservation.', 'error');
    redirect('../reservations/index.php');
}

// Fetch reservation with customer, car, and payments sum
$stmt = $pdo->prepare("
    SELECT r.*, 
           CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
           c.cin, c.phone AS customer_phone, c.address AS customer_address,
           c.license_number, c.license_expiry, c.email AS customer_email,
           ca.brand, ca.model, ca.registration, ca.color, ca.mileage,
           ca.year AS car_year, ca.price_per_day AS car_price_per_day,
           DATEDIFF(r.end_date, r.start_date) AS days
    FROM reservations r
    JOIN customers c ON r.customer_id = c.id
    JOIN cars ca ON r.car_id = ca.id
    WHERE r.id = :id
");
$stmt->execute(['id' => $id]);
$contract = $stmt->fetch();

if (!$contract) {
    set_flash('Réservation introuvable.', 'error');
    redirect('../reservations/index.php');
}

// Payment summary
$total_paid = calc_paid($id);
$remaining = calc_remaining($id);

// Récupération dynamique des informations de l'agence depuis la table settings
$stmt = $pdo->query("SELECT company_name, address, phone, email FROM settings WHERE id = 1");
$company = $stmt->fetch();

if (!$company) {
    $company = [
        'company_name' => 'Location de Voitures Tétouan',
        'address'      => '123 Avenue Hassan II, Tétouan, Maroc',
        'phone'        => '0520-123456',
        'email'        => 'contact@locationtetouan.ma',
    ];
}

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<style>
@media print {
    .sidebar, .main-header, .main-footer, .btn, .no-print, .menu-toggle { display: none !important; }
    .layout { display: block !important; }
    .main-content { margin: 0 !important; padding: 0 !important; }
    .contract { box-shadow: none; border: none; margin: 0; padding: 20px; max-width: 100%; }
    body { background: #fff; font-size: 12pt; }
}
.contract {
    background: #fff;
    padding: 30px;
    max-width: 800px;
    margin: 20px auto;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #2c3e50;
}
.contract h2 {
    text-align: center;
    font-size: 20px;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 25px;
}
.contract .section { margin-bottom: 20px; }
.contract .section h3 {
    font-size: 14px;
    font-weight: 600;
    color: #2c3e50;
    border-bottom: 1px solid #e5e7eb;
    padding-bottom: 5px;
    margin-bottom: 12px;
}
.contract .info-row { display: flex; margin-bottom: 6px; }
.contract .info-label { width: 180px; font-weight: 600; color: #2c3e50; }
.contract .info-value { flex: 1; color: #7f8c8d; }
.contract .signature-area { display: flex; justify-content: space-between; margin-top: 40px; }
.contract .signature-block { width: 45%; text-align: center; }
.contract .signature-line { border-top: 1px solid #2c3e50; margin-top: 30px; padding-top: 5px; font-size: 12px; color: #7f8c8d; }
.contract .terms { font-size: 12px; color: #7f8c8d; margin-top: 25px; }
.contract .terms p { margin: 4px 0; }
</style>

<div class="contract">
    <h2>Contrat de Location de Véhicule</h2>

    <!-- Company Info -->
    <div class="section">
        <h3>Agence</h3>
        <div class="info-row"><span class="info-label">Nom :</span><span class="info-value"><?= e($company['company_name']) ?></span></div>
        <div class="info-row"><span class="info-label">Adresse :</span><span class="info-value"><?= e($company['address']) ?></span></div>
        <div class="info-row"><span class="info-label">Téléphone :</span><span class="info-value"><?= e($company['phone']) ?></span></div>
        <div class="info-row"><span class="info-label">Email :</span><span class="info-value"><?= e($company['email']) ?></span></div>
    </div>

    <!-- Customer Info -->
    <div class="section">
        <h3>Client</h3>
        <div class="info-row"><span class="info-label">Nom complet :</span><span class="info-value"><?= e($contract['customer_name']) ?></span></div>
        <div class="info-row"><span class="info-label">CIN / Passeport :</span><span class="info-value"><?= e($contract['cin']) ?></span></div>
        <div class="info-row"><span class="info-label">Téléphone :</span><span class="info-value"><?= e($contract['customer_phone']) ?></span></div>
        <div class="info-row"><span class="info-label">Adresse :</span><span class="info-value"><?= e($contract['customer_address'] ?: '-') ?></span></div>
        <div class="info-row"><span class="info-label">Permis de conduire :</span><span class="info-value"><?= e($contract['license_number'] ?: '-') ?></span></div>
        <div class="info-row"><span class="info-label">Expiration permis :</span><span class="info-value"><?= format_date($contract['license_expiry']) ?></span></div>
    </div>

    <!-- Vehicle Info -->
    <div class="section">
        <h3>Véhicule</h3>
        <div class="info-row"><span class="info-label">Marque / Modèle :</span><span class="info-value"><?= e($contract['brand'] . ' ' . $contract['model']) ?></span></div>
        <div class="info-row"><span class="info-label">Immatriculation :</span><span class="info-value"><?= e($contract['registration']) ?></span></div>
        <div class="info-row"><span class="info-label">Couleur :</span><span class="info-value"><?= e($contract['color'] ?: '-') ?></span></div>
        <div class="info-row"><span class="info-label">Kilométrage départ :</span><span class="info-value"><?= number_format($contract['mileage'], 0, ',', ' ') ?> km</span></div>
        <div class="info-row"><span class="info-label">Année :</span><span class="info-value"><?= e($contract['car_year']) ?></span></div>
    </div>

    <!-- Rental Details -->
    <div class="section">
        <h3>Location</h3>
        <div class="info-row"><span class="info-label">Date de début :</span><span class="info-value"><?= format_date($contract['start_date']) ?></span></div>
        <div class="info-row"><span class="info-label">Date de retour prévue :</span><span class="info-value"><?= format_date($contract['end_date']) ?></span></div>
        <div class="info-row"><span class="info-label">Durée :</span><span class="info-value"><?= (int)$contract['days'] ?> jour(s)</span></div>
        <div class="info-row"><span class="info-label">Prix par jour :</span><span class="info-value"><?= format_currency($contract['price_per_day']) ?></span></div>
        <?php if ($contract['additional_fees'] > 0): ?>
        <div class="info-row"><span class="info-label">Frais additionnels :</span><span class="info-value"><?= format_currency($contract['additional_fees']) ?></span></div>
        <?php endif; ?>
        <div class="info-row"><span class="info-label">Total location :</span><span class="info-value"><?= format_currency($contract['total_price']) ?></span></div>
        <div class="info-row"><span class="info-label">Caution :</span><span class="info-value"><?= format_currency($contract['deposit']) ?></span></div>
        <div class="info-row"><span class="info-label">Total payé :</span><span class="info-value"><?= format_currency($total_paid) ?></span></div>
        <div class="info-row"><span class="info-label">Reste à payer :</span><span class="info-value"><?= format_currency($remaining) ?></span></div>
    </div>

    <!-- Terms -->
    <div class="section terms">
        <h3>Conditions générales</h3>
        <p>1. Le locataire s'engage à restituer le véhicule à la date et heure convenues, dans l'état où il l'a reçu, à l'exception de l'usure normale.</p>
        <p>2. Le véhicule est assuré au tiers. En cas de sinistre responsable, le locataire est tenu de payer la franchise prévue au contrat.</p>
        <p>3. Tout dépassement de la période de location sans accord préalable entraînera une facturation supplémentaire.</p>
        <p>4. Le locataire est responsable du plein de carburant au retour du véhicule au même niveau qu'au départ.</p>
        <p>5. L'agence se réserve le droit de conserver la caution en cas de dégradations ou de non-respect des conditions.</p>
    </div>

    <!-- Signatures -->
    <div class="signature-area">
        <div class="signature-block">
            <p><strong>Le Locataire</strong></p>
            <div class="signature-line">Signature</div>
        </div>
        <div class="signature-block">
            <p><strong>L'Agence</strong></p>
            <div class="signature-line">Signature et cachet</div>
        </div>
    </div>

    <div style="text-align: center; margin-top: 30px;">
        <button onclick="window.print()" class="btn btn-primary no-print">Imprimer le contrat</button>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>