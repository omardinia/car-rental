<?php
// reservations/index.php
// List all reservations with search and filters – incl. filter by customer_id

$page_title = 'Réservations';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Filter parameters
$search_vehicle = $_GET['search_vehicle'] ?? '';
$status_filter  = $_GET['status'] ?? '';
$date_from      = $_GET['date_from'] ?? '';
$date_to        = $_GET['date_to'] ?? '';
$customer_id    = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

$where = [];
$params = [];

if (!empty($search_vehicle)) {
    $where[] = "(ca.brand LIKE :v1 OR ca.model LIKE :v2 OR ca.registration LIKE :v3)";
    $params['v1'] = "%$search_vehicle%";
    $params['v2'] = "%$search_vehicle%";
    $params['v3'] = "%$search_vehicle%";
}

if (!empty($status_filter)) {
    $where[] = "r.status = :status";
    $params['status'] = $status_filter;
}

if (!empty($date_from)) {
    $where[] = "r.start_date >= :date_from";
    $params['date_from'] = $date_from;
}

if (!empty($date_to)) {
    $where[] = "r.start_date <= :date_to";
    $params['date_to'] = $date_to;
}

if ($customer_id > 0) {
    $where[] = "r.customer_id = :customer_id";
    $params['customer_id'] = $customer_id;
}

$sql = "SELECT r.*, 
               CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
               CONCAT(ca.brand, ' ', ca.model) AS car_name,
               ca.registration,
               DATEDIFF(r.end_date, r.start_date) AS days
        FROM reservations r
        JOIN customers c ON r.customer_id = c.id
        JOIN cars ca ON r.car_id = ca.id";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY r.start_date DESC, r.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Gestion des Réservations</h1>

<div class="toolbar">
    <form method="get" class="search-form">
        <input type="text" name="search_vehicle" placeholder="Véhicule (marque, modèle, immat.)" value="<?= e($search_vehicle) ?>">
        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="En attente" <?= $status_filter === 'En attente' ? 'selected' : '' ?>>En attente</option>
            <option value="Confirmée" <?= $status_filter === 'Confirmée' ? 'selected' : '' ?>>Confirmée</option>
            <option value="En cours" <?= $status_filter === 'En cours' ? 'selected' : '' ?>>En cours</option>
            <option value="Terminée" <?= $status_filter === 'Terminée' ? 'selected' : '' ?>>Terminée</option>
            <option value="Annulée" <?= $status_filter === 'Annulée' ? 'selected' : '' ?>>Annulée</option>
        </select>
        <input type="date" name="date_from" placeholder="Du" value="<?= e($date_from) ?>">
        <input type="date" name="date_to" placeholder="Au" value="<?= e($date_to) ?>">
        <!-- keep customer_id if present in the filter form so it persists -->
        <?php if ($customer_id > 0): ?>
            <input type="hidden" name="customer_id" value="<?= $customer_id ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <a href="index.php" class="btn btn-secondary">Réinitialiser</a>
    </form>
    <a href="add.php" class="btn btn-success">+ Nouvelle réservation</a>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>Client</th>
            <th>Véhicule</th>
            <th>Début</th>
            <th>Fin</th>
            <th>Jours</th>
            <th>Prix/jour</th>
            <th>Total</th>
            <th>Statut</th>
            <th>Paiement</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($reservations) > 0): ?>
            <?php foreach ($reservations as $r): ?>
            <tr>
                <td><?= e($r['customer_name']) ?></td>
                <td><?= e($r['car_name']) ?> (<?= e($r['registration']) ?>)</td>
                <td><?= format_date($r['start_date']) ?></td>
                <td><?= format_date($r['end_date']) ?></td>
                <td><?= (int)$r['days'] ?></td>
                <td><?= format_currency($r['price_per_day']) ?></td>
                <td><?= format_currency($r['total_price']) ?></td>
                <td><span class="badge badge-<?= str_replace(' ', '-', e($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                <td><span class="badge badge-payment-<?= str_replace(' ', '-', e($r['payment_status'])) ?>"><?= e($r['payment_status']) ?></span></td>
                <td class="actions">
                    <a href="edit.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-edit">Modifier</a>
                    <form method="post" action="delete.php" style="display:inline;" onsubmit="return confirm('Supprimer cette réservation ?');">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                        <button type="submit" class="btn btn-sm btn-delete">Supprimer</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="10">Aucune réservation trouvée.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>