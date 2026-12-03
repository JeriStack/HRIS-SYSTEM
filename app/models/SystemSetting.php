<?php

/**
 * System Settings Model
 * Manages persistent administrator-controlled runtime policies (e.g. Email OTP toggle).
 * Employee HRIS & Leave Management System (NEXORA HR)
 */

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use PDO;
use PDOException;
use Throwable;

class SystemSetting
{
    public const KEY_AUTH_OTP_ENABLED = 'auth_otp_enabled';

    private ?PDO $db = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db;
    }

    /**
     * Resolve PDO connection lazily so unit tests without DB can still instantiate cleanly.
     */
    private function getDb(): ?PDO
    {
        if ($this->db !== null) {
            return $this->db;
        }
        if (Database::getInstance()->isConnected()) {
            $this->db = Database::getInstance()->getConnection();
        }
        return $this->db;
    }

    /**
     * Determine whether system-wide Email OTP verification is currently enabled.
     * Fails secure (returns true) if the table is missing or the database cannot be read.
     */
    public function isOtpEnabled(): bool
    {
        $raw = $this->get(self::KEY_AUTH_OTP_ENABLED, '1');
        return !in_array(strtolower(trim($raw)), ['0', 'false', 'off', 'no'], true);
    }

    /**
     * Return full metadata for the Email OTP setting (value, updated_at, updated_by_name).
     *
     * @return array{enabled: bool, updated_at: ?string, updated_by: ?int, updated_by_name: ?string}
     */
    public function getOtpSettingDetails(): array
    {
        $default = [
            'enabled'         => true,
            'updated_at'      => null,
            'updated_by'      => null,
            'updated_by_name' => null,
        ];

        $pdo = $this->getDb();
        if ($pdo === null) {
            return $default;
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT s.setting_value, s.updated_at, s.updated_by, u.username, u.email
                 FROM system_settings s
                 LEFT JOIN users u ON u.id = s.updated_by
                 WHERE s.setting_key = :key
                 LIMIT 1'
            );
            $stmt->execute([':key' => self::KEY_AUTH_OTP_ENABLED]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($row)) {
                return $default;
            }

            $val = strtolower(trim((string)($row['setting_value'] ?? '1')));
            $enabled = !in_array($val, ['0', 'false', 'off', 'no'], true);
            $actor = trim((string)($row['username'] ?? ''));
            if ($actor === '' && !empty($row['email'])) {
                $actor = (string)$row['email'];
            }

            return [
                'enabled'         => $enabled,
                'updated_at'      => isset($row['updated_at']) ? (string)$row['updated_at'] : null,
                'updated_by'      => isset($row['updated_by']) ? (int)$row['updated_by'] : null,
                'updated_by_name' => $actor !== '' ? $actor : null,
            ];
        } catch (Throwable) {
            // Fail secure if table has not yet been migrated
            return $default;
        }
    }

    /**
     * Persist the Email OTP enabled/disabled state.
     */
    public function setOtpEnabled(bool $enabled, ?int $updatedBy = null): bool
    {
        return $this->set(
            self::KEY_AUTH_OTP_ENABLED,
            $enabled ? '1' : '0',
            'Require 6-digit Email OTP verification during sign-in (1 = enabled, 0 = disabled)',
            $updatedBy
        );
    }

    /**
     * Fetch a raw setting value by key, returning $default if absent or unreadable.
     */
    public function get(string $key, string $default = ''): string
    {
        $pdo = $this->getDb();
        if ($pdo === null) {
            return $default;
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT setting_value FROM system_settings WHERE setting_key = :key LIMIT 1'
            );
            $stmt->execute([':key' => $key]);
            $value = $stmt->fetchColumn();
            return $value !== false ? (string)$value : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    /**
     * Upsert a setting key/value pair. Automatically creates `system_settings` if
     * the migration has not yet been applied on an existing deployment.
     */
    public function set(string $key, string $value, ?string $description = null, ?int $updatedBy = null): bool
    {
        $pdo = $this->getDb();
        if ($pdo === null) {
            return false;
        }

        $sql = 'INSERT INTO system_settings (setting_key, setting_value, description, updated_by)
                VALUES (:key, :value, :description, :updated_by)
                ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value),
                    description = COALESCE(VALUES(description), description),
                    updated_by = VALUES(updated_by),
                    updated_at = CURRENT_TIMESTAMP';

        $params = [
            ':key'         => $key,
            ':value'       => $value,
            ':description' => $description,
            ':updated_by'  => $updatedBy,
        ];

        try {
            $stmt = $pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02' && $this->ensureTableExists($pdo)) {
                $stmt = $pdo->prepare($sql);
                return $stmt->execute($params);
            }
            error_log('[SystemSetting::set] Failed to save setting ' . $key . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Ensure the system_settings table exists (fallback for environments where
     * the new migration has not yet been executed manually).
     */
    private function ensureTableExists(PDO $pdo): bool
    {
        try {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `system_settings` (
                    `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
                    `setting_value` VARCHAR(500) NOT NULL,
                    `description` VARCHAR(255) NULL DEFAULT NULL,
                    `updated_by` INT UNSIGNED NULL DEFAULT NULL,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    CONSTRAINT `fk_system_settings_updated_by` FOREIGN KEY (`updated_by`)
                        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            return true;
        } catch (Throwable $e) {
            error_log('[SystemSetting::ensureTableExists] ' . $e->getMessage());
            return false;
        }
    }
}
