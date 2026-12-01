<?php
/**
 * Reports & Organizational Analytics Controller
 * Provides operational workforce summaries, employee directories, and leave analytics
 * Employee HRIS & Leave Management System — Phase 13
 */

namespace App\Controllers;

use Core\AuditService;
use Core\Controller;
use Core\Database;
use App\Models\ActivityLog;
use App\Services\ConfidentialLeaveService;
use PDO;

class ReportController extends Controller
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getInstance()->getConnection();
    }

    /**
     * Display Unified Reports Hub (HR & Admin Access)
     * Route: GET /reports
     */
    public function index(): void
    {
        // 1. Department workforce distribution
        $deptDistribution = $this->pdo->query("
            SELECT d.id, d.department_name, 
                   COUNT(e.id) as employee_count,
                   SUM(CASE WHEN e.employment_status = 'Active' THEN 1 ELSE 0 END) as active_count,
                   SUM(CASE WHEN e.employment_status != 'Active' THEN 1 ELSE 0 END) as inactive_count
            FROM departments d
            LEFT JOIN employees e ON d.id = e.department_id
            GROUP BY d.id, d.department_name
            ORDER BY employee_count DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $viewer = currentUser();
        $canViewConfidential = $viewer ? ConfidentialLeaveService::userHasConfidentialPermission($viewer, $this->pdo) : false;

        // 2. Leave utilization summary by leave type (redacted for confidential types without clearance)
        $leaveSummary = $this->pdo->query("
            SELECT lt.id, lt.leave_name, lt.leave_code, lt.is_confidential, lt.default_days,
                   COUNT(lr.id) as total_requests,
                   SUM(CASE WHEN lr.status = 'Approved' THEN lr.number_of_days ELSE 0 END) as approved_days,
                   SUM(CASE WHEN lr.status = 'Pending' THEN 1 ELSE 0 END) as pending_requests
            FROM leave_types lt
            LEFT JOIN leave_requests lr ON lt.id = lr.leave_type_id
            GROUP BY lt.id, lt.leave_name, lt.leave_code, lt.is_confidential, lt.default_days
            ORDER BY lt.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (!$canViewConfidential) {
            foreach ($leaveSummary as &$row) {
                if (ConfidentialLeaveService::isConfidentialType($row)) {
                    $row['leave_name'] = 'Confidential Statutory Leave';
                    $row['leave_code'] = 'CONFIDENTIAL';
                    $row['is_redacted'] = true;
                }
            }
            unset($row);
        }

        // 3. Totals
        $totalEmployees = (int)$this->pdo->query("SELECT COUNT(*) FROM employees WHERE employment_status = 'Active'")->fetchColumn();
        $totalAllEmployees = (int)$this->pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
        $totalLeavesApproved = (int)$this->pdo->query("SELECT COALESCE(SUM(number_of_days), 0) FROM leave_requests WHERE status = 'Approved'")->fetchColumn();
        $requestedTab = trim((string)($_GET['tab'] ?? 'overview'));
        $activeTab = in_array($requestedTab, ['overview', 'analytics'], true) ? $requestedTab : 'overview';

        $this->view('reports.index', [
            'pageTitle'           => 'Workforce Reports & Analytics',
            'activeReportTab'     => $activeTab,
            'deptDistribution'    => $deptDistribution,
            'leaveSummary'        => $leaveSummary,
            'totalEmployees'      => $totalEmployees,
            'totalAllEmployees'   => $totalAllEmployees,
            'totalLeavesApproved' => $totalLeavesApproved,
            'user'                => $viewer,
        ], 'hr');
    }

    /**
     * Employee Directory & Headcount Report (HR & Admin Access)
     * Route: GET /reports/employees
     */
    public function employees(): void
    {
        $deptId    = !empty($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;
        $posId     = !empty($_GET['pos_id']) ? (int)$_GET['pos_id'] : null;
        $status    = !empty($_GET['status']) ? trim((string)$_GET['status']) : null;
        $search    = !empty($_GET['q']) ? trim((string)$_GET['q']) : null;
        $startDate = !empty($_GET['start_date']) ? trim((string)$_GET['start_date']) : null;
        $endDate   = !empty($_GET['end_date']) ? trim((string)$_GET['end_date']) : null;

        $page  = max(1, (int)($_GET['page'] ?? 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;

        // Build filtered query with parameters
        $where = ["1=1"];
        $params = [];

        if (!empty($deptId)) {
            $where[] = "e.department_id = :dept_id";
            $params['dept_id'] = $deptId;
        }

        if (!empty($posId)) {
            $where[] = "e.position_id = :pos_id";
            $params['pos_id'] = $posId;
        }

        if (!empty($status)) {
            $where[] = "e.employment_status = :status";
            $params['status'] = $status;
        }

        if (!empty($search)) {
            $where[] = "(e.first_name LIKE :q OR e.last_name LIKE :q OR e.employee_no LIKE :q OR e.email LIKE :q)";
            $params['q'] = "%{$search}%";
        }

        if (!empty($startDate)) {
            $where[] = "e.date_hired >= :start_date";
            $params['start_date'] = $startDate;
        }

        if (!empty($endDate)) {
            $where[] = "e.date_hired <= :end_date";
            $params['end_date'] = $endDate;
        }

        $whereClause = implode(" AND ", $where);

        // Count total matching
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM employees e WHERE {$whereClause}");
        $countStmt->execute($params);
        $totalRows = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRows / $limit));

        // Fetch paginated rows
        $querySql = "
            SELECT e.*, d.department_name, p.position_name
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            WHERE {$whereClause}
            ORDER BY e.id DESC
            LIMIT :offset, :limit
        ";
        $stmt = $this->pdo->prepare($querySql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(":{$k}", $v);
        }
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Summary Aggregates
        $statusCounts = $this->pdo->query("
            SELECT employment_status, COUNT(*) as count 
            FROM employees 
            GROUP BY employment_status
        ")->fetchAll(PDO::FETCH_KEY_PAIR);

        $departments = $this->pdo->query("SELECT id, department_name FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $positions   = $this->pdo->query("SELECT id, position_name FROM positions ORDER BY position_name ASC")->fetchAll(PDO::FETCH_ASSOC);

        $this->view('reports.employee', [
            'pageTitle'       => 'Employee Workforce Report',
            'activeReportTab' => 'employees',
            'employees'       => $employees,
            'departments'     => $departments,
            'positions'       => $positions,
            'statusCounts'    => $statusCounts,
            'totalRows'       => $totalRows,
            'currentPage'     => $page,
            'totalPages'      => $totalPages,
            'filters'         => [
                'dept_id'    => $deptId,
                'pos_id'     => $posId,
                'status'     => $status,
                'q'          => $search,
                'start_date' => $startDate,
                'end_date'   => $endDate,
            ],
            'user'            => currentUser(),
        ], 'hr');
    }

    /**
     * Leave Applications & Utilization Report (HR & Admin Access)
     * Route: GET /reports/leaves
     */
    public function leaves(): void
    {
        $status      = !empty($_GET['status']) ? trim((string)$_GET['status']) : null;
        $leaveTypeId = !empty($_GET['leave_type_id']) ? (int)$_GET['leave_type_id'] : null;
        $deptId      = !empty($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;
        $empId       = !empty($_GET['emp_id']) ? (int)$_GET['emp_id'] : null;
        $startDate   = !empty($_GET['start_date']) ? trim((string)$_GET['start_date']) : null;
        $endDate     = !empty($_GET['end_date']) ? trim((string)$_GET['end_date']) : null;

        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = 25;
        $offset = ($page - 1) * $limit;

        $viewer = currentUser();
        $canViewConfidential = $viewer ? ConfidentialLeaveService::userHasConfidentialPermission($viewer, $this->pdo) : false;

        if (!empty($leaveTypeId) && !$canViewConfidential) {
            $ltStmt = $this->pdo->prepare("SELECT id, leave_code, is_confidential FROM leave_types WHERE id = :id LIMIT 1");
            $ltStmt->execute(['id' => $leaveTypeId]);
            $selectedLt = $ltStmt->fetch(PDO::FETCH_ASSOC);
            if ($selectedLt && ConfidentialLeaveService::isConfidentialType($selectedLt)) {
                $leaveTypeId = null;
            }
        }

        $where = ["1=1"];
        $params = [];

        if (!empty($status)) {
            $where[] = "lr.status = :status";
            $params['status'] = $status;
        }

        if (!empty($leaveTypeId)) {
            $where[] = "lr.leave_type_id = :leave_type_id";
            $params['leave_type_id'] = $leaveTypeId;
        }

        if (!empty($deptId)) {
            $where[] = "e.department_id = :dept_id";
            $params['dept_id'] = $deptId;
        }

        if (!empty($empId)) {
            $where[] = "lr.employee_id = :emp_id";
            $params['emp_id'] = $empId;
        }

        if (!empty($startDate)) {
            $where[] = "lr.start_date >= :start_date";
            $params['start_date'] = $startDate;
        }

        if (!empty($endDate)) {
            $where[] = "lr.end_date <= :end_date";
            $params['end_date'] = $endDate;
        }

        $whereClause = implode(" AND ", $where);

        // Count total matching
        $countStmt = $this->pdo->prepare("
            SELECT COUNT(*) 
            FROM leave_requests lr
            INNER JOIN employees e ON lr.employee_id = e.id
            WHERE {$whereClause}
        ");
        $countStmt->execute($params);
        $totalRows = (int)$countStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($totalRows / $limit));

        // Fetch records
        $querySql = "
            SELECT lr.*, lt.leave_name, lt.leave_code, lt.classification, lt.benefit_category,
                   lt.entitlement_model, lt.is_paid, lt.is_confidential AS type_confidential,
                   e.employee_no, e.first_name, e.last_name, d.department_name,
                   u.username as reviewer_username
            FROM leave_requests lr
            INNER JOIN employees e ON lr.employee_id = e.id
            INNER JOIN leave_types lt ON lr.leave_type_id = lt.id
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN users u ON lr.approved_by = u.id
            WHERE {$whereClause}
            ORDER BY lr.id DESC
            LIMIT :offset, :limit
        ";
        $stmt = $this->pdo->prepare($querySql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(":{$k}", $v);
        }
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rawLeaveRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $leaveRecords = array_map(
            fn(array $row): array => ConfidentialLeaveService::maskRequestForViewer($row, $viewer, $this->pdo),
            $rawLeaveRecords
        );

        // Overall Utilization Aggregates
        $aggregates = $this->pdo->query("
            SELECT 
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved_count,
                SUM(CASE WHEN status = 'Approved' THEN number_of_days ELSE 0 END) as approved_days,
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'Pending' THEN number_of_days ELSE 0 END) as pending_days,
                SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected_count,
                SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_count
            FROM leave_requests
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        // Utilization breakdown by leave classification
        $typeUtilization = $this->pdo->query("
            SELECT lt.id, lt.leave_name, lt.leave_code, lt.classification, lt.benefit_category,
                   lt.entitlement_model, lt.is_paid, lt.is_confidential, lt.default_days,
                   COUNT(lr.id) as request_count,
                   COALESCE(SUM(CASE WHEN lr.status = 'Approved' THEN lr.number_of_days ELSE 0 END), 0) as approved_days
            FROM leave_types lt
            LEFT JOIN leave_requests lr ON lt.id = lr.leave_type_id
            GROUP BY lt.id, lt.leave_name, lt.leave_code, lt.classification, lt.benefit_category,
                     lt.entitlement_model, lt.is_paid, lt.is_confidential, lt.default_days
            ORDER BY lt.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $categoryBreakdown = [
            'statutory_days' => 0,
            'company_days'   => 0,
            'unpaid_days'    => 0,
        ];
        foreach ($typeUtilization as &$tu) {
            $daysTaken = (int)($tu['approved_days'] ?? 0);
            if (($tu['entitlement_model'] ?? '') === 'unpaid' || (int)($tu['is_paid'] ?? 1) === 0) {
                $categoryBreakdown['unpaid_days'] += $daysTaken;
            } elseif (($tu['classification'] ?? '') === 'Statutory') {
                $categoryBreakdown['statutory_days'] += $daysTaken;
            } else {
                $categoryBreakdown['company_days'] += $daysTaken;
            }
            if (!$canViewConfidential && ConfidentialLeaveService::isConfidentialType($tu)) {
                $tu['leave_name'] = 'Confidential Statutory Leave';
                $tu['leave_code'] = 'CONFIDENTIAL';
                $tu['is_redacted'] = true;
            } else {
                $tu['is_redacted'] = false;
            }
        }
        unset($tu);

        $leaveTypes = $this->pdo->query("SELECT id, leave_name, leave_code, is_confidential FROM leave_types ORDER BY leave_name ASC")->fetchAll(PDO::FETCH_ASSOC);
        if (!$canViewConfidential) {
            $leaveTypes = array_values(array_filter(
                $leaveTypes,
                static fn(array $lt): bool => !ConfidentialLeaveService::isConfidentialType($lt)
            ));
        }
        $departments = $this->pdo->query("SELECT id, department_name FROM departments ORDER BY department_name ASC")->fetchAll(PDO::FETCH_ASSOC);

        $this->view('reports.leave', [
            'pageTitle'           => 'Leave Utilization Report',
            'activeReportTab'     => 'leaves',
            'leaveRecords'        => $leaveRecords,
            'aggregates'          => $aggregates,
            'typeUtilization'     => $typeUtilization,
            'categoryBreakdown'   => $categoryBreakdown,
            'canViewConfidential' => $canViewConfidential,
            'leaveTypes'          => $leaveTypes,
            'departments'         => $departments,
            'totalRows'           => $totalRows,
            'currentPage'         => $page,
            'totalPages'          => $totalPages,
            'filters'             => [
                'status'        => $status,
                'leave_type_id' => $leaveTypeId,
                'dept_id'       => $deptId,
                'emp_id'        => $empId,
                'start_date'    => $startDate,
                'end_date'      => $endDate,
            ],
            'user'                => $viewer,
        ], 'hr');
    }

    /**
     * Department Directory & Distribution Report (HR & Admin Access)
     * Route: GET /reports/departments
     */
    public function departments(): void
    {
        // 1. Department Summary with Headcount and Leave Utilization
        // Per-department aggregates are computed with correlated subqueries rather than a
        // multi-table join. Joining employees, positions and leave_requests together
        // produced a row fan-out that multiplied the headcount and approved-day sums
        // (each employee counted once per position and once per leave request). Subqueries
        // keep every total independent and correct.
        $departmentSummaries = $this->pdo->query("
            SELECT
                d.id,
                d.department_name,
                d.description,
                (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id) AS total_employees,
                (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.employment_status = 'Active') AS active_employees,
                (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.employment_status <> 'Active') AS inactive_employees,
                (SELECT COUNT(*) FROM positions p WHERE p.department_id = d.id) AS total_positions,
                (SELECT COUNT(*) FROM leave_requests lr
                    JOIN employees e2 ON lr.employee_id = e2.id
                    WHERE e2.department_id = d.id) AS total_leave_requests,
                (SELECT COALESCE(SUM(lr.number_of_days), 0) FROM leave_requests lr
                    JOIN employees e3 ON lr.employee_id = e3.id
                    WHERE e3.department_id = d.id AND lr.status = 'Approved') AS approved_leave_days
            FROM departments d
            ORDER BY total_employees DESC, d.department_name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 2. Organization Totals
        $totalHeadcount = (int)$this->pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
        $totalActive    = (int)$this->pdo->query("SELECT COUNT(*) FROM employees WHERE employment_status = 'Active'")->fetchColumn();
        $totalInactive  = $totalHeadcount - $totalActive;
        $totalLeaveDays = (int)$this->pdo->query("SELECT COALESCE(SUM(number_of_days), 0) FROM leave_requests WHERE status = 'Approved'")->fetchColumn();

        $this->view('reports.department', [
            'pageTitle'           => 'Department Workforce Report',
            'activeReportTab'     => 'departments',
            'departmentSummaries' => $departmentSummaries,
            'totalHeadcount'      => $totalHeadcount,
            'totalActive'         => $totalActive,
            'totalInactive'       => $totalInactive,
            'totalLeaveDays'      => $totalLeaveDays,
            'user'                => currentUser(),
        ], 'hr');
    }

    /**
     * Export Filtered Employee Workforce Report as CSV (FR-013)
     * Route: GET /reports/employees/export
     */
    public function exportEmployees(): void
    {
        $deptId    = !empty($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;
        $posId     = !empty($_GET['pos_id']) ? (int)$_GET['pos_id'] : null;
        $status    = !empty($_GET['status']) ? trim((string)$_GET['status']) : null;
        $search    = !empty($_GET['q']) ? trim((string)$_GET['q']) : null;
        $startDate = !empty($_GET['start_date']) ? trim((string)$_GET['start_date']) : null;
        $endDate   = !empty($_GET['end_date']) ? trim((string)$_GET['end_date']) : null;

        $where = ["1=1"];
        $params = [];
        if ($deptId) {
            $where[] = "e.department_id = :dept_id";
            $params['dept_id'] = $deptId;
        }
        if ($posId) {
            $where[] = "e.position_id = :pos_id";
            $params['pos_id'] = $posId;
        }
        if ($status) {
            $where[] = "e.employment_status = :status";
            $params['status'] = $status;
        }
        if ($search) {
            $where[] = "(e.first_name LIKE :q OR e.last_name LIKE :q OR e.employee_no LIKE :q OR e.email LIKE :q)";
            $params['q'] = "%{$search}%";
        }
        if ($startDate) {
            $where[] = "e.date_hired >= :start_date";
            $params['start_date'] = $startDate;
        }
        if ($endDate) {
            $where[] = "e.date_hired <= :end_date";
            $params['end_date'] = $endDate;
        }

        $whereClause = implode(' AND ', $where);
        $stmt = $this->pdo->prepare("
            SELECT e.employee_no, e.first_name, e.last_name, d.department_name, p.position_name,
                   e.email, e.employment_type, e.date_hired, e.employment_status
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            WHERE {$whereClause}
            ORDER BY e.id DESC
            LIMIT 5000
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->logExportAudit('employee_workforce', count($rows));

        $csvRows = [];
        foreach ($rows as $row) {
            $csvRows[] = [
                (string)($row['employee_no'] ?? ''),
                trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? '')),
                (string)($row['department_name'] ?? 'Unassigned'),
                (string)($row['position_name'] ?? 'Unassigned'),
                (string)($row['email'] ?? ''),
                (string)($row['employment_type'] ?? ''),
                (string)($row['date_hired'] ?? ''),
                (string)($row['employment_status'] ?? ''),
            ];
        }

        $this->streamCsv(
            'employee_workforce_report_' . date('Ymd_His') . '.csv',
            ['Employee No', 'Full Name', 'Department', 'Job Position', 'Work Email', 'Employment Type', 'Date Hired', 'Status'],
            $csvRows
        );
    }

    /**
     * Export Filtered Leave Utilization Report as CSV with Confidential Redaction (FR-013)
     * Route: GET /reports/leaves/export
     */
    public function exportLeaves(): void
    {
        $status      = !empty($_GET['status']) ? trim((string)$_GET['status']) : null;
        $leaveTypeId = !empty($_GET['leave_type_id']) ? (int)$_GET['leave_type_id'] : null;
        $deptId      = !empty($_GET['dept_id']) ? (int)$_GET['dept_id'] : null;
        $empId       = !empty($_GET['emp_id']) ? (int)$_GET['emp_id'] : null;
        $startDate   = !empty($_GET['start_date']) ? trim((string)$_GET['start_date']) : null;
        $endDate     = !empty($_GET['end_date']) ? trim((string)$_GET['end_date']) : null;

        $viewer = currentUser();
        $canViewConfidential = $viewer ? ConfidentialLeaveService::userHasConfidentialPermission($viewer, $this->pdo) : false;

        if (!empty($leaveTypeId) && !$canViewConfidential) {
            $ltStmt = $this->pdo->prepare("SELECT id, leave_code, is_confidential FROM leave_types WHERE id = :id LIMIT 1");
            $ltStmt->execute(['id' => $leaveTypeId]);
            $selectedLt = $ltStmt->fetch(PDO::FETCH_ASSOC);
            if ($selectedLt && ConfidentialLeaveService::isConfidentialType($selectedLt)) {
                $leaveTypeId = null;
            }
        }

        $where = ["1=1"];
        $params = [];
        if ($status) {
            $where[] = "lr.status = :status";
            $params['status'] = $status;
        }
        if ($leaveTypeId) {
            $where[] = "lr.leave_type_id = :leave_type_id";
            $params['leave_type_id'] = $leaveTypeId;
        }
        if ($deptId) {
            $where[] = "e.department_id = :dept_id";
            $params['dept_id'] = $deptId;
        }
        if ($empId) {
            $where[] = "lr.employee_id = :emp_id";
            $params['emp_id'] = $empId;
        }
        if ($startDate) {
            $where[] = "lr.start_date >= :start_date";
            $params['start_date'] = $startDate;
        }
        if ($endDate) {
            $where[] = "lr.end_date <= :end_date";
            $params['end_date'] = $endDate;
        }

        $whereClause = implode(' AND ', $where);
        $stmt = $this->pdo->prepare("
            SELECT lr.*, lt.leave_name, lt.leave_code, lt.classification, lt.benefit_category,
                   lt.entitlement_model, lt.is_paid, lt.is_confidential AS type_confidential,
                   e.employee_no, e.first_name, e.last_name, d.department_name,
                   u.username as reviewer_username
            FROM leave_requests lr
            INNER JOIN employees e ON lr.employee_id = e.id
            INNER JOIN leave_types lt ON lr.leave_type_id = lt.id
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN users u ON lr.approved_by = u.id
            WHERE {$whereClause}
            ORDER BY lr.id DESC
            LIMIT 5000
        ");
        $stmt->execute($params);
        $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->logExportAudit('leave_utilization', count($rawRows));

        $csvRows = [];
        foreach ($rawRows as $raw) {
            $row = ConfidentialLeaveService::maskRequestForViewer($raw, $viewer, $this->pdo);
            $csvRows[] = [
                'LR-' . str_pad((string)$row['id'], 3, '0', STR_PAD_LEFT),
                (string)($row['employee_no'] ?? ''),
                trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? '')),
                (string)($row['department_name'] ?? 'Unassigned'),
                (string)($row['leave_name'] ?? ''),
                (string)($row['start_date'] ?? ''),
                (string)($row['end_date'] ?? ''),
                (string)($row['number_of_days'] ?? '0'),
                (string)($row['status'] ?? ''),
                (string)($row['reviewer_username'] ?? '—'),
            ];
        }

        $this->streamCsv(
            'leave_utilization_report_' . date('Ymd_His') . '.csv',
            ['Reference', 'Employee No', 'Employee Name', 'Department', 'Leave Classification', 'Start Date', 'End Date', 'Days', 'Status', 'Reviewed By'],
            $csvRows
        );
    }

    /**
     * Export Department Workforce & Staffing Report as CSV (FR-013)
     * Route: GET /reports/departments/export
     */
    public function exportDepartments(): void
    {
        $departmentSummaries = $this->pdo->query("
            SELECT
                d.id,
                d.department_name,
                d.description,
                (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id) AS total_employees,
                (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.employment_status = 'Active') AS active_employees,
                (SELECT COUNT(*) FROM employees e WHERE e.department_id = d.id AND e.employment_status <> 'Active') AS inactive_employees,
                (SELECT COUNT(*) FROM positions p WHERE p.department_id = d.id) AS total_positions,
                (SELECT COUNT(*) FROM leave_requests lr
                    JOIN employees e2 ON lr.employee_id = e2.id
                    WHERE e2.department_id = d.id) AS total_leave_requests,
                (SELECT COALESCE(SUM(lr.number_of_days), 0) FROM leave_requests lr
                    JOIN employees e3 ON lr.employee_id = e3.id
                    WHERE e3.department_id = d.id AND lr.status = 'Approved') AS approved_leave_days
            FROM departments d
            ORDER BY total_employees DESC, d.department_name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $totalHeadcount = (int)$this->pdo->query("SELECT COUNT(*) FROM employees")->fetchColumn();
        $this->logExportAudit('department_distribution', count($departmentSummaries));

        $csvRows = [];
        foreach ($departmentSummaries as $dept) {
            $deptTotal = (int)($dept['total_employees'] ?? 0);
            $share = $totalHeadcount > 0 ? round(($deptTotal / $totalHeadcount) * 100, 1) : 0.0;
            $csvRows[] = [
                (string)($dept['department_name'] ?? ''),
                (string)($dept['description'] ?? ''),
                (string)$deptTotal,
                (string)(int)($dept['active_employees'] ?? 0),
                (string)(int)($dept['inactive_employees'] ?? 0),
                (string)(int)($dept['total_positions'] ?? 0),
                (string)(int)($dept['total_leave_requests'] ?? 0),
                (string)(int)($dept['approved_leave_days'] ?? 0),
                $share . '%',
            ];
        }

        $this->streamCsv(
            'department_workforce_report_' . date('Ymd_His') . '.csv',
            ['Department', 'Description', 'Total Headcount', 'Active Personnel', 'Inactive Accounts', 'Job Positions', 'Total Leave Requests', 'Approved Leave Days', 'Workforce Share'],
            $csvRows
        );
    }

    /**
     * Stream a formula-safe UTF-8 CSV response with strict download headers.
     *
     * @param array<int, string> $headers
     * @param array<int, array<int, string>> $rows
     */
    private function streamCsv(string $filename, array $headers, array $rows): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
            header('Cache-Control: no-store, no-cache, must-revalidate');
            header('X-Content-Type-Options: nosniff');
        }

        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }
        // UTF-8 BOM for clean Excel compatibility
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, array_map([AuditService::class, 'sanitizeCsvField'], $row));
        }
        fclose($out);
    }

    private function logExportAudit(string $reportType, int $rowCount): void
    {
        $user = currentUser();
        if (!$user || empty($user['id'])) {
            return;
        }
        try {
            (new ActivityLog())->log(
                (int)$user['id'],
                'REPORT_EXPORTED',
                "Exported {$reportType} report CSV ({$rowCount} rows).",
                'Report',
                $reportType,
                null,
                ['report_type' => $reportType, 'row_count' => $rowCount],
                'SUCCESS',
                AuditService::CATEGORY_SYSTEM
            );
        } catch (\Throwable $e) {
            error_log('[ReportController::logExportAudit] ' . $e->getMessage());
        }
    }
}
