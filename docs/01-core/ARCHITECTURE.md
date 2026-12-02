# NEXORA HR — System Architecture

**Project:** NEXORA HR — Human Resource Information System  
**Tagline:** People. Processes. Progress.  
**Version:** 3.3  
**Status:** Authoritative Production Architecture  
**Last Updated:** December 2026  
**Document Owner:** Repository Maintainer & Engineering Architecture Team

---

## 1. Architectural Overview & Design Principles

**NEXORA HR** is a modular, multi-container, four-tier enterprise Human Resource Information System (HRIS) and Leave Management Platform built on **PHP 8.5** and **MySQL 8.0 (InnoDB)**. It combines a custom lightweight MVC framework (`Core\*`) with Clean Architecture Domain/Application/Infrastructure subsystems (`App\Domain\Leave\*`, `App\Application\Leave\*`, `App\Domain\Announcements\*`, `App\Application\Announcements\*`, `App\Infrastructure\*`) for mission-critical leave and announcement workflows, backed by a **Transactional Outbox**, a **Ratchet WebSocket Server**, a **MySQL-backed Asynchronous Queue Worker**, a **Cron Scheduler**, **Server-Side DataTables (`Core\ServerDataTable`)**, and **Prometheus + Grafana** observability.

### Core Architectural Principles
1. **Strict Least-Privilege 3-Role Separation (`admin`, `hr`, `employee`):** Authorization is driven by a **69-permission registry** (`Core\PermissionRegistry`) across 11 modules. `admin` owns system administration, user account and role permission governance, HR-to-Admin support (`/admin/support*`), and security/audit oversight (without HR operational mutations, confidential leave documents, or employee self-service). `hr` owns workforce administration, leave adjudication, announcements management, Employee Support Inbox (`/hr/support*`), and HR-to-Admin support submissions (`/hr/help*`). `employee` operates in an isolated self-service portal (`/employee/*`, `/support*`) with strict record ownership checks.
2. **ACID Transaction Integrity & Pessimistic Locking:** Leave balance deductions, approvals, rejections, cancellations, and OTP verification run inside explicit database transactions with `SELECT ... FOR UPDATE` row-level locks.
3. **Fail-Closed Security Middleware:** Every protected route defaults to denied and executes sequential middleware (`AuthMiddleware`, `RoleMiddleware`, `PermissionMiddleware`, `CsrfMiddleware`) plus live `auth_fingerprint` verification on every HTTP request.
4. **At-Least-Once Real-Time & Async Delivery:** State-mutating transactions write to `outbox_events` atomically alongside business mutations; `hris_realtime` and `hris_worker` (`queue_jobs` / `failed_jobs`) deliver notifications and async jobs cleanly without blocking HTTP requests.
5. **Progressive Server-Side DataTables:** Operational tables offload pagination, search, sorting, and rows-per-page filtering to PHP + MySQL via `Core\ServerDataTable` with safe same-origin PJAX updates (`public/assets/js/server-datatable.js`) and full-page fallback.

---

## 2. Verified System Component Inventory

| Component | Technology / Implementation | Status | Evidence Path |
| :--- | :--- | :--- | :--- |
| **Edge Reverse Proxy** | Nginx Alpine (`:8080`, `/ws` upgrade, `:8082/stub_status`) | Implemented & Verified | `docker/nginx/default.conf`, `docker-compose.yml` |
| **Web Application Runtime** | PHP 8.5 + Apache (`public/index.php`) | Implemented & Verified | `Dockerfile`, `public/index.php`, `core/Router.php` |
| **3-Role Dynamic RBAC** | `admin`, `hr`, `employee` (69 permissions, 11 modules) | Implemented & Verified | `core/AuthorizationService.php`, `core/PermissionRegistry.php` |
| **MFA, Smart OTP & Sessions** | Email OTP (5-min TTL, HMAC-SHA256 pepper), RFC 6238 TOTP (`AES-256-GCM`), Trusted Devices (`nexora_td`), live `auth_fingerprint` | Implemented & Verified | `app/models/EmailOtp.php`, `app/services/TotpService.php`, `app/services/TrustedDeviceService.php`, `core/Session.php` |
| **Clean Architecture Leave Engine** | Philippine statutory leaves (RA 11210, 8972, 9262, 9710, SIL), Domain entities, Use Cases, `SELECT ... FOR UPDATE` | Implemented & Verified | `app/Domain/Leave/`, `app/Application/Leave/`, `app/Infrastructure/Persistence/Leave/` |
| **Announcements Management (DDD)** | Targeted publishing, scheduling, expiration, acknowledgements, attachments | Implemented & Verified | `app/Domain/Announcements/`, `app/Application/Announcements/`, `app/Infrastructure/Persistence/Announcements/` |
| **Help, Support & Recovery** | Employee-to-HR Support & Confidential Complaints, HR-to-Admin Support, Public Auth Help & Password Recovery | Implemented & Verified | `app/controllers/SupportController.php`, `app/controllers/HrSupportController.php`, `app/controllers/PublicSupportController.php` |
| **Tamper-Evident Audit Trail** | SHA-256 Hash-Chained `activity_logs` + recursive redaction + streaming CSV export | Implemented & Verified | `core/AuditService.php`, `app/models/ActivityLog.php` |
| **Real-Time WebSocket Server** | Ratchet / ReactPHP (`:8090`) + Single-Use Ticket Handshake + `outbox_events` Poller | Implemented & Verified | `bin/realtime-server.php`, `app/realtime/Server.php`, `app/realtime/PdoRealtimeStore.php` |
| **Asynchronous Queue Worker** | MySQL-backed `queue_jobs` / `failed_jobs` daemon (`FOR UPDATE SKIP LOCKED`) | Implemented & Verified | `bin/queue-worker.php`, `app/Queue/QueueWorker.php`, `app/Queue/Handlers/` |
| **Cron Scheduler** | Dedicated container & CLI Kernel (`app/Console/Kernel.php`, `bin/console`) | Implemented & Verified | `docker/scheduler/Dockerfile`, `app/Console/Kernel.php`, `scripts/scheduled/` |
| **Primary Database** | MySQL 8.0 InnoDB (**50 tables**, **17 migrations**, ACID, foreign keys) | Implemented & Verified | `database/schema.sql`, `database/migrations/` |
| **Observability Stack** | Prometheus (`:9090`), Grafana (`:3100`), `nginx-exporter`, `mysqld-exporter` | Implemented & Verified | `docker/prometheus/`, `docker/grafana/`, `docker-compose.yml` |
| **API & OpenAPI Portal** | REST API v1 (`/api/v1/*`, 49 OpenAPI paths) + Swagger UI (`:8083`, `/docs`, `/api/docs`) | Implemented & Verified | `app/controllers/Api/`, `docs/api/openapi.yaml` |
| **DSA Academic Workbench** | 6 custom structures, 7 algorithms, `RecursionHelper`, execution tracer & benchmark suite | Implemented & Verified | `app/dsa/`, `app/controllers/DsaController.php`, `benchmarks/run.php` |
| **Skeleton Screen & DataTables** | SSR `render_skeleton()` + CSR `skeleton.js`; Server-Side DataTables (`Core\ServerDataTable`) | Implemented & Verified | `core/functions.php`, `core/ServerDataTable.php`, `public/assets/js/skeleton.js`, `public/assets/js/server-datatable.js` |

---

## 3. Multi-Container & Subsystem Architecture

```mermaid
flowchart TB
    subgraph Actors["System Actors (Least-Privilege Three-Role Model)"]
        Admin["Administrator\n(Governance, RBAC, Provisioning, Audit, Admin Support)"]
        HR["HR Officer\n(Workforce CRUD, Leave Queue, Announcements, Employee Support)"]
        Emp["Employee\n(Self-Service Profile, Leave Filing, Support, Announcements)"]
    end

    subgraph Browser["Client Tier (Browser / UI)"]
        UI["SSR HTML5 / CSS3 / Vanilla ES6+\nServer DataTables (server-datatable.js)\nSkeleton Screens (skeleton.js)\nWebSocket Client (realtime.js)"]
    end

    subgraph Edge["Edge & Reverse Proxy Tier"]
        Nginx["Nginx Alpine (:8080)\nHTTP Reverse Proxy & /ws Upgrade\nInternal Stub Status (:8082)"]
    end

    subgraph AppTier["Application & Background Processing Tier (PHP 8.5)"]
        direction TB
        subgraph WebApp["hris_app (Apache + PHP 8.5)"]
            Router["Front Controller (public/index.php)\n& Core\\Router"]
            MW["Security Middleware Pipeline\nAuth | Role | Permission | CSRF"]
            Controllers["Web & REST API v1 Controllers"]
            Domain["DDD / Clean Architecture Layers\n(Leave, Announcements, Domain Events)"]
            Services["Application & Security Services\n(Authorization, Audit, StepUpAuth, Totp,\nTrustedDevice, LeaveCalculator, Mail)"]
            Models["Persistence Repositories & Models\n(PDO Prepared Statements)"]
        end

        Realtime["hris_realtime (:8090)\nRatchet WebSocket Server\nSingle-Use Ticket Auth & Outbox Poller"]
        Worker["hris_worker\nMySQL Queue Worker Daemon\n(6 Whitelisted Job Handlers)"]
        Scheduler["hris_scheduler\nDebian Cron + App\\Console\\Kernel\n(5 Periodic Tasks w/ TaskLock)"]
    end

    subgraph DataTier["Persistence & Messaging Tier"]
        MySQL[("MySQL 8.0 InnoDB (hris_db)\n50 Tables | 17 Migrations\noutbox_events | queue_jobs | failed_jobs")]
        Mailpit["Mailpit SMTP (:1025 / :8025)\n& External TLS SMTP Relay"]
    end

    subgraph ObsTier["Observability & Developer Tooling Tier (13 Total Services)"]
        NginxExp["nginx-exporter (:9113 internal)"]
        MysqlExp["mysqld-exporter (:9104 internal)"]
        Prom["Prometheus (:9090)\nTSDB & Alert Rules"]
        Grafana["Grafana (:3100)\n5 Provisioned Dashboards"]
        Swagger["Swagger UI (:8083)\nOpenAPI 3.0 Explorer"]
        PMA["phpMyAdmin (:8081)"]
    end

    Admin & HR & Emp --> UI
    UI -- "HTTP / HTTPS (:8080)" --> Nginx
    UI -- "WebSocket (/ws)" --> Nginx
    Nginx -- "HTTP -> :80" --> Router
    Nginx -- "WS Upgrade -> :8090" --> Realtime

    Router --> MW --> Controllers
    Controllers --> Domain & Services & Models
    Domain --> Models
    Services --> Models
    Models -- "PDO (SELECT ... FOR UPDATE)" --> MySQL

    Realtime -- "Polls outbox_events &\nValidates realtime_tickets" --> MySQL
    Worker -- "Claims queue_jobs &\nWrites failed_jobs" --> MySQL
    Scheduler -- "Runs Scheduled Scripts\n& Enqueues Jobs" --> MySQL

    Services -- "OTP & Transactional Email" --> Mailpit
    Worker -- "Async Email Delivery" --> Mailpit

    Nginx -- ":8082/stub_status" --> NginxExp --> Prom
    MySQL --> MysqlExp --> Prom
    Prom --> Grafana
    MySQL --- PMA
```

---

## 4. Repository Directory Structure

```text
HRIS-SYSTEM/
├── app/
│   ├── Application/        # Clean Architecture use cases & handlers (Leave, Announcements)
│   ├── Console/            # CLI Kernel & flock-based TaskLock (HRIS-53)
│   ├── Domain/             # Domain entities, value objects, policies & events (Leave, Announcements)
│   ├── Infrastructure/     # PDO repositories, outbox, event dispatcher
│   ├── Queue/              # QueueService, QueueWorker, JobRegistry & 6 whitelisted handlers
│   ├── controllers/        # Web controllers + REST API v1 controllers (Api/)
│   ├── dsa/                # Custom Data Structures, Algorithms, Tracer & Benchmarks
│   ├── models/             # Active Record & repository models
│   ├── realtime/           # Ratchet WebSocket server (Server.php, PdoRealtimeStore.php, HandshakeGuard.php)
│   ├── services/           # Domain & security services (Totp, TrustedDevice, StepUpAuth, Mail, etc.)
│   └── views/              # SSR PHP templates by domain + layouts/ + partials/
├── benchmarks/             # Standalone DSA benchmarking runner & generated raw/table/SVG artifacts
├── bin/                    # CLI utilities & daemons (console, migrate, workers, bootstrap scripts)
├── config/                 # Runtime configuration modules (config, database, mail, leave, support, etc.)
├── core/                   # Lightweight MVC core (Router, Session, AuditService, AuthorizationService, ServerDataTable)
├── database/               # Canonical schema.sql (50 tables), seed.sql, and 17 ordered SQL migrations
├── docker/                 # Container configs (apache, nginx, php, mysql/init, prometheus, grafana, scheduler)
├── docs/                   # Six-pillar documentation hub + runtime OpenAPI specs (docs/api/)
├── e2e-tests/              # Python + Selenium + Pytest E2E UI automation suite
├── public/                 # Web document root (index.php front controller + assets/{css,js,img})
├── scripts/                # Scheduled tasks, backup/restore scripts, CI router, smoke tests
├── storage/                # Non-webroot runtime logs and upload directories (protected by .htaccess)
├── terraform/              # Modular Docker IaC (modules/{network,sandbox}, environments/{dev,prod})
├── tests/                  # PHPUnit Unit, Feature, and Integration test suites
├── docker-compose*.yml     # Dev (13 services), Production, and E2E Compose definitions
├── Dockerfile              # Hardened PHP 8.5 Apache application image
└── Makefile                # Unified developer, Docker, migration, lint, and test commands
```

---

## 5. Architectural Layers & Request Lifecycle

### 5.1 Synchronous HTTP Request Pipeline

```mermaid
sequenceDiagram
    autonumber
    actor User as Authenticated User (Browser)
    participant Nginx as Nginx Proxy (:8080)
    participant App as PHP 8.5 Front Controller
    participant MW as Middleware (Auth / Role / Permission / CSRF)
    participant Ctrl as Controller / UseCase
    participant DB as MySQL 8.0 (InnoDB)
    participant WS as Ratchet WebSocket (:8090)

    User->>Nginx: HTTP Request (GET / POST + Session Cookie)
    Nginx->>App: Forward to public/index.php
    App->>MW: Execute Route Middleware Pipeline
    MW->>DB: Verify Session auth_fingerprint & Live RBAC Permissions
    DB-->>MW: Account Active + Capabilities Valid
    MW->>Ctrl: Dispatch Controller / Application Use Case
    Ctrl->>DB: BEGIN TRANSACTION + SELECT ... FOR UPDATE (when mutating)
    Ctrl->>DB: Prepared Statement + Audit Log + outbox_events Insert
    Ctrl->>DB: COMMIT
    Ctrl-->>Nginx: Render SSR View (or PJAX partial / JSON API)
    Nginx-->>User: HTTP Response
    WS->>DB: Poll outbox_events for Unclaimed Events
    DB-->>WS: Return Committed Outbox Event
    WS-->>User: Push Real-Time Notification Frame over /ws
```

### 5.2 Fail-Closed Middleware Pipeline (`core/`)
1. **`Core\AuthMiddleware`:** Requires an authenticated session and calls `Session::verifyAuthenticatedAccountState()` on every request, recomputing the SHA-256 `auth_fingerprint` (`id|role|status|employment_status|password_hash`) against live MySQL state.
2. **`Core\RoleMiddleware`:** Enforces coarse role boundaries (`admin`, `hr`, `employee`).
3. **`Core\PermissionMiddleware`:** Evaluates fine-grained capabilities via `Core\AuthorizationService` against the database-backed 69-permission registry (`roles`, `permissions`, `role_permissions`) with request-level caching and immediate invalidation on role edits.
4. **`Core\CsrfMiddleware`:** Enforces timing-safe `hash_equals()` CSRF verification (`csrf_token` or `X-CSRF-TOKEN` header) on all state-mutating verbs (`POST`, `PUT`, `DELETE`, `PATCH`).

### 5.3 Clean Architecture Subsystems (`app/Domain/`, `app/Application/`, `app/Infrastructure/`)
- **Leave Management (`Leave/`):** Isolates Philippine statutory leave rules, working-day calculation (`LeaveCalculator`), overlap checks (`LeaveFilingGuard`), and atomic use cases (`FileLeaveRequestUseCase`, `ApproveLeaveRequestUseCase`, `RejectLeaveRequestUseCase`, `CancelLeaveRequestUseCase`) from HTTP controllers.
- **Announcements Management (`Announcements/`):** Isolates target audience resolution, scheduling/expiration lifecycles, acknowledgement tracking, and attachment handling (`docs/01-core/modules/announcements-management.md`).

---

## 6. Database Concurrency & Pessimistic Locking

MySQL 8.0 InnoDB enforces referential integrity across all **50 tables** (see [Database Schema Specification](../02-technical/database/database-schema.md)). Simultaneous leave approvals or balance deductions are serialized via **pessimistic row-level locking**:

```sql
START TRANSACTION;

-- 1. Acquire exclusive row lock on the pending leave request
SELECT * FROM leave_requests
WHERE id = :request_id
FOR UPDATE;

-- 2. Verify status = 'Pending', then lock the employee's balance row
SELECT * FROM leave_balances
WHERE employee_id = :employee_id
  AND leave_type_id = :leave_type_id
  AND year = YEAR(CURDATE())
FOR UPDATE;

-- 3. Validate remaining_days >= requested_days, update status and deduct balance
UPDATE leave_requests
SET status = 'Approved', approved_by = :hr_id, approved_at = NOW()
WHERE id = :request_id;

UPDATE leave_balances
SET used_days = used_days + :days, remaining_days = remaining_days - :days
WHERE id = :balance_id;

-- 4. Record tamper-evident audit entry & transactional outbox event atomically
INSERT INTO activity_logs (...) VALUES (...);
INSERT INTO outbox_events (...) VALUES (...);

COMMIT;
```

Concurrent transactions targeting the same request block until the first commits, then observe the updated status and abort cleanly without double-deducting balances.

---

## 7. Real-Time WebSockets, Cron Scheduler & Queue Worker

### 7.1 Transactional Outbox & Ratchet WebSocket Server (`hris_realtime`)
1. Authenticated clients request a single-use connection ticket via `POST /realtime/ticket` (persisted in `realtime_tickets`).
2. `public/assets/js/realtime.js` connects to `/ws?ticket={token}`; Nginx proxies the WebSocket upgrade to `hris_realtime:8090`.
3. `App\Realtime\HandshakeGuard` & `PdoRealtimeStore` atomically validate and consume the ticket.
4. `App\Realtime\Server` polls committed `outbox_events` and applies `RealtimePolicy` to filter payloads strictly by recipient role and ownership before pushing live updates (with graceful HTTP polling fallback).

### 7.2 Dedicated Cron Scheduler (`hris_scheduler`)
- **Runtime:** Built via `docker/scheduler/Dockerfile` running Debian `cron -f -L 15` with environment variables exported via `docker/scheduler/entrypoint.sh` and output streamed to container stdout.
- **Overlap Protection:** `App\Console\TaskLock` uses non-blocking exclusive file locks (`flock(LOCK_EX | LOCK_NB)`) in `storage/locks/`.
- **Registered Periodic Tasks (`app/Console/Kernel.php`):**
  1. `cleanup-sessions` (`*/15 * * * *`) — purges expired sessions, stale realtime tickets, and expired OTP records.
  2. `process-notifications` (`* * * * *`) — relays pending outbox events and notification jobs.
  3. `process-announcements` (`* * * * *`) — publishes due scheduled announcements and expires past-due announcements.
  4. `send-leave-reminders` (`0 8 * * *`) — dispatches upcoming leave reminders.
  5. `cleanup-temp-files` (`0 2 * * *`) — removes temporary generated export files older than 24 hours.

### 7.3 MySQL-Backed Queue Worker (`hris_worker`)
- **Command:** `php bin/queue-worker.php --sleep=2 --lease=300 --max-runtime=3600` (non-root `www-data`).
- **Atomic Claiming:** `App\Queue\QueueService::claimPending()` uses MySQL 8.0 `SELECT ... FOR UPDATE SKIP LOCKED` against `queue_jobs`.
- **Retries & Dead-Lettering:** Exponential backoff with jitter (`min(3600, 2^attempts * 5 + jitter)`); exhausted jobs archive to `failed_jobs`, and expired leases recover automatically.
- **Handler Allowlist:** `App\Queue\JobRegistry` permits only 6 registered job types (`send_email`, `send_notification`, `leave_reminder`, `report_export`, `outbox_relay`, `distribute_announcement_notifications`), preventing arbitrary class instantiation.

---

## 8. Related Architecture & Design Documents

- **UI/UX Design System:** [DESIGN.md](../../DESIGN.md) & [Skeleton Screen System](../02-technical/skeleton-screen-system.md)
- **Architectural Decision Records:** [architectural-decisions.md](../02-technical/architectural-decisions.md)
- **Security, MFA & Session Architecture:** [security-architecture.md](../02-technical/security/security-architecture.md)
- **Database Schema & ERD:** [database-schema.md](../02-technical/database/database-schema.md) & [erd.mmd](../02-technical/database/erd.mmd)
- **Workflows & UML Diagrams:** [system-workflows.md](../02-technical/system-workflows.md) & [uml-diagrams.md](../02-technical/uml-diagrams.md)
- **Docker/Nginx & Queue Operations:** [docker-nginx-architecture.md](../03-operations/devops/docker-nginx-architecture.md) & [cron-scheduler-and-queue-worker.md](../03-operations/devops/cron-scheduler-and-queue-worker.md)
