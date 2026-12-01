<div class="user-edit-view" style="max-width: 700px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--color-text-main, #1E293B); margin: 0 0 0.25rem 0;">Edit User Account</h1>
            <p style="color: var(--color-text-muted, #64748B); font-size: 0.875rem; margin: 0;">Configure assigned role and account activation status.</p>
        </div>
        <a href="<?= url('/admin/users') ?>" class="btn btn-secondary btn-sm">← Back to Users List</a>
    </div>

    <!-- Security Warning & Lockout Notice -->
    <div style="background: var(--color-warning-bg, #FFFBEB); border: 1px solid var(--color-warning-border, #FCD34D); border-radius: 0.5rem; padding: 1rem; margin-bottom: 1.5rem; color: var(--color-warning, #92400E); font-size: 0.875rem; line-height: 1.5;">
        <strong>⚠️ Administrative Security Notice:</strong>
        <ul style="margin: 0.5rem 0 0 1.25rem; padding: 0;">
            <li>Role assignments take effect immediately upon authentication.</li>
            <li>You cannot demote or deactivate your own active session account.</li>
            <li>The system prevents deactivating or demoting the last active Administrator or HR Officer account.</li>
        </ul>
    </div>

    <div style="background: var(--color-bg-surface, #FFFFFF); border: 1px solid var(--color-border, #E2E8F0); border-radius: 0.75rem; padding: 1.75rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <form method="POST" action="<?= url('/admin/users/' . $targetUser['id'] . '/edit') ?>">
            <?= csrf_field() ?>

            <!-- Read-only Account Identity Details -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; color: var(--color-text-body, #475569); margin-bottom: 0.35rem;">Username</label>
                    <input type="text" value="<?= e($targetUser['username']) ?>" disabled style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--color-border, #E2E8F0); border-radius: 0.375rem; background: var(--color-bg-subtle, #F8FAFC); color: var(--color-text-muted, #64748B); font-size: 0.875rem;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.8125rem; font-weight: 600; color: var(--color-text-body, #475569); margin-bottom: 0.35rem;">Associated Employee</label>
                    <input type="text" value="<?= e(!empty($targetUser['first_name']) ? ($targetUser['first_name'] . ' ' . $targetUser['last_name'] . ' (' . $targetUser['employee_no'] . ')') : 'None (System Account)') ?>" disabled style="width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--color-border, #E2E8F0); border-radius: 0.375rem; background: var(--color-bg-subtle, #F8FAFC); color: var(--color-text-muted, #64748B); font-size: 0.875rem;">
                </div>
            </div>

            <!-- Role Assignment -->
            <div style="margin-bottom: 1.25rem;">
                <label for="role" style="display: block; font-size: 0.8125rem; font-weight: 600; color: var(--color-text-main, #1E293B); margin-bottom: 0.35rem;">
                    Assigned Application Role <span style="color: var(--color-error, #DC2626);">*</span>
                </label>
                <select id="role" name="role" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid var(--color-border-dark, #CBD5E1); border-radius: 0.375rem; font-size: 0.875rem; background: var(--color-bg-surface, #FFFFFF);">
                    <?php if (($targetUser['role'] ?? '') === 'admin'): ?>
                        <option value="admin" selected>
                            Administrator (admin) — System governance, user accounts, RBAC, security &amp; HR support escalation
                        </option>
                    <?php endif; ?>
                    <option value="hr" <?= $targetUser['role'] === 'hr' ? 'selected' : '' ?>>
                        HR Officer (hr) — Workforce operations, employees, departments, positions, leaves &amp; announcements
                    </option>
                    <option value="employee" <?= $targetUser['role'] === 'employee' ? 'selected' : '' ?>>
                        Employee (employee) — Self-service portal, personal profile, own leave requests
                    </option>
                </select>
                <small style="display: block; color: var(--color-text-muted, #64748B); font-size: 0.75rem; margin-top: 0.35rem;">
                    <?= ($targetUser['role'] ?? '') === 'admin'
                        ? 'Administrator accounts retain system governance clearance; additional Administrators are provisioned via CLI.'
                        : 'Operational roles are constrained to <code>hr</code> and <code>employee</code>.' ?>
                </small>
            </div>

            <!-- Account Status -->
            <div style="margin-bottom: 1.5rem;">
                <label for="status" style="display: block; font-size: 0.8125rem; font-weight: 600; color: var(--color-text-main, #1E293B); margin-bottom: 0.35rem;">
                    Account Status <span style="color: var(--color-error, #DC2626);">*</span>
                </label>
                <select id="status" name="status" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid var(--color-border-dark, #CBD5E1); border-radius: 0.375rem; font-size: 0.875rem; background: var(--color-bg-surface, #FFFFFF);">
                    <option value="Active" <?= $targetUser['status'] === 'Active' ? 'selected' : '' ?>>
                        Active — Account is authorized to authenticate
                    </option>
                    <option value="Inactive" <?= $targetUser['status'] === 'Inactive' ? 'selected' : '' ?>>
                        Inactive — Authentication blocked at login boundary
                    </option>
                </select>
                <small style="display: block; color: var(--color-text-muted, #64748B); font-size: 0.75rem; margin-top: 0.35rem;">
                    Inactive accounts are rejected automatically during login verification.
                </small>
            </div>

            <?php if (!empty($stepUpRequired)): ?>
                <div style="background: var(--color-bg-subtle, #F8FAFC); border: 1px solid var(--color-border, #E2E8F0); border-radius: 0.5rem; padding: 1rem; margin-bottom: 1.5rem;">
                    <label for="current_password" style="display: block; font-size: 0.8125rem; font-weight: 600; color: var(--color-text-main, #1E293B); margin-bottom: 0.35rem;">
                        Confirm Your Current Password
                    </label>
                    <p style="color: var(--color-text-muted, #64748B); font-size: 0.75rem; margin-top: 0; margin-bottom: 0.5rem;">
                        Step-up security check: If changing account role or status, please enter your current password if your verification session has elapsed.
                    </p>
                    <input type="password" 
                           id="current_password" 
                           name="current_password" 
                           autocomplete="current-password"
                           placeholder="Enter your current password"
                           style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid var(--color-border-dark, #CBD5E1); border-radius: 0.375rem; font-size: 0.875rem; box-sizing: border-box;">
                </div>
            <?php endif; ?>

            <!-- Form Actions -->
            <div style="display: flex; gap: 0.75rem; justify-content: flex-end; padding-top: 1rem; border-top: 1px solid var(--color-border-subtle, #F1F5F9);">
                <a href="<?= url('/admin/users') ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
