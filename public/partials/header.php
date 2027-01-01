<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ($pageTitle ?? 'Home') . ' - ' . setting('company_name', 'Car Rental Co.'); ?></title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/public/css/style.css">
    <script src="<?php echo APP_URL; ?>/public/js/theme-switcher.js" defer></script>
    <script src="<?php echo APP_URL; ?>/public/js/datepicker.js" defer></script>
</head>
<body>
    <header class="main-header">
        <a href="<?php echo APP_URL; ?>/public/" class="logo">
            <?php $logo = setting('site_logo', ''); if ($logo): ?>
                <img src="<?php echo APP_URL . '/' . ltrim($logo, '/'); ?>" alt="Logo" style="height:40px; width:auto;">
            <?php else: ?>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 16H9m10 0h3v-3.15a1 1 0 0 0-.84-.99L16 11l-2.7-3.6a1 1 0 0 0-.8-.4H5.24a2 2 0 0 0-1.8 1.1l-.8 1.63A6 6 0 0 0 2 12.42V16h2"/><circle cx="6.5" cy="16.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/></svg>
                <?php echo e(setting('company_name', 'Car Rental Co.')); ?>
            <?php endif; ?>
        </a>
        <nav>
            <a href="<?php echo APP_URL; ?>/public/index.php">Home</a>
            <a href="<?php echo APP_URL; ?>/public/vehicles.php">Vehicles</a>
            <a href="<?php echo APP_URL; ?>/public/contact.php">Contact</a>
            <a href="<?php echo APP_URL; ?>/admin/">Admin</a>
            <button id="theme-toggle" class="theme-toggle" aria-label="Toggle dark mode">
                <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
        </nav>
    </header>
    <main>