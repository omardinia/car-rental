<?php
/**
 * Permissions System
 *
 * Provides authorisation checks based on the current user's role
 * and the permissions assigned via the role_permissions table.
 *
 * Usage:
 *   if (userHasPermission('bookings.create')) { ... }
 *   requirePermission('settings.manage');
 */

// Ensure dependencies are available
if (!class_exists('Database')) {
    require_once __DIR__ . '/database.php';
}
if (!function_exists('currentUser')) {
    require_once __DIR__ . '/auth.php';
}

/**
 * Get all permission slugs assigned to the current user's role.
 * Result is cached in a static variable for the duration of the request.
 *
 * @return array List of permission slug strings.
 */
function getUserPermissions(): array
{
    static $permissions = null;

    if ($permissions !== null) {
        return $permissions;
    }

    $user = currentUser();
    if (!$user) {
        $permissions = [];
        return $permissions;
    }

    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        "SELECT p.slug
         FROM role_permissions rp
         JOIN permissions p ON rp.permission_id = p.id
         WHERE rp.role_id = :role_id"
    );
    $stmt->execute(['role_id' => $user['role_id']]);
    $permissions = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return $permissions;
}

/**
 * Check if the current user has a specific permission.
 *
 * @param string $slug The permission slug (e.g., 'bookings.create').
 * @return bool
 */
function userHasPermission(string $slug): bool
{
    return in_array($slug, getUserPermissions(), true);
}

/**
 * Enforce a permission. If the user lacks it, the script is halted with a 403 error.
 *
 * @param string $slug
 */
function requirePermission(string $slug): void
{
    if (!userHasPermission($slug)) {
        http_response_code(403);
        die('Access denied. You do not have the required permission.');
    }
}

/**
 * Check if the user has any of the given permissions (OR logic).
 *
 * @param string[] $slugs
 * @return bool
 */
function userHasAnyPermission(array $slugs): bool
{
    $userPerms = getUserPermissions();
    foreach ($slugs as $slug) {
        if (in_array($slug, $userPerms, true)) {
            return true;
        }
    }
    return false;
}

/**
 * Check if the user has all of the given permissions (AND logic).
 *
 * @param string[] $slugs
 * @return bool
 */
function userHasAllPermissions(array $slugs): bool
{
    $userPerms = getUserPermissions();
    foreach ($slugs as $slug) {
        if (!in_array($slug, $userPerms, true)) {
            return false;
        }
    }
    return true;
}