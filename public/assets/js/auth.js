/**
 * NEXORA HR — People. Processes. Progress.
 * Unified Authentication Form & Theme Controller
 */

document.addEventListener("DOMContentLoaded", () => {
  const loginForm = document.getElementById("loginForm");
  const emailInput = document.getElementById("loginEmail");
  const passwordInput = document.getElementById("loginPassword");
  const emailError = document.getElementById("loginEmailError");
  const passwordError = document.getElementById("loginPasswordError");
  const clientAlert = document.getElementById("clientValidationAlert");
  const clientAlertMessage = document.getElementById("clientValidationMessage");
  const togglePasswordBtn = document.getElementById("togglePasswordBtn");
  const submitBtn = document.getElementById("loginSubmitBtn");
  const submitBtnText = document.getElementById("loginSubmitBtnText");
  const themeToggleBtn = document.getElementById("themeToggleBtn");
  const colorSchemeMeta = document.querySelector('meta[name="color-scheme"]');
  const reducedMotionQuery =
    typeof window.matchMedia === "function"
      ? window.matchMedia("(prefers-reduced-motion: reduce)")
      : null;

  let isSubmitting = false;

  /* --------------------------------------------------------------------------
     1. Theme Management (Light Default, Persistent Dark Mode)
     -------------------------------------------------------------------------- */
  const THEME_STORAGE_KEY = "nexora_theme";
  let themeTransitionTimer = null;

  const updateThemeButton = (theme) => {
    const isDark = theme === "dark";
    const actionLabel = isDark ? "Switch to light mode" : "Switch to dark mode";
    if (colorSchemeMeta) {
      colorSchemeMeta.setAttribute("content", isDark ? "dark" : "light");
    }
    if (themeToggleBtn) {
      themeToggleBtn.setAttribute("aria-label", actionLabel);
      themeToggleBtn.setAttribute("title", actionLabel);
    }
  };

  const applyTheme = (theme, animate = false, persist = true) => {
    const resolved = theme === "dark" ? "dark" : "light";
    if (animate && !reducedMotionQuery?.matches) {
      document.documentElement.classList.add("theme-transitioning");
      if (themeTransitionTimer) {
        window.clearTimeout(themeTransitionTimer);
      }
      themeTransitionTimer = window.setTimeout(() => {
        document.documentElement.classList.remove("theme-transitioning");
      }, 260);
    }
    document.documentElement.setAttribute("data-theme", resolved);
    if (persist) {
      try {
        localStorage.setItem(THEME_STORAGE_KEY, resolved);
      } catch {
        // Ignore storage errors in restricted browsing modes
      }
    }
    updateThemeButton(resolved);
  };

  const initialTheme =
    document.documentElement.getAttribute("data-theme") === "dark"
      ? "dark"
      : "light";
  updateThemeButton(initialTheme);

  if (themeToggleBtn) {
    themeToggleBtn.addEventListener("click", () => {
      const current =
        document.documentElement.getAttribute("data-theme") === "dark"
          ? "dark"
          : "light";
      applyTheme(current === "dark" ? "light" : "dark", true, true);
    });
  }

  window.addEventListener("storage", (event) => {
    if (event.key !== THEME_STORAGE_KEY) return;
    applyTheme(event.newValue === "dark" ? "dark" : "light", false, false);
  });

  /* --------------------------------------------------------------------------
     2. Accessible Show / Hide Password Toggle
     -------------------------------------------------------------------------- */
  if (togglePasswordBtn && passwordInput) {
    togglePasswordBtn.addEventListener("click", () => {
      const reveal = passwordInput.getAttribute("type") === "password";
      passwordInput.setAttribute("type", reveal ? "text" : "password");
      togglePasswordBtn.setAttribute("data-visible", String(reveal));
      togglePasswordBtn.setAttribute("aria-pressed", String(reveal));
      const label = reveal ? "Hide password" : "Show password";
      togglePasswordBtn.setAttribute("aria-label", label);
      togglePasswordBtn.setAttribute("title", label);
    });
  }

  /* --------------------------------------------------------------------------
     3. Client-Side Validation, Duplicate-Submit Guard & Loading State
     -------------------------------------------------------------------------- */
  const setFieldError = (input, errorEl, message) => {
    if (!input || !errorEl) return;
    if (message) {
      input.setAttribute("aria-invalid", "true");
      errorEl.textContent = message;
      errorEl.hidden = false;
    } else {
      input.removeAttribute("aria-invalid");
      errorEl.textContent = "";
      errorEl.hidden = true;
    }
  };

  const setBannerError = (message) => {
    if (!clientAlert || !clientAlertMessage) return;
    if (message) {
      clientAlertMessage.textContent = message;
      clientAlert.hidden = false;
    } else {
      clientAlertMessage.textContent = "";
      clientAlert.hidden = true;
    }
  };

  const validateFields = () => {
    const emailVal = emailInput ? emailInput.value.trim() : "";
    const passwordVal = passwordInput ? passwordInput.value : "";
    let firstInvalid = null;

    if (!emailVal) {
      setFieldError(emailInput, emailError, "Please enter your email address.");
      firstInvalid = firstInvalid || emailInput;
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
      setFieldError(emailInput, emailError, "Please enter a valid email address.");
      firstInvalid = firstInvalid || emailInput;
    } else {
      setFieldError(emailInput, emailError, "");
    }

    if (!passwordVal) {
      setFieldError(passwordInput, passwordError, "Please enter your password.");
      firstInvalid = firstInvalid || passwordInput;
    } else {
      setFieldError(passwordInput, passwordError, "");
    }

    if (firstInvalid) {
      setBannerError("Please check the highlighted fields before signing in.");
      firstInvalid.focus();
      return false;
    }

    setBannerError("");
    return true;
  };

  if (emailInput) {
    emailInput.addEventListener("input", () => {
      if (emailInput.getAttribute("aria-invalid") === "true") {
        setFieldError(emailInput, emailError, "");
        setBannerError("");
      }
    });
  }

  if (passwordInput) {
    passwordInput.addEventListener("input", () => {
      if (passwordInput.getAttribute("aria-invalid") === "true") {
        setFieldError(passwordInput, passwordError, "");
        setBannerError("");
      }
    });
  }

  const resetSubmittingState = () => {
    isSubmitting = false;
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.classList.remove("is-submitting");
    }
    if (submitBtnText) {
      submitBtnText.textContent = "Sign In";
    }
  };

  if (loginForm && submitBtn) {
    loginForm.addEventListener("submit", (event) => {
      if (isSubmitting) {
        event.preventDefault();
        return;
      }

      if (!validateFields()) {
        event.preventDefault();
        return;
      }

      isSubmitting = true;
      submitBtn.disabled = true;
      submitBtn.classList.add("is-submitting");
      if (submitBtnText) {
        submitBtnText.textContent = "Signing in...";
      }
    });
  }

  // Smart initial focus: if email is pre-filled after a failed attempt, focus password directly
  if (emailInput && passwordInput && emailInput.value.trim() !== "") {
    passwordInput.focus();
  }

  // Restore button state cleanly if navigating back via bfcache
  window.addEventListener("pageshow", () => {
    resetSubmittingState();
  });
});
