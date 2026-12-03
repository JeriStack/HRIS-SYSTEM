"""
HRIS-SYSTEM — Login Page Object
Models /login page interactions, credential entry, password toggling, and alerts.
"""

from typing import Tuple
from selenium.common.exceptions import StaleElementReferenceException, TimeoutException
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from pages.base_page import BasePage


class LoginPage(BasePage):
    """Page Object for the unified NEXORA HR pop-up Sign-In screen."""

    PATH = "/login"

    # Locators matching actual unified HRIS DOM
    EMAIL_INPUT: Tuple[By, str] = (By.ID, "loginEmail")
    PASSWORD_INPUT: Tuple[By, str] = (By.ID, "loginPassword")
    REMEMBER_ME_CHECKBOX: Tuple[By, str] = (By.ID, "loginRememberMe")
    SUBMIT_BUTTON: Tuple[By, str] = (By.ID, "loginSubmitBtn")
    TOGGLE_PASSWORD_BTN: Tuple[By, str] = (By.ID, "togglePasswordBtn")
    POPUP_CARD: Tuple[By, str] = (By.CSS_SELECTOR, ".unified-login-card")
    HEADING: Tuple[By, str] = (By.ID, "loginHeading")
    POPUP_CLOSE_BTN: Tuple[By, str] = (By.CSS_SELECTOR, ".popup-close-btn")
    ALERT_ERROR: Tuple[By, str] = (By.CSS_SELECTOR, ".alert-error:not([hidden])")
    ALERT_WARNING: Tuple[By, str] = (By.CSS_SELECTOR, ".alert-warning:not([hidden])")
    ALERT_BANNER: Tuple[By, str] = (By.CSS_SELECTOR, ".alert-banner:not([hidden])")

    def open(self) -> "LoginPage":
        super().open(self.PATH)
        return self

    def ensure_modal_open(self, role: str = "") -> "LoginPage":
        """Backward-compatible helper: unified /login renders the form immediately."""
        self.find_visible(self.EMAIL_INPUT)
        return self

    def select_role_portal(self, role: str = "hr") -> "LoginPage":
        """Backward-compatible no-op: role detection is now automatic on the backend."""
        return self.ensure_modal_open(role)

    def enter_email(self, email: str) -> "LoginPage":
        self.type(self.EMAIL_INPUT, email)
        return self

    def enter_password(self, password: str) -> "LoginPage":
        self.type(self.PASSWORD_INPUT, password)
        return self

    def click_sign_in(self) -> None:
        self.click(self.SUBMIT_BUTTON)

    def login(self, email: str, password: str, role: str = "") -> None:
        """Helper to fill credentials and submit the unified login form."""
        self.ensure_modal_open(role)
        self.enter_email(email)
        self.enter_password(password)
        self.click_sign_in()

    def toggle_password_visibility(self) -> "LoginPage":
        self.click(self.TOGGLE_PASSWORD_BTN)
        return self

    def get_password_field_type(self) -> str:
        return self.find_visible(self.PASSWORD_INPUT).get_attribute("type") or ""

    def _first_visible_error_text(self) -> str:
        """Return text of the first visible error or warning banner, ignoring hidden client alerts."""
        for locator in (self.ALERT_ERROR, self.ALERT_WARNING):
            try:
                for el in self.driver.find_elements(*locator):
                    if el.is_displayed():
                        text = el.text.strip()
                        if text:
                            return text
            except StaleElementReferenceException:
                return ""
        return ""

    def has_visible_error(self) -> bool:
        """True only when a non-empty error/warning alert is actually displayed."""
        return bool(self._first_visible_error_text())

    def get_error_message(self, timeout: int = 5) -> str:
        """Wait briefly for a visible login error/warning banner and return its text."""
        try:
            return WebDriverWait(self.driver, timeout).until(
                lambda _: self._first_visible_error_text() or False
            )
        except TimeoutException:
            return ""

    def is_login_page_loaded(self) -> bool:
        return self.is_visible(self.EMAIL_INPUT) and self.is_visible(self.SUBMIT_BUTTON)

