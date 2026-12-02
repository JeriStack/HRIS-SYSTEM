<?php

/**
 * Authenticated HTTP Cron & Keep-Alive Controller
 * Employee HRIS & Leave Management System (NEXORA HR)
 *
 * Allows external schedulers (e.g. GitHub Actions, cron-job.org) to keep PaaS
 * instances warm while securely executing due scheduled tasks registered in
 * App\Console\Kernel (announcement publishing, outbox/queue drain, OTP/session
 * cleanup, leave reminders, and temp export cleanup).
 */

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Console\Kernel;
use Throwable;

class CronController extends ApiController
{
    private const MIN_SECRET_LENGTH = 24;

    /**
     * HTTP entrypoint: POST /api/v1/cron/run
     */
    public function run(): void
    {
        $result = $this->execute();
        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            header('X-Content-Type-Options: nosniff');
        }
        json_response($result['body'], $result['code']);
    }

    /**
     * Validate the bearer/header secret and execute all due scheduled tasks.
     *
     * @return array{code: int, body: array<string, mixed>}
     */
    public function execute(?string $providedToken = null, ?Kernel $kernel = null): array
    {
        $expectedSecret = $this->resolveExpectedSecret();
        if ($expectedSecret === '' || strlen($expectedSecret) < self::MIN_SECRET_LENGTH) {
            return [
                'code' => 503,
                'body' => [
                    'status'  => 'error',
                    'code'    => 503,
                    'message' => 'Cron runner is not configured.',
                ],
            ];
        }

        $token = $providedToken ?? $this->extractRequestToken();
        if ($token === '' || !hash_equals($expectedSecret, $token)) {
            return [
                'code' => 403,
                'body' => [
                    'status'  => 'error',
                    'code'    => 403,
                    'message' => 'Forbidden: Invalid or missing cron secret.',
                ],
            ];
        }

        $startTime = microtime(true);
        $runner = $kernel ?? new Kernel();
        $capturedOutput = '';

        ob_start();
        try {
            $summary = $runner->runDueTasks();
        } catch (Throwable $e) {
            error_log('[CronController] Scheduled task dispatch failed: ' . $e->getMessage());
            $durationMs = round((microtime(true) - $startTime) * 1000, 2);
            return [
                'code' => 500,
                'body' => [
                    'status'      => 'error',
                    'code'        => 500,
                    'message'     => 'Scheduled task runner encountered an error.',
                    'duration_ms' => $durationMs,
                ],
            ];
        } finally {
            $buffered = ob_get_clean();
            if (is_string($buffered)) {
                $capturedOutput = trim($buffered);
            }
        }

        if ($capturedOutput !== '' && getenv('APP_ENV') !== 'testing') {
            error_log('[CronController] ' . str_replace(["\r\n", "\r", "\n"], ' | ', $capturedOutput));
        }

        $durationMs = round((microtime(true) - $startTime) * 1000, 2);
        $hasFailures = ($summary['failed'] ?? 0) > 0;
        $statusCode = $hasFailures ? 500 : 200;

        $taskStatuses = [];
        foreach ($summary['results'] ?? [] as $taskName => $taskRes) {
            $taskStatuses[$taskName] = [
                'success'     => (bool)($taskRes['success'] ?? false),
                'skipped'     => (bool)($taskRes['skipped'] ?? false),
                'duration_ms' => (float)($taskRes['duration_ms'] ?? 0.0),
            ];
        }

        return [
            'code' => $statusCode,
            'body' => [
                'status'  => $hasFailures ? 'error' : 'success',
                'code'    => $statusCode,
                'message' => $hasFailures
                    ? 'Cron run completed with task failures.'
                    : 'Cron run completed successfully.',
                'data'    => [
                    'timestamp'   => date('c'),
                    'duration_ms' => $durationMs,
                    'total_due'   => (int)($summary['total_due'] ?? 0),
                    'executed'    => (int)($summary['executed'] ?? 0),
                    'skipped'     => (int)($summary['skipped'] ?? 0),
                    'failed'      => (int)($summary['failed'] ?? 0),
                    'tasks'       => $taskStatuses,
                ],
            ],
        ];
    }

    /**
     * Read configured CRON_SECRET from environment.
     */
    private function resolveExpectedSecret(): string
    {
        $val = getenv('CRON_SECRET');
        if ($val === false && isset($_ENV['CRON_SECRET'])) {
            $val = (string)$_ENV['CRON_SECRET'];
        }
        return is_string($val) ? trim($val) : '';
    }

    /**
     * Extract bearer token from Authorization or X-Cron-Secret header.
     */
    private function extractRequestToken(): string
    {
        $authHeader = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
        if (stripos($authHeader, 'Bearer ') === 0) {
            return trim(substr($authHeader, 7));
        }

        $customHeader = trim((string)($_SERVER['HTTP_X_CRON_SECRET'] ?? ''));
        if ($customHeader !== '') {
            return $customHeader;
        }

        return '';
    }
}
