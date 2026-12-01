<?php

declare(strict_types=1);

namespace Tests\Unit;

use Core\ServerDataTable;
use PDO;
use PHPUnit\Framework\TestCase;

final class ServerDataTableTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('
            CREATE TABLE sample_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT NOT NULL,
                name TEXT NOT NULL,
                score INTEGER NOT NULL
            )
        ');

        $stmt = $this->pdo->prepare('INSERT INTO sample_items (code, name, score) VALUES (:code, :name, :score)');
        for ($i = 1; $i <= 25; $i++) {
            $stmt->execute([
                'code'  => sprintf('EMP-%03d', $i),
                'name'  => sprintf('Employee %02d', $i),
                'score' => $i * 10,
            ]);
        }
    }

    public function testFromRequestAppliesDefaultsAndSanitizesInputs(): void
    {
        $state = ServerDataTable::fromRequest(
            [
                'page'     => '-5',
                'per_page' => '9999',
                'q'        => '  alice  ',
                'sort'     => 'id; DROP TABLE users;--',
                'dir'      => 'INVALID',
            ],
            [
                'table_id'      => 'test-table',
                'base_url'      => '/hr/employees',
                'default_sort'  => 'code',
                'default_dir'   => 'desc',
                'allowed_sorts' => [
                    'code'  => 'code',
                    'name'  => 'name',
                    'score' => 'score',
                ],
                'preserve_params' => [
                    'status' => 'Active',
                    'empty'  => '',
                    'nullv'  => null,
                ],
            ]
        );

        $this->assertSame(1, $state['page']);
        $this->assertSame(ServerDataTable::DEFAULT_PER_PAGE, $state['per_page']);
        $this->assertSame('alice', $state['search']);
        $this->assertSame('code', $state['sort'], 'Non-allowlisted SQL injection sort must fall back to default_sort');
        $this->assertSame('desc', $state['dir']);
        $this->assertSame(['status' => 'Active'], $state['params']);
    }

    public function testPaginateSqlExecutesCountLimitOffsetAndClampsOutOfRangePage(): void
    {
        $state = ServerDataTable::fromRequest(
            ['page' => '2', 'per_page' => '10', 'sort' => 'score', 'dir' => 'desc'],
            [
                'table_id'      => 'sql-test',
                'base_url'      => '/items',
                'allowed_sorts' => ['score' => 'score', 'code' => 'code'],
            ]
        );

        $result = ServerDataTable::paginateSql(
            $this->pdo,
            'SELECT COUNT(*) FROM sample_items',
            'SELECT * FROM sample_items',
            [],
            $state,
            'id ASC'
        );

        $this->assertSame(25, $result['total']);
        $this->assertSame(3, $result['total_pages']);
        $this->assertSame(2, $result['page']);
        $this->assertSame(11, $result['from']);
        $this->assertSame(20, $result['to']);
        $this->assertCount(10, $result['rows']);
        $this->assertSame(150, (int)$result['rows'][0]['score']);
        $this->assertSame(60, (int)$result['rows'][9]['score']);

        // Out-of-range page clamps cleanly to last page (page 3, 5 rows)
        $overflowState = ServerDataTable::fromRequest(
            ['page' => '99', 'per_page' => '10'],
            ['allowed_sorts' => ['id' => 'id']]
        );
        $overflowResult = ServerDataTable::paginateSql(
            $this->pdo,
            'SELECT COUNT(*) FROM sample_items',
            'SELECT * FROM sample_items',
            [],
            $overflowState,
            'id ASC'
        );

        $this->assertSame(3, $overflowResult['page']);
        $this->assertSame(21, $overflowResult['from']);
        $this->assertSame(25, $overflowResult['to']);
        $this->assertCount(5, $overflowResult['rows']);
    }

    public function testPaginateArraySearchesSortsAndSlicesServerSide(): void
    {
        $items = [
            ['id' => 1, 'name' => 'Zara Mendoza', 'days' => 5],
            ['id' => 2, 'name' => 'Ana Santos', 'days' => 15],
            ['id' => 3, 'name' => 'Miguel Santos', 'days' => 2],
            ['id' => 4, 'name' => 'Bea Cruz', 'days' => 10],
        ];

        $state = ServerDataTable::fromRequest(
            ['q' => 'santos', 'sort' => 'days', 'dir' => 'asc', 'per_page' => '10'],
            [
                'allowed_sorts' => ['name' => 'name', 'days' => 'days'],
            ]
        );

        $result = ServerDataTable::paginateArray($items, $state, ['name']);

        $this->assertSame(2, $result['total']);
        $this->assertSame(1, $result['from']);
        $this->assertSame(2, $result['to']);
        $this->assertSame('Miguel Santos', $result['rows'][0]['name']);
        $this->assertSame('Ana Santos', $result['rows'][1]['name']);
    }

    public function testResolveSqlOrderByNeverInterpolatesUntrustedColumn(): void
    {
        $state = [
            'sort'          => 'malicious_col',
            'dir'           => 'desc',
            'allowed_sorts' => ['name' => 'e.last_name'],
        ];

        $this->assertSame(
            'e.id DESC',
            ServerDataTable::resolveSqlOrderBy($state, 'e.id DESC')
        );

        $validState = [
            'sort'          => 'name',
            'dir'           => 'desc',
            'allowed_sorts' => ['name' => 'e.last_name'],
        ];

        $this->assertSame(
            'e.last_name DESC',
            ServerDataTable::resolveSqlOrderBy($validState, 'e.id DESC')
        );
    }

    public function testBuildUrlAndSortHeaderPreserveFiltersAndEscapeMarkup(): void
    {
        $dt = ServerDataTable::fromRequest(
            ['q' => 'hr', 'sort' => 'name', 'dir' => 'asc', 'page' => '2', 'per_page' => '25'],
            [
                'base_url'        => '/hr/employees',
                'fragment'        => 'directory',
                'allowed_sorts'   => ['name' => 'e.last_name', 'email' => 'e.email'],
                'preserve_params' => ['status' => 'Active'],
            ]
        );

        $page1Url = ServerDataTable::buildUrl($dt, ['page' => 1]);
        $this->assertStringContainsString('status=Active', $page1Url);
        $this->assertStringContainsString('q=hr', $page1Url);
        $this->assertStringContainsString('per_page=25', $page1Url);
        $this->assertStringNotContainsString('page=1', $page1Url);
        $this->assertStringEndsWith('#directory', $page1Url);

        $this->assertSame('ascending', ServerDataTable::ariaSort($dt, 'name'));
        $this->assertSame('none', ServerDataTable::ariaSort($dt, 'email'));

        $headerHtml = ServerDataTable::sortHeader($dt, 'name', 'Full Name');
        $this->assertStringContainsString('class="dt-sort-link is-active is-asc"', $headerHtml);
        $this->assertStringContainsString('dir=desc', $headerHtml);
        $this->assertStringContainsString('data-dt-link', $headerHtml);
        $this->assertStringContainsString('Full Name', $headerHtml);
    }
}
