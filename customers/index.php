<?php
// customers/index.php
// Customer list with search – with link to rental history

$page_title = 'Clients';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Search filters
$search_name  = $_GET['search_name'] ?? '';
$search_phone = $_GET['search_phone'] ?? '';
$search_cin   = $_GET['search_cin'] ?? '';

$where = [];
$params = [];

if (!empty($search_name)) {
    $where[] = "(first_name LIKE :name1 OR last_name LIKE :name2)";
    $params['name1'] = "%$search_name%";
    $params['name2'] = "%$search_name%";
}
if (!empty($search_phone)) {
    $where[] = "phone LIKE :phone";
    $params['phone'] = "%$search_phone%";
}
if (!empty($search_cin)) {
    $where[] = "cin LIKE :cin";
    $params['cin'] = "%$search_cin%";
}

$sql = "SELECT c.*, COUNT(r.id) AS nb_reservations
        FROM customers c
        LEFT JOIN reservations r ON c.id = r.customer_id";
if (count($where) > 0) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " GROUP BY c.id ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<h1>Gestion des Clients</h1>

<div class="toolbar">
    <form method="get" class="search-form">
        <input type="text" name="search_name" placeholder="Nom..." value="<?= e($search_name) ?>">
        <input type="text" name="search_phone" placeholder="Téléphone..." value="<?= e($search_phone) ?>">
        <input type="text" name="search_cin" placeholder="CIN..." value="<?= e($search_cin) ?>">
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <a href="index.php" class="btn btn-secondary">Réinitialiser</a>
    </form>
    <a href="add.php" class="btn btn-success">+ Ajouter un client</a>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>Nom complet</th>
            <th>CIN</th>
            <th>Téléphone</th>
            <th>Email</th>
            <th>Permis</th>
            <th>Exp. Permis</th>
            <th>Réservations</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($customers) > 0): ?>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td>
                <td><?= e($c['cin']) ?></td>
                <td><?= e($c['phone']) ?></td>
                <td><?= e($c['email']) ?></td>
                <td><?= e($c['license_number']) ?></td>
                <td><?= format_date($c['license_expiry']) ?></td>
                <td><?= (int)$c['nb_reservations'] ?></td>
                <td class="actions">
                    <a href="edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-edit">Modifier</a>
                    <a href="../reservations/index.php?customer_id=<?= $c['id'] ?>" class="btn btn-sm btn-primary">Voir historique</a>
                    <form method="post" action="delete.php" style="display:inline;" onsubmit="return confirm('Supprimer ce client ?');">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                        <button type="submit" class="btn btn-sm btn-delete">Supprimer</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8">Aucun client trouvé.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '../includes/footer.php'; ?>