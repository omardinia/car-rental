<?php
// dashboard/index.php
// Dashboard with real-time statistics – premium layout

$page_title = 'Tableau de bord';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// Fetch statistics
$stats = [];

// Total vehicles
$stmt = $pdo->query("SELECT COUNT(*) FROM cars");
$stats['total_vehicles'] = $stmt->fetchColumn();

// Available vehicles
$stmt = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'Disponible'");
$stats['available'] = $stmt->fetchColumn();

// Rented vehicles
$stmt = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'Louée'");
$stats['rented'] = $stmt->fetchColumn();

// Maintenance vehicles
$stmt = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'Maintenance'");
$stats['maintenance'] = $stmt->fetchColumn();

// Total customers
$stmt = $pdo->query("SELECT COUNT(*) FROM customers");
$stats['total_customers'] = $stmt->fetchColumn();

// Active reservations
$stmt = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status IN ('En attente', 'Confirmée', 'En cours')");
$stats['active_reservations'] = $stmt->fetchColumn();

// Monthly revenue (sum of payments this month)
$stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())");
$stats['monthly_revenue'] = $stmt->fetchColumn();

// Recent reservations (last 5)
$recent = $pdo->query("
    SELECT r.id, c.first_name, c.last_name, ca.brand, ca.model, r.start_date, r.end_date, r.total_price, r.status
    FROM reservations r
    JOIN customers c ON r.customer_id = c.id
    JOIN cars ca ON r.car_id = ca.id
    ORDER BY r.id DESC
    LIMIT 5
")->fetchAll();

// Upcoming reservations
$upcoming = $pdo->prepare("
    SELECT r.id, c.first_name, c.last_name, ca.brand, ca.model, r.start_date, r.end_date, r.status
    FROM reservations r
    JOIN customers c ON r.customer_id = c.id
    JOIN cars ca ON r.car_id = ca.id
    WHERE r.start_date >= CURDATE()
      AND r.status NOT IN ('Annulée', 'Terminée')
    ORDER BY r.start_date ASC
    LIMIT 5
");
$upcoming->execute();
$upcoming = $upcoming->fetchAll();

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="main-body">
    <h1 style="font-size:22px; font-weight:700; color:var(--text); margin-bottom:6px;">Tableau de bord</h1>
    <p style="font-size:13px; color:var(--text-light); margin-bottom:22px;">Vue d'ensemble de l'activité de l'agence</p>

    <!-- Statistics Grid – 4 + 3 -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">V</div>
            <div class="stat-content">
                <h3>Véhicules</h3>
                <p class="stat-number"><?= $stats['total_vehicles'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">D</div>
            <div class="stat-content">
                <h3>Disponibles</h3>
                <p class="stat-number"><?= $stats['available'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">L</div>
            <div class="stat-content">
                <h3>Loués</h3>
                <p class="stat-number"><?= $stats['rented'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">M</div>
            <div class="stat-content">
                <h3>Maintenance</h3>
                <p class="stat-number"><?= $stats['maintenance'] ?></p>
            </div>
        </div>
    </div>

    <div class="stats-grid stats-grid-3">
        <div class="stat-card">
            <div class="stat-icon">C</div>
            <div class="stat-content">
                <h3>Clients</h3>
                <p class="stat-number"><?= $stats['total_customers'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">R</div>
            <div class="stat-content">
                <h3>Réservations actives</h3>
                <p class="stat-number"><?= $stats['active_reservations'] ?></p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">DH</div>
            <div class="stat-content">
                <h3>Encaissements du mois</h3>
                <p class="stat-number"><?= format_currency($stats['monthly_revenue']) ?></p>
            </div>
        </div>
    </div>

    <!-- Two-column row -->
    <div class="dashboard-row">
        <div class="card">
            <h2>Réservations récentes</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Véhicule</th>
                        <th>Début</th>
                        <th>Fin</th>
                        <th>Statut</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent) > 0): ?>
                        <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
                            <td><?= e($r['brand'] . ' ' . $r['model']) ?></td>
                            <td><?= format_date($r['start_date']) ?></td>
                            <td><?= format_date($r['end_date']) ?></td>
                            <td><span class="badge badge-<?= str_replace(' ', '-', e($r['status'])) ?>"><?= e($r['status']) ?></span></td>
                            <td><?= format_currency($r['total_price']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6">Aucune réservation récente.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Réservations à venir</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Véhicule</th>
                        <th>Début</th>
                        <th>Fin</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($upcoming) > 0): ?>
                        <?php foreach ($upcoming as $u): ?>
                        <tr>
                            <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
                            <td><?= e($u['brand'] . ' ' . $u['model']) ?></td>
                            <td><?= format_date($u['start_date']) ?></td>
                            <td><?= format_date($u['end_date']) ?></td>
                            <td><span class="badge badge-<?= str_replace(' ', '-', e($u['status'])) ?>"><?= e($u['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5">Aucune réservation à venir.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';