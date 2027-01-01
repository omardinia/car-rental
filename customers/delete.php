<?php
// customers/delete.php
// Delete a customer (if no associated reservations) – avec CSRF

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
    set_flash('Client introuvable.', 'error');
    redirect('index.php');
}

// Check if customer exists
$stmt = $pdo->prepare("SELECT id FROM customers WHERE id = :id");
$stmt->execute(['id' => $id]);
if (!$stmt->fetch()) {
    set_flash('Client introuvable.', 'error');
    redirect('index.php');
}

// Attempt deletion – foreign key ON DELETE RESTRICT will block if reservations exist
try {
    $stmt = $pdo->prepare("DELETE FROM customers WHERE id = :id");
    $stmt->execute(['id' => $id]);
    set_flash('Client supprimé avec succès.', 'success');
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        set_flash('Impossible de supprimer ce client : des réservations lui sont associées.', 'error');
    } else {
        set_flash('Erreur lors de la suppression.', 'error');
    }
}

redirect('index.php');