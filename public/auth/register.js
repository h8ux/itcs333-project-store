// Handle user registration form submission via the shared apiFetch helper.
document.addEventListener("DOMContentLoaded", () => {
  const registerForm = document.getElementById("register-form");
  const alertBox = document.getElementById("alert-box");
  const registerBtn = document.getElementById("register-btn");
  const usernameInput = document.getElementById("username");
  const passwordInput = document.getElementById("password");
  const confirmPasswordInput = document.getElementById("confirm-password");

  const toggleRegPassword = document.getElementById("toggle-reg-password");
if (toggleRegPassword && passwordInput && confirmPasswordInput) {
  toggleRegPassword.addEventListener("change", () => {
    const nextType = toggleRegPassword.checked ? "text" : "password";
    passwordInput.type = nextType;
    confirmPasswordInput.type = nextType;
  });
}

  function showMessage(text, type = "error") {
    if (!alertBox) return;
    alertBox.textContent = text;
    alertBox.dataset.type = type;
  }

  if (!registerForm || !usernameInput || !passwordInput || !confirmPasswordInput) {
    return;
  }

  function updateSubmitState() {
    if (!registerBtn) return;
    const hasValues =
      usernameInput.value.trim().length > 0 &&
      passwordInput.value.length > 0 &&
      confirmPasswordInput.value.length > 0;
    registerBtn.disabled = !hasValues;
  }

  updateSubmitState();
  usernameInput.addEventListener("input", updateSubmitState);
  passwordInput.addEventListener("input", updateSubmitState);
  confirmPasswordInput.addEventListener("input", updateSubmitState);

  registerForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    showMessage("", "");
    if (typeof hideBanner === "function") hideBanner();

    const username = usernameInput.value.trim();
    const password = passwordInput.value;
    const confirmPassword = confirmPasswordInput.value;

    if (username === "" || password === "" || confirmPassword === "") {
      showMessage("Please fill in all fields.", "error");
      return;
    }


  if (!username || !password) {
    showMessage("Please enter both username and password.", "error");
    return;
  }

  if (username.length < 4) {
    showMessage("Username must be at least 4 characters.", "error");
    return;
  }

  if (password.length < 8) {
    showMessage("Password must be at least 8 characters.", "error");
    return;
  }

    if (password !== confirmPassword) {
      showMessage("Passwords do not match.", "error");
      return;
    }

    if (registerBtn) registerBtn.disabled = true; // when the the button has a value the button is disabled auto

    try {
      const res = await apiFetch("/api/auth/register", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({ username, password }),
      });

      if (!res) {
        showMessage("Authentication service is currently unavailable.", "error");
        return;
      }

      const data = await res.json().catch(() => ({}));

      if (res.status === 201 || res.ok) {
        showMessage("Account created. Signing you in...", "success");

        const loginRes = await apiFetch("/api/auth/login", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({ username, password }),
        });

        if (loginRes && loginRes.ok) {
          window.location.href = "../index.html";
          return;
        }

        // Fallback to login page if automatic sign-in does not succeed
        window.location.href = "login.html";
      } else if (res.status === 409 || data.error === "USERNAME_TAKEN") {
        showMessage("Username is already taken.", "error");
      } else if (res.status === 422 || data.error === "VALIDATION") {
        showMessage(data.message || "Invalid username or password.", "error");
      } else if (res.status === 503 || data.error === "MODULE_UNAVAILABLE") {
        showMessage("Authentication service is currently unavailable.", "error");
      } else {
        showMessage(data.error || "Unable to create account.", "error");
      }
    } catch (err) {
      console.error(err);
      showMessage("A network error occurred while contacting the server.", "error");
    } finally {
      updateSubmitState();
    }
  });
});