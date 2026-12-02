<div align="center">

<img src="../public/assets/img/nexora-logo-icon.png" alt="NEXORA HR Logo" width="110" />

# NEXORA HR Documentation Hub

**People. Processes. Progress.**

An enterprise-grade Human Resource Information System (HRIS) and Leave Management Platform engineered with native PHP 8.5, MySQL 8.0 (InnoDB), Ratchet WebSockets (`:8090`), and Docker Compose.

</div>

---

## Directory Structure Overview

```text
docs/
├── README.md                                   # Unified Documentation Portal
├── 01-core/                                    # Pillar 1: Product, Architecture, Governance & Module Specs
│   ├── PRD.md
│   ├── ARCHITECTURE.md
│   ├── RULES.md
│   ├── TASK.md
│   ├── MEMORY.md
│   ├── user-manual.md
│   └── modules/
│       ├── announcements-management.md
│       ├── employee-help-and-support.md
│       ├── hr-admin-help-and-support.md
│       ├── public-help-and-password-recovery.md
│       └── smart-otp-trusted-devices.md
├── 02-technical/                               # Pillar 2: Technical Specifications, Diagrams & Security
│   ├── api-reference.md
│   ├── architectural-decisions.md
│   ├── dsa-documentation.md
│   ├── skeleton-screen-system.md
│   ├── system-workflows.md
│   ├── uml-diagrams.md
│   ├── database/
│   │   ├── database-schema.md
│   │   └── erd.mmd
│   └── security/
│       └── security-architecture.md
├── 03-operations/                              # Pillar 3: Deployment, DevOps, Observability & Runbooks
│   ├── troubleshooting.md
│   ├── deployment/
│   │   ├── deployment-guide.md
│   │   ├── installation-and-configuration-guide.md
│   │   └── production-readiness-checklist.md
│   ├── devops/
│   │   ├── backup-and-recovery.md
│   │   ├── ci-linting-automation.md
│   │   ├── cron-scheduler-and-queue-worker.md
│   │   ├── docker-nginx-architecture.md
│   │   ├── leave-accrual-operations.md
│   │   └── vps-provisioning.md
│   └── monitoring/
│       ├── README.md
│       └── grafana-dashboards.md
├── 04-quality-assurance/                       # Pillar 4: Testing Strategy, Performance & Audits
│   ├── functional-audit-report.md
│   ├── performance-test-plan-and-results.md
│   └── testing-strategy.md
├── 05-reference/                               # Pillar 5: Domain Glossary & Dynamic RBAC Reference
│   ├── glossary.md
│   └── rbac/
│       ├── authorization-architecture.md
│       ├── protected-routes.md
│       └── role-permission-matrix.md
├── 06-defense/                                 # Pillar 6: Project Defense & Presentation Package
│   ├── anticipated-questions.md
│   ├── demonstration-script.md
│   ├── presentation-outline.md
│   └── project-defense-guide.md
├── api/                                        # Runtime OpenAPI 3.0 Specs (Swagger UI & Docker)
│   ├── openapi.yaml
│   └── openapi.json
└── screenshots/                                # Verified Portal Screenshots Catalog
    ├── README.md
    ├── admin/admin-portal-login.png
    ├── employee/employee-portal-login.png
    └── hr/hr-portal-login.png
```

---

## 1. Core Product, Architecture, Governance & Module Specs (`01-core/` & Root)

* **[Product Requirements (`PRD.md`)](01-core/PRD.md)** — Executive product vision, functional scope, leave business rules, NFRs, and Requirements Traceability Matrix.
* **[Three-Role User Manual (`user-manual.md`)](01-core/user-manual.md)** — Step-by-step operational manual for Administrators (`admin`), HR Officers (`hr`), and Employees (`employee`).
* **[System Architecture (`ARCHITECTURE.md`)](01-core/ARCHITECTURE.md)** — Authoritative 4-tier MVC & DDD architecture, 13-service Docker topology, `SELECT ... FOR UPDATE` database locking, Transactional Outbox, Cron Scheduler, Queue Worker, and Server-Side DataTables.
* **[Engineering & Security Rules (`RULES.md`)](01-core/RULES.md)** — Mandatory 3-role least-privilege model (`ADR-012` / `ADR-013`), PSR-12 coding standards, and non-destructive operational guardrails.
* **[UI/UX Design System (`../DESIGN.md`)](../DESIGN.md)** — Canonical root design system (Cobalt Blue / Slate tokens, responsive App Shell, WCAG 2.2 AA accessibility guidelines) paired with **[Product Brief (`../PRODUCT.md`)](../PRODUCT.md)**.
* **[Development Roadmap (`TASK.md`)](01-core/TASK.md)** — Engineering phase tracker, technical debt register, and release milestones.
* **[AI Agent Context Primer (`MEMORY.md`)](01-core/MEMORY.md)** — High-density reference map, core domain invariants, file locations, and essential CLI commands.

### Feature & Module Specifications (`01-core/modules/`)
* **[HR Announcements Management (`announcements-management.md`)](01-core/modules/announcements-management.md)** — DDD bounded context, lifecycle state machine (`Draft`, `Scheduled`, `Published`, `Expired`, `Archived`), audience targeting, and read receipts.
* **[Employee Help & Support & Complaints (`employee-help-and-support.md`)](01-core/modules/employee-help-and-support.md)** — Employee-to-HR support (`SUP-YYYY-NNNNN`), permission-bounded confidential workplace complaints, and COI exclusions.
* **[Admin Least-Privilege & HR-to-Admin Support (`hr-admin-help-and-support.md`)](01-core/modules/hr-admin-help-and-support.md)** — Least-privilege 3-role separation, HR-to-Admin support (`HR-SUP-YYYY-XXXXXXXX`), Admin Support Inbox, and private Admin internal notes.
* **[Smart OTP & Trusted Devices (`smart-otp-trusted-devices.md`)](01-core/modules/smart-otp-trusted-devices.md)** — Token/cookie cryptography, single-use rotation (`nexora_td`), risk-based step-up rules, and `/account/security`.
* **[Public Help, Password Recovery & Login Assistance (`public-help-and-password-recovery.md`)](01-core/modules/public-help-and-password-recovery.md)** — Pre-login Help Hub, anti-enumeration Forgot/Reset Password lifecycle, and `AUTH-YYYY-NNNNN` login support intake & redacted tracker.

---

## 2. Technical Specifications, Diagrams & Security (`02-technical/`)

* **[Security, Authentication & MFA Architecture (`security/security-architecture.md`)](02-technical/security/security-architecture.md)** — Primary Bcrypt auth, 5-minute HMAC-SHA256 peppered Email OTP, RFC 6238 TOTP (`AES-256-GCM`), Smart OTP trusted devices, Step-Up Auth, continuous `auth_fingerprint` verification, CSRF, and SHA-256 hash-chained audit logging. *(External disclosure policy: [`../SECURITY.md`](../SECURITY.md).)*
* **[Database Architecture & Schema (`database/database-schema.md`)](02-technical/database/database-schema.md)** & **[Mermaid ERD (`database/erd.mmd`)](02-technical/database/erd.mmd)** — 50-table InnoDB schema, foreign key constraints, composite indexes, and 17 ordered migrations.
* **[REST API v1 Reference (`api-reference.md`)](02-technical/api-reference.md)** — Integration conventions and auto-generated OpenAPI 3.0 specifications ([`api/openapi.yaml`](api/openapi.yaml), [`api/openapi.json`](api/openapi.json), 49 paths).
* **[Architectural Decision Records (`architectural-decisions.md`)](02-technical/architectural-decisions.md)** — Approved architecture decisions (`ADR-001` through `ADR-013`).
* **[DSA Reference, Complexity & Flowcharts (`dsa-documentation.md`)](02-technical/dsa-documentation.md)** — All 6 custom data structures, 7 algorithms, Big-O matrices, balancing/duplicate policies, flowcharts, and empirical benchmarks.
* **[Skeleton Screen System (`skeleton-screen-system.md`)](02-technical/skeleton-screen-system.md)** — Accessible SSR (`render_skeleton()` in `core/functions.php`) + CSR (`skeleton.js`) shimmer placeholders.
* **[System Workflows & Flowcharts (`system-workflows.md`)](02-technical/system-workflows.md)** — End-to-end Mermaid flowcharts across Auth, RBAC, HR Operations, Leave Adjudication, Announcements, Outbox/Queue, and Audit Trail.
* **[UML Diagrams Catalog (`uml-diagrams.md`)](02-technical/uml-diagrams.md)** — System Context, Use Case, Class, Sequence, Activity, State Machine, Component, and Deployment diagrams.

---

## 3. Operations, Deployment, DevOps & Observability (`03-operations/`)

* **[Installation & Local Development Guide (`deployment/installation-and-configuration-guide.md`)](03-operations/deployment/installation-and-configuration-guide.md)** — 13-service Docker Compose and native XAMPP/Linux setup, CLI Admin provisioning (`bin/create_admin_user.php`), and day-to-day commands.
* **[Production Deployment Guide (`deployment/deployment-guide.md`)](03-operations/deployment/deployment-guide.md)** — Production `docker-compose.prod.yml` and Ubuntu 24.04 bare-metal Nginx/Systemd runbook.
* **[Production Readiness Checklist (`deployment/production-readiness-checklist.md`)](03-operations/deployment/production-readiness-checklist.md)** — 18-point production readiness and security verification matrix.
* **[DevOps Runbooks (`devops/`)](03-operations/devops/)** — [Cron Scheduler & Queue Worker](03-operations/devops/cron-scheduler-and-queue-worker.md), [Docker & Nginx Architecture](03-operations/devops/docker-nginx-architecture.md), [CI Linting Automation](03-operations/devops/ci-linting-automation.md), [VPS Provisioning](03-operations/devops/vps-provisioning.md), [Leave Accrual Operations](03-operations/devops/leave-accrual-operations.md), and [Backup & Recovery](03-operations/devops/backup-and-recovery.md).
* **[Observability & Monitoring Stack (`monitoring/README.md`)](03-operations/monitoring/README.md)** — Pull-based Prometheus & exporter architecture, scrape/alert config, and **[Grafana Dashboards Catalog (`monitoring/grafana-dashboards.md`)](03-operations/monitoring/grafana-dashboards.md)** (5 provisioned dashboards).
* **[Troubleshooting Runbook (`troubleshooting.md`)](03-operations/troubleshooting.md)** — Unified diagnostics for Docker containers, MySQL, Auth/OTP/CSRF, WebSockets/Outbox, PHPCS, Prometheus, and Grafana.

---

## 4. Quality Assurance, Testing & Benchmarks (`04-quality-assurance/`)

* **[Testing Strategy, Suite Map & QA Coverage (`testing-strategy.md`)](04-quality-assurance/testing-strategy.md)** — Four-layer QA strategy, verified functional coverage matrix across `tests/` (782+ PHPUnit tests) and `e2e-tests/`, static analysis gates, and `hris_test` isolation rules.
* **[Performance Test Plan & Results (`performance-test-plan-and-results.md`)](04-quality-assurance/performance-test-plan-and-results.md)** — Reproducible latency percentiles (`avg`, `p50`, `p95`, `ops/sec`) and InnoDB index verification.
* **[Full-System Functional Audit Report (`functional-audit-report.md`)](04-quality-assurance/functional-audit-report.md)** — Historical Phase 16 audit register documenting `BUG-001`–`BUG-007` root causes and fixes.

---

## 5. Domain Glossary & RBAC Reference (`05-reference/`)

* **[Domain Glossary (`glossary.md`)](05-reference/glossary.md)** — Standardized HRIS, Philippine statutory leave, security, and technical terminology.
* **[RBAC Permission Matrix (`rbac/role-permission-matrix.md`)](05-reference/rbac/role-permission-matrix.md)** — Authoritative **69-permission registry** across 11 modules and 21 capability aliases synced with `core/PermissionRegistry.php`.
* **[Protected Routes & Access Policy (`rbac/protected-routes.md`)](05-reference/rbac/protected-routes.md)** — Route-group middleware, `$hrOnly` mutation enforcement, and REST API v1 access rules.
* **[Authorization Architecture (`rbac/authorization-architecture.md`)](05-reference/rbac/authorization-architecture.md)** — Server-side `AuthorizationService`, `PermissionMiddleware`, and `permission_audit_logs` design.

---

## 6. Project Defense & Visual Evidence (`06-defense/` & `screenshots/`)

* **[Project Defense Guide (`project-defense-guide.md`)](06-defense/project-defense-guide.md)** — Background, problem statement, objectives, scope, and architectural deep-dives.
* **[Anticipated Panel Questions & Answers (`anticipated-questions.md`)](06-defense/anticipated-questions.md)** — Defense Q&A bank grounded in verified source code.
* **[Live Demonstration Script (`demonstration-script.md`)](06-defense/demonstration-script.md)** — 15-step live walkthrough with roles, routes, and fallback commands.
* **[Final Presentation Outline (`presentation-outline.md`)](06-defense/presentation-outline.md)** — 22-slide presentation blueprint with speaker notes.
* **[Screenshots & Visual Evidence Catalog (`screenshots/README.md`)](screenshots/README.md)** — Verified portal captures and links to canonical DSA benchmark SVG graphs.

---

## 7. Co-Located Subsystem Guides (Outside `docs/`)

* **[Custom DSA Package Guide (`app/dsa/README.md`)](../app/dsa/README.md)** — Developer usage snippets and HRIS service integrations.
* **[DSA Benchmarking Framework (`benchmarks/README.md`)](../benchmarks/README.md)** — CLI benchmark runner (`benchmarks/run.php`), raw CSV/JSON data, tables, and SVG plots.
* **[Database Setup & Maintenance (`database/README.md`)](../database/README.md)** — Local MySQL setup, `hris_test` reset, and Docker init schema parity rules.
* **[Selenium E2E Testing Framework (`e2e-tests/README.md`)](../e2e-tests/README.md)** — Python/Selenium Page Object Model suite and CI workflow.
* **[Terraform Infrastructure as Code (`terraform/README.md`)](../terraform/README.md)** — Modular Docker IaC (`modules/{network,sandbox}`, `environments/{dev,prod}`), `moved` blocks, and Nginx sandbox integration.
