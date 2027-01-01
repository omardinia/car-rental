<?php
// payments/index.php
// Payment management list

$page_title = 'Paiements';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Filters
$search        = $_GET['search'] ?? '';
$method_filter = $_GET['method'] ?? '';

$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(c.first_name LIKE :s1 OR c.last_name LIKE :s2 OR ca.brand LIKE :s3 OR ca.model LIKE :s4 OR ca.registration LIKE :s5)";
    $params['s1'] = "%$search%";
    $params['s2'] = "%$search%";
    $params['s3'] = "%$search%";
    $params['s4'] = "%$search%";
    $params['s5'] = "%$search%";
}

if (!empty($method_filter)) {
    $where[] = "p.payment_method = :method";
    $params['method'] = $method_filter;
}

$sql = "SELECT p.*, 
               r.total_price, r.status AS reservation_status, r.payment_status,
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               CONCAT(ca.brand, ' ', ca.model) AS car_name,
               ca.registration
        FROM payments p
        JOIN reservations r ON p.reservation_id = r.id
        JOIN customers c ON r.customer_id = c.id
        JOIN cars ca ON r.car_id = ca.id";

if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY p.payment_date DESC, p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Gestion des Paiements</h1>

<div class="toolbar">
    <form method="get" class="search-form">
        <input type="text" name="search" placeholder="Rechercher client, véhicule..." value="<?= e($search) ?>">
        <select name="method">
            <option value="">Toutes les méthodes</option>
            <option value="Espèces" <?= $method_filter === 'Espèces' ? 'selected' : '' ?>>Espèces</option>
            <option value="Virement" <?= $method_filter === 'Virement' ? 'selected' : '' ?>>Virement</option>
            <option value="Carte" <?= $method_filter === 'Carte' ? 'selected' : '' ?>>Carte</option>
            <option value="Autre" <?= $method_filter === 'Autre' ? 'selected' : '' ?>>Autre</option>
        </select>
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <a href="index.php" class="btn btn-secondary">Réinitialiser</a>
    </form>
    <a href="add.php" class="btn btn-success">+ Ajouter un paiement</a>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>Client</th>
            <th>Véhicule</th>
            <th>Réservation</th>
            <th>Montant</th>
            <th>Date</th>
            <th>Méthode</th>
            <th>Total réservation</th>
            <th>Payé</th>
            <th>Reste</th>
            <th>Statut paiement</th>
            <th>Notes</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($payments) > 0): ?>
            <?php foreach ($payments as $p): 
                $paid_now = (float)$p['amount'];
                $total_res = (float)$p['total_price'];
                $all_paid = calc_paid($p['reservation_id']);
                $remaining = calc_remaining($p['reservation_id']);
            ?>
            <tr>
                <td><?= e($p['customer_name']) ?></td>
                <td><?= e($p['car_name'] . ' (' . $p['registration'] . ')') ?></td>
                <td>#<?= $p['reservation_id'] ?></td>
                <td><?= format_currency($paid_now) ?></td>
                <td><?= format_date($p['payment_date']) ?></td>
                <td><?= e($p['payment_method']) ?></td>
                <td><?= format_currency($total_res) ?></td>
                <td><?= format_currency($all_paid) ?></td>
                <td><?= format_currency($remaining) ?></td>
                <td><span class="badge badge-payment-<?= str_replace(' ', '-', e($p['payment_status'])) ?>"><?= e($p['payment_status']) ?></span></td>
                <td><?= e($p['notes']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="11">Aucun paiement trouvé.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>