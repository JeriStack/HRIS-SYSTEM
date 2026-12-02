<?php
/**
 * Leave Requests Review Queue View (HR Access)
 * Employee HRIS & Leave Management System - Phase 8
 */
use Core\ServerDataTable;
$dt = $dt ?? [];
?>
<div class="page-header">
    <div class="page-title-group">
        <h1>Leave Review Queue</h1>
        <p>Review, approve, or reject employee absence applications. Manage workforce availability.</p>
    </div>
    <div class="page-actions">
        <?php if (!empty($nextInLine) && can('leave.approve')): ?>
            <form method="POST" action="<?= url('/leaves/queue/next') ?>" style="display: inline-block; margin: 0;">
                <?= csrf_field() ?>
                <?php if (!empty($selectedDept)): ?>
                    <input type="hidden" name="dept_id" value="<?= (int)$selectedDept ?>">
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-sm" style="font-weight: 600;" onclick="return confirm('Approve next pending request (#LR-<?= str_pad((string)$nextInLine['id'], 3, '0', STR_PAD_LEFT) ?>)?');">
                    ⚡ Process Next Pending (#LR-<?= str_pad((string)$nextInLine['id'], 3, '0', STR_PAD_LEFT) ?>)
                </button>
            </form>
        <?php endif; ?>
        <a href="<?= url('/leaves/balances') ?>" class="btn btn-secondary btn-sm">
            <span>⚖️</span> Workforce Balances
        </a>
        <a href="<?= url('/hr/leave-types') ?>" class="btn btn-secondary btn-sm">
            <span>🏷️</span> Leave Classifications
        </a>
    </div>
</div>

<div data-server-datatable="hr-leaves">
<!-- Filter Hub -->
<div class="filter-bar" style="display: flex; flex-direction: column; gap: 0.75rem;">
    <!-- Status Tabs -->
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
        <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
            <a href="<?= e(ServerDataTable::buildUrl($dt, ['status' => null, 'page' => 1])) ?>" data-dt-link class="btn btn-sm <?= empty($selectedStatus) ? 'btn-primary' : 'btn-secondary' ?>">
                All Requests
            </a>
            <a href="<?= e(ServerDataTable::buildUrl($dt, ['status' => 'Pending', 'page' => 1])) ?>" data-dt-link class="btn btn-sm <?= $selectedStatus === 'Pending' ? 'btn-primary' : 'btn-secondary' ?>">
                <?= icon('clock', 14) ?> Pending
            </a>
            <a href="<?= e(ServerDataTable::buildUrl($dt, ['status' => 'Approved', 'page' => 1])) ?>" data-dt-link class="btn btn-sm <?= $selectedStatus === 'Approved' ? 'btn-primary' : 'btn-secondary' ?>">
                ✓ Approved
            </a>
            <a href="<?= e(ServerDataTable::buildUrl($dt, ['status' => 'Rejected', 'page' => 1])) ?>" data-dt-link class="btn btn-sm <?= $selectedStatus === 'Rejected' ? 'btn-primary' : 'btn-secondary' ?>">
                ✕ Rejected
            </a>
            <a href="<?= e(ServerDataTable::buildUrl($dt, ['status' => 'Cancelled', 'page' => 1])) ?>" data-dt-link class="btn btn-sm <?= $selectedStatus === 'Cancelled' ? 'btn-primary' : 'btn-secondary' ?>">
                ⊘ Cancelled
            </a>
        </div>
    </div>

    <!-- Search, Department & Date Filtering Form -->
    <form method="GET" action="<?= url('/leaves') ?>" data-dt-form style="display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: flex-end; background-color: var(--color-bg-muted); padding: 0.75rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--color-border);">
        <?php if (!empty($selectedStatus)): ?>
            <input type="hidden" name="status" value="<?= e($selectedStatus) ?>">
        <?php endif; ?>
        <?php if (!empty($dt['sort'])): ?>
            <input type="hidden" name="sort" value="<?= e((string)$dt['sort']) ?>">
            <input type="hidden" name="dir" value="<?= e((string)($dt['dir'] ?? 'desc')) ?>">
        <?php endif; ?>
        <?php if ((int)($dt['per_page'] ?? 10) !== (int)($dt['default_per_page'] ?? 10)): ?>
            <input type="hidden" name="per_page" value="<?= (int)$dt['per_page'] ?>">
        <?php endif; ?>

        <div style="flex: 1.4; min-width: 200px;">
            <label for="leaveQueueSearch" style="display: block; font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); margin-bottom: 0.25rem;">Search</label>
            <input type="search" name="q" id="leaveQueueSearch" value="<?= e((string)($dt['search'] ?? '')) ?>" data-dt-search placeholder="Employee, ID, leave type, or reason..." class="form-control" style="padding: 4px 8px; font-size: 0.8125rem;">
        </div>

        <div style="flex: 1; min-width: 170px;">
            <label for="deptSelect" style="display: block; font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); margin-bottom: 0.25rem;">Department</label>
            <select name="dept_id" id="deptSelect" class="form-select" style="padding: 4px 8px; font-size: 0.8125rem;">
                <option value="">All Departments</option>
                <?php foreach ($departments ?? [] as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (isset($selectedDept) && (int)$selectedDept === (int)$d['id']) ? 'selected' : '' ?>>
                        <?= e($d['department_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="flex: 1; min-width: 135px;">
            <label for="startDateFilter" style="display: block; font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); margin-bottom: 0.25rem;">From Date</label>
            <input type="date" name="start_date" id="startDateFilter" value="<?= e($startDate ?? '') ?>" class="form-control" style="padding: 4px 8px; font-size: 0.8125rem;">
        </div>

        <div style="flex: 1; min-width: 135px;">
            <label for="endDateFilter" style="display: block; font-size: 0.75rem; font-weight: 600; color: var(--color-text-muted); margin-bottom: 0.25rem;">To Date</label>
            <input type="date" name="end_date" id="endDateFilter" value="<?= e($endDate ?? '') ?>" class="form-control" style="padding: 4px 8px; font-size: 0.8125rem;">
        </div>

        <div style="display: flex; gap: 0.35rem;">
            <button type="submit" class="btn btn-primary btn-sm" style="padding: 5px 12px;">Filter</button>
            <a href="<?= url('/leaves') ?><?= !empty($selectedStatus) ? '?status=' . e($selectedStatus) : '' ?>" data-dt-link class="btn btn-secondary btn-sm" style="padding: 5px 12px;">Reset</a>
        </div>
    </form>
</div>

<!-- Leave Requests Table Card -->
<div class="card">
    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <?php $totalMatching = (int)($dt['total'] ?? count($requests)); ?>
        <h2 class="card-title">
            <span>📋</span> Applications Queue (<?= $totalMatching ?> Record<?= $totalMatching === 1 ? '' : 's' ?>)
        </h2>
        <?php if (isset($queueDepth) && $queueDepth > 0): ?>
            <span class="badge badge-info" style="font-size: 0.75rem; padding: 0.35rem 0.65rem;">
                <?= icon('clock', 14) ?> Pending Review Queue: <strong><?= (int)$queueDepth ?></strong> Application<?= $queueDepth === 1 ? '' : 's' ?>
            </span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover" aria-label="Leave Applications Review Table">
            <thead>
                <tr>
                    <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'id') ?>"><?= ServerDataTable::sortHeader($dt, 'id', 'Ref #') ?></th>
                    <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'employee') ?>"><?= ServerDataTable::sortHeader($dt, 'employee', 'Requester Employee') ?></th>
                    <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'department') ?>"><?= ServerDataTable::sortHeader($dt, 'department', 'Department') ?></th>
                    <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'leave_type') ?>"><?= ServerDataTable::sortHeader($dt, 'leave_type', 'Leave Classification') ?></th>
                    <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'start_date') ?>"><?= ServerDataTable::sortHeader($dt, 'start_date', 'Schedule Range') ?></th>
                    <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'number_of_days') ?>"><?= ServerDataTable::sortHeader($dt, 'number_of_days', 'Duration') ?></th>
                    <th>Reason / Justification</th>
                    <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'status') ?>"><?= ServerDataTable::sortHeader($dt, 'status', 'Status') ?></th>
                    <th class="text-right">Decision Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="9" class="text-center" style="padding: 3rem;">
                            <div class="empty-state">
                                <div class="empty-state-icon" aria-hidden="true">🏖️</div>
                                <div class="empty-state-title">No Leave Requests Found</div>
                                <div class="empty-state-text">
                                    There are currently no leave applications matching the selected filter criteria.
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $req): 
                        $status = $req['status'] ?? 'Pending';
                        $statusBadgeClass = match($status) {
                            'Approved'  => 'badge-success',
                            'Pending'   => 'badge-warning',
                            'Rejected'  => 'badge-danger',
                            'Cancelled' => 'badge-neutral',
                            default     => 'badge-neutral',
                        };
                    ?>
                        <tr>
                            <td>
                                <a href="<?= url('/leaves/' . $req['id']) ?>" style="font-family: var(--font-mono); font-size: 0.8125rem; font-weight: 700; color: var(--color-primary); text-decoration: none;">
                                    #LR-<?= str_pad((string)$req['id'], 3, '0', STR_PAD_LEFT) ?>
                                </a>
                            </td>
                            <td>
                                <strong><?= e($req['first_name'] . ' ' . $req['last_name']) ?></strong>
                                <div style="font-size: 0.75rem; color: var(--color-text-muted); font-family: var(--font-mono);">
                                    <?= e($req['employee_no']) ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-neutral">
                                    <?= e($req['department_name'] ?? 'General') ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= e($req['leave_name']) ?></strong>
                                <div style="display: flex; flex-wrap: wrap; gap: 0.25rem; margin-top: 0.25rem;">
                                    <?php if (!empty($req['classification'])): ?>
                                        <span class="badge <?= ($req['classification'] === 'Statutory') ? 'badge-statutory' : 'badge-company' ?>" style="font-size: 0.6875rem;">
                                            <?= e((string)$req['classification']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (($req['entitlement_unit'] ?? 'working_days') === 'calendar_days'): ?>
                                        <span class="badge badge-info" style="font-size: 0.6875rem;">Calendar</span>
                                    <?php endif; ?>
                                    <?php if (isset($req['is_paid']) && (int)$req['is_paid'] === 0): ?>
                                        <span class="badge badge-unpaid" style="font-size: 0.6875rem;">Unpaid</span>
                                    <?php endif; ?>
                                    <?php if (!empty($req['is_confidential']) || !empty($req['is_redacted'])): ?>
                                        <span class="badge badge-confidential" style="font-size: 0.6875rem;">Confidential</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="font-size: 0.8125rem; white-space: nowrap;">
                                <?= date('M d, Y', strtotime($req['start_date'])) ?> &rarr;<br>
                                <?= date('M d, Y', strtotime($req['end_date'])) ?>
                            </td>
                            <td>
                                <strong><?= (int)$req['number_of_days'] ?></strong> <?= (($req['entitlement_unit'] ?? 'working_days') === 'calendar_days') ? 'Cal.' : '' ?>Day<?= (int)$req['number_of_days'] === 1 ? '' : 's' ?>
                            </td>
                            <td style="font-size: 0.8125rem; color: var(--color-text-muted); max-width: 220px;">
                                <?php if (!empty($req['is_redacted'])): ?>
                                    <span class="badge badge-confidential" style="font-size: 0.6875rem;">Protected Confidential Reason</span>
                                <?php else: ?>
                                    <span style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="<?= e($req['reason']) ?>">
                                        <?= e($req['reason']) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (($req['info_request_status'] ?? 'None') === 'Requested'): ?>
                                    <div style="margin-top: 0.25rem;"><span class="badge badge-danger" style="font-size: 0.6875rem;">Info Requested</span></div>
                                <?php elseif (($req['info_request_status'] ?? 'None') === 'Responded'): ?>
                                    <div style="margin-top: 0.25rem;"><span class="badge badge-info" style="font-size: 0.6875rem;">Clarification Received</span></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $statusBadgeClass ?>">
                                    <span class="badge-dot" aria-hidden="true"></span>
                                    <?= e($status) ?>
                                </span>
                                <?php if (!empty($req['reviewer_username'])): ?>
                                    <div style="font-size: 0.7rem; color: var(--color-text-muted); margin-top: 2px;">
                                        By: <?= e($req['reviewer_username']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-right">
                                <div class="table-actions" style="justify-content: flex-end;">
                                    <a href="<?= url('/leaves/' . $req['id']) ?>" class="btn btn-secondary btn-sm" title="View Details">
                                        View
                                    </a>

                                    <?php if ($status === 'Pending' && can('leave.approve')): ?>
                                        <!-- Approve Action -->
                                        <form method="POST" action="<?= url('/leaves/' . $req['id'] . '/approve') ?>" style="display: inline;" onsubmit="return confirm('Confirm approval of leave request #<?= $req['id'] ?> for <?= addslashes($req['first_name'] . ' ' . $req['last_name']) ?>?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <span>✓</span> Approve
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($status === 'Pending' && can('leave.reject')): ?>
                                        <!-- Reject Action with Prompt -->
                                        <form method="POST" action="<?= url('/leaves/' . $req['id'] . '/reject') ?>" style="display: inline;" onsubmit="return promptRejectionReason(this, <?= $req['id'] ?>);">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="rejection_reason" value="">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <span>✕</span> Reject
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php $dtLabel = 'leave requests'; require __DIR__ . '/../partials/datatable_pagination.php'; ?>
</div>
</div>

<script>
function promptRejectionReason(form, reqId) {
    var reason = prompt('Please specify the reason for rejecting leave application #LR-' + String(reqId).padStart(3, '0') + ':');
    if (reason === null) {
        return false; // User cancelled prompt
    }
    form.querySelector('input[name="rejection_reason"]').value = reason.trim();
    return true;
}
</script>
