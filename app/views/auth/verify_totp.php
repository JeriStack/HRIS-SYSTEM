<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Two-Factor Authenticator - NEXORA HR') ?></title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('nexora-theme');
                if (saved === 'dark' || saved === 'light') {
                    document.documentElement.setAttribute('data-theme', saved);
                }
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --bg-page: #F8FAFC;
            --bg-surface: #FFFFFF;
            --text-main: #0F172A;
            --text-muted: #64748B;
            --text-label: #334155;
            --border-color: #E2E8F0;
            --border-input: #CBD5E1;
            --primary: #2563EB;
            --primary-hover: #1D4ED8;
            --error-bg: #FEF2F2;
            --error-border: #FECACA;
            --error-text: #991B1B;
            --success-bg: #F0FDF4;
            --success-border: #BBF7D0;
            --success-text: #166534;
        }
        [data-theme="dark"] {
            --bg-page: #0B1120;
            --bg-surface: #111827;
            --text-main: #F8FAFC;
            --text-muted: #94A3B8;
            --text-label: #CBD5E1;
            --border-color: #1F2937;
            --border-input: #334155;
            --primary: #3B82F6;
            --primary-hover: #2563EB;
            --error-bg: rgba(185, 28, 28, 0.16);
            --error-border: rgba(248, 113, 113, 0.35);
            --error-text: #FCA5A5;
            --success-bg: rgba(21, 128, 61, 0.16);
            --success-border: rgba(74, 222, 128, 0.35);
            --success-text: #86EFAC;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            background: var(--bg-page);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.5rem;
        }
        .auth-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-color);
            border-radius: 1rem;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.12);
            width: 100%;
            max-width: 440px;
            padding: 2.25rem 2rem;
        }
        .brand-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3rem;
            height: 3rem;
            border-radius: 0.75rem;
            background: var(--primary);
            color: #FFFFFF;
            margin-bottom: 1.25rem;
        }
        .title {
            font-size: 1.375rem;
            font-weight: 700;
            color: var(--text-main);
            letter-spacing: -0.02em;
            margin-bottom: 0.5rem;
        }
        .subtitle {
            font-size: 0.875rem;
            color: var(--text-muted);
            line-height: 1.55;
            margin-bottom: 1.5rem;
        }
        .alert {
            padding: 0.75rem 1rem;
            border-radius: 0.625rem;
            font-size: 0.875rem;
            margin-bottom: 1.25rem;
        }
        .alert-error { background: var(--error-bg); border: 1px solid var(--error-border); color: var(--error-text); }
        .alert-success { background: var(--success-bg); border: 1px solid var(--success-border); color: var(--success-text); }
        .form-group { margin-bottom: 1.15rem; }
        .form-label { display: block; font-size: 0.875rem; font-weight: 600; color: var(--text-label); margin-bottom: 0.45rem; }
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--bg-page);
            border: 1.5px solid var(--border-input);
            border-radius: 0.625rem;
            font-size: 1.125rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            color: var(--text-main);
            letter-spacing: 0.15em;
            text-align: center;
            font-weight: 700;
        }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2); }
        .trust-row {
            display: flex;
            align-items: flex-start;
            gap: 0.55rem;
            font-size: 0.8125rem;
            color: var(--text-muted);
            margin-bottom: 1.25rem;
            cursor: pointer;
        }
        .trust-row input { margin-top: 0.18rem; }
        .btn-primary {
            width: 100%;
            padding: 0.85rem 1.25rem;
            border: none;
            border-radius: 0.625rem;
            background: var(--primary);
            color: #FFFFFF;
            font-size: 0.9375rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }
        .btn-primary:hover { background: var(--primary-hover); }
        .footer-links {
            margin-top: 1.5rem;
            padding-top: 1.15rem;
            border-top: 1px solid var(--border-color);
            text-align: center;
            font-size: 0.8125rem;
            color: var(--text-muted);
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
        }
        .footer-links a, .link-btn {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            background: none;
            border: none;
            cursor: pointer;
            font-family: inherit;
            font-size: inherit;
        }
        .footer-links a:hover, .link-btn:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <main class="auth-card" role="main">
        <div class="brand-badge" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>

        <h1 class="title">Two-Factor Authentication</h1>
        <p class="subtitle">Enter the 6-digit verification code from your authenticator app or a single-use recovery code.</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error" role="alert"><?= e((string)$error) ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success" role="status"><?= e((string)$success) ?></div>
        <?php endif; ?>

        <form action="<?= url('/verify-totp') ?>" method="POST" autocomplete="off">
            <input type="hidden" name="_csrf_token" value="<?= e((string)$csrfToken) ?>">

            <div class="form-group">
                <label for="code" class="form-label">Authenticator or Recovery Code</label>
                <input
                    type="text"
                    id="code"
                    name="code"
                    class="form-control"
                    placeholder="000000"
                    maxlength="16"
                    required
                    autofocus
                    autocomplete="one-time-code"
                >
            </div>

            <label class="trust-row">
                <input type="checkbox" id="rememberDeviceCheckbox" name="remember_device" value="1">
                <span>Remember this browser for <?= (int)($trustDays ?? 7) ?> days (personal devices only)</span>
            </label>

            <button type="submit" class="btn-primary">Verify &amp; Continue</button>
        </form>

        <div class="footer-links">
            <form action="<?= url('/verify-totp/email-fallback') ?>" method="POST" style="margin: 0;">
                <input type="hidden" name="_csrf_token" value="<?= e((string)$csrfToken) ?>">
                <span>No access to your authenticator app?</span>
                <button type="submit" class="link-btn">
                    Send code via email<?= !empty($maskedEmail) ? ' (' . e((string)$maskedEmail) . ')' : '' ?>
                </button>
            </form>
            <div>
                <a href="<?= url('/login') ?>">Cancel and return to sign in</a>
            </div>
        </div>
    </main>
</body>
</html>

