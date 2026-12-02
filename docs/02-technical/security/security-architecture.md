# NEXORA HR — Security, Authentication & MFA Architecture

**Project:** NEXORA HR — Human Resource Information System  
**Tagline:** People. Processes. Progress.  
**Version:** 3.3  
**Status:** Authoritative Security Specification  
**Last Updated:** December 2026  
**Document Owner:** Security Engineering & Repository Maintainer

> For external vulnerability reporting and disclosure SLAs, see the root [SECURITY.md](../../../SECURITY.md). For Smart OTP Trusted Devices specifics, see [smart-otp-trusted-devices.md](../../01-core/modules/smart-otp-trusted-devices.md).

---

## 1. Security Architecture Overview

NEXORA HR enforces defense-in-depth across every tier to protect workforce Personally Identifiable Information (PII), prevent privilege escalation, guarantee ACID transactional integrity, and mitigate OWASP Top 10 threats.

```text
┌────────────────────────────────────────────────────────────────────────┐
│                        NEXORA HR Security Perimeter                    │
│                                                                        │
│  [Rate Limiting & IP / Account Throttling]                             │
│          │                                                             │
│          ▼                                                             │
│  [Synchronized CSRF Token Validation (CsrfMiddleware)]                 │
│          │                                                             │
│          ▼                                                             │
│  [Primary Authentication: Bcrypt Cost 12 + Constant-Time Verify]       │
│          │                                                             │
│          ▼                                                             │
│  [Adaptive MFA: Smart Email OTP (5m TTL) / RFC 6238 TOTP / Trusted Dev]│
│          │                                                             │
│          ▼                                                             │
│  [Session Security: ID Rotation + Live SHA-256 auth_fingerprint]       │
│          │                                                             │
│          ▼                                                             │
│  [Least-Privilege 3-Role RBAC (69 Permissions) + Ownership Guards]     │
│          │                                                             │
│          ▼                                                             │
│  [Data Layer: PDO Prepared Statements + Pessimistic Row Locks]         │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 2. Authentication, MFA & Smart OTP Controls

### 2.1 Primary Credentials & Login Hardening
- **Password Hashing:** `password_hash($password, PASSWORD_BCRYPT, ['cost' => 12])` (or `PASSWORD_DEFAULT`) with constant-time `password_verify()` and transparent `password_needs_rehash()` upgrades.
- **Anti-Enumeration & Account Validation:** Normalized email/username lookups check account `status === 'Active'`, linked `employment_status === 'Active'`, and portal role match before issuing MFA challenges. Password recovery (`/forgot-password`) returns uniform non-enumerating responses (`docs/01-core/modules/public-help-and-password-recovery.md`).
- **Primary Brute-Force Throttling:** Enforced per account (max 5 failures / 15 min) and per client IP (max 15 failures / 15 min).

### 2.2 Email OTP & RFC 6238 TOTP Policies

| Policy Control | Enforcement Value | Implementation Details |
| :--- | :--- | :--- |
| **OTP Generation** | 6 numeric digits | `str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT)` |
| **Challenge TTL** | **5 minutes (`300s`)** | `App\Models\EmailOtp::OTP_LIFETIME`; expired challenges are rejected & consumed |
| **Hash & Pepper** | HMAC-SHA256 + `password_hash()` | Keyed with `OTP_PEPPER_SECRET` (`"{$userId}:{$plainOtp}"`) to defeat offline dictionary attacks |
| **Single-Use & Locking** | Atomic `SELECT ... FOR UPDATE` | Consumed immediately on success (`consumed_at = NOW()`) to block replay races |
| **Per-Challenge Attempts** | **5 attempts max** | Challenge invalidated immediately on 5th failed attempt |
| **Cross-Challenge Lockout** | **10 failures / 15 min** | Rolling window prevents brute-forcing across newly requested codes |
| **Inbox-Flooding Cap** | **5 codes / 15 min** | Capped across initial login and resend requests |
| **Resend Cooldown** | **60 seconds** | Server-enforced minimum interval between code dispatches |
| **Pending Session Timeout** | **15 minutes** | Pending unverified MFA challenge expires automatically |
| **TOTP Authenticator (RFC 6238)** | 30-second timestep (±1 window) | Implemented via `App\Services\TotpService` & `user_totp` table; Base32 secrets encrypted at rest with **AES-256-GCM**, replay-protected via `last_used_timestep`, backed by single-use hashed recovery codes |

### 2.3 Risk-Adaptive Smart OTP & Trusted Devices
- **Standard Behavior:** Fresh sign-ins on unrecognized browsers or elevated-risk sessions require full Email OTP or TOTP verification.
- **Trusted Browser Rotation (`nexora_td`):** Users may opt into browser trust (`App\Services\TrustedDeviceService` + `App\Services\AuthRiskService`) backed by hashed selector/validator tokens in `trusted_devices` and `user_auth_security_states`. Tokens rotate on use, revoke immediately on reuse detection or password reset, and are user-manageable at `/account/security` (see [smart-otp-trusted-devices.md](../../01-core/modules/smart-otp-trusted-devices.md)).
- **Future Roadmap:** FIDO2 / WebAuthn hardware passkeys (`user_passkeys`) remain the planned next MFA evolution for phishing-resistant authentication.

### 2.4 Step-Up Authentication (`App\Services\StepUpAuthService`)
High-impact operations (user provisioning, role/status governance, employee deactivation, workforce status changes, sensitive security changes) require recent authentication:
- Valid if the acting user completed MFA or step-up within `STEP_UP_WINDOW` (default `900s` / 15 minutes), **OR**
- The request provides `current_password` verified server-side, refreshing the session's step-up timestamp. Client-supplied flags are never trusted.

---

## 3. Session Management & Continuous State Verification

### 3.1 Session Lifecycle Hardening (`Core\Session`)
- **Cookie Flags:** `HttpOnly = true`, `Secure = true` over HTTPS (including `X-Forwarded-Proto: https`), `SameSite = Lax`, `session.use_strict_mode = 1`, `session.use_only_cookies = 1`.
- **Fixation Defense:** `session_regenerate_id(true)` runs on primary login, MFA challenge creation, MFA verification, and logout.
- **Inactivity & Absolute Lifetimes:** Configurable `SESSION_LIFETIME` (default `1800s` / 30 min) and `SESSION_ABSOLUTE_LIFETIME` (default `43200s` / 12 hours). Background polling requests bearing `X-HRIS-Background: 1` do not extend the inactivity timer.

### 3.2 Continuous Live Verification (`verifyAuthenticatedAccountState`)
On every authenticated HTTP request, `Core\Session::verifyAuthenticatedAccountState()` reloads the user's live auth state from MySQL and verifies:
1. `users.status === 'Active'` and linked `employees.employment_status === 'Active'`.
2. Session role strictly matches the database role.
3. Constant-time `hash_equals()` match on `auth_fingerprint = hash('sha256', "{$id}|{$role}|{$status}|{$empStatus}|{$passwordHash}")`.

### 3.3 Immediate Revocation (`App\Services\AccountRevocationService`)
When an account is deactivated, terminated, role-changed, or has its password reset, `AccountRevocationService::revokeUser($userId)` revokes active WebSocket tickets (`realtime_tickets`), invalidates pending OTP challenges (`email_otps`), and triggers immediate session termination on the user's next HTTP request.

---

## 4. Role-Based Access Control (RBAC) & Governance

### 4.1 Least-Privilege Three-Role Model (ADR-012 & ADR-013)
NEXORA HR enforces **69 granular permissions across 11 modules** (`Core\PermissionRegistry`):

| Role | Permitted Scope | Explicit Restrictions |
| :--- | :--- | :--- |
| **`admin`** | System governance (`/admin/dashboard`), user provisioning (`/admin/users*`), dynamic role-permission administration (`/admin/roles*`), HR-to-Admin support management (`/admin/support*` + private internal notes), system health, security & audit trail monitoring, read-only workforce oversight. | Blocked from HR operational mutations (employee/dept/position/leave writes), confidential employee leave documents, Employee Support complaints, and employee self-service (`/employee/*`). |
| **`hr`** | Workforce CRUD (`/hr/employees*`, `/hr/departments*`, `/hr/positions*`), leave approvals, policies & balances, announcements management, Employee Support & Confidential Complaints (`/hr/support*` with COI exclusions), HR-to-Admin ticket submission (`/hr/help*`), HR reports. | Blocked from `/admin/*` governance, role-permission modifications, user account administration, and Admin internal notes. |
| **`employee`** | Self-service dashboard (`/employee/dashboard`), personal profile & correction requests, leave balances/filing/cancellation, announcements feed, Employee Help & Support (`/support*`), personal security settings (`/account/security`). | Strictly isolated to own `employee_id` / `user_id`; any cross-employee access attempt returns `HTTP 403 Forbidden`. |

See [Role-Permission Matrix](../../05-reference/rbac/role-permission-matrix.md) and [Authorization Architecture](../../05-reference/rbac/authorization-architecture.md) for full details.

### 4.2 Controlled Admin Provisioning & Lockout Protection
- **CLI-Only Admin Bootstrap:** No public admin registration exists; initial admin provisioning runs via `php bin/create_admin_user.php` (audited as `ADMIN_BOOTSTRAPPED_CLI`, requiring `--force` if an active admin already exists).
- **Last Active Admin Protection:** Transactional guards prohibit deactivating or demoting the last remaining active Administrator and prohibit self-demotion/self-deactivation.
- **Immutable Admin Governance & Atomic Role Updates:** Role-permission edits run inside atomic database transactions, immediately invalidate authorization caches, and log every grant/revoke to `permission_audit_logs`. Unknown roles or unregistered permission slugs fail closed (`false`).

---

## 5. Injection, XSS, CSRF & Confidentiality Defenses

- **SQL Injection:** Strict PDO prepared statements with parameter binding everywhere; dynamic `ORDER BY` / table identifiers are validated against explicit allowlists (`Core\ServerDataTable`).
- **XSS Prevention:** All SSR HTML output is escaped via `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`); JSON responses set `application/json; charset=utf-8` with hex escaping; client-side PJAX (`public/assets/js/server-datatable.js`) validates strict same-origin HTTP(S) URLs, percent-encodes components, and swaps DOM nodes via `document.importNode` + `replaceChildren` rather than `innerHTML`.
- **CSRF Protection:** All mutating HTTP verbs require valid 32-byte random tokens (`csrf_field()` or `X-CSRF-TOKEN` header) verified via `hash_equals()` in `Core\CsrfMiddleware`.
- **Upload & Confidentiality Isolation:** Attachments live outside webroot in `storage/uploads/` protected by `.htaccess` deny rules and served only through authenticated, ownership/COI-checked controller download endpoints.

---

## 6. Real-Time WebSocket Security

- **Single-Use Tickets:** `POST /realtime/ticket` issues short-lived random tickets stored in `realtime_tickets` and consumed atomically on `/ws` handshake (`App\Realtime\HandshakeGuard`). Raw session cookies are never trusted by the WebSocket port.
- **PII Masking & Channel Isolation:** `RealtimePolicy` strips sensitive personal fields and scopes events strictly by user ID and role.

---

## 7. Tamper-Evident Audit Logging (`Core\AuditService`)

All security and operational events persist to `activity_logs` with:
- **Unique & Correlated IDs:** `event_id` (`evt_*`), `request_id` (`req_*`), `user_id`, immutable `actor_role`, `category` (`auth`, `user`, `rbac`, `employee`, `organization`, `leave`, `reports`, `system`, `support`, `announcements`), `action`, `status` (`SUCCESS`/`FAILURE`/`WARNING`), `old_values`, `new_values`, `ip_address`, `user_agent`.
- **SHA-256 Hash Chaining:** Sequential `prev_hash` / `event_hash` chain detects retroactive tampering.
- **Tracked Security Events:** `AUTH_LOGIN`, `AUTH_FAILED`, `AUTH_RATE_LIMITED`, `AUTH_OTP_DISPATCHED`, `AUTH_OTP_FAILED`, `AUTH_OTP_EXHAUSTED`, `AUTH_OTP_LOCKED_OUT`, `AUTH_LOGOUT`, `USER_PROVISIONED`, `USER_ROLE_UPDATED`, `EMPLOYEE_DEACTIVATED`, `STEP_UP_VERIFIED`, `STEP_UP_FAILED`, `AUDIT_EXPORTED`.
- **Recursive Secret Redaction:** `Core\AuditService::redact()` masks passwords, OTP/TOTP secrets, tokens, cookies, `auth_fingerprint`, and API/private keys as `[REDACTED]` prior to persistence or CSV export.
- **Immutability & CSV Formula Defense:** No update/delete endpoints exist for audit logs. Streaming CSV exports (`GET /activity-logs/export`) neutralize spreadsheet formula injection by prefixing leading `=`, `+`, `-`, `@`, `\t`, `\r` characters with `'`, and self-audit every export as `AUDIT_EXPORTED`.
