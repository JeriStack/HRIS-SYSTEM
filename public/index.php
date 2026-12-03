<?php
/**
 * Public Front Controller Entry Point
 * Employee HRIS & Leave Management System
 */

// 1. Load Bootstrap Sequence (Autoloader, Core Functions, Timezone, Error Reporting)
require_once __DIR__ . '/../core/bootstrap.php';

use Core\Router;
use Core\AuthMiddleware;
use Core\RoleMiddleware;
use Core\GuestMiddleware;
use Core\CsrfMiddleware;
use Core\PermissionMiddleware;
use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\PublicAuthSupportController;
use App\Controllers\AccountSecurityController;
use App\Controllers\DashboardController;
use App\Controllers\AdminController;
use App\Controllers\UserController;
use App\Controllers\EmployeeController;
use App\Controllers\DepartmentController;
use App\Controllers\PositionController;
use App\Controllers\LeaveController;
use App\Controllers\ReportController;
use App\Controllers\ActivityLogController;
use App\Controllers\DsaController;
use App\Controllers\NotificationController;
use App\Controllers\ProfileController;
use App\Controllers\RealtimeController;
use App\Controllers\Api\AuthController as ApiAuthController;
use App\Controllers\Api\ProfileController as ApiProfileController;
use App\Controllers\Api\EmployeeController as ApiEmployeeController;
use App\Controllers\Api\DepartmentController as ApiDepartmentController;
use App\Controllers\Api\PositionController as ApiPositionController;
use App\Controllers\Api\LeaveController as ApiLeaveController;
use App\Controllers\Api\HealthController as ApiHealthController;
use App\Controllers\Api\CronController as ApiCronController;
use App\Controllers\Api\DocsController as ApiDocsController;

try {
    // 2. Initialize Core Router
    $router = new Router();

    // 3. Application Public Routes
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/health', [HomeController::class, 'health']);
    $router->get('/status', [HomeController::class, 'health']);
    $router->get('/metrics', [HomeController::class, 'metrics']);

    // Authentication Routes
    $router->get('/login', [AuthController::class, 'showLoginForm']);
    $router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
    $router->get('/verify-otp', [AuthController::class, 'showVerifyOtpForm']);
    $router->post('/verify-otp', [AuthController::class, 'verifyOtp'], [CsrfMiddleware::class]);
    $router->post('/verify-otp/resend', [AuthController::class, 'resendOtp'], [CsrfMiddleware::class]);
    $router->post('/verify-otp/cancel', [AuthController::class, 'cancelOtp'], [CsrfMiddleware::class]);
    $router->get('/verify-totp', [AuthController::class, 'showVerifyTotpForm']);
    $router->post('/verify-totp', [AuthController::class, 'verifyTotp'], [CsrfMiddleware::class]);
    $router->post('/verify-totp/email-fallback', [AuthController::class, 'totpEmailFallback'], [CsrfMiddleware::class]);
    // Logout is state-changing: POST + CSRF only. GET /logout is intentionally not routed (405).
    $router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Public Help & Support, Password Recovery, and Pre-Login Assistance Routes
    $router->get('/auth/help', [PublicAuthSupportController::class, 'helpHub']);
    $router->get('/auth/help/otp', [PublicAuthSupportController::class, 'otpHelp']);
    $router->get('/forgot-password', [PublicAuthSupportController::class, 'showForgotPasswordForm']);
    $router->post('/forgot-password', [PublicAuthSupportController::class, 'submitForgotPassword'], [CsrfMiddleware::class]);
    $router->get('/reset-password', [PublicAuthSupportController::class, 'showResetPasswordForm']);
    $router->post('/reset-password', [PublicAuthSupportController::class, 'submitResetPassword'], [CsrfMiddleware::class]);
    $router->get('/auth/support/report', [PublicAuthSupportController::class, 'showReportForm']);
    $router->post('/auth/support/report', [PublicAuthSupportController::class, 'submitReport'], [CsrfMiddleware::class]);
    $router->get('/auth/support/track', [PublicAuthSupportController::class, 'trackTicket']);
    $router->post('/auth/support/track', [PublicAuthSupportController::class, 'trackTicket'], [CsrfMiddleware::class]);
    $router->post('/auth/support/track/reply', [PublicAuthSupportController::class, 'replyToTrackedTicket'], [CsrfMiddleware::class]);
    $router->get('/auth/support/attachments/{id}', [PublicAuthSupportController::class, 'downloadPublicAttachment']);

    // Role-Directed Dashboard Entry Point
    $router->get('/dashboard', [AuthController::class, 'dashboard'], [AuthMiddleware::class]);

    // Role Definition Middlewares (3-Role Model: Admin, HR, and Employee)
    $adminOnly       = new RoleMiddleware(['admin']);
    $hrOnly          = new RoleMiddleware(['hr']);
    $employeeOnly    = new RoleMiddleware(['employee']);
    $workforceRoles  = new RoleMiddleware(['admin', 'hr']);

    // Dedicated Administrator Console Dashboard (Admin Role Only)
    $router->get('/admin/dashboard', [AdminController::class, 'dashboard'], [AuthMiddleware::class, $adminOnly]);

    // Dedicated HR Management Dashboard (HR Role Only)
    $router->get('/hr/dashboard', [DashboardController::class, 'hrDashboard'], [AuthMiddleware::class, $hrOnly]);

    // User Accounts & Role Governance Routes (Admin Role Only)
    $router->get('/admin/users', [UserController::class, 'index'], [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/users/create', [UserController::class, 'create'], [AuthMiddleware::class, $adminOnly]);
    $router->post('/admin/users/create', [UserController::class, 'store'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class]);
    $router->get('/admin/users/{id}/edit', [UserController::class, 'edit'], [AuthMiddleware::class, $adminOnly]);
    $router->post('/admin/users/{id}/edit', [UserController::class, 'update'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class]);

    // System Administration, Governance, & Infrastructure Routes (Admin Role Only)
    $router->get('/admin/roles', [AdminController::class, 'roles'], [AuthMiddleware::class, $adminOnly]);
    $router->post('/admin/roles/permissions', [AdminController::class, 'updatePermissions'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class]);
    $router->get('/admin/provisioning', [AdminController::class, 'provisioning'], [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/security/events', [AdminController::class, 'securityEvents'], [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/settings/auth', [AdminController::class, 'authSettings'], [AuthMiddleware::class, $adminOnly]);
    $router->post('/admin/settings/auth/otp', [AdminController::class, 'updateOtpSetting'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class]);
    $router->get('/admin/settings', [AdminController::class, 'generalSettings'], [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/system-health', [AdminController::class, 'systemHealth'], [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/settings/notifications', [AdminController::class, 'notificationSettings'], [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/account', [AdminController::class, 'account'], [AuthMiddleware::class, $adminOnly]);
    $router->post('/admin/account', [AdminController::class, 'updateAccount'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class]);

    // Convenient Admin Route Aliases to existing functional workforce & leave modules
    $router->get('/admin/employees', function () {
        redirect('/hr/employees');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/departments', function () {
        redirect('/hr/departments');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/positions', function () {
        redirect('/hr/positions');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/leaves', function () {
        redirect('/leaves');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/leave-types', function () {
        redirect('/hr/leave-types');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/leave-balances', function () {
        redirect('/leaves/balances');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/reports', function () {
        redirect('/reports');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/analytics', function () {
        redirect('/reports?tab=analytics');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/admin/audit-logs', function () {
        redirect('/activity-logs');
    }, [AuthMiddleware::class, $adminOnly]);

    // Backward-Compatibility Aliases for /hr/users -> Redirect to /admin/users (enforces adminOnly)
    $router->get('/hr/users', function () {
        redirect('/admin/users');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/hr/users/create', function () {
        redirect('/admin/users/create');
    }, [AuthMiddleware::class, $adminOnly]);
    $router->get('/hr/users/{id}/edit', function ($id) {
        redirect('/admin/users/' . (int)$id . '/edit');
    }, [AuthMiddleware::class, $adminOnly]);

    // Phase 7: Employee Directory Oversight (Restricted Read: Admin & HR) & Mutations (HR Only)
    $router->get('/hr/employees', [EmployeeController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('employees.view')]);
    $router->get('/hr/employees/create', [EmployeeController::class, 'create'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('employees.create')]);
    $router->post('/hr/employees', [EmployeeController::class, 'store'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.create')]);
    $router->get('/hr/employees/{id}', [EmployeeController::class, 'show'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('employees.view')]);
    $router->get('/hr/employees/{id}/edit', [EmployeeController::class, 'edit'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('employees.update')]);
    $router->post('/hr/employees/{id}/edit', [EmployeeController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);
    $router->post('/hr/employees/{id}/deactivate', [EmployeeController::class, 'deactivate'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.deactivate')]);
    $router->post('/hr/employees/{id}/reactivate', [EmployeeController::class, 'reactivate'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);
    $router->post('/hr/employees/{id}/history', [EmployeeController::class, 'storeHistory'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);
    $router->get('/hr/correction-requests', [EmployeeController::class, 'correctionRequests'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('employees.update')]);
    $router->post('/hr/correction-requests/{id}/approve', [EmployeeController::class, 'approveCorrection'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);
    $router->post('/hr/correction-requests/{id}/reject', [EmployeeController::class, 'rejectCorrection'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);

    // Phase 7: Department Management Routes (Read Oversight: Admin & HR; Mutations: HR Only)
    $router->get('/hr/departments', [DepartmentController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('departments.view')]);
    $router->get('/hr/departments/create', [DepartmentController::class, 'create'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('departments.manage')]);
    $router->post('/hr/departments', [DepartmentController::class, 'store'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('departments.manage')]);
    $router->get('/hr/departments/{id}/edit', [DepartmentController::class, 'edit'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('departments.manage')]);
    $router->post('/hr/departments/{id}/edit', [DepartmentController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('departments.manage')]);
    $router->post('/hr/departments/{id}/delete', [DepartmentController::class, 'destroy'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('departments.manage')]);

    // Phase 7: Position Management Routes (Read Oversight: Admin & HR; Mutations: HR Only)
    $router->get('/hr/positions', [PositionController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('positions.view')]);
    $router->get('/hr/positions/create', [PositionController::class, 'create'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('positions.manage')]);
    $router->post('/hr/positions', [PositionController::class, 'store'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('positions.manage')]);
    $router->get('/hr/positions/{id}/edit', [PositionController::class, 'edit'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('positions.manage')]);
    $router->post('/hr/positions/{id}/edit', [PositionController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('positions.manage')]);
    $router->post('/hr/positions/{id}/delete', [PositionController::class, 'destroy'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('positions.manage')]);
    $router->get('/hr/api/positions-by-department/{id}', [PositionController::class, 'getByDepartment'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('positions.view')]);

    // Leave Management Routes (Restricted Read Oversight: Admin & HR; Leave Adjudication/Config Mutations: HR Only)
    $router->get('/leaves', [LeaveController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave.view')]);
    $router->get('/hr/leave-requests', [LeaveController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave.view')]);
    $router->get('/hr/leave-requests/pending', function () {
        redirect('/leaves?status=Pending');
    }, [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave.view')]);
    $router->get('/leaves/balances', [LeaveController::class, 'balances'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave_balances.view')]);
    $router->post('/hr/leaves/balances/adjust', [LeaveController::class, 'adjustBalance'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_balances.manage')]);
    $router->post('/hr/leaves/balances/initialize', [LeaveController::class, 'initializeBalances'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_balances.manage')]);
    $router->post('/hr/leaves/sil-conversion', [LeaveController::class, 'recordSilConversion'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_balances.manage')]);
    $router->get('/hr/leave-qualifications', [LeaveController::class, 'qualifications'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('leave_qualifications.verify')]);
    $router->post('/hr/leave-qualifications/verify', [LeaveController::class, 'verifyQualification'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_qualifications.verify')]);
    $router->get('/hr/leave-types', [LeaveController::class, 'types'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave.view')]);
    $router->get('/hr/leave-types/create', [LeaveController::class, 'createType'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('leave_types.manage')]);
    $router->post('/hr/leave-types', [LeaveController::class, 'storeType'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_types.manage')]);
    $router->get('/hr/leave-types/{id}/edit', [LeaveController::class, 'editType'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('leave_types.manage')]);
    $router->post('/hr/leave-types/{id}/edit', [LeaveController::class, 'updateType'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_types.manage')]);
    $router->post('/hr/leave-types/{id}/toggle-status', [LeaveController::class, 'toggleTypeStatus'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_types.manage')]);
    $router->post('/hr/leave-types/{id}/policies', [LeaveController::class, 'storePolicyVersion'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_policies.manage')]);
    $router->post('/hr/leave-policies/{id}/activate', [LeaveController::class, 'activatePolicy'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_policies.manage')]);
    $router->post('/leaves/{id}/approve', [LeaveController::class, 'approve'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave.approve')]);
    $router->post('/leaves/{id}/reject', [LeaveController::class, 'reject'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave.reject')]);
    $router->post('/leaves/{id}/request-info', [LeaveController::class, 'requestInfo'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave.approve')]);
    $router->post('/leaves/queue/next', [LeaveController::class, 'processNextQueue'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave.approve')]);

    // Leave Application, Protected Documents, Clarification & Self-Service (Authenticated)
    $router->get('/leaves/apply', [LeaveController::class, 'apply'], [AuthMiddleware::class, new \Core\PermissionMiddleware(['leave.file_own', 'leave.create'])]);
    $router->post('/leaves/apply', [LeaveController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class, new \Core\PermissionMiddleware(['leave.file_own', 'leave.create'])]);
    $router->get('/leaves/documents/{id}', [LeaveController::class, 'downloadDocument'], [AuthMiddleware::class]);
    $router->post('/leaves/{id}/respond-info', [LeaveController::class, 'respondInfo'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/leaves/{id}', [LeaveController::class, 'show'], [AuthMiddleware::class]);
    $router->post('/leaves/{id}/cancel', [LeaveController::class, 'cancel'], [AuthMiddleware::class, CsrfMiddleware::class, new \Core\PermissionMiddleware(['leave.cancel', 'leave.cancel_own'])]);

    // Operational Reports & Analytics (Administrator & HR Access)
    $router->get('/reports', [ReportController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('reports.view')]);
    $router->get('/reports/employees', [ReportController::class, 'employees'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('reports.view')]);
    $router->get('/reports/employees/export', [ReportController::class, 'exportEmployees'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('reports.export')]);
    $router->get('/reports/leaves', [ReportController::class, 'leaves'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('reports.view')]);
    $router->get('/reports/leaves/export', [ReportController::class, 'exportLeaves'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('reports.export')]);
    $router->get('/reports/departments', [ReportController::class, 'departments'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('reports.view')]);
    $router->get('/reports/departments/export', [ReportController::class, 'exportDepartments'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('reports.export')]);

    // System Security Audit Activity Trail (Administrator & HR Access)
    $router->get('/activity-logs', [ActivityLogController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('audit_logs.view')]);
    $router->get('/activity-logs/export', [ActivityLogController::class, 'export'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('audit_logs.view')]);

    // Data Structures & Algorithms Laboratory (Administrator & HR Access)
    $router->get('/dsa', [DsaController::class, 'playground'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('dsa_laboratory')]);
    $router->get('/dsa/visualizer', [DsaController::class, 'visualizer'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('dsa_laboratory')]);
    $router->post('/dsa/execute', [DsaController::class, 'execute'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware('dsa_laboratory')]);

    // In-System Notifications & Alerts (Authenticated - All Roles)
    $router->get('/notifications', [NotificationController::class, 'index'], [AuthMiddleware::class]);
    $router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/notifications/{id}/delete', [NotificationController::class, 'delete'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Self-Service Account Security & Trusted Devices (Authenticated - All Roles Own-Scope)
    $router->get('/account/security', [AccountSecurityController::class, 'index'], [AuthMiddleware::class]);
    $router->post('/account/security/devices/{id}/revoke', [AccountSecurityController::class, 'revokeDevice'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/account/security/devices/revoke-all', [AccountSecurityController::class, 'revokeAllDevices'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/account/security/recover', [AccountSecurityController::class, 'recoverLostDevices'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/account/security/totp/setup', [AccountSecurityController::class, 'setupTotp'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/account/security/totp/enable', [AccountSecurityController::class, 'enableTotp'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/account/security/totp/disable', [AccountSecurityController::class, 'disableTotp'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Real-time WebSocket connection ticket (fully authenticated sessions only)
    $router->post('/realtime/ticket', [RealtimeController::class, 'ticket'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Protected Employee Self-Service Routes (Employee Only - Enforces Ownership)
    $router->get('/media/avatars/{id}', [ProfileController::class, 'avatar'], [AuthMiddleware::class]);
    $router->get('/employee/dashboard', [DashboardController::class, 'employeeDashboard'], [AuthMiddleware::class, $employeeOnly]);
    $router->get('/employee/profile', [DashboardController::class, 'employeeProfile'], [AuthMiddleware::class, $employeeOnly]);
    $router->post('/employee/profile/avatar', [ProfileController::class, 'uploadAvatar'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class]);
    $router->post('/employee/profile/avatar/delete', [ProfileController::class, 'deleteAvatar'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class]);
    $router->post('/employee/profile/contact', [ProfileController::class, 'updateContact'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class]);
    $router->post('/employee/profile/emergency-contact', [ProfileController::class, 'saveEmergencyContact'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class]);
    $router->post('/employee/profile/emergency-contact/{id}/delete', [ProfileController::class, 'deleteEmergencyContact'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class]);
    $router->post('/employee/profile/correction-requests', [ProfileController::class, 'storeCorrectionRequest'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class]);
    $router->post('/employee/profile/correction-requests/{id}/cancel', [ProfileController::class, 'cancelCorrectionRequest'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class]);
    $router->get('/employee/leave-balances', [DashboardController::class, 'employeeLeaveBalances'], [AuthMiddleware::class, $employeeOnly]);
    $router->get('/employee/leave-requests', [DashboardController::class, 'employeeLeaveRequests'], [AuthMiddleware::class, $employeeOnly]);
    $router->get('/employee/leave-history', [DashboardController::class, 'employeeLeaveRequests'], [AuthMiddleware::class, $employeeOnly]);

    // =========================================================================
    // Swagger UI & OpenAPI Specification Routes (Environment Gated)
    // =========================================================================
    $router->get('/docs', [ApiDocsController::class, 'index']);
    $router->get('/api/docs', [ApiDocsController::class, 'index']);
    $router->get('/api/docs/openapi.yaml', [ApiDocsController::class, 'yamlSpec']);
    $router->get('/api/docs/openapi.json', [ApiDocsController::class, 'jsonSpec']);

    // =========================================================================
    // REST API v1 Core Routes
    // =========================================================================

    // Group: Health, Diagnostics, and Authenticated HTTP Cron Runner
    $router->get('/api/v1/health', [ApiHealthController::class, 'health']);
    $router->post('/api/v1/cron/run', [ApiCronController::class, 'run']);

    // Group: Authentication
    $router->get('/api/v1/auth/csrf', [ApiAuthController::class, 'csrf']);
    $router->get('/api/v1/auth/me', [ApiAuthController::class, 'me'], [AuthMiddleware::class]);
    $router->post('/api/v1/auth/login', [ApiAuthController::class, 'login']);
    $router->post('/api/v1/auth/verify-otp', [ApiAuthController::class, 'verifyOtp']);
    $router->post('/api/v1/auth/resend-otp', [ApiAuthController::class, 'resendOtp']);
    $router->post('/api/v1/auth/logout', [ApiAuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Group: Account and Profile
    $router->get('/api/v1/profile', [ApiProfileController::class, 'profile'], [AuthMiddleware::class]);
    $router->get('/api/v1/notifications', [ApiProfileController::class, 'notifications'], [AuthMiddleware::class]);
    $router->post('/api/v1/notifications/{id}/read', [ApiProfileController::class, 'markRead'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->delete('/api/v1/notifications/{id}', [ApiProfileController::class, 'deleteNotification'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/api/v1/notifications/mark-all-read', [ApiProfileController::class, 'markAllRead'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Group: Employee Management (Restricted Oversight Read: Admin & HR; Mutations: HR Only)
    $router->get('/api/v1/employees', [ApiEmployeeController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('employees.view')]);
    $router->get('/api/v1/employees/{id}', [ApiEmployeeController::class, 'show'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('employees.view')]);
    $router->post('/api/v1/employees', [ApiEmployeeController::class, 'store'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.create')]);
    $router->put('/api/v1/employees/{id}', [ApiEmployeeController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);
    $router->post('/api/v1/employees/{id}', [ApiEmployeeController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);
    $router->post('/api/v1/employees/{id}/deactivate', [ApiEmployeeController::class, 'deactivate'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.deactivate')]);
    $router->post('/api/v1/employees/{id}/reactivate', [ApiEmployeeController::class, 'reactivate'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('employees.update')]);

    // Group: Department Management
    $router->get('/api/v1/departments', [ApiDepartmentController::class, 'index'], [AuthMiddleware::class]);
    $router->get('/api/v1/departments/{id}', [ApiDepartmentController::class, 'show'], [AuthMiddleware::class]);
    $router->post('/api/v1/departments', [ApiDepartmentController::class, 'store'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('departments.manage')]);
    $router->put('/api/v1/departments/{id}', [ApiDepartmentController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('departments.manage')]);
    $router->post('/api/v1/departments/{id}', [ApiDepartmentController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('departments.manage')]);

    // Group: Position Management
    $router->get('/api/v1/positions', [ApiPositionController::class, 'index'], [AuthMiddleware::class]);
    $router->get('/api/v1/positions/{id}', [ApiPositionController::class, 'show'], [AuthMiddleware::class]);
    $router->post('/api/v1/positions', [ApiPositionController::class, 'store'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('positions.manage')]);
    $router->put('/api/v1/positions/{id}', [ApiPositionController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('positions.manage')]);
    $router->post('/api/v1/positions/{id}', [ApiPositionController::class, 'update'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('positions.manage')]);

    // Group: Leave Types and Balances
    $router->get('/api/v1/leave-types', [ApiLeaveController::class, 'types'], [AuthMiddleware::class]);
    $router->get('/api/v1/hr/leave-types', [ApiLeaveController::class, 'hrTypes'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave.view')]);
    $router->post('/api/v1/hr/leave-types', [ApiLeaveController::class, 'storeType'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_types.manage')]);
    $router->get('/api/v1/leave-balances/my', [ApiLeaveController::class, 'myBalances'], [AuthMiddleware::class]);
    $router->get('/api/v1/hr/leave-balances', [ApiLeaveController::class, 'hrBalances'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave_balances.view')]);
    $router->post('/api/v1/hr/leave-balances/adjust', [ApiLeaveController::class, 'adjustBalance'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave_balances.manage')]);

    // Group: Leave Requests
    $router->get('/api/v1/leaves/my', [ApiLeaveController::class, 'myLeaves'], [AuthMiddleware::class]);
    $router->post('/api/v1/leaves', [ApiLeaveController::class, 'apply'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->get('/api/v1/leaves/{id}', [ApiLeaveController::class, 'show'], [AuthMiddleware::class]);
    $router->post('/api/v1/leaves/{id}/cancel', [ApiLeaveController::class, 'cancel'], [AuthMiddleware::class, CsrfMiddleware::class]);
    $router->post('/api/v1/leaves/{id}/respond-info', [ApiLeaveController::class, 'respondInfo'], [AuthMiddleware::class, CsrfMiddleware::class]);

    // Group: HR Approvals
    $router->get('/api/v1/hr/leaves', [ApiLeaveController::class, 'hrLeaves'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('leave.view')]);
    $router->post('/api/v1/hr/leaves/{id}/approve', [ApiLeaveController::class, 'approve'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave.approve')]);
    $router->post('/api/v1/hr/leaves/{id}/reject', [ApiLeaveController::class, 'reject'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave.reject')]);
    $router->post('/api/v1/hr/leaves/{id}/request-info', [ApiLeaveController::class, 'requestInfo'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('leave.approve')]);
    $router->get('/api/v1/hr/leave-qualifications', [ApiLeaveController::class, 'hrQualifications'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('leave_qualifications.verify')]);

    // Group: Help & Support and Confidential Workplace Complaints
    $router->get('/support', [\App\Controllers\SupportController::class, 'index'], [AuthMiddleware::class, new \Core\PermissionMiddleware('support.view_own')]);
    $router->get('/support/request', [\App\Controllers\SupportController::class, 'createRequestForm'], [AuthMiddleware::class, new \Core\PermissionMiddleware('support.create')]);
    $router->post('/support/request', [\App\Controllers\SupportController::class, 'storeRequest'], [AuthMiddleware::class, CsrfMiddleware::class, new \Core\PermissionMiddleware('support.create')]);
    $router->get('/support/complaint', [\App\Controllers\SupportController::class, 'createComplaintForm'], [AuthMiddleware::class, new \Core\PermissionMiddleware('support.create')]);
    $router->post('/support/complaint', [\App\Controllers\SupportController::class, 'storeComplaint'], [AuthMiddleware::class, CsrfMiddleware::class, new \Core\PermissionMiddleware('support.create')]);
    $router->get('/support/attachments/{id}', [\App\Controllers\SupportController::class, 'downloadAttachment'], [AuthMiddleware::class]);
    $router->get('/support/{id}', [\App\Controllers\SupportController::class, 'show'], [AuthMiddleware::class, new \Core\PermissionMiddleware('support.view_own')]);
    $router->post('/support/{id}/reply', [\App\Controllers\SupportController::class, 'reply'], [AuthMiddleware::class, CsrfMiddleware::class, new \Core\PermissionMiddleware('support.reply_own')]);
    $router->post('/support/{id}/reopen', [\App\Controllers\SupportController::class, 'reopen'], [AuthMiddleware::class, CsrfMiddleware::class, new \Core\PermissionMiddleware('support.reply_own')]);
    $router->post('/support/{id}/close', [\App\Controllers\SupportController::class, 'confirmClose'], [AuthMiddleware::class, CsrfMiddleware::class, new \Core\PermissionMiddleware('support.reply_own')]);

    // Group: HR Employee Support Inbox (HR Operations + Escalated COI Oversight for Admin Governance)
    $router->get('/hr/support', [\App\Controllers\HrSupportController::class, 'index'], [AuthMiddleware::class, $workforceRoles]);
    $router->get('/hr/support/handlers', [\App\Controllers\HrSupportController::class, 'handlers'], [AuthMiddleware::class, $adminOnly, new \Core\PermissionMiddleware('support.manage_handlers')]);
    $router->post('/hr/support/handlers', [\App\Controllers\HrSupportController::class, 'updateHandler'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('support.manage_handlers')]);
    $router->get('/hr/support/{id}', [\App\Controllers\HrSupportController::class, 'show'], [AuthMiddleware::class, $workforceRoles]);
    $router->post('/hr/support/{id}/respond', [\App\Controllers\HrSupportController::class, 'respond'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class]);
    $router->post('/hr/support/{id}/assign', [\App\Controllers\HrSupportController::class, 'assign'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class]);
    $router->post('/hr/support/{id}/status', [\App\Controllers\HrSupportController::class, 'updateStatus'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class]);

    // Group: HR-to-Admin Help & Support Center (Strictly HR Own-Scope)
    $router->get('/hr/help', [\App\Controllers\HrAdminSupportController::class, 'index'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('hr_support.view_own')]);
    $router->get('/hr/help/create', [\App\Controllers\HrAdminSupportController::class, 'create'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('hr_support.submit')]);
    $router->post('/hr/help/tickets', [\App\Controllers\HrAdminSupportController::class, 'store'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('hr_support.submit')]);
    $router->get('/hr/help/attachments/{id}', [\App\Controllers\HrAdminSupportController::class, 'downloadAttachment'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('hr_support.view_own')]);
    $router->get('/hr/help/tickets/{ref}', [\App\Controllers\HrAdminSupportController::class, 'show'], [AuthMiddleware::class, $hrOnly, new \Core\PermissionMiddleware('hr_support.view_own')]);
    $router->post('/hr/help/tickets/{ref}/reply', [\App\Controllers\HrAdminSupportController::class, 'reply'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('hr_support.reply_own')]);
    $router->post('/hr/help/tickets/{ref}/confirm-resolution', [\App\Controllers\HrAdminSupportController::class, 'confirmResolution'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('hr_support.reply_own')]);
    $router->post('/hr/help/tickets/{ref}/reopen', [\App\Controllers\HrAdminSupportController::class, 'reopen'], [AuthMiddleware::class, $hrOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('hr_support.reply_own')]);

    // Group: Admin Support Management Inbox (Strictly Admin Only + Internal Note Isolation)
    $router->get('/admin/support', [\App\Controllers\AdminSupportController::class, 'index'], [AuthMiddleware::class, $adminOnly, new \Core\PermissionMiddleware('hr_support.admin_inbox')]);
    $router->get('/admin/support/attachments/{id}', [\App\Controllers\AdminSupportController::class, 'downloadAttachment'], [AuthMiddleware::class, $adminOnly, new \Core\PermissionMiddleware('hr_support.admin_inbox')]);
    $router->get('/admin/support/tickets/{ref}', [\App\Controllers\AdminSupportController::class, 'show'], [AuthMiddleware::class, $adminOnly, new \Core\PermissionMiddleware('hr_support.admin_inbox')]);
    $router->post('/admin/support/tickets/{ref}/assign', [\App\Controllers\AdminSupportController::class, 'assign'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('hr_support.admin_manage')]);
    $router->post('/admin/support/tickets/{ref}/triage', [\App\Controllers\AdminSupportController::class, 'updateTriage'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('hr_support.admin_manage')]);
    $router->post('/admin/support/tickets/{ref}/respond', [\App\Controllers\AdminSupportController::class, 'respond'], [AuthMiddleware::class, $adminOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('hr_support.admin_manage')]);

    // Group: HR Announcements Management System (HR Role + Explicit Permission Governance)
    $router->get('/hr/announcements', [\App\Controllers\HrAnnouncementController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('announcements.view')]);
    $router->get('/hr/announcements/create', [\App\Controllers\HrAnnouncementController::class, 'create'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('announcements.create')]);
    $router->post('/hr/announcements', [\App\Controllers\HrAnnouncementController::class, 'store'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware('announcements.create')]);
    $router->get('/hr/announcements/{id}', [\App\Controllers\HrAnnouncementController::class, 'show'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('announcements.view')]);
    $router->get('/hr/announcements/{id}/edit', [\App\Controllers\HrAnnouncementController::class, 'edit'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware(['announcements.edit_own', 'announcements.manage_all'])]);
    $router->post('/hr/announcements/{id}/edit', [\App\Controllers\HrAnnouncementController::class, 'update'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.edit_own', 'announcements.manage_all'])]);
    $router->post('/hr/announcements/{id}/publish', [\App\Controllers\HrAnnouncementController::class, 'publish'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.publish', 'announcements.manage_all'])]);
    $router->post('/hr/announcements/{id}/schedule', [\App\Controllers\HrAnnouncementController::class, 'schedule'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.schedule', 'announcements.manage_all'])]);
    $router->post('/hr/announcements/{id}/cancel-schedule', [\App\Controllers\HrAnnouncementController::class, 'cancelSchedule'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.schedule', 'announcements.manage_all'])]);
    $router->post('/hr/announcements/{id}/archive', [\App\Controllers\HrAnnouncementController::class, 'archive'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.archive', 'announcements.manage_all'])]);
    $router->post('/hr/announcements/{id}/delete', [\App\Controllers\HrAnnouncementController::class, 'deleteDraft'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.delete_draft', 'announcements.manage_all'])]);
    $router->get('/hr/announcements/{id}/attachments/{attachmentId}', [\App\Controllers\HrAnnouncementController::class, 'downloadAttachment'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('announcements.view')]);

    // Group: Employee Announcements Feed & Read Tracking (Strictly Employee Audience-Scoped)
    $router->get('/employee/announcements', [\App\Controllers\EmployeeAnnouncementController::class, 'index'], [AuthMiddleware::class, $employeeOnly, new \Core\PermissionMiddleware('announcements.feed')]);
    $router->get('/employee/announcements/{id}', [\App\Controllers\EmployeeAnnouncementController::class, 'show'], [AuthMiddleware::class, $employeeOnly, new \Core\PermissionMiddleware('announcements.feed')]);
    $router->post('/employee/announcements/{id}/read', [\App\Controllers\EmployeeAnnouncementController::class, 'markRead'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('announcements.feed')]);
    $router->get('/employee/announcements/{id}/attachments/{attachmentId}', [\App\Controllers\EmployeeAnnouncementController::class, 'downloadAttachment'], [AuthMiddleware::class, $employeeOnly, new \Core\PermissionMiddleware('announcements.feed')]);

    // Group: REST API v1 — Announcements Management (HR) & Employee Announcements
    $router->get('/api/v1/announcements', [\App\Controllers\Api\AnnouncementController::class, 'index'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('announcements.view')]);
    $router->post('/api/v1/announcements', [\App\Controllers\Api\AnnouncementController::class, 'store'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware('announcements.create')]);
    $router->get('/api/v1/announcements/{id}', [\App\Controllers\Api\AnnouncementController::class, 'show'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware('announcements.view')]);
    $router->put('/api/v1/announcements/{id}', [\App\Controllers\Api\AnnouncementController::class, 'update'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.edit_own', 'announcements.manage_all'])]);
    $router->post('/api/v1/announcements/{id}', [\App\Controllers\Api\AnnouncementController::class, 'update'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.edit_own', 'announcements.manage_all'])]);
    $router->delete('/api/v1/announcements/{id}', [\App\Controllers\Api\AnnouncementController::class, 'deleteDraft'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.delete_draft', 'announcements.manage_all'])]);
    $router->post('/api/v1/announcements/{id}/publish', [\App\Controllers\Api\AnnouncementController::class, 'publish'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.publish', 'announcements.manage_all'])]);
    $router->post('/api/v1/announcements/{id}/schedule', [\App\Controllers\Api\AnnouncementController::class, 'schedule'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.schedule', 'announcements.manage_all'])]);
    $router->post('/api/v1/announcements/{id}/cancel-schedule', [\App\Controllers\Api\AnnouncementController::class, 'cancelSchedule'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.schedule', 'announcements.manage_all'])]);
    $router->post('/api/v1/announcements/{id}/archive', [\App\Controllers\Api\AnnouncementController::class, 'archive'], [AuthMiddleware::class, $workforceRoles, CsrfMiddleware::class, new \Core\PermissionMiddleware(['announcements.archive', 'announcements.manage_all'])]);
    $router->get('/api/v1/announcements/{id}/statistics', [\App\Controllers\Api\AnnouncementController::class, 'statistics'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware(['announcements.stats_own', 'announcements.stats_all', 'announcements.manage_all'])]);
    $router->get('/api/v1/announcements/{id}/reads', [\App\Controllers\Api\AnnouncementController::class, 'reads'], [AuthMiddleware::class, $workforceRoles, new \Core\PermissionMiddleware(['announcements.stats_own', 'announcements.stats_all', 'announcements.manage_all'])]);

    $router->get('/api/v1/employee/announcements', [\App\Controllers\Api\EmployeeAnnouncementController::class, 'index'], [AuthMiddleware::class, $employeeOnly, new \Core\PermissionMiddleware('announcements.feed')]);
    $router->get('/api/v1/employee/announcements/unread-count', [\App\Controllers\Api\EmployeeAnnouncementController::class, 'unreadCount'], [AuthMiddleware::class, $employeeOnly, new \Core\PermissionMiddleware('announcements.feed')]);
    $router->get('/api/v1/employee/announcements/{id}', [\App\Controllers\Api\EmployeeAnnouncementController::class, 'show'], [AuthMiddleware::class, $employeeOnly, new \Core\PermissionMiddleware('announcements.feed')]);
    $router->post('/api/v1/employee/announcements/{id}/read', [\App\Controllers\Api\EmployeeAnnouncementController::class, 'markRead'], [AuthMiddleware::class, $employeeOnly, CsrfMiddleware::class, new \Core\PermissionMiddleware('announcements.feed')]);
    $router->get('/api/v1/employee/announcements/{id}/attachments/{attachmentId}', [\App\Controllers\Api\EmployeeAnnouncementController::class, 'downloadAttachment'], [AuthMiddleware::class, $employeeOnly, new \Core\PermissionMiddleware('announcements.feed')]);

    // 4. Dispatch Request through the Router
    $router->dispatch();

} catch (Throwable $e) {
    // 5. Uncaught Application Exception Handling
    // JSON envelope for /api/* and JSON clients, HTML otherwise; details only when APP_ENV=development.
    render_server_error($e);
}
