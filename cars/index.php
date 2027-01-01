<?php
// cars/index.php
// Vehicle list with search and filter – delete buttons now use POST with CSRF

$page_title = 'Véhicules';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Search and filter parameters
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(brand LIKE :search1 OR model LIKE :search2 OR registration LIKE :search3)";
    $params['search1'] = "%$search%";
    $params['search2'] = "%$search%";
    $params['search3'] = "%$search%";
}

if (!empty($status_filter)) {
    $where[] = "status = :status";
    $params['status'] = $status_filter;
}

$sql = "SELECT * FROM cars";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cars = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Gestion des Véhicules</h1>

<!-- Search and Filter Form -->
<div class="toolbar">
    <form method="get" class="search-form">
        <input type="text" name="search" placeholder="Rechercher marque, modèle, immatriculation..." value="<?= e($search) ?>">
        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="Disponible" <?= $status_filter === 'Disponible' ? 'selected' : '' ?>>Disponible</option>
            <option value="Louée" <?= $status_filter === 'Louée' ? 'selected' : '' ?>>Louée</option>
            <option value="Maintenance" <?= $status_filter === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
        </select>
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <a href="index.php" class="btn btn-secondary">Réinitialiser</a>
    </form>
    <a href="add.php" class="btn btn-success">+ Ajouter un véhicule</a>
</div>

<!-- Vehicles Table -->
<table class="data-table">
    <thead>
        <tr>
            <th>Marque</th>
            <th>Modèle</th>
            <th>Immatriculation</th>
            <th>Année</th>
            <th>Kilométrage</th>
            <th>Prix/jour</th>
            <th>Statut</th>
            <th>Assurance</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($cars) > 0): ?>
            <?php foreach ($cars as $car): ?>
            <tr>
                <td><?= e($car['brand']) ?></td>
                <td><?= e($car['model']) ?></td>
                <td><?= e($car['registration']) ?></td>
                <td><?= e($car['year']) ?></td>
                <td><?= number_format($car['mileage'], 0, ',', ' ') ?> km</td>
                <td><?= format_currency($car['price_per_day']) ?></td>
                <td><span class="badge badge-<?= str_replace(' ', '-', $car['status']) ?>"><?= e($car['status']) ?></span></td>
                <td><?= format_date($car['insurance_expiry']) ?></td>
                <td class="actions">
                    <a href="edit.php?id=<?= $car['id'] ?>" class="btn btn-sm btn-edit">Modifier</a>
                    <form method="post" action="delete.php" style="display:inline;" onsubmit="return confirm('Supprimer ce véhicule ?');">
                        <input type="hidden" name="id" value="<?= $car['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                        <button type="submit" class="btn btn-sm btn-delete">Supprimer</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="9">Aucun véhicule trouvé.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>