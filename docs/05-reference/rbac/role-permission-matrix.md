# Role-Based Access Control (RBAC) Permission Matrix

**System:** NEXORA HR — Human Resource Information System  
**Authority Source:** [`core/PermissionRegistry.php`](../../../core/PermissionRegistry.php)  
**Registry Totals:** **69 canonical permissions** across **11 functional modules** + **21 backward-compatible capability aliases**  
**Roles:** `admin` (Administrator), `hr` (Human Resources), `employee` (Employee)

> See [authorization-architecture.md](authorization-architecture.md) for the fail-closed middleware pipeline and [protected-routes.md](protected-routes.md) for route-group middleware policies.

---

## 1. Three-Role Least-Privilege Summary

| Role | Default Canonical Permissions | Operational Scope | Explicit Security Boundaries |
| :--- | :---: | :--- | :--- |
| **`admin`** | **23** | System administration, user provisioning, dynamic role-permission management (`/admin/roles`), HR-to-Admin support inbox + private internal notes, security/audit oversight, read-only workforce oversight | No HR operational writes (employees/departments/positions/leaves), no confidential leave documents, no Employee Support inbox, no Employee self-service |
| **`hr`** | **37** | Workforce CRUD, leave adjudication/policies/balances/qualifications/confidential records, Announcements management, Employee Support & Confidential Complaints, HR-to-Admin ticket submission, HR reports | No `/admin/*` governance, no user/role administration, no Admin internal notes |
| **`employee`** | **12** | Personal profile & correction requests, personal leave filing/cancellation/balances, targeted announcements feed, Employee Help & Support / Confidential Complaints | Strictly ownership-scoped to own `employee_id` / `user_id`; cross-employee access returns `HTTP 403` |
| **Opt-in HR Oversight** | **2** (`default_roles: []`) | `announcements.manage_all`, `announcements.stats_all` — explicitly assignable via `/admin/roles` | Unassigned by default to enforce author ownership |

---

## 2. Authoritative 69-Permission Registry Matrix

### Module 1: User Administration (7 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `users.view` | View User Accounts | Allow | — | — |
| `users.create` | Create User Accounts | Allow | — | — |
| `users.update` | Update User Accounts | Allow | — | — |
| `users.deactivate` | Deactivate User Accounts | Allow | — | — |
| `roles.view` | View Roles & Permissions | Allow | — | — |
| `roles.manage` | Manage Role Permissions | Allow | — | — |
| `admin.provision` | Admin Provisioning | Allow | — | — |

### Module 2: Organization Management (8 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `employees.view` | View Employee Directory | Allow | Allow | — |
| `employees.create` | Create Employee Records | — | Allow | — |
| `employees.update` | Update Employee Records | — | Allow | — |
| `employees.deactivate` | Deactivate Employee Records | — | Allow | — |
| `departments.view` | View Departments | Allow | Allow | — |
| `departments.manage` | Manage Departments | — | Allow | — |
| `positions.view` | View Job Positions | Allow | Allow | — |
| `positions.manage` | Manage Job Positions | — | Allow | — |

### Module 3: Leave Administration (11 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `leave.view` | View Leave Requests Queue | Allow | Allow | — |
| `leave.create` | File Leave Requests | — | Allow | Allow |
| `leave.approve` | Approve Leave Requests | — | Allow | — |
| `leave.reject` | Reject Leave Requests | — | Allow | — |
| `leave.cancel` | Cancel Leave Requests | — | Allow | Allow |
| `leave_types.manage` | Manage Leave Types | — | Allow | — |
| `leave_balances.view` | View Leave Balances | Allow | Allow | — |
| `leave_balances.manage` | Manage Leave Balances | — | Allow | — |
| `leave_policies.manage` | Manage Leave Policies | — | Allow | — |
| `leave_qualifications.verify` | Verify Leave Qualifications (SPIC / Paternity / SIL) | — | Allow | — |
| `leave_confidential.view` | View Confidential Leave Records (RA 9262 / RA 9710) | — | Allow | — |

### Module 4: Reports & Analytics (2 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `reports.view` | View Reports & Analytics | Allow | Allow | — |
| `reports.export` | Export Reports | Allow | Allow | — |

### Module 5: Security & Compliance (4 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `audit_logs.view` | View Activity Audit Logs | Allow | Allow | — |
| `security_events.view` | View Security Events | Allow | — | — |
| `auth_settings.view` | View Authentication Settings | Allow | — | — |
| `auth_settings.manage` | Manage Authentication Settings | Allow | — | — |

### Module 6: System Administration (4 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `system_settings.view` | View General Settings | Allow | — | — |
| `system_settings.manage` | Manage General Settings | Allow | — | — |
| `system_health.view` | View System Health | Allow | — | — |
| `notifications.manage` | Manage Notification Settings | Allow | — | — |

### Module 7: Employee Self-Service (6 Permissions — Ownership Scoped)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `profile.view_own` | View Own Profile | — | — | Allow |
| `leave.view_own` | View Own Leave Requests | — | — | Allow |
| `leave.file_own` | File Personal Leave | — | — | Allow |
| `leave.cancel_own` | Cancel Own Leave Request | — | — | Allow |
| `leave_balances.view_own` | View Own Leave Balances | — | — | Allow |
| `announcements.feed` | View Employee Announcement Feed | — | — | Allow |

### Module 8: Help & Support — Employee-to-HR (9 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `support.view_own` | View Own Support Requests | — | — | Allow |
| `support.create` | Submit Support & Complaints | — | — | Allow |
| `support.reply_own` | Reply to Own Support Requests | — | — | Allow |
| `support.inbox_view` | View HR Support Inbox | — | Allow | — |
| `support.respond` | Respond to Support Requests | — | Allow | — |
| `support.manage_status` | Manage Support Ticket Status | — | Allow | — |
| `support.assign` | Assign Support Handlers | — | Allow | — |
| `support.confidential_handle` | Handle Confidential Complaints (requires explicit designation) | — | Allow | — |
| `support.manage_handlers` | Manage Confidential Handlers | Allow | — | — |

### Module 9: HR Help & Support — HR-to-Admin Channel (6 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `hr_support.submit` | Submit HR Support Tickets | — | Allow | — |
| `hr_support.view_own` | View Own HR Support Tickets | — | Allow | — |
| `hr_support.reply_own` | Reply & Reopen Own HR Support Tickets | — | Allow | — |
| `hr_support.admin_inbox` | View Admin Support Inbox | Allow | — | — |
| `hr_support.admin_manage` | Manage HR Support Tickets | Allow | — | — |
| `hr_support.internal_notes` | Manage Admin Internal Notes (Admin-private) | Allow | — | — |

### Module 10: Announcements Management (10 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `announcements.view` | View Announcements Management | — | Allow | — |
| `announcements.create` | Create Announcements & Drafts | — | Allow | — |
| `announcements.edit_own` | Edit Own Announcements | — | Allow | — |
| `announcements.publish` | Publish Announcements | — | Allow | — |
| `announcements.schedule` | Schedule Announcements | — | Allow | — |
| `announcements.archive` | Archive Announcements | — | Allow | — |
| `announcements.delete_draft` | Delete Draft Announcements | — | Allow | — |
| `announcements.stats_own` | View Own Announcement Statistics | — | Allow | — |
| `announcements.manage_all` | Manage All HR Announcements | — | Opt-in | — |
| `announcements.stats_all` | View All Announcement Statistics | — | Opt-in | — |

### Module 11: Academic & Universal (2 Permissions)
| Permission Slug | Name | `admin` | `hr` | `employee` |
| :--- | :--- | :---: | :---: | :---: |
| `dsa_laboratory` | Access DSA Laboratory | Allow | Allow | — |
| `logout` | Sign Out | Allow | Allow | Allow |

---

## 3. Backward-Compatible Capability Aliases (21 Aliases)

`Core\PermissionRegistry::CAPABILITY_ALIASES` normalizes legacy capability keys to canonical slugs, while enforcing strict mutual exclusion on role dashboards:

| Capability Alias | Canonical Permission Slug | Default Roles |
| :--- | :--- | :--- |
| `admin_dashboard` | `roles.view` *(mutually exclusive)* | `admin` only |
| `hr_dashboard` | `employees.view` *(mutually exclusive)* | `hr` only |
| `employee_dashboard` | `profile.view_own` *(mutually exclusive)* | `employee` only |
| `manage_users` | `users.view` | `admin` |
| `assign_roles` | `roles.manage` | `admin` |
| `manage_employees` / `view_employee_records` | `employees.view` | `admin`, `hr` |
| `manage_departments` | `departments.manage` | `hr` |
| `manage_positions` | `positions.manage` | `hr` |
| `manage_leave_types` | `leave_types.manage` | `hr` |
| `review_leave_requests` | `leave.approve` | `hr` |
| `manage_leave_balances` | `leave_balances.manage` | `hr` |
| `view_reports` | `reports.view` | `admin`, `hr` |
| `view_activity_logs` | `audit_logs.view` | `admin`, `hr` |
| `view_monitoring` | `system_health.view` | `admin` |
| `system_settings` | `system_settings.view` | `admin` |
| `view_own_profile` | `profile.view_own` | `employee` |
| `view_own_leave_balances` | `leave_balances.view_own` | `employee` |
| `file_leave_requests` | `leave.file_own` | `employee` |
| `view_own_leave_requests` | `leave.view_own` | `employee` |
| `cancel_own_leave_requests` | `leave.cancel_own` | `employee` |

---

## 4. Dynamic Governance & Audit Guarantees

- **Atomic Updates & Cache Busting:** Administrators manage `hr` and `employee` role permissions at `/admin/roles` inside atomic MySQL transactions that immediately invalidate `AuthorizationService` caches.
- **Permission Audit Trail:** Every grant/revoke writes to `permission_audit_logs` with actor ID, role ID, permission ID, action, IP, user agent, and timestamp.
- **Fail-Closed Evaluation:** Unrecognized roles or unregistered permission slugs always return `false`.
