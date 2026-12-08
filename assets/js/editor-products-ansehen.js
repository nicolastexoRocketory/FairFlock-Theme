/**
 * Product slider/collection: Ansehen colors + image aspect (1:1 / 2:3 / 3:4).
 * Stored in block metadata (ffProdViewBg / ffProdViewFg / ffProdAspect).
 *
 * Aspect is per slider shell. Outer .ff-prod-slider is the source of truth;
 * inner collection/track stay in sync. Editor preview must inherit the same
 * way as the frontend (no fake 1:1 on a child that has no local setting).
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

	var SHELL_SYNC_CLASSES = [
		"ff-prod-slider",
		"ff-prod-slider__track",
		"ff-shop__collection",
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

	function isShellSyncTarget(className) {
		for (var i = 0; i < SHELL_SYNC_CLASSES.length; i++) {
			if (hasClass(className, SHELL_SYNC_CLASSES[i])) {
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

	/** Only what is stored on THIS block (meta or class) — no default 1:1. */
	function getLocalAspect(attributes) {
		var meta = getMeta(attributes);
		if (
			meta.ffProdAspect === "2-3" ||
			meta.ffProdAspect === "3-4" ||
			meta.ffProdAspect === "1-1"
		) {
			return meta.ffProdAspect;
		}
		var className = (attributes && attributes.className) || "";
		if (hasClass(className, "ff-prod-aspect--23")) {
			return "2-3";
		}
		if (hasClass(className, "ff-prod-aspect--34")) {
			return "3-4";
		}
		if (hasClass(className, "ff-prod-aspect--11")) {
			return "1-1";
		}
		return "";
	}

	function getParentSliderAspect(clientId) {
		if (!clientId || !wp.data || !wp.data.select) {
			return "";
		}
		var select = wp.data.select("core/block-editor");
		if (!select || !select.getBlockParents || !select.getBlock) {
			return "";
		}
		var parents = select.getBlockParents(clientId) || [];
		for (var i = parents.length - 1; i >= 0; i--) {
			var block = select.getBlock(parents[i]);
			if (!block || !block.attributes) {
				continue;
			}
			var className = block.attributes.className || "";
			if (!hasClass(className, "ff-prod-slider")) {
				continue;
			}
			var local = getLocalAspect(block.attributes);
			if (local) {
				return local;
			}
		}
		return "";
	}

	/**
	 * Dropdown value: local setting, else parent slider, else 1:1.
	 * Matches frontend inheritance (child without token inherits parent var).
	 */
	function resolveAspect(attributes, clientId) {
		var local = getLocalAspect(attributes);
		if (local) {
			return local;
		}
		var parentAspect = getParentSliderAspect(clientId);
		if (parentAspect) {
			return parentAspect;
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

	function patchBlockAspect(blockId, aspect) {
		if (!blockId || !wp.data || !wp.data.select || !wp.data.dispatch) {
			return;
		}
		var select = wp.data.select("core/block-editor");
		var dispatch = wp.data.dispatch("core/block-editor");
		if (!select || !dispatch || !select.getBlock) {
			return;
		}
		var block = select.getBlock(blockId);
		if (!block || !block.attributes) {
			return;
		}
		var className = block.attributes.className || "";
		if (!isShellSyncTarget(className)) {
			return;
		}
		var nextAspect = normalizeAspect(aspect);
		var meta = Object.assign({}, block.attributes.metadata || {});
		meta.ffProdAspect = nextAspect;
		dispatch.updateBlockAttributes(blockId, {
			className: rewriteAspectClass(className, nextAspect),
			metadata: meta,
		});
	}

	function syncAspectClass(props, aspect) {
		var className = props.attributes.className || "";
		var next = rewriteAspectClass(className, aspect);
		if (next !== className) {
			props.setAttributes({ className: next });
		}
	}

	/** Align outer slider + inner collection of THIS shell only. */
	function syncShellAspect(props, aspect) {
		syncAspectClass(props, aspect);
		if (!props.clientId || !wp.data || !wp.data.select) {
			return;
		}
		var select = wp.data.select("core/block-editor");
		if (!select) {
			return;
		}

		var parents = (select.getBlockParents && select.getBlockParents(props.clientId)) || [];
		parents.forEach(function (parentId) {
			patchBlockAspect(parentId, aspect);
		});

		var walk = function (id) {
			var block = select.getBlock && select.getBlock(id);
			if (!block || !block.innerBlocks) {
				return;
			}
			block.innerBlocks.forEach(function (child) {
				if (!child || !child.clientId) {
					return;
				}
				patchBlockAspect(child.clientId, aspect);
				walk(child.clientId);
			});
		};
		walk(props.clientId);
	}

	var withProductCardControls = createHigherOrderComponent(function (BlockEdit) {
		return function (props) {
			if (!isProductsViewTarget(props)) {
				return el(BlockEdit, props);
			}

			var meta = getMeta(props.attributes);
			var bg = meta.ffProdViewBg || undefined;
			var fg = meta.ffProdViewFg || undefined;
			var aspect = resolveAspect(props.attributes, props.clientId);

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
								"Pro Slider. Ändern speichert am Slider und der Collection gemeinsam — wie im Frontend.",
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
								setMeta(props, { ffProdAspect: next });
								syncShellAspect(props, next);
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
			var local = getLocalAspect(props.attributes);
			var aspect = resolveAspect(props.attributes, props.clientId);
			var token = local ? aspectClassName(local) : "";
			var style = Object.assign({}, (props.wrapperProps && props.wrapperProps.style) || {});
			if (meta.ffProdViewBg) {
				style["--ff-prod-view-bg"] = meta.ffProdViewBg;
			}
			if (meta.ffProdViewFg) {
				style["--ff-prod-view-fg"] = meta.ffProdViewFg;
			}
			/*
			 * Only set --ff-product-aspect when THIS block owns a setting.
			 * Otherwise inherit from parent .ff-prod-slider — same as frontend.
			 */
			if (local) {
				style["--ff-product-aspect"] = aspectCss(local);
			} else if (style["--ff-product-aspect"]) {
				delete style["--ff-product-aspect"];
			}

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
