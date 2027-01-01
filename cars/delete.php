<?php
// cars/delete.php
// Delete a vehicle – avec gestion des contraintes d'intégrité et CSRF

require_once '../config/database.php';
require_once '../includes/auth.php';
require_login();

// CSRF protection
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('Jeton de sécurité invalide ou expiré. Veuillez réessayer.', 'error');
    redirect('index.php');
}

// Validation de l'ID
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    set_flash('Véhicule introuvable.', 'error');
    redirect('index.php');
}

// Vérification de l'existence du véhicule
$stmt = $pdo->prepare("SELECT id FROM cars WHERE id = :id");
$stmt->execute(['id' => $id]);
if (!$stmt->fetch()) {
    set_flash('Véhicule introuvable.', 'error');
    redirect('index.php');
}

// Tentative de suppression avec gestion des contraintes de clé étrangère
try {
    $stmt = $pdo->prepare("DELETE FROM cars WHERE id = :id");
    $stmt->execute(['id' => $id]);
    set_flash('Véhicule supprimé avec succès.', 'success');
} catch (PDOException $e) {
    // Erreur 23000 = violation de contrainte d'intégrité (par ex. clé étrangère)
    if ($e->getCode() == 23000) {
        set_flash('Ce véhicule ne peut pas être supprimé car il est lié à des réservations.', 'error');
    } else {
        // Autres erreurs inattendues
        set_flash('Erreur lors de la suppression du véhicule.', 'error');
    }
}

redirect('index.php');