<?php
/**
 * Database Connection — Singleton PDO Wrapper
 *
 * Provides a single PDO instance per request using the credentials
 * defined in config.php. All queries should use PDO prepared statements.
 *
 * Usage:
 *   $pdo = Database::getConnection();
 *   $stmt = $pdo->prepare("SELECT ...");
 */

require_once __DIR__ . '/config.php';

class Database
{
    /** @var PDO|null The single PDO connection instance */
    private static ?PDO $instance = null;

    /**
     * Returns the PDO connection instance (creates it on first call).
     *
     * @return PDO
     * @throws Exception If connection fails.
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=%s',
                    DB_HOST,
                    DB_NAME,
                    DB_CHARSET
                );

                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    // Throw exceptions on errors
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    // Return associative arrays by default
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    // Disable emulated prepares to ensure real prepared statements
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                // Log the detailed error (to a file, not to the user)
                error_log('Database connection failed: ' . $e->getMessage());
                // Throw a generic exception so no internal details are exposed
                throw new Exception('Database error: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }

    /**
     * Prevent cloning of the singleton instance.
     */
    private function __clone() { }

    /**
     * Prevent unserialization of the singleton instance.
     */
    public function __wakeup()
    {
        throw new Exception("Cannot unserialize a singleton.");
    }
}