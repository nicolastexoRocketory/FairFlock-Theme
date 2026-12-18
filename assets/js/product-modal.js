/**
 * Product quick-view popup — intercepts product links, Store API powered.
 * Gallery slideshow + extended product details.
 */
(function () {
	function ready(fn) {
		if (document.readyState === "loading") {
			document.addEventListener("DOMContentLoaded", fn);
		} else {
			fn();
		}
	}

	ready(function () {
		var layer = document.getElementById("ffProductLayer");
		var modal = document.getElementById("ffProductModal");
		var backdrop = document.getElementById("ffProductBackdrop");
		var closeBtn = document.getElementById("ffProductClose");
		var bodyEl = document.getElementById("ffProductBody");

		if (!layer || !modal || !bodyEl) {
			return;
		}

		if (layer.parentElement !== document.body) {
			document.body.appendChild(layer);
		}

		var productsApi = window.fairflockSearchApi || "/wp-json/wc/store/v1/products";
		var cartApi = window.fairflockCartApi || "/wp-json/wc/store/v1/cart";
		var addItemApi = cartApi.replace(/\/?$/, "/") + "add-item";
		var personalizedAddApi =
			window.fairflockPersonalizedAddApi || "/wp-json/fairflock/v1/cart/add-personalized";
		var requestSeq = 0;
		var cartAuth = window.fairflockCartAuthApi;
		var galleryIndex = 0;
		var galleryImages = [];
		var currentProduct = null;
		var selectedOptions = {};

		function variationAttrs(p) {
			if (!p || !Array.isArray(p.attributes)) return [];
			return p.attributes.filter(function (attr) {
				return attr && attr.has_variations && Array.isArray(attr.terms) && attr.terms.length;
			});
		}

		function sameOption(a, b) {
			return String(a).toLowerCase() === String(b).toLowerCase();
		}

		function variationValue(variation, attrName) {
			var row = (variation.attributes || []).find(function (item) {
				return item && item.name === attrName;
			});
			return row && row.value != null ? String(row.value) : "";
		}

		function termIsOffered(p, attr, term) {
			return (p.variations || []).some(function (variation) {
				var value = variationValue(variation, attr.name);
				return !value || sameOption(value, term.slug || "") || sameOption(value, term.name || "");
			});
		}

		function renderSizePicker(p) {
			var attrs = variationAttrs(p);
			if (!attrs.length || !Array.isArray(p.variations) || !p.variations.length) return "";
			selectedOptions = {};
			return attrs
				.map(function (attr, index) {
					var labelId = "ffSizeLabel" + index;
					var terms = attr.terms.filter(function (term) {
						return termIsOffered(p, attr, term);
					});
					var buttons = terms
						.map(function (term) {
							var label = term.name || term.slug || "";
							var value = term.slug || label;
							if (!label) return "";
							if (term.default || terms.length === 1) {
								selectedOptions[attr.name] = value;
							}
							var on = selectedOptions[attr.name] === value;
							return (
								'<button type="button" class="ff-product-modal__size-btn' +
								(on ? " is-selected" : "") +
								'" data-ff-size-attr="' +
								escapeHtml(attr.name) +
								'" data-ff-size-value="' +
								escapeHtml(value) +
								'" aria-pressed="' +
								(on ? "true" : "false") +
								'">' +
								escapeHtml(label) +
								"</button>"
							);
						})
						.filter(Boolean)
						.join("");
					if (!buttons) return "";
					return (
						'<div class="ff-product-modal__sizes" role="group" aria-labelledby="' +
						labelId +
						'">' +
						'<span class="ff-product-modal__sizes-label" id="' +
						labelId +
						'">' +
						escapeHtml(attr.name) +
						"</span>" +
						'<div class="ff-size-pills" data-ff-size-pills>' +
						buttons +
						"</div></div>"
					);
				})
				.filter(Boolean)
				.join("");
		}

		function selectedVariationId(p) {
			var attrs = variationAttrs(p);
			if (!attrs.length) return 0;
			var missing = attrs.some(function (attr) {
				return !selectedOptions[attr.name];
			});
			if (missing) return 0;
			var found = (p.variations || []).find(function (variation) {
				return attrs.every(function (attr) {
					var value = variationValue(variation, attr.name);
					return !value || sameOption(value, selectedOptions[attr.name]);
				});
			});
			return found ? Number(found.id) : 0;
		}

		function selectedVariationData(p) {
			return variationAttrs(p)
				.filter(function (attr) {
					return !!selectedOptions[attr.name];
				})
				.map(function (attr) {
					return { attribute: attr.name, value: selectedOptions[attr.name] };
				});
		}

		function escapeHtml(s) {
			return String(s).replace(/[&<>"']/g, function (c) {
				return ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c];
			});
		}

		function decodeHtmlEntities(s) {
			if (!s) {
				return "";
			}
			var t = document.createElement("textarea");
			t.innerHTML = String(s);
			return t.value;
		}

		function safeText(s) {
			return escapeHtml(decodeHtmlEntities(s));
		}

		function formatPrice(prices, key) {
			if (!prices) return "";
			var minor = typeof prices.currency_minor_unit === "number" ? prices.currency_minor_unit : 2;
			var raw = Number(prices[key || "price"]);
			if (!isFinite(raw)) return "";
			var value = raw / Math.pow(10, minor);
			var formatted = value.toLocaleString("de-DE", {
				minimumFractionDigits: minor,
				maximumFractionDigits: minor
			});
			var symbol = prices.currency_symbol || "€";
			var prefix = prices.currency_prefix || "";
			var suffix = prices.currency_suffix || "";
			if (prefix || suffix) {
				return String(prefix) + formatted + String(suffix);
			}
			return formatted + "\u00a0" + symbol;
		}

		function productSlugFromUrl(href) {
			try {
				var u = new URL(href, window.location.origin);
				if (u.origin !== window.location.origin) return "";
				var parts = u.pathname.replace(/\/+$/, "").split("/").filter(Boolean);
				if (!parts.length) return "";

				var bases = window.fairflockProductBases;
				if (!Array.isArray(bases) || !bases.length) {
					bases = ["product", "produkt"];
				}

				var i;
				for (i = 0; i < bases.length; i++) {
					var base = String(bases[i] || "")
						.replace(/^\/+|\/+$/g, "")
						.split("/")
						.filter(Boolean)
						.pop();
					if (!base) continue;
					var idx = parts.indexOf(base);
					// Need a slug after the product base; ignore category roots like /produktkategorie/
					if (idx !== -1 && idx < parts.length - 1) {
						return decodeURIComponent(parts[parts.length - 1]);
					}
				}
				return "";
			} catch (e) {
				return "";
			}
		}

		function isProductLink(a) {
			if (!a || !a.getAttribute) return false;
			/* Warenkorb-/Such-UI: echte Navigation, kein Modal */
			if (
				a.closest(".ff-product-layer") ||
				a.closest(".ff-cart-layer") ||
				a.closest(".ff-cart-drawer") ||
				a.closest(".ff-search-layer") ||
				a.closest(".ff-search-layer-ui") ||
				a.closest(".ff-search-shell") ||
				a.classList.contains("ff-search-hit") ||
				a.classList.contains("ff-cart-line__title") ||
				a.classList.contains("ff-cart-line__thumb") ||
				a.hasAttribute("data-ff-cart-product")
			) {
				return false;
			}
			if (a.hasAttribute("download") || a.getAttribute("target") === "_blank") return false;
			if (a.classList.contains("ff-product-modal__full")) return false;
			var href = a.getAttribute("href") || "";
			if (!href || href.charAt(0) === "#") return false;
			return !!productSlugFromUrl(href);
		}

		function captureCartAuth(res) {
			if (cartAuth && typeof cartAuth.capture === "function") {
				cartAuth.capture(res);
			}
		}

		function cartAuthHeaders(extra) {
			if (cartAuth && typeof cartAuth.headers === "function") {
				return cartAuth.headers(extra || {});
			}
			return Object.assign({ Accept: "application/json" }, extra || {});
		}

		function ensureCartAuth() {
			return fetch(cartApi, {
				credentials: "same-origin",
				headers: cartAuthHeaders()
			}).then(function (res) {
				captureCartAuth(res);
				return res.json().catch(function () {
					return null;
				});
			});
		}

		function renderLoading() {
			bodyEl.innerHTML =
				typeof window.fairflockLoading !== "undefined" && window.fairflockLoading.markup
					? window.fairflockLoading.markup(40)
					: '<div class="ff-loading-inline ff-product-modal__loading" role="status" aria-live="polite" aria-busy="true">' +
					  '<span class="ff-spinner" style="--ff-spinner-size:40px" aria-hidden="true"></span>' +
					  '<span class="ff-visually-hidden">Produkt wird geladen…</span>' +
					  "</div>";
		}

		function renderError(msg) {
			bodyEl.innerHTML =
				'<p class="ff-product-modal__error">' +
				escapeHtml(msg || "Produkt konnte nicht geladen werden.") +
				"</p>";
		}

		function collectImages(p) {
			var list = Array.isArray(p.images) ? p.images : [];
			var kiIds = {};
			var ext = p && p.extensions && (p.extensions.fairflockKi || p.extensions["fairflockKi"]);
			if (ext && Array.isArray(ext.image_ids)) {
				ext.image_ids.forEach(function (id) {
					kiIds[String(id)] = true;
				});
			}
			var out = [];
			list.forEach(function (img) {
				var src = (img && (img.src || img.thumbnail)) || "";
				if (!src) return;
				var id = img && img.id != null ? String(img.id) : "";
				out.push({
					src: src,
					alt: (img && (img.alt || img.name)) || p.name || "",
					ki: !!(id && kiIds[id])
				});
			});
			return out;
		}

		var galleryChevronLeft =
			'<svg class="ff-chevron ff-chevron--left ff-gal-chevron" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		var galleryChevronRight =
			'<svg class="ff-chevron ff-chevron--right ff-gal-chevron" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		function renderGallery(images) {
			galleryImages = images;
			galleryIndex = 0;

			if (!images.length) {
				return '<div class="ff-product-modal__media ff-product-modal__media--empty" aria-hidden="true"></div>';
			}

			var slides = images
				.map(function (img, i) {
					return (
						'<figure class="ff-product-modal__slide' +
						(i === 0 ? " is-active" : "") +
						(img.ki ? " ff-has-ki-bild" : "") +
						'" data-ff-slide="' +
						i +
						'">' +
						(img.ki
							? typeof window.fairflockKiBildTagHtml === "function"
								? window.fairflockKiBildTagHtml()
								: '<span class="ff-ki-bild-tag">KI-Bild</span>'
							: "") +
						'<img src="' +
						escapeHtml(img.src) +
						'" alt="' +
						escapeHtml(img.alt) +
						'"' +
						(img.ki ? ' data-ff-ki-bild="1" class="ff-ki-bild-img"' : "") +
						' loading="' +
						(i === 0 ? "eager" : "lazy") +
						'" />' +
						"</figure>"
					);
				})
				.join("");

			var nav =
				images.length > 1
					? '<div class="ff-product-modal__gallery-nav">' +
					  '<button type="button" class="ff-product-modal__gallery-btn is-prev" data-ff-gallery="prev" aria-label="Vorheriges Bild">' +
					  galleryChevronLeft +
					  "</button>" +
					  '<button type="button" class="ff-product-modal__gallery-btn is-next" data-ff-gallery="next" aria-label="Nächstes Bild">' +
					  galleryChevronRight +
					  "</button>" +
					  "</div>"
					: "";

			var zoomHint =
				typeof window.fairflockZoomHintHtml === "function"
					? window.fairflockZoomHintHtml()
					: '<span class="ff-zoom-hint-tag" aria-hidden="true">Vergrößern<svg class="ff-zoom-hint-tag__icon" viewBox="0 0 24 24" width="11" height="11" aria-hidden="true" fill="none"><circle cx="10.5" cy="10.5" r="6" stroke="currentColor" stroke-width="1.75"/><path d="M15.2 15.2L20 20" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg></span>';

			var progress =
				images.length > 1
					? '<div class="ff-product-modal__progress" role="tablist" aria-label="Bildergalerie">' +
					  images
							.map(function (_img, i) {
								return (
									'<button type="button" class="ff-product-modal__progress-seg' +
									(i === 0 ? " is-active" : "") +
									'" data-ff-gallery-goto="' +
									i +
									'" aria-label="Bild ' +
									(i + 1) +
									' von ' +
									images.length +
									'"' +
									(i === 0 ? ' aria-current="true"' : "") +
									"></button>"
								);
							})
							.join("") +
					  "</div>"
					: "";

			return (
				'<div class="ff-product-modal__media" data-ff-gallery-root style="--ff-gal-n:' +
				images.length +
				";--ff-gal-peek:" +
				(images.length > 1 ? "1.18" : "1") +
				'">' +
				'<div class="ff-product-modal__stage">' +
				zoomHint +
				'<div class="ff-product-modal__slides" data-ff-gallery-track>' +
				slides +
				"</div>" +
				nav +
				progress +
				"</div>" +
				"</div>"
			);
		}

		function galleryMetrics() {
			var total = galleryImages.length || 1;
			var root = bodyEl.querySelector("[data-ff-gallery-root]");
			var peek = 1;
			if (root) {
				peek =
					parseFloat(root.style.getPropertyValue("--ff-gal-peek")) ||
					parseFloat(getComputedStyle(root).getPropertyValue("--ff-gal-peek")) ||
					(total > 1 ? 1.18 : 1);
			} else if (total > 1) {
				peek = 1.18;
			}
			var step = 100 / total;
			var maxShift = Math.max(0, (1 - peek / total) * 100);
			var rootW = root && root.clientWidth ? root.clientWidth : 1;
			var trackW = rootW * (total / peek);
			return {
				total: total,
				peek: peek,
				step: step,
				maxShift: maxShift,
				rootW: rootW,
				trackW: trackW
			};
		}

		function galleryShiftForIndex(index) {
			var m = galleryMetrics();
			var i = ((index % m.total) + m.total) % m.total;
			return Math.min(i * m.step, m.maxShift);
		}

		function isDesktopGallery() {
			return (
				typeof window.matchMedia === "function" &&
				window.matchMedia("(min-width: 782px)").matches
			);
		}

		function applyGalleryShift(shiftPct, animate) {
			var track = bodyEl.querySelector("[data-ff-gallery-track]");
			if (!track) return;
			/* Desktop: 2-Spalten-Grid — kein Peek-Track-Transform */
			if (isDesktopGallery()) {
				track.style.removeProperty("transform");
				track.style.removeProperty("transition");
				track.style.removeProperty("width");
				return;
			}
			if (animate) {
				track.style.removeProperty("transition");
			} else {
				track.style.transition = "none";
			}
			track.style.transform = "translate3d(" + -shiftPct + "%,0,0)";
		}

		function setGalleryIndex(next) {
			if (!galleryImages.length) return;
			var total = galleryImages.length;
			galleryIndex = ((next % total) + total) % total;

			bodyEl.querySelectorAll(".ff-product-modal__slide").forEach(function (slide) {
				var i = Number(slide.getAttribute("data-ff-slide"));
				slide.classList.toggle("is-active", i === galleryIndex);
				slide.classList.remove("is-ff-zooming");
				slide.style.removeProperty("--ff-zoom-x");
				slide.style.removeProperty("--ff-zoom-y");
			});
			bodyEl.querySelectorAll(".ff-product-modal__progress-seg").forEach(function (seg) {
				var i = Number(seg.getAttribute("data-ff-gallery-goto"));
				var on = i === galleryIndex;
				seg.classList.toggle("is-active", on);
				if (on) seg.setAttribute("aria-current", "true");
				else seg.removeAttribute("aria-current");
			});
			var stage = bodyEl.querySelector(".ff-product-modal__stage");
			if (stage) {
				stage.classList.remove("is-ff-zoom-active");
			}

			applyGalleryShift(galleryShiftForIndex(galleryIndex), true);
		}

		function isGalleryZoomed() {
			var stage = bodyEl.querySelector(".ff-product-modal__stage");
			return !!(
				(stage && stage.classList.contains("is-ff-zoom-active")) ||
				bodyEl.querySelector(".ff-product-modal__slide.is-ff-zooming")
			);
		}

		function bindGallerySwipe() {
			var track = bodyEl.querySelector("[data-ff-gallery-track]");
			var root = bodyEl.querySelector("[data-ff-gallery-root]");
			if (!track || !root || track.dataset.ffSwipeBound === "1") return;
			track.dataset.ffSwipeBound = "1";

			var startX = 0;
			var startY = 0;
			var startT = 0;
			var lastX = 0;
			var lastT = 0;
			var deltaX = 0;
			var velocityX = 0;
			var baseShift = 0;
			var axis = null;
			var dragging = false;

			function endDrag() {
				if (!dragging) {
					axis = null;
					deltaX = 0;
					velocityX = 0;
					return;
				}
				var finalAxis = axis;
				var finalDelta = deltaX;
				var finalVel = velocityX;
				dragging = false;
				axis = null;
				deltaX = 0;
				velocityX = 0;
				/* Tap oder Zoom: Index nicht neu setzen — sonst verschwindet is-ff-zooming sofort. */
				if (isGalleryZoomed() || finalAxis !== "x") {
					applyGalleryShift(galleryShiftForIndex(galleryIndex), true);
					return;
				}
				var m = galleryMetrics();
				/* Slide-Breite in Viewport-Pixeln (nicht Track-%): kleine Wische reichen. */
				var slidePx = m.rootW / Math.max(m.peek, 1);
				var distanceCommit = slidePx * 0.18;
				var velocityCommit = 0.35; /* px/ms ≈ flotter Fingerflick */
				var nearest = galleryIndex;
				var flicked =
					Math.abs(finalVel) >= velocityCommit || Math.abs(finalDelta) >= distanceCommit;
				if (flicked) {
					/* Finger nach links → nächstes Bild */
					nearest = finalDelta < 0 ? galleryIndex + 1 : galleryIndex - 1;
				} else {
					var dragPct = m.trackW ? (finalDelta / m.trackW) * 100 : 0;
					var current = Math.max(0, Math.min(m.maxShift, baseShift - dragPct));
					nearest = Math.round(current / m.step);
				}
				nearest = Math.max(0, Math.min(m.total - 1, nearest));
				setGalleryIndex(nearest);
			}

			track.addEventListener(
				"touchstart",
				function (e) {
					if (!e.touches || e.touches.length !== 1 || galleryImages.length < 2) return;
					if (isGalleryZoomed()) {
						dragging = false;
						axis = null;
						return;
					}
					dragging = true;
					axis = null;
					startX = e.touches[0].clientX;
					startY = e.touches[0].clientY;
					startT = Date.now();
					lastX = startX;
					lastT = startT;
					deltaX = 0;
					velocityX = 0;
					baseShift = galleryShiftForIndex(galleryIndex);
					applyGalleryShift(baseShift, false);
				},
				{ passive: true }
			);

			track.addEventListener(
				"touchmove",
				function (e) {
					if (!dragging || isGalleryZoomed() || !e.touches || e.touches.length !== 1) {
						return;
					}
					var x = e.touches[0].clientX;
					var y = e.touches[0].clientY;
					var now = Date.now();
					deltaX = x - startX;
					var deltaY = y - startY;
					var dt = Math.max(1, now - lastT);
					velocityX = (x - lastX) / dt;
					lastX = x;
					lastT = now;

					if (!axis) {
						if (Math.abs(deltaX) < 6 && Math.abs(deltaY) < 6) return;
						/* Klare X-Absicht bevorzugen; diagonale Mikro-Bewegung nicht sofort als Y werten. */
						if (Math.abs(deltaX) >= Math.abs(deltaY) * 0.85) {
							axis = "x";
						} else if (Math.abs(deltaY) > Math.abs(deltaX) * 1.2) {
							axis = "y";
							dragging = false;
							applyGalleryShift(galleryShiftForIndex(galleryIndex), true);
							return;
						} else {
							return;
						}
					}
					if (axis !== "x") return;

					if (e.cancelable) e.preventDefault();
					var m = galleryMetrics();
					var dragPct = m.trackW ? (deltaX / m.trackW) * 100 : 0;
					var shift = Math.max(0, Math.min(m.maxShift, baseShift - dragPct));
					applyGalleryShift(shift, false);
				},
				{ passive: false }
			);

			track.addEventListener("touchend", endDrag);
			track.addEventListener("touchcancel", endDrag);
		}

		function syncGalleryHeight() {
			var media = bodyEl.querySelector("[data-ff-gallery-root]");
			if (!media) return;
			var peek = parseFloat(getComputedStyle(media).getPropertyValue("--ff-gal-peek")) || 1.18;
			var slides = media.querySelectorAll(".ff-product-modal__slide");
			var maxH = 0;
			slides.forEach(function (slide) {
				var img = slide.querySelector("img");
				if (!img || !img.naturalWidth || !img.naturalHeight) return;
				var w = slide.clientWidth || media.clientWidth / peek;
				if (!w) return;
				var h = (img.naturalHeight / img.naturalWidth) * w;
				if (h > maxH) maxH = h;
			});
			if (!maxH) return;
			var cap = Math.min(
				Math.round(window.innerHeight * 0.7),
				560
			);
			maxH = Math.min(Math.round(maxH), cap);
			media.style.setProperty("--ff-gal-h", maxH + "px");
		}

		function bindGalleryHeight() {
			var media = bodyEl.querySelector("[data-ff-gallery-root]");
			if (!media || media.dataset.ffGalHBound === "1") return;
			media.dataset.ffGalHBound = "1";
			media.querySelectorAll(".ff-product-modal__slide img").forEach(function (img) {
				if (img.complete) syncGalleryHeight();
				else img.addEventListener("load", syncGalleryHeight, { once: true });
			});
			window.setTimeout(syncGalleryHeight, 50);
			window.setTimeout(syncGalleryHeight, 300);
		}

		function isMeaningfulMeta(value) {
			if (value == null) return false;
			var text = String(value)
				.replace(/<[^>]+>/g, "")
				.replace(/\u00a0/g, " ")
				.trim()
				.toLowerCase();
			return !!text && text !== "n. v." && text !== "n/a" && text !== "-";
		}

		function renderMetaRow(label, valueHtml) {
			if (!isMeaningfulMeta(valueHtml)) return "";
			return (
				'<div class="ff-product-modal__meta-row">' +
				"<dt>" +
				escapeHtml(label) +
				"</dt>" +
				"<dd>" +
				valueHtml +
				"</dd>" +
				"</div>"
			);
		}

		function renderAttributes(attrs) {
			if (!Array.isArray(attrs) || !attrs.length) return "";
			var rows = attrs
				.map(function (attr) {
					var name = attr.name || attr.taxonomy || "";
					var terms = Array.isArray(attr.terms)
						? attr.terms
								.map(function (t) {
									return t.name || t.label || "";
								})
								.filter(Boolean)
								.join(", ")
						: attr.options
						? (Array.isArray(attr.options) ? attr.options : []).join(", ")
						: "";
					if (!name || !terms || attr.has_variations) return "";
					return renderMetaRow(name, escapeHtml(terms));
				})
				.filter(Boolean)
				.join("");
			return rows
				? '<dl class="ff-product-modal__meta ff-product-modal__meta--attrs">' + rows + "</dl>"
				: "";
		}

		function renderCategories(cats) {
			if (!Array.isArray(cats) || !cats.length) return "";
			var html = cats
				.map(function (c) {
					var name = c.name || "";
					if (!name) return "";
					if (c.permalink || c.link) {
						return (
							'<a href="' +
							escapeHtml(c.permalink || c.link) +
							'">' +
							escapeHtml(name) +
							"</a>"
						);
					}
					return escapeHtml(name);
				})
				.filter(Boolean)
				.join(", ");
			return renderMetaRow("Kategorie", html);
		}

		function renderTags(tags) {
			if (!Array.isArray(tags) || !tags.length) return "";
			var html = tags
				.map(function (t) {
					return t.name ? escapeHtml(t.name) : "";
				})
				.filter(Boolean)
				.join(", ");
			return renderMetaRow("Schlagwörter", html);
		}

		function renderTaxNote() {
			return '<p class="ff-product-buy__tax">zzgl. Versandkosten | inkl. MwSt</p>';
		}

		function renderPriceBlock(p) {
			var prices = p.prices || {};
			var current = formatPrice(prices, "price");
			var priceInner = "";
			if (!current && p.price_html) {
				priceInner = '<div class="ff-product-modal__price">' + p.price_html + "</div>";
			} else if (current) {
				var regular = formatPrice(prices, "regular_price");
				var onSale =
					p.on_sale ||
					(regular &&
						prices.regular_price &&
						prices.price &&
						prices.regular_price !== prices.price);

				if (onSale && regular && regular !== current) {
					priceInner =
						'<p class="ff-product-modal__price">' +
						'<span class="ff-product-modal__price-sale">' +
						escapeHtml(current) +
						"</span> " +
						'<s class="ff-product-modal__price-regular">' +
						escapeHtml(regular) +
						"</s>" +
						"</p>";
				} else {
					priceInner = '<p class="ff-product-modal__price">' + escapeHtml(current) + "</p>";
				}
			}
			if (!priceInner) return "";
			return (
				'<div class="ff-product-buy__price-row">' + priceInner + renderTaxNote() + "</div>"
			);
		}

		function renderStock(p) {
			var text =
				(p.stock_availability && (p.stock_availability.text || p.stock_availability)) ||
				"";
			if (typeof text !== "string") text = "";
			if (!text) {
				if (p.is_in_stock === false) text = "Nicht vorrätig";
				else if (p.is_on_backorder) text = "Nachlieferung";
				else if (p.is_in_stock) text = "Auf Lager";
			}
			if (!text) return "";
			var cls =
				p.is_in_stock === false
					? " is-out"
					: p.is_on_backorder
					? " is-backorder"
					: " is-in";
			return (
				'<span class="ff-product-buy__fact ff-product-modal__fact' +
				cls +
				'">' +
				'<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M3.5 8 12 4l8.5 4v8L12 20l-8.5-4V8z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><path d="M12 12.2 20.5 8M12 12.2V20M12 12.2 3.5 8" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/></svg>' +
				escapeHtml(text) +
				"</span>"
			);
		}

		function plainText(html) {
			return String(html || "")
				.replace(/<[^>]+>/g, " ")
				.replace(/&nbsp;/g, " ")
				.replace(/\s+/g, " ")
				.trim();
		}

		function deliveryLabel(p) {
			var shortText = plainText(p.short_description);
			var raw = (shortText + " " + plainText(p.description)).trim();
			var match = raw.match(/Lieferzeit\s*:?\s*([0-9]+\s*[–\-]\s*[0-9]+|[0-9]+)/i);
			if (match) {
				var span = match[1].replace(/\s+/g, "").replace(/-/g, "–");
				return "Lieferung in " + span + " Tagen";
			}
			if (/sofort/i.test(shortText)) {
				return "Lieferung in 1–2 Tagen";
			}
			return "";
		}

		function deliveryView(p) {
			var ext = (p && p.extensions && p.extensions.fairflock) || {};
			if (typeof ext.delivery_label === "string" && ext.delivery_label) {
				return {
					label: ext.delivery_label,
					tooltip: typeof ext.delivery_tooltip === "string" ? ext.delivery_tooltip : ""
				};
			}
			var label = deliveryLabel(p);
			return label ? { label: label, tooltip: "" } : null;
		}

		function deliveryInfo(tooltip) {
			if (!tooltip) return "";
			return (
				'<span class="ff-delivery-info">' +
				'<button type="button" class="ff-delivery-info__btn" aria-label="Hinweis zur Lieferzeit"><span aria-hidden="true">i</span></button>' +
				'<span class="ff-delivery-info__tip" role="tooltip">' +
				escapeHtml(tooltip) +
				"</span></span>"
			);
		}

		function renderFacts(p) {
			var stock = renderStock(p);
			var delivery = deliveryView(p);
			if (!stock && !delivery) return "";
			var ship = delivery
				? (stock
						? '<span class="ff-product-buy__fact-rule ff-product-modal__fact-rule" aria-hidden="true"></span>'
						: "") +
				  '<span class="ff-product-buy__fact ff-product-modal__fact">' +
				  '<svg viewBox="0 0 24 24" width="18" height="16" aria-hidden="true"><path d="M2.5 7.5h11v7.5h-11z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><path d="M13.5 10.5h4.2L21 14v1.5h-7.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><circle cx="6.5" cy="17.2" r="1.5" fill="none" stroke="currentColor" stroke-width="1.75"/><circle cx="17" cy="17.2" r="1.5" fill="none" stroke="currentColor" stroke-width="1.75"/></svg>' +
				  escapeHtml(delivery.label) +
				  deliveryInfo(delivery.tooltip) +
				  "</span>"
				: "";
			return '<p class="ff-product-buy__facts ff-product-modal__facts">' + stock + ship + "</p>";
		}

		function renderProductInfos(p) {
			var rows =
				(p.sku ? renderMetaRow("Art.-Nr.", escapeHtml(p.sku)) : "") +
				renderTags(p.tags) +
				renderCategories(p.categories) +
				(p.formatted_weight ? renderMetaRow("Gewicht", escapeHtml(p.formatted_weight)) : "") +
				(p.formatted_dimensions
					? renderMetaRow("Maße", escapeHtml(p.formatted_dimensions))
					: "");
			if (!rows) return "";
			return (
				'<div class="ff-product-infos">' +
				'<span class="ff-product-infos__label">Produktinfos</span>' +
				'<button type="button" class="ff-product-infos__btn" aria-label="Produktinformationen anzeigen"><span aria-hidden="true">i</span></button>' +
				'<span class="ff-product-infos__tip" role="tooltip">' +
				'<dl class="ff-product-infos__meta">' +
				rows +
				"</dl></span></div>"
			);
		}

		function renderRating(p) {
			var rating = Number(p.average_rating);
			var count = Number(p.review_count) || 0;
			if (!isFinite(rating) || rating <= 0) return "";
			return (
				'<p class="ff-product-modal__rating">' +
				'<span aria-hidden="true">★</span> ' +
				escapeHtml(rating.toFixed(1).replace(".", ",")) +
				(count
					? ' <span class="ff-product-modal__rating-count">(' +
					  count +
					  " Bewertung" +
					  (count === 1 ? "" : "en") +
					  ")</span>"
					: "") +
				"</p>"
			);
		}

		function getPersonalization(p) {
			var ext = (p && p.extensions && p.extensions.fairflock) || {};
			return {
				enabled: !!ext.enabled,
				markup: typeof ext.markup === "string" ? ext.markup : "",
				tableHtml: typeof ext.table_html === "string" ? ext.table_html : ""
			};
		}

		function renderProduct(p) {
			currentProduct = p;
			var images = collectImages(p);
			var shortDesc = p.short_description || "";
			var longDesc = p.description || "";
			var longPlain = plainText(longDesc);
			var shortPlain = plainText(shortDesc);
			var shortIsDistinct =
				!!shortPlain &&
				(!longPlain || shortPlain.replace(/\s+/g, "") !== longPlain.replace(/\s+/g, ""));
			var purchasable = p.is_purchasable !== false && p.is_in_stock !== false;
			var sizePicker = renderSizePicker(p);
			var hasOptions = !!p.has_options || (Array.isArray(p.variations) && p.variations.length > 0);
			var canChooseHere = !!sizePicker;
			var personalization = getPersonalization(p);
			var personalizationHtml =
				(!hasOptions || canChooseHere) && personalization.enabled && personalization.markup
					? personalization.markup
					: "";

			var optionsNote =
				hasOptions && !canChooseHere
					? '<p class="ff-product-modal__note">Varianten und Optionen wählst du auf der Produktseite.</p>'
					: "";

			/* Langbeschreibung als Akkordeon „Produktdetails“, standardmäßig ausgeklappt */
			var detailsHtmlAcc = longPlain
				? '<details class="ff-product-excerpt-acc ff-product-buy__details-acc ff-product-modal__details-acc" open>' +
				  '<summary class="ff-product-excerpt-acc__summary">' +
				  '<span class="ff-product-excerpt-acc__title">Produktdetails</span>' +
				  '<span class="ff-product-excerpt-acc__icon" aria-hidden="true"></span>' +
				  "</summary>" +
				  '<div class="ff-product-excerpt-acc__clip">' +
				  '<div class="ff-product-excerpt-acc__clip-inner">' +
				  '<div class="ff-product-excerpt-acc__body">' +
				  '<div class="ff-product-modal__description ff-product-buy__description">' +
				  longDesc +
				  "</div>" +
				  "</div></div></div>" +
				  "</details>"
				: "";

			/* Kurzbeschreibung immer als Akkordeon, standardmäßig eingeklappt */
			var excerptHtml = shortIsDistinct
				? '<details class="ff-product-excerpt-acc ff-product-modal__excerpt ff-product-buy__excerpt">' +
				  '<summary class="ff-product-excerpt-acc__summary">' +
				  '<span class="ff-product-excerpt-acc__title">Weitere Informationen</span>' +
				  '<span class="ff-product-excerpt-acc__icon" aria-hidden="true"></span>' +
				  "</summary>" +
				  '<div class="ff-product-excerpt-acc__clip">' +
				  '<div class="ff-product-excerpt-acc__clip-inner">' +
				  '<div class="ff-product-excerpt-acc__body">' +
				  shortDesc +
				  "</div></div></div>" +
				  "</details>"
				: "";

			var tableHtml = personalization.tableHtml || "";
			var accStack =
				detailsHtmlAcc || tableHtml || excerptHtml
					? '<div class="ff-product-acc-stack">' +
					  detailsHtmlAcc +
					  tableHtml +
					  excerptHtml +
					  "</div>"
					: "";
			var productInfosHtml = renderProductInfos(p);
			var attrsHtml = renderAttributes(p.attributes);

			/* Pegador-Test: Close-Zeile → Titel → Galerie → Kaufblock → Details darunter */
			var titleHtml =
				'<div class="ff-product-modal__title-bar">' +
				'<div class="ff-product-modal__chrome" aria-hidden="true"></div>' +
				'<h2 id="ffProductTitle" class="ff-product-modal__title">' +
				safeText(p.name || "") +
				"</h2>" +
				"</div>";

			/* Mobil: Personalisierung erst nach „Konfigurieren“. Desktop: Pegador – alles offen. */
			var isMobileModal =
				typeof window.matchMedia === "function" &&
				window.matchMedia("(max-width: 781px)").matches;
			var startsCollapsed =
				isMobileModal && personalization.enabled && !!personalizationHtml;

			var priceHtml =
				'<div class="ff-product-modal__head">' + renderPriceBlock(p) + "</div>";
			var factsHtml = renderFacts(p);

			var detailsHtml =
				'<div class="ff-product-modal__details-below">' +
				accStack +
				attrsHtml +
				optionsNote +
				productInfosHtml +
				"</div>";

			var permalink = typeof p.permalink === "string" ? p.permalink : "";
			var fullLink = permalink
				? '<a class="ff-product-modal__full" href="' +
				  escapeHtml(permalink) +
				  '">Zum Produkt <span aria-hidden="true">›</span></a>'
				: "";

			bodyEl.innerHTML =
				'<div class="ff-product-modal__grid">' +
				titleHtml +
				renderGallery(images) +
				'<div class="ff-product-modal__copy">' +
				'<div class="ff-product-modal__scroll">' +
				priceHtml +
				"</div>" +
				'<div class="ff-product-modal__actions' +
				(startsCollapsed ? " is-collapsed" : "") +
				'">' +
				(startsCollapsed
					? '<button type="button" class="ff-product-modal__collapse" data-ff-collapse aria-expanded="false" aria-label="Konfiguration einklappen">' +
					  '<svg class="ff-chevron ff-chevron--up" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
					  "</button>"
					: "") +
				'<div class="ff-product-modal__config">' +
				'<div class="ff-product-modal__config-clip">' +
				sizePicker +
				(personalizationHtml
					? '<div class="ff-product-modal__personalization">' +
					  '<p class="ff-product-modal__sizes-label">Dein Design</p>' +
					  personalizationHtml +
					  "</div>"
					: "") +
				(!purchasable && !hasOptions
					? '<p class="ff-product-modal__stock">Derzeit nicht verfügbar</p>'
					: "") +
				'<div class="ff-product-modal__buttons">' +
				(purchasable && (!hasOptions || canChooseHere)
					? '<button type="button" class="ff-product-modal__cart" data-ff-add-id="' +
					  String(p.id) +
					  '"' +
					  (personalization.enabled ? ' data-ff-personalized="1"' : "") +
					  ">Hinzufügen</button>"
					: "") +
				"</div>" +
				'<p class="ff-product-modal__status" id="ffProductStatus" hidden></p>' +
				"</div></div>" +
				(startsCollapsed
					? '<button type="button" class="ff-product-modal__configure" data-ff-configure>Konfigurieren</button>'
					: "") +
				"</div>" +
				(function () {
					var trustHtml =
						typeof window.fairflockGoogleTrustHtml === "string"
							? window.fairflockGoogleTrustHtml
							: "";
					if (!factsHtml && !trustHtml) {
						return "";
					}
					return (
						'<div class="ff-product-buy__meta ff-product-modal__meta">' +
						(factsHtml || "") +
						(trustHtml || "") +
						"</div>"
					);
				})() +
				fullLink +
				detailsHtml +
				"</div></div>";

			setGalleryIndex(0);
			bindGallerySwipe();
			bindGalleryHeight();

			if (typeof window.fairflockEnhanceSizePills === "function") {
				window.fairflockEnhanceSizePills(bodyEl);
			}

			var persRoot = bodyEl.querySelector("[data-ff-personalization]");
			if (persRoot && typeof window.fairflockInitPersonalization === "function") {
				window.fairflockInitPersonalization(persRoot);
			}
		}

		function openModal() {
			layer.classList.add("is-open");
			layer.setAttribute("aria-hidden", "false");
			document.body.classList.add("is-ff-product-open");
			window.setTimeout(function () {
				if (closeBtn) closeBtn.focus();
			}, 40);
		}

		function closeModal() {
			layer.classList.remove("is-open");
			layer.setAttribute("aria-hidden", "true");
			document.body.classList.remove("is-ff-product-open");
			galleryImages = [];
			galleryIndex = 0;
			currentProduct = null;
			selectedOptions = {};
		}

		function loadProduct(slug) {
			var seq = ++requestSeq;
			renderLoading();
			openModal();

			var url =
				productsApi +
				(productsApi.indexOf("?") === -1 ? "?" : "&") +
				"slug=" +
				encodeURIComponent(slug);

			fetch(url, {
				credentials: "same-origin",
				headers: { Accept: "application/json" }
			})
				.then(function (res) {
					if (!res.ok) throw new Error("load failed");
					return res.json();
				})
				.then(function (data) {
					if (seq !== requestSeq) return;
					var list = Array.isArray(data) ? data : data ? [data] : [];
					if (!list.length) {
						renderError("Produkt nicht gefunden.");
						return;
					}
					renderProduct(list[0]);
				})
				.catch(function () {
					if (seq !== requestSeq) return;
					renderError("Produkt konnte nicht geladen werden.");
				});
		}

		function fetchProductBySlug(slug) {
			if (!slug) {
				return Promise.reject(new Error("missing slug"));
			}
			var url =
				productsApi +
				(productsApi.indexOf("?") === -1 ? "?" : "&") +
				"slug=" +
				encodeURIComponent(slug);
			return fetch(url, {
				credentials: "same-origin",
				headers: { Accept: "application/json" }
			})
				.then(function (res) {
					if (!res.ok) throw new Error("load failed");
					return res.json();
				})
				.then(function (data) {
					var list = Array.isArray(data) ? data : data ? [data] : [];
					if (!list.length) {
						throw new Error("not found");
					}
					return list[0];
				});
		}

		function setStatus(msg, isError) {
			var el = document.getElementById("ffProductStatus");
			if (!el) return;
			el.hidden = !msg;
			el.textContent = msg || "";
			el.classList.toggle("is-error", !!isError);
		}

		function finishAddSuccess() {
			setStatus("Zum Warenkorb hinzugefügt.");
			closeModal();
			window.setTimeout(function () {
				if (typeof window.fairflockOnAddedToCart === "function") {
					window.fairflockOnAddedToCart();
					return;
				}
				document.body.dispatchEvent(new CustomEvent("wc-blocks_added_to_cart"));
				if (typeof window.fairflockOpenCart === "function") {
					window.fairflockOpenCart();
				}
			}, 180);
		}

		function validatePersonalizationClient() {
			var root = bodyEl.querySelector("[data-ff-personalization]");
			if (!root) return "";

			var both = root.getAttribute("data-ff-both");
			var mode = "upload";
			if (both) {
				var checked = root.querySelector('input[name="fairflock_personalization_mode"]:checked');
				mode = checked ? checked.value : "upload";
			} else if (root.querySelector('input[name="fairflock_personal_text"]') && !root.querySelector('input[name="fairflock_logo_upload"]')) {
				mode = "text";
			}

			if (mode === "upload") {
				var file = root.querySelector('input[name="fairflock_logo_upload"]');
				if (!file || !file.files || !file.files.length) {
					return root.getAttribute("data-ff-msg-upload") || "Bitte Datei hochladen.";
				}
			} else {
				var text = root.querySelector('input[name="fairflock_personal_text"]');
				if (!text || !String(text.value || "").trim()) {
					return root.getAttribute("data-ff-msg-text") || "Bitte Text eingeben.";
				}
			}
			return "";
		}

		function addPersonalizedToCart(productId, btn) {
			var err = validatePersonalizationClient();
			if (err) {
				setStatus(err, true);
				return;
			}

			var root = bodyEl.querySelector("[data-ff-personalization]");
			var fd = new FormData();
			fd.append("id", String(productId));
			fd.append("quantity", "1");
			if (currentProduct && variationAttrs(currentProduct).length) {
				var variationId = selectedVariationId(currentProduct);
				if (!variationId) {
					setStatus(missingSizeMessage(currentProduct), true);
					return;
				}
				fd.append("variation_id", String(variationId));
			}

			if (root) {
				var modeInput = root.querySelector('input[name="fairflock_personalization_mode"]:checked');
				if (modeInput) {
					fd.append("fairflock_personalization_mode", modeInput.value);
				}
				var textInput = root.querySelector('input[name="fairflock_personal_text"]');
				if (textInput && !textInput.disabled) {
					fd.append("fairflock_personal_text", textInput.value || "");
				}
				var fileInput = root.querySelector('input[name="fairflock_logo_upload"]');
				if (fileInput && !fileInput.disabled && fileInput.files && fileInput.files[0]) {
					fd.append("fairflock_logo_upload", fileInput.files[0]);
				}
			}

			if (btn) {
				btn.disabled = true;
				btn.setAttribute("aria-busy", "true");
			}
			setStatus("");

			fetch(personalizedAddApi, {
				method: "POST",
				credentials: "same-origin",
				headers: {
					Accept: "application/json",
					"X-WP-Nonce": window.fairflockRestNonce || ""
				},
				body: fd
			})
				.then(function (res) {
					return res.json().then(function (data) {
						return { ok: res.ok, data: data };
					});
				})
				.then(function (result) {
					if (!result.ok) {
						var msg =
							(result.data && (result.data.message || (result.data.data && result.data.data.message))) ||
							"Leider nicht hinzugefügt. Bitte erneut versuchen.";
						throw new Error(msg);
					}
					/* Store-API-Token nach Session-Add neu ziehen, damit der Drawer denselben Cart sieht. */
					return ensureCartAuth().then(function () {
						finishAddSuccess();
					});
				})
				.catch(function (e) {
					var msg = (e && e.message) || "";
					msg = msg.replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
					if (!msg || /kritischer Fehler/i.test(msg)) {
						msg = "Leider nicht hinzugefügt. Bitte erneut versuchen.";
					}
					setStatus(msg, true);
				})
				.finally(function () {
					if (btn) {
						btn.disabled = false;
						btn.removeAttribute("aria-busy");
					}
				});
		}

		function missingSizeMessage(p) {
			var names = variationAttrs(p)
				.filter(function (attr) {
					return !selectedOptions[attr.name];
				})
				.map(function (attr) {
					return attr.name;
				});
			if (!names.length) return "Diese Kombination ist nicht verfügbar.";
			return "Bitte " + names.join(" und ") + " wählen.";
		}

		function primeQuickAddOptions(p) {
			selectedOptions = {};
			var attrs = variationAttrs(p);
			attrs.forEach(function (attr) {
				if (!attr || !Array.isArray(attr.terms) || !attr.terms.length) {
					return;
				}
				var terms = attr.terms.filter(function (term) {
					return termIsOffered(p, attr, term);
				});
				if (!terms.length) {
					return;
				}
				var preferred =
					terms.find(function (term) {
						return !!term.default;
					}) || terms[0];
				var value = preferred.slug || preferred.name || "";
				if (value) {
					selectedOptions[attr.name] = value;
				}
			});
		}

		function addToCart(productId, btn) {
			setStatus("");
			var cartId = Number(productId);
			var variationData = [];
			if (currentProduct && variationAttrs(currentProduct).length) {
				cartId = selectedVariationId(currentProduct);
				variationData = selectedVariationData(currentProduct);
				if (!cartId) {
					setStatus(missingSizeMessage(currentProduct), true);
					return;
				}
			}

			if (btn && btn.getAttribute("data-ff-personalized") === "1") {
				addPersonalizedToCart(productId, btn);
				return;
			}

			if (btn) {
				btn.disabled = true;
				btn.setAttribute("aria-busy", "true");
			}

			ensureCartAuth()
				.then(function () {
					return fetch(addItemApi, {
						method: "POST",
						credentials: "same-origin",
						headers: cartAuthHeaders({ "Content-Type": "application/json" }),
						body: JSON.stringify(
							variationData.length
								? { id: cartId, quantity: 1, variation: variationData }
								: { id: cartId, quantity: 1 }
						)
					});
				})
				.then(function (res) {
					captureCartAuth(res);
					if (!res.ok) throw new Error("add failed");
					return res.json();
				})
				.then(function () {
					finishAddSuccess();
				})
				.catch(function () {
					setStatus("Leider nicht hinzugefügt. Bitte erneut versuchen.", true);
				})
				.finally(function () {
					if (btn) {
						btn.disabled = false;
						btn.removeAttribute("aria-busy");
					}
				});
		}

		function quickAddFromThumb(btn) {
			if (!btn) return;
			var directId = btn.getAttribute("data-ff-add-id");
			if (directId) {
				currentProduct = null;
				selectedOptions = {};
				addToCart(directId, btn);
				return;
			}

			var productHref =
				btn.getAttribute("data-ff-product-url") ||
				(btn.closest(".ff-prod-card__media") &&
				btn.closest(".ff-prod-card__media").querySelector("a[href]")
					? btn.closest(".ff-prod-card__media").querySelector("a[href]").href
					: "");
			var slug = productSlugFromUrl(productHref);
			if (!slug) {
				return;
			}

			fetchProductBySlug(slug)
				.then(function (product) {
					currentProduct = product;
					primeQuickAddOptions(product);
					if (btn.getAttribute("data-ff-personalized") === "1") {
						loadProduct(slug);
						return;
					}
					if (variationAttrs(product).length && !selectedVariationId(product)) {
						loadProduct(slug);
						return;
					}
					addToCart(String(product.id || ""), btn);
				})
				.catch(function () {
					loadProduct(slug);
				});
		}

		document.addEventListener("click", function (e) {
			var sizeBtn = e.target.closest && e.target.closest("button[data-ff-size-attr]");
			if (!sizeBtn || !layer.contains(sizeBtn)) return;
			e.preventDefault();
			var attrName = sizeBtn.getAttribute("data-ff-size-attr");
			var value = sizeBtn.getAttribute("data-ff-size-value") || "";
			if (!attrName || !value) return;
			selectedOptions[attrName] = value;
			var group = sizeBtn.closest(".ff-product-modal__sizes");
			if (group) {
				group.querySelectorAll("button[data-ff-size-attr]").forEach(function (btn) {
					var on = btn === sizeBtn;
					btn.classList.toggle("is-selected", on);
					btn.setAttribute("aria-pressed", on ? "true" : "false");
				});
			}
			setStatus("");
		});

		document.addEventListener(
			"click",
			function (e) {
				var galleryGoto = e.target.closest && e.target.closest("[data-ff-gallery-goto]");
				if (galleryGoto && layer.contains(galleryGoto)) {
					e.preventDefault();
					if (isGalleryZoomed()) return;
					var goto = Number(galleryGoto.getAttribute("data-ff-gallery-goto"));
					if (isFinite(goto)) setGalleryIndex(goto);
					return;
				}

				var galleryBtn = e.target.closest && e.target.closest("[data-ff-gallery]");
				if (galleryBtn && layer.contains(galleryBtn)) {
					e.preventDefault();
					if (isGalleryZoomed()) return;
					var dir = galleryBtn.getAttribute("data-ff-gallery");
					setGalleryIndex(galleryIndex + (dir === "next" ? 1 : -1));
					return;
				}

				var configureBtn = e.target.closest && e.target.closest("[data-ff-configure]");
				if (configureBtn && layer.contains(configureBtn)) {
					e.preventDefault();
					var openPanel = configureBtn.closest(".ff-product-modal__actions");
					if (openPanel) {
						openPanel.classList.remove("is-collapsed");
						var openToggle = openPanel.querySelector("[data-ff-collapse]");
						if (openToggle) openToggle.setAttribute("aria-expanded", "true");
					}
					return;
				}

				var collapseBtn = e.target.closest && e.target.closest("[data-ff-collapse]");
				if (collapseBtn && layer.contains(collapseBtn)) {
					e.preventDefault();
					var closePanel = collapseBtn.closest(".ff-product-modal__actions");
					if (closePanel) {
						closePanel.classList.add("is-collapsed");
						collapseBtn.setAttribute("aria-expanded", "false");
					}
					return;
				}

				var addBtn = e.target.closest && e.target.closest("[data-ff-add-id]");
				if (addBtn && layer.contains(addBtn)) {
					e.preventDefault();
					addToCart(addBtn.getAttribute("data-ff-add-id"), addBtn);
					return;
				}

				var thumbCartBtn = e.target.closest && e.target.closest("[data-ff-thumb-cart]");
				if (thumbCartBtn) {
					e.preventDefault();
					e.stopPropagation();
					quickAddFromThumb(thumbCartBtn);
					return;
				}

				var a = e.target.closest && e.target.closest("a");
				if (!isProductLink(a)) return;
				if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

				var slug = productSlugFromUrl(a.href);
				if (!slug) return;

				e.preventDefault();
				loadProduct(slug);
			},
			true
		);

		if (closeBtn) {
			closeBtn.addEventListener("click", function () {
				closeModal();
			});
		}
		if (backdrop) {
			backdrop.addEventListener("click", function () {
				closeModal();
			});
		}
		document.addEventListener("keydown", function (e) {
			if (!layer.classList.contains("is-open")) return;
			if (e.key === "Escape") {
				closeModal();
				return;
			}
			if (galleryImages.length > 1 && (e.key === "ArrowLeft" || e.key === "ArrowRight")) {
				e.preventDefault();
				setGalleryIndex(galleryIndex + (e.key === "ArrowRight" ? 1 : -1));
			}
		});

		ensureCartAuth().catch(function () {
			/* optional preload */
		});
	});
})();
