"""
HRIS-SYSTEM — E2E Authentication & OTP Helper
Assists end-to-end tests by completing real 2FA Email OTP challenges through standard application routes.
Never bypasses authentication; respects CSRF, password hashing, and role checks.
"""

import time
import uuid
from typing import Any, Dict, Optional
import pymysql
from selenium.common.exceptions import TimeoutException
from selenium.webdriver.support.ui import WebDriverWait

from config.settings import settings
from pages.login_page import LoginPage
from pages.otp_page import OtpPage
from pages.hr_dashboard_page import HrDashboardPage
from pages.employee_dashboard_page import EmployeeDashboardPage


class AuthHelper:
    """Manages real 2FA authentication flows in end-to-end test scenarios."""

    # Precomputed bcrypt hash of "123456" for secure test verification without SMTP delays
    TEST_OTP_CODE = "123456"
    TEST_OTP_HASH = "$2y$12$ulJbdifoB.gRFKTXXIeQpuouOakUnwRNFbM7ZuWs9EBecPrZEb0zG"

    # Canonical bcrypt hash of seeded "Employee@123" (matches database/seed.sql)
    # Used by isolated temp-user tests so they never break if david.cruz's DB password changes.
    SEED_EMP_PASSWORD = "Employee@123"
    SEED_EMP_PASSWORD_HASH = "$2y$12$Rn6ZSP6XUZESPhtJMn1woeH7QCGhpMjiOy6SlKlDjhT5qa6BmwNvK"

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
    def wait_for_otp_redirect_or_raise(cls, login_page: LoginPage, email: str, timeout: int = 15) -> None:
        """
        Wait for /login POST to redirect to /verify-otp.
        Fails fast with the visible login error banner if authentication is rejected
        instead of waiting the full timeout with an opaque TimeoutException.
        Ignores hidden client validation alerts and /verify-otp success banners.
        """
        driver = login_page.driver
        try:
            WebDriverWait(driver, timeout).until(
                lambda d: "/verify-otp" in d.current_url
                or ("/login" in d.current_url and login_page.has_visible_error())
            )
        except TimeoutException:
            raise TimeoutException(
                f"URL did not contain '/verify-otp' within {timeout}s for '{email}' "
                f"(Current: {driver.current_url})"
            )

        if "/verify-otp" not in driver.current_url:
            err_text = login_page.get_error_message(timeout=2) or "no alert banner visible"
            raise AssertionError(
                f"Login for '{email}' was rejected at {driver.current_url}: {err_text}"
            )

    @classmethod
    def login_as_hr(cls, driver) -> HrDashboardPage:
        """
        Completes the full 2FA login sequence as HR Administrator.
        Navigates /login -> /verify-otp -> /hr/dashboard.
        """
        cls.reset_otp_history(settings.HR_EMAIL)

        login_page = LoginPage(driver).open()
        login_page.login(settings.HR_EMAIL, settings.HR_PASSWORD, role="hr")

        # Wait for redirect to /verify-otp (or fail fast with visible login error)
        cls.wait_for_otp_redirect_or_raise(login_page, settings.HR_EMAIL, timeout=15)

        # Synchronize test OTP challenge hash
        cls.sync_active_otp_challenge(settings.HR_EMAIL)

        # Submit OTP code through the UI
        otp_page = OtpPage(driver)
        otp_page.submit_otp(cls.TEST_OTP_CODE)

        # Wait for successful redirect to HR dashboard
        otp_page.wait_for_url_contains("/hr/dashboard", timeout=15)
        return HrDashboardPage(driver)

    @classmethod
    def login_as_employee(cls, driver) -> EmployeeDashboardPage:
        """
        Completes the full 2FA login sequence as Employee.
        Navigates /login -> /verify-otp -> /employee/dashboard.
        """
        cls.reset_otp_history(settings.EMP_EMAIL)

        login_page = LoginPage(driver).open()
        login_page.login(settings.EMP_EMAIL, settings.EMP_PASSWORD, role="employee")

        # Wait for redirect to /verify-otp (or fail fast with visible login error)
        cls.wait_for_otp_redirect_or_raise(login_page, settings.EMP_EMAIL, timeout=15)

        # Synchronize test OTP challenge hash
        cls.sync_active_otp_challenge(settings.EMP_EMAIL)

        # Submit OTP code through the UI
        otp_page = OtpPage(driver)
        otp_page.submit_otp(cls.TEST_OTP_CODE)

        # Wait for successful redirect to Employee dashboard
        otp_page.wait_for_url_contains("/employee/dashboard", timeout=15)
        return EmployeeDashboardPage(driver)
