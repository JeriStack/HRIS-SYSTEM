<?php
/**
 * Employee Self-Service: My Leave Requests
 * Server-side searchable, sortable, and paginated table of leave applications.
 */
use Core\ServerDataTable;

$requests = $requests ?? $leaveRequests ?? [];
$dt = $dt ?? [];
$activeStatus = (string)($initialStatus ?? 'all');
$counts = $statusCounts ?? [
    'all'       => count($requests),
    'Pending'   => 0,
    'Approved'  => 0,
    'Rejected'  => 0,
    'Cancelled' => 0,
];
$searchVal = (string)($dt['search'] ?? '');
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">My Leave Requests</h1>
        <p class="page-subtitle">Track approval status, review notes, and history of your leave applications</p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/employee/leave-balances') ?>" class="btn btn-secondary">
            <?= icon('calendar-check', 16) ?>
            <span>Leave Balances</span>
        </a>
        <a href="<?= url('/leaves/apply') ?>" class="btn btn-primary">
            <?= icon('plus', 16) ?>
            <span>File Leave Request</span>
        </a>
    </div>
</div>

<!-- Requests Table Card -->
<div class="card" data-server-datatable="emp-leave-requests">
    <!-- Filter & Search Toolbar (Server-Side) -->
    <div class="emp-filter-toolbar">
        <div class="emp-filter-pills" role="navigation" aria-label="Filter leave requests by status">
            <?php foreach (['all' => 'All', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Rejected' => 'Rejected', 'Cancelled' => 'Cancelled'] as $stKey => $stLabel):
                $isActivePill = ($activeStatus === $stKey);
                $pillUrl = ServerDataTable::buildUrl($dt, [
                    'status' => $stKey === 'all' ? null : $stKey,
                    'page'   => 1,
                ]);
            ?>
                <a href="<?= e($pillUrl) ?>" class="emp-filter-pill<?= $isActivePill ? ' active' : '' ?>" data-status-filter="<?= e($stKey) ?>" data-dt-link<?= $isActivePill ? ' aria-current="page"' : '' ?>>
                    <span><?= e($stLabel) ?></span>
                    <span class="emp-filter-count"><?= (int)($counts[$stKey] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" action="<?= url('/employee/leave-requests') ?>" class="emp-search-box" data-dt-form style="display: flex; align-items: center; gap: 0.4rem;">
            <?php if ($activeStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= e($activeStatus) ?>">
            <?php endif; ?>
            <?php if (!empty($dt['sort'])): ?>
                <input type="hidden" name="sort" value="<?= e((string)$dt['sort']) ?>">
                <input type="hidden" name="dir" value="<?= e((string)($dt['dir'] ?? 'desc')) ?>">
            <?php endif; ?>
            <?php if ((int)($dt['per_page'] ?? 10) !== (int)($dt['default_per_page'] ?? 10)): ?>
                <input type="hidden" name="per_page" value="<?= (int)$dt['per_page'] ?>">
            <?php endif; ?>
            <span class="emp-search-icon"><?= icon('search', 15) ?></span>
            <input
                type="search"
                id="leaveRequestSearch"
                name="q"
                value="<?= e($searchVal) ?>"
                class="form-control"
                placeholder="Search type, reason, or dates..."
                aria-label="Search leave requests"
                data-dt-search
            >
            <?php if ($searchVal !== ''): ?>
                <a href="<?= e(ServerDataTable::buildUrl($dt, ['q' => null, 'page' => 1])) ?>" class="btn btn-secondary btn-sm" data-dt-link>Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-body p-0">
        <?php if (!empty($requests)) : ?>
            <div class="table-responsive">
                <table class="data-table" id="employeeRequestsTable">
                    <thead>
                        <tr>
                            <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'id') ?>"><?= ServerDataTable::sortHeader($dt, 'id', 'Ref #') ?></th>
                            <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'leave_name') ?>"><?= ServerDataTable::sortHeader($dt, 'leave_name', 'Leave Type') ?></th>
                            <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'start_date') ?>"><?= ServerDataTable::sortHeader($dt, 'start_date', 'Dates') ?></th>
                            <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'number_of_days') ?>"><?= ServerDataTable::sortHeader($dt, 'number_of_days', 'Duration') ?></th>
                            <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'created_at') ?>"><?= ServerDataTable::sortHeader($dt, 'created_at', 'Date Filed') ?></th>
                            <th aria-sort="<?= ServerDataTable::ariaSort($dt, 'status') ?>"><?= ServerDataTable::sortHeader($dt, 'status', 'Status') ?></th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req) :
                            $id = (int)$req['id'];
                            $status = $req['status'] ?? 'Pending';
                            $badgeClass = match ($status) {
                                'Approved'  => 'badge-success',
                                'Rejected'  => 'badge-danger',
                                'Cancelled' => 'badge-neutral',
                                default     => 'badge-warning',
                            };
                            $startStr = !empty($req['start_date']) ? date('M j, Y', strtotime($req['start_date'])) : '—';
                            $endStr = !empty($req['end_date']) ? date('M j, Y', strtotime($req['end_date'])) : '—';
                            $filedStr = !empty($req['created_at']) ? date('M j, Y', strtotime($req['created_at'])) : '—';
                            $days = (int)($req['number_of_days'] ?? $req['total_days'] ?? 1);
                            $leaveName = $req['leave_name'] ?? $req['leave_type_name'] ?? 'Leave';
                            ?>
                            <tr data-request-status="<?= e($status) ?>">
                                <td class="text-muted text-xs font-semibold tabular-nums">#<?= $id ?></td>
                                <td>
                                    <span class="font-semibold text-main"><?= e($leaveName) ?></span>
                                    <?php if (!empty($req['classification']) || !empty($req['is_confidential']) || (($req['entitlement_unit'] ?? 'working_days') === 'calendar_days')): ?>
                                        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 0.25rem; margin-top: 0.25rem;">
                                            <?php if (!empty($req['classification'])): ?>
                                                <span class="badge <?= $req['classification'] === 'Statutory' ? 'badge-statutory' : 'badge-company' ?>" style="font-size: 0.6875rem;">
                                                    <?= e((string)$req['classification']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if (($req['entitlement_unit'] ?? 'working_days') === 'calendar_days'): ?>
                                                <span class="badge badge-info" style="font-size: 0.6875rem;">Calendar Days</span>
                                            <?php endif; ?>
                                            <?php if (isset($req['is_paid']) && (int)$req['is_paid'] === 0): ?>
                                                <span class="badge badge-unpaid" style="font-size: 0.6875rem;">Unpaid</span>
                                            <?php endif; ?>
                                            <?php if (!empty($req['is_confidential'])): ?>
                                                <span class="badge badge-confidential" style="font-size: 0.6875rem;">Confidential</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-sm tabular-nums">
                                    <div><?= e($startStr) ?></div>
                                    <?php if ($startStr !== $endStr) : ?>
                                        <div class="text-xs text-muted">to <?= e($endStr) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="tabular-nums">
                                    <span class="font-semibold"><?= $days ?></span>
                                    <span class="text-xs text-muted"><?= $days === 1 ? 'day' : 'days' ?></span>
                                </td>
                                <td class="text-xs text-muted tabular-nums"><?= e($filedStr) ?></td>
                                <td>
                                    <span class="badge <?= $badgeClass ?> badge-dot"><?= e($status) ?></span>
                                    <?php if (($req['info_request_status'] ?? 'None') === 'Requested'): ?>
                                        <div style="margin-top: 0.25rem;"><span class="badge badge-danger" style="font-size: 0.6875rem;">Clarification Needed</span></div>
                                    <?php elseif (($req['info_request_status'] ?? 'None') === 'Responded'): ?>
                                        <div style="margin-top: 0.25rem;"><span class="badge badge-info" style="font-size: 0.6875rem;">Clarification Sent</span></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right">
                                    <div class="inline-flex gap-2">
                                        <a href="<?= url('/leaves/' . $id) ?>" class="btn btn-secondary btn-sm">
                                            View
                                        </a>
                                        <?php if ($status === 'Pending') : ?>
                                            <button
                                                type="button"
                                                class="btn btn-outline-danger btn-sm js-cancel-leave-btn"
                                                data-leave-id="<?= $id ?>"
                                                data-leave-type="<?= e($leaveName) ?>"
                                                data-leave-dates="<?= e($startStr . ($startStr !== $endStr ? ' – ' . $endStr : '')) ?>"
                                            >
                                                Cancel
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php $dtLabel = 'leave requests'; require __DIR__ . '/../partials/datatable_pagination.php'; ?>
        <?php else : ?>
            <div class="empty-state">
                <div class="empty-state-icon"><?= icon('file-text', 40) ?></div>
                <h3 class="empty-state-title"><?= ($searchVal !== '' || $activeStatus !== 'all') ? 'No Matching Leave Requests' : 'No Leave Requests Submitted' ?></h3>
                <p class="empty-state-desc">
                    <?= ($searchVal !== '' || $activeStatus !== 'all')
                        ? 'No applications match your selected status filter or search query.'
                        : 'You have not filed any leave applications yet. Click below to submit your first request.' ?>
                </p>
                <?php if ($searchVal !== '' || $activeStatus !== 'all'): ?>
                    <a href="<?= url('/employee/leave-requests') ?>" class="btn btn-secondary" data-dt-link>Clear Filters</a>
                <?php else: ?>
                    <a href="<?= url('/leaves/apply') ?>" class="btn btn-primary">
                        <?= icon('plus', 16) ?>
                        <span>File Leave Request</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Accessible Cancellation Confirmation Modal -->
<div class="modal-backdrop" id="cancelLeaveModal" role="dialog" aria-modal="true" aria-labelledby="cancelModalTitle" aria-hidden="true">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title" id="cancelModalTitle">Cancel Leave Request</h2>
            <button type="button" class="modal-close" id="closeCancelModalBtn" aria-label="Close dialog">
                <?= icon('x', 18) ?>
            </button>
        </div>
        <div class="modal-body">
            <p class="text-sm text-main mb-3">
                Are you sure you want to cancel your pending <strong id="cancelModalLeaveType">Leave</strong> request for <strong id="cancelModalLeaveDates"></strong>?
            </p>
            <p class="text-xs text-muted">
                This action will mark the request as Cancelled and remove it from the HR approval queue.
            </p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" id="dismissCancelModalBtn">Keep Request</button>
            <form method="POST" action="" id="cancelLeaveForm" style="display: inline;">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger">Confirm Cancellation</button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Cancellation Modal (event-delegated so it continues working across server-side PJAX swaps)
    const modal = document.getElementById('cancelLeaveModal');
    const cancelForm = document.getElementById('cancelLeaveForm');
    const typeSpan = document.getElementById('cancelModalLeaveType');
    const datesSpan = document.getElementById('cancelModalLeaveDates');
    const closeBtn = document.getElementById('closeCancelModalBtn');
    const dismissBtn = document.getElementById('dismissCancelModalBtn');
    const baseCancelUrl = <?= json_encode(url('/leaves/')) ?>;

    function closeModal() {
        if (!modal) return;
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-cancel-leave-btn');
        if (!btn) return;
        const leaveId = btn.getAttribute('data-leave-id');
        const leaveType = btn.getAttribute('data-leave-type') || 'Leave';
        const leaveDates = btn.getAttribute('data-leave-dates') || '';

        if (cancelForm) {
            cancelForm.action = baseCancelUrl.replace(/\/$/, '') + '/' + encodeURIComponent(leaveId) + '/cancel';
        }
        if (typeSpan) typeSpan.textContent = leaveType;
        if (datesSpan) datesSpan.textContent = leaveDates;

        if (modal) {
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
        }
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (dismissBtn) dismissBtn.addEventListener('click', closeModal);
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });
    }
});
</script>
