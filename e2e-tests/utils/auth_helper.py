"""
HRIS-SYSTEM — E2E Authentication & OTP Helper
Assists end-to-end tests by completing real 2FA Email OTP challenges through standard application routes.
Never bypasses authentication; respects CSRF, password hashing, and role checks.
"""

import hashlib
import os
import tempfile
import time
import uuid
from contextlib import contextmanager
from typing import Any, Dict, Iterator, Optional
import pymysql
from selenium.common.exceptions import TimeoutException
from selenium.webdriver.support.ui import WebDriverWait

try:
    import fcntl
except ImportError:  # Windows local runs
    fcntl = None  # type: ignore[assignment]

from config.settings import settings
from pages.login_page import LoginPage
from pages.otp_page import OtpPage
from pages.hr_dashboard_page import HrDashboardPage
from pages.employee_dashboard_page import EmployeeDashboardPage


class AuthHelper:
    """Manages real 2FA authentication flows in end-to-end test scenarios."""

    # Per-worker authenticated PHPSESSID cookie cache keyed by role ('hr' / 'employee').
    # Avoids repeating identical 2FA logins across read/workflow tests while keeping
    # real PHP sessions, CSRF tokens, RBAC, and automatic re-login on sign-out.
    _SESSION_COOKIES: Dict[str, Dict[str, Any]] = {}

    # Precomputed bcrypt hash of "123456" for secure test verification without SMTP delays
    TEST_OTP_CODE = "123456"
    TEST_OTP_HASH = "$2y$12$ulJbdifoB.gRFKTXXIeQpuouOakUnwRNFbM7ZuWs9EBecPrZEb0zG"

    # Canonical bcrypt hash of seeded "Employee@123" (matches database/seed.sql)
    # Used by isolated temp-user tests so they never break if david.cruz's DB password changes.
    SEED_EMP_PASSWORD = "Employee@123"
    SEED_EMP_PASSWORD_HASH = "$2y$12$Rn6ZSP6XUZESPhtJMn1woeH7QCGhpMjiOy6SlKlDjhT5qa6BmwNvK"

    @classmethod
    @contextmanager
    def _account_otp_lock(cls, user_email: str) -> Iterator[None]:
        """Serialize OTP challenge reset/sync across parallel xdist workers for the same account."""
        if fcntl is None:
            yield
            return
        digest = hashlib.sha256(user_email.lower().encode("utf-8")).hexdigest()[:16]
        lock_path = os.path.join(tempfile.gettempdir(), f"nexora_e2e_otp_{digest}.lock")
        lock_file = open(lock_path, "w")
        try:
            fcntl.flock(lock_file.fileno(), fcntl.LOCK_EX)
            yield
        finally:
            try:
                fcntl.flock(lock_file.fileno(), fcntl.LOCK_UN)
            finally:
                lock_file.close()

    @classmethod
    def invalidate_cached_session(cls, role: Optional[str] = None) -> None:
        """Clear cached PHPSESSID cookie for one role (or all roles)."""
        if role is None:
            cls._SESSION_COOKIES.clear()
        else:
            cls._SESSION_COOKIES.pop(role.lower(), None)

    @classmethod
    def _cache_current_session_cookie(cls, driver, role: str) -> None:
        cookie = driver.get_cookie("PHPSESSID")
        if cookie and cookie.get("value"):
            cls._SESSION_COOKIES[role.lower()] = {
                "name": cookie["name"],
                "value": cookie["value"],
                "path": cookie.get("path") or "/",
                "httpOnly": bool(cookie.get("httpOnly", True)),
                "sameSite": cookie.get("sameSite") or "Lax",
            }

    @classmethod
    def _try_restore_cached_session(cls, driver, role: str, dashboard_path: str) -> bool:
        """Restore a cached PHPSESSID cookie on the app origin and verify it lands on the dashboard."""
        cached = cls._SESSION_COOKIES.get(role.lower())
        if not cached:
            return False

        try:
            # Lightweight same-origin hit so WebDriver accepts add_cookie without rendering HTML
            driver.get(f"{settings.BASE_URL}/health")
            driver.delete_all_cookies()
            driver.add_cookie(cached)
            driver.get(f"{settings.BASE_URL}{dashboard_path}")
            WebDriverWait(driver, 8, poll_frequency=0.1).until(
                lambda d: dashboard_path in d.current_url or "/login" in d.current_url
            )
            if dashboard_path in driver.current_url:
                return True
        except Exception:
            pass

        cls.invalidate_cached_session(role)
        return False

    @classmethod
    def get_db_connection(cls):
        """Creates a direct MySQL connection for test challenge preparation."""
        return pymysql.connect(
            host=settings.DB_HOST,
            port=settings.DB_PORT,
            user=settings.DB_USER,
            password=settings.DB_PASSWORD,
            database=settings.DB_NAME,
            charset="utf8mb4",
            autocommit=True
        )

    @classmethod
    def _is_test_database(cls) -> bool:
        """Destructive test preparation is only permitted against an isolated test database."""
        return "test" in settings.DB_NAME.lower()

    @classmethod
    def _is_local_dev_seeded_account(cls, user_email: str) -> bool:
        """
        Allow clearing ephemeral email_otps rows for the seeded local test accounts when
        running E2E against a strictly local Docker dev stack (localhost/127.0.0.1),
        matching sync_active_otp_challenge() without ever touching remote/production DBs
        or non-test user accounts.
        """
        local_db = settings.DB_HOST.lower() in ("127.0.0.1", "localhost")
        local_app = settings.BASE_URL.startswith(("http://localhost", "http://127.0.0.1"))
        seeded_test_user = user_email.lower() in (
            settings.HR_EMAIL.lower(),
            settings.EMP_EMAIL.lower(),
        )
        return local_db and local_app and seeded_test_user

    @classmethod
    def reset_otp_history(cls, user_email: str) -> None:
        """
        Clears the user's prior OTP challenges before a fresh login.

        The application caps OTP issuance at EmailOtp::MAX_ISSUANCES_PER_WINDOW (5 codes per
        user per 15 minutes) and sums failed guesses for lockout over the same window. Each
        authenticated fixture performs a real login, so a suite with more than five logins for
        one account inside 15 minutes is refused at /login. Clearing the history per test keeps
        every test independent while leaving the production limits untouched.

        Permitted on isolated test databases, or for the seeded HR/Employee test accounts
        against a strictly local (127.0.0.1/localhost) development stack.
        """
        if not cls._is_test_database() and not cls._is_local_dev_seeded_account(user_email):
            print(
                f"[AuthHelper] Skipping OTP history reset: database '{settings.DB_NAME}' "
                "is not a test database."
            )
            return

        conn = cls.get_db_connection()
        try:
            with conn.cursor() as cursor:
                cursor.execute(
                    """
                    DELETE email_otps FROM email_otps
                    INNER JOIN users ON users.id = email_otps.user_id
                    WHERE users.email = %s
                    """,
                    (user_email,)
                )
        finally:
            conn.close()

    @classmethod
    def sync_active_otp_challenge(cls, user_email: str) -> None:
        """
        Updates the newly created challenge row with the deterministic test hash.
        This allows tests to complete the real 2FA verification screen without waiting for external email delivery.
        """
        conn = cls.get_db_connection()
        try:
            with conn.cursor() as cursor:
                # Find user ID
                cursor.execute("SELECT id FROM users WHERE email = %s", (user_email,))
                row = cursor.fetchone()
                if not row:
                    raise ValueError(f"User with email '{user_email}' not found in database")
                user_id = row[0]

                # Overwrite the active challenge with the deterministic test hash and push
                # expiry far into the future on the database clock. The application rebases
                # expires_at onto whatever clock NOW() reports, which is compared by verifyOtp()
                # on the PHP clock; a 12-hour margin keeps the challenge valid even if the PHP
                # and MySQL timezones are slightly misaligned in the CI environment.
                cursor.execute(
                    """
                    UPDATE email_otps
                    SET otp_hash = %s, attempts = 0,
                        expires_at = DATE_ADD(NOW(), INTERVAL 12 HOUR)
                    WHERE user_id = %s AND consumed_at IS NULL
                    ORDER BY id DESC LIMIT 1
                    """,
                    (cls.TEST_OTP_HASH, user_id)
                )
                if cursor.rowcount == 0:
                    raise RuntimeError(
                        f"No active OTP challenge found for user_id={user_id}. "
                        "Expected the /login POST to have created a pending challenge "
                        "before /verify-otp was reached."
                    )
        finally:
            conn.close()

    @classmethod
    def create_temp_employee_user(cls, prefix: str = "e2e.emp") -> Dict[str, Any]:
        """
        Create an isolated temporary active Employee account for E2E auth tests.
        Uses a self-contained bcrypt hash matching SEED_EMP_PASSWORD ('Employee@123')
        so temp-user tests remain independent of mutations to seeded user rows.
        """
        suffix = uuid.uuid4().hex[:8]
        email = f"{prefix}.{suffix}@company.test"
        username = f"{prefix.replace('.', '_')}_{suffix}"
        conn = cls.get_db_connection()
        try:
            with conn.cursor() as cursor:
                cursor.execute(
                    """
                    INSERT INTO users (username, email, password, role, status, created_at)
                    VALUES (%s, %s, %s, 'employee', 'Active', NOW())
                    """,
                    (username, email, cls.SEED_EMP_PASSWORD_HASH),
                )
                user_id = cursor.lastrowid
            conn.commit()
            return {
                "id": int(user_id),
                "email": email,
                "username": username,
                "password": cls.SEED_EMP_PASSWORD,
            }
        finally:
            conn.close()

    @classmethod
    def is_email_otp_enabled(cls) -> bool:
        """Return whether global Email OTP is enabled in system_settings (defaults to True)."""
        conn = None
        try:
            conn = cls.get_db_connection()
            with conn.cursor() as cursor:
                cursor.execute(
                    "SELECT setting_value FROM system_settings WHERE setting_key = 'auth_otp_enabled' LIMIT 1"
                )
                row = cursor.fetchone()
                if row is None:
                    return True
                val = str(row[0] if isinstance(row, tuple) else row.get("setting_value", "1")).strip().lower()
                return val not in ("0", "false", "off", "no")
        except Exception:
            return True
        finally:
            if conn is not None:
                try:
                    conn.close()
                except Exception:
                    pass

    @classmethod
    def wait_for_otp_redirect_or_raise(
        cls,
        login_page: LoginPage,
        email: str,
        timeout: int = 15,
        allowed_dashboard_path: Optional[str] = None,
    ) -> bool:
        """
        Wait for /login POST to redirect to /verify-otp (or directly to allowed_dashboard_path
        when global Email OTP is disabled).
        Returns True if /verify-otp was reached, False if redirected directly to dashboard.
        Fails fast with the visible login error banner if authentication is rejected.
        """
        driver = login_page.driver
        try:
            WebDriverWait(driver, timeout, poll_frequency=0.1).until(
                lambda d: "/verify-otp" in d.current_url
                or (bool(allowed_dashboard_path) and allowed_dashboard_path in d.current_url)
                or ("/login" in d.current_url and login_page.has_visible_error())
            )
        except TimeoutException:
            target_desc = (
                f"'/verify-otp' or '{allowed_dashboard_path}'"
                if allowed_dashboard_path
                else "'/verify-otp'"
            )
            raise TimeoutException(
                f"URL did not contain {target_desc} within {timeout}s for '{email}' "
                f"(Current: {driver.current_url})"
            )

        if "/verify-otp" in driver.current_url:
            return True

        if allowed_dashboard_path and allowed_dashboard_path in driver.current_url:
            return False

        err_text = login_page.get_error_message(timeout=2) or "no alert banner visible"
        raise AssertionError(
            f"Login for '{email}' was rejected at {driver.current_url}: {err_text}"
        )

    @classmethod
    def login_as_hr(cls, driver) -> HrDashboardPage:
        """
        Completes real login as HR Administrator (with 2FA Email OTP when enabled,
        or direct dashboard redirect when Email OTP is disabled by system policy).
        """
        with cls._account_otp_lock(settings.HR_EMAIL):
            cls.reset_otp_history(settings.HR_EMAIL)

            login_page = LoginPage(driver).open()
            login_page.login(settings.HR_EMAIL, settings.HR_PASSWORD, role="hr")

            needs_otp = cls.wait_for_otp_redirect_or_raise(
                login_page,
                settings.HR_EMAIL,
                timeout=15,
                allowed_dashboard_path="/hr/dashboard",
            )

            if needs_otp:
                cls.sync_active_otp_challenge(settings.HR_EMAIL)
                otp_page = OtpPage(driver)
                otp_page.submit_otp(cls.TEST_OTP_CODE)
                otp_page.wait_for_url_contains("/hr/dashboard", timeout=15)

        cls._cache_current_session_cookie(driver, "hr")
        return HrDashboardPage(driver)

    @classmethod
    def ensure_logged_in_as_hr(cls, driver) -> HrDashboardPage:
        """Reuse a verified HR session cookie if active; otherwise run full login."""
        if cls._try_restore_cached_session(driver, "hr", "/hr/dashboard"):
            return HrDashboardPage(driver)
        return cls.login_as_hr(driver)

    @classmethod
    def login_as_employee(cls, driver) -> EmployeeDashboardPage:
        """
        Completes real login as Employee (with 2FA Email OTP when enabled,
        or direct dashboard redirect when Email OTP is disabled by system policy).
        """
        with cls._account_otp_lock(settings.EMP_EMAIL):
            cls.reset_otp_history(settings.EMP_EMAIL)

            login_page = LoginPage(driver).open()
            login_page.login(settings.EMP_EMAIL, settings.EMP_PASSWORD, role="employee")

            needs_otp = cls.wait_for_otp_redirect_or_raise(
                login_page,
                settings.EMP_EMAIL,
                timeout=15,
                allowed_dashboard_path="/employee/dashboard",
            )

            if needs_otp:
                cls.sync_active_otp_challenge(settings.EMP_EMAIL)
                otp_page = OtpPage(driver)
                otp_page.submit_otp(cls.TEST_OTP_CODE)
                otp_page.wait_for_url_contains("/employee/dashboard", timeout=15)

        cls._cache_current_session_cookie(driver, "employee")
        return EmployeeDashboardPage(driver)

    @classmethod
    def ensure_logged_in_as_employee(cls, driver) -> EmployeeDashboardPage:
        """Reuse a verified Employee session cookie if active; otherwise run full 2FA login."""
        if cls._try_restore_cached_session(driver, "employee", "/employee/dashboard"):
            return EmployeeDashboardPage(driver)
        return cls.login_as_employee(driver)
