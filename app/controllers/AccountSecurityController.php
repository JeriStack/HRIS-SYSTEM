<?php

/**
 * Account Security & Trusted Device Management Controller
 * Employee HRIS & Leave Management System (NEXORA HR)
 *
 * Self-service security center accessible to all authenticated roles
 * (`admin`, `hr`, `employee`) under strict server-side identity scoping
 * (`currentUserId()`). Manages trusted browser listing, single/bulk
 * revocation, lost-device recovery, and authentication security telemetry.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Models\User;
use App\Models\UserTotp;
use App\Services\AuthRiskService;
use App\Services\TotpService;
use App\Services\TrustedDeviceService;
use Core\Controller;
use Core\Database;
use Core\ServerDataTable;
use Core\Session;
use PDO;
use Throwable;

class AccountSecurityController extends Controller
{
    private User $userModel;
    private TrustedDeviceService $trustedDevices;
    private AuthRiskService $riskService;

    public function __construct(
        ?User $userModel = null,
        ?TrustedDeviceService $trustedDevices = null,
        ?AuthRiskService $riskService = null
    ) {
        $this->userModel = $userModel ?? new User();
        $this->trustedDevices = $trustedDevices ?? new TrustedDeviceService();
        $this->riskService = $riskService ?? new AuthRiskService();
    }

    /**
     * Render the authenticated user's Security & Trusted Devices page.
     * Route: GET /account/security
     */
    public function index(): void
    {
        $userId = currentUserId();
        if (!$userId) {
            $this->redirect('/login');
            return;
        }

        $user = $this->userModel->findById($userId);
        if (!$user) {
            Session::flash('error', 'Account record could not be loaded.');
            $this->redirect('/dashboard');
            return;
        }

        $role = strtolower((string)($user['role'] ?? 'employee'));
        $rawCookie = $this->trustedDevices->readCookieFromRequest();
        $allDevices = $this->trustedDevices->listDevicesForDisplay($userId, $rawCookie);
        $activeCount = count(array_filter(
            $allDevices,
            static fn(array $d): bool => ($d['device_status'] ?? '') === 'active'
        ));
        $currentDevice = null;
        foreach ($allDevices as $device) {
            if (!empty($device['is_current_device']) && ($device['device_status'] ?? '') === 'active') {
                $currentDevice = $device;
                break;
            }
        }

        $devicesState = ServerDataTable::fromRequest($_GET, [
            'table_id'         => 'account-trusted-devices',
            'base_url'         => '/account/security',
            'fragment'         => 'trusted-devices',
            'page_param'       => 'dev_page',
            'per_page_param'   => 'dev_per_page',
            'search_param'     => 'dev_q',
            'sort_param'       => 'dev_sort',
            'dir_param'        => 'dev_dir',
            'default_per_page' => ServerDataTable::DEFAULT_PER_PAGE,
            'default_sort'     => 'last_used_at',
            'default_dir'      => 'desc',
            'allowed_sorts'    => [
                'device_name'   => 'device_name',
                'last_ip'       => 'last_ip',
                'created_at'    => 'created_at',
                'last_used_at'  => 'last_used_at',
                'expires_at'    => 'expires_at',
                'device_status' => 'device_status',
            ],
            'preserve_params'  => [
                'evt_page'     => $_GET['evt_page'] ?? null,
                'evt_per_page' => $_GET['evt_per_page'] ?? null,
                'evt_q'        => $_GET['evt_q'] ?? null,
                'evt_sort'     => $_GET['evt_sort'] ?? null,
                'evt_dir'      => $_GET['evt_dir'] ?? null,
            ],
        ]);
        $devicesDt = ServerDataTable::paginateArray(
            $allDevices,
            $devicesState,
            ['device_name', 'browser_name', 'os_name', 'last_ip', 'device_status', 'revocation_reason']
        );
        $devices = $devicesDt['rows'];

        $trustDays = $this->trustedDevices->trustDaysForRole($role);
        $deviceConfig = (array)config('auth_devices', []);
        $stepUpReason = (new \App\Models\UserAuthSecurityState())->getRequiredStepUpReason($userId);
        $securityState = (new \App\Models\UserAuthSecurityState())->findByUserId($userId);

        $eventsState = ServerDataTable::fromRequest($_GET, [
            'table_id'         => 'account-security-events',
            'base_url'         => '/account/security',
            'fragment'         => 'security-events',
            'page_param'       => 'evt_page',
            'per_page_param'   => 'evt_per_page',
            'search_param'     => 'evt_q',
            'sort_param'       => 'evt_sort',
            'dir_param'        => 'evt_dir',
            'default_per_page' => ServerDataTable::DEFAULT_PER_PAGE,
            'default_sort'     => 'created_at',
            'default_dir'      => 'desc',
            'allowed_sorts'    => [
                'created_at' => 'created_at',
                'action'     => 'action',
                'ip_address' => 'ip_address',
                'status'     => 'status',
            ],
            'preserve_params'  => [
                'dev_page'     => $_GET['dev_page'] ?? null,
                'dev_per_page' => $_GET['dev_per_page'] ?? null,
                'dev_q'        => $_GET['dev_q'] ?? null,
                'dev_sort'     => $_GET['dev_sort'] ?? null,
                'dev_dir'      => $_GET['dev_dir'] ?? null,
            ],
        ]);
        $eventsDt = $this->paginateUserAuthEvents($userId, $eventsState);
        $recentEvents = $eventsDt['rows'];
        $sessionUser = currentUser() ?? [];

        $totpEnabled = false;
        $totpConfirmedAt = null;
        $totpRecoveryCount = 0;
        $totpHasPendingEnrollment = false;
        try {
            $totpRow = (new UserTotp())->findByUserId($userId);
            if ($totpRow !== null) {
                $totpEnabled = ((int)($totpRow['is_enabled'] ?? 0) === 1);
                $totpConfirmedAt = $totpRow['confirmed_at'] ?? null;
                $totpHasPendingEnrollment = !$totpEnabled && !empty($totpRow['encrypted_secret']);
                $decodedCodes = json_decode((string)($totpRow['recovery_codes'] ?? '[]'), true);
                $totpRecoveryCount = is_array($decodedCodes) ? count($decodedCodes) : 0;
            }
        } catch (Throwable) {
        }
        $totpSetupPreview = Session::getFlash('totp_setup_preview');

        $this->view('account.security', [
            'pageTitle'                => 'Security & Trusted Devices',
            'user'                     => $user,
            'role'                     => $role,
            'devices'                  => $devices,
            'devicesDt'                => $devicesDt,
            'activeCount'              => $activeCount,
            'currentDevice'            => $currentDevice,
            'trustDays'                => $trustDays,
            'employeeDays'             => (int)($deviceConfig['trust_days_by_role']['employee'] ?? 30),
            'hrDays'                   => (int)($deviceConfig['trust_days_by_role']['hr'] ?? 7),
            'maxDevices'               => (int)($deviceConfig['max_devices_per_user'] ?? 10),
            'stepUpReason'             => $stepUpReason,
            'securityState'            => $securityState,
            'recentEvents'             => $recentEvents,
            'eventsDt'                 => $eventsDt,
            'loginAuthMethod'          => (string)($sessionUser['login_auth_method'] ?? 'email_otp'),
            'totpEnabled'              => $totpEnabled,
            'totpConfirmedAt'          => $totpConfirmedAt,
            'totpRecoveryCount'        => $totpRecoveryCount,
            'totpHasPendingEnrollment' => $totpHasPendingEnrollment,
            'totpSetupPreview'         => is_array($totpSetupPreview) ? $totpSetupPreview : null,
            'csrfToken'                => csrf_token(),
        ], 'app');
    }

    /**
     * Revoke a single trusted device belonging to the authenticated user.
     * Route: POST /account/security/devices/{id}/revoke
     */
    public function revokeDevice(string $id): void
    {
        $userId = currentUserId();
        if (!$userId) {
            $this->denyUnauthenticated();
            return;
        }

        if (!ctype_digit($id) || (int)$id <= 0) {
            if (request_wants_json()) {
                $this->json(['status' => 'error', 'message' => 'Invalid device identifier.'], 422);
                return;
            }
            Session::flash('error', 'Invalid trusted device identifier.');
            $this->redirect($this->resolveReturnTarget());
            return;
        }

        $user = $this->userModel->findById($userId);
        if (!$user) {
            $this->denyUnauthenticated();
            return;
        }

        $revoked = $this->trustedDevices->revokeDeviceForUser(
            $user,
            (int)$id,
            $this->trustedDevices->readCookieFromRequest(),
            client_ip(),
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if (!$revoked) {
            if (request_wants_json()) {
                $this->json(['status' => 'error', 'message' => 'Trusted device not found or already revoked.'], 404);
                return;
            }
            Session::flash('error', 'Trusted device could not be revoked or was not found on your account.');
            $this->redirect($this->resolveReturnTarget());
            return;
        }

        if (request_wants_json()) {
            $this->json([
                'status'  => 'success',
                'message' => 'Trusted device revoked immediately. Email OTP will be required on that browser next sign-in.',
            ]);
            return;
        }

        Session::flash('success', 'Trusted device revoked immediately. Email OTP will be required on that browser at next sign-in.');
        $this->redirect($this->resolveReturnTarget());
    }

    /**
     * Revoke all trusted devices belonging to the authenticated user.
     * Route: POST /account/security/devices/revoke-all
     */
    public function revokeAllDevices(): void
    {
        $userId = currentUserId();
        if (!$userId) {
            $this->denyUnauthenticated();
            return;
        }

        $user = $this->userModel->findById($userId);
        if (!$user) {
            $this->denyUnauthenticated();
            return;
        }

        $count = $this->trustedDevices->revokeAllDevicesForUser(
            $user,
            'user_revoked_all',
            true,
            client_ip(),
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        $msg = $count > 0
            ? "Revoked all {$count} active trusted device(s). Email OTP will be required on every browser next sign-in."
            : 'No active trusted devices remained on your account; browser trust state cleared.';

        if (request_wants_json()) {
            $this->json(['status' => 'success', 'revoked_count' => $count, 'message' => $msg]);
            return;
        }

        Session::flash('success', $msg);
        $this->redirect($this->resolveReturnTarget());
    }

    /**
     * Lost / compromised device recovery workflow.
     * Always verifies current account password explicitly before revoking all devices
     * and enforcing fresh Email OTP verification before any replacement device is trusted.
     * Route: POST /account/security/recover
     */
    public function recoverLostDevices(): void
    {
        $userId = currentUserId();
        if (!$userId) {
            $this->denyUnauthenticated();
            return;
        }

        $authUser = $this->userModel->findByIdWithAuthState($userId);
        if (!$authUser) {
            $this->denyUnauthenticated();
            return;
        }

        $submittedPassword = (string)($_POST['current_password'] ?? '');
        if ($submittedPassword === '') {
            Session::flash('error', 'Please enter your current password to authorize lost-device recovery.');
            $this->redirect('/account/security#recovery');
            return;
        }

        // Enforce failure lockout consistency via User::countRecentActions
        $recentFailures = $this->userModel->countRecentActions($userId, 'STEP_UP_FAILED', 900);
        if ((int)($recentFailures['count'] ?? 0) >= 5) {
            Session::flash('error', 'Too many failed identity confirmation attempts. Please wait 15 minutes before retrying recovery.');
            $this->redirect('/account/security#recovery');
            return;
        }

        if (!password_verify($submittedPassword, (string)($authUser['password'] ?? ''))) {
            $this->userModel->logActivity(
                $userId,
                'STEP_UP_FAILED',
                'Failed password confirmation during trusted-device recovery attempt.',
                'trusted_devices',
                (string)$userId,
                null,
                null,
                'FAILURE'
            );
            Session::flash('error', 'Incorrect password. Lost-device recovery was not authorized.');
            $this->redirect('/account/security#recovery');
            return;
        }

        $revokedCount = $this->trustedDevices->recoverLostDevices(
            $authUser,
            client_ip(),
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        if (request_wants_json()) {
            $this->json([
                'status'        => 'success',
                'revoked_count' => $revokedCount,
                'message'       => 'Recovery completed. All trusted devices revoked and fresh Email OTP required on next login.',
            ]);
            return;
        }

        Session::flash(
            'success',
            "Recovery completed: {$revokedCount} trusted device(s) revoked immediately. Fresh Email OTP verification is required before registering any replacement browser."
        );
        $this->redirect('/account/security');
    }

    /**
     * Begin TOTP Authenticator enrollment: generate secret + recovery codes and save unconfirmed.
     * Route: POST /account/security/totp/setup
     */
    public function setupTotp(): void
    {
        $userId = currentUserId();
        if (!$userId) {
            $this->denyUnauthenticated();
            return;
        }

        $user = $this->userModel->findById($userId);
        if (!$user) {
            $this->denyUnauthenticated();
            return;
        }

        try {
            $totpService = new TotpService();
            $totpModel = new UserTotp();

            $plainSecret = $totpService->generateSecret();
            $encryptedSecret = $totpService->encryptSecret($plainSecret);
            $recovery = $totpService->generateRecoveryCodes(8);

            $totpModel->enrollSecret($userId, $encryptedSecret, $recovery['hashed']);

            $accountLabel = (string)($user['email'] ?? $user['username'] ?? ('user-' . $userId));
            $otpAuthUri = $totpService->getOtpAuthUri($accountLabel, $plainSecret, 'NEXORA HR');

            $this->userModel->logActivity(
                $userId,
                'TOTP_SETUP_STARTED',
                'Initiated Authenticator App (TOTP) 2FA enrollment.',
                'user_totp',
                (string)$userId
            );

            Session::flash('totp_setup_preview', [
                'secret'         => $plainSecret,
                'otpauth_uri'    => $otpAuthUri,
                'recovery_codes' => $recovery['plain'],
            ]);
            Session::flash('info', 'Add the setup key to your authenticator app, save your recovery codes, and enter a 6-digit code below to activate TOTP.');
        } catch (Throwable $e) {
            error_log('[AccountSecurityController::setupTotp] ' . $e->getMessage());
            Session::flash('error', 'Unable to start Authenticator App setup right now.');
        }

        $this->redirect('/account/security#authenticator');
    }

    /**
     * Confirm and enable TOTP Authenticator enrollment after verifying a live 6-digit code.
     * Route: POST /account/security/totp/enable
     */
    public function enableTotp(): void
    {
        $userId = currentUserId();
        if (!$userId) {
            $this->denyUnauthenticated();
            return;
        }

        $code = trim((string)($_POST['totp_code'] ?? ''));
        if (!preg_match('/^[0-9]{6}$/', $code)) {
            Session::flash('error', 'Please enter the 6-digit code shown in your authenticator app.');
            $this->redirect('/account/security#authenticator');
            return;
        }

        try {
            $totpModel = new UserTotp();
            $totpService = new TotpService();
            $row = $totpModel->findByUserId($userId);

            if (!$row || empty($row['encrypted_secret'])) {
                Session::flash('error', 'No pending authenticator setup found. Click "Set Up Authenticator App" first.');
                $this->redirect('/account/security#authenticator');
                return;
            }

            $plainSecret = $totpService->decryptSecret((string)$row['encrypted_secret']);
            $result = $totpService->verifyCode($plainSecret, $code);

            if (!$result['valid'] || $result['matched_timestep'] === null) {
                Session::flash('error', 'The 6-digit verification code did not match. Ensure your device clock is synchronized and try again.');
                $this->redirect('/account/security#authenticator');
                return;
            }

            $totpModel->confirmEnrollment($userId, $result['matched_timestep']);
            $this->userModel->logActivity(
                $userId,
                'TOTP_ENABLED',
                'Enabled Authenticator App (TOTP) two-factor authentication.',
                'user_totp',
                (string)$userId
            );

            Session::flash('success', 'Authenticator App (TOTP) two-factor authentication is now enabled for your account.');
        } catch (Throwable $e) {
            error_log('[AccountSecurityController::enableTotp] ' . $e->getMessage());
            Session::flash('error', 'Unable to verify and enable Authenticator App right now.');
        }

        $this->redirect('/account/security#authenticator');
    }

    /**
     * Disable TOTP Authenticator 2FA after verifying current account password.
     * Route: POST /account/security/totp/disable
     */
    public function disableTotp(): void
    {
        $userId = currentUserId();
        if (!$userId) {
            $this->denyUnauthenticated();
            return;
        }

        $authUser = $this->userModel->findByIdWithAuthState($userId);
        if (!$authUser) {
            $this->denyUnauthenticated();
            return;
        }

        $submittedPassword = (string)($_POST['current_password'] ?? '');
        if ($submittedPassword === '') {
            Session::flash('error', 'Please enter your current password to disable Authenticator App 2FA.');
            $this->redirect('/account/security#authenticator');
            return;
        }

        $recentFailures = $this->userModel->countRecentActions($userId, 'STEP_UP_FAILED', 900);
        if ((int)($recentFailures['count'] ?? 0) >= 5) {
            Session::flash('error', 'Too many failed password verification attempts. Please wait 15 minutes before retrying.');
            $this->redirect('/account/security#authenticator');
            return;
        }

        if (!password_verify($submittedPassword, (string)($authUser['password'] ?? ''))) {
            $this->userModel->logActivity(
                $userId,
                'STEP_UP_FAILED',
                'Failed password confirmation during TOTP disable attempt.',
                'user_totp',
                (string)$userId,
                null,
                null,
                'FAILURE'
            );
            Session::flash('error', 'Incorrect password. Authenticator App 2FA remains enabled.');
            $this->redirect('/account/security#authenticator');
            return;
        }

        (new UserTotp())->disableTotp($userId);
        $this->userModel->logActivity(
            $userId,
            'TOTP_DISABLED',
            'Disabled Authenticator App (TOTP) 2FA; account reverted to Email OTP verification.',
            'user_totp',
            (string)$userId
        );

        Session::flash('success', 'Authenticator App (TOTP) has been disabled. Your account will use Email OTP on next sign-in.');
        $this->redirect('/account/security#authenticator');
    }

    /**
     * Paginate safe authentication & trusted-device activity metadata for the owner only.
     *
     * @param int                  $userId
     * @param array<string, mixed> $dtState
     * @return array<string, mixed>
     */
    private function paginateUserAuthEvents(int $userId, array $dtState): array
    {
        try {
            $pdo = Database::getInstance()->getConnection();
            $where = [
                'user_id = :user_id',
                "(action LIKE 'AUTH_%' OR action LIKE 'OTP_%' OR action LIKE 'TOTP_%' OR action LIKE 'STEP_UP_%' OR action = 'ADMIN_ACCOUNT_UPDATED')",
            ];
            $params = ['user_id' => $userId];

            $search = trim((string)($dtState['search'] ?? ''));
            if ($search !== '') {
                $term = '%' . $search . '%';
                $where[] = "(action LIKE :es1 OR COALESCE(description, '') LIKE :es2 OR COALESCE(ip_address, '') LIKE :es3 OR COALESCE(status, '') LIKE :es4)";
                $params['es1'] = $term;
                $params['es2'] = $term;
                $params['es3'] = $term;
                $params['es4'] = $term;
            }

            $fromWhere = 'FROM activity_logs WHERE ' . implode(' AND ', $where);
            return ServerDataTable::paginateSql(
                $pdo,
                "SELECT COUNT(id) {$fromWhere}",
                "SELECT action, description, status, ip_address, created_at {$fromWhere}",
                $params,
                $dtState,
                'created_at DESC, id DESC'
            );
        } catch (Throwable) {
            return ServerDataTable::wrapPaginated([], 0, $dtState);
        }
    }

    private function resolveReturnTarget(): string
    {
        $target = trim((string)($_POST['return_to'] ?? '/account/security'));
        $allowed = [
            '/account/security',
            '/employee/profile',
            '/employee/profile#security-devices',
            '/admin/account',
            '/admin/account#security-devices',
        ];

        return in_array($target, $allowed, true) ? $target : '/account/security';
    }

    private function denyUnauthenticated(): void
    {
        if (request_wants_json()) {
            $this->json(['status' => 'error', 'message' => 'Authentication required.'], 401);
            return;
        }
        $this->redirect('/login');
    }
}
