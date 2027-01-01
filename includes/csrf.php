<?php
/**
 * CSRF Protection
 *
 * Generates a unique token per session and provides functions to embed it
 * in forms and validate it on submission.
 *
 * Usage in a form:
 *   <?php echo csrfField(); ?>
 *
 * Validation on form processing:
 *   if (!csrfValidate(post(CSRF_TOKEN_NAME))) {
 *       die('CSRF validation failed');
 *   }
 *
 * Token name is defined in config.php as CSRF_TOKEN_NAME, defaults to 'csrf_token'.
 */

// Ensure the token name constant exists (fallback for safety)
if (!defined('CSRF_TOKEN_NAME')) {
    define('CSRF_TOKEN_NAME', 'csrf_token');
}

/**
 * Generate a CSRF token and store it in the session.
 * Returns the token. If a token already exists, it is returned (unless forced regeneration).
 *
 * @param bool $regenerate Force a new token (e.g., after login).
 * @return string The CSRF token.
 */
function csrfGenerate(bool $regenerate = false): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        // Session not started – cannot protect.
        return '';
    }

    if ($regenerate || empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }

    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Return an HTML hidden input field with the CSRF token.
 *
 * @return string HTML markup.
 */
function csrfField(): string
{
    $token = csrfGenerate();
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e($token) . '">';
}

/**
 * Validate a submitted CSRF token against the session token.
 * After validation, the token is NOT consumed (stays valid for the session),
 * unless you call csrfGenerate(true) to refresh it.
 *
 * @param string|null $submittedToken The token from the form.
 * @return bool True if valid.
 */
function csrfValidate(?string $submittedToken): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }

    $storedToken = $_SESSION[CSRF_TOKEN_NAME] ?? null;

    if (empty($storedToken) || empty($submittedToken)) {
        return false;
    }

    return hash_equals($storedToken, $submittedToken);
}

/**
 * Check CSRF for the current request (typically called at the top of POST handlers).
 * If invalid, it stops execution with a generic error.
 *
 * @param string|null $tokenField The name of the token field (default CSRF_TOKEN_NAME).
 */
function csrfCheck(?string $tokenField = null): void
{
    $tokenField = $tokenField ?: CSRF_TOKEN_NAME;
    $token = post($tokenField);

    if (!csrfValidate($token)) {
        // Log potential attack
        error_log('CSRF validation failed for user ID: ' . ($_SESSION['user']['id'] ?? 'guest'));
        // Do not reveal details
        http_response_code(403);
        die('Invalid or missing security token. Please go back and try again.');
    }
}