const header = document.querySelector("[data-header]");
const menu = document.querySelector("[data-menu]");
const toggle = document.querySelector("[data-menu-toggle]");

function syncHeader() {
  if (!header) return;
  const on = window.scrollY > 24 || (menu && !menu.hidden);
  header.classList.toggle("nav-blur", on);
  header.classList.toggle("border-b", on);
  header.classList.toggle("border-gold-400/15", on);
  header.classList.toggle("bg-transparent", !on);
}

toggle?.addEventListener("click", () => {
  if (!menu) return;
  menu.hidden = !menu.hidden;
  syncHeader();
});

menu?.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", () => {
    if (menu) menu.hidden = true;
    syncHeader();
  });
});

window.addEventListener("scroll", syncHeader, { passive: true });
syncHeader();
