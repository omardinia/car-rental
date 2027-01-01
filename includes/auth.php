<?php
/**
 * Authentication System
 *
 * Provides session-based login, logout, current user retrieval,
 * session timeout, and forced authentication checks.
 *
 * Requirements:
 * - Session must be active (usually started by bootstrap.php).
 * - config.php must be loaded (constants SESSION_LIFETIME etc.).
 * - database.php must be loaded (for user queries).
 */

// Ensure dependencies are loaded (if not already)
if (!class_exists('Database')) {
    require_once __DIR__ . '/database.php';
}
if (!function_exists('redirect')) {
    require_once __DIR__ . '/functions.php';
}

/**
 * Attempt to log in with username or email and password.
 * On success, regenerates session ID and stores user data.
 *
 * @param string $usernameOrEmail
 * @param string $password
 * @return bool True on success.
 */
function login(string $usernameOrEmail, string $password): bool
{
    // Prevent session fixation: regenerate ID on login
    session_regenerate_id(true);

    // Retrieve user by username or email
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        "SELECT id, username, email, password_hash, role_id, status
         FROM users
         WHERE (username = :login OR email = :login2)
         LIMIT 1"
    );
    $stmt->execute(['login' => $usernameOrEmail, 'login2' => $usernameOrEmail]);
    $user = $stmt->fetch();

    if (!$user) {
        return false;
    }

    // Check account status
    if ($user['status'] !== 'active') {
        return false;
    }

    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    // Store essential user data in session (avoid storing whole DB row)
    $_SESSION['user'] = [
        'id'       => (int)$user['id'],
        'username' => $user['username'],
        'email'    => $user['email'],
        'role_id'  => (int)$user['role_id'],
    ];

    // Set login time for timeout tracking
    $_SESSION['login_time'] = time();

    // Update last login timestamp in database
    $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id");
    $updateStmt->execute(['id' => $user['id']]);

    return true;
}

/**
 * Log out the current user and destroy the session.
 */
function logout(): void
{
    // Unset all session data
    $_SESSION = [];

    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // Destroy the session
    session_destroy();
}

/**
 * Return the currently authenticated user's data, or null if not logged in.
 * Also performs a session timeout check.
 *
 * @return array|null User array with keys: id, username, email, role_id
 */
function currentUser(): ?array
{
    if (!isset($_SESSION['user'])) {
        return null;
    }

    // Check session timeout
    checkSessionTimeout();

    return $_SESSION['user'];
}

/**
 * Check if a user is currently logged in.
 *
 * @return bool
 */
function isLoggedIn(): bool
{
    return currentUser() !== null;
}

/**
 * Enforce authentication. If the user is not logged in, redirect to login page
 * with a return URL parameter.
 *
 * @param string $loginUrl The login page URL (default 'admin/login.php').
 */
function requireLogin(string $loginUrl = 'admin/login.php'): void
{
    if (!isLoggedIn()) {
        // Preserve the intended URL for post-login redirect
        $currentUrl = $_SERVER['REQUEST_URI'] ?? '/';
        redirect($loginUrl . '?redirect=' . urlencode($currentUrl));
    }
}

/**
 * Internal helper: check session timeout (inactivity).
 * If the session has expired, logs the user out and redirects to login.
 */
function checkSessionTimeout(): void
{
    $timeout = defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 1800;

    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout) {
        logout();
        // Redirect to login with timeout message
        redirect('admin/login.php?timeout=1');
    }

    // Update last activity time
    $_SESSION['login_time'] = time();
}