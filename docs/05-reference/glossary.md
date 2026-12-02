# NEXORA HR — Terminology & Domain Glossary

**Project:** NEXORA HR — Human Resource Information System  
**Tagline:** People. Processes. Progress.

| Term / Acronym | Definition within NEXORA HR |
| :--- | :--- |
| **ACID** | Atomicity, Consistency, Isolation, Durability — transactional database guarantees enforced by MySQL 8.0 InnoDB across leave balance mutations and OTP verification. |
| **Anti-Enumeration** | Security pattern used in `/forgot-password` and `/login` that returns uniform messages regardless of whether an email exists in the database. |
| **Auth Fingerprint** | SHA-256 hash of `id\|role\|status\|employment_status\|password_hash` validated on every authenticated request via `Session::verifyAuthenticatedAccountState()` to immediately invalidate revoked sessions. |
| **COI Exclusion** | Conflict-of-Interest isolation in Employee Confidential Complaints (`support_complaint_exclusions`) preventing named/conflicted HR users from viewing or handling a complaint. |
| **CSRF** | Cross-Site Request Forgery — mitigated via 32-byte random tokens validated with `hash_equals()` in `Core\CsrfMiddleware` on all state-mutating requests. |
| **DDD / Clean Architecture** | Domain-Driven Design layering (`app/Domain/`, `app/Application/`, `app/Infrastructure/`) used in Leave Management and Announcements Management to isolate business invariants from HTTP transport. |
| **DSA Workbench** | Interactive Computer Science laboratory (`/dsa`) backed by custom implementations in `app/dsa/` (6 structures, 7 algorithms, execution tracer, and benchmark suite). |
| **FIFO Approval Queue** | First-In-First-Out pending leave queue powered by `App\Dsa\Structures\Queue` (`LeaveApprovalQueueService`), ensuring fair chronological review. |
| **HRIS** | Human Resource Information System — centralized workforce, organizational structure, leave, support, announcement, and compliance platform. |
| **Least-Privilege 3-Role RBAC** | Access model separating **Administrator (`admin`)** (system/RBAC/user/audit/Admin-support governance), **HR (`hr`)** (workforce, leave, announcements, Employee support), and **Employee (`employee`)** (ownership-scoped self-service) across 69 granular permissions. |
| **Outbox Pattern (`outbox_events`)** | Transactional messaging pattern committing domain events alongside business mutations in the same MySQL transaction for reliable WebSocket and worker dispatch. |
| **Pessimistic Row Locking** | Exclusive InnoDB row locks (`SELECT ... FOR UPDATE`) preventing concurrent double-approvals, negative leave balances, or OTP replay races. |
| **Philippine Statutory Leaves** | Built-in statutory leave policies covering Service Incentive Leave (SIL), Expanded Maternity Leave (**RA 11210**), Paternity Leave (**RA 8187**), Solo Parent Leave (**RA 8972** / SPIC), VAWC Leave (**RA 9262**, confidential), and Special Leave for Women (**RA 9710**, confidential). |
| **Queue Worker (`queue_jobs`)** | Asynchronous MySQL-backed background worker (`hris_worker`) using `SELECT ... FOR UPDATE SKIP LOCKED`, exponential backoff, and dead-letter archival (`failed_jobs`). |
| **Server-Side DataTable** | `Core\ServerDataTable` + `public/assets/js/server-datatable.js` offloading table pagination, search, rows-per-page, and allowlisted sorting to PHP + MySQL with safe same-origin PJAX swaps. |
| **Smart OTP & Trusted Devices** | Risk-adaptive MFA combining 5-minute HMAC-SHA256 peppered Email OTP, RFC 6238 TOTP (`AES-256-GCM`), and rotating hashed browser trust cookies (`nexora_td`). |
| **Step-Up Authentication** | Secondary verification (`App\Services\StepUpAuthService`) required within a 15-minute window for high-impact user, role, or employee status changes. |
| **Tamper-Evident Audit Trail** | Immutable `activity_logs` records linked via SHA-256 `prev_hash`/`event_hash` chains with recursive secret redaction and CSV formula-injection neutralization. |
| **TaskLock** | Non-blocking `flock(LOCK_EX \| LOCK_NB)` overlap guard used by `hris_scheduler` (`App\Console\Kernel`) to prevent concurrent cron pileups. |
| **WCAG 2.2 AA** | Web Content Accessibility Guidelines Level AA — enforced across NEXORA HR's *Executive Ledger* UI (`DESIGN.md`), keyboard navigation, focus rings, and contrast ratios. |
