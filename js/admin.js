const STATUSES = [
  { id: "new", label: "Новое" },
  { id: "confirmed", label: "Подтверждено" },
  { id: "done", label: "Отвечено" },
  { id: "cancelled", label: "Отклонено" },
];

const SOURCES = {
  phone: "Телефон",
  vk: "ВКонтакте",
  whatsapp: "WhatsApp",
  site: "Сайт",
  other: "Другое",
};

if (!window.MangoStore || !window.MangoStore.isAdmin()) {
  location.replace("login.html");
}

const cfg = window.MANGO || {};
const SPECIALISTS = cfg.specialists || ["Полина", "Наталья"];
const WORK_START = Number(cfg.workStart) || 10;
const WORK_END = Number(cfg.workEnd) || 21;

const filtersEl = document.querySelector("[data-filters]");
const listEl = document.querySelector("[data-list]");
const emptyEl = document.querySelector("[data-empty]");
const flashEl = document.querySelector("[data-flash]");
const modal = document.querySelector("[data-modal]");
const editForm = document.querySelector("[data-edit-form]");
const editError = document.querySelector("[data-edit-error]");
const modalTitle = document.querySelector("[data-modal-title]");
const calendarEl = document.querySelector("[data-calendar]");
const calTitle = document.querySelector("[data-cal-title]");

let filter = "all";
let viewDate = startOfDay(new Date());

function field(form, name) {
  return form.querySelector('[name="' + name + '"]');
}

function startOfDay(date) {
  var next = new Date(date);
  next.setHours(0, 0, 0, 0);
  return next;
}

function ymd(date) {
  var year = date.getFullYear();
  var month = String(date.getMonth() + 1).padStart(2, "0");
  var day = String(date.getDate()).padStart(2, "0");
  return year + "-" + month + "-" + day;
}

function padTime(value) {
  if (!value) return "";
  var parts = String(value).split(":");
  var hours = String(Number(parts[0] || 0)).padStart(2, "0");
  var minutes = String(Number(parts[1] || 0)).padStart(2, "0");
  return hours + ":" + minutes;
}

function toMinutes(value) {
  var parts = padTime(value).split(":");
  return Number(parts[0]) * 60 + Number(parts[1] || 0);
}

function hourLabel(hour) {
  return String(hour).padStart(2, "0") + ":00";
}

function formatDate(value) {
  if (!value) return "—";
  var date = new Date(value);
  if (isNaN(date.getTime())) return value;
  return date.toLocaleString("ru-RU", {
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

function formatLongDate(date) {
  return date.toLocaleDateString("ru-RU", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  });
}

function labelFor(status) {
  var item = STATUSES.find(function (entry) {
    return entry.id === status;
  });
  return item ? item.label : status;
}

function occupiesSlot(booking) {
  return booking.date && booking.time && booking.status !== "cancelled";
}

function bookingCovers(booking, dateStr, specialist, hour) {
  if (!occupiesSlot(booking)) return false;
  if (booking.date !== dateStr) return false;
  if ((booking.specialist || "") !== specialist) return false;
  var start = toMinutes(booking.time);
  var end = start + (Number(booking.duration) || 60);
  var slotStart = hour * 60;
  var slotEnd = slotStart + 60;
  return start < slotEnd && end > slotStart;
}

function findBookingAt(dateStr, specialist, hour) {
  return window.MangoStore.read().find(function (item) {
    return bookingCovers(item, dateStr, specialist, hour);
  });
}

function hasConflict(dateStr, specialist, time, duration, ignoreId) {
  var start = toMinutes(time);
  var end = start + (Number(duration) || 60);
  return window.MangoStore.read().some(function (item) {
    if (item.id === ignoreId || !occupiesSlot(item)) return false;
    if (item.date !== dateStr || (item.specialist || "") !== specialist) return false;
    var otherStart = toMinutes(item.time);
    var otherEnd = otherStart + (Number(item.duration) || 60);
    return start < otherEnd && end > otherStart;
  });
}

function flash(text) {
  flashEl.hidden = !text;
  flashEl.textContent = text || "";
}

function renderCalendar() {
  var dateStr = ymd(viewDate);
  calTitle.textContent = formatLongDate(viewDate);
  calendarEl.innerHTML = "";

  var corner = document.createElement("div");
  corner.className = "cal-corner";
  calendarEl.append(corner);

  SPECIALISTS.forEach(function (name) {
    var head = document.createElement("div");
    head.className = "cal-col-head";
    head.textContent = name;
    calendarEl.append(head);
  });

  for (var hour = WORK_START; hour < WORK_END; hour += 1) {
    var timeCell = document.createElement("div");
    timeCell.className = "cal-time";
    timeCell.textContent = hourLabel(hour);
    calendarEl.append(timeCell);

    SPECIALISTS.forEach(function (name) {
      var booking = findBookingAt(dateStr, name, hour);
      var cell = document.createElement("button");
      cell.type = "button";
      cell.className = "cal-slot " + (booking ? "is-busy" : "is-free");
      if (booking) {
        var title = document.createElement("strong");
        title.textContent = padTime(booking.time) + " · " + (booking.name || "Клиент");
        var meta = document.createElement("span");
        meta.textContent = booking.service || SOURCES[booking.source] || "Запись";
        cell.append(title, meta);
        cell.addEventListener("click", function () {
          openEdit(booking);
        });
      } else {
        cell.textContent = "свободно";
        cell.addEventListener(
          "click",
          (function (hourValue, specialistName) {
            return function () {
              openCreate({
                date: dateStr,
                time: hourLabel(hourValue),
                specialist: specialistName,
                source: "phone",
                status: "confirmed",
                duration: 60,
              });
            };
          })(hour, name),
        );
      }
      calendarEl.append(cell);
    });
  }
}

function renderList() {
  var bookings = window.MangoStore.read();
  var counts = { all: bookings.length };
  STATUSES.forEach(function (status) {
    counts[status.id] = bookings.filter(function (item) {
      return item.status === status.id;
    }).length;
  });

  filtersEl.innerHTML = "";
  [{ id: "all", label: "Все" }].concat(STATUSES).forEach(function (item) {
    var link = document.createElement("a");
    link.href = "#";
    link.textContent = item.label + " (" + counts[item.id] + ")";
    if (filter === item.id) link.className = "is-active";
    link.addEventListener("click", function (event) {
      event.preventDefault();
      filter = item.id;
      render();
    });
    filtersEl.append(link);
  });

  var visible =
    filter === "all"
      ? bookings
      : bookings.filter(function (item) {
          return item.status === filter;
        });

  emptyEl.hidden = visible.length > 0;
  listEl.innerHTML = "";

  visible.forEach(function (booking) {
    var card = document.createElement("article");
    card.className = "admin-card";
    card.innerHTML =
      '<div class="admin-card-head">' +
      "<div><h2></h2><p></p></div>" +
      '<span class="admin-status"></span>' +
      "</div>" +
      '<p class="admin-meta"></p>' +
      '<p class="admin-message"></p>' +
      '<div class="admin-actions"></div>';

    card.querySelector("h2").textContent = booking.name || "Без имени";
    var contacts = card.querySelector(".admin-card-head p");
    contacts.textContent = "";
    if (booking.phone) {
      var tel = document.createElement("a");
      tel.href = "tel:" + booking.phone;
      tel.textContent = booking.phone;
      contacts.append(tel);
    }
    if (booking.email) {
      contacts.append(document.createTextNode((booking.phone ? " · " : "") + booking.email));
    }

    var badge = card.querySelector(".admin-status");
    badge.className = "admin-status admin-status-" + (booking.status || "new");
    badge.textContent = labelFor(booking.status || "new");

    var when =
      booking.date && booking.time
        ? booking.date.split("-").reverse().join(".") + " · " + padTime(booking.time)
        : "время не назначено";
    card.querySelector(".admin-meta").textContent = [
      when,
      booking.service || "Процедура не указана",
      booking.specialist || "Специалист не указан",
      SOURCES[booking.source] || "Сайт",
    ].join(" · ");

    var message = card.querySelector(".admin-message");
    if (booking.message) message.textContent = booking.message;
    else message.remove();

    var actions = card.querySelector(".admin-actions");
    function addButton(label, className, handler) {
      var button = document.createElement("button");
      button.type = "button";
      button.className = "admin-btn" + (className ? " " + className : "");
      button.textContent = label;
      button.addEventListener("click", handler);
      actions.append(button);
    }

    if (booking.status === "new") {
      addButton("Подтвердить", "admin-btn-primary", function () {
        window.MangoStore.update(booking.id, { status: "confirmed" });
        flash("Обращение подтверждено");
        render();
      });
    }
    if (booking.status === "new" || booking.status === "confirmed") {
      addButton("Отвечено", "", function () {
        window.MangoStore.update(booking.id, { status: "done" });
        flash("Отмечено как отвеченное");
        render();
      });
    }
    addButton("Изменить", "", function () {
      openEdit(booking);
    });
    addButton("Удалить", "admin-btn-danger", function () {
      if (!confirm("Удалить обращение?")) return;
      window.MangoStore.remove(booking.id);
      flash("Обращение удалено");
      render();
    });

    listEl.append(card);
  });
}

function render() {
  renderCalendar();
  renderList();
}

function fillForm(data) {
  field(editForm, "id").value = data.id || "";
  field(editForm, "client").value = data.name || data.client || "";
  field(editForm, "phone").value = data.phone || "";
  field(editForm, "email").value = data.email || "";
  field(editForm, "source").value = data.source || "phone";
  field(editForm, "date").value = data.date || ymd(viewDate);
  field(editForm, "time").value = padTime(data.time || hourLabel(WORK_START));
  field(editForm, "duration").value = String(data.duration || 60);
  field(editForm, "service").value = data.service || "";
  field(editForm, "specialist").value = data.specialist || SPECIALISTS[0];
  field(editForm, "status").value = data.status || "confirmed";
  field(editForm, "message").value = data.message || "";
}

function openCreate(preset) {
  editError.hidden = true;
  modalTitle.textContent = "Новая запись";
  fillForm(preset || { source: "phone", status: "confirmed", duration: 60 });
  modal.hidden = false;
}

function openEdit(booking) {
  editError.hidden = true;
  modalTitle.textContent = "Редактирование записи";
  fillForm(booking);
  modal.hidden = false;
}

function closeEdit() {
  modal.hidden = true;
}

editForm.addEventListener("submit", function (event) {
  event.preventDefault();
  var id = field(editForm, "id").value;
  var payload = {
    name: field(editForm, "client").value.trim(),
    phone: field(editForm, "phone").value.trim(),
    email: field(editForm, "email").value.trim(),
    source: field(editForm, "source").value,
    date: field(editForm, "date").value,
    time: padTime(field(editForm, "time").value),
    duration: Number(field(editForm, "duration").value) || 60,
    service: field(editForm, "service").value,
    specialist: field(editForm, "specialist").value,
    status: field(editForm, "status").value,
    message: field(editForm, "message").value.trim(),
  };

  if (hasConflict(payload.date, payload.specialist, payload.time, payload.duration, id)) {
    editError.hidden = false;
    editError.textContent = "Это время уже занято у выбранного специалиста";
    return;
  }

  if (id) {
    var saved = window.MangoStore.update(id, payload);
    if (!saved) {
      editError.hidden = false;
      editError.textContent = "Не удалось сохранить";
      return;
    }
    flash("Запись сохранена");
  } else {
    window.MangoStore.add(payload);
    flash("Запись добавлена");
  }
  if (payload.date) viewDate = startOfDay(new Date(payload.date + "T00:00:00"));
  closeEdit();
  render();
});

document.querySelector("[data-cancel]").addEventListener("click", closeEdit);
document.querySelector("[data-add]").addEventListener("click", function () {
  openCreate({
    date: ymd(viewDate),
    time: hourLabel(WORK_START),
    specialist: SPECIALISTS[0],
    source: "phone",
    status: "confirmed",
    duration: 60,
  });
});
document.querySelector("[data-cal-prev]").addEventListener("click", function () {
  viewDate.setDate(viewDate.getDate() - 1);
  renderCalendar();
});
document.querySelector("[data-cal-next]").addEventListener("click", function () {
  viewDate.setDate(viewDate.getDate() + 1);
  renderCalendar();
});
document.querySelector("[data-cal-today]").addEventListener("click", function () {
  viewDate = startOfDay(new Date());
  renderCalendar();
});
document.querySelector("[data-logout]").addEventListener("click", function () {
  window.MangoStore.logout();
  location.replace("login.html");
});

render();
