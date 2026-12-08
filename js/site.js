const canonical = document.querySelector('link[rel="canonical"]');
if (canonical) {
  canonical.href = `${location.origin}/`;
}

const ogImage = document.querySelector('meta[property="og:image"]');
if (ogImage && ogImage.content && !ogImage.content.startsWith("http")) {
  ogImage.content = `${location.origin}/${ogImage.content.replace(/^\//, "")}`;
}
const twImage = document.querySelector('meta[name="twitter:image"]');
if (twImage && twImage.content && !twImage.content.startsWith("http")) {
  twImage.content = `${location.origin}/${twImage.content.replace(/^\//, "")}`;
}

const header = document.querySelector("[data-header]");
const menu = document.querySelector("[data-menu]");
const toggle = document.querySelector("[data-menu-toggle]");

function syncHeader() {
  if (!header) return;
  const on = window.scrollY > 16 || (menu && !menu.hidden);
  header.classList.toggle("is-scrolled", on);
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
