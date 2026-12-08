const form = document.querySelector("[data-login-form]");
if (!form) {
  throw new Error("login form missing");
}

if (window.MangoStore && window.MangoStore.isAdmin()) {
  location.replace("admin.html");
}

const errorBox = form.querySelector("[data-login-error]");
const submit = form.querySelector('[type="submit"]');

form.addEventListener("submit", function (event) {
  event.preventDefault();
  errorBox.hidden = true;
  const data = Object.fromEntries(new FormData(form).entries());
  if (window.MangoStore.login(String(data.username || ""), String(data.password || ""))) {
    location.replace("admin.html");
    return;
  }
  errorBox.hidden = false;
  errorBox.textContent = "Неверный логин или пароль";
  submit.disabled = false;
  submit.textContent = "Войти";
});
