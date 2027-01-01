<?php
// reservations/delete.php
// Safely delete or cancel a reservation – avec CSRF

require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// CSRF protection
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
    redirect('index.php');
}

// Validate ID
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    set_flash('Réservation introuvable.', 'error');
    redirect('index.php');
}

// Fetch the reservation
$stmt = $pdo->prepare("SELECT * FROM reservations WHERE id = :id");
$stmt->execute(['id' => $id]);
$reservation = $stmt->fetch();

if (!$reservation) {
    set_flash('Réservation introuvable.', 'error');
    redirect('index.php');
}

$car_id = $reservation['car_id'];
$current_status = $reservation['status'];

// Try to hard-delete the reservation first
$hard_deleted = false;
try {
    $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = :id");
    $stmt->execute(['id' => $id]);
    $hard_deleted = true;
    set_flash('Réservation supprimée avec succès.', 'success');
} catch (PDOException $e) {
    // Integrity constraint violation (payments or returns exist)
    if ($e->getCode() == 23000) {
        // Cancel the reservation instead
        $stmt = $pdo->prepare("UPDATE reservations SET status = 'Annulée' WHERE id = :id");
        $stmt->execute(['id' => $id]);
        set_flash('Réservation annulée (des paiements ou retours sont associés).', 'success');
    } else {
        set_flash('Erreur lors de la suppression.', 'error');
        redirect('index.php');
    }
}

// Update vehicle status if the reservation was active (Confirmée or En cours)
if (in_array($current_status, ['Confirmée', 'En cours'])) {
    // Check if the car has any other active reservation
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE car_id = :cid AND id != :id AND status IN ('Confirmée','En cours')");
    $stmt->execute(['cid' => $car_id, 'id' => $id]);
    if ($stmt->fetchColumn() == 0) {
        // No other active reservations, set car back to Disponible
        $pdo->prepare("UPDATE cars SET status = 'Disponible' WHERE id = :id AND status != 'Maintenance'")
            ->execute(['id' => $car_id]);
    }
}

redirect('index.php');