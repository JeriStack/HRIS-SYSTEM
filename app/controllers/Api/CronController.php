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
use OpenApi\Attributes as OA;
use Throwable;

class CronController extends ApiController
{
    private const MIN_SECRET_LENGTH = 24;

    #[OA\Post(
        path: "/api/v1/cron/run",
        summary: "Execute due scheduled maintenance tasks (authenticated HTTP cron)",
        description: "Authenticated machine-to-machine endpoint for external schedulers (e.g. GitHub Actions, cron-job.org). Validates the configured CRON_SECRET via Authorization Bearer or X-Cron-Secret header, runs all due tasks registered in App\\Console\\Kernel with overlap protection, and returns a structured execution summary.",
        tags: ["Health and Diagnostics"],
        parameters: [
            new OA\Parameter(
                name: "Authorization",
                in: "header",
                required: false,
                description: "Bearer token matching CRON_SECRET (`Bearer <CRON_SECRET>`). May alternatively be supplied via the X-Cron-Secret header.",
                schema: new OA\Schema(type: "string", example: "Bearer <CRON_SECRET>")
            ),
            new OA\Parameter(
                name: "X-Cron-Secret",
                in: "header",
                required: false,
                description: "Alternative header for supplying CRON_SECRET when Authorization is not used.",
                schema: new OA\Schema(type: "string")
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Scheduled tasks evaluated and executed without errors",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "success"),
                        new OA\Property(property: "code", type: "integer", example: 200),
                        new OA\Property(property: "message", type: "string", example: "Cron run completed successfully."),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "timestamp", type: "string", example: "2026-12-03T08:30:00+08:00"),
                                new OA\Property(property: "duration_ms", type: "number", format: "float", example: 42.15),
                                new OA\Property(property: "total_due", type: "integer", example: 2),
                                new OA\Property(property: "executed", type: "integer", example: 2),
                                new OA\Property(property: "skipped", type: "integer", example: 0),
                                new OA\Property(property: "failed", type: "integer", example: 0)
                            ]
                        )
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: "Forbidden — missing or invalid CRON_SECRET"
            ),
            new OA\Response(
                response: 500,
                description: "One or more scheduled tasks failed during execution"
            ),
            new OA\Response(
                response: 503,
                description: "Service Unavailable — CRON_SECRET is not configured on the server"
            )
        ]
    )]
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
