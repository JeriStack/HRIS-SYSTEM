<?php
/**
 * Notifications & Alerts View
 * Server-side paginated and searchable notification inbox with read-state management.
 */
use Core\ServerDataTable;

$notifications = $notifications ?? [];
$dt = $dt ?? [];
$activeState = (string)($activeState ?? 'all');
$notifCounts = $notifCounts ?? [
    'all'    => count($notifications),
    'unread' => (int)($unreadCount ?? 0),
    'read'   => max(0, count($notifications) - (int)($unreadCount ?? 0)),
];
$unreadNotifications = (int)($notifCounts['unread'] ?? 0);
$readNotifications = (int)($notifCounts['read'] ?? 0);
$allNotificationsCount = (int)($notifCounts['all'] ?? 0);
$searchVal = (string)($dt['search'] ?? '');
?>

<div class="page-header">
    <div>
        <div class="inline-flex items-center gap-3">
            <h1 class="page-title">Notifications</h1>
            <?php if ($unreadNotifications > 0) : ?>
                <span class="badge badge-primary"><?= $unreadNotifications ?> unread</span>
            <?php endif; ?>
        </div>
        <p class="page-subtitle">Updates on your leave requests, approvals, and account activity</p>
    </div>
    <?php if ($unreadNotifications > 0) : ?>
        <div class="page-actions">
            <form method="POST" action="<?= url('/notifications/mark-all-read') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-secondary">
                    <?= icon('check', 16) ?>
                    <span>Mark All as Read</span>
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div class="card" data-server-datatable="user-notifications">
    <?php if ($allNotificationsCount > 0) : ?>
        <!-- Server-Side Filter & Search Bar -->
        <div class="emp-filter-toolbar">
            <div class="emp-filter-pills" role="navigation" aria-label="Filter notifications">
                <?php foreach (['all' => ['All', $allNotificationsCount], 'unread' => ['Unread', $unreadNotifications], 'read' => ['Read', $readNotifications]] as $stKey => [$stLabel, $stCount]):
                    $isActiveState = ($activeState === $stKey);
                    $stateUrl = ServerDataTable::buildUrl($dt, [
                        'state' => $stKey === 'all' ? null : $stKey,
                        'page'  => 1,
                    ]);
                ?>
                    <a href="<?= e($stateUrl) ?>" class="emp-filter-pill<?= $isActiveState ? ' active' : '' ?>" data-notif-filter="<?= e($stKey) ?>" data-dt-link<?= $isActiveState ? ' aria-current="page"' : '' ?>>
                        <span><?= e($stLabel) ?></span>
                        <span class="emp-filter-count"><?= (int)$stCount ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="GET" action="<?= url('/notifications') ?>" class="emp-search-box" data-dt-form style="display: flex; align-items: center; gap: 0.4rem;">
                <?php if ($activeState !== 'all'): ?>
                    <input type="hidden" name="state" value="<?= e($activeState) ?>">
                <?php endif; ?>
                <?php if ((int)($dt['per_page'] ?? 10) !== (int)($dt['default_per_page'] ?? 10)): ?>
                    <input type="hidden" name="per_page" value="<?= (int)$dt['per_page'] ?>">
                <?php endif; ?>
                <span class="emp-search-icon"><?= icon('search', 15) ?></span>
                <input
                    type="search"
                    id="notificationSearch"
                    name="q"
                    value="<?= e($searchVal) ?>"
                    class="form-control"
                    placeholder="Search notifications..."
                    aria-label="Search notifications"
                    data-dt-search
                >
                <?php if ($searchVal !== ''): ?>
                    <a href="<?= e(ServerDataTable::buildUrl($dt, ['q' => null, 'page' => 1])) ?>" class="btn btn-secondary btn-sm" data-dt-link>Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card-body p-0">
            <?php if (!empty($notifications)) : ?>
                <div class="emp-notif-list" id="notificationListContainer">
                <?php foreach ($notifications as $n) :
                    $isUnread = empty($n['is_read']);
                    $type = strtolower($n['type'] ?? 'info');
                    $iconName = match ($type) {
                        'success' => 'check-circle',
                        'warning' => 'alert-triangle',
                        'error', 'danger' => 'x-circle',
                        default   => 'bell',
                    };
                    $iconTone = match ($type) {
                        'success' => 'emp-notif-icon-success',
                        'warning' => 'emp-notif-icon-warning',
                        'error', 'danger' => 'emp-notif-icon-danger',
                        default   => 'emp-notif-icon-info',
                    };
                    $createdFormatted = !empty($n['created_at']) ? date('M j, Y \a\t g:i A', strtotime($n['created_at'])) : '';
                    ?>
                    <div
                        class="emp-notif-item <?= $isUnread ? 'is-unread' : '' ?>"
                        data-read-state="<?= $isUnread ? 'unread' : 'read' ?>"
                    >
                        <div class="emp-notif-icon <?= $iconTone ?>">
                            <?= icon($iconName, 18) ?>
                        </div>

                        <?php $notifLink = !empty($n['link']) ? url('/' . $n['link']) : null; ?>
                        <<?= $notifLink ? 'a href="' . e($notifLink) . '" data-notif-open="' . (int)$n['id'] . '" data-notif-unread="' . ($isUnread ? '1' : '0') . '"' : 'div' ?> class="emp-notif-content<?= $notifLink ? ' emp-notif-link' : '' ?>">
                            <div class="emp-notif-title-row">
                                <span class="emp-notif-title">
                                    <?php if ($isUnread) : ?>
                                        <span class="emp-unread-dot" aria-hidden="true" title="Unread notification"></span>
                                        <span class="sr-only">Unread: </span>
                                    <?php endif; ?>
                                    <?= e($n['title'] ?? 'Notification') ?>
                                </span>
                                <span class="emp-notif-time tabular-nums"><?= e($createdFormatted) ?></span>
                            </div>
                            <p class="emp-notif-msg"><?= e($n['message'] ?? '') ?></p>
                        </<?= $notifLink ? 'a' : 'div' ?>>

                        <div class="emp-notif-actions">
                            <?php if ($isUnread) : ?>
                                <form method="POST" action="<?= url('/notifications/' . (int)$n['id'] . '/read') ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-secondary btn-sm" title="Mark notification as read">
                                        Mark Read
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" action="<?= url('/notifications/' . (int)$n['id'] . '/delete') ?>" data-confirm="Delete this notification? This cannot be undone.">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-secondary btn-sm btn-icon" title="Delete notification" aria-label="Delete notification: <?= e($n['title'] ?? 'Notification') ?>">
                                    <?= icon('trash', 15) ?>
                                </button>
                            </form>
                        </div>                    </div>
                <?php endforeach; ?>
                </div>
                <?php $dtLabel = 'notifications'; require __DIR__ . '/../partials/datatable_pagination.php'; ?>
            <?php else : ?>
                <div id="notifFilterEmptyState" class="empty-state">
                    <div class="empty-state-icon"><?= icon('bell-off', 32) ?></div>
                    <h3 class="empty-state-title">No Matching Notifications</h3>
                    <p class="empty-state-desc">No notifications match your current filter or search criteria.</p>
                    <a href="<?= url('/notifications') ?>" class="btn btn-secondary btn-sm" data-dt-link>Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    <?php else : ?>
        <div class="card-body">
            <div class="empty-state">
                <div class="empty-state-icon"><?= icon('bell', 40) ?></div>
                <h3 class="empty-state-title">No Notifications Yet</h3>
                <p class="empty-state-desc">You are all caught up. Updates regarding your leave requests and profile will appear here.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Event-delegated handlers so mark-read and delete-confirm survive server-side PJAX swaps.
    const csrfToken = <?= json_encode(csrf_token()) ?>;
    const readBaseUrl = <?= json_encode(url('/notifications')) ?>;
    document.addEventListener('click', function (ev) {
        const link = ev.target.closest('a[data-notif-open]');
        if (!link) return;
        if (link.getAttribute('data-notif-unread') !== '1' || typeof window.fetch !== 'function') {
            return;
        }
        fetch(readBaseUrl + '/' + link.getAttribute('data-notif-open') + '/read', {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrfToken }
        });
    });
    document.addEventListener('submit', function (ev) {
        const form = ev.target.closest('form[data-confirm]');
        if (!form) return;
        if (!window.confirm(form.getAttribute('data-confirm'))) {
            ev.preventDefault();
        }
    });
});
</script>
