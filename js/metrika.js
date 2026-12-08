(function () {
  const id = Number(window.MANGO && window.MANGO.metrikaId);
  if (!id) return;

  (function (m, e, t, r, i, k, a) {
    m[i] =
      m[i] ||
      function () {
        (m[i].a = m[i].a || []).push(arguments);
      };
    m[i].l = 1 * new Date();
    for (var j = 0; j < document.scripts.length; j++) {
      if (document.scripts[j].src === r) return;
    }
    k = e.createElement(t);
    a = e.getElementsByTagName(t)[0];
    k.async = 1;
    k.src = r;
    a.parentNode.insertBefore(k, a);
  })(window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

  ym(id, "init", {
    clickmap: true,
    trackLinks: true,
    accurateTrackBounce: true,
    webvisor: true,
    ecommerce: "dataLayer",
  });

  function goal(name) {
    try {
      ym(id, "reachGoal", name);
    } catch (e) {
      /* ignore */
    }
  }

  document.addEventListener("click", (event) => {
    const link = event.target.closest("a");
    if (!link) return;
    const href = link.getAttribute("href") || "";
    if (href.startsWith("tel:")) goal("phone");
    if (href.includes("vk.me") || href.includes("vk.com")) goal("vk");
    if (href.includes("wa.me")) goal("whatsapp");
  });

  window.MANGO_GOAL = goal;
})();
