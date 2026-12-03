<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Console\Kernel;
use App\Controllers\Api\CronController;
use DateTimeInterface;
use PHPUnit\Framework\TestCase;

class CronControllerTest extends TestCase
{
    private string|false $previousSecret;

    protected function setUp(): void
    {
        $this->previousSecret = getenv('CRON_SECRET');
    }

    protected function tearDown(): void
    {
        if ($this->previousSecret === false) {
            putenv('CRON_SECRET');
            unset($_ENV['CRON_SECRET']);
        } else {
            putenv('CRON_SECRET=' . $this->previousSecret);
            $_ENV['CRON_SECRET'] = $this->previousSecret;
        }
        unset($_SERVER['HTTP_AUTHORIZATION'], $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $_SERVER['HTTP_X_CRON_SECRET']);
    }

    public function test_fails_closed_when_cron_secret_is_missing_or_too_short(): void
    {
        putenv('CRON_SECRET');
        unset($_ENV['CRON_SECRET']);

        $controller = new CronController();
        $resMissing = $controller->execute('any-token');
        $this->assertSame(503, $resMissing['code']);
        $this->assertSame('error', $resMissing['body']['status']);

        putenv('CRON_SECRET=too-short');
        $resShort = $controller->execute('too-short');
        $this->assertSame(503, $resShort['code']);
    }

    public function test_rejects_missing_or_invalid_token(): void
    {
        $secret = str_repeat('a', 32);
        putenv('CRON_SECRET=' . $secret);

        $controller = new CronController();

        $resEmpty = $controller->execute('');
        $this->assertSame(403, $resEmpty['code']);

        $resWrong = $controller->execute(str_repeat('b', 32));
        $this->assertSame(403, $resWrong['code']);
    }

    public function test_executes_due_tasks_with_valid_bearer_header_and_captures_stdout(): void
    {
        $secret = 'valid-cron-secret-token-with-32-chars!';
        putenv('CRON_SECRET=' . $secret);
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $secret;

        $stubKernel = new class () extends Kernel {
            public function __construct()
            {
            }

            public function runDueTasks(?DateTimeInterface $now = null): array
            {
                echo "[test-task] noisy CLI stdout that must not leak into JSON\n";
                return [
                    'total_due' => 2,
                    'executed'  => 2,
                    'skipped'   => 0,
                    'failed'    => 0,
                    'results'   => [
                        'process-notifications' => [
                            'success'     => true,
                            'skipped'     => false,
                            'duration_ms' => 12.5,
                            'exit_code'   => 0,
                            'error'       => null,
                        ],
                        'process-announcements' => [
                            'success'     => true,
                            'skipped'     => false,
                            'duration_ms' => 4.2,
                            'exit_code'   => 0,
                            'error'       => null,
                        ],
                    ],
                ];
            }
        };

        $controller = new CronController();
        $result = $controller->execute(null, $stubKernel);

        $this->assertSame(200, $result['code']);
        $this->assertSame('success', $result['body']['status']);
        $this->assertSame(2, $result['body']['data']['executed']);
        $this->assertSame(0, $result['body']['data']['failed']);
        $this->assertArrayHasKey('process-notifications', $result['body']['data']['tasks']);
        $this->assertArrayHasKey('process-announcements', $result['body']['data']['tasks']);
    }

    public function test_accepts_x_cron_secret_header_and_reports_task_failures(): void
    {
        $secret = 'another-valid-cron-secret-32-chars!!';
        putenv('CRON_SECRET=' . $secret);
        $_SERVER['HTTP_X_CRON_SECRET'] = $secret;

        $failingKernel = new class () extends Kernel {
            public function __construct()
            {
            }

            public function runDueTasks(?DateTimeInterface $now = null): array
            {
                return [
                    'total_due' => 1,
                    'executed'  => 0,
                    'skipped'   => 0,
                    'failed'    => 1,
                    'results'   => [
                        'cleanup-sessions' => [
                            'success'     => false,
                            'skipped'     => false,
                            'duration_ms' => 3.1,
                            'exit_code'   => 1,
                            'error'       => 'Simulated failure',
                        ],
                    ],
                ];
            }
        };

        $controller = new CronController();
        $result = $controller->execute(null, $failingKernel);

        $this->assertSame(500, $result['code']);
        $this->assertSame('error', $result['body']['status']);
        $this->assertSame(1, $result['body']['data']['failed']);
    }
}
