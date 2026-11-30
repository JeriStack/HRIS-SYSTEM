<?php
$backUrl = url('/login');
$backAriaLabel = 'Back to Sign In';
require __DIR__ . '/_public_support_header.php';
?>
    <main id="mainPublicSupport" class="ps-shell ps-shell--hub" tabindex="-1">
        <nav class="ps-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= url('/') ?>">Home</a>
            <span class="ps-breadcrumb-sep" aria-hidden="true">&rsaquo;</span>
            <a href="<?= url('/login') ?>">Sign In</a>
            <span class="ps-breadcrumb-sep" aria-hidden="true">&rsaquo;</span>
            <span aria-current="page">Help &amp; Support</span>
        </nav>

        <section class="ps-hero ps-hero--hub">
            <div class="ps-hero-emblem" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 18v-6a9 9 0 0 1 18 0v6" />
                    <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z" />
                    <path d="M18 21a3 3 0 0 1-3 2h-2" />
                </svg>
            </div>
            <div class="ps-hero-text">
                <h1>Login &amp; Account Assistance</h1>
                <p class="ps-hero-desc">
                    Get help with your account. Choose an option below to resolve common issues.
                </p>
            </div>
        </section>

        <?php if (!empty($error)): ?>
            <div class="alert-banner alert-error" role="alert">
                <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <path d="m15 9-6 6M9 9l6 6" />
                </svg>
                <div><?= e((string)$error) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert-banner alert-success" role="status">
                <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                    <path d="m9 11 3 3L22 4" />
                </svg>
                <div><?= e((string)$success) ?></div>
            </div>
        <?php endif; ?>

        <section class="ps-options-grid" aria-label="Authentication assistance options">
            <!-- 1. Forgot Password -->
            <article class="ps-option-card">
                <div class="ps-option-head">
                    <div class="ps-option-icon ps-option-icon--blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                    </div>
                    <div class="ps-option-meta">
                        <h2 class="ps-option-title">Forgot Password</h2>
                        <p class="ps-option-desc">
                            Reset your password and regain access to your account.
                        </p>
                    </div>
                </div>
                <a href="<?= url('/forgot-password') ?>" id="hubForgotPasswordLink" class="ps-option-action">
                    <span class="ps-action-main">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
                            <path d="M3 3v5h5" />
                            <path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16" />
                            <path d="M16 16h5v5" />
                        </svg>
                        <span>Reset Password</span>
                    </span>
                    <svg class="ps-action-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </a>
            </article>

            <!-- 2. OTP Verification Problems -->
            <article class="ps-option-card">
                <div class="ps-option-head">
                    <div class="ps-option-icon ps-option-icon--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                    </div>
                    <div class="ps-option-meta">
                        <h2 class="ps-option-title">OTP Verification Problems</h2>
                        <p class="ps-option-desc">
                            Troubleshoot OTP issues such as not receiving the code or invalid code.
                        </p>
                    </div>
                </div>
                <a href="<?= url('/auth/help/otp') ?>" id="hubOtpHelpLink" class="ps-option-action ps-option-action--outline">
                    <span class="ps-action-main">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h6v6" />
                            <path d="M10 14 21 3" />
                            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                        </svg>
                        <span>Open OTP Guide</span>
                    </span>
                    <svg class="ps-action-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </a>
            </article>

            <!-- 3. Unable to Sign In -->
            <article class="ps-option-card">
                <div class="ps-option-head">
                    <div class="ps-option-icon ps-option-icon--amber" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07" />
                        </svg>
                    </div>
                    <div class="ps-option-meta">
                        <h2 class="ps-option-title">Unable to Sign In</h2>
                        <p class="ps-option-desc">
                            Report login errors or account access problems.
                        </p>
                    </div>
                </div>
                <a href="<?= url('/auth/support/report?category=' . rawurlencode('Unable to Sign In')) ?>" id="hubUnableSignInLink" class="ps-option-action ps-option-action--outline">
                    <span class="ps-action-main">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                            <line x1="8" y1="9" x2="16" y2="9" />
                            <line x1="8" y1="13" x2="13" y2="13" />
                        </svg>
                        <span>Report Sign-In Issue</span>
                    </span>
                    <svg class="ps-action-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </a>
            </article>

            <!-- 4. Contact Support -->
            <article class="ps-option-card">
                <div class="ps-option-head">
                    <div class="ps-option-icon ps-option-icon--cerulean" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 18v-6a9 9 0 0 1 18 0v6" />
                            <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z" />
                        </svg>
                    </div>
                    <div class="ps-option-meta">
                        <h2 class="ps-option-title">Contact Support</h2>
                        <p class="ps-option-desc">
                            Send a support request for other HR-related concerns.
                        </p>
                    </div>
                </div>
                <a href="<?= url('/auth/support/report') ?>" id="hubContactSupportLink" class="ps-option-action">
                    <span class="ps-action-main">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="20" height="16" x="2" y="4" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                        <span>Contact HR Support</span>
                    </span>
                    <svg class="ps-action-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </a>
            </article>
        </section>

        <!-- Unified Bottom Strip: Track Request & Lost Access -->
        <section class="ps-hub-bottom-panel" aria-label="Request tracking and account recovery">
            <div class="ps-hub-bottom-col">
                <div class="ps-hub-bottom-head">
                    <div class="ps-hub-bottom-icon ps-hub-bottom-icon--blue" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="6" cy="19" r="3" />
                            <path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15" />
                            <circle cx="18" cy="5" r="3" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="ps-hub-bottom-title">Track an Existing Request</h2>
                        <p class="ps-hub-bottom-desc">
                            Check the status of your previously submitted support request.
                        </p>
                    </div>
                </div>

                <form method="POST" action="<?= url('/auth/support/track') ?>" class="ps-track-form" data-ps-validate novalidate>
                    <?= csrf_field() ?>
                    <label for="hubTrackToken" class="sr-only">Tracking Token or Link</label>
                    <div class="ps-track-inline-group">
                        <input
                            type="text"
                            id="hubTrackToken"
                            name="tracking_token"
                            class="ps-track-input tabular-nums"
                            required
                            autocomplete="off"
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            aria-invalid="false"
                            data-error-id="hubTrackError"
                            placeholder="Enter your tracking token">
                        <button
                            type="submit"
                            class="ps-track-submit"
                            aria-label="View Request Status"
                            title="View Request Status"
                            data-submit-lock>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8" />
                                <path d="m21 21-4.3-4.3" />
                            </svg>
                        </button>
                    </div>
                    <div id="hubTrackError" class="ps-field-error" data-empty="true"></div>
                </form>
            </div>

            <div class="ps-hub-bottom-col">
                <div class="ps-hub-bottom-head">
                    <div class="ps-hub-bottom-icon ps-hub-bottom-icon--emerald" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="16" x="2" y="4" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="ps-hub-bottom-title">Lost Email Access or Device?</h2>
                        <p class="ps-hub-bottom-desc">
                            If you can't access your registered email or device, please submit a support request for assistance.
                        </p>
                    </div>
                </div>

                <a
                    href="<?= url('/auth/support/report?category=' . rawurlencode('Account Locked or Disabled')) ?>"
                    class="ps-option-action ps-option-action--outline ps-hub-bottom-cta">
                    <span class="ps-action-main">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="20" height="16" x="2" y="4" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                        <span>Request Account Verification Guidance</span>
                    </span>
                    <svg class="ps-action-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </a>
            </div>
        </section>
    </main>
<?php require __DIR__ . '/_public_support_footer.php'; ?>
