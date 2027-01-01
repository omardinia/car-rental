<?php
/**
 * General-Purpose Helper Functions
 */

// ----------------------------------------------------------------
// 1. Output Escaping
// ----------------------------------------------------------------
function e(?string $value, bool $doubleEncode = true): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8', $doubleEncode);
}

// ----------------------------------------------------------------
// 2. Redirect Helper
// ----------------------------------------------------------------
function redirect(string $url, int $statusCode = 302): void
{
    header('Location: ' . $url, true, $statusCode);
    exit;
}

// ----------------------------------------------------------------
// 3. Flash Messages (session-based)
// ----------------------------------------------------------------
function setFlash(string $key, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['flash'][$key] = $message;
    }
}

function getFlash(string $key): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function displayFlash(string $key, string $cssClass = 'alert'): void
{
    $message = getFlash($key);
    if ($message) {
        printf('<div class="%s">%s</div>', e($cssClass), e($message));
    }
}

// ----------------------------------------------------------------
// 4. Request Helpers
// ----------------------------------------------------------------
function getRequestMethod(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function isPost(): bool
{
    return getRequestMethod() === 'POST';
}

function getParam(string $key, $default = null, string $source = 'POST')
{
    $source = strtoupper($source);
    if ($source === 'GET') {
        return $_GET[$key] ?? $default;
    } elseif ($source === 'REQUEST') {
        return $_REQUEST[$key] ?? $default;
    } else {
        return $_POST[$key] ?? $default;
    }
}

function post(string $key, $default = null)
{
    return getParam($key, $default, 'POST');
}

function get(string $key, $default = null)
{
    return getParam($key, $default, 'GET');
}

// ----------------------------------------------------------------
// 5. Input / Form Helpers
// ----------------------------------------------------------------
function old(string $key, string $default = ''): string
{
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['old'][$key])) {
        $value = $_SESSION['old'][$key];
        unset($_SESSION['old'][$key]);
        return e($value);
    }
    return e($default);
}

function flashOldInput(): void
{
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_POST)) {
        $_SESSION['old'] = $_POST;
    }
}

// ----------------------------------------------------------------
// 6. Date Helpers
// ----------------------------------------------------------------
function formatDate($date, ?string $format = null): string
{
    if ($format === null) {
        $format = defined('DATE_FORMAT') ? DATE_FORMAT : 'Y-m-d';
    }
    if ($date instanceof DateTime) {
        return $date->format($format);
    }
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (\Exception $e) {
        return (string)$date;
    }
}

function rentalDays(string $pickupDate, string $returnDate): int
{
    $pickup = new DateTime($pickupDate);
    $return = new DateTime($returnDate);
    return (int) $pickup->diff($return)->days;
}

// ----------------------------------------------------------------
// 7. Sanitization Helpers
// ----------------------------------------------------------------
function sanitizeFilename(string $filename): string
{
    $filename = basename($filename);
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    $filename = preg_replace('/_+/', '_', $filename);
    return $filename;
}

// ----------------------------------------------------------------
// 8. System Settings Helper
// ----------------------------------------------------------------
if (!function_exists('setting')) {
    /**
     * Retrieve a system setting by key.
     * Loads all settings once and caches them for the request.
     *
     * @param string $key     The setting key (e.g. 'company_name')
     * @param string $default Fallback value if the setting doesn't exist
     * @return string
     */
    function setting(string $key, string $default = ''): string
    {
        static $settings = null;
        if ($settings === null) {
            require_once __DIR__ . '/../app/Repositories/SettingsRepository.php';
            $repo = new \App\Repositories\SettingsRepository();
            $settings = $repo->all();
        }
        return $settings[$key] ?? $default;
    }
}