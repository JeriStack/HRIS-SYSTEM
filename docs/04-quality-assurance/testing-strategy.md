# NEXORA HR — Testing Strategy, Suite Map & Quality Assurance

**Project:** NEXORA HR — Human Resource Information System  
**Tagline:** People. Processes. Progress.  
**Status:** Authoritative QA & Verification Reference  
**Last Updated:** December 2026

> For micro-benchmark latency percentiles and InnoDB index analysis, see [performance-test-plan-and-results.md](performance-test-plan-and-results.md) and [benchmarks/README.md](../../benchmarks/README.md). For the Selenium E2E harness guide, see [e2e-tests/README.md](../../e2e-tests/README.md). For CI workflow details, see [ci-linting-automation.md](../03-operations/devops/ci-linting-automation.md).

---

## 1. Four-Layer Verification Architecture

NEXORA HR enforces automated quality gates across four layers before code merges:

1. **Static Analysis & Coding Standards (`composer lint`):**
   - **PHP Syntax Lint (`php -l`):** Zero parse errors across all source and test files.
   - **PSR-12 Baseline Gate (`php bin/check-phpcs-baseline.php`):** Enforces PSR-12 style with zero new violations permitted beyond `phpcs-baseline.json` (`230` active vs. `259` ceiling).
   - **PHPStan Level 1 (`vendor/bin/phpstan analyse --memory-limit=1G`):** Zero new static type/call errors beyond `phpstan-baseline.neon`.
   - **Dependency & Infra Linters (`.github/workflows/ci.yml`):** `composer audit`, `actionlint`, `terraform fmt`/`validate`, `tflint`, `hadolint`, Docker Buildx, and Trivy container scanning.
2. **Unit Test Suite (`tests/Unit/`):** Isolated domain entities, Clean Architecture use cases, RBAC & security services, server-side datatable engine, skeleton rendering, and all custom DSA structures/algorithms.
3. **Integration Test Suite (`tests/Integration/`):** Live InnoDB concurrency/pessimistic locking (`SELECT ... FOR UPDATE`), real-time outbox persistence, and HRIS-integrated DSA services.
4. **Feature & E2E Suites (`tests/Feature/` & `e2e-tests/`):** End-to-end HTTP/controller workflows, 3-role dynamic RBAC, MFA/Smart OTP, REST API v1, audit trail integrity, queue/cron workers, and Python/Selenium browser automation.

---

## 2. Verified Functional Coverage Matrix (`tests/`)

| Functional Area | Verified Test Suite Files | Key Invariants Tested |
| :--- | :--- | :--- |
| **Authentication, MFA & Smart OTP** | `tests/Feature/AuthenticationTest.php`, `OtpAuthenticationTest.php`, `SmartOtpAuthenticationTest.php`, `AuthSecurityHardeningTest.php`, `tests/Unit/EmailOtpTest.php`, `tests/Unit/Security/TotpServiceTest.php`, `TrustedDeviceServiceTest.php` | Bcrypt verify, HMAC-SHA256 peppered 5-min OTP, RFC 6238 TOTP (`AES-256-GCM`), `nexora_td` trusted device rotation/revocation, live `auth_fingerprint`, 30m idle & 12h absolute timeouts |
| **Public Help & Password Recovery** | `tests/Feature/PublicAuthSupportAndRecoveryTest.php`, `tests/Unit/Security/PasswordRecoveryServiceTest.php` | Anti-enumeration password reset tokens (`password_resets`), pre-login auth assistance tickets (`AUTH-YYYY-NNNNN`) |
| **3-Role RBAC & Governance** | `tests/Feature/AdminRoleRbacTest.php`, `DynamicRbacTest.php`, `AuthorizationTest.php`, `tests/Unit/SystemAuditFixesTest.php`, `SystemWorkflowAuditFixesTest.php` | 69-permission registry across `admin`/`hr`/`employee`, least-privilege Admin boundaries, last-active-Admin protection, Step-Up Auth, instant cache invalidation |
| **Employees, Departments & Profiles** | `tests/Feature/EmployeeAndReportIntegrityTest.php`, `EmployeeProfileEnhancementWorkflowTest.php`, `tests/Unit/EmployeeValidationTest.php`, `EmployeeValidatorSanitizeTest.php`, `EmployeeProfileEnhancementTest.php` | Uniqueness checks, sanitization, referential deletion guards, profile correction requests, avatar security |
| **Philippine Leave Management** | `tests/Feature/LeaveFilingIntegrityTest.php`, `LeaveApprovalTest.php`, `LeaveBalanceAdjustmentTest.php`, `PhilippineLeaveWorkflowTest.php`, `tests/Integration/TransactionSafeLeaveApprovalTest.php`, `tests/Unit/Domain/Leave/*`, `tests/Unit/Application/Leave/*`, `tests/Unit/Leave/PhilippineLeavePolicyTest.php`, `tests/Unit/LeaveAccrualTest.php`, `LeaveBalanceTest.php` | Statutory PH leaves (RA 11210/8972/9262/9710, SIL), business-day counting, overlap checks, `SELECT ... FOR UPDATE` pessimistic locking, segregation of duties, cancellation balance restoration |
| **Announcements Management (DDD)** | `tests/Feature/AnnouncementRbacAndSecurityTest.php`, `tests/Unit/Domain/Announcements/*`, `tests/Unit/Application/Announcements/*` | Targeted audience visibility, scheduled publish & expiry lifecycle, acknowledgements, attachment security |
| **Employee & HR-to-Admin Support** | `tests/Feature/SupportWorkflowTest.php`, `HrSupportLifecycleAndSecurityTest.php`, `tests/Unit/SupportAttachmentSecurityTest.php`, `HrSupportAccessUnitTest.php` | Employee-to-HR tickets & confidential complaints (COI exclusions), HR-to-Admin tickets (`HR-SUP-*`), private Admin notes, non-webroot attachment access control |
| **Audit Trail & CSV Export** | `tests/Feature/AuditTrailTest.php`, `SecurityAuditTest.php` | SHA-256 hash chain, recursive secret redaction, streaming RFC 4180 CSV export, spreadsheet formula-injection neutralization |
| **Real-Time WebSockets & Outbox** | `tests/Feature/RealtimeEndToEndTest.php`, `DashboardEmployeeUpdateRealtimeTest.php`, `tests/Integration/RealtimeDatabaseTest.php`, `tests/Unit/Realtime/*`, `tests/Unit/Outbox/TransactionalOutboxUnitTest.php` | Single-use ticket handshake, origin allowlist, role/owner channel isolation, transactional `outbox_events` relay |
| **Queue Worker, Cron & Migrations** | `tests/Feature/QueueWorkerTest.php`, `CronSchedulerTest.php`, `MigrationRunnerTest.php`, `tests/Unit/Database/InitSchemaParityTest.php` | `FOR UPDATE SKIP LOCKED` claims, exponential backoff, `failed_jobs` archival, `TaskLock` overlap guard, Docker init vs. canonical schema parity |
| **REST API v1, DataTables & UI** | `tests/Feature/ApiEndpointsTest.php`, `tests/Unit/ServerDataTableTest.php`, `tests/Unit/SkeletonRendererTest.php` | JSON envelopes, OpenAPI specs, server-side pagination/search/sorting allowlists, accessible SSR/CSR skeleton rendering |
| **Custom DSA & Benchmarks** | `tests/Unit/DSA/*.php`, `tests/Unit/DSA/Benchmarks/*.php`, `tests/Integration/DSA/*.php` | All 6 data structures, 7 algorithms, `RecursionHelper`, execution tracer, benchmark harness |
| **Selenium Browser E2E Suite** | `e2e-tests/tests/test_*.py` (12 test modules) | Live Chromium/Brave login, OTP, dashboards, CRUD, leave approvals, support, announcements, RBAC access checks |

---

## 3. Running Tests Locally

### Prepare Isolated Test Database (`hris_test`)
Integration and feature suites connect to `hris_test` (never production `hris_db`). When no live MySQL socket is available, database-dependent tests safely mark themselves skipped (`markTestSkipped()`).

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS hris_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root hris_test < database/schema.sql
```

### Execute PHPUnit, Linters & E2E Suites
```bash
# Full PHPUnit suite (782+ tests)
vendor/bin/phpunit

# Run by suite
vendor/bin/phpunit --testsuite Unit
vendor/bin/phpunit --testsuite Integration
vendor/bin/phpunit --testsuite Feature

# Run coding standard baseline & PHPStan Level 1
composer lint

# Run Python/Selenium E2E suite (see e2e-tests/README.md for setup)
make e2e
```
*(In CI `.github/workflows/ci.yml` and `unit-tests.yml`, a dedicated `mysql:8.0` service container loads `database/schema.sql` and `database/seed.sql` into `hris_test` before running the full suite with zero skips.)*

---

## 4. Test Database Isolation Rules

- **Schema Parity:** `tests/Unit/Database/InitSchemaParityTest.php` asserts that `docker/mysql/init/01-schema.sql` and `02-seed.sql` remain strictly synchronized with `database/schema.sql` and `database/seed.sql`.
- **Clean State Between Tests:** Transactional test cases wrap mutations in rollbacks or clean up synthetic fixtures (including OTP throttling records in `email_otps`) so test order never affects determinism.
- **Synthetic Data Only:** Never use real employee PII or production database dumps in test fixtures.
