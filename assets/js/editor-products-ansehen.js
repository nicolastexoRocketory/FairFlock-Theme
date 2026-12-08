/**
 * Product slider/collection: Ansehen colors + image aspect (1:1 / 2:3 / 3:4).
 * Stored in block metadata (ffProdViewBg / ffProdViewFg / ffProdAspect).
 */
(function (wp, config) {
	if (
		!wp ||
		!wp.hooks ||
		!wp.compose ||
		!wp.element ||
		!wp.blockEditor ||
		!wp.components
	) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var PanelColorSettings = wp.blockEditor.PanelColorSettings;
	var SelectControl = wp.components.SelectControl;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var i18n = (config && config.i18n) || {};

	var TARGET_CLASSES = [
		"ff-pattern-products--woo",
		"ff-prod-slider",
		"ff-prod-slider__track",
		"ff-shop__collection",
		"ff-pattern-products__shell",
	];

	var ASPECT_CLASSES = [
		"ff-prod-aspect--11",
		"ff-prod-aspect--23",
		"ff-prod-aspect--34",
	];

	var ASPECT_MAP = {
		"1-1": { className: "ff-prod-aspect--11", css: "1 / 1" },
		"2-3": { className: "ff-prod-aspect--23", css: "2 / 3" },
		"3-4": { className: "ff-prod-aspect--34", css: "3 / 4" },
	};

	function hasClass(className, token) {
		return (
			typeof className === "string" &&
			(" " + className + " ").indexOf(" " + token + " ") !== -1
		);
	}

	function isProductsViewTarget(props) {
		var className = props.attributes && props.attributes.className;
		if (!className) {
			return false;
		}
		for (var i = 0; i < TARGET_CLASSES.length; i++) {
			if (hasClass(className, TARGET_CLASSES[i])) {
				return true;
			}
		}
		return false;
	}

	function getMeta(attributes) {
		return (attributes && attributes.metadata) || {};
	}

	function setMeta(props, patch) {
		var meta = Object.assign({}, getMeta(props.attributes), patch);
		Object.keys(patch).forEach(function (key) {
			if (patch[key] === "" || patch[key] == null) {
				delete meta[key];
			}
		});
		props.setAttributes({ metadata: meta });
	}

	function setMetaColor(props, key, value) {
		var patch = {};
		patch[key] = value || "";
		setMeta(props, patch);
	}

	function normalizeAspect(value) {
		if (value === "2-3" || value === "3-4" || value === "1-1") {
			return value;
		}
		return "1-1";
	}

	function aspectClassName(aspect) {
		var entry = ASPECT_MAP[normalizeAspect(aspect)];
		return (entry && entry.className) || "";
	}

	function aspectCss(aspect) {
		var entry = ASPECT_MAP[normalizeAspect(aspect)];
		return (entry && entry.css) || "";
	}

	function rewriteAspectClass(className, aspect) {
		var nextToken = aspectClassName(aspect);
		var parts = String(className || "")
			.split(/\s+/)
			.filter(Boolean)
			.filter(function (t) {
				return ASPECT_CLASSES.indexOf(t) === -1;
			});
		if (nextToken) {
			parts.push(nextToken);
		}
		return parts.join(" ");
	}

	function syncAspectClass(props, aspect) {
		var className = props.attributes.className || "";
		var next = rewriteAspectClass(className, aspect);
		if (next !== className) {
			props.setAttributes({ className: next });
		}
	}

	/**
	 * Aspect often lives on the outer .ff-prod-slider while the inspector
	 * is open on the inner product-collection track — keep both in sync.
	 */
	function syncParentSliderAspect(props, aspect) {
		if (!props.clientId || !wp.data || !wp.data.select || !wp.data.dispatch) {
			return;
		}
		var select = wp.data.select("core/block-editor");
		var dispatch = wp.data.dispatch("core/block-editor");
		if (!select || !dispatch || !select.getBlockParents) {
			return;
		}
		var nextAspect = normalizeAspect(aspect);
		var nextCss = aspectCss(nextAspect);
		var parents = select.getBlockParents(props.clientId) || [];
		parents.forEach(function (parentId) {
			var block = select.getBlock(parentId);
			if (!block || !block.attributes) {
				return;
			}
			var className = block.attributes.className || "";
			if (!hasClass(className, "ff-prod-slider")) {
				return;
			}
			var meta = Object.assign({}, block.attributes.metadata || {});
			meta.ffProdAspect = nextAspect === "1-1" ? "1-1" : nextAspect;
			var style = Object.assign({}, block.attributes.style || {});
			if (!style || typeof style !== "object") {
				style = {};
			}
			/* Block supports style as object; also clear leftover CSS var via class. */
			var nextClass = rewriteAspectClass(className, nextAspect);
			var patch = {
				className: nextClass,
				metadata: meta,
			};
			dispatch.updateBlockAttributes(parentId, patch);
			/* Ensure rendered inline var matches (core group style.spacing etc.). */
			if (typeof nextCss === "string" && nextCss) {
				var currentStyle =
					(block.attributes.style && typeof block.attributes.style === "object"
						? block.attributes.style
						: {}) || {};
				/* Inline --ff-product-aspect is applied via wrapper HOC / PHP, not style JSON. */
				void currentStyle;
			}
		});
	}

	var withProductCardControls = createHigherOrderComponent(function (BlockEdit) {
		return function (props) {
			if (!isProductsViewTarget(props)) {
				return el(BlockEdit, props);
			}

			var meta = getMeta(props.attributes);
			var bg = meta.ffProdViewBg || undefined;
			var fg = meta.ffProdViewFg || undefined;
			var aspect = normalizeAspect(meta.ffProdAspect);

			/*
			 * Dropdown defaults to 1:1 when metadata is empty, but a leftover
			 * ff-prod-aspect--23 class can still force portrait — heal on mount.
			 */
			wp.element.useEffect(
				function () {
					var className = (props.attributes && props.attributes.className) || "";
					var hasPortrait =
						hasClass(className, "ff-prod-aspect--23") ||
						hasClass(className, "ff-prod-aspect--34");
					var metaAspect = meta.ffProdAspect;
					if (
						hasPortrait &&
						(metaAspect === "1-1" || metaAspect === "" || metaAspect == null)
					) {
						setMeta(props, { ffProdAspect: "1-1" });
						syncAspectClass(props, "1-1");
						syncParentSliderAspect(props, "1-1");
					}
				},
				[props.clientId]
			);

			return el(
				Fragment,
				null,
				el(BlockEdit, props),
				el(
					InspectorControls,
					{ group: "styles" },
					el(
						PanelBody,
						{
							title: i18n.aspectPanel || "Produktbilder",
							initialOpen: true,
						},
						el(SelectControl, {
							label: i18n.aspectLabel || "Bildformat auf Karten",
							help:
								i18n.aspectHelp ||
								"Standard 1:1. Portrait 2:3 oder 3:4 nur für diese Sammlung.",
							value: aspect,
							options: [
								{
									label: i18n.aspect11 || "1:1 (Standard)",
									value: "1-1",
								},
								{
									label: i18n.aspect23 || "2:3 (Hochformat)",
									value: "2-3",
								},
								{
									label: i18n.aspect34 || "3:4 (Hochformat)",
									value: "3-4",
								},
							],
							onChange: function (value) {
								var next = normalizeAspect(value);
								/* Keep 1-1 explicit so save/render can clear leftover 2:3/3:4. */
								setMeta(props, {
									ffProdAspect: next === "1-1" ? "1-1" : next,
								});
								syncAspectClass(props, next);
								syncParentSliderAspect(props, next);
							},
						})
					),
					el(PanelColorSettings, {
						title: i18n.panel || "Ansehen-Button",
						initialOpen: false,
						colorSettings: [
							{
								value: bg,
								onChange: function (color) {
									setMetaColor(props, "ffProdViewBg", color);
								},
								label: i18n.background || "Hintergrund",
							},
							{
								value: fg,
								onChange: function (color) {
									setMetaColor(props, "ffProdViewFg", color);
								},
								label: i18n.text || "Text",
							},
						],
					})
				)
			);
		};
	}, "withFairflockProductCardControls");

	wp.hooks.addFilter(
		"editor.BlockEdit",
		"fairflock/products-ansehen-controls",
		withProductCardControls
	);

	var withProductCardWrapper = createHigherOrderComponent(function (BlockListBlock) {
		return function (props) {
			if (!isProductsViewTarget(props)) {
				return el(BlockListBlock, props);
			}

			var meta = getMeta(props.attributes);
			var aspect = normalizeAspect(meta.ffProdAspect);
			var token = aspectClassName(aspect);
			var css = aspectCss(aspect);
			var style = Object.assign({}, (props.wrapperProps && props.wrapperProps.style) || {});
			if (meta.ffProdViewBg) {
				style["--ff-prod-view-bg"] = meta.ffProdViewBg;
			}
			if (meta.ffProdViewFg) {
				style["--ff-prod-view-fg"] = meta.ffProdViewFg;
			}
			style["--ff-product-aspect"] = css || "1 / 1";

			var className = (props.wrapperProps && props.wrapperProps.className) || "";
			ASPECT_CLASSES.forEach(function (t) {
				if (hasClass(className, t) && t !== token) {
					className = (" " + className + " ")
						.replace(" " + t + " ", " ")
						.trim();
				}
			});
			if (token && !hasClass(className, token)) {
				className = (className ? className + " " : "") + token;
			}

			return el(
				BlockListBlock,
				Object.assign({}, props, {
					wrapperProps: Object.assign({}, props.wrapperProps, {
						style: style,
						className: className || undefined,
					}),
				})
			);
		};
	}, "withFairflockProductCardWrapper");

	wp.hooks.addFilter(
		"editor.BlockListBlock",
		"fairflock/products-ansehen-wrapper",
		withProductCardWrapper
	);
})(window.wp, window.fairflockProductsAnsehen || {});
