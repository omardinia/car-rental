<?php
/**
 * Bootstrap — Application Initialisation
 *
 * Loads configuration, establishes database connection, and starts
 * a secure session. Include this file at the top of every script
 * that requires database access or session handling.
 *
 * Usage:
 *   require_once __DIR__ . '/includes/bootstrap.php';
 */

// ----------------------------------------------------------------
// 1. Load configuration constants
// ----------------------------------------------------------------
require_once __DIR__ . '/config.php';

// ----------------------------------------------------------------
// 2. Load database singleton (creates connection if needed)
// ----------------------------------------------------------------
require_once __DIR__ . '/database.php';

// ----------------------------------------------------------------
// 3. Configure and start the session
// ----------------------------------------------------------------
// Set cookie parameters *before* starting the session
session_name(SESSION_NAME);

session_set_cookie_params([
    'lifetime' => SESSION_LIFETIME,
    'path'     => SESSION_PATH,
    'domain'   => SESSION_DOMAIN,
    'secure'   => SESSION_SECURE,
    'httponly' => SESSION_HTTPONLY,
    'samesite' => SESSION_SAMESITE,
]);

session_start();

// Regenerate session ID periodically to prevent fixation
if (!isset($_SESSION['_created'])) {
    $_SESSION['_created'] = time();
} elseif (time() - $_SESSION['_created'] > 300) {
    // Regenerate every 5 minutes
    session_regenerate_id(true);
    $_SESSION['_created'] = time();
}

// ----------------------------------------------------------------
// 4. Optional: initialize CSRF token if needed globally?
//    (CSRF token generation will be handled by csrf.php later)
// ----------------------------------------------------------------