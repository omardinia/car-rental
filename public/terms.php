<?php
$pageTitle = 'Terms & Conditions';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/partials/header.php';
?>

<section class="section">
    <h2>Terms & Conditions</h2>
    <div class="card" style="padding:2rem; margin-top:1rem;">
        <?php echo nl2br(e(setting('terms_conditions', 'Your terms and conditions content goes here.'))); ?>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>