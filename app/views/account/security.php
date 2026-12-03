<?php

/**
 * Self-Service Security & Trusted Devices Management View
 * Accessible to Employee, HR, and Admin roles via GET /account/security
 */

use App\Services\AuthRiskService;

$devices = is_array($devices ?? null) ? $devices : [];
$recentEvents = is_array($recentEvents ?? null) ? $recentEvents : [];
$securityState = is_array($securityState ?? null) ? $securityState : null;
$activeCount = (int)($activeCount ?? 0);
$maxDevices = (int)($maxDevices ?? 10);
$trustDays = (int)($trustDays ?? 30);
$employeeDays = (int)($employeeDays ?? 30);
$hrDays = (int)($hrDays ?? 7);
$role = strtolower((string)($role ?? 'employee'));
$loginAuthMethod = (string)($loginAuthMethod ?? 'email_otp');
$stepUpNotice = AuthRiskService::describeStepUpReason(is_string($stepUpReason ?? null) ? $stepUpReason : null);

$backUrl = url('/employee/profile');
$backLabel = 'Back to Profile';
if ($role === 'admin') {
    $backUrl = url('/admin/account');
    $backLabel = 'Back to Admin Account';
} elseif ($role === 'hr') {
    $backUrl = url('/hr/dashboard');
    $backLabel = 'Back to HR Dashboard';
}

$formatDate = static function (?string $value): string {
    if ($value === null || trim($value) === '') {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date('M j, Y · g:i A', $ts) : '—';
};

$roleDisplay = strtoupper($role);
?>

<div class="security-page-shell">
    <div class="page-header security-page-header">
        <div class="page-title-group">
            <div class="security-heading-row">
                <h1 class="security-page-title">Security &amp; Trusted Devices</h1>
                <span class="badge badge-primary"><?= e($roleDisplay) ?> TRUST POLICY: <?= (int)$trustDays ?> DAYS</span>
            </div>
            <p class="security-page-subtitle">
                Manage browsers remembered for Smart OTP login convenience, inspect recent sign-in activity, or recover from a lost device.
            </p>
        </div>
        <div class="page-actions security-page-actions">
            <a href="<?= e($backUrl) ?>" class="btn btn-secondary btn-sm">
                <?= icon('arrow-left', 16) ?>
                <span><?= e($backLabel) ?></span>
            </a>
        </div>
    </div>

    <?php if ($stepUpNotice !== null): ?>
        <div class="alert alert-warning security-alert-banner" role="alert">
            <span class="security-alert-icon" aria-hidden="true"><?= icon('alert-triangle', 18) ?></span>
            <div>
                <strong>Fresh Email OTP Step-Up Required on Next Sign-In</strong>
                <p><?= e($stepUpNotice) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Top Summary Posture Grid -->
    <div class="security-posture-grid">
        <article class="card security-posture-card">
            <div class="security-posture-meta">
                <span class="security-posture-label">Active Trusted Browsers</span>
                <span class="security-posture-icon" aria-hidden="true"><?= icon('shield', 18) ?></span>
            </div>
            <div class="security-posture-value">
                <strong><?= $activeCount ?></strong>
                <span class="security-posture-cap">of <?= $maxDevices ?> max</span>
            </div>
            <p class="security-posture-note">
                Fixed expiration per browser: Employee (<?= $employeeDays ?>d) &middot; HR &amp; Admin (<?= $hrDays ?>d).
            </p>
        </article>

        <article class="card security-posture-card">
            <div class="security-posture-meta">
                <span class="security-posture-label">This Browser Status</span>
                <span class="security-posture-icon" aria-hidden="true"><?= icon('check-circle', 18) ?></span>
            </div>
            <div class="security-posture-value">
                <?php if (!empty($currentDevice)): ?>
                    <span class="badge badge-success">Remembered Browser</span>
                <?php else: ?>
                    <span class="badge badge-neutral">OTP Required Next Login</span>
                <?php endif; ?>
            </div>
            <p class="security-posture-note">
                <?php if (!empty($currentDevice)): ?>
                    <?= e((string)($currentDevice['device_name'] ?? 'Web Browser')) ?> &middot; Expires <?= e($formatDate($currentDevice['expires_at'] ?? null)) ?>.
                <?php else: ?>
                    To remember this browser, check <strong>Remember this device</strong> during Email OTP verification.
                <?php endif; ?>
            </p>
        </article>

        <article class="card security-posture-card">
            <div class="security-posture-meta">
                <span class="security-posture-label">Current Login Session</span>
                <span class="security-posture-icon" aria-hidden="true"><?= icon('lock', 18) ?></span>
            </div>
            <div class="security-posture-value">
                <?php if ($loginAuthMethod === 'trusted_device'): ?>
                    <span class="badge badge-primary">Password + Trusted Device</span>
                <?php elseif ($loginAuthMethod === 'totp' || $loginAuthMethod === 'totp_recovery'): ?>
                    <span class="badge badge-success">Password + Authenticator (TOTP)</span>
                <?php elseif ($loginAuthMethod === 'password_only'): ?>
                    <span class="badge badge-warning">Password Only (Email OTP Off)</span>
                <?php else: ?>
                    <span class="badge badge-success">Password + Email OTP</span>
                <?php endif; ?>
            </div>
            <p class="security-posture-note">
                Signing out ends your PHP session (30m idle / 12h max) without revoking remembered browsers.
            </p>
        </article>
    </div>

    <!-- Trusted Devices Table Card -->
    <?php $devicesDt = $devicesDt ?? []; $eventsDt = $eventsDt ?? []; ?>
    <section class="card security-section-card" id="trusted-devices" data-server-datatable="account-trusted-devices" aria-labelledby="trustedDevicesHeading">
        <div class="card-header security-card-header">
            <div class="security-card-title-wrap">
                <h2 class="card-title" id="trustedDevicesHeading">
                    <span aria-hidden="true"><?= icon('shield', 18) ?></span>
                    <span>Remembered &amp; Recent Browsers</span>
                </h2>
                <span class="security-card-subtitle">Single-use cryptographic credentials rotate automatically on every trusted login.</span>
            </div>
            <div class="security-card-actions">
                <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    id="openRevokeAllDialogBtn"
                    data-open-revoke-all
                    <?= $activeCount === 0 ? 'disabled aria-disabled="true"' : '' ?>
                >
                    <?= icon('trash', 15) ?>
                    <span>Revoke All Trusted Devices</span>
                </button>
            </div>
        </div>

        <div class="card-body security-table-card-body">
            <?php if (empty($devices) && empty($devicesDt['search'])): ?>
                <div class="security-empty-state">
                    <div class="security-empty-icon" aria-hidden="true"><?= icon('shield', 28) ?></div>
                    <h3>No trusted browsers registered yet</h3>
                    <p>
                        On your next Email OTP verification, select <strong>Remember this device</strong> to skip repetitive OTP emails on a personal browser for up to <?= $trustDays ?> days.
                    </p>
                </div>
            <?php else: ?>
                <?php $dt = $devicesDt; $dtSearchPlaceholder = 'Search browser, OS, IP, or status...'; require __DIR__ . '/../partials/datatable_toolbar.php'; ?>
                <div class="security-table-wrap" tabindex="0" role="region" aria-labelledby="trustedDevicesHeading">
                    <table class="table security-devices-table">
                        <thead>
                            <tr>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($devicesDt, 'device_name') ?>"><?= \Core\ServerDataTable::sortHeader($devicesDt, 'device_name', 'Browser & OS') ?></th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($devicesDt, 'last_ip') ?>"><?= \Core\ServerDataTable::sortHeader($devicesDt, 'last_ip', 'Last Known IP') ?></th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($devicesDt, 'created_at') ?>"><?= \Core\ServerDataTable::sortHeader($devicesDt, 'created_at', 'Trusted On') ?></th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($devicesDt, 'last_used_at') ?>"><?= \Core\ServerDataTable::sortHeader($devicesDt, 'last_used_at', 'Last Used') ?></th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($devicesDt, 'expires_at') ?>"><?= \Core\ServerDataTable::sortHeader($devicesDt, 'expires_at', 'Expires') ?></th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($devicesDt, 'device_status') ?>"><?= \Core\ServerDataTable::sortHeader($devicesDt, 'device_status', 'Status') ?></th>
                                <th class="security-col-action">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($devices)): ?>
                                <tr><td colspan="7" class="text-center text-muted" style="padding: 1.5rem;">No matching trusted devices found.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($devices as $dev): ?>
                                <?php
                                $status = (string)($dev['device_status'] ?? 'active');
                                $isCurrent = !empty($dev['is_current_device']);
                                $deviceId = (int)($dev['id'] ?? 0);
                                $deviceLabel = (string)($dev['device_name'] ?? 'Web Browser');
                                $badgeClass = 'badge-neutral';
                                $statusText = ucfirst($status);
                                if ($status === 'active') {
                                    $badgeClass = 'badge-success';
                                    $statusText = 'Active';
                                } elseif ($status === 'revoked') {
                                    $badgeClass = 'badge-danger';
                                    $statusText = 'Revoked';
                                } elseif ($status === 'expired') {
                                    $badgeClass = 'badge-warning';
                                    $statusText = 'Expired';
                                }
                                ?>
                                <tr class="<?= $isCurrent ? 'security-row-current' : '' ?>">
                                    <td data-label="Browser &amp; OS">
                                        <div class="security-device-cell">
                                            <div class="security-device-name-row">
                                                <strong><?= e($deviceLabel) ?></strong>
                                                <?php if ($isCurrent): ?>
                                                    <span class="security-this-browser-pill">This Browser</span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="security-device-subtext">
                                                <?= e((string)($dev['browser_name'] ?? 'Browser')) ?> &middot; <?= e((string)($dev['os_name'] ?? 'OS')) ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td data-label="Last Known IP">
                                        <code class="security-ip-code"><?= e((string)($dev['last_ip'] ?: '—')) ?></code>
                                    </td>
                                    <td data-label="Trusted On"><?= e($formatDate($dev['created_at'] ?? null)) ?></td>
                                    <td data-label="Last Used"><?= e($formatDate($dev['last_used_at'] ?? null)) ?></td>
                                    <td data-label="Expires">
                                        <?= e($formatDate($dev['expires_at'] ?? null)) ?>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge <?= $badgeClass ?>"><?= e($statusText) ?></span>
                                        <?php if ($status === 'revoked' && !empty($dev['revocation_reason'])): ?>
                                            <div class="security-revoke-reason"><?= e((string)$dev['revocation_reason']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Action" class="security-col-action">
                                        <?php if ($status === 'active'): ?>
                                            <button
                                                type="button"
                                                class="btn btn-secondary btn-sm security-revoke-btn"
                                                data-revoke-device
                                                data-device-id="<?= $deviceId ?>"
                                                data-device-name="<?= e($deviceLabel) ?>"
                                                data-is-current="<?= $isCurrent ? '1' : '0' ?>"
                                                data-revoke-url="<?= e(url('/account/security/devices/' . $deviceId . '/revoke')) ?>"
                                            >
                                                Revoke
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted text-xs">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php $dt = $devicesDt; $dtLabel = 'trusted devices'; require __DIR__ . '/../partials/datatable_pagination.php'; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Lost Device Recovery & Security Architecture Explainer -->
    <div class="security-two-col-grid">
        <section class="card security-section-card" id="recovery" aria-labelledby="recoveryHeading">
            <div class="card-header">
                <h2 class="card-title" id="recoveryHeading">
                    <span aria-hidden="true"><?= icon('alert-triangle', 18) ?></span>
                    <span>Lost or Compromised Device Recovery</span>
                </h2>
            </div>
            <div class="card-body">
                <p class="security-body-copy">
                    Lost a laptop, used a shared computer by mistake, or noticed unfamiliar browser activity? Confirm your current password to immediately revoke all remembered browsers and force Email OTP verification before any replacement device can be trusted.
                </p>

                <form method="POST" action="<?= e(url('/account/security/recover')) ?>" class="security-recovery-form">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="recoveryCurrentPassword" class="form-label">Current Account Password</label>
                        <input
                            type="password"
                            id="recoveryCurrentPassword"
                            name="current_password"
                            class="form-control"
                            autocomplete="current-password"
                            required
                            placeholder="Confirm your current password to execute recovery"
                        >
                        <small class="form-hint-text">Password verification is required even if you signed in from a trusted browser.</small>
                    </div>
                    <div class="security-form-actions">
                        <button type="submit" class="btn btn-danger">
                            <?= icon('shield', 16) ?>
                            <span>Revoke All Devices &amp; Require OTP</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card security-section-card" aria-labelledby="howItWorksHeading">
            <div class="card-header">
                <h2 class="card-title" id="howItWorksHeading">
                    <span aria-hidden="true"><?= icon('info', 18) ?></span>
                    <span>How Smart OTP &amp; Trust Policies Work</span>
                </h2>
            </div>
            <div class="card-body">
                <ul class="security-policy-list">
                    <li>
                        <strong>Password Always Comes First:</strong> Trusted browser credentials never replace password authentication. Email &amp; password are always verified before device trust is checked.
                    </li>
                    <li>
                        <strong>Single-Use Rotating Tokens:</strong> Each trusted browser holds a host-only <code>HttpOnly</code> cryptographic selector and hashed secret validator that rotates on every trusted login without extending its fixed expiration date.
                    </li>
                    <li>
                        <strong>Risk-Based Step-Up Protection:</strong> Password updates, email changes, account recovery, token anomalies, or correlated HR/Admin context shifts trigger Email OTP automatically—while harmless Wi-Fi/mobile IP changes alone do not lock you out.
                    </li>
                    <li>
                        <strong>Session vs. Device Independence:</strong> Ordinary <em>Sign Out</em> ends your PHP session while preserving remembered browsers until you revoke them or they reach their fixed expiration.
                    </li>
                    <li>
                        <strong>Assurance Disclosure:</strong> Email OTP with trusted devices prevents repeated email prompts on recognized personal browsers; however, Email OTP is not phishing-resistant authentication like hardware keys or TOTP apps.
                    </li>
                </ul>
            </div>
        </section>
    </div>

    <!-- Authenticator App (TOTP RFC 6238) Management Card -->
    <?php
    $totpEnabledFlag = !empty($totpEnabled);
    $totpPendingFlag = !empty($totpHasPendingEnrollment);
    $totpPreview = is_array($totpSetupPreview ?? null) ? $totpSetupPreview : null;
    $totpRecoveryRemaining = (int)($totpRecoveryCount ?? 0);
    ?>
    <section id="authenticator" class="card security-section-card" aria-labelledby="authenticatorHeading">
        <div class="card-header security-card-header">
            <div class="security-card-title-wrap">
                <h2 class="card-title" id="authenticatorHeading">
                    <span aria-hidden="true"><?= icon('lock', 18) ?></span>
                    <span>Authenticator App (TOTP 2FA)</span>
                </h2>
                <span class="security-card-subtitle">
                    Optional RFC 6238 time-based one-time password protection using Google Authenticator, Microsoft Authenticator, or 1Password.
                </span>
            </div>
            <div class="security-card-actions">
                <?php if ($totpEnabledFlag): ?>
                    <span class="badge badge-success">Active</span>
                <?php else: ?>
                    <span class="badge badge-neutral">Not Enabled (Using Email OTP)</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php if ($totpEnabledFlag): ?>
                <p style="margin-top: 0; font-size: 0.875rem; color: var(--color-text-body);">
                    Authenticator App two-factor verification is active for your account<?php if (!empty($totpConfirmedAt)): ?> (confirmed <?= e($formatDate((string)$totpConfirmedAt)) ?>)<?php endif; ?>.
                    Remaining single-use recovery codes: <strong><?= $totpRecoveryRemaining ?></strong>.
                </p>
                <form method="POST" action="<?= url('/account/security/totp/disable') ?>" style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end; margin-top: 1rem;">
                    <?= csrf_field() ?>
                    <div class="form-group" style="margin: 0; flex: 1; min-width: 220px; max-width: 340px;">
                        <label for="disableTotpPassword" class="form-label">Confirm Current Password to Disable TOTP</label>
                        <input type="password" id="disableTotpPassword" name="current_password" class="form-control" required autocomplete="current-password" placeholder="Enter your account password">
                    </div>
                    <button type="submit" class="btn btn-danger btn-sm">Disable Authenticator App</button>
                </form>
            <?php else: ?>
                <p style="margin-top: 0; font-size: 0.875rem; color: var(--color-text-body);">
                    Your account currently verifies sign-ins with Email OTP. You can optionally enroll an authenticator app for offline 6-digit codes and single-use recovery codes.
                </p>

                <?php if ($totpPreview !== null): ?>
                    <div style="margin: 1rem 0; padding: 1rem; border: 1px solid var(--color-border); border-radius: var(--radius-md); background: var(--color-bg-subtle);">
                        <div style="font-weight: 700; font-size: 0.875rem; margin-bottom: 0.5rem;">Step 1: Add Setup Key to Your Authenticator App</div>
                        <div style="font-size: 0.8125rem; color: var(--color-text-muted); margin-bottom: 0.4rem;">Manual Secret Key (Base32):</div>
                        <code style="display: inline-block; padding: 0.4rem 0.65rem; background: var(--color-bg-surface); border: 1px solid var(--color-border); border-radius: var(--radius-sm); font-size: 0.9rem; letter-spacing: 0.08em; word-break: break-all;"><?= e((string)($totpPreview['secret'] ?? '')) ?></code>
                        <div style="font-size: 0.75rem; color: var(--color-text-muted); margin-top: 0.6rem; word-break: break-all;">
                            Provisioning URI: <code><?= e((string)($totpPreview['otpauth_uri'] ?? '')) ?></code>
                        </div>

                        <?php if (!empty($totpPreview['recovery_codes']) && is_array($totpPreview['recovery_codes'])): ?>
                            <div style="margin-top: 1rem; padding-top: 0.85rem; border-top: 1px solid var(--color-border);">
                                <div style="font-weight: 700; font-size: 0.8125rem; margin-bottom: 0.35rem;">Save Your Single-Use Recovery Codes (Shown Once)</div>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 0.4rem; margin-top: 0.4rem;">
                                    <?php foreach ($totpPreview['recovery_codes'] as $rc): ?>
                                        <code style="padding: 0.35rem 0.5rem; text-align: center; background: var(--color-bg-surface); border: 1px solid var(--color-border); border-radius: var(--radius-sm); font-weight: 600;"><?= e((string)$rc) ?></code>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; margin-top: 0.85rem;">
                    <form method="POST" action="<?= url('/account/security/totp/setup') ?>" style="margin: 0;">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-secondary btn-sm">
                            <?= ($totpPreview !== null || $totpPendingFlag) ? 'Generate New Setup Key' : 'Set Up Authenticator App' ?>
                        </button>
                    </form>

                    <?php if ($totpPreview !== null || $totpPendingFlag): ?>
                        <form method="POST" action="<?= url('/account/security/totp/enable') ?>" style="display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: flex-end; margin: 0;">
                            <?= csrf_field() ?>
                            <div class="form-group" style="margin: 0;">
                                <label for="totpConfirmCode" class="form-label" style="font-size: 0.75rem;">Step 2: Enter 6-Digit Code to Activate</label>
                                <input type="text" id="totpConfirmCode" name="totp_code" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required autocomplete="one-time-code" style="width: 150px; letter-spacing: 0.14em; font-weight: 700;">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Verify &amp; Enable TOTP</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- User-Scoped Recent Auth Telemetry -->
    <section class="card security-section-card" id="security-events" data-server-datatable="account-security-events" aria-labelledby="recentAuthHeading">
        <div class="card-header">
            <h2 class="card-title" id="recentAuthHeading">
                <span aria-hidden="true"><?= icon('activity', 18) ?></span>
                <span>Recent Sign-In &amp; Device Security Events</span>
            </h2>
            <span class="security-card-subtitle">Metadata scoped strictly to your account (no tokens or verification codes recorded).</span>
        </div>
        <div class="card-body security-table-card-body">
            <?php if (empty($recentEvents) && empty($eventsDt['search'])): ?>
                <div class="security-empty-state security-empty-compact">
                    <p>No recent authentication or trusted-device audit events recorded yet.</p>
                </div>
            <?php else: ?>
                <?php $dt = $eventsDt; $dtSearchPlaceholder = 'Search event, summary, IP, or outcome...'; require __DIR__ . '/../partials/datatable_toolbar.php'; ?>
                <div class="security-table-wrap" tabindex="0" role="region" aria-labelledby="recentAuthHeading">
                    <table class="table security-events-table">
                        <thead>
                            <tr>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($eventsDt, 'created_at') ?>"><?= \Core\ServerDataTable::sortHeader($eventsDt, 'created_at', 'Date & Time') ?></th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($eventsDt, 'action') ?>"><?= \Core\ServerDataTable::sortHeader($eventsDt, 'action', 'Event') ?></th>
                                <th>Summary</th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($eventsDt, 'ip_address') ?>"><?= \Core\ServerDataTable::sortHeader($eventsDt, 'ip_address', 'IP Address') ?></th>
                                <th aria-sort="<?= \Core\ServerDataTable::ariaSort($eventsDt, 'status') ?>"><?= \Core\ServerDataTable::sortHeader($eventsDt, 'status', 'Outcome') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentEvents)): ?>
                                <tr><td colspan="5" class="text-center text-muted" style="padding: 1.5rem;">No matching security events found.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recentEvents as $event): ?>
                                <?php
                                $outcome = strtoupper((string)($event['status'] ?? 'INFO'));
                                $outcomeBadge = 'badge-neutral';
                                if ($outcome === 'SUCCESS') {
                                    $outcomeBadge = 'badge-success';
                                } elseif ($outcome === 'WARNING') {
                                    $outcomeBadge = 'badge-warning';
                                } elseif ($outcome === 'FAILURE') {
                                    $outcomeBadge = 'badge-danger';
                                }
                                ?>
                                <tr>
                                    <td data-label="Date &amp; Time"><?= e($formatDate($event['created_at'] ?? null)) ?></td>
                                    <td data-label="Event"><code class="security-event-code"><?= e((string)($event['action'] ?? '')) ?></code></td>
                                    <td data-label="Summary"><?= e((string)($event['description'] ?? '')) ?></td>
                                    <td data-label="IP Address"><code class="security-ip-code"><?= e((string)($event['ip_address'] ?: '—')) ?></code></td>
                                    <td data-label="Outcome"><span class="badge <?= $outcomeBadge ?>"><?= e($outcome) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php $dt = $eventsDt; $dtLabel = 'security events'; require __DIR__ . '/../partials/datatable_pagination.php'; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Native Accessible Dialog: Revoke Single Trusted Device -->
<dialog id="revokeDeviceDialog" class="security-dialog" aria-labelledby="revokeDeviceDialogTitle">
    <div class="security-dialog-head">
        <h2 class="security-dialog-title" id="revokeDeviceDialogTitle">Revoke Trusted Browser</h2>
        <button type="button" class="security-dialog-close" data-close-dialog aria-label="Close revoke device dialog">
            <?= icon('x', 18) ?>
        </button>
    </div>
    <div class="security-dialog-body">
        <p id="revokeDeviceDialogMessage">
            Revoking this trusted browser requires full Email OTP verification the next time you sign in from it.
        </p>
        <p class="security-dialog-current-note" id="revokeDeviceCurrentWarning" hidden>
            <strong>Notice:</strong> You are revoking the browser you are currently using. Your active login session remains open until you sign out, and your next login here will ask for an Email OTP.
        </p>
    </div>
    <div class="security-dialog-foot">
        <button type="button" class="btn btn-secondary" data-close-dialog autofocus>Cancel</button>
        <form id="revokeDeviceDialogForm" method="POST" action="">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger">Revoke Device</button>
        </form>
    </div>
</dialog>

<!-- Native Accessible Dialog: Revoke All Trusted Devices -->
<dialog id="revokeAllDevicesDialog" class="security-dialog" aria-labelledby="revokeAllDialogTitle">
    <div class="security-dialog-head">
        <h2 class="security-dialog-title" id="revokeAllDialogTitle">Revoke All Trusted Devices</h2>
        <button type="button" class="security-dialog-close" data-close-dialog aria-label="Close revoke all devices dialog">
            <?= icon('x', 18) ?>
        </button>
    </div>
    <div class="security-dialog-body">
        <p>
            Are you sure you want to revoke all <strong><?= $activeCount ?></strong> active trusted browser(s) on your account?
        </p>
        <p>
            Every browser — including this one — will require Email OTP verification on your next sign-in.
        </p>
    </div>
    <div class="security-dialog-foot">
        <button type="button" class="btn btn-secondary" data-close-dialog autofocus>Cancel</button>
        <form method="POST" action="<?= e(url('/account/security/devices/revoke-all')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger">Revoke All Devices</button>
        </form>
    </div>
</dialog>

<script src="<?= asset('js/account_security.js') ?>" defer></script>
