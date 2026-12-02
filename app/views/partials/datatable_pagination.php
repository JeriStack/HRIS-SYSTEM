<?php
/**
 * Reusable Server-Side DataTable Pagination Footer Partial
 *
 * Expected variable:
 *   $dt (array) — normalized result from Core\ServerDataTable::paginateSql/paginateArray/wrapPaginated
 * Optional variables:
 *   $dtLabel (string) — plural entity label (default: 'entries')
 */

use Core\ServerDataTable;

if (!isset($dt) || !is_array($dt)) {
    return;
}

$total = (int)($dt['total'] ?? 0);
$page = max(1, (int)($dt['page'] ?? 1));
$totalPages = max(1, (int)($dt['total_pages'] ?? 1));
$perPage = max(1, (int)($dt['per_page'] ?? ServerDataTable::DEFAULT_PER_PAGE));
$from = (int)($dt['from'] ?? 0);
$to = (int)($dt['to'] ?? 0);
$allowedPerPage = (array)($dt['allowed_per_page'] ?? ServerDataTable::DEFAULT_ALLOWED_PER_PAGE);
$pageParam = (string)($dt['page_param'] ?? 'page');
$perPageParam = (string)($dt['per_page_param'] ?? 'per_page');
$entityLabel = isset($dtLabel) && is_string($dtLabel) && $dtLabel !== '' ? $dtLabel : 'entries';
$tableId = (string)($dt['table_id'] ?? 'datatable');

if ($total === 0) {
    return;
}

// Compute compact page number window: always show 1, last, and [page-1..page+1]
$windowPages = [];
for ($p = 1; $p <= $totalPages; $p++) {
    if ($p === 1 || $p === $totalPages || abs($p - $page) <= 1) {
        $windowPages[] = $p;
    }
}
$windowPages = array_values(array_unique($windowPages));
sort($windowPages);
?>
<div class="dt-footer" data-dt-footer="<?= e($tableId) ?>">
    <div class="dt-info tabular-nums" aria-live="polite">
        Showing <strong><?= $from ?></strong>&ndash;<strong><?= $to ?></strong> of <strong><?= $total ?></strong> <?= e($entityLabel) ?>
    </div>

    <div class="dt-controls">
        <label class="dt-per-page">
            <span>Rows</span>
            <select
                class="dt-per-page-select"
                name="<?= e($perPageParam) ?>"
                aria-label="Rows per page"
                data-dt-per-page
            >
                <?php foreach ($allowedPerPage as $optSize): ?>
                    <?php
                    $optUrl = ServerDataTable::buildUrl($dt, [
                        $perPageParam => (int)$optSize,
                        $pageParam    => 1,
                    ]);
                    ?>
                    <option
                        value="<?= (int)$optSize ?>"
                        data-url="<?= e($optUrl) ?>"
                        <?= $perPage === (int)$optSize ? 'selected' : '' ?>
                    ><?= (int)$optSize ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <?php if ($totalPages > 1): ?>
            <nav class="dt-pages" aria-label="<?= e(ucfirst($entityLabel)) ?> pagination">
                <?php if ($page > 1): ?>
                    <a
                        href="<?= e(ServerDataTable::buildUrl($dt, [$pageParam => $page - 1])) ?>"
                        class="dt-page-btn"
                        data-dt-link
                        aria-label="Previous page"
                    >&lsaquo; Prev</a>
                <?php else: ?>
                    <span class="dt-page-btn is-disabled" aria-disabled="true">&lsaquo; Prev</span>
                <?php endif; ?>

                <?php
                $prevPageNum = 0;
                foreach ($windowPages as $pNum):
                    if ($prevPageNum > 0 && $pNum - $prevPageNum > 1):
                ?>
                    <span class="dt-page-ellipsis" aria-hidden="true">&hellip;</span>
                <?php
                    endif;
                    $prevPageNum = $pNum;
                    if ($pNum === $page):
                ?>
                    <span class="dt-page-btn is-active" aria-current="page"><?= $pNum ?></span>
                <?php else: ?>
                    <a
                        href="<?= e(ServerDataTable::buildUrl($dt, [$pageParam => $pNum])) ?>"
                        class="dt-page-btn"
                        data-dt-link
                        aria-label="Page <?= $pNum ?>"
                    ><?= $pNum ?></a>
                <?php
                    endif;
                endforeach;
                ?>

                <?php if ($page < $totalPages): ?>
                    <a
                        href="<?= e(ServerDataTable::buildUrl($dt, [$pageParam => $page + 1])) ?>"
                        class="dt-page-btn"
                        data-dt-link
                        aria-label="Next page"
                    >Next &rsaquo;</a>
                <?php else: ?>
                    <span class="dt-page-btn is-disabled" aria-disabled="true">Next &rsaquo;</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
