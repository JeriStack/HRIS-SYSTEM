<?php

declare(strict_types=1);

namespace Core;

use PDO;

/**
 * Reusable Server-Side DataTable Engine
 *
 * Offloads pagination, searching, and allowlisted sorting from the browser
 * to PHP & MySQL so every operational table renders compact, bounded pages
 * without crowding the UI or trusting client-side ordering.
 */
final class ServerDataTable
{
    public const DEFAULT_PER_PAGE = 10;

    /** @var list<int> */
    public const DEFAULT_ALLOWED_PER_PAGE = [10, 25, 50];

    /**
     * Parse and validate DataTable request parameters with strict allowlists.
     *
     * @param array<string, mixed> $query   Usually $_GET
     * @param array<string, mixed> $options Configuration options:
     *   - table_id: string
     *   - base_url: string
     *   - fragment: string (optional, e.g. 'audit-logs')
     *   - page_param: string (default 'page')
     *   - per_page_param: string (default 'per_page')
     *   - search_param: string (default 'q')
     *   - sort_param: string (default 'sort')
     *   - dir_param: string (default 'dir')
     *   - default_per_page: int (default 10)
     *   - allowed_per_page: list<int> (default [10, 25, 50])
     *   - default_sort: string (default '')
     *   - default_dir: string ('asc'|'desc', default 'asc')
     *   - allowed_sorts: array<string, string|callable>
     *   - preserve_params: array<string, mixed>
     * @return array<string, mixed>
     */
    public static function fromRequest(array $query, array $options = []): array
    {
        $pageParam = (string)($options['page_param'] ?? 'page');
        $perPageParam = (string)($options['per_page_param'] ?? 'per_page');
        $searchParam = (string)($options['search_param'] ?? 'q');
        $sortParam = (string)($options['sort_param'] ?? 'sort');
        $dirParam = (string)($options['dir_param'] ?? 'dir');

        $allowedPerPage = array_values(array_unique(array_map(
            'intval',
            (array)($options['allowed_per_page'] ?? self::DEFAULT_ALLOWED_PER_PAGE)
        )));
        if (empty($allowedPerPage)) {
            $allowedPerPage = self::DEFAULT_ALLOWED_PER_PAGE;
        }
        sort($allowedPerPage);

        $defaultPerPage = (int)($options['default_per_page'] ?? self::DEFAULT_PER_PAGE);
        if (!in_array($defaultPerPage, $allowedPerPage, true)) {
            $defaultPerPage = $allowedPerPage[0];
        }

        $requestedPerPage = isset($query[$perPageParam]) ? (int)$query[$perPageParam] : $defaultPerPage;
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : $defaultPerPage;

        $page = max(1, (int)($query[$pageParam] ?? 1));
        $search = trim((string)($query[$searchParam] ?? ''));
        if (mb_strlen($search) > 150) {
            $search = mb_substr($search, 0, 150);
        }

        $allowedSorts = (array)($options['allowed_sorts'] ?? []);
        $defaultSort = (string)($options['default_sort'] ?? '');
        $defaultDir = strtolower((string)($options['default_dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        $requestedSort = trim((string)($query[$sortParam] ?? ''));
        if ($requestedSort !== '' && array_key_exists($requestedSort, $allowedSorts)) {
            $sort = $requestedSort;
        } elseif ($defaultSort !== '' && array_key_exists($defaultSort, $allowedSorts)) {
            $sort = $defaultSort;
        } else {
            $sort = '';
        }

        $requestedDir = strtolower(trim((string)($query[$dirParam] ?? '')));
        $dir = in_array($requestedDir, ['asc', 'desc'], true) ? $requestedDir : $defaultDir;

        $preserve = [];
        foreach ((array)($options['preserve_params'] ?? []) as $k => $v) {
            if ($v !== null && $v !== '') {
                $preserve[(string)$k] = is_scalar($v) ? (string)$v : $v;
            }
        }

        return [
            'table_id'         => (string)($options['table_id'] ?? 'datatable'),
            'base_url'         => (string)($options['base_url'] ?? '/'),
            'fragment'         => ltrim((string)($options['fragment'] ?? ''), '#'),
            'page_param'       => $pageParam,
            'per_page_param'   => $perPageParam,
            'search_param'     => $searchParam,
            'sort_param'       => $sortParam,
            'dir_param'        => $dirParam,
            'page'             => $page,
            'per_page'         => $perPage,
            'default_per_page' => $defaultPerPage,
            'allowed_per_page' => $allowedPerPage,
            'search'           => $search,
            'sort'             => $sort,
            'dir'              => $dir,
            'default_sort'     => $defaultSort,
            'default_dir'      => $defaultDir,
            'allowed_sorts'    => $allowedSorts,
            'params'           => $preserve,
        ];
    }

    /**
     * Execute true database-level pagination & sorting via PDO.
     *
     * @param PDO                  $pdo
     * @param string               $countSql  Query returning scalar total count (no ORDER BY / LIMIT)
     * @param string               $dataSql   Query selecting rows WITHOUT trailing ORDER BY / LIMIT
     * @param array<string, mixed> $params    Named bind parameters for both queries
     * @param array<string, mixed> $state     State array from self::fromRequest()
     * @param string               $fallbackOrderBy Safe SQL ORDER BY expression (without 'ORDER BY')
     * @return array<string, mixed>
     */
    public static function paginateSql(
        PDO $pdo,
        string $countSql,
        string $dataSql,
        array $params,
        array $state,
        string $fallbackOrderBy = 'id DESC'
    ): array {
        $countStmt = $pdo->prepare($countSql);
        self::bindNamedParams($countStmt, $params);
        $countStmt->execute();
        $total = max(0, (int)$countStmt->fetchColumn());

        $perPage = max(1, (int)$state['per_page']);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($totalPages, max(1, (int)$state['page']));
        $offset = ($page - 1) * $perPage;

        $orderSql = self::resolveSqlOrderBy($state, $fallbackOrderBy);
        $finalSql = rtrim($dataSql) . "\nORDER BY {$orderSql}\nLIMIT :_dt_limit OFFSET :_dt_offset";

        $dataStmt = $pdo->prepare($finalSql);
        self::bindNamedParams($dataStmt, $params);
        $dataStmt->bindValue(':_dt_limit', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':_dt_offset', $offset, PDO::PARAM_INT);
        $dataStmt->execute();
        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

        return self::buildResult($rows, $total, $page, $perPage, $totalPages, $offset, $state);
    }

    /**
     * Perform server-side search, sorting, and pagination over an in-memory array
     * (useful when rows originate from domain services, config registries, or masked projections).
     *
     * @param array<int, array<string, mixed>> $items
     * @param array<string, mixed>             $state
     * @param list<string>                     $searchFields Row keys to match against $state['search']
     * @param array<string, string|callable>   $sortMap      Optional override map of sort key => field name or extractor callable
     * @return array<string, mixed>
     */
    public static function paginateArray(
        array $items,
        array $state,
        array $searchFields = [],
        array $sortMap = []
    ): array {
        $filtered = array_values($items);

        $search = trim((string)($state['search'] ?? ''));
        if ($search !== '' && !empty($searchFields)) {
            $needle = mb_strtolower($search);
            $filtered = array_values(array_filter(
                $filtered,
                static function (array $row) use ($searchFields, $needle): bool {
                    foreach ($searchFields as $field) {
                        $val = $row[$field] ?? '';
                        if (is_array($val)) {
                            $val = implode(' ', array_map('strval', $val));
                        }
                        if ($val !== '' && str_contains(mb_strtolower((string)$val), $needle)) {
                            return true;
                        }
                    }
                    return false;
                }
            ));
        }

        $sortKey = (string)($state['sort'] ?? '');
        $sortDir = strtolower((string)($state['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $effectiveSortMap = !empty($sortMap) ? $sortMap : (array)($state['allowed_sorts'] ?? []);

        if ($sortKey !== '' && array_key_exists($sortKey, $effectiveSortMap)) {
            $spec = $effectiveSortMap[$sortKey];
            usort($filtered, static function (array $a, array $b) use ($spec, $sortDir): int {
                $va = is_callable($spec) ? $spec($a) : ($a[(string)$spec] ?? '');
                $vb = is_callable($spec) ? $spec($b) : ($b[(string)$spec] ?? '');

                if (is_numeric($va) && is_numeric($vb)) {
                    $cmp = ((float)$va) <=> ((float)$vb);
                } else {
                    $cmp = strnatcasecmp((string)$va, (string)$vb);
                }

                return $sortDir === 'desc' ? -$cmp : $cmp;
            });
        }

        $total = count($filtered);
        $perPage = max(1, (int)$state['per_page']);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($totalPages, max(1, (int)$state['page']));
        $offset = ($page - 1) * $perPage;
        $rows = array_slice($filtered, $offset, $perPage);

        return self::buildResult($rows, $total, $page, $perPage, $totalPages, $offset, $state);
    }

    /**
     * Wrap already-paginated rows (from a specialized repository) into the unified DataTable shape
     * so views can still render the shared pagination & sortable-header partials.
     *
     * @param array<int, array<string, mixed>> $rows
     * @param int                              $total
     * @param array<string, mixed>             $state
     * @return array<string, mixed>
     */
    public static function wrapPaginated(array $rows, int $total, array $state): array
    {
        $total = max(0, $total);
        $perPage = max(1, (int)$state['per_page']);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($totalPages, max(1, (int)$state['page']));
        $offset = ($page - 1) * $perPage;

        return self::buildResult($rows, $total, $page, $perPage, $totalPages, $offset, $state);
    }

    /**
     * Resolve a strictly allowlisted SQL ORDER BY clause from DataTable state.
     *
     * @param array<string, mixed> $state
     */
    public static function resolveSqlOrderBy(array $state, string $fallbackOrderBy = 'id DESC'): string
    {
        $sortKey = (string)($state['sort'] ?? '');
        $allowed = (array)($state['allowed_sorts'] ?? []);
        $dir = strtolower((string)($state['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';

        if ($sortKey !== '' && isset($allowed[$sortKey]) && is_string($allowed[$sortKey])) {
            $expr = trim($allowed[$sortKey]);
            if ($expr !== '') {
                return "{$expr} {$dir}";
            }
        }

        return $fallbackOrderBy;
    }

    /**
     * Build a clean server-side URL preserving all active filters and applying overrides.
     *
     * @param array<string, mixed> $dt
     * @param array<string, mixed> $overrides
     */
    public static function buildUrl(array $dt, array $overrides = []): string
    {
        $params = (array)($dt['params'] ?? []);

        $searchParam = (string)($dt['search_param'] ?? 'q');
        $sortParam = (string)($dt['sort_param'] ?? 'sort');
        $dirParam = (string)($dt['dir_param'] ?? 'dir');
        $perPageParam = (string)($dt['per_page_param'] ?? 'per_page');
        $pageParam = (string)($dt['page_param'] ?? 'page');

        if (!empty($dt['search'])) {
            $params[$searchParam] = (string)$dt['search'];
        }
        if (!empty($dt['sort'])) {
            $params[$sortParam] = (string)$dt['sort'];
            $params[$dirParam] = (string)($dt['dir'] ?? 'asc');
        }
        if ((int)($dt['per_page'] ?? self::DEFAULT_PER_PAGE) !== (int)($dt['default_per_page'] ?? self::DEFAULT_PER_PAGE)) {
            $params[$perPageParam] = (int)$dt['per_page'];
        }
        if ((int)($dt['page'] ?? 1) > 1) {
            $params[$pageParam] = (int)$dt['page'];
        }

        foreach ($overrides as $key => $val) {
            if ($val === null || $val === '') {
                unset($params[$key]);
            } else {
                $params[$key] = $val;
            }
        }

        // Remove redundant page=1
        if (isset($params[$pageParam]) && (int)$params[$pageParam] <= 1) {
            unset($params[$pageParam]);
        }

        $baseUrl = url((string)($dt['base_url'] ?? '/'));
        $queryString = http_build_query($params);
        $fragment = !empty($dt['fragment']) ? '#' . (string)$dt['fragment'] : '';

        return $baseUrl . ($queryString !== '' ? '?' . $queryString : '') . $fragment;
    }

    /**
     * Return ARIA aria-sort attribute value for a column header.
     *
     * @param array<string, mixed> $dt
     */
    public static function ariaSort(array $dt, string $columnKey): string
    {
        if ((string)($dt['sort'] ?? '') !== $columnKey) {
            return 'none';
        }
        return strtolower((string)($dt['dir'] ?? 'asc')) === 'desc' ? 'descending' : 'ascending';
    }

    /**
     * Render an accessible clickable server-side sortable column header link.
     *
     * @param array<string, mixed> $dt
     */
    public static function sortHeader(array $dt, string $columnKey, string $label, string $align = 'left'): string
    {
        $isActive = ((string)($dt['sort'] ?? '') === $columnKey);
        $currentDir = strtolower((string)($dt['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $nextDir = ($isActive && $currentDir === 'asc') ? 'desc' : 'asc';

        $sortParam = (string)($dt['sort_param'] ?? 'sort');
        $dirParam = (string)($dt['dir_param'] ?? 'dir');
        $pageParam = (string)($dt['page_param'] ?? 'page');

        $href = self::buildUrl($dt, [
            $sortParam => $columnKey,
            $dirParam  => $nextDir,
            $pageParam => 1,
        ]);

        $stateClass = $isActive ? (' is-active is-' . $currentDir) : '';
        $alignClass = $align === 'right' ? ' is-right' : ($align === 'center' ? ' is-center' : '');
        $ariaLabel = sprintf(
            'Sort by %s (%s)',
            $label,
            $nextDir === 'desc' ? 'descending' : 'ascending'
        );

        $iconSvg = '<svg class="dt-sort-icon" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">'
            . '<path class="dt-sort-up" d="M8 3.25L11.25 6.75H4.75L8 3.25Z" fill="currentColor"/>'
            . '<path class="dt-sort-down" d="M8 12.75L4.75 9.25H11.25L8 12.75Z" fill="currentColor"/>'
            . '</svg>';

        return '<a href="' . e($href) . '" class="dt-sort-link' . $stateClass . $alignClass . '" data-dt-link aria-label="' . e($ariaLabel) . '">'
            . '<span>' . e($label) . '</span>'
            . $iconSvg
            . '</a>';
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, mixed>             $state
     * @return array<string, mixed>
     */
    private static function buildResult(
        array $rows,
        int $total,
        int $page,
        int $perPage,
        int $totalPages,
        int $offset,
        array $state
    ): array {
        return array_merge($state, [
            'rows'        => $rows,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'offset'      => $offset,
            'from'        => $total > 0 ? ($offset + 1) : 0,
            'to'          => min($total, $offset + count($rows)),
        ]);
    }

    /**
     * @param \PDOStatement        $stmt
     * @param array<string, mixed> $params
     */
    private static function bindNamedParams(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => $value) {
            $paramName = str_starts_with((string)$key, ':') ? (string)$key : ':' . $key;
            if (is_int($value)) {
                $stmt->bindValue($paramName, $value, PDO::PARAM_INT);
            } elseif (is_bool($value)) {
                $stmt->bindValue($paramName, $value, PDO::PARAM_BOOL);
            } elseif ($value === null) {
                $stmt->bindValue($paramName, null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue($paramName, (string)$value, PDO::PARAM_STR);
            }
        }
    }
}
