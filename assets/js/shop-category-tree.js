/**
 * Shop category filter: hierarchical tree (indent + collapse) on WC checkbox lists.
 *
 * WooCommerce SSR-renders only the first 15 options and hides the rest behind
 * “Show more”. After client navigations, item context often loses depth/parent —
 * we rebuild hierarchy from the taxonomy items array + a localized term map.
 */
(function () {
	var ROOT = ".ff-shop__cat-tree, .ff-shop__filter-cats .wc-block-product-filter-checkbox-list";
	var scanTimer = 0;

	function catalog() {
		return window.ffShopCatTree && typeof window.ffShopCatTree === "object"
			? window.ffShopCatTree
			: { parents: {}, slugs: {} };
	}

	function parseContext(el) {
		if (!el || !el.getAttribute) {
			return null;
		}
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

	function depthFromParents(termId, parents) {
		var depth = 0;
		var id = Number(termId) || 0;
		var seen = {};
		while (id && parents[String(id)] && !seen[id]) {
			seen[id] = true;
			id = Number(parents[String(id)]) || 0;
			if (!id) {
				break;
			}
			depth += 1;
			if (depth > 12) {
				break;
			}
		}
		return depth;
	}

	/**
	 * Index of termId/value → {termId,parent,depth} from taxonomy block context.
	 */
	function itemsIndex(root) {
		var byTerm = {};
		var byValue = {};
		var host =
			root.closest(".ff-shop__filter-cats, .wp-block-woocommerce-product-filter-taxonomy, [data-taxonomy='product_cat']") ||
			root.parentElement;
		var ctx = null;
		var el = host;
		var hops = 0;
		while (el && hops < 6) {
			ctx = parseContext(el);
			if (ctx && Array.isArray(ctx.items) && ctx.items.length) {
				break;
			}
			ctx = null;
			el = el.parentElement;
			hops += 1;
		}
		if (ctx && Array.isArray(ctx.items)) {
			ctx.items.forEach(function (item) {
				if (!item || typeof item !== "object") {
					return;
				}
				var termId = item.termId ? Number(item.termId) : 0;
				var parent = item.parent ? Number(item.parent) : 0;
				var depth =
					item.depth !== undefined && item.depth !== null && item.depth !== ""
						? Number(item.depth)
						: NaN;
				var value = item.value ? String(item.value) : "";
				var row = { termId: termId, parent: parent, depth: depth, value: value };
				if (termId) {
					byTerm[termId] = row;
				}
				if (value) {
					byValue[value] = row;
				}
			});
		}
		return { byTerm: byTerm, byValue: byValue };
	}

	function resolveItemMeta(el, index) {
		var cat = catalog();
		var parents = cat.parents || {};
		var slugs = cat.slugs || {};
		var ctx = parseContext(el);
		var item = ctx && ctx.item ? ctx.item : null;
		var termId = 0;
		var parent = 0;
		var depth = NaN;
		var value = "";

		if (item) {
			termId = item.termId ? Number(item.termId) : 0;
			parent = item.parent ? Number(item.parent) : 0;
			value = item.value ? String(item.value) : "";
			if (item.depth !== undefined && item.depth !== null && item.depth !== "") {
				depth = Number(item.depth);
			}
		}

		if (!termId) {
			termId = Number(el.getAttribute("data-ff-term-id") || 0);
		}
		if (!value) {
			var input = el.querySelector("input[type='checkbox'][value], input[value]");
			if (input && input.value) {
				value = String(input.value);
			}
		}
		if (!termId && value && slugs[value]) {
			termId = Number(slugs[value]) || 0;
		}

		var fromIndex =
			(termId && index.byTerm[termId]) || (value && index.byValue[value]) || null;
		if (fromIndex) {
			if (!termId && fromIndex.termId) {
				termId = fromIndex.termId;
			}
			if (!parent && fromIndex.parent) {
				parent = fromIndex.parent;
			}
			if (!Number.isFinite(depth) && Number.isFinite(fromIndex.depth)) {
				depth = fromIndex.depth;
			}
			if (!value && fromIndex.value) {
				value = fromIndex.value;
			}
		}

		if (!parent && termId && parents[String(termId)] !== undefined) {
			parent = Number(parents[String(termId)]) || 0;
		}
		if (!Number.isFinite(depth) || depth < 0) {
			depth = termId ? depthFromParents(termId, parents) : Number(el.getAttribute("data-ff-depth") || 0);
		}
		if (!Number.isFinite(depth) || depth < 0) {
			depth = 0;
		}

		return { termId: termId, parent: parent, depth: depth, value: value };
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

	function paintItem(el, index) {
		var meta = resolveItemMeta(el, index);
		var depth = meta.depth;
		var termId = meta.termId;
		var parent = meta.parent;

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
		} else {
			el.removeAttribute("data-ff-term-id");
		}
		if (parent) {
			el.setAttribute("data-ff-parent", String(parent));
		} else {
			el.removeAttribute("data-ff-parent");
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
			btn.setAttribute("aria-expanded", "true");
			el.classList.remove("is-ff-cat-branch-closed");
			setBranchCollapsed(root, termId, false);
		}
	}

	function enhance(root) {
		if (!root) {
			return;
		}
		if (root.getAttribute("data-ff-cat-tree") !== "1") {
			root.classList.add("ff-shop__cat-tree");
			root.setAttribute("data-ff-cat-tree", "1");
		}

		forceShowAllItems(root);

		var index = itemsIndex(root);
		var items = root.querySelectorAll(".wc-block-product-filter-checkbox-list__item");
		Array.prototype.forEach.call(items, function (el) {
			paintItem(el, index);
		});
		Array.prototype.forEach.call(root.querySelectorAll(".ff-shop__cat-tree-item"), function (el) {
			ensureToggle(root, el);
		});
	}

	function scan(scope) {
		var roots = (scope || document).querySelectorAll(ROOT);
		Array.prototype.forEach.call(roots, enhance);
	}

	function scheduleScan() {
		window.clearTimeout(scanTimer);
		scanTimer = window.setTimeout(function () {
			scan();
		}, 50);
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
		var tries = 0;
		var timer = window.setInterval(function () {
			tries += 1;
			scan();
			if (tries >= 24) {
				window.clearInterval(timer);
			}
		}, 150);

		if (typeof MutationObserver !== "undefined") {
			var observer = new MutationObserver(function () {
				scheduleScan();
			});
			observer.observe(document.body, {
				childList: true,
				subtree: true,
				attributes: true,
				attributeFilter: ["data-wp-context", "hidden", "class"],
			});
		}

		/* WC Blocks / Interactivity client navigations */
		window.addEventListener("popstate", scheduleScan);
		window.addEventListener("pageshow", scheduleScan);
		document.addEventListener(
			"click",
			function (e) {
				var t = e.target;
				if (!t || !t.closest) {
					return;
				}
				if (
					t.closest(
						".wc-block-product-filter-checkbox-list__label, .wc-block-product-filters__apply, .wc-block-product-filter-clear-button, a[href]"
					)
				) {
					window.setTimeout(scheduleScan, 100);
					window.setTimeout(scheduleScan, 400);
					window.setTimeout(scheduleScan, 1000);
				}
			},
			true
		);
	});
})();
