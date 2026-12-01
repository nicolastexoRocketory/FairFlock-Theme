/**
 * Homepage product + reviews + card-grid tracks — prev/next mirrors styleguide.
 * Re-binds after Woo product collections hydrate (async).
 */
(function () {
	var bound = new WeakSet();

	function navControl(section, selector) {
		var el = section.querySelector(selector);
		if (!el) {
			return null;
		}
		if (el.matches("a, button")) {
			return el;
		}
		return el.querySelector(".wp-block-button__link, a, button") || el;
	}

	function setDisabled(control, disabled) {
		if (!control) {
			return;
		}
		control.setAttribute("aria-disabled", disabled ? "true" : "false");
		if ("disabled" in control) {
			control.disabled = disabled;
		}
		var wrap = control.closest(".ff-card-slider__btn, .ff-prod-slider__btn, .wp-block-button");
		if (wrap) {
			wrap.classList.toggle("is-disabled", disabled);
		}
	}

	function equalizeHeights(track, cardSelector) {
		if (!track) {
			return;
		}
		/* Product cards use aspect-ratio images — JS minHeight caused huge cards. */
		if (
			track.classList.contains("wc-block-product-template") ||
			track.classList.contains("ff-prod-slider__track") ||
			track.closest(".ff-prod-slider__track")
		) {
			return;
		}
		var cards = Array.prototype.slice.call(track.querySelectorAll(cardSelector));
		if (!cards.length) {
			cards = Array.prototype.slice.call(track.children);
		}
		if (!cards.length) {
			return;
		}

		cards.forEach(function (card) {
			card.style.minHeight = "";
		});

		if (
			track.classList.contains("ff-bento") ||
			track.classList.contains("ff-collections-grid")
		) {
			return;
		}

		var max = 0;
		cards.forEach(function (card) {
			max = Math.max(max, card.getBoundingClientRect().height);
		});

		if (max > 0) {
			cards.forEach(function (card) {
				card.style.minHeight = Math.ceil(max) + "px";
			});
		}
	}

	function bindTrack(track, prev, next, cardSelector) {
		if (!track || bound.has(track)) {
			return;
		}
		bound.add(track);

		function step() {
			var card = track.querySelector(cardSelector) || track.firstElementChild;
			if (!card) {
				return Math.max(280, Math.floor(track.clientWidth * 0.85));
			}
			var styles = window.getComputedStyle(track);
			var gap = parseFloat(styles.columnGap || styles.gap) || 16;
			return card.getBoundingClientRect().width + gap;
		}

		function updateNav() {
			if (!prev && !next) {
				return;
			}
			var max = track.scrollWidth - track.clientWidth - 2;
			var atStart = track.scrollLeft <= 2;
			var atEnd = track.scrollLeft >= max || max <= 0;
			setDisabled(prev, atStart || max <= 0);
			setDisabled(next, atEnd || max <= 0);
		}

		function sync() {
			equalizeHeights(track, cardSelector);
			updateNav();
		}

		function clearTapFocus(control) {
			if (!control || typeof control.blur !== "function") {
				return;
			}
			/* Touch lässt :hover/:focus oft kleben — Fokus nach dem Tap lösen. */
			window.requestAnimationFrame(function () {
				control.blur();
			});
		}

		function onPrev(event) {
			event.preventDefault();
			event.stopPropagation();
			track.scrollBy({ left: -step(), behavior: "smooth" });
			clearTapFocus(prev);
			window.setTimeout(updateNav, 350);
		}

		function onNext(event) {
			event.preventDefault();
			event.stopPropagation();
			track.scrollBy({ left: step(), behavior: "smooth" });
			clearTapFocus(next);
			window.setTimeout(updateNav, 350);
		}

		if (prev) {
			prev.addEventListener("click", onPrev);
		}
		if (next) {
			next.addEventListener("click", onNext);
		}
		track.addEventListener("scroll", updateNav, { passive: true });
		window.addEventListener("resize", sync);
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(sync);
		}
		requestAnimationFrame(sync);
		window.setTimeout(sync, 100);
		window.setTimeout(sync, 600);
	}

	function productTrack(section) {
		var root = section.querySelector(".ff-prod-slider") || section;
		return (
			root.querySelector(".ff-prod-slider__track .wc-block-product-template") ||
			root.querySelector(".ff-prod-slider__track ul.wc-block-product-template") ||
			root.querySelector(".ff-prod-slider__track ul") ||
			section.querySelector(".ff-prod-slider__track .wc-block-product-template") ||
			section.querySelector(".ff-prod-slider__track ul") ||
			root.querySelector(".ff-prod-slider__track")
		);
	}

	/**
	 * Customized DB content may still nest actions inside the section head.
	 * Move them after the track so CSS grid areas (and touch under-cards) work.
	 */
	function relocateShellActions(shell) {
		if (!shell || shell.getAttribute("data-ff-actions-moved") === "1") {
			return;
		}

		var directActions = null;
		var head = null;
		var track = null;
		var i;
		var child;

		for (i = 0; i < shell.children.length; i++) {
			child = shell.children[i];
			if (
				child.classList.contains("ff-prod-slider__actions") ||
				child.classList.contains("ff-card-slider__actions")
			) {
				directActions = child;
			}
			if (
				child.classList.contains("ff-pattern-products__head") ||
				child.classList.contains("ff-pattern-section-head")
			) {
				head = child;
			}
			if (
				child.classList.contains("ff-prod-slider") ||
				child.classList.contains("ff-collections-grid") ||
				child.classList.contains("ff-bento")
			) {
				track = child;
			}
		}

		if (directActions) {
			shell.setAttribute("data-ff-actions-moved", "1");
			return;
		}

		if (!head) {
			return;
		}

		var actions = head.querySelector(".ff-prod-slider__actions, .ff-card-slider__actions");
		if (!actions) {
			return;
		}

		if (track) {
			if (track.nextSibling) {
				shell.insertBefore(actions, track.nextSibling);
			} else {
				shell.appendChild(actions);
			}
		} else {
			shell.appendChild(actions);
		}

		shell.setAttribute("data-ff-actions-moved", "1");
	}

	function relocateSectionShells(section) {
		if (!section) {
			return;
		}
		var shells = section.querySelectorAll(
			".ff-pattern-products__shell, .ff-pattern-collections__shell, .ff-pattern-bento__shell"
		);
		if (!shells.length) {
			var own =
				section.classList.contains("ff-pattern-products__shell") ||
				section.classList.contains("ff-pattern-collections__shell") ||
				section.classList.contains("ff-pattern-bento__shell")
					? section
					: section.querySelector(
							".ff-pattern-products__shell, .ff-pattern-collections__shell, .ff-pattern-bento__shell"
					  );
			if (own) {
				relocateShellActions(own);
			}
			return;
		}
		shells.forEach(relocateShellActions);
	}

	function initProducts(section) {
		relocateSectionShells(section);
		bindTrack(
			productTrack(section),
			navControl(section, ".ff-card-slider__btn--prev, .ff-prod-slider__btn--prev, [data-ff-prod-prev]"),
			navControl(section, ".ff-card-slider__btn--next, .ff-prod-slider__btn--next, [data-ff-prod-next]"),
			".wc-block-product, .wc-block-product-template__product, li.wc-block-product"
		);
	}

	function initReviews(root) {
		bindTrack(
			root.querySelector(".ff-reviews-track"),
			navControl(root, ".ff-card-slider__btn--prev, [data-ff-reviews-prev]"),
			navControl(root, ".ff-card-slider__btn--next, [data-ff-reviews-next]"),
			".ff-review, .wp-block-group.ff-review"
		);
	}

	function initCardSection(section, trackSelector) {
		relocateSectionShells(section);
		bindTrack(
			section.querySelector(trackSelector),
			navControl(section, ".ff-card-slider__btn--prev, [data-ff-cards-prev]"),
			navControl(section, ".ff-card-slider__btn--next, [data-ff-cards-next]"),
			".ff-collection-card, .ff-bento-card, .wp-block-group.ff-collection-card, .wp-block-group.ff-bento-card"
		);
	}

	var DESKTOP_MQ = "(min-width: 961px)";
	var COLLECTIONS_ROWS = 3;

	function collectionsVisibleCount(grid) {
		var raw = window.getComputedStyle(grid).getPropertyValue("--ff-collections-cols");
		var cols = parseInt(raw, 10);
		if (!cols || cols < 2) {
			cols = 3;
		}
		if (cols > 4) {
			cols = 4;
		}
		return cols * COLLECTIONS_ROWS;
	}

	function initCollectionsExpand(section) {
		if (
			document.body.classList.contains("block-editor-iframe__body") ||
			document.body.classList.contains("block-editor-page") ||
			document.documentElement.classList.contains("block-editor-block-preview__content-iframe")
		) {
			return;
		}

		var grid = section.querySelector(".ff-collections-grid");
		var expand = section.querySelector(".ff-collections-expand");
		if (!grid || !expand) {
			return;
		}
		if (bound.has(expand)) {
			return;
		}

		var wrapMore = expand.querySelector(".ff-collections-expand__btn--more");
		var wrapLess = expand.querySelector(".ff-collections-expand__btn--less");
		var btnMore = wrapMore
			? wrapMore.querySelector(".wp-block-button__link, a, button")
			: null;
		var btnLess = wrapLess
			? wrapLess.querySelector(".wp-block-button__link, a, button")
			: null;
		var btnLegacy = expand.querySelector(
			".ff-collections-expand__btn:not(.ff-collections-expand__btn--more):not(.ff-collections-expand__btn--less) .wp-block-button__link, .ff-collections-expand__btn:not(.ff-collections-expand__btn--more):not(.ff-collections-expand__btn--less) a"
		);

		if (!btnMore && !btnLegacy) {
			return;
		}
		bound.add(expand);

		var labelMore =
			(btnMore && (btnMore.textContent || "").trim()) ||
			(btnLegacy && (btnLegacy.getAttribute("data-ff-label-more") || btnLegacy.textContent || "").trim()) ||
			"Mehr anzeigen";
		var labelLess =
			(btnLess && (btnLess.textContent || "").trim()) ||
			(btnLegacy && (btnLegacy.getAttribute("data-ff-label-less") || "").trim()) ||
			"Weniger anzeigen";

		function cardCount() {
			return grid.querySelectorAll(".ff-collection-card").length;
		}

		function isDesktop() {
			return window.matchMedia(DESKTOP_MQ).matches;
		}

		function setHidden(el, hide) {
			if (!el) {
				return;
			}
			/* CSS class only — never set HTML hidden/aria (breaks Site Editor validation). */
			el.classList.toggle("is-ff-expand-hidden", !!hide);
			el.removeAttribute("hidden");
			el.removeAttribute("aria-hidden");
		}

		function setButtonState(expanded) {
			setHidden(wrapMore, !!expanded);
			setHidden(wrapLess, !expanded);
			if (btnLegacy && !btnMore) {
				btnLegacy.textContent = expanded ? labelLess : labelMore;
			}
		}

		function setExpanded(expanded) {
			grid.classList.toggle("is-collapsed", !expanded);
			grid.classList.toggle("is-expanded", expanded);
			setButtonState(expanded);
		}

		function syncVisibility() {
			var visible = collectionsVisibleCount(grid);
			var needsToggle = isDesktop() && cardCount() > visible;
			expand.classList.toggle("is-visible", needsToggle);
			expand.classList.toggle("is-ff-expand-hidden", !needsToggle);
			expand.removeAttribute("hidden");
			if (!needsToggle) {
				grid.classList.remove("is-collapsed", "is-expanded");
				setButtonState(false);
				return;
			}
			if (!grid.classList.contains("is-expanded")) {
				setExpanded(false);
			} else {
				setButtonState(true);
			}
		}

		function onToggle(event) {
			event.preventDefault();
			if (!isDesktop() || cardCount() <= collectionsVisibleCount(grid)) {
				return;
			}
			setExpanded(!grid.classList.contains("is-expanded"));
		}

		if (btnMore) {
			btnMore.addEventListener("click", onToggle);
		}
		if (btnLess) {
			btnLess.addEventListener("click", onToggle);
		}
		if (btnLegacy && !btnMore) {
			btnLegacy.addEventListener("click", onToggle);
		}

		setButtonState(false);
		window.addEventListener("resize", syncVisibility);
		syncVisibility();
	}

	function boot() {
		var productSections = document.querySelectorAll(".ff-pattern-products--woo");
		if (productSections.length) {
			productSections.forEach(initProducts);
		} else {
			document.querySelectorAll(".ff-prod-slider").forEach(function (root) {
				var section = root.closest(".ff-pattern-products--woo") || root.parentElement || root;
				initProducts(section);
			});
		}
		document.querySelectorAll(".ff-reviews-slider").forEach(initReviews);
		document.querySelectorAll(".ff-pattern-collections").forEach(function (section) {
			initCardSection(section, ".ff-collections-grid");
			initCollectionsExpand(section);
		});
		document.querySelectorAll(".ff-pattern-bento").forEach(function (section) {
			initCardSection(section, ".ff-bento");
		});
	}

	function observeProducts() {
		var roots = document.querySelectorAll(".ff-pattern-products--woo, .ff-prod-slider");
		if (!roots.length || typeof MutationObserver === "undefined") {
			return;
		}
		var obs = new MutationObserver(function () {
			boot();
		});
		roots.forEach(function (root) {
			obs.observe(root, { childList: true, subtree: true });
		});
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", function () {
			boot();
			observeProducts();
		});
	} else {
		boot();
		observeProducts();
	}

	window.addEventListener("load", boot);
})();
