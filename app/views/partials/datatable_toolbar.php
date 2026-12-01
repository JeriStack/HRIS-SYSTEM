<?php
/**
 * Reusable Server-Side DataTable Search Toolbar Partial
 *
 * Expected variable:
 *   $dt (array) — normalized result from Core\ServerDataTable
 * Optional variables:
 *   $dtSearchPlaceholder (string) — placeholder text for server-side search box
 */

use Core\ServerDataTable;

if (!isset($dt) || !is_array($dt)) {
    return;
}

$searchParam = (string)($dt['search_param'] ?? 'q');
$pageParam = (string)($dt['page_param'] ?? 'page');
$perPageParam = (string)($dt['per_page_param'] ?? 'per_page');
$sortParam = (string)($dt['sort_param'] ?? 'sort');
$dirParam = (string)($dt['dir_param'] ?? 'dir');
$searchVal = (string)($dt['search'] ?? '');
$placeholder = isset($dtSearchPlaceholder) && is_string($dtSearchPlaceholder) && $dtSearchPlaceholder !== ''
    ? $dtSearchPlaceholder
    : 'Search records...';
$actionUrl = url((string)($dt['base_url'] ?? '/')) . (!empty($dt['fragment']) ? '#' . (string)$dt['fragment'] : '');
$resetUrl = ServerDataTable::buildUrl($dt, [
    $searchParam => null,
    $pageParam   => 1,
]);
$preserved = (array)($dt['params'] ?? []);
?>
<div class="dt-toolbar">
    <form method="GET" action="<?= e($actionUrl) ?>" class="dt-search-form" data-dt-form>
        <?php foreach ($preserved as $pk => $pv): ?>
            <?php if ($pk === $searchParam || $pk === $pageParam || is_array($pv)) { continue; } ?>
            <input type="hidden" name="<?= e((string)$pk) ?>" value="<?= e((string)$pv) ?>">
        <?php endforeach; ?>
        <?php if (!empty($dt['sort'])): ?>
            <input type="hidden" name="<?= e($sortParam) ?>" value="<?= e((string)$dt['sort']) ?>">
            <input type="hidden" name="<?= e($dirParam) ?>" value="<?= e((string)($dt['dir'] ?? 'asc')) ?>">
        <?php endif; ?>
        <?php if ((int)($dt['per_page'] ?? 10) !== (int)($dt['default_per_page'] ?? 10)): ?>
            <input type="hidden" name="<?= e($perPageParam) ?>" value="<?= (int)$dt['per_page'] ?>">
        <?php endif; ?>

        <div class="dt-search-input-wrap">
            <input
                type="search"
                name="<?= e($searchParam) ?>"
                value="<?= e($searchVal) ?>"
                class="form-input dt-search-input"
                placeholder="<?= e($placeholder) ?>"
                aria-label="<?= e($placeholder) ?>"
                data-dt-search
            >
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
        <?php if ($searchVal !== ''): ?>
            <a href="<?= e($resetUrl) ?>" class="btn btn-secondary btn-sm" data-dt-link>Clear</a>
        <?php endif; ?>
    </form>

    <div class="dt-toolbar-meta tabular-nums">
        <?php if ((int)($dt['total'] ?? 0) > 0): ?>
            <span>Page <?= (int)($dt['page'] ?? 1) ?> of <?= (int)($dt['total_pages'] ?? 1) ?></span>
        <?php endif; ?>
    </div>
</div>
