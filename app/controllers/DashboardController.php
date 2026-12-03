<?php
/**
 * Dashboard & Protected Resource Demonstrator Controller
 * Enforces role boundaries and employee record ownership verification
 * Employee HRIS & Leave Management System
 */

namespace App\Controllers;

use Core\Controller;
use Core\Database;
use Core\ServerDataTable;
use Core\Session;
use PDO;

class DashboardController extends Controller
{
    private PDO $pdo;
    private ?\App\Models\Notification $notificationModel;
    private ?\App\Models\Leave $leaveModel;
    private ?\App\Models\SupportTicket $supportModel;
    private ?\App\Infrastructure\Persistence\Announcement\MySqlAnnouncementRepository $announcementRepo;

    public function __construct(
        ?PDO $pdo = null,
        ?\App\Models\Notification $notificationModel = null,
        ?\App\Models\Leave $leaveModel = null,
        ?\App\Models\SupportTicket $supportModel = null,
        ?\App\Infrastructure\Persistence\Announcement\MySqlAnnouncementRepository $announcementRepo = null
    ) {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
        $this->notificationModel = $notificationModel;
        $this->leaveModel = $leaveModel;
        $this->supportModel = $supportModel;
        $this->announcementRepo = $announcementRepo;
    }

    private function getNotificationModel(): \App\Models\Notification
    {
        if ($this->notificationModel === null) {
            $this->notificationModel = new \App\Models\Notification($this->pdo);
        }
        return $this->notificationModel;
    }

    private function getLeaveModel(): \App\Models\Leave
    {
        if ($this->leaveModel === null) {
            $this->leaveModel = new \App\Models\Leave($this->pdo);
        }
        return $this->leaveModel;
    }

    private function getSupportModel(): \App\Models\SupportTicket
    {
        if ($this->supportModel === null) {
            $this->supportModel = new \App\Models\SupportTicket($this->pdo);
        }
        return $this->supportModel;
    }

    /**
     * Resolve a safe internal destination path and action label from notification metadata.
     *
     * @param array<string, mixed> $notification
     * @return array{path: string, label: string}|null
     */
    public static function resolveNotificationDestination(array $notification): ?array
    {
        $eventType = trim((string)($notification['event_type'] ?? ''));
        $entityId = isset($notification['entity_id']) ? (int)$notification['entity_id'] : 0;

        $leaveEvents = [
            \App\Realtime\EventAuthorizer::LEAVE_CREATED,
            \App\Realtime\EventAuthorizer::LEAVE_APPROVED,
            \App\Realtime\EventAuthorizer::LEAVE_REJECTED,
        ];
        if (in_array($eventType, $leaveEvents, true) && $entityId > 0) {
            return [
                'path'  => '/leaves/' . $entityId,
                'label' => 'View request',
            ];
        }

        if ($eventType === \App\Realtime\EventAuthorizer::PROFILE_UPDATED) {
            return [
                'path'  => '/employee/profile',
                'label' => 'View profile',
            ];
        }

        if ($eventType === \App\Realtime\EventAuthorizer::CORRECTION_REQUESTED) {
            return [
                'path'  => '/hr/correction-requests',
                'label' => 'Review request',
            ];
        }

        if (
            $eventType === \App\Realtime\EventAuthorizer::CORRECTION_APPROVED
            || $eventType === \App\Realtime\EventAuthorizer::CORRECTION_REJECTED
        ) {
            return [
                'path'  => '/employee/profile#correction-requests',
                'label' => 'View request',
            ];
        }

        $supportEvents = [
            \App\Realtime\EventAuthorizer::SUPPORT_SUBMITTED,
            \App\Realtime\EventAuthorizer::SUPPORT_HR_RESPONDED,
            \App\Realtime\EventAuthorizer::SUPPORT_INFO_REQUESTED,
            \App\Realtime\EventAuthorizer::SUPPORT_EMPLOYEE_REPLIED,
            \App\Realtime\EventAuthorizer::SUPPORT_STATUS_CHANGED,
            \App\Realtime\EventAuthorizer::SUPPORT_ASSIGNED,
            \App\Realtime\EventAuthorizer::SUPPORT_COMPLAINT_ALERT,
        ];
        if (in_array($eventType, $supportEvents, true)) {
            $role = function_exists('currentUserRole') ? strtolower((string)(currentUserRole() ?? 'employee')) : 'employee';
            $isStaff = in_array($role, ['hr', 'admin'], true);
            $prefix = $isStaff ? '/hr/support' : '/support';
            return [
                'path'  => $entityId > 0 ? $prefix . '/' . $entityId : $prefix,
                'label' => 'Open ticket',
            ];
        }

        $hrSupportEvents = [
            \App\Realtime\EventAuthorizer::HR_SUPPORT_SUBMITTED,
            \App\Realtime\EventAuthorizer::HR_SUPPORT_ADMIN_RESPONDED,
            \App\Realtime\EventAuthorizer::HR_SUPPORT_INFO_REQUESTED,
            \App\Realtime\EventAuthorizer::HR_SUPPORT_HR_REPLIED,
            \App\Realtime\EventAuthorizer::HR_SUPPORT_STATUS_CHANGED,
            \App\Realtime\EventAuthorizer::HR_SUPPORT_ASSIGNED,
            \App\Realtime\EventAuthorizer::HR_SUPPORT_REOPENED,
        ];
        if (in_array($eventType, $hrSupportEvents, true)) {
            $role = function_exists('currentUserRole') ? strtolower((string)(currentUserRole() ?? 'employee')) : 'employee';
            $base = $role === 'admin' ? '/admin/support' : '/hr/help';
            $notifText = trim((string)($notification['title'] ?? '')) . ' ' . trim((string)($notification['message'] ?? ''));
            $ticketRef = null;
            if (preg_match('/HR-SUP-\d{4}-[A-Z0-9]{8}/', $notifText, $match) === 1) {
                $ticketRef = $match[0];
            } elseif ($entityId > 0) {
                try {
                    $ticketRef = (new \App\Models\HrSupportTicket())->findRefById($entityId);
                } catch (\Throwable) {
                    $ticketRef = null;
                }
            }

            return [
                'path'  => $ticketRef !== null ? $base . '/tickets/' . rawurlencode($ticketRef) : $base,
                'label' => 'Open HR ticket',
            ];
        }

        if (
            $eventType === \App\Realtime\EventAuthorizer::ANNOUNCEMENT_PUBLISHED
            || $eventType === \App\Realtime\EventAuthorizer::ANNOUNCEMENT_URGENT
        ) {
            return [
                'path'  => $entityId > 0 ? '/employee/announcements/' . $entityId : '/employee/announcements',
                'label' => 'Read announcement',
            ];
        }

        return null;
    }

    /**
     * Administrator & HR Dashboard
     * Route: GET /hr/dashboard
     * Access: Administrator / HR Only
     */
    public function hrDashboard(): void
    {
        // Fetch real aggregated metrics in a single SQL round-trip (4 RTTs -> 1 RTT)
        $kpiRow = $this->pdo->query(
            "SELECT
                (SELECT COUNT(*) FROM employees WHERE employment_status = 'Active') AS total_employees,
                (SELECT COUNT(*) FROM departments) AS total_departments,
                (SELECT COUNT(*) FROM leave_requests WHERE status = 'Pending') AS pending_leaves,
                (SELECT COUNT(*) FROM positions) AS total_positions"
        )->fetch(PDO::FETCH_ASSOC) ?: [];
        $metrics = [
            'total_employees'   => (int)($kpiRow['total_employees'] ?? 0),
            'total_departments' => (int)($kpiRow['total_departments'] ?? 0),
            'pending_leaves'    => (int)($kpiRow['pending_leaves'] ?? 0),
            'total_positions'   => (int)($kpiRow['total_positions'] ?? 0),
        ];

        $supportOverview = [
            'total_open'               => 0,
            'show_confidential_metric' => false,
            'confidential_attention'   => 0,
        ];
        try {
            $hrUser = currentUser();
            if ($hrUser) {
                $supportModel = new \App\Models\SupportTicket($this->pdo);
                $supportHandlers = new \App\Models\SupportTicketHandler($this->pdo);
                $supportAccess = new \App\Services\SupportAccessService();
                $viewerCtx = $supportAccess->buildViewerContext($hrUser, $supportHandlers, $this->pdo);
                $supportOverview = $supportModel->getHrOverviewStats($viewerCtx);
            }
        } catch (\Throwable $e) {
            error_log('[HrDashboard::support] ' . $e->getMessage());
        }

        $hrAdminSupportStats = [
            'total'          => 0,
            'open'           => 0,
            'waiting_for_hr' => 0,
            'resolved'       => 0,
        ];
        try {
            $uid = (int)currentUserId();
            if ($uid > 0) {
                $hrAdminSupportStats = (new \App\Models\HrSupportTicket($this->pdo))->getHrUserSummaryStats($uid);
            }
        } catch (\Throwable $e) {
            error_log('[HrDashboard::hrAdminSupport] ' . $e->getMessage());
        }

        $announcementStats = [
            'total'     => 0,
            'draft'     => 0,
            'scheduled' => 0,
            'published' => 0,
            'archived'  => 0,
            'expired'   => 0,
        ];
        try {
            $uid = (int)currentUserId();
            $canManageAll = \Core\Permission::can('hr', 'announcements.manage_all');
            $announcementStats = (new \App\Infrastructure\Persistence\Announcement\MySqlAnnouncementRepository($this->pdo))
                ->getHrSummaryStats($uid, $canManageAll);
        } catch (\Throwable $e) {
            error_log('[HrDashboard::announcements] ' . $e->getMessage());
        }

        // Fetch recent active employees
        $recentEmployees = $this->pdo->query("
            SELECT e.employee_no, e.first_name, e.last_name, e.email, d.department_name, p.position_name, e.date_hired
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            WHERE e.employment_status = 'Active'
            ORDER BY e.id DESC
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        $this->view('dashboard.hr', [
            'pageTitle'           => 'HR Dashboard - Employee HRIS',
            'user'                => currentUser(),
            'metrics'             => $metrics,
            'supportOverview'     => $supportOverview,
            'hrAdminSupportStats' => $hrAdminSupportStats,
            'announcementStats'   => $announcementStats,
            'recentEmployees'     => $recentEmployees,
        ], 'hr');
    }

    /**
     * HR Employee Directory (Protected HR-Only Endpoint)
     * Route: GET /hr/employees
     * Access: Administrator / HR Only
     */
    public function hrEmployees(): void
    {
        $employees = $this->pdo->query("
            SELECT e.id, e.employee_no, e.first_name, e.last_name, e.email, d.department_name, p.position_name, e.employment_status
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            ORDER BY e.last_name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->json([
                'status'    => 'success',
                'role'      => currentUserRole(),
                'count'     => count($employees),
                'employees' => $employees,
            ]);
            return;
        }

        // Output demonstrator view
        $this->view('dashboard.hr_employees', [
            'pageTitle' => 'Employee Directory (HR Access) - Employee HRIS',
            'user'      => currentUser(),
            'employees' => $employees,
        ], null);
    }

    /**
     * Employee Self-Service Dashboard
     * Route: GET /employee/dashboard
     * Access: Employee Only
     */
    public function employeeDashboard(): void
    {
        $user = currentUser() ?: [];
        $employeeId = !empty($user['employee_id']) ? (int)$user['employee_id'] : 0;
        $userId = !empty($user['id']) ? (int)$user['id'] : 0;
        $leaveCycleYear = (int)date('Y');
        $todayDate = date('Y-m-d');

        $balances = [];
        $recentRequests = [];
        $upcomingApprovedLeaves = [];
        $recentNotifications = [];
        $unreadNotificationsCount = 0;
        $pendingRequestsCount = 0;
        $sectionErrors = [
            'profile'       => null,
            'balances'      => null,
            'requests'      => null,
            'upcoming'      => null,
            'notifications' => null,
            'support'       => null,
        ];

        if ($userId > 0) {
            try {
                $notifModel = $this->getNotificationModel();
                $rawNotifications = $notifModel->getByUser($userId, 3);
                foreach ($rawNotifications as $notif) {
                    $dest = self::resolveNotificationDestination($notif);
                    $notif['destination_path'] = $dest['path'] ?? null;
                    $notif['destination_label'] = $dest['label'] ?? null;
                    $recentNotifications[] = $notif;
                }
                $unreadNotificationsCount = max(0, $notifModel->getUnreadCount($userId));
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::notifications] ' . $e->getMessage());
                $recentNotifications = [];
                $unreadNotificationsCount = 0;
                $sectionErrors['notifications'] = 'Unable to load recent notifications right now.';
            }
        }

        $employeeRecord = ['id' => $employeeId];

        if ($employeeId > 0) {
            // 1. Synchronize latest employee identity fields
            try {
                $stmtEmp = $this->pdo->prepare("
                    SELECT e.*, d.department_name, p.position_name
                    FROM employees e
                    LEFT JOIN departments d ON e.department_id = d.id
                    LEFT JOIN positions p ON e.position_id = p.id
                    WHERE e.id = :emp_id
                    LIMIT 1
                ");
                $stmtEmp->execute(['emp_id' => $employeeId]);
                $empInfo = $stmtEmp->fetch(PDO::FETCH_ASSOC);
                if (is_array($empInfo)) {
                    $employeeRecord = $empInfo;
                    $fullName = trim(($empInfo['first_name'] ?? '') . ' ' . ($empInfo['last_name'] ?? ''));
                    if ($fullName !== '') {
                        $user['name'] = $fullName;
                    }
                    if (!empty($empInfo['employee_no'])) {
                        $user['employee_no'] = $empInfo['employee_no'];
                    }
                    if (!empty($empInfo['department_name'])) {
                        $user['department'] = $empInfo['department_name'];
                    }
                    if (!empty($empInfo['position_name'])) {
                        $user['position'] = $empInfo['position_name'];
                    }
                }
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::profile] ' . $e->getMessage());
                $sectionErrors['profile'] = 'Profile details may be out of date.';
            }

            $leaveModel = $this->getLeaveModel();

            // 2. Fetch employee's current-cycle leave balances
            try {
                $balances = $leaveModel->getBalancesByEmployee($employeeId, $leaveCycleYear);
                $balances = $this->filterVisibleEmployeeBalances($employeeRecord, $balances, $leaveCycleYear, $todayDate);
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::balances] ' . $e->getMessage());
                $balances = [];
                $sectionErrors['balances'] = 'Unable to load leave balances right now.';
            }

            // 3. Fetch accurate total pending count across all employee requests
            try {
                $pendingRequestsCount = max(0, $leaveModel->countPendingByEmployee($employeeId));
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::pendingCount] ' . $e->getMessage());
                $pendingRequestsCount = 0;
            }

            // 4. Fetch latest 3 leave requests belonging strictly to this employee
            try {
                $recentRequests = $leaveModel->getRecentByEmployee($employeeId, 3);
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::requests] ' . $e->getMessage());
                $recentRequests = [];
                $sectionErrors['requests'] = 'Unable to load recent leave requests right now.';
            }

            // 5. Fetch upcoming approved leave requests sorted by nearest start date
            try {
                $upcomingApprovedLeaves = $leaveModel->getUpcomingApprovedByEmployee($employeeId, $todayDate, 3);
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::upcoming] ' . $e->getMessage());
                $upcomingApprovedLeaves = [];
                $sectionErrors['upcoming'] = 'Unable to load upcoming approved leave right now.';
            }
        }

        // 6. Fetch compact non-sensitive Help & Support summary for dashboard preview
        $supportSummary = [
            'open_count'     => 0,
            'recent_tickets' => [],
        ];
        if ($employeeId !== null && $employeeId > 0) {
            try {
                $supportModel = $this->getSupportModel();
                $supportAccess = new \App\Services\SupportAccessService();
                $recentRaw = $supportModel->getRecentByEmployee($employeeId, 3);
                $supportSummary = [
                    'open_count'     => $supportModel->countOpenByEmployee($employeeId),
                    'recent_tickets' => array_map(
                        static fn (array $row): array => $supportAccess->maskForDashboard($row),
                        $recentRaw
                    ),
                ];
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::support] ' . $e->getMessage());
                $sectionErrors['support'] = 'Unable to load support requests right now.';
            }
        }

        // 7. Fetch max 3 targeted published announcements for Employee Dashboard preview (Phase 5.2)
        // Strictly does NOT record read receipts on dashboard preview.
        $recentAnnouncements = [];
        $unreadAnnouncementsCount = 0;
        if (
            $employeeId > 0
            && ($this->announcementRepo !== null || $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql')
        ) {
            try {
                $annRepo = $this->announcementRepo
                    ?? new \App\Infrastructure\Persistence\Announcement\MySqlAnnouncementRepository($this->pdo);
                $empDeptId = isset($employeeRecord['department_id']) && $employeeRecord['department_id'] !== null
                    ? (int)$employeeRecord['department_id']
                    : null;
                $empStatus = (string)($employeeRecord['employment_status'] ?? 'Active');
                $recentAnnouncements = $annRepo->getDashboardPreviewForEmployee($employeeId, $empDeptId, $empStatus, 3);
                $unreadAnnouncementsCount = $annRepo->countUnreadForEmployee($employeeId, $empDeptId, $empStatus);
            } catch (\Throwable $e) {
                error_log('[EmployeeDashboard::announcements] ' . $e->getMessage());
            }
        }

        $this->view('dashboard.employee', [
            'pageTitle'                => 'Employee Dashboard',
            'user'                     => $user,
            'leaveCycleYear'           => $leaveCycleYear,
            'balances'                 => $balances,
            'requests'                 => $recentRequests,
            'pendingLeaves'            => $recentRequests,
            'upcomingApprovedLeaves'   => $upcomingApprovedLeaves,
            'pendingRequestsCount'     => $pendingRequestsCount,
            'supportSummary'           => $supportSummary,
            'recentAnnouncements'      => $recentAnnouncements,
            'unreadAnnouncementsCount' => $unreadAnnouncementsCount,
            'recentNotifications'      => $recentNotifications,
            'unreadNotificationsCount' => $unreadNotificationsCount,
            'sectionErrors'            => $sectionErrors,
        ], 'hr');
    }

    /**
     * Employee Own Profile (Enforces Strict Ownership Verification)
     * Route: GET /employee/profile
     * Access: Employee Only (Restricted strictly to own record)
     */
    public function employeeProfile(): void
    {
        $user = currentUser();
        $myEmpId = $user['employee_id'] ?? null;

        // Security Check: Detect if user attempted to tamper with query parameter
        if (isset($_GET['emp_id'])) {
            $requestedEmpId = (int)$_GET['emp_id'];
            if ($requestedEmpId !== $myEmpId) {
                http_response_code(403);
                $this->view('errors.403', [
                    'pageTitle' => '403 Forbidden - Ownership Violation',
                    'message'   => 'Ownership Access Denied: You are not authorized to view another employee\'s private records (NFR-SEC-004).'
                ], null);
                return;
            }
        }

        // Fetch employee's own record from database
        $stmt = $this->pdo->prepare("
            SELECT e.*, d.department_name, p.position_name
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            WHERE e.id = :emp_id
            LIMIT 1
        ");
        $stmt->execute(['emp_id' => $myEmpId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($profile)) {
            $sessionUser = Session::get('user');
            if (is_array($sessionUser)) {
                $sessionUser['profile_picture'] = $profile['profile_picture'] ?? null;
                Session::set('user', $sessionUser);
                $user = $sessionUser;
            }
        }

        $empIdInt = is_array($profile) && !empty($profile['id']) ? (int)$profile['id'] : (int)$myEmpId;
        $tenure = \App\Services\EmployeeTenureCalculator::calculate(is_array($profile) ? ($profile['date_hired'] ?? null) : null);
        $avatarUrl = \App\Services\ProfilePictureService::avatarUrl(
            $empIdInt > 0 ? $empIdInt : null,
            is_array($profile) ? ($profile['profile_picture'] ?? null) : null
        );

        $emergencyContacts = [];
        try {
            if ($empIdInt > 0) {
                $emergencyContacts = (new \App\Models\EmergencyContact($this->pdo))->getByEmployee($empIdInt);
            }
        } catch (\Throwable $e) {
            error_log('[DashboardController::employeeProfile] Emergency contacts query skipped: ' . $e->getMessage());
        }

        $employmentHistory = [];
        $lastPromotion = null;
        try {
            if ($empIdInt > 0) {
                $historyModel = new \App\Models\EmploymentHistory($this->pdo);
                $employmentHistory = $historyModel->getByEmployee($empIdInt);
                $lastPromotion = $historyModel->getLastPromotion($empIdInt);
            }
        } catch (\Throwable $e) {
            error_log('[DashboardController::employeeProfile] Employment history query skipped: ' . $e->getMessage());
        }

        $allCorrectionRequests = [];
        try {
            if ($empIdInt > 0) {
                $allCorrectionRequests = (new \App\Models\ProfileCorrectionRequest($this->pdo))->getByEmployee($empIdInt);
            }
        } catch (\Throwable $e) {
            error_log('[DashboardController::employeeProfile] Correction requests query skipped: ' . $e->getMessage());
        }

        $corrState = ServerDataTable::fromRequest($_GET, [
            'table_id'         => 'emp-profile-corrections',
            'base_url'         => '/employee/profile',
            'fragment'         => 'correction-requests',
            'page_param'       => 'corr_page',
            'per_page_param'   => 'corr_per_page',
            'search_param'     => 'corr_q',
            'sort_param'       => 'corr_sort',
            'dir_param'        => 'corr_dir',
            'default_per_page' => ServerDataTable::DEFAULT_PER_PAGE,
            'default_sort'     => 'created_at',
            'default_dir'      => 'desc',
            'allowed_sorts'    => [
                'field'      => 'field_label',
                'status'     => 'status',
                'created_at' => 'created_at',
            ],
        ]);
        $correctionsDt = ServerDataTable::paginateArray(
            $allCorrectionRequests,
            $corrState,
            ['field_label', 'field_name', 'current_display', 'requested_display', 'reason', 'status', 'decision_reason']
        );
        $correctionRequests = $correctionsDt['rows'];

        $departments = [];
        $positions = [];
        try {
            $departments = $this->pdo->query("SELECT id, department_name FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $positions = $this->pdo->query("SELECT id, position_name, department_id FROM positions ORDER BY position_name ASC")->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('[DashboardController::employeeProfile] Org lookup query skipped: ' . $e->getMessage());
        }

        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            $this->json([
                'status'  => 'success',
                'profile' => $profile,
                'tenure'  => $tenure,
            ]);
            return;
        }

        $formErrors = Session::getFlash('profile_form_errors', []);
        $formOld    = Session::getFlash('profile_form_old', []);
        $activeForm = Session::getFlash('profile_active_form', '');

        $trustedDevicesList = [];
        $trustedDeviceDays = 30;
        $stepUpQueuedReason = null;
        try {
            $tdService = new \App\Services\TrustedDeviceService();
            $trustedDevicesList = $tdService->listDevicesForDisplay((int)$user['id'], $tdService->readCookieFromRequest());
            $trustedDeviceDays = $tdService->trustDaysForRole((string)($user['role'] ?? 'employee'));
            $stepUpQueuedReason = (new \App\Models\UserAuthSecurityState())->getRequiredStepUpReason((int)$user['id']);
        } catch (\Throwable $e) {
            error_log('[DashboardController::employeeProfile] Trusted device summary skipped: ' . $e->getMessage());
        }

        $this->view('dashboard.employee_profile', [
            'pageTitle'               => 'My Profile',
            'user'                    => $user,
            'profile'                 => $profile ?: [],
            'avatarUrl'               => $avatarUrl,
            'avatarMaxBytes'          => (int)config('profile.avatar_max_bytes', 5 * 1024 * 1024),
            'tenure'                  => $tenure,
            'lastPromotion'           => $lastPromotion,
            'emergencyContacts'       => $emergencyContacts,
            'employmentHistory'       => $employmentHistory,
            'correctionRequests'      => $correctionRequests,
            'correctionsDt'           => $correctionsDt,
            'allowedCorrectionFields' => \App\Models\ProfileCorrectionRequest::getAllowedFields(),
            'departments'             => $departments,
            'positions'               => $positions,
            'civilStatuses'           => (array)config('profile.civil_statuses', []),
            'employmentTypes'         => (array)config('profile.employment_types', []),
            'relationships'           => \App\Models\EmergencyContact::VALID_RELATIONSHIPS,
            'formErrors'              => is_array($formErrors) ? $formErrors : [],
            'formOld'                 => is_array($formOld) ? $formOld : [],
            'activeForm'              => is_string($activeForm) ? $activeForm : '',
            'trustedDevices'          => $trustedDevicesList,
            'trustedDeviceDays'       => $trustedDeviceDays,
            'stepUpQueuedReason'      => $stepUpQueuedReason,
        ], 'hr');
    }

    /**
     * Employee Own Leave Balances (Enforces Strict Ownership)
     * Route: GET /employee/leave-balances
     * Access: Employee Only
     */
    public function employeeLeaveBalances(): void
    {
        $user = currentUser();
        $myEmpId = (int)($user['employee_id'] ?? 0);

        // Ownership enforcement against parameter spoofing
        if (isset($_GET['emp_id']) && (int)$_GET['emp_id'] !== $myEmpId) {
            http_response_code(403);
            $this->view('errors.403', [
                'pageTitle' => '403 Forbidden - Ownership Violation',
                'message'   => 'Ownership Access Denied: You cannot inspect another employee\'s leave balances.'
            ], null);
            return;
        }

        $year = !empty($_GET['year']) ? max(2000, min(2100, (int)$_GET['year'])) : (int)date('Y');
        $leaveModel = $this->getLeaveModel();
        $balances = $leaveModel->getBalancesByEmployee($myEmpId, $year);

        $balanceByTypeId = [];
        foreach ($balances as $bal) {
            $balanceByTypeId[(int)$bal['leave_type_id']] = $bal;
        }

        // Load employee profile for tenure/gender/SIL/SPIC eligibility rules
        $empStmt = $this->pdo->prepare("SELECT * FROM employees WHERE id = :id LIMIT 1");
        $empStmt->execute(['id' => $myEmpId]);
        $employee = $empStmt->fetch(PDO::FETCH_ASSOC) ?: ['id' => $myEmpId];

        // Pending days grouped per leave type for accurate Available vs Pending vs Used separation
        $pendingByType = [];
        $yearStart = sprintf('%04d-01-01', $year);
        $yearEnd = sprintf('%04d-12-31', $year);
        $pStmt = $this->pdo->prepare("
            SELECT leave_type_id, COALESCE(SUM(number_of_days), 0) AS pending_days
            FROM leave_requests
            WHERE employee_id = :emp_id
              AND status = 'Pending'
              AND start_date BETWEEN :ystart AND :yend
            GROUP BY leave_type_id
        ");
        $pStmt->execute([
            'emp_id' => $myEmpId,
            'ystart' => $yearStart,
            'yend'   => $yearEnd,
        ]);
        foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
            $pendingByType[(int)$pRow['leave_type_id']] = (int)round((float)$pRow['pending_days']);
        }

        $policyEngine = new \App\Services\LeavePolicyEngine($this->pdo);
        $allTypePolicies = $policyEngine->getAllTypesWithActivePolicies(true, date('Y-m-d'));

        $annualBenefits = [];
        $statutoryEvents = [];
        $companyEvents = [];
        $unpaidBenefits = [];
        $totalAllocatedPaid = 0;
        $totalUsedPaid = 0;
        $totalPendingPaid = 0;
        $totalAvailablePaid = 0;
        $totalConvertedPaid = 0;

        foreach ($allTypePolicies as $tp) {
            $ltId = (int)$tp['id'];
            $model = (string)($tp['entitlement_model'] ?? 'annual');
            $code = strtoupper(trim((string)($tp['leave_code'] ?? '')));
            $bal = $balanceByTypeId[$ltId] ?? null;
            $pendingDays = $pendingByType[$ltId] ?? 0;
            $elig = $policyEngine->evaluateEmployeeTypeEligibility($employee, $tp, $year, date('Y-m-d'));

            if ($model === 'annual') {
                $alloc = $bal !== null ? (int)$bal['allocated_days'] : 0;
                $used = $bal !== null ? (int)$bal['used_days'] : 0;
                $converted = $bal !== null ? (int)round((float)($bal['converted_days'] ?? 0)) : 0;
                $expired = $bal !== null ? (int)round((float)($bal['expired_days'] ?? 0)) : 0;
                $remaining = $bal !== null ? (int)$bal['remaining_days'] : 0;

                if (empty($elig['eligible']) && $used === 0 && $pendingDays === 0 && $converted === 0) {
                    continue;
                }

                $statusLabel = (string)($elig['status'] ?? 'Available');
                if ($elig['eligible']) {
                    if ($bal === null) {
                        $statusLabel = \App\Services\LeavePolicyEngine::STATUS_NOT_ALLOCATED;
                    } elseif ($remaining <= 0) {
                        $statusLabel = \App\Services\LeavePolicyEngine::STATUS_FULLY_USED;
                    } elseif ($alloc > 0 && $remaining <= max(1, (int)floor($alloc * 0.25))) {
                        $statusLabel = \App\Services\LeavePolicyEngine::STATUS_LOW_BALANCE;
                    } else {
                        $statusLabel = \App\Services\LeavePolicyEngine::STATUS_AVAILABLE;
                    }
                }

                $entry = [
                    'type'           => $tp,
                    'balance'        => $bal,
                    'allocated_days' => $alloc,
                    'used_days'      => $used,
                    'pending_days'   => $pendingDays,
                    'converted_days' => $converted,
                    'expired_days'   => $expired,
                    'remaining_days' => $remaining,
                    'eligibility'    => $elig,
                    'status_label'   => $statusLabel,
                ];
                $annualBenefits[] = $entry;

                if (!empty($tp['is_paid'])) {
                    $totalAllocatedPaid += $alloc;
                    $totalUsedPaid += $used;
                    $totalPendingPaid += $pendingDays;
                    $totalAvailablePaid += $remaining;
                    $totalConvertedPaid += $converted;
                }
            } elseif ($model === 'event_based') {
                if (empty($elig['eligible'])) {
                    continue;
                }
                $item = [
                    'type'         => $tp,
                    'pending_days' => $pendingDays,
                    'eligibility'  => $elig,
                    'paternity_deliveries_used' => $code === 'PATERNITY' ? $policyEngine->countPaternityDeliveries($myEmpId, $ltId) : null,
                ];
                if (($tp['classification'] ?? 'Company') === 'Statutory') {
                    $statutoryEvents[] = $item;
                } else {
                    $companyEvents[] = $item;
                }
            } elseif ($model === 'unpaid') {
                $unpaidBenefits[] = [
                    'type'         => $tp,
                    'pending_days' => $pendingDays,
                    'eligibility'  => $elig,
                ];
            }
        }

        $eventEntitlements = $leaveModel->getEventEntitlementsByEmployee($myEmpId);
        $qualifications = $leaveModel->getQualificationsByEmployee($myEmpId);
        $unpaidSummary = $leaveModel->getUnpaidLeaveSummaryByEmployee($myEmpId, $year);

        $ledgerService = new \App\Services\LeaveLedgerService($this->pdo);
        $allLedgerTransactions = $ledgerService->getHistoryByEmployee($myEmpId, $year, true, 500);

        $ledgerState = ServerDataTable::fromRequest($_GET, [
            'table_id'         => 'emp-balance-ledger',
            'base_url'         => '/employee/leave-balances',
            'fragment'         => 'balance-activity',
            'page_param'       => 'ledger_page',
            'per_page_param'   => 'ledger_per_page',
            'search_param'     => 'ledger_q',
            'sort_param'       => 'ledger_sort',
            'dir_param'        => 'ledger_dir',
            'default_per_page' => ServerDataTable::DEFAULT_PER_PAGE,
            'default_sort'     => 'created_at',
            'default_dir'      => 'desc',
            'allowed_sorts'    => [
                'created_at'       => 'created_at',
                'leave_name'       => 'leave_name',
                'transaction_type' => 'transaction_type',
                'days_delta'       => 'days_delta',
            ],
            'preserve_params'  => [
                'year'            => $year,
                'policy_page'     => $_GET['policy_page'] ?? null,
                'policy_per_page' => $_GET['policy_per_page'] ?? null,
                'policy_q'        => $_GET['policy_q'] ?? null,
                'policy_sort'     => $_GET['policy_sort'] ?? null,
                'policy_dir'      => $_GET['policy_dir'] ?? null,
            ],
        ]);
        $ledgerDt = ServerDataTable::paginateArray(
            $allLedgerTransactions,
            $ledgerState,
            ['leave_name', 'transaction_type', 'remarks', 'conversion_reference', 'created_at']
        );
        $ledgerTransactions = $ledgerDt['rows'];
        $ledgerLatestTimestamp = !empty($allLedgerTransactions[0]['created_at']) ? (string)$allLedgerTransactions[0]['created_at'] : null;
        $ledgerHasAny = !empty($allLedgerTransactions);
        $ledgerExpanded = isset($_GET['ledger_page']) || isset($_GET['ledger_per_page']) || isset($_GET['ledger_q']) || isset($_GET['ledger_sort']);

        $policyState = ServerDataTable::fromRequest($_GET, [
            'table_id'         => 'emp-policy-reference',
            'base_url'         => '/employee/leave-balances',
            'fragment'         => 'policy-reference',
            'page_param'       => 'policy_page',
            'per_page_param'   => 'policy_per_page',
            'search_param'     => 'policy_q',
            'sort_param'       => 'policy_sort',
            'dir_param'        => 'policy_dir',
            'default_per_page' => ServerDataTable::DEFAULT_PER_PAGE,
            'default_sort'     => 'leave_name',
            'default_dir'      => 'asc',
            'allowed_sorts'    => [
                'leave_name'         => 'leave_name',
                'classification'     => 'classification',
                'entitlement_model'  => 'entitlement_model',
                'default_days'       => 'default_days',
                'min_service_months' => 'min_service_months',
            ],
            'preserve_params'  => [
                'year'            => $year,
                'ledger_page'     => $_GET['ledger_page'] ?? null,
                'ledger_per_page' => $_GET['ledger_per_page'] ?? null,
                'ledger_q'        => $_GET['ledger_q'] ?? null,
                'ledger_sort'     => $_GET['ledger_sort'] ?? null,
                'ledger_dir'      => $_GET['ledger_dir'] ?? null,
            ],
        ]);
        $policyDt = ServerDataTable::paginateArray(
            $allTypePolicies,
            $policyState,
            ['leave_name', 'leave_code', 'classification', 'entitlement_model', 'legal_reference', 'description']
        );

        $pendingRequestsAll = $leaveModel->getAllRequests('Pending', $myEmpId, 50);
        $pendingRequestsPreview = array_slice($pendingRequestsAll, 0, 3);

        // Render full HTML view when requested by browser
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') && !isset($_GET['format'])) {
            $this->view('dashboard.employee_balances', [
                'pageTitle'              => 'My Leave Balances',
                'user'                   => $user,
                'employee'               => $employee,
                'balances'               => $balances,
                'year'                   => $year,
                'annualBenefits'         => $annualBenefits,
                'statutoryEvents'        => $statutoryEvents,
                'companyEvents'          => $companyEvents,
                'unpaidBenefits'         => $unpaidBenefits,
                'eventEntitlements'      => $eventEntitlements,
                'qualifications'         => $qualifications,
                'unpaidSummary'          => $unpaidSummary,
                'ledgerTransactions'     => $ledgerTransactions,
                'ledgerDt'               => $ledgerDt,
                'ledgerLatestTimestamp'  => $ledgerLatestTimestamp,
                'ledgerHasAny'           => $ledgerHasAny,
                'ledgerExpanded'         => $ledgerExpanded,
                'pendingRequestsPreview' => $pendingRequestsPreview,
                'pendingRequestsTotal'   => count($pendingRequestsAll),
                'allTypePolicies'        => $policyDt['rows'],
                'policyDt'               => $policyDt,
                'overviewMetrics'        => [
                    'allocated_paid' => $totalAllocatedPaid,
                    'used_paid'      => $totalUsedPaid,
                    'pending_paid'   => $totalPendingPaid,
                    'available_paid' => $totalAvailablePaid,
                    'converted_paid' => $totalConvertedPaid,
                ],
            ], 'hr');
            return;
        }

        $this->json([
            'status'             => 'success',
            'employee_no'        => $user['employee_no'] ?? null,
            'year'               => $year,
            'balances'           => $this->filterVisibleEmployeeBalances($employee, $balances, $year, date('Y-m-d')),
            'unpaid_summary'     => $unpaidSummary,
            'event_entitlements' => $eventEntitlements,
            'ledger'             => $allLedgerTransactions,
        ]);
    }

    /**
     * Filter an employee's balance rows to leave types currently applicable to them.
     * Hides VL-offset SIL, unverified Solo Parent, and other ineligible zero-usage rows.
     *
     * @param array<string, mixed> $employee
     * @param array<int, array<string, mixed>> $balances
     * @return array<int, array<string, mixed>>
     */
    private function filterVisibleEmployeeBalances(
        array $employee,
        array $balances,
        int $year,
        string $asOfDate
    ): array {
        if ($balances === []) {
            return [];
        }

        $policyMap = [];
        try {
            $policyEngine = new \App\Services\LeavePolicyEngine($this->pdo);
            foreach ($policyEngine->getAllTypesWithActivePolicies(false, $asOfDate) as $tp) {
                $policyMap[(int)$tp['id']] = $tp;
            }
        } catch (\Throwable $e) {
            error_log('[DashboardController::filterVisibleEmployeeBalances] ' . $e->getMessage());
            $policyEngine = null;
        }

        $visible = [];
        foreach ($balances as $bal) {
            $used = (int)($bal['used_days'] ?? 0);
            $converted = (int)round((float)($bal['converted_days'] ?? 0));
            if ($used > 0 || $converted > 0) {
                $visible[] = $bal;
                continue;
            }

            $rowStatus = (string)($bal['eligibility_status'] ?? 'Available');
            $silOffset = !empty($bal['sil_credited_from_vl']) || $rowStatus === 'CreditedViaVL';
            if ($silOffset || in_array($rowStatus, ['PendingVerification', 'Ineligible'], true)) {
                continue;
            }

            $ltId = (int)($bal['leave_type_id'] ?? 0);
            if ($policyEngine !== null && isset($policyMap[$ltId])) {
                $tp = $policyMap[$ltId];
                if (($tp['status'] ?? 'Active') !== 'Active') {
                    continue;
                }
                $elig = $policyEngine->evaluateEmployeeTypeEligibility($employee, $tp, $year, $asOfDate);
                if (empty($elig['eligible'])) {
                    continue;
                }
            }

            $visible[] = $bal;
        }

        return $visible;
    }

    /**
     * Employee Own Leave Requests (Enforces Strict Ownership)
     * Route: GET /employee/leave-requests
     * Access: Employee Only
     */
    public function employeeLeaveRequests(): void
    {
        $user = currentUser();
        $myEmpId = (int)($user['employee_id'] ?? 0);

        // Ownership enforcement against parameter spoofing
        if (isset($_GET['emp_id']) && (int)$_GET['emp_id'] !== $myEmpId) {
            http_response_code(403);
            $this->view('errors.403', [
                'pageTitle' => '403 Forbidden - Ownership Violation',
                'message'   => 'Ownership Access Denied: You cannot inspect another employee\'s leave requests.'
            ], null);
            return;
        }

        $leaveModel = $this->getLeaveModel();

        // Allowlisted server-side status filter (e.g. ?status=Pending from dashboard KPI link)
        $rawStatus = trim((string)($_GET['status'] ?? 'all'));
        $allowedStatuses = ['all', 'Pending', 'Approved', 'Rejected', 'Cancelled'];
        $initialStatus = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'all';
        $statusFilter = $initialStatus === 'all' ? null : $initialStatus;

        $dtState = ServerDataTable::fromRequest($_GET, [
            'table_id'         => 'emp-leave-requests',
            'base_url'         => '/employee/leave-requests',
            'default_per_page' => ServerDataTable::DEFAULT_PER_PAGE,
            'default_sort'     => 'id',
            'default_dir'      => 'desc',
            'allowed_sorts'    => [
                'id'             => 'lr.id',
                'leave_name'     => 'lt.leave_name',
                'start_date'     => 'lr.start_date',
                'number_of_days' => 'lr.number_of_days',
                'created_at'     => 'lr.created_at',
                'status'         => 'lr.status',
            ],
            'preserve_params'  => [
                'status' => $statusFilter,
            ],
        ]);

        $dt = $leaveModel->paginateRequests($statusFilter, $myEmpId, null, null, null, $dtState, true);
        $requests = $dt['rows'];
        $statusCounts = $leaveModel->countByStatusForEmployee($myEmpId);

        // Build chronological leave sequence using custom Linked List (Phase 11/13)
        $historyService = new \App\Services\LeaveHistorySequenceService();
        $historyChain = $myEmpId ? $historyService->buildEmployeeLeaveHistoryChain($myEmpId, 25) : new \App\Dsa\Structures\LinkedList();
        $historyArray = $historyService->getHistoryArray($historyChain);

        // Render full HTML view when requested by browser
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html') && !isset($_GET['format'])) {
            $this->view('dashboard.employee_requests', [
                'pageTitle'     => 'My Leave Requests',
                'user'          => $user,
                'requests'      => $requests,
                'dt'            => $dt,
                'statusCounts'  => $statusCounts,
                'historyArray'  => $historyArray,
                'initialStatus' => $initialStatus,
            ], 'hr');
            return;
        }

        $this->json([
            'status'      => 'success',
            'employee_no' => $user['employee_no'] ?? null,
            'requests'    => $requests,
            'pagination'  => [
                'total'       => $dt['total'],
                'page'        => $dt['page'],
                'per_page'    => $dt['per_page'],
                'total_pages' => $dt['total_pages'],
            ],
        ]);
    }
}
