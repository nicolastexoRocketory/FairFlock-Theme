/**
 * Shop category filter: hierarchical tree (indent + collapse) on WC checkbox lists.
 *
 * WooCommerce SSR-renders only the first 15 options and hides the rest behind
 * “Show more”. We expand that list and keep every branch open by default.
 */
(function () {
	var ROOT = ".ff-shop__cat-tree, .ff-shop__filter-cats .wc-block-product-filter-checkbox-list";

	function parseContext(el) {
		var raw = el.getAttribute("data-wp-context");
		if (!raw) {
			return null;
		}
		try {
			return JSON.parse(raw);
		} catch (e) {
			return null;
		}
	}

	/**
	 * Reveal every checkbox item (WC caps SSR at 15 until showAll / isExpanded).
	 */
	function forceShowAllItems(root) {
		if (!root) {
			return;
		}

		var ctx = parseContext(root);
		if (ctx && !(Number(ctx.displayLimit) >= 999)) {
			ctx.displayLimit = 999;
			try {
				root.setAttribute("data-wp-context", JSON.stringify(ctx));
			} catch (e) {
				/* ignore */
			}
		}

		/*
		 * WC SSR-paints only 15 items. Clicking “Show more” runs actions.showAll
		 * (isExpanded=true) so the each-template adds the rest. Do not pre-set
		 * isExpanded in markup — that hides the button without painting overflow.
		 */
		var btn = root.querySelector(
			".wc-block-product-filter-checkbox-list__show-more-button, button.wc-block-product-filter-checkbox-list__show-more"
		);
		var btnNeedsClick =
			btn &&
			!btn.hidden &&
			btn.getAttribute("hidden") === null &&
			btn.getAttribute("aria-hidden") !== "true";
		if (btnNeedsClick) {
			try {
				btn.click();
			} catch (e) {
				/* Interactivity may not be ready yet; scan() retries. */
			}
		}

		Array.prototype.forEach.call(
			root.querySelectorAll(".wc-block-product-filter-checkbox-list__item[hidden]"),
			function (el) {
				el.hidden = false;
				el.removeAttribute("hidden");
				if (el.classList) {
					el.classList.remove("is-ff-cat-collapsed");
				}
				el.setAttribute("aria-hidden", "false");
			}
		);

		btn = root.querySelector(
			".wc-block-product-filter-checkbox-list__show-more-button, button.wc-block-product-filter-checkbox-list__show-more"
		);
		var itemCount = root.querySelectorAll(
			".wc-block-product-filter-checkbox-list__items > .wc-block-product-filter-checkbox-list__item"
		).length;
		var expanded =
			(!btn ||
				btn.hidden ||
				btn.getAttribute("hidden") !== null ||
				btn.getAttribute("aria-hidden") === "true") &&
			itemCount > 15;
		if (!btn && itemCount > 0) {
			/* No overflow control — list was already complete. */
			expanded = true;
		}
		if (expanded) {
			root.setAttribute("data-ff-cats-expanded", "1");
			var more = root.querySelector(".wc-block-product-filter-checkbox-list__show-more");
			if (more) {
				more.hidden = true;
			}
		}
	}

	function paintItem(el) {
		var ctx = parseContext(el);
		var item = ctx && ctx.item ? ctx.item : null;
		var depth = 0;
		var termId = 0;
		var parent = 0;

		if (item) {
			depth = item.depth ? Number(item.depth) : 0;
			termId = item.termId ? Number(item.termId) : 0;
			parent = item.parent ? Number(item.parent) : 0;
		} else {
			depth = Number(el.getAttribute("data-ff-depth") || 0);
			termId = Number(el.getAttribute("data-ff-term-id") || 0);
			parent = Number(el.getAttribute("data-ff-parent") || 0);
		}

		if (!Number.isFinite(depth) || depth < 0) {
			depth = 0;
		}

		el.classList.add("ff-shop__cat-tree-item");
		el.style.setProperty("--ff-cat-depth", String(depth));
		Array.prototype.slice.call(el.classList).forEach(function (c) {
			if (c.indexOf("has-depth-") === 0) {
				el.classList.remove(c);
			}
		});
		if (depth > 0) {
			el.classList.add("has-depth-" + Math.min(depth, 8));
		}
		el.setAttribute("data-ff-depth", String(depth));
		if (termId) {
			el.setAttribute("data-ff-term-id", String(termId));
		}
		if (parent) {
			el.setAttribute("data-ff-parent", String(parent));
		}
	}

	function childItems(root, termId) {
		return Array.prototype.filter.call(
			root.querySelectorAll(".ff-shop__cat-tree-item[data-ff-parent]"),
			function (el) {
				return Number(el.getAttribute("data-ff-parent")) === termId;
			}
		);
	}

	function setBranchCollapsed(root, termId, collapsed) {
		childItems(root, termId).forEach(function (child) {
			/* Prefer class over [hidden]: WC Interactivity binds hidden, and
			 * our flex display would ignore the UA [hidden] rule anyway. */
			child.classList.toggle("is-ff-cat-collapsed", collapsed);
			child.setAttribute("aria-hidden", collapsed ? "true" : "false");
			var childId = Number(child.getAttribute("data-ff-term-id") || 0);
			if (!childId) {
				return;
			}
			var toggle = child.querySelector(".ff-shop__cat-tree-toggle");
			if (collapsed) {
				setBranchCollapsed(root, childId, true);
			} else if (toggle && toggle.getAttribute("aria-expanded") === "false") {
				setBranchCollapsed(root, childId, true);
			} else {
				setBranchCollapsed(root, childId, false);
			}
		});
	}

	function ensureToggle(root, el) {
		var termId = Number(el.getAttribute("data-ff-term-id") || 0);
		if (!termId || childItems(root, termId).length === 0) {
			var stale = el.querySelector(":scope > .ff-shop__cat-tree-toggle");
			if (stale) {
				stale.remove();
			}
			el.classList.remove("has-ff-cat-children");
			return;
		}

		el.classList.add("has-ff-cat-children");
		var label = el.querySelector(":scope > .wc-block-product-filter-checkbox-list__label");
		if (!label) {
			return;
		}

		var btn = el.querySelector(":scope > .ff-shop__cat-tree-toggle");
		if (!btn) {
			btn = document.createElement("button");
			btn.type = "button";
			btn.className = "ff-shop__cat-tree-toggle";
			btn.setAttribute("aria-expanded", "true");
			btn.setAttribute("aria-label", "Unterkategorien");
			btn.innerHTML = '<span class="ff-shop__cat-tree-toggle-icon" aria-hidden="true"></span>';
			el.insertBefore(btn, label);
			btn.addEventListener("click", function (event) {
				event.preventDefault();
				event.stopPropagation();
				var open = btn.getAttribute("aria-expanded") !== "false";
				btn.setAttribute("aria-expanded", open ? "false" : "true");
				el.classList.toggle("is-ff-cat-branch-closed", open);
				setBranchCollapsed(root, termId, open);
			});
		} else if (btn.getAttribute("aria-expanded") !== "false") {
			/* Keep branches open when the list re-hydrates. */
			btn.setAttribute("aria-expanded", "true");
			el.classList.remove("is-ff-cat-branch-closed");
			setBranchCollapsed(root, termId, false);
		}
	}

	function enhance(root) {
		if (!root || root.getAttribute("data-ff-cat-tree") === "1") {
			/* Still re-paint after WC interactivity updates. */
		} else {
			root.classList.add("ff-shop__cat-tree");
			root.setAttribute("data-ff-cat-tree", "1");
		}

		forceShowAllItems(root);

		var items = root.querySelectorAll(".wc-block-product-filter-checkbox-list__item");
		Array.prototype.forEach.call(items, paintItem);
		Array.prototype.forEach.call(root.querySelectorAll(".ff-shop__cat-tree-item"), function (el) {
			ensureToggle(root, el);
		});
	}

	function scan(scope) {
		var roots = (scope || document).querySelectorAll(ROOT);
		Array.prototype.forEach.call(roots, enhance);
	}

	function ready(fn) {
		if (document.readyState === "loading") {
			document.addEventListener("DOMContentLoaded", fn);
		} else {
			fn();
		}
	}

	ready(function () {
		scan();
		/* WC Interactivity hydrates after DOMContentLoaded — retry briefly. */
		var tries = 0;
		var timer = window.setInterval(function () {
			tries += 1;
			scan();
			if (tries >= 20) {
				window.clearInterval(timer);
			}
		}, 150);

		var observer = new MutationObserver(function (mutations) {
			var needs = false;
			mutations.forEach(function (m) {
				if (m.addedNodes && m.addedNodes.length) {
					needs = true;
				}
			});
			if (needs) {
				scan();
			}
		});
		observer.observe(document.body, { childList: true, subtree: true });
	});
})();
