<?php
/**
 * Authentication & Session Security Settings View
 * Route: GET /admin/settings/auth
 * Access: Administrator Only
 */
$otpEnabled = (bool)($policy['otp_enabled'] ?? ($otpSetting['enabled'] ?? true));
$otpUpdatedAt = $otpSetting['updated_at'] ?? null;
$otpUpdatedBy = $otpSetting['updated_by_name'] ?? null;
?>
<style>
.otp-control-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
    gap: 1.5rem;
    align-items: start;
}
@media (max-width: 900px) {
    .otp-control-grid {
        grid-template-columns: 1fr;
    }
}
.otp-switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1rem 1.125rem;
    border-radius: 10px;
    border: 1px solid var(--color-border);
    background: var(--color-bg-subtle, rgba(148, 163, 184, 0.06));
    margin-bottom: 1.25rem;
}
.otp-switch-label {
    display: inline-flex;
    align-items: center;
    gap: 0.625rem;
    cursor: pointer;
    user-select: none;
    margin: 0;
}
.otp-switch-state {
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    min-width: 2.1rem;
    text-align: right;
}
.otp-switch-state-on {
    display: none;
    color: #15803d;
}
.otp-switch-state-off {
    display: inline;
    color: #b91c1c;
}
.otp-switch-input:checked ~ .otp-switch-state .otp-switch-state-on {
    display: inline;
}
.otp-switch-input:checked ~ .otp-switch-state .otp-switch-state-off {
    display: none;
}
.otp-switch-input {
    appearance: none;
    -webkit-appearance: none;
    position: relative;
    width: 48px;
    height: 26px;
    border-radius: 999px;
    background: #94a3b8;
    border: 1px solid transparent;
    cursor: pointer;
    flex-shrink: 0;
    transition: background-color 0.2s ease, box-shadow 0.2s ease;
}
.otp-switch-input::before {
    content: "";
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.28);
    transition: transform 0.2s ease;
}
.otp-switch-input:checked {
    background: #16a34a;
}
.otp-switch-input:checked::before {
    transform: translateX(22px);
}
.otp-switch-input:focus-visible {
    outline: 2px solid var(--color-primary, #2563eb);
    outline-offset: 2px;
}
.otp-advisory-box {
    padding: 0.875rem 1rem;
    border-radius: 8px;
    font-size: 0.84rem;
    line-height: 1.5;
    border-left: 4px solid #f59e0b;
    background: rgba(245, 158, 11, 0.1);
    color: var(--color-text-main);
    margin-bottom: 1rem;
}
.otp-advisory-box.is-disabled {
    border-left-color: #dc2626;
    background: rgba(220, 38, 38, 0.09);
}
</style>

<div class="page-header" style="margin-bottom: var(--space-6);">
    <div class="page-title-group">
        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.25rem; flex-wrap: wrap;">
            <h1 style="margin: 0; font-size: 1.625rem; font-weight: 700;">Authentication &amp; Security Settings</h1>
            <?php if ($otpEnabled): ?>
                <span class="badge badge-success">EMAIL OTP SYSTEM ON</span>
            <?php else: ?>
                <span class="badge badge-danger">EMAIL OTP SYSTEM OFF</span>
            <?php endif; ?>
        </div>
        <p style="margin: 0; font-size: 0.9375rem; color: var(--color-text-muted);">
            Control system-wide Email OTP verification, inspect active MFA/2FA policies, rate-limiting thresholds, and cryptographic standards.
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/admin/security/events') ?>" class="btn btn-secondary btn-sm">
            <span>🚨</span> View Security Events
        </a>
    </div>
</div>

<!-- Interactive Email OTP System Control Card -->
<div class="card" style="margin-bottom: var(--space-6);">
    <div class="card-header">
        <h2 class="card-title" style="margin: 0; font-size: 1rem; font-weight: 600;">
            <span>🎛️</span> Email OTP Verification Control
        </h2>
        <span style="font-size: 0.8125rem; color: var(--color-text-muted);">
            Administrator-only runtime switch · Changes take effect immediately on all web &amp; API sign-ins.
        </span>
    </div>
    <div class="card-body" style="padding: 1.25rem;">
        <div class="otp-control-grid">
            <form method="POST" action="<?= url('/admin/settings/auth/otp') ?>" style="margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="otp_enabled" value="0">

                <div class="otp-switch-row">
                    <div>
                        <div style="font-weight: 600; font-size: 0.95rem; color: var(--color-text-main); margin-bottom: 0.2rem;">
                            Require 6-Digit Email OTP on Sign-In
                        </div>
                        <div style="font-size: 0.8125rem; color: var(--color-text-muted);">
                            Toggle ON to enforce Email OTP verification or OFF to allow direct password sign-in.
                        </div>
                    </div>
                    <label class="otp-switch-label" for="otp_enabled_switch" aria-label="Enable Email OTP Verification">
                        <input
                            type="checkbox"
                            role="switch"
                            id="otp_enabled_switch"
                            name="otp_enabled"
                            value="1"
                            class="otp-switch-input"
                            <?= $otpEnabled ? 'checked' : '' ?>
                        >
                        <span class="otp-switch-state" aria-hidden="true">
                            <span class="otp-switch-state-on">ON</span>
                            <span class="otp-switch-state-off">OFF</span>
                        </span>
                    </label>
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label for="otp_current_password" style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem; color: var(--color-text-main);">
                        Confirm Administrator Password <span style="color: #dc2626;">*</span>
                    </label>
                    <input
                        type="password"
                        id="otp_current_password"
                        name="current_password"
                        class="form-control"
                        autocomplete="current-password"
                        placeholder="Enter your current password to authorize this change"
                        required
                    >
                    <small style="color: var(--color-text-muted); font-size: 0.75rem;">
                        Step-up verification is required before modifying organization-wide authentication policy.
                    </small>
                </div>

                <div class="form-group" style="margin-bottom: 1.25rem;">
                    <label for="otp_change_reason" style="display: block; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.35rem; color: var(--color-text-main);">
                        Audit Reason <span style="font-weight: 400; color: var(--color-text-muted);">(Optional)</span>
                    </label>
                    <input
                        type="text"
                        id="otp_change_reason"
                        name="reason"
                        class="form-control"
                        maxlength="200"
                        placeholder="e.g. Temporary mail maintenance or demo mode"
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Save OTP Policy
                </button>
            </form>

            <div>
                <div class="otp-advisory-box <?= $otpEnabled ? '' : 'is-disabled' ?>">
                    <?php if ($otpEnabled): ?>
                        <strong>Current Status: Email OTP is ON.</strong><br>
                        All Admin, HR, and Employee sign-ins (except recognized trusted devices) require a single-use 6-digit email verification code or an enrolled Authenticator App (TOTP).
                    <?php else: ?>
                        <strong>Warning: Email OTP is currently OFF.</strong><br>
                        Users without a personal Authenticator App (TOTP) can sign in with email and password alone. Re-enable Email OTP once maintenance or testing is complete.
                    <?php endif; ?>
                </div>

                <div style="border: 1px solid var(--color-border); border-radius: 8px; padding: 1rem; font-size: 0.84rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.6rem; margin-bottom: 0.6rem; border-bottom: 1px solid var(--color-border);">
                        <span style="color: var(--color-text-muted);">Email OTP Enforcement</span>
                        <?php if ($otpEnabled): ?>
                            <span class="badge badge-success">Enabled</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Disabled</span>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.6rem; margin-bottom: 0.6rem; border-bottom: 1px solid var(--color-border);">
                        <span style="color: var(--color-text-muted);">Personal TOTP Authenticator</span>
                        <span class="badge badge-primary">Still Honored If Enrolled</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 0.6rem; margin-bottom: 0.6rem; border-bottom: 1px solid var(--color-border);">
                        <span style="color: var(--color-text-muted);">Audit Logging</span>
                        <span class="badge badge-neutral">Recorded Automatically</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
                        <span style="color: var(--color-text-muted);">Last Updated</span>
                        <span style="font-weight: 600; color: var(--color-text-main); text-align: right;">
                            <?php if (!empty($otpUpdatedAt)): ?>
                                <?= e(date('M j, Y H:i', strtotime($otpUpdatedAt))) ?>
                                <?php if (!empty($otpUpdatedBy)): ?>
                                    <span style="font-weight: 400; color: var(--color-text-muted);">by <?= e($otpUpdatedBy) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                System Default (Enabled)
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card" style="margin-bottom: var(--space-6);">
    <div class="card-header">
        <h2 class="card-title" style="margin: 0; font-size: 1rem; font-weight: 600;"><span>🔐</span> Active Authentication &amp; Session Policies</h2>
        <span style="font-size: 0.8125rem; color: var(--color-text-muted);">Enforced across all web and API entrypoints via <code>Session</code> and <code>AuthMiddleware</code>.</span>
    </div>
    <div class="table-responsive">
        <table class="table" aria-label="Authentication Policies">
            <thead>
                <tr>
                    <th style="width: 280px;">Security Dimension</th>
                    <th>Configured System Policy</th>
                    <th style="width: 160px;">Enforcement Level</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Two-Factor Authentication (2FA)</strong></td>
                    <td><?= e($policy['mfa_status']) ?></td>
                    <td>
                        <?php if ($otpEnabled): ?>
                            <span class="badge badge-success">Mandatory</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Email OTP Off</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><strong>OTP Challenge Expiration</strong></td>
                    <td><?= (int)$policy['otp_expiry_seconds'] ?> seconds (5 minutes) before single-use token invalidation</td>
                    <td><span class="badge badge-primary">Hard Timeout</span></td>
                </tr>
                <tr>
                    <td><strong>OTP Verification Rate Limiting</strong></td>
                    <td>Maximum <?= (int)$policy['max_otp_attempts'] ?> failed attempts per challenge before token exhaustion and temporary IP cooldown</td>
                    <td><span class="badge badge-warning">Fail-Closed</span></td>
                </tr>
                <tr>
                    <td><strong>Session Inactivity Timeout</strong></td>
                    <td><?= (int)$policy['session_idle_timeout'] ?> seconds (30 minutes of idle duration rotates and expires session)</td>
                    <td><span class="badge badge-neutral">Auto-Expire</span></td>
                </tr>
                <tr>
                    <td><strong>Absolute Session Lifetime</strong></td>
                    <td><?= (int)$policy['session_max_lifetime'] ?> seconds (12 hours maximum authenticated lifespan)</td>
                    <td><span class="badge badge-neutral">Hard Limit</span></td>
                </tr>
                <tr>
                    <td><strong>Credential Hashing Standard</strong></td>
                    <td><?= e($policy['password_algorithm']) ?> with automatic salt generation</td>
                    <td><span class="badge badge-success">FIPS / OWASP</span></td>
                </tr>
                <tr>
                    <td><strong>Continuous Session Parity</strong></td>
                    <td><?= e($policy['session_fingerprint']) ?></td>
                    <td><span class="badge badge-primary">Strict Guard</span></td>
                </tr>
                <?php if (!empty($policy['trusted_device_policy'])): ?>
                <tr>
                    <td><strong>Smart OTP Trusted Devices</strong></td>
                    <td><?= e($policy['trusted_device_policy']) ?> (cookie <code><?= e($policy['trusted_cookie_name'] ?? 'nexora_td') ?></code>, host-only, HttpOnly)</td>
                    <td><span class="badge badge-success">Single-Use Rotation</span></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($policy['logout_behavior'])): ?>
                <tr>
                    <td><strong>Sign-Out vs. Device Trust</strong></td>
                    <td><?= e($policy['logout_behavior']) ?></td>
                    <td><span class="badge badge-neutral">Separated</span></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($policy['step_up_triggers'])): ?>
                <tr>
                    <td><strong>Risk-Based Step-Up Verification</strong></td>
                    <td><?= e($policy['step_up_triggers']) ?> (harmless IP changes alone do not force OTP)</td>
                    <td><span class="badge badge-warning">Risk Enforced</span></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
