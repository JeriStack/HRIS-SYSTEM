<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use Core\Database;
use PDO;
use PHPUnit\Framework\TestCase;

class DatabaseSslOptionsTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $envBackup = [];

    protected function setUp(): void
    {
        foreach (['DB_SSL_MODE', 'DB_SSL_CA', 'DB_SSL_CA_PEM'] as $key) {
            $this->envBackup[$key] = getenv($key);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->envBackup as $key => $val) {
            if ($val === false) {
                putenv($key);
                unset($_ENV[$key]);
            } else {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
            }
        }
    }

    public function test_disabled_ssl_mode_adds_no_ssl_attributes(): void
    {
        putenv('DB_SSL_MODE=disabled');
        putenv('DB_SSL_CA');
        putenv('DB_SSL_CA_PEM');

        $options = [];
        Database::applyMysqlSslOptions('mysql', $options);

        $this->assertSame([], $options);
    }

    public function test_inline_ca_pem_with_escaped_newlines_writes_valid_temp_pem_for_mysql_and_realtime(): void
    {
        putenv('DB_SSL_MODE=verify_ca');
        putenv('DB_SSL_CA');
        putenv('DB_SSL_CA_PEM=-----BEGIN CERTIFICATE-----\nTESTPAYLOAD\n-----END CERTIFICATE-----');

        $options = [];
        Database::applyMysqlSslOptions('mysql', $options);

        $attrSslCa = defined('Pdo\\Mysql::ATTR_SSL_CA')
            ? constant('Pdo\\Mysql::ATTR_SSL_CA')
            : PDO::MYSQL_ATTR_SSL_CA;
        $attrSslVerify = defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
            ? constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
            : PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT;

        $this->assertArrayHasKey($attrSslCa, $options);
        $this->assertTrue($options[$attrSslVerify]);
        $caPath = (string)$options[$attrSslCa];
        $this->assertFileExists($caPath);

        $contents = (string)file_get_contents($caPath);
        $this->assertStringContainsString("-----BEGIN CERTIFICATE-----\nTESTPAYLOAD\n-----END CERTIFICATE-----", $contents);

        @unlink($caPath);
    }
}
