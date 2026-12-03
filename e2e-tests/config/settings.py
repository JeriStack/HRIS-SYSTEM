"""
HRIS-SYSTEM — End-to-End Testing Configuration Settings
Manages environment variables, browser settings, target URLs, and test credentials.
"""

import os
from pathlib import Path
from dotenv import load_dotenv

# Base Directory: root of e2e-tests
E2E_ROOT = Path(__file__).resolve().parent.parent
REPO_ROOT = E2E_ROOT.parent

# Load e2e-tests/.env ONLY (never root .env, which may hold remote/cloud DB credentials).
# override=True ensures an explicit local e2e-tests/.env wins over stale shell DB_* vars
# (e2e-tests/.env is gitignored and absent in CI, so CI env vars remain authoritative).
load_dotenv(E2E_ROOT / ".env", override=True)

class Settings:
    # Target Application URL (defaults to running local Docker Nginx stack on port 8080)
    BASE_URL: str = os.getenv("HRIS_BASE_URL", "http://localhost:8080").rstrip("/")

    # Browser Engine: 'brave' (default), 'chrome', or 'remote'
    BROWSER: str = os.getenv("SELENIUM_BROWSER", "brave").lower()

    # Headless Execution: False for visible local debugging, True in CI
    HEADLESS: bool = os.getenv("SELENIUM_HEADLESS", "false").lower() in ("true", "1", "yes")

    # Remote WebDriver URL (used when BROWSER='remote')
    REMOTE_URL: str = os.getenv("SELENIUM_REMOTE_URL", "http://localhost:4444/wd/hub")

    # Explicit Brave binary override
    BRAVE_BINARY: str = os.getenv("BRAVE_BINARY", "")

    # Timeouts (in seconds)
    EXPLICIT_WAIT: int = int(os.getenv("SELENIUM_EXPLICIT_WAIT", "10"))
    PAGE_LOAD_TIMEOUT: int = int(os.getenv("SELENIUM_PAGE_LOAD_TIMEOUT", "60"))


    # Artifact Directories
    REPORTS_DIR: Path = E2E_ROOT / "reports"
    SCREENSHOTS_DIR: Path = E2E_ROOT / "screenshots"

    # Standard Seed Test Accounts
    HR_EMAIL: str = os.getenv("TEST_HR_EMAIL", "marcus.tan@company.local")
    HR_PASSWORD: str = os.getenv("TEST_HR_PASSWORD", "Admin@123")
    HR_NAME: str = "Marcus Tan"

    EMP_EMAIL: str = os.getenv("TEST_EMP_EMAIL", "david.cruz@company.local")
    EMP_PASSWORD: str = os.getenv("TEST_EMP_PASSWORD", "Employee@123")
    EMP_NAME: str = "David Cruz"

    # Database Configuration
    # Defaults target the isolated E2E/test database so a bare `pytest` run never touches
    # the development data set. CI exports DB_* explicitly (see .github/workflows/e2e-tests.yml);
    # local Docker users can override DB_PORT (e.g. 3307 for a host-published MySQL) via env.
    DB_HOST: str = os.getenv("DB_HOST", "127.0.0.1")
    DB_PORT: int = int(os.getenv("DB_PORT", "3306"))
    DB_NAME: str = os.getenv("DB_DATABASE", "hris_test")
    DB_USER: str = os.getenv("DB_USERNAME", "hris_test_user")
    DB_PASSWORD: str = os.getenv("DB_PASSWORD", "test_password")

    # Mailpit REST API (optional for live OTP reading)

    MAILPIT_API_URL: str = os.getenv("MAILPIT_API_URL", "http://localhost:8025/api/v1").rstrip("/")


settings = Settings()
