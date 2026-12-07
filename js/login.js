const form = document.querySelector("[data-login-form]");
if (!form) {
  throw new Error("login form missing");
}

const errorBox = form.querySelector("[data-login-error]");
const submit = form.querySelector('[type="submit"]');

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  errorBox.hidden = true;
  submit.disabled = true;
  submit.textContent = "Входим...";
  const data = Object.fromEntries(new FormData(form).entries());
  try {
    const response = await fetch("api/login.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(data),
    });
    if (!response.ok) {
      const payload = await response.json().catch(() => ({}));
      errorBox.hidden = false;
      errorBox.textContent = payload.error || "Ошибка входа";
      return;
    }
    const next = new URLSearchParams(location.search).get("from") || "admin.html";
    location.replace(next);
  } catch {
    errorBox.hidden = false;
    errorBox.textContent = "Ошибка входа";
  } finally {
    submit.disabled = false;
    submit.textContent = "Войти";
  }
});
