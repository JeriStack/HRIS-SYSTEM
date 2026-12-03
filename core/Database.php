<?php
/**
 * Core Database Manager (PDO Singleton)
 * Employee HRIS & Leave Management System
 */

namespace Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?Database $instance = null;
    private ?PDO $connection = null;
    private bool $connected = false;
    private ?string $lastError = null;

    /**
     * Private constructor to enforce Singleton pattern.
     */
    private function __construct()
    {
        $this->connect();
    }

    /**
     * Prevent cloning of the singleton instance.
     */
    private function __clone() {}

    /**
     * Prevent unserialization of the singleton instance.
     */
    public function __wakeup()
    {
        throw new RuntimeException("Cannot unserialize singleton instance of Database.");
    }

    /**
     * Get the globally shared Database instance.
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Establish the PDO connection using configuration parameters.
     */
    private function connect(): void
    {
        $config = require __DIR__ . '/../config/database.php';

        $driver   = getenv('DB_DRIVER')   ?: ($config['driver'] ?? 'mysql');
        $host     = getenv('DB_HOST')     ?: ($config['host'] ?? '127.0.0.1');
        $port     = getenv('DB_PORT')     ?: ($config['port'] ?? 3306);
        $database = getenv('DB_DATABASE') ?: ($config['database'] ?? 'hris_db');
        $username = getenv('DB_USERNAME') ?: ($config['username'] ?? 'root');
        $password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : ($config['password'] ?? '');
        $charset  = $config['charset'] ?? 'utf8mb4';

        $options = $config['options'] ?? [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => (int)(getenv('DB_CONNECT_TIMEOUT') ?: 5),
        ];

        $persistentRaw = strtolower(trim((string)(getenv('DB_PERSISTENT') ?: ($_ENV['DB_PERSISTENT'] ?? ''))));
        if (in_array($persistentRaw, ['1', 'true', 'yes', 'on'], true) && PHP_SAPI !== 'cli') {
            $options[PDO::ATTR_PERSISTENT] = true;
        }

        self::applyMysqlSslOptions($driver, $options);

        $dsn = "{$driver}:host={$host};port={$port};dbname={$database};charset={$charset}";

        try {
            $this->connection = new PDO($dsn, $username, $password, $options);
            $this->connected = true;
            $this->lastError = null;
        } catch (PDOException $e) {
            $this->connection = null;
            $this->connected = false;
            $this->lastError = $e->getMessage();

            // Log detailed error internally without exposing credentials to end users
            $appEnv = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'production');
            if ($appEnv !== 'testing') {
                error_log("[Database Connection Error] " . $e->getMessage());
            }
        }
    }

    /**
     * Retrieve the active PDO connection instance.
     * Throws an exception if connection is unestablished when strictly requested.
     */
    public function getConnection(): PDO
    {
        if ($this->connection === null || !$this->connected) {
            throw new RuntimeException("Database connection is not available: " . ($this->lastError ?? 'Unknown error'));
        }
        return $this->connection;
    }

    /**
     * Check whether a valid PDO connection is active.
     */
    public function isConnected(): bool
    {
        return $this->connected && $this->connection !== null;
    }

    /**
     * Get the last connection error message if any (for controlled diagnostics).
     */
    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Reset/disconnect the connection (primarily for testing).
     */
    public static function reset(): void
    {
        if (self::$instance !== null) {
            self::$instance->connection = null;
            self::$instance->connected = false;
            self::$instance = null;
        }
    }

    /**
     * Apply optional MySQL TLS/SSL PDO attributes for managed cloud databases (e.g. Aiven, TiDB, RDS).
     *
     * Supported env vars:
     *   DB_SSL_MODE    : disabled (default), required, verify_ca, verify_identity
     *   DB_SSL_CA      : path to a PEM CA certificate bundle on disk
     *   DB_SSL_CA_PEM  : inline PEM CA certificate (supports literal \n escapes for PaaS env vars)
     *
     * @param array<int, mixed> $options
     */
    public static function applyMysqlSslOptions(string $driver, array &$options): void
    {
        if (strtolower($driver) !== 'mysql') {
            return;
        }

        $sslMode = strtolower(trim((string)(getenv('DB_SSL_MODE') ?: ($_ENV['DB_SSL_MODE'] ?? ''))));
        $caPath = trim((string)(getenv('DB_SSL_CA') ?: ($_ENV['DB_SSL_CA'] ?? '')));
        $caPem = (string)(getenv('DB_SSL_CA_PEM') ?: ($_ENV['DB_SSL_CA_PEM'] ?? ''));

        if ($sslMode === '' && $caPath === '' && trim($caPem) === '') {
            return;
        }
        if ($sslMode === 'disabled' || $sslMode === 'off' || $sslMode === 'false') {
            return;
        }

        if ($caPath === '' && trim($caPem) !== '') {
            $normalizedPem = str_replace(['\\r\\n', '\\n'], "\n", trim($caPem));
            $tmpCaFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'hris_db_ca_' . md5($normalizedPem) . '.pem';
            if (!is_file($tmpCaFile)) {
                @file_put_contents($tmpCaFile, $normalizedPem . "\n");
                @chmod($tmpCaFile, 0600);
            }
            if (is_file($tmpCaFile)) {
                $caPath = $tmpCaFile;
            }
        }

        $attrSslCa = defined('Pdo\\Mysql::ATTR_SSL_CA')
            ? constant('Pdo\\Mysql::ATTR_SSL_CA')
            : PDO::MYSQL_ATTR_SSL_CA;
        $attrSslVerify = defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
            ? constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
            : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;

        $strictVerify = in_array($sslMode, ['verify_ca', 'verify_identity'], true);

        if ($caPath !== '' && is_file($caPath)) {
            $options[$attrSslCa] = $caPath;
            $options[$attrSslVerify] = $strictVerify;
        } else {
            // Enable TLS encryption even when no custom CA path is provided (e.g. DB_SSL_MODE=required)
            $systemCa = '/etc/ssl/certs/ca-certificates.crt';
            if (is_file($systemCa)) {
                $options[$attrSslCa] = $systemCa;
            }
            $options[$attrSslVerify] = $strictVerify;
        }
    }
}
