<?php
/**
 * Car Rental Management System — Configuration
 *
 * This file defines constants for:
 * - Database connection
 * - Application URLs
 * - Timezone & locale
 * - Currency
 * - Session security
 * - General application settings
 *
 * For production, replace hardcoded values with environment variables
 * (e.g., using getenv() or $_ENV) and never commit secrets to version control.
 */

// ---------------------------------------------------
// Environment detection (local / production)
// ---------------------------------------------------
define('APP_ENV', getenv('APP_ENV') ?: 'development'); // 'development' or 'production'

// ---------------------------------------------------
// Database Configuration
// ---------------------------------------------------
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'car-rental-system');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');          // XAMPP default empty password
define('DB_CHARSET', 'utf8mb4');

// ---------------------------------------------------
// Application URLs
// ---------------------------------------------------
// Base URL of the application (no trailing slash)
define('APP_URL', getenv('APP_URL') ?: 'http://localhost/car-rental');

// If the admin or public folder is directly accessible, you may define separate URLs,
// but the application will construct paths using the base URL.
define('ADMIN_URL', APP_URL . '/admin');
define('PUBLIC_URL', APP_URL . '/public');

// ---------------------------------------------------
// Timezone & Locale
// ---------------------------------------------------
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/New_York');
define('APP_TIMEZONE', date_default_timezone_get());

// ---------------------------------------------------
// Currency & Pricing
// ---------------------------------------------------
define('CURRENCY_CODE', 'USD');
define('CURRENCY_SYMBOL', '$');
define('PRICE_DECIMALS', 2);          // decimal places for display

// ---------------------------------------------------
// Session Configuration
// ---------------------------------------------------
// Session cookie settings (used in bootstrap.php when starting session)
define('SESSION_NAME', 'carrental_session');
define('SESSION_LIFETIME', 1800);     // 30 minutes inactivity (seconds)
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', '');         // empty = current domain
define('SESSION_SECURE', false);      // set to true if using HTTPS
define('SESSION_HTTPONLY', true);
define('SESSION_SAMESITE', 'Lax');    // Strict or Lax

// ---------------------------------------------------
// Security
// ---------------------------------------------------
// CSRF token name (used in forms)
define('CSRF_TOKEN_NAME', 'csrf_token');

// Allowed file upload extensions (for vehicle images)
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Maximum file size for uploads (in bytes) — 5 MB
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);

// ---------------------------------------------------
// Booking & Business Rules
// ---------------------------------------------------
define('BOOKING_PREFIX', 'CR-');
define('DATE_FORMAT', 'Y-m-d');
define('TIME_FORMAT', 'H:i');

// ---------------------------------------------------
// Error Reporting
// ---------------------------------------------------
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// ---------------------------------------------------
// Path Constants (relative to the project root)
// ---------------------------------------------------
define('ROOT_DIR', dirname(__DIR__));          // car-rental/
define('UPLOADS_DIR', ROOT_DIR . '/uploads/');
define('VEHICLE_UPLOADS_DIR', UPLOADS_DIR . 'vehicles/');
define('STORAGE_DIR', ROOT_DIR . '/storage/');
define('PRIVATE_STORAGE', STORAGE_DIR . 'private/');
define('CUSTOMER_DOCUMENTS_DIR', PRIVATE_STORAGE . 'customer-files/');
define('LOGS_DIR', STORAGE_DIR . 'logs/');
define('CACHE_DIR', STORAGE_DIR . 'cache/');

// Ensure essential directories exist (for development, they should be created manually)
// In a real app you might create them on first run.