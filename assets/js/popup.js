/**
 * Pop-up card (FairFlock → Pop-up).
 */
(function () {
  var cfg = window.fairflockPopup || {};
  var root = document.getElementById("ffPopup");
  if (!root) return;

  var dialog = root.querySelector(".ff-popup__dialog");
  var lastFocus = null;
  var FREQ_MS = { day: 864e5, week: 6048e5 };

  function store(kind) {
    try {
      return kind === "session" ? window.sessionStorage : window.localStorage;
    } catch (e) {
      return null;
    }
  }

  function storageKey(gen) {
    var g = gen == null ? cfg.gen : gen;
    return (cfg.key || "") + "_g" + String(g || 0);
  }

  function alreadySeen(gen) {
    var f = cfg.frequency;
    if (f === "always") return false;
    var s = store(f);
    if (!s) return false;
    var g = gen == null ? cfg.gen : gen;
    var at = parseInt(s.getItem(storageKey(g)) || "0", 10);
    if (!at && Number(g) === 0) {
      at = parseInt(s.getItem(cfg.key) || "0", 10);
    }
    if (!at) return false;
    if (f === "session") return true;
    return Date.now() - at < (FREQ_MS[f] || FREQ_MS.day);
  }

  function markSeen() {
    if (cfg.frequency === "always") return;
    var s = store(cfg.frequency);
    if (s) {
      try {
        s.setItem(storageKey(cfg.gen), String(Date.now()));
      } catch (e) {}
    }
  }

  function onKey(e) {
    if (e.key === "Escape") {
      close();
      return;
    }
    if (e.key !== "Tab" || !dialog) return;
    var focusables = dialog.querySelectorAll("a[href], button:not([disabled])");
    if (!focusables.length) return;
    var first = focusables[0];
    var last = focusables[focusables.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }

  function open() {
    lastFocus = document.activeElement;
    root.hidden = false;
    document.documentElement.classList.add("is-ff-popup-open");
    void root.offsetWidth;
    root.classList.add("is-open");
    if (dialog) dialog.focus({ preventScroll: true });
    document.addEventListener("keydown", onKey);
    markSeen();
  }

  function close() {
    root.classList.remove("is-open");
    document.documentElement.classList.remove("is-ff-popup-open");
    document.removeEventListener("keydown", onKey);
    window.setTimeout(function () {
      root.hidden = true;
    }, 300);
    if (lastFocus && typeof lastFocus.focus === "function") {
      lastFocus.focus({ preventScroll: true });
    }
  }

  root.addEventListener("click", function (e) {
    if (!e.target.closest("[data-ff-popup-close]")) return;
    e.preventDefault();
    close();
  });

  if (alreadySeen(cfg.gen)) return;
  window.setTimeout(open, cfg.delay || 0);
})();
