<?php
$pageTitle = 'Rental Policy';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/header.php';
?>

<section class="section">
    <h2>Rental Policy</h2>
    <div class="card" style="padding:2rem; margin-top:1rem;">
        <?php echo nl2br(e(setting('rental_policy', 'Your rental policy content goes here.'))); ?>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>