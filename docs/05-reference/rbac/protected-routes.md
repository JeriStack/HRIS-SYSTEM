# Protected Routes & Endpoint Access Specifications

**System:** NEXORA HR — Human Resource Information System  
**Authority Source:** [`public/index.php`](../../../public/index.php) (Web + REST API v1 route definitions)

> Rather than duplicating all 250+ individual routes by hand, this specification documents the authoritative **route groups, role boundaries, permission gates, and CSRF requirements** enforced in `public/index.php`. For full REST API v1 request/response schemas, see [`docs/api/openapi.yaml`](../../api/openapi.yaml) or Swagger UI (`/docs`).

---

## 1. Public & Authentication Routes (Unauthenticated)

| Route Group | Methods | Access & Security Controls |
| :--- | :--- | :--- |
| `/`, `/health`, `/metrics`, `/api/v1/health` | `GET` | Public landing & operational health/Prometheus scrape endpoints |
| `/login`, `/admin/login`, `/hr/login`, `/employee/login` | `GET`, `POST` | Role-targeted login portals; `POST` requires `CsrfMiddleware` + rate limiting |
| `/verify-otp`, `/verify-otp/resend`, `/verify-totp` | `GET`, `POST` | Pending MFA session required; `POST` requires `CsrfMiddleware` |
| `/forgot-password`, `/reset-password` | `GET`, `POST` | Anti-enumeration password recovery (`password_resets`); `POST` requires `CsrfMiddleware` |
| `/auth/help`, `/auth/help/submit`, `/auth/help/status` | `GET`, `POST` | Public login assistance hub (`AUTH-YYYY-NNNNN`); `POST` requires `CsrfMiddleware` |
| `/docs`, `/api/docs`, `/api/docs/openapi.{yaml,json}` | `GET` | Environment-gated OpenAPI / Swagger UI documentation |
| `/logout` | **`POST` only** | Requires `AuthMiddleware` + `CsrfMiddleware` (`GET /logout` is intentionally not defined to prevent CSRF logout) |

---

## 2. Authenticated Shared Routes (All Active Roles: `admin`, `hr`, `employee`)

| Route Group | Middleware Pipeline | Notes |
| :--- | :--- | :--- |
| `/dashboard` | `AuthMiddleware` | Server-directed redirect to `/admin/dashboard`, `/hr/dashboard`, or `/employee/dashboard` |
| `/account/security`, `/account/security/devices/*`, `/account/security/totp/*` | `AuthMiddleware` (+ `CsrfMiddleware` on `POST`) | Manage trusted devices (`nexora_td`), TOTP authenticator enrollment/recovery codes, and personal security history |
| `/notifications`, `/notifications/unread-count`, `/notifications/{id}/read`, `/notifications/read-all` | `AuthMiddleware` (+ `CsrfMiddleware` on `POST`) | User-scoped notification center |
| `/realtime/ticket` | `AuthMiddleware`, `CsrfMiddleware` | Issues single-use WebSocket handshake ticket for `/ws` |

---

## 3. Administrator Governance Routes (`$adminOnly`: `RoleMiddleware('admin')`)

All mutating `POST` routes additionally enforce `CsrfMiddleware` (and `StepUpAuthService` for sensitive credential/role mutations):

| Route Group | Permission Slug(s) | Purpose |
| :--- | :--- | :--- |
| `/admin/dashboard` | `roles.view` / `admin_dashboard` | System governance dashboard |
| `/admin/users`, `/admin/users/create`, `/admin/users/{id}/*` | `users.view`, `users.create`, `users.update`, `users.deactivate` | User account provisioning, role/status governance |
| `/admin/roles`, `/admin/roles/{id}/permissions`, `/admin/roles/audit` | `roles.view`, `roles.manage` | Dynamic RBAC permission matrix & audit log |
| `/admin/provisioning` | `admin.provision` | Active administrators & CLI bootstrap status |
| `/admin/support`, `/admin/support/{id}/*` | `hr_support.admin_inbox`, `hr_support.admin_manage`, `hr_support.internal_notes` | HR-to-Admin support management + private Admin internal notes |
| `/admin/security/events`, `/admin/security/auth-settings` | `security_events.view`, `auth_settings.view`, `auth_settings.manage` | Security telemetry & auth policy controls |
| `/admin/security/confidential-handlers` | `support.manage_handlers` | Designate/revoke HR handlers for confidential complaints |
| `/admin/settings/*`, `/admin/system-health` | `system_settings.view/manage`, `notifications.manage`, `system_health.view` | System configuration & live runtime health probes |

---

## 4. Workforce & Leave Routes (Least-Privilege `admin` Read-Only vs. `$hrOnly` Mutations)

| Route Group | Read Routes (`GET`) | Mutating Routes (`POST`) |
| :--- | :--- | :--- |
| `/hr/dashboard` | `RoleMiddleware('hr')` | — |
| `/hr/employees*` | `['admin', 'hr']` + `employees.view` | **`$hrOnly` (`RoleMiddleware('hr')`)** + `employees.create` / `employees.update` / `employees.deactivate` + `CsrfMiddleware` |
| `/hr/departments*` | `['admin', 'hr']` + `departments.view` | **`$hrOnly`** + `departments.manage` + `CsrfMiddleware` |
| `/hr/positions*` | `['admin', 'hr']` + `positions.view` | **`$hrOnly`** + `positions.manage` + `CsrfMiddleware` |
| `/hr/correction-requests*` | `$hrOnly` + `employees.update` | **`$hrOnly`** + `employees.update` + `CsrfMiddleware` |
| `/leaves`, `/leaves/balances`, `/leaves/calendar` | `['admin', 'hr']` + `leave.view` / `leave_balances.view` | **`$hrOnly`** + `leave.approve` / `leave.reject` / `leave.cancel` / `leave_balances.manage` + `CsrfMiddleware` |
| `/leaves/types*`, `/leaves/policies*`, `/leaves/qualifications*` | `$hrOnly` + `leave_types.manage` / `leave_policies.manage` / `leave_qualifications.verify` | **`$hrOnly`** + corresponding manage/verify permission + `CsrfMiddleware` |
| `/leaves/documents/{id}` | **`$hrOnly`** (or owning employee) + confidentiality check (`leave_confidential.view` for RA 9262/9710) | — (`admin` is strictly excluded from confidential leave documents) |
| `/hr/announcements*` | `$hrOnly` + `announcements.view` / `announcements.stats_own` | **`$hrOnly`** + `announcements.create` / `edit_own` / `publish` / `schedule` / `archive` / `delete_draft` + `CsrfMiddleware` |
| `/hr/support*` | `$hrOnly` + `support.inbox_view` (+ COI & `support.confidential_handle` for confidential cases) | **`$hrOnly`** + `support.respond` / `support.manage_status` / `support.assign` + `CsrfMiddleware` |
| `/hr/help*` | `$hrOnly` + `hr_support.view_own` | **`$hrOnly`** + `hr_support.submit` / `hr_support.reply_own` + `CsrfMiddleware` |
| `/reports*`, `/activity-logs*`, `/dsa*` | `['admin', 'hr']` + `reports.view/export`, `audit_logs.view`, `dsa_laboratory` | Export/filter endpoints enforce matching view/export permissions |

---

## 5. Employee Self-Service Routes (`$employeeOnly`: `RoleMiddleware('employee')`)

Every route enforces ownership against `$_SESSION['user']['employee_id']` / `user_id`; cross-employee access returns `HTTP 403`:
- `/employee/dashboard` (`employee_dashboard`)
- `/employee/profile`, `/employee/profile/avatar*`, `/employee/profile/contact`, `/employee/profile/emergency-contact*`, `/employee/profile/correction-requests*` (`profile.view_own` + `CsrfMiddleware` on `POST`)
- `/employee/leave-balances`, `/employee/leave-requests`, `/employee/leave-history`, `/leaves/create`, `/leaves/store`, `/leaves/{id}/cancel` (`leave_balances.view_own`, `leave.view_own`, `leave.file_own`, `leave.cancel_own`)
- `/employee/announcements*` (`announcements.feed`)
- `/support`, `/support/create`, `/support/{id}*` (`support.view_own`, `support.create`, `support.reply_own`)

---

## 6. REST API v1 Routes (`/api/v1/*`)

All `/api/v1/*` endpoints (49 OpenAPI paths) enforce identical `AuthMiddleware`, `RoleMiddleware`, `PermissionMiddleware`, and `CsrfMiddleware` guards, returning JSON `401`/`403`/`419` envelopes on failure:
- Auth (`/api/v1/auth/*`), Profile (`/api/v1/profile`), Employees (`/api/v1/employees*`), Departments (`/api/v1/departments*`), Positions (`/api/v1/positions*`), Leaves & HR Balances (`/api/v1/leaves*`, `/api/v1/hr/leave-balances*`), Announcements (`/api/v1/announcements*`, `/api/v1/employee/announcements*`), Notifications (`/api/v1/notifications*`), and Reports (`/api/v1/reports/*`).
