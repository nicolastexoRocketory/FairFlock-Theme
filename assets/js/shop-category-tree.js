/**
 * Shop category nav: collapse/expand branches on the full category link tree.
 *
 * Categories are rendered server-side as links (not WC checkboxes). This script
 * only wires the chevron toggles.
 */
(function () {
	var ROOT = ".ff-shop__cat-nav, .ff-shop__cat-tree[data-ff-cat-tree='1']";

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
			var toggle = child.querySelector(":scope > .ff-shop__cat-tree-toggle");
			if (collapsed) {
				setBranchCollapsed(root, childId, true);
			} else if (toggle && toggle.getAttribute("aria-expanded") === "false") {
				setBranchCollapsed(root, childId, true);
			} else {
				setBranchCollapsed(root, childId, false);
			}
		});
	}

	function bindToggle(root, btn) {
		if (!btn || btn.dataset.ffCatToggleBound === "1") {
			return;
		}
		btn.dataset.ffCatToggleBound = "1";
		btn.addEventListener("click", function (event) {
			event.preventDefault();
			event.stopPropagation();
			var item = btn.closest(".ff-shop__cat-tree-item");
			var termId = item ? Number(item.getAttribute("data-ff-term-id") || 0) : 0;
			if (!termId) {
				return;
			}
			var open = btn.getAttribute("aria-expanded") !== "false";
			btn.setAttribute("aria-expanded", open ? "false" : "true");
			if (item) {
				item.classList.toggle("is-ff-cat-branch-closed", open);
			}
			setBranchCollapsed(root, termId, open);
		});
	}

	function collapseAll(root) {
		Array.prototype.forEach.call(
			root.querySelectorAll(".ff-shop__cat-tree-item.has-ff-cat-children"),
			function (item) {
				var termId = Number(item.getAttribute("data-ff-term-id") || 0);
				var btn = item.querySelector(":scope > .ff-shop__cat-tree-toggle");
				if (btn) {
					btn.setAttribute("aria-expanded", "false");
				}
				item.classList.add("is-ff-cat-branch-closed");
				if (termId) {
					setBranchCollapsed(root, termId, true);
				}
			}
		);
		root.setAttribute("data-ff-cats-expanded", "0");
	}

	function enhance(root) {
		if (!root || root.dataset.ffCatNavReady === "1") {
			return;
		}
		root.dataset.ffCatNavReady = "1";
		root.classList.add("ff-shop__cat-tree");
		Array.prototype.forEach.call(
			root.querySelectorAll(".ff-shop__cat-tree-toggle"),
			function (btn) {
				bindToggle(root, btn);
			}
		);
		/* Standard: alle Zweige eingeklappt (auch nach Client-Navigation). */
		collapseAll(root);
	}

	function scan(scope) {
		Array.prototype.forEach.call((scope || document).querySelectorAll(ROOT), enhance);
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
		if (typeof MutationObserver !== "undefined") {
			var timer = 0;
			var observer = new MutationObserver(function () {
				window.clearTimeout(timer);
				timer = window.setTimeout(function () {
					scan();
				}, 50);
			});
			observer.observe(document.body, { childList: true, subtree: true });
		}
	});
})();
