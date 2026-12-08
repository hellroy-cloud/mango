const PHONE_RE = /^\+?[0-9()\-\s]{10,20}$/;
const FIO_RE =
  /^[А-ЯЁA-Zа-яёa-z][А-ЯЁA-Zа-яёa-z\-']+(?:\s+[А-ЯЁA-Zа-яёa-z][А-ЯЁA-Zа-яёa-z\-']+){1,3}$/;

function phoneDigits(phone) {
  return phone.replace(/\D/g, "");
}

function isValidPhone(phone) {
  const digits = phoneDigits(phone);
  if (!PHONE_RE.test(phone)) return false;
  if (digits.length === 11 && (digits.startsWith("7") || digits.startsWith("8"))) return true;
  if (digits.length === 10 && digits.startsWith("9")) return true;
  return false;
}

function isValidFio(name) {
  return name.length >= 5 && FIO_RE.test(name);
}

const form = document.querySelector("[data-feedback-form]");
if (form) {
  const nameInput = form.querySelector('[name="name"]');
  const phoneInput = form.querySelector('[name="phone"]');
  const nameError = form.querySelector("[data-error-name]");
  const phoneError = form.querySelector("[data-error-phone]");
  const formError = form.querySelector("[data-form-error]");
  const formOk = form.querySelector("[data-form-ok]");
  const submit = form.querySelector('[type="submit"]');

  function setFieldError(input, box, message) {
    if (message) {
      input.classList.add("border-red-400/60");
      box.hidden = false;
      box.textContent = message;
    } else {
      input.classList.remove("border-red-400/60");
      box.hidden = true;
      box.textContent = "";
    }
  }

  function validateFields() {
    const name = nameInput.value.trim();
    const phone = phoneInput.value.trim();
    let ok = true;
    if (!name) {
      setFieldError(nameInput, nameError, "Заполните ФИО");
      ok = false;
    } else if (!isValidFio(name)) {
      setFieldError(nameInput, nameError, "Введите фамилию, имя и отчество");
      ok = false;
    } else {
      setFieldError(nameInput, nameError, "");
    }
    if (!phone) {
      setFieldError(phoneInput, phoneError, "Укажите телефон");
      ok = false;
    } else if (!isValidPhone(phone)) {
      setFieldError(phoneInput, phoneError, "Введите телефон в формате +7 9XX XXX-XX-XX");
      ok = false;
    } else {
      setFieldError(phoneInput, phoneError, "");
    }
    return ok;
  }

  nameInput.addEventListener("blur", validateFields);
  phoneInput.addEventListener("blur", validateFields);

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    formOk.hidden = true;
    formError.hidden = true;
    if (!validateFields()) {
      formError.hidden = false;
      formError.textContent = "Заполните обязательные поля";
      return;
    }

    const data = Object.fromEntries(new FormData(form).entries());
    submit.disabled = true;
    submit.textContent = "Отправляем...";
    try {
      let sent = false;
      try {
        const response = await fetch("api/book.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(data),
        });
        const payload = await response.json().catch(() => ({}));
        sent = response.ok && payload && payload.ok !== false && !payload.error;
      } catch (e) {
        sent = false;
      }
      if (!sent && window.MangoStore) {
        window.MangoStore.add(data);
        sent = true;
      }
      if (!sent) {
        formError.hidden = false;
        formError.textContent = "Не удалось отправить сообщение";
        return;
      }
      formOk.hidden = false;
      if (typeof window.MANGO_GOAL === "function") window.MANGO_GOAL("feedback");
      form.reset();
      setFieldError(nameInput, nameError, "");
      setFieldError(phoneInput, phoneError, "");
    } catch {
      formError.hidden = false;
      formError.textContent = "Проверьте соединение и попробуйте ещё раз";
    } finally {
      submit.disabled = false;
      submit.textContent = "Отправить";
    }
  });
}
