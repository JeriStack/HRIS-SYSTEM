<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Models\EmailOtp;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserTotp;
use App\Services\AuthRiskService;
use App\Services\MailService;
use App\Services\TrustedDeviceService;
use Core\Database;
use Core\Session;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Integration tests for Administrator Email OTP On/Off Control
 * across SystemSetting, AdminController::updateOtpSetting(), and AuthController::login().
 */
class AdminOtpPolicyToggleTest extends TestCase
{
    private ?PDO $pdo = null;
    private int $adminUserId = 0;
    private int $employeeUserId = 0;
    private string $adminEmail = '';
    private string $employeeEmail = '';
    private string $password = 'AdminOtpToggle!2026';
    private int $activityLogHighWater = 0;

    /** @var array<string, mixed> */
    private array $serverBackup = [];
    /** @var array<string, mixed> */
    private array $postBackup = [];

    protected function setUp(): void
    {
        $this->serverBackup = $_SERVER;
        $this->postBackup = $_POST;

        Session::destroy();
        Session::start();

        if (!Database::getInstance()->isConnected()) {
            $this->markTestSkipped('Database connection is not available in this environment.');
        }

        $this->pdo = Database::getInstance()->getConnection();
        $this->activityLogHighWater = (int)$this->pdo->query('SELECT COALESCE(MAX(id), 0) FROM activity_logs')->fetchColumn();

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'PHPUnit AdminOtpPolicyToggleTest';
        $_SERVER['REQUEST_METHOD'] = 'POST';

        $suffix = bin2hex(random_bytes(4));
        $hash = password_hash($this->password, PASSWORD_BCRYPT, ['cost' => 10]);

        $this->adminEmail = "otp.admin.{$suffix}@company.test";
        $this->employeeEmail = "otp.emp.{$suffix}@company.test";

        $insert = $this->pdo->prepare(
            "INSERT INTO users (username, email, password, role, status, created_at)
             VALUES (:username, :email, :password, :role, 'Active', NOW())"
        );

        $insert->execute([
            'username' => "otp_admin_{$suffix}",
            'email'    => $this->adminEmail,
            'password' => $hash,
            'role'     => 'admin',
        ]);
        $this->adminUserId = (int)$this->pdo->lastInsertId();

        $insert->execute([
            'username' => "otp_emp_{$suffix}",
            'email'    => $this->employeeEmail,
            'password' => $hash,
            'role'     => 'employee',
        ]);
        $this->employeeUserId = (int)$this->pdo->lastInsertId();

        // Ensure clean default ON state at start of every test
        (new SystemSetting($this->pdo))->setOtpEnabled(true, $this->adminUserId);
    }

    protected function tearDown(): void
    {
        if ($this->pdo !== null) {
            // Always restore OTP system to ON (fail-secure default)
            (new SystemSetting($this->pdo))->setOtpEnabled(true, null);

            $delOtp = $this->pdo->prepare('DELETE FROM email_otps WHERE user_id IN (?, ?)');
            $delOtp->execute([$this->adminUserId, $this->employeeUserId]);

            $delUsers = $this->pdo->prepare('DELETE FROM users WHERE id IN (?, ?)');
            $delUsers->execute([$this->adminUserId, $this->employeeUserId]);

            $delLogs = $this->pdo->prepare('DELETE FROM activity_logs WHERE id > ?');
            $delLogs->execute([$this->activityLogHighWater]);
        }

        Session::destroy();
        $_SERVER = $this->serverBackup;
        $_POST = $this->postBackup;
    }

    public function test_admin_requires_valid_password_to_toggle_otp_off_and_on(): void
    {
        $setting = new SystemSetting($this->pdo);
        $this->assertTrue($setting->isOtpEnabled());

        // Sign in session as Admin
        Session::set('user', [
            'id'       => $this->adminUserId,
            'username' => 'otp_admin',
            'role'     => 'admin',
            'email'    => $this->adminEmail,
        ]);

        $adminController = new AdminController($this->pdo);

        // 1. Wrong password must NOT disable OTP and must record AUTH_OTP_POLICY_DENIED
        $_POST = [
            'otp_enabled'      => '0',
            'current_password' => 'WrongPassword999!',
            'reason'           => 'Unauthorized attempt',
        ];
        $adminController->updateOtpSetting();

        $this->assertTrue($setting->isOtpEnabled(), 'Wrong admin password must not change OTP policy.');
        $this->assertStringContainsString('Incorrect administrator password', (string)Session::getFlash('error'));

        $deniedStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE action = 'AUTH_OTP_POLICY_DENIED' AND user_id = ? AND id > ?"
        );
        $deniedStmt->execute([$this->adminUserId, $this->activityLogHighWater]);
        $this->assertGreaterThanOrEqual(1, (int)$deniedStmt->fetchColumn(), 'Invalid password toggle attempt must be audited.');

        // 2. Valid admin password turns OTP OFF and records audit log
        $_POST = [
            'otp_enabled'      => '0',
            'current_password' => $this->password,
            'reason'           => 'Maintenance window',
        ];
        $adminController->updateOtpSetting();

        $this->assertFalse($setting->isOtpEnabled(), 'Valid admin password should turn Email OTP OFF.');
        $details = $setting->getOtpSettingDetails();
        $this->assertFalse($details['enabled']);
        $this->assertSame($this->adminUserId, $details['updated_by']);
        $this->assertStringContainsString('turned OFF', (string)Session::getFlash('success'));

        $auditStmt = $this->pdo->prepare(
            "SELECT description FROM activity_logs
             WHERE action = 'AUTH_OTP_POLICY_UPDATED' AND user_id = ?
             ORDER BY id DESC LIMIT 1"
        );
        $auditStmt->execute([$this->adminUserId]);
        $auditDesc = (string)$auditStmt->fetchColumn();
        $this->assertStringContainsString('DISABLED', $auditDesc);
        $this->assertStringContainsString('Maintenance window', $auditDesc);

        // 2b. Submitting OFF again is a clean no-op without duplicating audit entries
        $countStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE action = 'AUTH_OTP_POLICY_UPDATED' AND user_id = ? AND id > ?"
        );
        $countStmt->execute([$this->adminUserId, $this->activityLogHighWater]);
        $auditCountBeforeNoop = (int)$countStmt->fetchColumn();

        $_POST = [
            'otp_enabled'      => '0',
            'current_password' => $this->password,
            'reason'           => 'Duplicate submit',
        ];
        $adminController->updateOtpSetting();
        $this->assertStringContainsString('already turned OFF', (string)Session::getFlash('info'));

        $countStmt->execute([$this->adminUserId, $this->activityLogHighWater]);
        $this->assertSame($auditCountBeforeNoop, (int)$countStmt->fetchColumn(), 'No-op toggle must not emit duplicate audit entries.');

        // 3. Valid admin password turns OTP back ON
        $_POST = [
            'otp_enabled'      => '1',
            'current_password' => $this->password,
            'reason'           => 'Maintenance complete',
        ];
        $adminController->updateOtpSetting();

        $this->assertTrue($setting->isOtpEnabled(), 'Valid admin password should turn Email OTP back ON.');
        $this->assertStringContainsString('turned ON', (string)Session::getFlash('success'));
    }

    public function test_web_login_bypasses_email_otp_when_disabled_and_enforces_it_when_enabled(): void
    {
        $setting = new SystemSetting($this->pdo);
        $mailService = new MailService(null, true);
        $authController = new AuthController(
            new User(),
            new EmailOtp(),
            $mailService,
            new TrustedDeviceService(),
            new AuthRiskService(),
            null,
            null,
            $setting
        );

        // 1. Disable Email OTP via SystemSetting
        $setting->setOtpEnabled(false, $this->adminUserId);

        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->employeeEmail,
            'password'    => $this->password,
            'portal_role' => 'employee',
        ];
        $authController->login();

        $this->assertTrue(isAuthenticated(), 'Login must complete immediately when Email OTP is disabled.');
        $sessionUser = Session::get('user');
        $this->assertIsArray($sessionUser);
        $this->assertSame('password_only', $sessionUser['login_auth_method'] ?? null);
        $this->assertCount(0, $mailService->getSentMails(), 'No OTP email should be dispatched when Email OTP is OFF.');

        // 2. Re-enable Email OTP and verify login now requires OTP
        Session::destroy();
        Session::start();
        $setting->setOtpEnabled(true, $this->adminUserId);

        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->employeeEmail,
            'password'    => $this->password,
            'portal_role' => 'employee',
        ];
        $authController->login();

        $this->assertFalse(isAuthenticated(), 'Login must require OTP verification when Email OTP is re-enabled.');
        $this->assertSame($this->employeeUserId, Session::get('pending_otp_user_id'));
        $this->assertCount(1, $mailService->getSentMails(), 'An OTP email must be dispatched when Email OTP is ON.');
    }

    public function test_personal_totp_remains_enforced_and_email_fallback_is_blocked_when_email_otp_is_off(): void
    {
        $setting = new SystemSetting($this->pdo);
        $setting->setOtpEnabled(false, $this->adminUserId);

        $stubTotp = new class ($this->employeeUserId) extends UserTotp {
            private int $enrolledUserId;

            public function __construct(int $enrolledUserId)
            {
                $this->enrolledUserId = $enrolledUserId;
            }

            public function isTotpEnabled(int $userId): bool
            {
                return $userId === $this->enrolledUserId;
            }

            public function checkLockout(int $userId): array
            {
                return ['locked' => false, 'retry_after' => 0];
            }
        };

        $mailService = new MailService(null, true);
        $authController = new AuthController(
            new User(),
            new EmailOtp(),
            $mailService,
            new TrustedDeviceService(),
            new AuthRiskService(),
            $stubTotp,
            null,
            $setting
        );

        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->employeeEmail,
            'password'    => $this->password,
            'portal_role' => 'employee',
        ];
        $authController->login();

        $this->assertFalse(isAuthenticated(), 'User with personal TOTP must still face TOTP challenge even when Email OTP is OFF.');
        $this->assertSame('totp', Session::get('pending_mfa_method'));

        // Attempting Email OTP fallback while Email OTP is OFF must be blocked cleanly
        $authController->totpEmailFallback();
        $this->assertSame('totp', Session::get('pending_mfa_method'));
        $this->assertCount(0, $mailService->getSentMails());
        $this->assertStringContainsString('disabled by your administrator', (string)Session::getFlash('error'));
    }

    public function test_system_setting_fails_secure_when_row_is_absent(): void
    {
        $this->pdo->prepare('DELETE FROM system_settings WHERE setting_key = ?')
            ->execute([SystemSetting::KEY_AUTH_OTP_ENABLED]);

        $setting = new SystemSetting($this->pdo);
        $this->assertTrue($setting->isOtpEnabled(), 'Missing auth_otp_enabled row must fail secure (default ON).');
    }
}
