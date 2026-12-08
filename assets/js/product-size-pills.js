/**
 * Pegador-style size pills: boxes in one scrollable row for Woo variations.
 * Edge arrow indicators appear only when more sizes exist in that direction.
 *
 * Keeps the native <select> in sync (hidden) so WooCommerce variation JS still works.
 */
(function () {
	"use strict";

	var CHEV_PATH =
		'<path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/>';

	function chevron(dir) {
		return (
			'<svg class="ff-chevron ff-chevron--' +
			dir +
			'" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false">' +
			CHEV_PATH +
			"</svg>"
		);
	}

	function syncNav(shell) {
		var track = shell.querySelector("[data-ff-size-pills]");
		if (!track) {
			return;
		}
		var max = Math.max(0, track.scrollWidth - track.clientWidth);
		var left = track.scrollLeft;
		/* Etwas großzügiger: Subpixel + End-Padding/Spacer */
		var eps = 8;
		var canLeft = left > eps;
		var canRight = left < max - eps;
		shell.classList.toggle("is-at-start", !canLeft);
		shell.classList.toggle("is-at-end", !canRight);
		shell.classList.toggle("is-scrollable", max > eps);
		var prev = shell.querySelector(".ff-size-pills__nav.is-prev");
		var next = shell.querySelector(".ff-size-pills__nav.is-next");
		if (prev) {
			prev.hidden = !canLeft;
			prev.setAttribute("aria-hidden", canLeft ? "false" : "true");
		}
		if (next) {
			next.hidden = !canRight;
			next.setAttribute("aria-hidden", canRight ? "false" : "true");
		}
	}

	function scrollByDir(track, dir) {
		var step = Math.max(120, Math.round(track.clientWidth * 0.7));
		track.scrollBy({ left: dir === "prev" ? -step : step, behavior: "smooth" });
	}

	/**
	 * Wrap a pills track with edge arrow indicators (idempotent).
	 *
	 * @param {HTMLElement} track
	 */
	function enhanceTrack(track) {
		if (!track || track.getAttribute("data-ff-size-pills-nav") === "1") {
			return track.closest(".ff-size-pills-shell") || track;
		}
		var shell = document.createElement("div");
		shell.className = "ff-size-pills-shell is-at-start";
		track.parentNode.insertBefore(shell, track);
		shell.appendChild(track);

		var prev = document.createElement("button");
		prev.type = "button";
		prev.className = "ff-size-pills__nav is-prev";
		prev.setAttribute("aria-label", "Größen nach links");
		prev.innerHTML = chevron("left");
		prev.hidden = true;

		var next = document.createElement("button");
		next.type = "button";
		next.className = "ff-size-pills__nav is-next";
		next.setAttribute("aria-label", "Größen nach rechts");
		next.innerHTML = chevron("right");

		shell.insertBefore(prev, track);
		shell.appendChild(next);

		track.setAttribute("data-ff-size-pills-nav", "1");

		prev.addEventListener("click", function (e) {
			e.preventDefault();
			scrollByDir(track, "prev");
		});
		next.addEventListener("click", function (e) {
			e.preventDefault();
			scrollByDir(track, "next");
		});
		track.addEventListener("scroll", function () {
			syncNav(shell);
		}, { passive: true });

		window.addEventListener("resize", function () {
			syncNav(shell);
		});

		window.requestAnimationFrame(function () {
			syncNav(shell);
			window.setTimeout(function () {
				syncNav(shell);
			}, 80);
		});

		return shell;
	}

	function enhanceAll(root) {
		var scope = root || document;
		scope.querySelectorAll("[data-ff-size-pills]").forEach(enhanceTrack);
	}

	function buildPills(select) {
		if (!select || select.getAttribute("data-ff-size-pills-ready") === "1") {
			return;
		}
		var valueCell = select.closest(".value") || select.parentElement;
		if (!valueCell) {
			return;
		}

		var wrap = document.createElement("div");
		wrap.className = "ff-size-pills";
		wrap.setAttribute("data-ff-size-pills", "");
		wrap.setAttribute("role", "listbox");
		var labelledBy = select.getAttribute("id");
		if (labelledBy) {
			wrap.setAttribute("aria-labelledby", labelledBy);
		}

		function syncFromSelect() {
			var current = select.value;
			wrap.querySelectorAll(".ff-size-pill").forEach(function (btn) {
				var val = btn.getAttribute("data-ff-size-value") || "";
				var opt = null;
				for (var i = 0; i < select.options.length; i++) {
					if (select.options[i].value === val) {
						opt = select.options[i];
						break;
					}
				}
				var disabled = !opt || opt.disabled;
				var on = val === current && val !== "";
				btn.classList.toggle("is-selected", on);
				btn.classList.toggle("is-disabled", disabled);
				btn.setAttribute("aria-pressed", on ? "true" : "false");
				btn.setAttribute("aria-disabled", disabled ? "true" : "false");
				btn.disabled = disabled && !on;
			});
		}

		function rebuildButtons() {
			var values = [];
			Array.prototype.forEach.call(select.options, function (opt) {
				if (!opt.value) {
					return;
				}
				values.push(opt.value);
			});
			var existing = Array.prototype.map.call(
				wrap.querySelectorAll(".ff-size-pill"),
				function (btn) {
					return btn.getAttribute("data-ff-size-value") || "";
				}
			);
			var same =
				values.length === existing.length &&
				values.every(function (v, i) {
					return v === existing[i];
				});
			if (!same) {
				wrap.innerHTML = "";
				Array.prototype.forEach.call(select.options, function (opt) {
					if (!opt.value) {
						return;
					}
					var btn = document.createElement("button");
					btn.type = "button";
					btn.className = "ff-size-pill";
					btn.setAttribute("role", "option");
					btn.setAttribute("data-ff-size-value", opt.value);
					btn.textContent = (opt.textContent || opt.value).trim();
					btn.addEventListener("click", function (e) {
						e.preventDefault();
						if (btn.classList.contains("is-disabled")) {
							return;
						}
						select.value = opt.value;
						select.dispatchEvent(new Event("change", { bubbles: true }));
						syncFromSelect();
					});
					wrap.appendChild(btn);
				});
			}
			syncFromSelect();
			var shell = wrap.closest(".ff-size-pills-shell");
			if (shell) {
				syncNav(shell);
			}
		}

		select.classList.add("ff-size-select--pills");
		select.setAttribute("data-ff-size-pills-ready", "1");
		select.setAttribute("tabindex", "-1");
		select.setAttribute("aria-hidden", "true");
		valueCell.insertBefore(wrap, select);

		rebuildButtons();
		enhanceTrack(wrap);

		select.addEventListener("change", syncFromSelect);

		var mo = new MutationObserver(function () {
			rebuildButtons();
		});
		mo.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ["disabled"] });

		if (window.jQuery) {
			window.jQuery(select.form || document.body).on(
				"woocommerce_update_variation_values show_variation hide_variation reset_data",
				function () {
					window.setTimeout(rebuildButtons, 0);
				}
			);
		}
	}

	function enhanceSelects(root) {
		var scope = root || document;
		scope.querySelectorAll("form.variations_form select, form.cart select[name^=attribute_]").forEach(buildPills);
	}

	function boot() {
		enhanceSelects(document);
		enhanceAll(document);
		document.addEventListener("ff-product-ready", function () {
			enhanceSelects(document);
			enhanceAll(document);
		});
	}

	window.fairflockEnhanceSizePills = enhanceAll;

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", boot);
	} else {
		boot();
	}
})();
