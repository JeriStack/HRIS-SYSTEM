-- =============================================================================
-- Migration: Create System Settings Table (Admin Runtime Policy Controls)
-- Purpose:
--   Stores administrator-managed runtime configuration flags (starting with
--   system-wide Email OTP verification toggle: `auth_otp_enabled`).
-- Idempotent & MySQL 8.0 / 8.4 (ANSI_QUOTES + sql_require_primary_key) safe.
-- Date: 2026-12-03
-- =============================================================================

CREATE TABLE IF NOT EXISTS `system_settings` (
    `setting_key` VARCHAR(100) NOT NULL PRIMARY KEY,
    `setting_value` VARCHAR(500) NOT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `updated_by` INT UNSIGNED NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_system_settings_updated_by` FOREIGN KEY (`updated_by`)
        REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`, `description`)
VALUES (
    'auth_otp_enabled',
    '1',
    'Require 6-digit Email OTP verification during sign-in (1 = enabled, 0 = disabled)'
);
