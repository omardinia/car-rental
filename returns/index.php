<?php
// returns/index.php
// Vehicle returns management

$page_title = 'Retours de véhicules';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Search filter for return history
$search = $_GET['search'] ?? '';

// Fetch active rentals (status = En cours) that have no return yet
$active = $pdo->query("
    SELECT r.id, r.start_date, r.end_date,
           CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
           CONCAT(ca.brand, ' ', ca.model, ' (', ca.registration, ')') AS vehicle_info,
           ca.brand, ca.model, ca.registration
    FROM reservations r
    JOIN customers c ON r.customer_id = c.id
    JOIN cars ca ON r.car_id = ca.id
    LEFT JOIN returns ret ON r.id = ret.reservation_id
    WHERE r.status = 'En cours' AND ret.id IS NULL
    ORDER BY r.end_date ASC
")->fetchAll();

// Build return history query with optional search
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

$sql = "SELECT ret.*, 
               r.start_date, r.end_date, r.status AS reservation_status,
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               CONCAT(ca.brand, ' ', ca.model, ' (', ca.registration, ')') AS vehicle_info
        FROM returns ret
        JOIN reservations r ON ret.reservation_id = r.id
        JOIN customers c ON r.customer_id = c.id
        JOIN cars ca ON r.car_id = ca.id";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY ret.return_date DESC, ret.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$returns = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Retours de véhicules</h1>

<!-- Active Rentals / To Return -->
<div class="dashboard-section">
    <h2>Véhicules à retourner</h2>
    <?php if (count($active) > 0): ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Véhicule</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($active as $a): ?>
                <tr>
                    <td><?= e($a['customer_name']) ?></td>
                    <td><?= e($a['vehicle_info']) ?></td>
                    <td><?= format_date($a['start_date']) ?></td>
                    <td><?= format_date($a['end_date']) ?></td>
                    <td>
                        <a href="add.php?reservation_id=<?= $a['id'] ?>" class="btn btn-sm btn-success">Retourner le véhicule</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Aucun véhicule à retourner pour le moment.</p>
    <?php endif; ?>
</div>

<!-- Return History -->
<div class="dashboard-section">
    <h2>Historique des retours</h2>
    <form method="get" class="search-form" style="margin-bottom: 15px;">
        <input type="text" name="search" placeholder="Rechercher client, véhicule..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <a href="index.php" class="btn btn-secondary">Réinitialiser</a>
    </form>

    <table class="data-table">
        <thead>
            <tr>
                <th>Client</th>
                <th>Véhicule</th>
                <th>Réservation</th>
                <th>Début</th>
                <th>Fin</th>
                <th>Retour</th>
                <th>Kilométrage</th>
                <th>Carburant</th>
                <th>Dommages</th>
                <th>Frais suppl.</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($returns) > 0): ?>
                <?php foreach ($returns as $r): ?>
                <tr>
                    <td><?= e($r['customer_name']) ?></td>
                    <td><?= e($r['vehicle_info']) ?></td>
                    <td>#<?= $r['reservation_id'] ?></td>
                    <td><?= format_date($r['start_date']) ?></td>
                    <td><?= format_date($r['end_date']) ?></td>
                    <td><?= format_date($r['return_date']) ?> <?= e($r['return_time']) ?></td>
                    <td><?= number_format($r['final_mileage'], 0, ',', ' ') ?> km</td>
                    <td><?= e($r['fuel_level']) ?></td>
                    <td><?= e($r['damage'] ?? 'Aucun') ?></td>
                    <td><?= format_currency($r['additional_charges']) ?></td>
                    <td><?= e($r['notes']) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="11">Aucun retour enregistré.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>