<?php
/**
 * Admin Logout
 *
 * Terminates the current session and redirects to the login page.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

logout();

// After logout, redirect to the login page with an optional success message.
redirect('login.php?logged_out=1');