(function () {
  function ready(fn) {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", fn);
    } else {
      fn();
    }
  }

  function chevron(dir) {
    return '<svg class="ff-chevron ff-chevron--' + dir + '" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg>';
  }

  /* Site-Editor speichert den Hero oft ohne das HTML-Block-Menü. Dann fehlen
     Punkte und Pfeile, und der Slider darf nicht stillstehen. */
  function ensureNav(root) {
    var dotsWrap = root.querySelector("[data-fs-dots]");
    if (dotsWrap) {
      return dotsWrap;
    }
    var nav = document.createElement("div");
    nav.className = "fs-nav";
    var prev = document.createElement("button");
    prev.type = "button";
    prev.className = "slider-btn";
    prev.setAttribute("data-fs-prev", "");
    prev.setAttribute("aria-label", "Vorheriger Slide");
    prev.innerHTML = chevron("left");
    var next = document.createElement("button");
    next.type = "button";
    next.className = "slider-btn";
    next.setAttribute("data-fs-next", "");
    next.setAttribute("aria-label", "Nächster Slide");
    next.innerHTML = chevron("right");
    dotsWrap = document.createElement("div");
    dotsWrap.className = "fs-dots";
    dotsWrap.setAttribute("data-fs-dots", "");
    dotsWrap.setAttribute("role", "tablist");
    dotsWrap.setAttribute("aria-label", "Slides");
    nav.appendChild(prev);
    nav.appendChild(dotsWrap);
    nav.appendChild(next);
    root.appendChild(nav);
    return dotsWrap;
  }

  function initSlider(root) {
    var slides = Array.prototype.filter.call(root.querySelectorAll(".fs-slide"), function (slide) {
      return slide.closest(".fs-slider") === root;
    });
    if (!slides.length) return;

    var dotsWrap = ensureNav(root);
    var prev = root.querySelector("[data-fs-prev]");
    var next = root.querySelector("[data-fs-next]");

    var index = 0;
    slides.forEach(function (slide, i) {
      if (slide.classList.contains("is-active")) index = i;
    });
    var timer = null;
    var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    slides.forEach(function (_, i) {
      var dot = document.createElement("button");
      dot.type = "button";
      dot.className = "fs-dot" + (i === 0 ? " is-on" : "");
      dot.setAttribute("aria-label", "Slide " + (i + 1));
      dot.addEventListener("click", function () {
        go(i);
      });
      dotsWrap.appendChild(dot);
    });

    function go(i) {
      index = (i + slides.length) % slides.length;
      slides.forEach(function (slide, n) {
        var on = n === index;
        slide.classList.toggle("is-active", on);
        // Nur CSS steuert Sichtbarkeit — kein hidden-Attribut (Editor braucht alle Slides)
        slide.removeAttribute("hidden");
        slide.setAttribute("aria-hidden", on ? "false" : "true");
      });
      Array.prototype.forEach.call(dotsWrap.children, function (dot, n) {
        dot.classList.toggle("is-on", n === index);
      });
      restart();
    }

    function restart() {
      if (timer) window.clearInterval(timer);
      if (reduceMotion || slides.length < 2) return;
      timer = window.setInterval(function () {
        go(index + 1);
      }, 7000);
    }

    if (prev) {
      prev.addEventListener("click", function () {
        go(index - 1);
      });
    }
    if (next) {
      next.addEventListener("click", function () {
        go(index + 1);
      });
    }

    root.addEventListener("mouseenter", function () {
      if (timer) window.clearInterval(timer);
    });
    root.addEventListener("mouseleave", restart);

    document.addEventListener("keydown", function (e) {
      if (!root.matches(":hover") && document.activeElement && !root.contains(document.activeElement)) {
        return;
      }
      if (e.key === "ArrowLeft") go(index - 1);
      if (e.key === "ArrowRight") go(index + 1);
    });

    go(index);
  }

  ready(function () {
    if (document.body.classList.contains("block-editor-iframe__body")) {
      return;
    }

    Array.prototype.forEach.call(document.querySelectorAll(".fs-slider"), initSlider);
  });

  /* Trust-Strip: Inhalte einmal klonen für nahtlose Marquee (Editor bleibt bei Original-Blöcken). */
  ready(function () {
    if (document.body.classList.contains("block-editor-iframe__body")) {
      return;
    }

    document.querySelectorAll(".ff-pattern-trust .strip-track").forEach(function (track) {
      if (track.dataset.ffMarqueeCloned === "1") {
        return;
      }
      var kids = Array.prototype.slice.call(track.children);
      if (kids.length < 1) {
        return;
      }
      kids.forEach(function (el) {
        track.appendChild(el.cloneNode(true));
      });
      track.dataset.ffMarqueeCloned = "1";
    });
  });
})();
