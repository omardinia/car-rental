<?php
// index.php
// Root router: redirect based on authentication status

require_once 'config/database.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard/index.php');
} else {
    redirect('login.php');
}