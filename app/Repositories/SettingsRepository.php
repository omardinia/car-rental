<?php
/**
 * Settings Repository
 *
 * Handles database queries for the 'system_settings' table.
 * Provides a simple key-value store.
 */

namespace App\Repositories;

require_once __DIR__ . '/../../includes/database.php';

use PDO;

class SettingsRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = \Database::getConnection();
    }

    /**
     * Retrieve all settings as an associative array [setting_key => setting_value].
     *
     * @return array
     */
    public function all(): array
    {
        $stmt = $this->pdo->query("SELECT setting_key, setting_value FROM system_settings ORDER BY setting_key");
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Get a single setting value by key.
     *
     * @param string $key
     * @param mixed $default Default value if key not found.
     * @return mixed
     */
    public function get(string $key, $default = null): ?string
    {
        $stmt = $this->pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = :key");
        $stmt->execute(['key' => $key]);
        $value = $stmt->fetchColumn();
        return $value !== false ? $value : $default;
    }

    /**
     * Set (insert or update) a setting value.
     *
     * @param string $key
     * @param string|null $value
     * @return bool True on success.
     */
    public function set(string $key, ?string $value): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO system_settings (setting_key, setting_value)
             VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE setting_value = :value2"
        );
        return $stmt->execute([
            'key'    => $key,
            'value'  => $value,
            'value2' => $value,
        ]);
    }

    /**
     * Delete a setting by key.
     *
     * @param string $key
     * @return bool
     */
    public function delete(string $key): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM system_settings WHERE setting_key = :key");
        $stmt->execute(['key' => $key]);
        return $stmt->rowCount() > 0;
    }
}