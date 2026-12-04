<?php
/**
 * Unified Authentication Login View
 * Route: GET /login
 *
 * Single sign-in entrypoint for all authorized roles (Admin, HR, Employee).
 * Role detection and dashboard redirection are performed exclusively by the
 * backend from authoritative MySQL records after credential verification.
 */
$authCssFile = __DIR__ . '/../../../public/assets/css/auth.css';
$authCssVer = file_exists($authCssFile) ? (string)filemtime($authCssFile) : '4.0';
$authJsFile = __DIR__ . '/../../../public/assets/js/auth.js';
$authJsVer = file_exists($authJsFile) ? (string)filemtime($authJsFile) : '4.0';
$isOtpEnabled = !isset($otpEnabled) || (bool)$otpEnabled;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <title><?= e($pageTitle ?? 'Sign In - NEXORA HR') ?></title>
    <link rel="icon" type="image/png" href="<?= asset('img/nexora-logo-icon.png') ?>">
    <script>
        (function() {
            var resolved = 'light';
            try {
                if (localStorage.getItem('nexora_theme') === 'dark') {
                    resolved = 'dark';
                }
            } catch (err) {}
            document.documentElement.setAttribute('data-theme', resolved);
            var meta = document.querySelector('meta[name="color-scheme"]');
            if (meta) {
                meta.setAttribute('content', resolved);
            }
        })();
    </script>
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>?v=<?= e($authCssVer) ?>">
</head>

<body class="auth-landing-page">
    <a href="#mainAuthContent" class="skip-link">Skip to sign-in form</a>

    <!-- Minimal Floating Theme Utility Control -->
    <header class="auth-header auth-header-floating">
        <div class="auth-header-inner auth-header-inner-floating">
            <button type="button" id="themeToggleBtn" class="theme-toggle-btn" aria-label="Switch to dark mode" title="Switch to dark mode">
                <svg class="sun-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
                </svg>
                <svg class="moon-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
                </svg>
            </button>
        </div>
    </header>

    <!-- Main Unified Pop-Up Login View -->
    <main id="mainAuthContent" class="auth-main auth-main-unified" tabindex="-1">
        <section class="unified-login-card" aria-labelledby="loginHeading">
            <div class="unified-popup-bar">
                <a href="<?= url('/') ?>" class="unified-popup-brand" aria-label="NEXORA HR Home">
                    <img src="<?= asset('img/nexora-logo-icon.png') ?>" alt="" width="24" height="24" decoding="async">
                    <span class="unified-popup-wordmark">
                        <span class="auth-brand-nexora">NEXORA</span>
                        <span class="auth-brand-hr">HR</span>
                    </span>
                </a>
                <a href="<?= url('/') ?>" class="popup-close-btn" aria-label="Close sign in and return to home" title="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12" />
                    </svg>
                </a>
            </div>

            <div class="unified-login-header">
                <h1 id="loginHeading" class="unified-login-title">Welcome Back 1234</h1>
                <p class="unified-login-subtitle">Sign in to your account to access your workspace.</p>
            </div>

            <!-- Feedback & Validation Notices -->
            <?php if (!empty($timeout)): ?>
                <div class="alert-banner alert-warning" role="alert">
                    <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                        <path d="M12 9v4M12 17h.01" />
                    </svg>
                    <div><?= e($timeout) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert-banner alert-success" role="alert">
                    <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <path d="m9 11 3 3L22 4" />
                    </svg>
                    <div><?= e($success) ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert-banner alert-error" role="alert">
                    <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="10" />
                        <path d="m15 9-6 6M9 9l6 6" />
                    </svg>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <div id="clientValidationAlert" class="alert-banner alert-error" role="alert" hidden>
                <svg class="alert-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <path d="m15 9-6 6M9 9l6 6" />
                </svg>
                <div id="clientValidationMessage"></div>
            </div>

            <!-- Single Unified Authentication Form -->
            <form method="POST" action="<?= url('/login') ?>" id="loginForm" autocomplete="on" novalidate>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="loginEmail" class="form-label">Email Address</label>
                    <div class="input-wrapper">
                        <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="20" height="16" x="2" y="4" rx="2" />
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                        </svg>
                        <input type="email"
                            id="loginEmail"
                            name="email"
                            class="form-input"
                            placeholder="name@company.com"
                            value="<?= e($oldEmail ?? '') ?>"
                            required
                            autofocus
                            autocomplete="email"
                            aria-describedby="loginEmailError">
                    </div>
                    <p id="loginEmailError" class="field-error-text" role="alert" hidden></p>
                </div>

                <div class="form-group">
                    <label for="loginPassword" class="form-label">Password</label>
                    <div class="input-wrapper">
                        <svg class="input-leading-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        <input type="password"
                            id="loginPassword"
                            name="password"
                            class="form-input input-password"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                            aria-describedby="loginPasswordError">
                        <button type="button"
                            id="togglePasswordBtn"
                            class="password-toggle-btn"
                            data-visible="false"
                            aria-pressed="false"
                            aria-label="Show password"
                            title="Show password">
                            <svg class="icon-eye-show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <svg class="icon-eye-hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68" />
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                                <line x1="2" x2="22" y1="2" y2="22" />
                            </svg>
                        </button>
                    </div>
                    <p id="loginPasswordError" class="field-error-text" role="alert" hidden></p>
                </div>

                <div class="remember-me-row">
                    <label for="loginRememberMe" class="remember-me-label">
                        <input
                            type="checkbox"
                            id="loginRememberMe"
                            name="remember_me"
                            value="1"
                            class="remember-me-checkbox"
                            <?= !empty($oldRememberMe) ? 'checked' : '' ?>>
                        <span>Remember me</span>
                    </label>
                    <a class="form-inline-help-link" href="<?= e(url('/forgot-password')) ?>">Forgot Password?</a>
                </div>

                <button type="submit" id="loginSubmitBtn" class="btn-submit">
                    <svg class="btn-spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-6.219-8.56" />
                    </svg>
                    <span id="loginSubmitBtnText">Sign In</span>
                </button>
            </form>

            <div class="unified-login-footer">
                <span class="modal-otp-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                    <span><?= $isOtpEnabled ? '2FA Email OTP Enabled' : 'Password Sign-In (OTP Off)' ?></span>
                </span>
                <span class="unified-footer-sep" aria-hidden="true">&middot;</span>
                <a class="unified-help-link" href="<?= e(url('/auth/help')) ?>">Help &amp; Support</a>
            </div>
        </section>

        <!-- Compact Security & Recovery Footer -->
        <footer class="auth-security-footer auth-security-footer-compact">
            <nav class="auth-help-links" aria-label="Sign-in help">
                <a class="auth-help-link" href="<?= e(url('/auth/help/otp')) ?>">OTP Help</a>
                <span class="auth-help-sep" aria-hidden="true">&bull;</span>
                <a class="auth-help-link" href="<?= e(url('/auth/support/track')) ?>">Track Request</a>
            </nav>
            <p class="unified-brand-note">NEXORA HR &middot; People. Processes. Progress.</p>
        </footer>
    </main>

    <script src="<?= asset('js/auth.js') ?>?v=<?= e($authJsVer) ?>" defer></script>
</body>

</html>
