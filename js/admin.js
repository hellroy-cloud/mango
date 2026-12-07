const STATUSES = [
  { id: "new", label: "Новое" },
  { id: "confirmed", label: "В работе" },
  { id: "done", label: "Отвечено" },
  { id: "cancelled", label: "Отклонено" },
];

const statusClass = {
  new: "text-amber-200",
  confirmed: "text-emerald-300",
  done: "text-gold-300",
  cancelled: "text-red-300",
};

const filters = document.querySelector("[data-filters]");
const tbody = document.querySelector("[data-rows]");
const modal = document.querySelector("[data-modal]");
const editForm = document.querySelector("[data-edit-form]");
const editError = document.querySelector("[data-edit-error]");

let bookings = [];
let filter = "all";
let editing = null;

function labelFor(status) {
  return STATUSES.find((item) => item.id === status)?.label || status;
}

async function load() {
  const response = await fetch("api/bookings.php", { cache: "no-store" });
  if (response.status === 401) {
    location.replace("login.html");
    return;
  }
  const payload = await response.json();
  bookings = payload.bookings || [];
  render();
}

function renderFilters() {
  filters.innerHTML = "";
  const items = [{ id: "all", label: "Все", count: bookings.length }].concat(
    STATUSES.map((status) => ({
      id: status.id,
      label: status.label,
      count: bookings.filter((item) => item.status === status.id).length,
    })),
  );
  for (const item of items) {
    const button = document.createElement("button");
    button.type = "button";
    button.className = `rounded-full px-4 py-2 text-sm ${
      filter === item.id ? "bg-gold-400/20 text-gold-100" : "text-gold-300"
    }`;
    button.textContent = `${item.label} (${item.count})`;
    button.addEventListener("click", () => {
      filter = item.id;
      render();
    });
    filters.append(button);
  }
}

function render() {
  renderFilters();
  const visible = filter === "all" ? bookings : bookings.filter((item) => item.status === filter);
  tbody.innerHTML = "";
  if (!visible.length) {
    tbody.innerHTML =
      '<tr><td colspan="5" class="px-4 py-10 text-center text-gold-300/70">Обращений пока нет</td></tr>';
    return;
  }
  for (const booking of visible) {
    const tr = document.createElement("tr");
    tr.className = "border-t border-gold-400/10";
    tr.innerHTML = `
      <td class="px-4 py-3">
        <div class="text-gold-100"></div>
        <a class="text-gold-300"></a>
        <div class="text-xs text-gold-300/70"></div>
      </td>
      <td class="px-4 py-3 text-gold-200">
        <div></div>
        <div class="text-xs text-gold-300/70"></div>
      </td>
      <td class="max-w-md px-4 py-3 text-gold-200"></td>
      <td class="px-4 py-3 ${statusClass[booking.status] || ""}"></td>
      <td class="px-4 py-3 text-right">
        <button type="button" class="mr-3 text-gold-200" data-edit>Изменить</button>
        <button type="button" class="text-red-300" data-del>Удалить</button>
      </td>
    `;
    const cells = tr.children;
    cells[0].children[0].textContent = booking.name;
    cells[0].children[1].textContent = booking.phone;
    cells[0].children[1].href = `tel:${booking.phone}`;
    cells[0].children[2].textContent = booking.email || "";
    cells[1].children[0].textContent = booking.service || "—";
    cells[1].children[1].textContent = booking.specialist || "—";
    cells[2].textContent = booking.message || "";
    cells[3].textContent = labelFor(booking.status);
    tr.querySelector("[data-edit]").addEventListener("click", () => openEdit(booking));
    tr.querySelector("[data-del]").addEventListener("click", () => remove(booking.id));
    tbody.append(tr);
  }
}

function openEdit(booking) {
  editing = booking;
  editError.hidden = true;
  editForm.name.value = booking.name || "";
  editForm.phone.value = booking.phone || "";
  editForm.email.value = booking.email || "";
  editForm.service.value = booking.service || "";
  editForm.specialist.value = booking.specialist || "";
  editForm.status.value = booking.status || "new";
  editForm.message.value = booking.message || "";
  modal.hidden = false;
}

function closeEdit() {
  editing = null;
  modal.hidden = true;
}

async function remove(id) {
  if (!confirm("Удалить обращение?")) return;
  await fetch(`api/booking.php?id=${encodeURIComponent(id)}`, { method: "DELETE" });
  await load();
}

document.querySelector("[data-logout]")?.addEventListener("click", async () => {
  await fetch("api/logout.php", { method: "POST" });
  location.replace("login.html");
});

document.querySelector("[data-cancel]")?.addEventListener("click", closeEdit);

editForm?.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (!editing) return;
  editError.hidden = true;
  const response = await fetch(`api/booking.php?id=${encodeURIComponent(editing.id)}`, {
    method: "PATCH",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(Object.fromEntries(new FormData(editForm).entries())),
  });
  if (!response.ok) {
    const payload = await response.json().catch(() => ({}));
    editError.hidden = false;
    editError.textContent = payload.error || "Не удалось сохранить";
    return;
  }
  closeEdit();
  await load();
});

void load();
