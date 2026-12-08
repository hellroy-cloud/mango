(function () {
  var KEY = "mango_bookings";
  var SESSION = "mango_admin";

  function uid() {
    return Date.now().toString(16) + Math.random().toString(16).slice(2);
  }

  function read() {
    try {
      var parsed = JSON.parse(localStorage.getItem(KEY) || '{"bookings":[]}');
      return Array.isArray(parsed.bookings) ? parsed.bookings : [];
    } catch (e) {
      return [];
    }
  }

  function write(bookings) {
    localStorage.setItem(KEY, JSON.stringify({ bookings: bookings }));
  }

  function add(data) {
    var now = new Date().toISOString();
    var booking = {
      id: uid(),
      name: data.name || "",
      phone: data.phone || "",
      email: data.email || "",
      service: data.service || "",
      specialist: data.specialist || "",
      date: data.date || "",
      time: data.time || "",
      duration: Number(data.duration) || 60,
      source: data.source || "site",
      message: data.message || "",
      status: data.status || "new",
      createdAt: now,
      updatedAt: now,
    };
    var list = read();
    list.unshift(booking);
    write(list);
    return booking;
  }

  function update(id, patch) {
    var list = read();
    var found = null;
    for (var i = 0; i < list.length; i++) {
      if (list[i].id === id) {
        for (var key in patch) {
          if (Object.prototype.hasOwnProperty.call(patch, key) && key !== "id") {
            list[i][key] = patch[key];
          }
        }
        list[i].updatedAt = new Date().toISOString();
        found = list[i];
        break;
      }
    }
    if (found) write(list);
    return found;
  }

  function remove(id) {
    var list = read().filter(function (item) {
      return item.id !== id;
    });
    write(list);
  }

  function isAdmin() {
    return sessionStorage.getItem(SESSION) === "1";
  }

  function login(username, password) {
    var cfg = window.MANGO || {};
    var user = cfg.adminUsername || "admin";
    var pass = cfg.adminPassword || "change-me";
    if (username === user && password === pass) {
      sessionStorage.setItem(SESSION, "1");
      return true;
    }
    return false;
  }

  function logout() {
    sessionStorage.removeItem(SESSION);
  }

  window.MangoStore = {
    read: read,
    add: add,
    update: update,
    remove: remove,
    isAdmin: isAdmin,
    login: login,
    logout: logout,
  };
})();
