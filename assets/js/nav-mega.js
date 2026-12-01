/**
 * Opt-in Mega menu: opens editable template-part panel under the header.
 *
 * Desktop: Navigation item with block style “Mega” (is-style-ff-mega) on hover.
 * Mobile/Tablet (≤960px): Burger opens the same panel as the menu (no drill menu).
 * Content: Template part “Mega-Menü” (.ff-mega-panel-slot) — moved to <body>
 * so fixed positioning is viewport-relative.
 * Motion: desktop dropdown fade/slide; burger panel slides in from the left (90% width).
 */
(function () {
	var MQ = "(min-width: 961px)";
	var CLOSE_MS = 180;
	var ANIM_MS = 320;
	var closeTimer = null;
	var animTimer = null;
	var openItem = null;
	/** 'hover' = desktop nav trigger; 'panel' = burger / programmatic */
	var openMode = null;

	function ready(fn) {
		if (document.readyState === "loading") {
			document.addEventListener("DOMContentLoaded", fn);
		} else {
			fn();
		}
	}

	function isDesktop() {
		return window.matchMedia(MQ).matches;
	}

	function headerRoot() {
		return document.querySelector(".ff-header");
	}

	function headerBar() {
		var header = headerRoot();
		return (header && header.querySelector(".ff-header__bar")) || header;
	}

	function panelSlot() {
		return document.querySelector(".ff-mega-panel-slot");
	}

	function megaItems() {
		return Array.prototype.slice.call(
			document.querySelectorAll(
				".ff-header__nav .wp-block-navigation-submenu.is-style-ff-mega, .ff-header__nav .wp-block-navigation-item.is-style-ff-mega"
			)
		);
	}

	function clearCloseTimer() {
		if (closeTimer) {
			window.clearTimeout(closeTimer);
			closeTimer = null;
		}
	}

	function clearAnimTimer() {
		if (animTimer) {
			window.clearTimeout(animTimer);
			animTimer = null;
		}
	}

	function clearInlineBox(slot) {
		if (!slot) {
			return;
		}
		["left", "right", "top", "width", "max-width", "transform"].forEach(function (prop) {
			slot.style.removeProperty(prop);
		});
	}

	function setPanelBodyClass(on) {
		document.body.classList.toggle("is-ff-menu-open", !!on);
	}

	/**
	 * Escape header transform containing-block (same pattern as cart drawer).
	 */
	function ensureSlotOnBody(slot) {
		if (!slot || slot.parentElement === document.body) {
			return slot;
		}
		document.body.appendChild(slot);
		return slot;
	}

	function paintMegaSlotBackground(slot) {
		if (!slot) {
			return;
		}
		var fullBleed =
			openMode === "panel" ||
			!isDesktop() ||
			document.body.classList.contains("ff-nav-compact");
		if (!fullBleed) {
			slot.style.backgroundColor = "";
			return;
		}
		var panel = slot.querySelector(".ff-mega-panel");
		if (!panel) {
			return;
		}
		/* Match the Site-Editor panel color so overscroll never shows the page behind. */
		slot.style.backgroundColor = window.getComputedStyle(panel).backgroundColor;
	}

	function positionSlot(slot) {
		var bar = headerBar();
		if (!slot || !bar) {
			return;
		}

		var rect = bar.getBoundingClientRect();
		/* -1px overlap kills hairline gaps under the bar */
		var top = Math.max(0, Math.round(rect.bottom) - 1);
		slot.style.setProperty("top", top + "px", "important");
		slot.style.setProperty("--ff-mega-top", top + "px");

		/* Burger / compact desktop: drawer under the bar (panel slides in via CSS) */
		var fullBleed =
			openMode === "panel" ||
			!isDesktop() ||
			document.body.classList.contains("ff-nav-compact");
		if (fullBleed) {
			slot.style.setProperty("left", "0", "important");
			slot.style.setProperty("right", "0", "important");
			slot.style.setProperty("width", "100%", "important");
			slot.style.setProperty("max-width", "none", "important");
			slot.style.setProperty(
				"max-height",
				"calc(100dvh - " + top + "px)",
				"important"
			);
			/* Dim backdrop comes from CSS — don't paint solid panel color on the slot */
			slot.style.backgroundColor = "";
			layoutOpenCategoryKids();
		} else {
			slot.style.removeProperty("left");
			slot.style.removeProperty("right");
			slot.style.removeProperty("width");
			slot.style.removeProperty("max-width");
			/* Cap desktop mega so left category column can scroll inside the viewport */
			slot.style.setProperty(
				"max-height",
				"calc(100dvh - " + top + "px)",
				"important"
			);
			slot.style.setProperty("overflow-x", "hidden");
			slot.style.setProperty("overflow-y", "auto");
			slot.style.backgroundColor = "";
		}
		/* transform is owned by CSS animation — do not clear while open */
		if (isDesktop()) {
			Array.prototype.forEach.call(
				document.querySelectorAll(".ff-mega-list--parents .ff-mega-list__tree"),
				function (tree) {
					syncCategoryTreeHeight(tree);
				}
			);
		}
	}

	function isMegaOpen() {
		var slot = panelSlot();
		return !!(
			slot &&
			(slot.classList.contains("is-open") || slot.classList.contains("is-closing"))
		);
	}

	/**
	 * @param {Element|null} item
	 * @param {{ force?: boolean }} [opts] force=true opens on mobile (burger)
	 */
	function openMega(item, opts) {
		opts = opts || {};
		var force = opts.force === true;
		clearCloseTimer();
		clearAnimTimer();
		var slot = ensureSlotOnBody(panelSlot());
		if (!slot) {
			return;
		}
		if (!force && !isDesktop()) {
			return;
		}

		/* Suche weicht dem Mega-Menü — Nav bleibt hoverbar während die Suche offen ist. */
		if (typeof window.fairflockCloseSearch === "function") {
			window.fairflockCloseSearch();
		}

		openMode = force ? "panel" : "hover";
		openItem = item || openItem;
		slot.classList.remove("is-closing");
		document.documentElement.classList.add("is-ff-mega-open");
		if (openMode === "panel") {
			slot.classList.add("is-ff-mega-drawer");
			setPanelBodyClass(true);
		} else {
			slot.classList.remove("is-ff-mega-drawer");
		}
		positionSlot(slot);

		/* Force reflow so re-open still animates after a fast close */
		if (!slot.classList.contains("is-open")) {
			void slot.offsetWidth;
			slot.classList.add("is-open");
		}

		slot.setAttribute("aria-hidden", "false");
		if (openItem) {
			megaItems().forEach(function (el) {
				if (el !== openItem) {
					el.classList.remove("is-ff-mega-active");
					el.setAttribute("aria-expanded", "false");
				}
			});
			openItem.classList.add("is-ff-mega-active");
			openItem.setAttribute("aria-expanded", "true");
		}
		openDefaultCategoryFlyout();
	}

	function finishClose(slot) {
		if (!slot) {
			return;
		}
		slot.classList.remove("is-closing");
		slot.classList.remove("is-open");
		slot.classList.remove("is-ff-mega-drawer");
		slot.setAttribute("aria-hidden", "true");
		clearInlineBox(slot);
	}

	function syncMegaDrillClass() {
		var open = !isDesktop() && !!document.querySelector(".ff-mega-list--parents .ff-mega-list__branch.is-ff-open");
		document.documentElement.classList.toggle("is-ff-mega-drill", open);
	}

	function clearCategoryKidsPanel(kids) {
		if (!kids) {
			return;
		}
		[
			"backgroundColor",
			"color",
			"padding",
			"paddingTop",
			"paddingBottom",
			"paddingLeft",
			"paddingRight",
			"top",
			"left",
			"width",
			"maxWidth",
			"height",
			"right",
			"bottom",
			"zIndex",
			"overflow",
		].forEach(function (prop) {
			kids.style[prop] = "";
		});
		kids.scrollTop = 0;
	}

	function bindKidsOverscrollLock(kids) {
		if (!kids || kids.getAttribute("data-ff-overscroll-bound") === "1") {
			return;
		}
		kids.setAttribute("data-ff-overscroll-bound", "1");
		var startY = 0;
		kids.addEventListener(
			"touchstart",
			function (event) {
				if (!event.touches || !event.touches.length) {
					return;
				}
				startY = event.touches[0].clientY;
			},
			{ passive: true }
		);
		kids.addEventListener(
			"touchmove",
			function (event) {
				if (!event.touches || !event.touches.length) {
					return;
				}
				var dy = event.touches[0].clientY - startY;
				var atTop = kids.scrollTop <= 0;
				var atBottom = kids.scrollTop + kids.clientHeight >= kids.scrollHeight - 1;
				/* Block rubber-band past the drill panel edges (reveals mega behind). */
				if ((atTop && dy > 0) || (atBottom && dy < 0)) {
					event.preventDefault();
				}
			},
			{ passive: false }
		);
	}

	/** Nesting depth of a kids panel (0 = first drill page over roots). */
	function kidsDrillDepth(kids) {
		var depth = 0;
		var node = kids ? kids.parentElement : null;
		while (node && !node.classList.contains("ff-mega-list__tree")) {
			if (node.classList && node.classList.contains("ff-mega-list__kids")) {
				depth += 1;
			}
			node = node.parentElement;
		}
		return depth;
	}

	function paintCategoryKidsPanel(kids) {
		if (!kids) {
			return;
		}
		var slot = panelSlot();
		var panel = kids.closest(".ff-mega-panel");
		if (!slot || !panel || isDesktop()) {
			clearCategoryKidsPanel(kids);
			return;
		}
		var styles = window.getComputedStyle(panel);
		kids.style.backgroundColor = styles.backgroundColor;
		kids.style.color = styles.color;
		/* LR comes from CSS (2em / 1em); keep editor top/bottom rhythm. */
		kids.style.paddingTop = styles.paddingTop;
		kids.style.paddingBottom = styles.paddingBottom;
		kids.style.paddingLeft = "";
		kids.style.paddingRight = "";

		var depth = kidsDrillDepth(kids);
		kids.style.zIndex = String(90 + depth);

		if (depth === 0) {
			/*
			 * First drill page: pin to the panel scrollport (drawer is 90% wide).
			 * Sizing to the full slot width made translateX(100%) overflow-x.
			 */
			var scroller = slot.classList.contains("is-ff-mega-drawer") ? panel : slot;
			kids.style.top = Math.round(scroller.scrollTop) + "px";
			kids.style.left = "0px";
			kids.style.width = Math.round(scroller.clientWidth) + "px";
			kids.style.height = Math.round(scroller.clientHeight) + "px";
			kids.style.maxWidth = Math.round(scroller.clientWidth) + "px";
			kids.style.right = "auto";
		} else {
			/*
			 * Nested drill page: fill the parent kids panel so it reads as the
			 * next page on top — not an accordion under the previous list.
			 */
			kids.style.top = "0px";
			kids.style.left = "0px";
			kids.style.width = "100%";
			kids.style.height = "100%";
			var parentKids = kids.parentElement && kids.parentElement.closest
				? kids.parentElement.closest(".ff-mega-list__kids")
				: null;
			if (parentKids) {
				parentKids.style.overflow = "hidden";
			}
		}
		kids.scrollTop = 0;
		bindKidsOverscrollLock(kids);
	}

	function layoutOpenCategoryKids() {
		if (isDesktop()) {
			return;
		}
		var opens = document.querySelectorAll(
			".ff-mega-list--parents .ff-mega-list__branch.is-ff-open > .ff-mega-list__kids"
		);
		Array.prototype.forEach.call(opens, paintCategoryKidsPanel);
	}

	function resetMegaCategoryBranches() {
		var roots = document.querySelectorAll(".ff-mega-list--parents");
		Array.prototype.forEach.call(roots, function (root) {
			Array.prototype.forEach.call(root.querySelectorAll(".ff-mega-list__branch"), function (item) {
				item.classList.remove("is-ff-open");
			});
			Array.prototype.forEach.call(root.querySelectorAll(".ff-mega-list__toggle"), function (button) {
				button.setAttribute("aria-expanded", "false");
			});
			Array.prototype.forEach.call(root.querySelectorAll(".ff-mega-list__kids"), clearCategoryKidsPanel);
			Array.prototype.forEach.call(root.querySelectorAll(".ff-mega-list__tree"), function (tree) {
				tree.style.minHeight = "";
				tree.style.maxHeight = "";
				Array.prototype.forEach.call(
					tree.querySelectorAll(":scope > .ff-mega-list__branch > .ff-mega-list__kids"),
					function (kids) {
						kids.style.top = "";
					}
				);
			});
		});
		syncMegaDrillClass();
	}

	function setBranchOpen(item, open) {
		item.classList.toggle("is-ff-open", open);
		var button = item.querySelector(":scope > .ff-mega-list__row > .ff-mega-list__toggle");
		if (button) {
			button.setAttribute("aria-expanded", open ? "true" : "false");
		}
		var kids = item.querySelector(":scope > .ff-mega-list__kids");
		if (open && !isDesktop()) {
			paintCategoryKidsPanel(kids);
			window.requestAnimationFrame(function () {
				paintCategoryKidsPanel(kids);
			});
		} else {
			clearCategoryKidsPanel(kids);
		}
		syncMegaDrillClass();
		if (isDesktop()) {
			var tree = item.closest(".ff-mega-list__tree");
			if (tree) {
				syncCategoryTreeHeight(tree);
			}
		}
	}

	function availableMegaTreeHeight() {
		var slot = panelSlot();
		var top = 96;
		if (slot) {
			var raw = slot.style.getPropertyValue("--ff-mega-top") || slot.style.top || "";
			var parsed = parseInt(raw, 10);
			if (!isNaN(parsed)) {
				top = parsed;
			}
		}
		return Math.max(180, Math.round(window.innerHeight - top - 48));
	}

	/** Keep flyout columns pinned to the visible top while the left list scrolls. */
	function pinOpenKidsToScroll(list) {
		if (!list) {
			return;
		}
		var y = Math.round(list.scrollTop || 0);
		Array.prototype.forEach.call(
			list.querySelectorAll(":scope > .ff-mega-list__branch.is-ff-open > .ff-mega-list__kids"),
			function (kids) {
				kids.style.top = y + "px";
			}
		);
	}

	function bindTreeScrollPin(list) {
		if (!list || list.getAttribute("data-ff-tree-scroll-bound") === "1") {
			return;
		}
		list.setAttribute("data-ff-tree-scroll-bound", "1");
		list.addEventListener(
			"scroll",
			function () {
				pinOpenKidsToScroll(list);
			},
			{ passive: true }
		);
	}

	/**
	 * Cap the tree to the viewport and allow the left column to scroll.
	 * Flyout columns stay pinned to the visible top via scroll sync.
	 */
	function syncCategoryTreeHeight(list) {
		if (!list || !isDesktop()) {
			return;
		}
		var available = availableMegaTreeHeight();
		list.style.maxHeight = available + "px";
		list.style.minHeight = "";

		var col1 = 0;
		Array.prototype.forEach.call(list.children, function (li) {
			if (li && li.nodeType === 1) {
				col1 += li.offsetHeight;
			}
		});
		var tallest = col1;
		Array.prototype.forEach.call(
			list.querySelectorAll(":scope > .ff-mega-list__branch.is-ff-open > .ff-mega-list__kids"),
			function (kids) {
				var nestedOpen = kids.querySelector(":scope > .ff-mega-list__branch.is-ff-open > .ff-mega-list__kids");
				var h = kids.scrollHeight;
				if (nestedOpen) {
					h = Math.max(h, nestedOpen.scrollHeight);
				}
				if (h > tallest) {
					tallest = h;
				}
			}
		);
		if (tallest > 0) {
			list.style.minHeight = Math.ceil(Math.min(tallest, available)) + "px";
		}
		bindTreeScrollPin(list);
		pinOpenKidsToScroll(list);
	}

	function closeSiblingBranches(list, keep) {
		if (!list) {
			return;
		}
		Array.prototype.forEach.call(list.children, function (sibling) {
			if (sibling !== keep && sibling.classList && sibling.classList.contains("ff-mega-list__branch")) {
				setBranchOpen(sibling, false);
			}
		});
	}

	/** Desktop: first parent category flyout open by default when mega opens. */
	function openDefaultCategoryFlyout() {
		if (!isDesktop()) {
			return;
		}
		var roots = document.querySelectorAll(".ff-mega-list--parents .ff-mega-list__tree");
		Array.prototype.forEach.call(roots, function (list) {
			if (list.querySelector(":scope > .ff-mega-list__branch.is-ff-open")) {
				syncCategoryTreeHeight(list);
				return;
			}
			var first = list.querySelector(":scope > .ff-mega-list__branch");
			if (first) {
				setBranchOpen(first, true);
				var firstNested = first.querySelector(":scope > .ff-mega-list__kids > .ff-mega-list__branch");
				if (firstNested) {
					setBranchOpen(firstNested, true);
				}
			}
			syncCategoryTreeHeight(list);
		});
	}

	function categoryTopItem(list, node) {
		var item = node && node.closest ? node.closest("li") : null;
		while (item && item.parentElement !== list) {
			item = item.parentElement ? item.parentElement.closest("li") : null;
		}
		return item && list.contains(item) ? item : null;
	}

	/* Desktop: open stays until another top-level category is chosen. */
	function stickCategoryFlyout(list, item) {
		if (!list || !isDesktop() || !item) {
			return;
		}
		if (item.classList.contains("ff-mega-list__branch")) {
			if (item.classList.contains("is-ff-open")) {
				syncCategoryTreeHeight(list);
				return;
			}
			closeSiblingBranches(list, item);
			setBranchOpen(item, true);
			var firstNested = item.querySelector(":scope > .ff-mega-list__kids > .ff-mega-list__branch");
			if (firstNested && !item.querySelector(":scope > .ff-mega-list__kids > .ff-mega-list__branch.is-ff-open")) {
				setBranchOpen(firstNested, true);
			}
			return;
		}
		if (item.classList.contains("ff-mega-list__leaf")) {
			closeSiblingBranches(list, null);
			syncCategoryTreeHeight(list);
		}
	}

	/** Desktop: nested branch in column 2 opens column 3. */
	function stickNestedFlyout(topBranch, nestedBranch) {
		if (!isDesktop() || !topBranch || !nestedBranch) {
			return;
		}
		var kidsList = nestedBranch.parentElement;
		closeSiblingBranches(kidsList, nestedBranch);
		if (!nestedBranch.classList.contains("is-ff-open")) {
			setBranchOpen(nestedBranch, true);
		} else {
			syncCategoryTreeHeight(topBranch.closest(".ff-mega-list__tree"));
		}
	}

	function bindMegaCategoryBranches() {
		document.addEventListener("click", function (event) {
			var back = event.target.closest(".ff-mega-list--parents .ff-mega-list__back-btn");
			if (back) {
				event.preventDefault();
				var backItem = back.closest(".ff-mega-list__branch");
				if (backItem) {
					/* Close nested open pages inside this panel first. */
					Array.prototype.forEach.call(
						backItem.querySelectorAll(".ff-mega-list__branch.is-ff-open"),
						function (nested) {
							setBranchOpen(nested, false);
						}
					);
					setBranchOpen(backItem, false);
					var parentKids = backItem.parentElement;
					if (parentKids && parentKids.classList.contains("ff-mega-list__kids")) {
						parentKids.style.overflow = "";
						paintCategoryKidsPanel(parentKids);
					}
				}
				return;
			}

			var row = event.target.closest(".ff-mega-list--parents .ff-mega-list__row");
			if (!row) {
				return;
			}
			var item = row.closest(".ff-mega-list__branch");
			if (!item) {
				return;
			}
			/* Desktop: hover opens the flyout; the parent link navigates. */
			if (isDesktop()) {
				return;
			}
			event.preventDefault();
			var list = item.parentElement;
			closeSiblingBranches(list, item);
			setBranchOpen(item, true);
		});

		function onDesktopCategoryAim(event) {
			if (!isDesktop()) {
				return;
			}
			var list = event.target.closest(".ff-mega-list--categories .ff-mega-list__tree");
			if (!list) {
				return;
			}
			var top = categoryTopItem(list, event.target);
			if (!top) {
				return;
			}
			stickCategoryFlyout(list, top);

			var nestedBranch = event.target.closest(".ff-mega-list__kids .ff-mega-list__branch");
			if (nestedBranch && top.contains(nestedBranch)) {
				stickNestedFlyout(top, nestedBranch);
				return;
			}

			/* Leaf in column 2 without own children: clear column 3. */
			var kidsRoot = top.querySelector(":scope > .ff-mega-list__kids");
			var leaf = event.target.closest(".ff-mega-list__leaf");
			if (kidsRoot && leaf && leaf.parentElement === kidsRoot) {
				closeSiblingBranches(kidsRoot, null);
				syncCategoryTreeHeight(list);
			}
		}

		document.addEventListener("mouseover", onDesktopCategoryAim);
		document.addEventListener("focusin", onDesktopCategoryAim);
	}

	function closeMega() {
		clearCloseTimer();
		clearAnimTimer();
		resetMegaCategoryBranches();
		var slot = panelSlot();
		document.documentElement.classList.remove("is-ff-mega-open");
		document.documentElement.classList.remove("is-ff-mega-drill");
		setPanelBodyClass(false);
		openMode = null;
		if (slot) {
			slot.style.backgroundColor = "";
		}

		megaItems().forEach(function (item) {
			item.classList.remove("is-ff-mega-active");
			item.setAttribute("aria-expanded", "false");
		});
		openItem = null;

		if (!slot || (!slot.classList.contains("is-open") && !slot.classList.contains("is-closing"))) {
			if (slot) {
				slot.classList.remove("is-ff-mega-drawer");
			}
			return;
		}

		slot.classList.add("is-closing");
		slot.classList.remove("is-open");
		slot.setAttribute("aria-hidden", "true");
		/* Keep is-ff-mega-drawer through the close animation so CSS slide-out applies */

		animTimer = window.setTimeout(function () {
			finishClose(slot);
			animTimer = null;
		}, ANIM_MS);
	}

	function toggleMega() {
		if (isMegaOpen()) {
			closeMega();
		} else {
			openMega(null, { force: true });
		}
	}

	function scheduleClose() {
		if (openMode === "panel") {
			return;
		}
		clearCloseTimer();
		closeTimer = window.setTimeout(function () {
			var slot = panelSlot();
			var overItem = megaItems().some(function (item) {
				return item.matches(":hover, :focus-within");
			});
			var overSlot = slot && slot.matches(":hover, :focus-within");
			if (!overItem && !overSlot) {
				closeMega();
			}
		}, CLOSE_MS);
	}

	function bindItem(item) {
		if (item.dataset.ffMegaBound === "1") {
			return;
		}
		item.dataset.ffMegaBound = "1";
		item.setAttribute("aria-expanded", "false");
		item.setAttribute("aria-haspopup", "true");

		item.addEventListener("mouseenter", function () {
			openMega(item);
		});
		item.addEventListener("focusin", function () {
			openMega(item);
		});
		item.addEventListener("mouseleave", scheduleClose);
		item.addEventListener("focusout", scheduleClose);

		var toggle = item.querySelector(":scope > .wp-block-navigation-submenu__toggle, :scope > button");
		if (toggle) {
			toggle.addEventListener("click", function (event) {
				if (!isDesktop()) {
					return;
				}
				event.preventDefault();
				if (item.classList.contains("is-ff-mega-active")) {
					closeMega();
				} else {
					openMega(item);
				}
			});
		}
	}

	function bindSlot(slot) {
		if (!slot || slot.dataset.ffMegaBound === "1") {
			return;
		}
		slot.dataset.ffMegaBound = "1";
		slot.setAttribute("aria-hidden", "true");
		slot.addEventListener("mouseenter", function () {
			if (openMode === "panel") {
				return;
			}
			clearCloseTimer();
			openMega(openItem);
		});
		slot.addEventListener("focusin", function () {
			if (openMode === "panel") {
				return;
			}
			clearCloseTimer();
			openMega(openItem);
		});
		slot.addEventListener("mouseleave", scheduleClose);
		slot.addEventListener("focusout", scheduleClose);
		/* Backdrop click (right 10%) closes the drawer */
		slot.addEventListener("click", function (event) {
			if (openMode !== "panel") {
				return;
			}
			if (event.target === slot) {
				closeMega();
			}
		});
	}

	function boot() {
		var items = megaItems();
		var slot = panelSlot();
		if (!slot) {
			return;
		}

		ensureSlotOnBody(slot);
		if (items.length) {
			items.forEach(bindItem);
			bindSlot(slot);
		} else {
			slot.setAttribute("aria-hidden", "true");
		}

		window.addEventListener(
			"resize",
			function () {
				if (!slot) {
					return;
				}
				if (slot.classList.contains("is-open") || slot.classList.contains("is-closing")) {
					if (openMode === "hover" && !isDesktop()) {
						closeMega();
						return;
					}
					positionSlot(slot);
				}
			},
			{ passive: true }
		);

		window.addEventListener(
			"scroll",
			function () {
				if (
					slot &&
					(slot.classList.contains("is-open") || slot.classList.contains("is-closing"))
				) {
					positionSlot(slot);
				}
			},
			{ passive: true }
		);

		document.addEventListener("keydown", function (event) {
			if (event.key !== "Escape" || !slot) {
				return;
			}
			var drill = slot.querySelector(".ff-mega-list__branch.is-ff-open");
			if (drill && !isDesktop()) {
				setBranchOpen(drill, false);
				return;
			}
			if (slot.classList.contains("is-open") || slot.classList.contains("is-closing")) {
				closeMega();
			}
		});

		window.addEventListener(
			"resize",
			function () {
				if (isDesktop()) {
					document.documentElement.classList.remove("is-ff-mega-drill");
				} else {
					syncMegaDrillClass();
				}
			},
			{ passive: true }
		);
	}

	bindMegaCategoryBranches();

	window.fairflockOpenMega = function () {
		openMega(null, { force: true });
	};
	window.fairflockCloseMega = closeMega;
	window.fairflockToggleMega = toggleMega;
	window.fairflockIsMegaOpen = isMegaOpen;

	ready(boot);
})();
