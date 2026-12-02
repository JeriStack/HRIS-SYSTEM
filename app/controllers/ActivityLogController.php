<?php

/**
 * System Audit & Activity Logs Controller
 * Provides read-only security and operational audit trail
 * Employee HRIS & Leave Management System
 */

namespace App\Controllers;

use App\Models\ActivityLog;
use App\Services\RecentActivityStackService;
use Core\AuditService;
use Core\Controller;
use Core\ServerDataTable;
use Core\Session;

class ActivityLogController extends Controller
{
    private ActivityLog $logModel;
    private RecentActivityStackService $stackService;

    public function __construct()
    {
        $this->logModel = new ActivityLog();
        $this->stackService = new RecentActivityStackService($this->logModel);
    }

    /**
     * Display Audit Trail Directory (HR & Admin Access)
     * Route: GET /activity-logs
     */
    public function index(): void
    {
        $filters = [
            'q'         => !empty($_GET['q']) ? trim((string)$_GET['q']) : null,
            'category'  => !empty($_GET['category']) ? trim((string)$_GET['category']) : null,
            'action'    => !empty($_GET['action']) ? trim((string)$_GET['action']) : null,
            'role'      => !empty($_GET['role']) ? trim((string)$_GET['role']) : null,
            'status'    => !empty($_GET['status']) ? trim((string)$_GET['status']) : null,
            'from_date' => !empty($_GET['from_date']) ? trim((string)$_GET['from_date']) : null,
            'to_date'   => !empty($_GET['to_date']) ? trim((string)$_GET['to_date']) : null,
        ];

        // Clean nulls from filters
        $activeFilters = array_filter($filters, fn($v) => $v !== null && $v !== '');
        $preserveWithoutQ = $activeFilters;
        unset($preserveWithoutQ['q']);

        $dtState = ServerDataTable::fromRequest($_GET, [
            'table_id'         => 'activity-logs',
            'base_url'         => '/activity-logs',
            'default_per_page' => ServerDataTable::DEFAULT_PER_PAGE,
            'default_sort'     => 'created_at',
            'default_dir'      => 'desc',
            'allowed_sorts'    => [
                'created_at'  => 'a.created_at',
                'actor'       => 'u.username',
                'action'      => 'a.action',
                'category'    => 'a.category',
                'entity_type' => 'a.entity_type',
                'status'      => 'a.status',
                'ip_address'  => 'a.ip_address',
            ],
            'preserve_params'  => $preserveWithoutQ,
        ]);

        $perPage = (int)$dtState['per_page'];
        $totalCount = $this->logModel->countFiltered($activeFilters);
        $totalPages = max(1, (int)ceil($totalCount / $perPage));
        $page = min($totalPages, max(1, (int)$dtState['page']));
        $offset = ($page - 1) * $perPage;
        $orderBy = ServerDataTable::resolveSqlOrderBy($dtState, 'a.id DESC');

        $logs = $this->logModel->getFiltered($activeFilters, $perPage, $offset, $orderBy);
        $dt = ServerDataTable::wrapPaginated($logs, $totalCount, array_merge($dtState, ['page' => $page]));
        $stats = $this->logModel->getStats();
        $distinctActions = $this->logModel->getDistinctActions();

        $categories = [
            AuditService::CATEGORY_AUTH         => 'Authentication & Security',
            AuditService::CATEGORY_USER         => 'User Management',
            AuditService::CATEGORY_RBAC         => 'Roles & Permissions',
            AuditService::CATEGORY_EMPLOYEE     => 'Employee Workforce',
            AuditService::CATEGORY_ORGANIZATION => 'Departments & Positions',
            AuditService::CATEGORY_LEAVE        => 'Leave Administration',
            AuditService::CATEGORY_SUPPORT      => 'Help & Support Operations',
            AuditService::CATEGORY_ANNOUNCEMENT => 'Announcements',
            AuditService::CATEGORY_REPORTS      => 'Reports & Exports',
            AuditService::CATEGORY_SYSTEM       => 'System Configuration',
        ];

        // Custom LIFO Stack for audit trail fast inspection
        $activityStack  = $this->stackService->loadRecentActivitiesStack(50);
        $latestActivity = $this->stackService->getLatestActivity($activityStack);
        $stackDepth     = $activityStack->size();

        $this->view('activity_logs.index', [
            'pageTitle'        => 'Audit Trail & Activity Logs',
            'logs'             => $logs,
            'dt'               => $dt,
            'stats'            => $stats,
            'filters'          => $filters,
            'activeFilters'    => $activeFilters,
            'distinctActions'  => $distinctActions,
            'categories'       => $categories,
            'page'             => $page,
            'perPage'          => $perPage,
            'totalCount'       => $totalCount,
            'totalPages'       => $totalPages,
            'latestActivity'   => $latestActivity,
            'stackDepth'       => $stackDepth,
            'user'             => currentUser(),
        ], 'hr');
    }

    /**
     * Export Audit Trail to RFC 4180 CSV with formula injection defense, chunked streaming,
     * filter & sort preservation, and optional before/after redacted change diffs.
     * Route: GET /activity-logs/export
     */
    public function export(): void
    {
        $role = currentUserRole();
        if (!in_array($role, ['admin', 'hr'], true)) {
            http_response_code(403);
            echo 'Access denied: Only Administrators and HR Officers may export audit logs.';
            return;
        }

        $filters = [
            'q'         => !empty($_GET['q']) ? trim((string)$_GET['q']) : null,
            'category'  => !empty($_GET['category']) ? trim((string)$_GET['category']) : null,
            'action'    => !empty($_GET['action']) ? trim((string)$_GET['action']) : null,
            'role'      => !empty($_GET['role']) ? trim((string)$_GET['role']) : null,
            'status'    => !empty($_GET['status']) ? trim((string)$_GET['status']) : null,
            'from_date' => !empty($_GET['from_date']) ? trim((string)$_GET['from_date']) : null,
            'to_date'   => !empty($_GET['to_date']) ? trim((string)$_GET['to_date']) : null,
        ];

        $activeFilters = array_filter($filters, fn($v) => $v !== null && $v !== '');

        $dtState = ServerDataTable::fromRequest($_GET, [
            'table_id'      => 'activity-logs',
            'base_url'      => '/activity-logs',
            'default_sort'  => 'created_at',
            'default_dir'   => 'desc',
            'allowed_sorts' => [
                'created_at'  => 'a.created_at',
                'actor'       => 'u.username',
                'action'      => 'a.action',
                'category'    => 'a.category',
                'entity_type' => 'a.entity_type',
                'status'      => 'a.status',
                'ip_address'  => 'a.ip_address',
            ],
        ]);
        $orderBy = ServerDataTable::resolveSqlOrderBy($dtState, 'a.id DESC');

        $includeDiffs = !empty($_GET['include_diffs']) && (string)$_GET['include_diffs'] !== '0';
        $scope = strtolower(trim((string)($_GET['scope'] ?? 'filtered')));
        $exportOptions = [
            'include_diffs' => $includeDiffs,
            'max_rows'      => AuditService::CSV_MAX_ROWS,
            'offset'        => 0,
        ];

        if ($scope === 'page') {
            $perPage = (int)$dtState['per_page'];
            $page = max(1, (int)$dtState['page']);
            $exportOptions['max_rows'] = $perPage;
            $exportOptions['offset'] = ($page - 1) * $perPage;
        }

        $totalMatching = $this->logModel->countFiltered($activeFilters);
        $categorySlug = !empty($activeFilters['category'])
            ? '_' . preg_replace('/[^a-z0-9_-]+/i', '_', strtolower((string)$activeFilters['category']))
            : '';
        $diffSlug = $includeDiffs ? '_with_diffs' : '';
        $filename = 'nexora_audit_trail' . $categorySlug . $diffSlug . '_' . date('Y-m-d_His') . '.csv';

        // Discard any accidental buffered output before streaming binary/CSV headers
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            header('X-Content-Type-Options: nosniff');
            header('X-Export-Total-Matching: ' . $totalMatching);
            header('X-Export-Max-Rows: ' . (int)$exportOptions['max_rows']);
            header('Pragma: no-cache');
            header('Expires: 0');
        }

        $out = fopen('php://output', 'w');
        if ($out === false) {
            http_response_code(500);
            exit;
        }

        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for clean Excel compatibility
        $this->logModel->streamExportCsv($out, $activeFilters, $orderBy, $exportOptions);
        fclose($out);
        exit;
    }
}
