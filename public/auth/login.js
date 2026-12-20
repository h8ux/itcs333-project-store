// Wait until the DOM is fully parsed before querying elements or binding events
document.addEventListener("DOMContentLoaded", () => {
    const loginForm = document.getElementById("login-form");
    const alertBox = document.getElementById("alert-box");
    const loginBtn = document.getElementById("login-btn");
    const usernameInput = document.getElementById("username");
    const passwordInput = document.getElementById("password");

    const togglePassword = document.getElementById("toggle-password");
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener("change", () => {
            passwordInput.type = togglePassword.checked ? "text" : "password";
        });
    }

    // Display or clear alert messages and mark whether the message is an error or success
    function showMessage(text, type = "error") {
        if (!alertBox) return;
        alertBox.textContent = text;
        alertBox.dataset.type = type;
    }

    // Stop early if this page does not have the login form or required inputs
    if (!loginForm || !usernameInput || !passwordInput) return;

    // Enable the submit button as soon as both fields have non-empty values
    function updateSubmitState() {
        if (!loginBtn) return;
        const hasValues =
            usernameInput.value.trim().length > 0 &&
            passwordInput.value.length > 0;
        loginBtn.disabled = !hasValues;
    }

    updateSubmitState();
    usernameInput.addEventListener("input", updateSubmitState);
    passwordInput.addEventListener("input", updateSubmitState);

    // Handle form submission asynchronously
    loginForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        showMessage("", "");
        if (typeof hideBanner === "function") hideBanner();

        const username = usernameInput.value.trim();
        const password = passwordInput.value;

        if (!username || !password) {
            showMessage("Please enter both username and password.", "error");
            return;
        }

        if (username.length < 3) {
            showMessage("Username must be at least 3 characters.", "error");
            return;
        }

        if (password.length < 8) {
            showMessage("Password must be at least 8 characters.", "error");
            return;
        }

        // Disable the button while the request is in flight to prevent duplicate submits
        if (loginBtn) loginBtn.disabled = true;

        try {
            const res = await apiFetch("/api/auth/login", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                },
                body: JSON.stringify({ username, password }),
            });

            // apiFetch returns null on 503 or network failure after showing the shared banner
            if (!res) {
                showMessage("Authentication service is currently unavailable.", "error");
                return;
            }

            // Parse JSON response safely; fall back to an empty object if invalid JSON is returned
            const data = await res.json().catch(() => ({}));

            if (res.ok) {
                showMessage("Login successful.", "success");
                window.location.href = "../index.html";
            } else if (res.status === 401 || data.error === "INVALID_CREDENTIALS") {
                showMessage("Invalid username or password.", "error");
            } else if (res.status === 503 || data.error === "MODULE_UNAVAILABLE") {
                showMessage("Authentication service is currently unavailable.", "error");
            } else {
                showMessage(data.error || "Unable to log in.", "error");
            }
        } catch (err) {
            console.error(err);
            showMessage("A network error occurred while contacting the server.", "error");
        } finally {
            // Re-evaluate button state regardless of success or failure
            updateSubmitState();
        }
    });
});