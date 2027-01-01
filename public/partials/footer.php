    </main>
    <footer class="main-footer">
        <div class="footer-inner">
            <div class="footer-logo">
                <?php $logo = setting('site_logo', ''); if ($logo): ?>
                    <img src="<?php echo APP_URL . '/' . ltrim($logo, '/'); ?>" alt="Logo" style="height:30px; width:auto;">
                <?php else: ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
                    <?php echo e(setting('company_name', 'Car Rental Co.')); ?>
                <?php endif; ?>
            </div>
            <nav class="footer-nav">
                <a href="<?php echo APP_URL; ?>/public/index.php">Home</a>
                <a href="<?php echo APP_URL; ?>/public/vehicles.php">Vehicles</a>
                <a href="<?php echo APP_URL; ?>/public/contact.php">Contact</a>
                <a href="<?php echo APP_URL; ?>/public/privacy-policy.php">Privacy Policy</a>
                <a href="<?php echo APP_URL; ?>/public/terms.php">Terms & Conditions</a>
                <a href="<?php echo APP_URL; ?>/public/rental-policy.php">Rental Policy</a>
                <a href="<?php echo APP_URL; ?>/public/cancellation-policy.php">Cancellation Policy</a>
            </nav>
            <div class="footer-copy">
                &copy; <?php echo date('Y'); ?> <?php echo e(setting('company_name', 'Car Rental Co.')); ?>
            </div>
        </div>
    </footer>
</body>
</html>