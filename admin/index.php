<?php
/**
 * Admin Index — Entry Point
 *
 * Redirects authenticated users to the dashboard,
 * unauthenticated users to the login page.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// If user is not logged in, redirect to login page with current URL as return
if (!isLoggedIn()) {
    redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// User is logged in: go to dashboard
redirect('dashboard.php');
