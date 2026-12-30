/**
 * Countdown pop-up (FairFlock → Pop-up).
 * Close (✕ / Escape / backdrop) only after CLOSE_LOCK_MS visible.
 */
(function () {
  var cfg = window.fairflockPopup || {};
  var root = document.getElementById("ffPopup");
  if (!root || !cfg.end) return;

  var dialog = root.querySelector(".ff-popup__dialog");
  var countdown = root.querySelector(".ff-popup__countdown");
  var done = root.querySelector(".ff-popup__done");
  var closeBtn = root.querySelector(".ff-popup__close");
  var backdrop = root.querySelector(".ff-popup__backdrop");
  var nums = {};
  Array.prototype.forEach.call(root.querySelectorAll("[data-ff-unit]"), function (el) {
    nums[el.getAttribute("data-ff-unit")] = el;
  });

  /* Server clock is the reference — visitor clocks may be off. */
  var skew = cfg.now ? cfg.now - Date.now() : 0;
  var timer = null;
  var lastFocus = null;
  var FREQ_MS = { day: 864e5, week: 6048e5 };
  var CLOSE_LOCK_MS = 3000;
  var openedAt = 0;
  var closeUnlockTimer = null;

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

  function pad(n) {
    return n < 10 ? "0" + n : String(n);
  }

  function tick() {
    var left = Math.max(0, cfg.end - (Date.now() + skew));
    var sec = Math.floor(left / 1000);
    var parts = {
      days: Math.floor(sec / 86400),
      hours: Math.floor((sec % 86400) / 3600),
      minutes: Math.floor((sec % 3600) / 60),
      seconds: sec % 60
    };
    Object.keys(parts).forEach(function (k) {
      if (nums[k]) nums[k].textContent = k === "days" ? String(parts[k]) : pad(parts[k]);
    });
    if (left <= 0) {
      if (timer) window.clearInterval(timer);
      timer = null;
      if (countdown) countdown.hidden = true;
      if (done) done.hidden = false;
    }
    return left;
  }

  function isCloseLocked() {
    if (!root.classList.contains("is-open")) return false;
    if (root.classList.contains("is-ff-close-locked")) return true;
    return openedAt > 0 && Date.now() - openedAt < CLOSE_LOCK_MS;
  }

  function setCloseLocked(locked) {
    root.classList.toggle("is-ff-close-locked", !!locked);
    if (closeBtn) {
      closeBtn.classList.toggle("is-ff-close-locked", !!locked);
      closeBtn.setAttribute("aria-disabled", locked ? "true" : "false");
      if (locked) {
        closeBtn.setAttribute("tabindex", "-1");
      } else {
        closeBtn.removeAttribute("tabindex");
      }
    }
    if (backdrop) {
      backdrop.style.pointerEvents = locked ? "none" : "";
    }
  }

  function armCloseLock() {
    openedAt = Date.now();
    setCloseLocked(true);
    if (closeUnlockTimer) {
      window.clearTimeout(closeUnlockTimer);
    }
    closeUnlockTimer = window.setTimeout(function () {
      closeUnlockTimer = null;
      if (root.classList.contains("is-open")) {
        setCloseLocked(false);
      }
    }, CLOSE_LOCK_MS);
  }

  function onKey(e) {
    if (e.key === "Escape") {
      if (isCloseLocked()) {
        e.preventDefault();
        return;
      }
      close();
      return;
    }
    if (e.key !== "Tab") return;
    var focusables = dialog.querySelectorAll(
      "a[href], button:not([disabled]):not([aria-disabled='true'])"
    );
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
    armCloseLock();
    dialog.focus({ preventScroll: true });
    document.addEventListener("keydown", onKey);
    markSeen();
    tick();
    if (!timer) timer = window.setInterval(tick, 1000);
  }

  function close() {
    if (isCloseLocked()) return;
    if (closeUnlockTimer) {
      window.clearTimeout(closeUnlockTimer);
      closeUnlockTimer = null;
    }
    openedAt = 0;
    setCloseLocked(false);
    root.classList.remove("is-open");
    document.documentElement.classList.remove("is-ff-popup-open");
    document.removeEventListener("keydown", onKey);
    if (timer) window.clearInterval(timer);
    timer = null;
    window.setTimeout(function () {
      root.hidden = true;
    }, 300);
    if (lastFocus && typeof lastFocus.focus === "function") {
      lastFocus.focus({ preventScroll: true });
    }
  }

  root.addEventListener(
    "pointerdown",
    function (e) {
      if (!isCloseLocked()) return;
      if (e.target.closest("[data-ff-popup-close]")) {
        e.preventDefault();
        e.stopPropagation();
      }
    },
    true
  );

  root.addEventListener("click", function (e) {
    if (!e.target.closest("[data-ff-popup-close]")) return;
    e.preventDefault();
    if (isCloseLocked()) return;
    close();
  });

  function begin() {
    if (tick() <= 0 && cfg.afterEnd === "hide") return;
    if (!alreadySeen(cfg.gen)) {
      window.setTimeout(open, cfg.delay || 0);
      return;
    }
    if (!cfg.genUrl) return;
    fetch(cfg.genUrl, {
      method: "POST",
      credentials: "same-origin",
      cache: "no-store",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: "action=fairflock_popup_generation"
    })
      .then(function (r) {
        return r.json();
      })
      .then(function (d) {
        var g = d && d.success && d.data ? d.data.g : null;
        if (g == null) return;
        cfg.gen = g;
        if (alreadySeen(g)) return;
        window.setTimeout(open, cfg.delay || 0);
      })
      .catch(function () {});
  }

  begin();
})();
