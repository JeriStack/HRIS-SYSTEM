"""
HRIS-SYSTEM — pytest Configuration & Shared Fixtures
Manages WebDriver lifecycle, temporary profile cleanup, screenshot capture on failure,
and test credentials injection.
"""

import base64
import os
import shutil
import sys
from datetime import datetime
from pathlib import Path
from typing import Generator, Dict, Any, Optional

import pytest
from selenium import webdriver
from selenium.common.exceptions import WebDriverException

# Ensure e2e-tests root is on python path for clean relative imports
E2E_ROOT = Path(__file__).resolve().parent
if str(E2E_ROOT) not in sys.path:
    sys.path.insert(0, str(E2E_ROOT))

from config.settings import settings
from config.browser_factory import BrowserFactory


def pytest_addoption(parser: pytest.Parser) -> None:
    """CLI options for flexible test execution."""
    parser.addoption(
        "--browser",
        action="store",
        default=settings.BROWSER,
        help="Target browser: brave (default), chrome, or remote",
    )
    parser.addoption(
        "--headless",
        action="store_true",
        default=settings.HEADLESS,
        help="Run browser in headless mode",
    )
    parser.addoption(
        "--app-url",
        action="store",
        default=settings.BASE_URL,
        help="Base application URL (default: http://localhost:8080)",
    )
    parser.addoption(
        "--fresh-browser",
        action="store_true",
        default=False,
        help="Start a cold browser process per test instead of reusing a clean warm browser",
    )


def pytest_configure(config: pytest.Config) -> None:
    """Sync CLI --app-url into settings.BASE_URL and anchor HTML report path under e2e-tests/reports/."""
    app_url = config.getoption("--app-url", default=None)
    if app_url:
        settings.BASE_URL = str(app_url).rstrip("/")

    if hasattr(config.option, "htmlpath") and not config.option.htmlpath:
        settings.REPORTS_DIR.mkdir(parents=True, exist_ok=True)
        config.option.htmlpath = str(settings.REPORTS_DIR / "report.html")


@pytest.fixture(scope="session", autouse=True)
def setup_directories() -> None:
    """Ensure artifacts directories exist."""
    settings.REPORTS_DIR.mkdir(parents=True, exist_ok=True)
    settings.SCREENSHOTS_DIR.mkdir(parents=True, exist_ok=True)


def _is_driver_alive(driver_instance: webdriver.Remote) -> bool:
    """Fast liveness probe so a crashed browser is transparently replaced."""
    try:
        _ = driver_instance.window_handles
        return True
    except WebDriverException:
        return False


def _reset_browser_state(driver_instance: webdriver.Remote) -> None:
    """
    Guarantee strict per-test browser isolation on a reused warm WebDriver:
    - Closes extra tabs
    - Clears all cookies and origin storage (localStorage/sessionStorage/cache)
    - Clears any mobile device-emulation override and restores 1920x1080 viewport
    """
    handles = driver_instance.window_handles
    if len(handles) > 1:
        primary = handles[0]
        for extra in handles[1:]:
            try:
                driver_instance.switch_to.window(extra)
                driver_instance.close()
            except Exception:
                pass
        driver_instance.switch_to.window(primary)

    if hasattr(driver_instance, "execute_cdp_cmd"):
        try:
            driver_instance.execute_cdp_cmd("Network.clearBrowserCookies", {})
        except Exception:
            try:
                driver_instance.delete_all_cookies()
            except Exception:
                pass
        try:
            driver_instance.execute_cdp_cmd(
                "Storage.clearDataForOrigin",
                {
                    "origin": settings.BASE_URL,
                    "storageTypes": "cookies,local_storage,session_storage,cache_storage",
                },
            )
        except Exception:
            pass
        try:
            driver_instance.execute_cdp_cmd("Emulation.clearDeviceMetricsOverride", {})
        except Exception:
            pass
    else:
        try:
            driver_instance.delete_all_cookies()
        except Exception:
            pass

    try:
        driver_instance.set_window_size(1920, 1080)
    except Exception:
        pass

    try:
        driver_instance.get("about:blank")
    except Exception:
        pass


@pytest.fixture(scope="session")
def _shared_browser_pool(request: pytest.FixtureRequest) -> Generator[Dict[str, Any], None, None]:
    """
    Holds one warm browser instance per pytest worker across the session,
    eliminating ~40+ redundant Chrome cold-starts and profile cleanups.
    """
    pool: Dict[str, Any] = {"driver": None, "profile": None}
    yield pool

    driver_instance: Optional[webdriver.Remote] = pool.get("driver")
    temp_profile: Optional[str] = pool.get("profile")

    if driver_instance is not None:
        try:
            driver_instance.quit()
        except Exception as e:
            print(f"[conftest] Warning closing shared driver: {e}", file=sys.stderr)

    if temp_profile and os.path.exists(temp_profile):
        try:
            shutil.rmtree(temp_profile, ignore_errors=True)
        except Exception as e:
            print(f"[conftest] Warning removing temp profile: {e}", file=sys.stderr)


@pytest.fixture(scope="function")
def driver(
    request: pytest.FixtureRequest,
    _shared_browser_pool: Dict[str, Any],
) -> Generator[webdriver.Remote, None, None]:
    """
    Provides an isolated browser state for each test.
    Reuses the worker's warm Chrome instance by default (with full cookie/storage/viewport
    reset between tests); pass --fresh-browser to force a cold Chrome process per test.
    """
    browser_choice = request.config.getoption("--browser") or settings.BROWSER
    headless_choice = request.config.getoption("--headless")
    fresh_browser = bool(request.config.getoption("--fresh-browser", default=False))

    if fresh_browser:
        driver_instance, temp_profile = BrowserFactory.create_driver(
            browser=browser_choice,
            headless=headless_choice,
        )
        request.node.driver = driver_instance
        try:
            yield driver_instance
        finally:
            try:
                driver_instance.quit()
            except Exception as e:
                print(f"[conftest] Warning closing driver: {e}", file=sys.stderr)
            if temp_profile and os.path.exists(temp_profile):
                shutil.rmtree(temp_profile, ignore_errors=True)
        return

    driver_instance = _shared_browser_pool.get("driver")
    if driver_instance is None or not _is_driver_alive(driver_instance):
        old_profile = _shared_browser_pool.get("profile")
        if driver_instance is not None:
            try:
                driver_instance.quit()
            except Exception:
                pass
        if old_profile and os.path.exists(old_profile):
            shutil.rmtree(old_profile, ignore_errors=True)

        driver_instance, temp_profile = BrowserFactory.create_driver(
            browser=browser_choice,
            headless=headless_choice,
        )
        _shared_browser_pool["driver"] = driver_instance
        _shared_browser_pool["profile"] = temp_profile
    else:
        _reset_browser_state(driver_instance)

    # Attach driver to request node for screenshot hook access
    request.node.driver = driver_instance

    yield driver_instance

    # Reset cleanly after test (after failure screenshot hook has already captured evidence)
    if _is_driver_alive(driver_instance):
        _reset_browser_state(driver_instance)


@pytest.fixture(scope="session")
def base_url(request: pytest.FixtureRequest) -> str:
    """Returns the base application URL."""
    return str(request.config.getoption("--app-url") or settings.BASE_URL).rstrip("/")


@pytest.fixture(scope="session")
def hr_credentials() -> Dict[str, str]:
    """Standard seeded HR Administrator test credentials."""
    return {
        "email": settings.HR_EMAIL,
        "password": settings.HR_PASSWORD,
        "name": settings.HR_NAME,
        "role": "hr"
    }


@pytest.fixture(scope="session")
def employee_credentials() -> Dict[str, str]:
    """Standard seeded Employee test credentials."""
    return {
        "email": settings.EMP_EMAIL,
        "password": settings.EMP_PASSWORD,
        "name": settings.EMP_NAME,
        "role": "employee"
    }


@pytest.fixture(scope="function")
def authenticated_hr(driver):
    """Logs in as HR (reusing a verified worker session cookie when valid) at /hr/dashboard."""
    from utils.auth_helper import AuthHelper
    AuthHelper.ensure_logged_in_as_hr(driver)
    yield driver
    try:
        if "/login" in (driver.current_url or ""):
            AuthHelper.invalidate_cached_session("hr")
    except Exception:
        pass


@pytest.fixture(scope="function")
def authenticated_employee(driver):
    """Logs in as Employee (reusing a verified worker session cookie when valid) at /employee/dashboard."""
    from utils.auth_helper import AuthHelper
    AuthHelper.ensure_logged_in_as_employee(driver)
    yield driver
    try:
        if "/login" in (driver.current_url or ""):
            AuthHelper.invalidate_cached_session("employee")
    except Exception:
        pass



@pytest.hookimpl(tryfirst=True, hookwrapper=True)
def pytest_runtest_makereport(item: pytest.Item, call: pytest.CallInfo):
    """
    Captures a screenshot automatically on test failure and saves it to screenshots/.
    Integrates failure screenshot directly into pytest-html report.
    """
    outcome = yield
    report = outcome.get_result()

    if report.when == "call" and report.failed:
        driver_instance = getattr(item, "driver", None)
        if driver_instance:
            timestamp = datetime.now().strftime("%Y%m%d_%H%M%S")
            safe_name = item.name.replace("[", "_").replace("]", "_").replace("/", "_")
            screenshot_path = settings.SCREENSHOTS_DIR / f"FAILURE_{safe_name}_{timestamp}.png"

            try:
                driver_instance.save_screenshot(str(screenshot_path))
                print(f"\n[Screenshot] Saved failure evidence to: {screenshot_path}")

                # Attach to pytest-html report as embedded base64 PNG (avoids self-contained external-link warnings)
                extras = list(getattr(report, "extras", []))
                pytest_html = item.config.pluginmanager.getplugin("html")
                if pytest_html is not None:
                    encoded_png = base64.b64encode(screenshot_path.read_bytes()).decode("ascii")
                    extras.append(pytest_html.extras.png(encoded_png))
                    report.extras = extras
            except Exception as e:
                print(f"[conftest] Failed to capture screenshot on test failure: {e}", file=sys.stderr)

            # Best-effort capture of severe browser console errors for faster CI diagnosis
            try:
                logs = driver_instance.get_log("browser")
                severe = [entry for entry in logs if entry.get("level") == "SEVERE"]
                if severe:
                    print("\n[Browser Console SEVERE]", file=sys.stderr)
                    for entry in severe[:10]:
                        print(f"  - {entry.get('message', '')}", file=sys.stderr)
            except Exception:
                pass
