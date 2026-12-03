<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\AuthController;
use App\Models\EmailOtp;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuthRiskService;
use App\Services\MailService;
use App\Services\PasswordRecoveryService;
use App\Services\TrustedDeviceService;
use Core\AuthMiddleware;
use Core\Database;
use Core\RoleMiddleware;
use Core\Session;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * End-to-End Integration Tests for Unified Single Login & Automatic Database Role Detection.
 *
 * Covers:
 * 1. All 3 roles (admin, hr, employee) authenticate via the single POST /login endpoint.
 * 2. Authoritative role is resolved from MySQL (`roles` + `users`), ignoring forged client inputs.
 * 3. Role-specific dashboard redirection (/admin/dashboard, /hr/dashboard, /employee/dashboard).
 * 4. Role boundary enforcement (Employee blocked from Admin/HR; HR blocked from Admin; unauthenticated blocked).
 * 5. Disabled/inactive accounts, invalid credentials, unknown roles, expired sessions, and OTP/recovery flows.
 */
class UnifiedLoginRoleDetectionTest extends TestCase
{
    private ?PDO $pdo = null;
    /** @var int[] */
    private array $createdUserIds = [];
    /** @var int[] */
    private array $createdEmployeeIds = [];
    private int $activityLogHighWater = 0;

    private string $adminEmail = '';
    private string $hrEmail = '';
    private string $employeeEmail = '';
    private string $disabledEmail = '';
    private string $password = 'UnifiedAuth!2026';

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
        $this->activityLogHighWater = (int)$this->pdo
            ->query('SELECT COALESCE(MAX(id), 0) FROM activity_logs')
            ->fetchColumn();

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_USER_AGENT'] = 'PHPUnit UnifiedLoginRoleDetectionTest';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_ACCEPT'] = 'text/html';
        $_SERVER['REQUEST_URI'] = '/login';

        $suffix = bin2hex(random_bytes(4));
        $hash = password_hash($this->password, PASSWORD_BCRYPT, ['cost' => 10]);

        $this->adminEmail = "uni.admin.{$suffix}@company.test";
        $this->hrEmail = "uni.hr.{$suffix}@company.test";
        $this->employeeEmail = "uni.emp.{$suffix}@company.test";
        $this->disabledEmail = "uni.disabled.{$suffix}@company.test";

        $insertUser = $this->pdo->prepare(
            "INSERT INTO users (username, email, password, role, role_id, status, created_at)
             VALUES (
                 :username,
                 :email,
                 :password,
                 :role,
                 (SELECT id FROM roles WHERE slug = :role_slug LIMIT 1),
                 :status,
                 NOW()
             )"
        );

        $seedUsers = [
            ['u' => "uni_adm_{$suffix}", 'e' => $this->adminEmail,    'r' => 'admin',    's' => 'Active'],
            ['u' => "uni_hr_{$suffix}",  'e' => $this->hrEmail,       'r' => 'hr',       's' => 'Active'],
            ['u' => "uni_emp_{$suffix}", 'e' => $this->employeeEmail, 'r' => 'employee', 's' => 'Active'],
            ['u' => "uni_dis_{$suffix}", 'e' => $this->disabledEmail, 'r' => 'employee', 's' => 'Inactive'],
        ];

        foreach ($seedUsers as $row) {
            $insertUser->execute([
                'username'  => $row['u'],
                'email'     => $row['e'],
                'password'  => $hash,
                'role'      => $row['r'],
                'role_slug' => $row['r'],
                'status'    => $row['s'],
            ]);
            $this->createdUserIds[] = (int)$this->pdo->lastInsertId();
        }
    }

    protected function tearDown(): void
    {
        if ($this->pdo !== null) {
            (new SystemSetting($this->pdo))->setOtpEnabled(true, null);

            if ($this->createdUserIds !== []) {
                $placeholders = implode(',', array_fill(0, count($this->createdUserIds), '?'));
                $this->pdo->prepare("DELETE FROM email_otps WHERE user_id IN ({$placeholders})")
                    ->execute($this->createdUserIds);
                $this->pdo->prepare("DELETE FROM password_resets WHERE user_id IN ({$placeholders})")
                    ->execute($this->createdUserIds);
                $this->pdo->prepare("DELETE FROM users WHERE id IN ({$placeholders})")
                    ->execute($this->createdUserIds);
            }

            if ($this->createdEmployeeIds !== []) {
                $placeholders = implode(',', array_fill(0, count($this->createdEmployeeIds), '?'));
                $this->pdo->prepare("DELETE FROM employees WHERE id IN ({$placeholders})")
                    ->execute($this->createdEmployeeIds);
            }

            $this->pdo->prepare('DELETE FROM activity_logs WHERE id > ?')
                ->execute([$this->activityLogHighWater]);
        }

        Session::destroy();
        $_SERVER = $this->serverBackup;
        $_POST = $this->postBackup;
    }

    /**
     * Build an AuthController spy that captures redirect destinations without terminating PHP.
     *
     * @param array<int, string> $redirects
     */
    private function makeSpyAuthController(
        array &$redirects,
        ?User $userModel = null,
        ?MailService $mailService = null,
        ?SystemSetting $setting = null
    ): AuthController {
        return new class (
            $redirects,
            $userModel ?? new User(),
            new EmailOtp(),
            $mailService ?? new MailService(null, true),
            new TrustedDeviceService(),
            new AuthRiskService(),
            $setting ?? new SystemSetting($this->pdo)
        ) extends AuthController {
            /** @var array<int, string> */
            private array $redirectsRef;

            /**
             * @param array<int, string> $redirectsRef
             */
            public function __construct(
                array &$redirectsRef,
                User $userModel,
                EmailOtp $otpModel,
                MailService $mailService,
                TrustedDeviceService $trustedDeviceService,
                AuthRiskService $riskService,
                SystemSetting $setting
            ) {
                parent::__construct(
                    $userModel,
                    $otpModel,
                    $mailService,
                    $trustedDeviceService,
                    $riskService,
                    null,
                    null,
                    $setting
                );
                $this->redirectsRef = &$redirectsRef;
            }

            protected function redirect(string $path, int $statusCode = 302): void
            {
                $this->redirectsRef[] = $path;
            }
        };
    }

    public function test_all_three_roles_authenticate_via_unified_endpoint_and_redirect_to_correct_dashboard(): void
    {
        $setting = new SystemSetting($this->pdo);
        $setting->setOtpEnabled(false, null);

        $cases = [
            [
                'email'            => $this->adminEmail,
                'expectedRole'     => 'admin',
                'expectedRedirect' => '/admin/dashboard',
            ],
            [
                'email'            => $this->hrEmail,
                'expectedRole'     => 'hr',
                'expectedRedirect' => '/hr/dashboard',
            ],
            [
                'email'            => $this->employeeEmail,
                'expectedRole'     => 'employee',
                'expectedRedirect' => '/employee/dashboard',
            ],
        ];

        foreach ($cases as $case) {
            Session::destroy();
            Session::start();

            $redirects = [];
            $controller = $this->makeSpyAuthController($redirects, null, null, $setting);

            // Attempt client-side role & redirect tampering; backend MUST ignore both
            $_POST = [
                '_csrf_token'   => csrf_token(),
                'email'         => strtoupper($case['email']),
                'password'      => $this->password,
                'role'          => 'admin',
                'portal_role'   => 'admin',
                'selected_role' => 'admin',
                'redirect'      => 'https://evil.example/phish',
            ];

            $controller->login();

            $this->assertTrue(isAuthenticated(), "Expected {$case['expectedRole']} to authenticate cleanly.");
            $this->assertSame(
                $case['expectedRole'],
                currentUserRole(),
                'Backend must enforce MySQL role regardless of client payload.'
            );
            $this->assertSame(
                [$case['expectedRedirect']],
                $redirects,
                "Expected {$case['expectedRole']} to redirect to {$case['expectedRedirect']}."
            );
        }
    }

    public function test_role_middleware_enforces_strict_cross_role_and_unauthenticated_boundaries(): void
    {
        $authMw = new AuthMiddleware();
        $adminMw = new RoleMiddleware(['admin']);
        $hrMw = new RoleMiddleware(['hr']);

        // 1. Unauthenticated visitor blocked
        Session::destroy();
        Session::start();
        $this->assertFalse($authMw->handle());
        $this->assertFalse($adminMw->handle());
        $this->assertFalse($hrMw->handle());

        // 2. Employee authenticated: denied Admin and HR dashboards
        $setting = new SystemSetting($this->pdo);
        $setting->setOtpEnabled(false, null);
        $redirects = [];
        $controller = $this->makeSpyAuthController($redirects, null, null, $setting);
        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->employeeEmail,
            'password'    => $this->password,
        ];
        $controller->login();

        $this->assertTrue(isAuthenticated());
        $this->assertSame('employee', currentUserRole());
        $this->assertFalse($adminMw->handle(), 'Employee must be denied access to Admin routes.');
        $this->assertFalse($hrMw->handle(), 'Employee must be denied access to HR routes.');

        // 3. HR authenticated: allowed HR, denied Admin
        Session::destroy();
        Session::start();
        $redirects = [];
        $controller = $this->makeSpyAuthController($redirects, null, null, $setting);
        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->hrEmail,
            'password'    => $this->password,
        ];
        $controller->login();

        $this->assertTrue($hrMw->handle(), 'HR user must be permitted on HR routes.');
        $this->assertFalse($adminMw->handle(), 'HR user must be denied access to Admin routes.');
    }

    public function test_disabled_account_and_invalid_credentials_are_rejected_without_session(): void
    {
        $setting = new SystemSetting($this->pdo);
        $setting->setOtpEnabled(false, null);

        $attempts = [
            ['email' => $this->disabledEmail,       'password' => $this->password],
            ['email' => $this->employeeEmail,       'password' => 'WrongPassword999!'],
            ['email' => 'not-an-email',             'password' => $this->password],
            ['email' => 'nonexistent@company.test', 'password' => $this->password],
        ];

        foreach ($attempts as $attempt) {
            Session::destroy();
            Session::start();
            $redirects = [];
            $controller = $this->makeSpyAuthController($redirects, null, null, $setting);
            $_POST = [
                '_csrf_token' => csrf_token(),
                'email'       => $attempt['email'],
                'password'    => $attempt['password'],
            ];
            $controller->login();

            $this->assertFalse(isAuthenticated(), "Authentication must fail for {$attempt['email']}.");
            $this->assertSame(['/login'], $redirects);
            $this->assertNotEmpty(Session::getFlash('error'));
        }
    }

    public function test_unknown_or_missing_database_role_is_rejected_and_logged(): void
    {
        $stubUserModel = new class ($this->createdUserIds[2], $this->employeeEmail, $this->password) extends User {
            private int $uid;
            private string $email;
            private string $hash;

            public function __construct(int $uid, string $email, string $plainPassword)
            {
                parent::__construct();
                $this->uid = $uid;
                $this->email = $email;
                $this->hash = password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 10]);
            }

            public function findByEmail(string $email): ?array
            {
                return [
                    'id'       => $this->uid,
                    'username' => 'ghost_role_user',
                    'email'    => $this->email,
                    'password' => $this->hash,
                    'role'     => 'contractor', // unsupported role
                    'status'   => 'Active',
                ];
            }
        };

        $redirects = [];
        $controller = $this->makeSpyAuthController($redirects, $stubUserModel);
        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->employeeEmail,
            'password'    => $this->password,
        ];
        $controller->login();

        $this->assertFalse(isAuthenticated());
        $this->assertSame(['/login'], $redirects);
        $this->assertStringContainsString('Unauthorized role assignment', (string)Session::getFlash('error'));

        $auditStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM activity_logs WHERE action = 'AUTH_BLOCKED_ROLE' AND user_id = ? AND id > ?"
        );
        $auditStmt->execute([$this->createdUserIds[2], $this->activityLogHighWater]);
        $this->assertGreaterThanOrEqual(1, (int)$auditStmt->fetchColumn());
    }

    public function test_otp_flow_and_password_recovery_remain_operational_with_unified_login(): void
    {
        $setting = new SystemSetting($this->pdo);
        $setting->setOtpEnabled(true, null);

        $mailService = new MailService(null, true);
        $redirects = [];
        $controller = $this->makeSpyAuthController($redirects, null, $mailService, $setting);

        // 1. Unified login with OTP ON dispatches 6-digit OTP and redirects to /verify-otp
        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->hrEmail,
            'password'    => $this->password,
        ];
        $controller->login();

        $this->assertFalse(isAuthenticated());
        $this->assertSame(['/verify-otp'], $redirects);
        $sentMails = $mailService->getSentMails();
        $this->assertCount(1, $sentMails);

        preg_match('/\b(\d{6})\b/', (string)$sentMails[0]['alt_body'], $matches);
        $this->assertNotEmpty($matches[1] ?? '', 'OTP email must contain a 6-digit verification code.');

        // 2. Completing OTP verification establishes session and redirects directly to /hr/dashboard
        $redirects = [];
        $_POST = [
            '_csrf_token' => csrf_token(),
            'otp'         => $matches[1],
        ];
        $controller->verifyOtp();

        $this->assertTrue(isAuthenticated());
        $this->assertSame('hr', currentUserRole());
        $this->assertSame(['/hr/dashboard'], $redirects);

        // 3. Password recovery still issues a reset email cleanly
        $recoveryMail = new MailService(null, true);
        $recoveryService = new PasswordRecoveryService(null, null, $recoveryMail);
        $recoveryResult = $recoveryService->requestReset($this->employeeEmail, '127.0.0.1', 'PHPUnit');
        $this->assertTrue($recoveryResult['ok']);
        $this->assertCount(1, $recoveryMail->getSentMails());
    }

    public function test_rendered_home_and_login_views_expose_popup_login_without_visible_error_banners(): void
    {
        Session::destroy();
        Session::start();
        $_SERVER['REQUEST_METHOD'] = 'GET';

        // 1. Render public landing page (/)
        ob_start();
        (new \App\Controllers\HomeController())->index();
        $homeHtml = (string)ob_get_clean();

        $this->assertStringContainsString('<dialog id="unifiedLoginDialog"', $homeHtml);
        $this->assertStringContainsString('closedby="any"', $homeHtml);
        $this->assertStringContainsString('data-open-login-modal', $homeHtml);
        $this->assertStringContainsString('name="_csrf_token"', $homeHtml);
        $this->assertStringContainsString('name="remember_me"', $homeHtml);
        $this->assertStringContainsString('Remember me', $homeHtml);
        $this->assertStringContainsString('id="landingLoginAlert" class="nexora-dialog-alert" role="alert" hidden', $homeHtml);
        $this->assertStringNotContainsString('portal_role', $homeHtml);

        // 2. Render direct unified login page (/login) without flash errors
        ob_start();
        (new AuthController())->showLoginForm();
        $loginHtml = (string)ob_get_clean();

        $this->assertStringContainsString('unified-popup-bar', $loginHtml);
        $this->assertStringContainsString('popup-close-btn', $loginHtml);
        $this->assertStringContainsString('Welcome Back', $loginHtml);
        $this->assertStringContainsString('name="remember_me"', $loginHtml);
        $this->assertStringContainsString('Remember me', $loginHtml);
        $this->assertStringContainsString(
            'id="clientValidationAlert" class="alert-banner alert-error" role="alert" hidden',
            $loginHtml
        );
        $this->assertStringNotContainsString('<div class="alert-banner alert-error" role="alert">', $loginHtml);
        $this->assertStringNotContainsString('portal_role', $loginHtml);
    }

    public function test_remember_me_extends_session_window_while_standard_login_keeps_30m_inactivity_timeout(): void
    {
        $setting = new SystemSetting($this->pdo);
        $setting->setOtpEnabled(false, null);

        // 1. Remember me checked -> survives 2-hour inactivity gap, expires past 7-day window
        Session::destroy();
        Session::start();
        $redirects = [];
        $controller = $this->makeSpyAuthController($redirects, null, null, $setting);
        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->employeeEmail,
            'password'    => $this->password,
            'remember_me' => '1',
        ];
        $controller->login();

        $this->assertTrue(isAuthenticated());
        $this->assertTrue((bool)(currentUser()['remember_me'] ?? false));

        $_SESSION['last_activity'] = time() - 7200; // 2 hours idle
        Session::checkInactivityTimeout();
        $this->assertTrue(isAuthenticated(), 'Remembered session must survive 2-hour idle window.');

        $_SESSION['user']['login_time'] = time() - 605000; // > 7 days
        Session::checkInactivityTimeout();
        $this->assertFalse(isAuthenticated(), 'Remembered session must expire after 7-day absolute limit.');

        // 2. Remember me unchecked -> standard 30-minute inactivity timeout enforced
        Session::destroy();
        Session::start();
        $redirects = [];
        $controller = $this->makeSpyAuthController($redirects, null, null, $setting);
        $_POST = [
            '_csrf_token' => csrf_token(),
            'email'       => $this->employeeEmail,
            'password'    => $this->password,
        ];
        $controller->login();

        $this->assertTrue(isAuthenticated());
        $this->assertFalse((bool)(currentUser()['remember_me'] ?? true));

        $_SESSION['last_activity'] = time() - 2400; // 40 minutes idle
        Session::checkInactivityTimeout();
        $this->assertFalse(isAuthenticated(), 'Standard session must expire after 30 minutes of inactivity.');
    }
}
