<?php
/**
 * Home & Public Landing Page Controller
 * Employee HRIS & Leave Management System
 */

namespace App\Controllers;

use Core\Controller;
use Core\Database;
use PDOException;

class HomeController extends Controller
{
    /**
     * Display the public welcome landing page.
     * Kept free of unauthenticated DB count queries to minimize TTFB and DB load.
     */
    public function index(): void
    {
        $this->view('home.index', [
            'appName' => config('config.app_name', 'NEXORA HR'),
        ], null); // Render full landing page without extra outer layout
    }

    /**
     * Diagnostic Health & Framework Verification Endpoint (JSON).
     */
    public function health(): void
    {
        $db = Database::getInstance();
        $dbConnected = $db->isConnected();

        $dbCheck = false;
        $dbLatencyMs = null;

        if ($dbConnected) {
            try {
                $start = hrtime(true);
                $stmt = $db->getConnection()->query("SELECT 1 AS ping");
                $dbCheck = ($stmt->fetchColumn() == 1);
                $end = hrtime(true);
                $dbLatencyMs = round(($end - $start) / 1e6, 2);
            } catch (PDOException $e) {
                $dbCheck = false;
            }
        }

        $appEnv = strtolower((string)config('config.app_env', 'production'));
        $isNonProd = in_array($appEnv, ['development', 'local', 'testing'], true);

        if (!$isNonProd) {
            $this->json([
                'status'    => 'ok',
                'timestamp' => date('c'),
                'database'  => [
                    'connected' => $dbConnected,
                    'ping'      => $dbCheck ? 'success' : 'failed',
                ],
            ]);
            return;
        }

        $this->json([
            'status'      => 'ok',
            'timestamp'   => date('c'),
            'environment' => $appEnv,
            'php_version' => PHP_VERSION,
            'framework'   => 'Native PHP MVC Foundation (Phase 5)',
            'database'    => [
                'driver'     => config('database.driver', 'mysql'),
                'database'   => config('database.database', 'hris_db'),
                'connected'  => $dbConnected,
                'ping'       => $dbCheck ? 'success' : 'failed',
                'latency_ms' => $dbLatencyMs,
            ],
            'routing'     => [
                'status'  => 'operational',
                'router'  => 'Core\\Router',
            ],
            'memory_peak' => memory_get_peak_usage(true) . ' bytes',
        ]);
    }

    /**
     * Prometheus Operational Metrics Exposition Endpoint (text/plain; version=0.0.4).
     * Exposes runtime health, DB connectivity & latency, memory usage, and workforce counts.
     */
    public function metrics(): void
    {
        if (!$this->isMetricsAuthorized()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo "Forbidden\n";
            return;
        }

        $db = Database::getInstance();
        $dbConnected = $db->isConnected();
        $dbLatencySeconds = 0.0;
        $totalEmployees = 0;
        $pendingLeaves = 0;
        $publishedAnnouncements = 0;
        $scheduledAnnouncements = 0;
        $failedQueueJobs = 0;
        $pendingQueueJobs = 0;

        if ($dbConnected) {
            try {
                $start = hrtime(true);
                $stmt = $db->getConnection()->query("SELECT 1 AS ping");
                $dbCheck = ($stmt && $stmt->fetchColumn() == 1);
                $end = hrtime(true);
                $dbLatencySeconds = round(($end - $start) / 1e9, 6);

                if ($dbCheck) {
                    $empStmt = $db->getConnection()->query("SELECT COUNT(*) FROM employees");
                    $totalEmployees = (int)($empStmt ? $empStmt->fetchColumn() : 0);

                    $leaveStmt = $db->getConnection()->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'Pending'");
                    $pendingLeaves = (int)($leaveStmt ? $leaveStmt->fetchColumn() : 0);

                    try {
                        $annPubStmt = $db->getConnection()->query("SELECT COUNT(*) FROM announcements WHERE status = 'Published'");
                        $publishedAnnouncements = (int)($annPubStmt ? $annPubStmt->fetchColumn() : 0);

                        $annSchedStmt = $db->getConnection()->query("SELECT COUNT(*) FROM announcements WHERE status = 'Scheduled'");
                        $scheduledAnnouncements = (int)($annSchedStmt ? $annSchedStmt->fetchColumn() : 0);

                        $qPendStmt = $db->getConnection()->query("SELECT COUNT(*) FROM queue_jobs WHERE status = 'pending'");
                        $pendingQueueJobs = (int)($qPendStmt ? $qPendStmt->fetchColumn() : 0);

                        $qFailStmt = $db->getConnection()->query("SELECT COUNT(*) FROM failed_jobs");
                        $failedQueueJobs = (int)($qFailStmt ? $qFailStmt->fetchColumn() : 0);
                    } catch (\Throwable) {
                    }
                }
            } catch (\Throwable $e) {
                $dbConnected = false;
            }
        }

        $phpVersion = PHP_VERSION;
        $appEnv = config('config.app_env', 'development');
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);
        $dbConnectedVal = $dbConnected ? 1 : 0;

        $lines = [];
        $lines[] = "# HELP hris_app_up Whether the PHP application runtime is responsive";
        $lines[] = "# TYPE hris_app_up gauge";
        $lines[] = "hris_app_up 1";
        $lines[] = "";
        $lines[] = "# HELP hris_app_info PHP Application version and runtime metadata";
        $lines[] = "# TYPE hris_app_info gauge";
        $lines[] = "hris_app_info{php_version=\"{$phpVersion}\",environment=\"{$appEnv}\"} 1";
        $lines[] = "";
        $lines[] = "# HELP hris_app_database_connected Database connection status (1 = connected, 0 = disconnected)";
        $lines[] = "# TYPE hris_app_database_connected gauge";
        $lines[] = "hris_app_database_connected {$dbConnectedVal}";
        $lines[] = "";
        $lines[] = "# HELP hris_app_database_latency_seconds Database query ping latency in seconds";
        $lines[] = "# TYPE hris_app_database_latency_seconds gauge";
        $lines[] = "hris_app_database_latency_seconds {$dbLatencySeconds}";
        $lines[] = "";
        $lines[] = "# HELP hris_app_memory_bytes Current memory usage of PHP runtime";
        $lines[] = "# TYPE hris_app_memory_bytes gauge";
        $lines[] = "hris_app_memory_bytes {$memoryUsage}";
        $lines[] = "";
        $lines[] = "# HELP hris_app_memory_peak_bytes Peak memory usage of PHP runtime";
        $lines[] = "# TYPE hris_app_memory_peak_bytes gauge";
        $lines[] = "hris_app_memory_peak_bytes {$memoryPeak}";
        $lines[] = "";
        $lines[] = "# HELP hris_workforce_total_employees Total active workforce count in HRIS";
        $lines[] = "# TYPE hris_workforce_total_employees gauge";
        $lines[] = "hris_workforce_total_employees {$totalEmployees}";
        $lines[] = "";
        $lines[] = "# HELP hris_leave_pending_requests Total pending leave requests awaiting approval";
        $lines[] = "# TYPE hris_leave_pending_requests gauge";
        $lines[] = "hris_leave_pending_requests {$pendingLeaves}";
        $lines[] = "";
        $lines[] = "# HELP hris_announcements_published_total Total active published announcements";
        $lines[] = "# TYPE hris_announcements_published_total gauge";
        $lines[] = "hris_announcements_published_total {$publishedAnnouncements}";
        $lines[] = "";
        $lines[] = "# HELP hris_announcements_scheduled_total Total scheduled announcements awaiting publication";
        $lines[] = "# TYPE hris_announcements_scheduled_total gauge";
        $lines[] = "hris_announcements_scheduled_total {$scheduledAnnouncements}";
        $lines[] = "";
        $lines[] = "# HELP hris_queue_jobs_pending_total Total pending background queue jobs";
        $lines[] = "# TYPE hris_queue_jobs_pending_total gauge";
        $lines[] = "hris_queue_jobs_pending_total {$pendingQueueJobs}";
        $lines[] = "";
        $lines[] = "# HELP hris_queue_jobs_failed_total Total failed dead-letter background queue jobs";
        $lines[] = "# TYPE hris_queue_jobs_failed_total gauge";
        $lines[] = "hris_queue_jobs_failed_total {$failedQueueJobs}";
        $lines[] = "";

        header('Content-Type: text/plain; version=0.0.4; charset=utf-8');
        echo implode("\n", $lines);
        exit;
    }

    /**
     * Defense-in-depth access control for /metrics in production.
     * Allows non-production environments, valid METRICS_SCRAPE_TOKEN Bearer requests,
     * or direct internal container scrapes (without external proxy headers) from METRICS_ALLOWED_IPS.
     */
    private function isMetricsAuthorized(): bool
    {
        $appEnv = strtolower((string)config('config.app_env', 'production'));
        if (in_array($appEnv, ['development', 'local', 'testing'], true)) {
            return true;
        }

        $expectedToken = trim((string)(getenv('METRICS_SCRAPE_TOKEN') ?: ($_ENV['METRICS_SCRAPE_TOKEN'] ?? '')));
        if ($expectedToken !== '') {
            $authHeader = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
            if (preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m) === 1) {
                if (hash_equals($expectedToken, trim($m[1]))) {
                    return true;
                }
            }
            return false;
        }

        // Reject any request that arrived through an external reverse proxy
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) || !empty($_SERVER['HTTP_X_REAL_IP'])) {
            return false;
        }

        $remoteIp = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remoteIp === '') {
            return false;
        }

        $rawAllowlist = trim((string)(getenv('METRICS_ALLOWED_IPS') ?: ($_ENV['METRICS_ALLOWED_IPS'] ?? '')));
        if ($rawAllowlist === '') {
            $rawAllowlist = '127.0.0.1/32,::1/128,172.16.0.0/12,10.0.0.0/8';
        }
        $ranges = array_values(array_filter(array_map('trim', explode(',', $rawAllowlist))));

        return class_exists(\App\Realtime\IpRange::class)
            && \App\Realtime\IpRange::matchesAny($remoteIp, $ranges);
    }
}
