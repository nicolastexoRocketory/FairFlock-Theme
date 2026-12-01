<?php
/**
 * Darstellung: Nav-Design, Inhaltsbreite, Formen, Hero-Höhe.
 *
 * @package FairFlock
 * @since 0.9.173
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Desktop navigation layout choices.
 *
 * @since 0.9.259
 *
 * @return array<string, string>
 */
function fairflock_nav_layout_choices() {
	return array(
		'classic'       => __( 'Standard: Logo links, Menü mittig, Icons rechts', 'fairflock' ),
		'logo-center'   => __( 'Logo mittig, Menü links, Icons rechts', 'fairflock' ),
		'search-mid'    => __( 'Logo + Menü links, Suchleiste mittig, Icons rechts', 'fairflock' ),
		'search-center' => __( 'Logo links, Suchleiste mittig, Menü + Icons rechts', 'fairflock' ),
	);
}

/**
 * Current desktop navigation layout.
 *
 * @since 0.9.259
 *
 * @return string classic|logo-center|search-mid|search-center
 */
function fairflock_get_nav_layout() {
	$layout = (string) get_option( 'fairflock_nav_layout', 'classic' );
	$ok     = array_keys( fairflock_nav_layout_choices() );

	return in_array( $layout, $ok, true ) ? $layout : 'classic';
}

/**
 * Allowed header style keys.
 *
 * @since 0.9.173
 *
 * @return array<string, string> style => label
 */
function fairflock_header_style_choices() {
	return array(
		'floating' => __( 'Schwebend (abgerundet)', 'fairflock' ),
		'edge'     => __( 'Randlos (bis zum Rand, ohne Rundungen)', 'fairflock' ),
	);
}

/**
 * Content width choices.
 *
 * @since 0.9.186
 *
 * @return array<string, string>
 */
function fairflock_content_width_choices() {
	return array(
		'shell' => __( 'Inhaltsbreite (max. 1240px)', 'fairflock' ),
		'full'  => __( 'Volle Breite (nur Seitenabstand)', 'fairflock' ),
	);
}

/**
 * Shape / radius choices.
 *
 * @since 0.9.186
 *
 * @return array<string, string>
 */
function fairflock_shape_style_choices() {
	return array(
		'rounded' => __( 'Abgerundet', 'fairflock' ),
		'sharp'   => __( 'Eckig', 'fairflock' ),
	);
}

/**
 * Mega menu width choices.
 *
 * @since 0.9.205
 *
 * @return array<string, string>
 */
function fairflock_mega_width_choices() {
	return array(
		'bar'   => __( 'Wie Header-Leiste', 'fairflock' ),
		'shell' => __( 'Inhaltsbreite (--ff-shell)', 'fairflock' ),
		'full'  => __( 'Volle Breite (mit Seitenabstand)', 'fairflock' ),
	);
}

/**
 * Hero slider navigation layout choices.
 *
 * @since 0.9.235
 *
 * @return array<string, string>
 */
function fairflock_hero_nav_layout_choices() {
	return array(
		'edges'   => __( 'Pfeile außen, Punkte mittig', 'fairflock' ),
		'cluster' => __( 'Pfeile neben den Punkten (Gruppe mittig)', 'fairflock' ),
	);
}

/**
 * Collections grid column choices (desktop).
 *
 * @since 0.9.236
 *
 * @return array<int, string>
 */
function fairflock_collections_cols_choices() {
	return array(
		2 => __( '2 Spalten', 'fairflock' ),
		3 => __( '3 Spalten', 'fairflock' ),
		4 => __( '4 Spalten', 'fairflock' ),
	);
}

/**
 * Current header style.
 *
 * @since 0.9.173
 *
 * @return string floating|edge
 */
function fairflock_get_header_style() {
	$style = (string) get_option( 'fairflock_header_style', 'floating' );
	$ok    = array_keys( fairflock_header_style_choices() );

	return in_array( $style, $ok, true ) ? $style : 'floating';
}

/**
 * Current content width mode.
 *
 * @since 0.9.186
 *
 * @return string shell|full
 */
function fairflock_get_content_width() {
	$width = (string) get_option( 'fairflock_content_width', 'shell' );
	$ok    = array_keys( fairflock_content_width_choices() );

	return in_array( $width, $ok, true ) ? $width : 'shell';
}

/**
 * Current shape style.
 *
 * @since 0.9.186
 *
 * @return string rounded|sharp
 */
function fairflock_get_shape_style() {
	$shape = (string) get_option( 'fairflock_shape_style', 'rounded' );
	$ok    = array_keys( fairflock_shape_style_choices() );

	return in_array( $shape, $ok, true ) ? $shape : 'rounded';
}

/**
 * Current mega menu width mode.
 *
 * @since 0.9.205
 *
 * @return string bar|shell|full
 */
function fairflock_get_mega_width() {
	$width = (string) get_option( 'fairflock_mega_width', 'bar' );
	$ok    = array_keys( fairflock_mega_width_choices() );

	return in_array( $width, $ok, true ) ? $width : 'bar';
}

/**
 * Current hero nav layout.
 *
 * @since 0.9.235
 *
 * @return string edges|cluster
 */
function fairflock_get_hero_nav_layout() {
	$layout = (string) get_option( 'fairflock_hero_nav_layout', 'edges' );
	$ok     = array_keys( fairflock_hero_nav_layout_choices() );

	return in_array( $layout, $ok, true ) ? $layout : 'edges';
}

/**
 * Desktop column count for the collections grid.
 *
 * @since 0.9.236
 *
 * @return int 2–4
 */
function fairflock_get_collections_cols() {
	$cols = (int) get_option( 'fairflock_collections_cols', 3 );
	$ok   = array_keys( fairflock_collections_cols_choices() );

	return in_array( $cols, $ok, true ) ? $cols : 3;
}

/**
 * Product card image hover modes.
 *
 * @since 0.9.473
 *
 * @return array<string, string>
 */
function fairflock_product_card_hover_choices() {
	return array(
		'swap' => __( 'Zoom + Bildwechsel (Galerie)', 'fairflock' ),
		'zoom' => __( 'Nur Zoom (kein Bildwechsel)', 'fairflock' ),
	);
}

/**
 * Current product card hover mode.
 *
 * @since 0.9.473
 *
 * @return string swap|zoom
 */
function fairflock_get_product_card_hover() {
	$mode = (string) get_option( 'fairflock_product_card_hover', 'swap' );
	$ok   = array_keys( fairflock_product_card_hover_choices() );

	return in_array( $mode, $ok, true ) ? $mode : 'swap';
}

/**
 * Whether product cards swap to the gallery image on hover.
 *
 * @since 0.9.473
 *
 * @return bool
 */
function fairflock_product_card_hover_swap_enabled() {
	return 'swap' === fairflock_get_product_card_hover();
}

/**
 * Glassmorphism surface choices (search bar, suggestions, overlay).
 *
 * @since 0.9.518
 *
 * @return array<string, string>
 */
function fairflock_glass_style_choices() {
	return array(
		'light' => __( 'Hell (weißes Glas)', 'fairflock' ),
		'dark'  => __( 'Dunkel (dunkles Glas)', 'fairflock' ),
	);
}

/**
 * Current glassmorphism style.
 *
 * @since 0.9.518
 *
 * @return string light|dark
 */
function fairflock_get_glass_style() {
	$style = (string) get_option( 'fairflock_glass_style', 'light' );
	$ok    = array_keys( fairflock_glass_style_choices() );

	return in_array( $style, $ok, true ) ? $style : 'light';
}

/**
 * Hero slideshow height in vh (desktop / ≥961px).
 *
 * @since 0.9.216
 *
 * @return int 40–100
 */
function fairflock_get_hero_height_vh() {
	$vh = (int) get_option( 'fairflock_hero_height_vh', 80 );

	return max( 40, min( 100, $vh ) );
}

/**
 * Hero slideshow height in vh (mobile / ≤960px).
 *
 * @since 0.9.656
 *
 * @return int 40–100
 */
function fairflock_get_hero_height_mobile_vh() {
	$vh = (int) get_option( 'fairflock_hero_height_mobile_vh', 60 );

	return max( 40, min( 100, $vh ) );
}

/**
 * Default marquee gradient colors (Brand Deep / Brand / Brand Soft).
 *
 * @since 0.9.375
 *
 * @return array{deep:string,mid:string,soft:string}
 */
function fairflock_marquee_gradient_defaults() {
	return array(
		'deep' => '#2a5c25',
		'mid'  => '#377530',
		'soft' => '#4a8f42',
	);
}

/**
 * Sanitizes a hex color (#rgb / #rrggbb), empty if invalid.
 *
 * @since 0.9.375
 *
 * @param string $color Raw color.
 * @return string
 */
function fairflock_sanitize_hex_color( $color ) {
	$color = trim( (string) $color );
	if ( '' === $color ) {
		return '';
	}
	if ( function_exists( 'sanitize_hex_color' ) ) {
		$clean = sanitize_hex_color( $color );
		return is_string( $clean ) ? $clean : '';
	}
	if ( preg_match( '/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $color ) ) {
		return $color;
	}
	return '';
}

/**
 * Current marquee gradient colors.
 *
 * @since 0.9.375
 *
 * @return array{deep:string,mid:string,soft:string}
 */
function fairflock_get_marquee_gradient_colors() {
	$defaults = fairflock_marquee_gradient_defaults();
	$deep     = fairflock_sanitize_hex_color( (string) get_option( 'fairflock_marquee_color_deep', $defaults['deep'] ) );
	$mid      = fairflock_sanitize_hex_color( (string) get_option( 'fairflock_marquee_color_mid', $defaults['mid'] ) );
	$soft     = fairflock_sanitize_hex_color( (string) get_option( 'fairflock_marquee_color_soft', $defaults['soft'] ) );

	return array(
		'deep' => '' !== $deep ? $deep : $defaults['deep'],
		'mid'  => '' !== $mid ? $mid : $defaults['mid'],
		'soft' => '' !== $soft ? $soft : $defaults['soft'],
	);
}

/**
 * Prints CSS variables for the trust marquee gradient.
 *
 * Must run after fairflock_enqueue_frontend_assets (priority 100), otherwise
 * the style handles are not registered yet and the vars never reach the page —
 * the marquee then falls back to theme.json brand colors.
 *
 * @since 0.9.375
 * @since 0.9.511 Priority 110 + dedicated handle fallback.
 *
 * @return void
 */
function fairflock_print_marquee_gradient_css() {
	$c   = fairflock_get_marquee_gradient_colors();
	$css = sprintf(
		':root{--ff-strip-deep:%1$s;--ff-strip-brand:%2$s;--ff-strip-soft:%3$s;}',
		esc_attr( $c['deep'] ),
		esc_attr( $c['mid'] ),
		esc_attr( $c['soft'] )
	);

	foreach ( array( 'fairflock-hero-slider', 'fairflock-components' ) as $handle ) {
		if ( wp_style_is( $handle, 'enqueued' ) || wp_style_is( $handle, 'registered' ) ) {
			wp_add_inline_style( $handle, $css );
			return;
		}
	}

	wp_register_style( 'fairflock-marquee-vars', false, array(), FAIRFLOCK_VERSION );
	wp_enqueue_style( 'fairflock-marquee-vars' );
	wp_add_inline_style( 'fairflock-marquee-vars', $css );
}
add_action( 'wp_enqueue_scripts', 'fairflock_print_marquee_gradient_css', 110 );
add_action( 'enqueue_block_editor_assets', 'fairflock_print_marquee_gradient_css', 110 );

/**
 * Enqueues color picker on Darstellung admin screen.
 *
 * @since 0.9.375
 *
 * @param string $hook Current admin page hook.
 * @return void
 */
function fairflock_header_style_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'fairflock-header-style' ) ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	$defaults = fairflock_marquee_gradient_defaults();
	$js       = <<<'JS'
(function ($) {
	function paintPreview() {
		var deep = $("#fairflock_marquee_color_deep").val() || "#2a5c25";
		var mid = $("#fairflock_marquee_color_mid").val() || "#377530";
		var soft = $("#fairflock_marquee_color_soft").val() || "#4a8f42";
		var bar = document.getElementById("ffMarqueePreview");
		if (!bar) return;
		bar.style.background =
			"linear-gradient(105deg," +
			deep + " 0%," +
			mid + " 14%," +
			soft + " 28%," +
			deep + " 46%," +
			mid + " 58%," +
			soft + " 72%," +
			deep + " 88%," +
			mid + " 100%)";
	}
	$(function () {
		$(".ff-marquee-color").wpColorPicker({
			change: function () { setTimeout(paintPreview, 10); },
			clear: function () { setTimeout(paintPreview, 10); }
		});
		paintPreview();
		$("#ffMarqueeReset").on("click", function (e) {
			e.preventDefault();
			var d = window.fairflockMarqueeDefaults || {};
			["deep", "mid", "soft"].forEach(function (key) {
				var $input = $("#fairflock_marquee_color_" + key);
				if (!$input.length) return;
				$input.val(d[key] || "").trigger("change");
				var picker = $input.closest(".wp-picker-container").find(".wp-color-result");
				if (picker.length && d[key]) {
					picker.css("background-color", d[key]);
				}
			});
			paintPreview();
		});
	});
})(jQuery);
JS;
	wp_add_inline_script(
		'wp-color-picker',
		'window.fairflockMarqueeDefaults=' . wp_json_encode( $defaults ) . ';' . $js
	);
}
add_action( 'admin_enqueue_scripts', 'fairflock_header_style_admin_assets' );

/**
 * Prints CSS variable for hero height.
 *
 * @since 0.9.216
 *
 * @return void
 */
function fairflock_print_hero_height_css() {
	$vh        = fairflock_get_hero_height_vh();
	$vh_mobile = fairflock_get_hero_height_mobile_vh();
	/*
	 * Desktop: fixed vh. Mobile: eigene Höhe + min-height only so long slide
	 * copy (centered hero + CTA) is not clipped by overflow:hidden.
	 */
	$css = sprintf(
		':root{--ff-hero-vh:%1$dvh;--ff-hero-vh-mobile:%2$dvh;}'
		. 'body:not(.block-editor-iframe__body) .fs-slider{height:var(--ff-hero-vh);min-height:var(--ff-hero-vh);}'
		. '@media (max-width:960px){'
		. ':root{--ff-hero-vh:var(--ff-hero-vh-mobile);}'
		. 'body:not(.block-editor-iframe__body) .fs-slider{height:auto;min-height:var(--ff-hero-vh);}'
		. '}',
		$vh,
		$vh_mobile
	);

	if ( wp_style_is( 'fairflock-hero-slider', 'enqueued' ) || wp_style_is( 'fairflock-hero-slider', 'registered' ) ) {
		wp_add_inline_style( 'fairflock-hero-slider', $css );
		return;
	}

	printf(
		'<style id="fairflock-hero-height">%s</style>' . "\n",
		$css // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric CSS only
	);
}
add_action( 'wp_enqueue_scripts', 'fairflock_print_hero_height_css', 25 );

/**
 * Prints CSS variable for collections column count.
 *
 * @since 0.9.236
 *
 * @return void
 */
function fairflock_print_collections_cols_css() {
	$cols = fairflock_get_collections_cols();
	$css  = sprintf( ':root{--ff-collections-cols:%d;}', $cols );

	if ( wp_style_is( 'fairflock-components', 'enqueued' ) || wp_style_is( 'fairflock-components', 'registered' ) ) {
		wp_add_inline_style( 'fairflock-components', $css );
		return;
	}

	printf(
		'<style id="fairflock-collections-cols">%s</style>' . "\n",
		$css // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- numeric CSS only
	);
}
add_action( 'wp_enqueue_scripts', 'fairflock_print_collections_cols_css', 25 );

/**
 * Hero height also in the block editor canvas.
 *
 * @since 0.9.216
 *
 * @return void
 */
function fairflock_print_hero_height_css_editor() {
	$vh        = fairflock_get_hero_height_vh();
	$vh_mobile = fairflock_get_hero_height_mobile_vh();
	$css       = sprintf(
		'.editor-styles-wrapper .fs-slider,.block-editor-iframe__body .fs-slider{--ff-hero-vh:%1$dvh;--ff-hero-vh-mobile:%2$dvh;}'
		. '.block-editor-iframe__body.is-ff-editor-mobile .fs-slider{--ff-hero-vh:var(--ff-hero-vh-mobile);}',
		$vh,
		$vh_mobile
	);
	wp_add_inline_style( 'wp-edit-blocks', $css );
}
add_action( 'enqueue_block_editor_assets', 'fairflock_print_hero_height_css_editor', 25 );

/**
 * Collections columns also in the block editor canvas.
 *
 * @since 0.9.236
 *
 * @return void
 */
function fairflock_print_collections_cols_css_editor() {
	$cols = fairflock_get_collections_cols();
	$css  = sprintf(
		'.editor-styles-wrapper,.block-editor-iframe__body{--ff-collections-cols:%d;}',
		$cols
	);
	wp_add_inline_style( 'wp-edit-blocks', $css );
}
add_action( 'enqueue_block_editor_assets', 'fairflock_print_collections_cols_css_editor', 25 );

/**
 * Adds body classes for CSS clearance / layout / shapes.
 *
 * @since 0.9.173
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fairflock_header_style_body_class( $classes ) {
	$classes[] = 'ff-header-style-' . fairflock_get_header_style();
	$classes[] = 'ff-nav-layout-' . fairflock_get_nav_layout();
	$classes[] = 'ff-content-width-' . fairflock_get_content_width();
	$classes[] = 'ff-shape-' . fairflock_get_shape_style();
	$classes[] = 'ff-mega-width-' . fairflock_get_mega_width();
	$classes[] = 'ff-hero-nav-' . fairflock_get_hero_nav_layout();
	$classes[] = 'ff-collections-cols-' . fairflock_get_collections_cols();
	$classes[] = 'ff-product-hover-' . fairflock_get_product_card_hover();
	$classes[] = 'ff-glass-' . fairflock_get_glass_style();

	return $classes;
}
add_filter( 'body_class', 'fairflock_header_style_body_class' );

/**
 * Mirrors Darstellung body/header classes into the Site Editor canvas.
 *
 * @since 0.9.225
 *
 * @return void
 */
function fairflock_enqueue_darstellung_editor_bridge() {
	$path = FAIRFLOCK_DIR . '/assets/js/editor-darstellung.js';
	if ( ! is_readable( $path ) ) {
		return;
	}

	wp_enqueue_script(
		'fairflock-editor-darstellung',
		FAIRFLOCK_URI . '/assets/js/editor-darstellung.js',
		array( 'wp-dom-ready' ),
		FAIRFLOCK_VERSION,
		true
	);

	wp_localize_script(
		'fairflock-editor-darstellung',
		'fairflockDarstellung',
		array(
			'bodyClasses' => array(
				'ff-header-style-' . fairflock_get_header_style(),
				'ff-nav-layout-' . fairflock_get_nav_layout(),
				'ff-content-width-' . fairflock_get_content_width(),
				'ff-shape-' . fairflock_get_shape_style(),
				'ff-mega-width-' . fairflock_get_mega_width(),
				'ff-hero-nav-' . fairflock_get_hero_nav_layout(),
				'ff-collections-cols-' . fairflock_get_collections_cols(),
				'ff-product-hover-' . fairflock_get_product_card_hover(),
				'ff-glass-' . fairflock_get_glass_style(),
			),
			'headerMod'   => 'ff-header--' . fairflock_get_header_style(),
			'navLayout'   => 'ff-header--nav-' . fairflock_get_nav_layout(),
		)
	);
}
add_action( 'enqueue_block_editor_assets', 'fairflock_enqueue_darstellung_editor_bridge', 20 );

/**
 * Adds style modifier on the root .ff-header group (frontend + editor render).
 *
 * @since 0.9.173
 *
 * @param string               $block_content Rendered HTML.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function fairflock_header_style_render_block( $block_content, $block ) {
	if ( empty( $block['blockName'] ) || 'core/group' !== $block['blockName'] ) {
		return $block_content;
	}

	$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( ! str_contains( $class, 'ff-header' ) || str_contains( $class, 'ff-header__' ) ) {
		return $block_content;
	}

	// Only the root shell (class "ff-header"), not nested ff-header__*.
	if ( ! preg_match( '/(^|\s)ff-header(\s|$)/', $class ) ) {
		return $block_content;
	}

	$style = fairflock_get_header_style();
	$mod   = 'ff-header--' . $style;
	$nav   = 'ff-header--nav-' . fairflock_get_nav_layout();

	if ( ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $block_content;
	}

	$processor = new WP_HTML_Tag_Processor( $block_content );
	if ( $processor->next_tag( array( 'class_name' => 'ff-header' ) ) ) {
		$processor->add_class( $mod );
		$processor->add_class( $nav );
		return $processor->get_updated_html();
	}

	return $block_content;
}
add_filter( 'render_block_core/group', 'fairflock_header_style_render_block', 10, 2 );

/**
 * Registers admin submenu.
 *
 * @since 0.9.173
 *
 * @return void
 */
function fairflock_header_style_register_admin_page() {
	add_submenu_page(
		'fairflock-setup',
		__( 'Darstellung', 'fairflock' ),
		__( 'Darstellung', 'fairflock' ),
		'manage_options',
		'fairflock-header-style',
		'fairflock_header_style_render_admin_page'
	);
}
add_action( 'admin_menu', 'fairflock_header_style_register_admin_page', 25 );

/**
 * Saves Darstellung settings (nav, width, shapes).
 *
 * @since 0.9.173
 *
 * @return void
 */
function fairflock_header_style_handle_admin_save() {
	if ( ! isset( $_POST['fairflock_header_style_save'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	check_admin_referer( 'fairflock_header_style_settings' );

	$header_raw = isset( $_POST['fairflock_header_style'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_header_style'] ) ) : 'floating';
	$header_ok  = array_keys( fairflock_header_style_choices() );
	$header     = in_array( $header_raw, $header_ok, true ) ? $header_raw : 'floating';

	$nav_raw = isset( $_POST['fairflock_nav_layout'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_nav_layout'] ) ) : 'classic';
	$nav_ok  = array_keys( fairflock_nav_layout_choices() );
	$nav     = in_array( $nav_raw, $nav_ok, true ) ? $nav_raw : 'classic';

	$width_raw = isset( $_POST['fairflock_content_width'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_content_width'] ) ) : 'shell';
	$width_ok  = array_keys( fairflock_content_width_choices() );
	$width     = in_array( $width_raw, $width_ok, true ) ? $width_raw : 'shell';

	$shape_raw = isset( $_POST['fairflock_shape_style'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_shape_style'] ) ) : 'rounded';
	$shape_ok  = array_keys( fairflock_shape_style_choices() );
	$shape     = in_array( $shape_raw, $shape_ok, true ) ? $shape_raw : 'rounded';

	$mega_raw = isset( $_POST['fairflock_mega_width'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_mega_width'] ) ) : 'bar';
	$mega_ok  = array_keys( fairflock_mega_width_choices() );
	$mega     = in_array( $mega_raw, $mega_ok, true ) ? $mega_raw : 'bar';

	$hero_nav_raw = isset( $_POST['fairflock_hero_nav_layout'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_hero_nav_layout'] ) ) : 'edges';
	$hero_nav_ok  = array_keys( fairflock_hero_nav_layout_choices() );
	$hero_nav     = in_array( $hero_nav_raw, $hero_nav_ok, true ) ? $hero_nav_raw : 'edges';

	$hero_vh = isset( $_POST['fairflock_hero_height_vh'] ) ? (int) wp_unslash( $_POST['fairflock_hero_height_vh'] ) : 80;
	$hero_vh = max( 40, min( 100, $hero_vh ) );

	$hero_vh_mobile = isset( $_POST['fairflock_hero_height_mobile_vh'] ) ? (int) wp_unslash( $_POST['fairflock_hero_height_mobile_vh'] ) : 60;
	$hero_vh_mobile = max( 40, min( 100, $hero_vh_mobile ) );

	$cols_raw = isset( $_POST['fairflock_collections_cols'] ) ? (int) wp_unslash( $_POST['fairflock_collections_cols'] ) : 3;
	$cols_ok  = array_keys( fairflock_collections_cols_choices() );
	$cols     = in_array( $cols_raw, $cols_ok, true ) ? $cols_raw : 3;

	$hover_raw = isset( $_POST['fairflock_product_card_hover'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_product_card_hover'] ) ) : 'swap';
	$hover_ok  = array_keys( fairflock_product_card_hover_choices() );
	$hover     = in_array( $hover_raw, $hover_ok, true ) ? $hover_raw : 'swap';

	$glass_raw = isset( $_POST['fairflock_glass_style'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_glass_style'] ) ) : 'light';
	$glass_ok  = array_keys( fairflock_glass_style_choices() );
	$glass     = in_array( $glass_raw, $glass_ok, true ) ? $glass_raw : 'light';

	$marquee_defaults = fairflock_marquee_gradient_defaults();
	$marquee_deep     = isset( $_POST['fairflock_marquee_color_deep'] ) ? fairflock_sanitize_hex_color( wp_unslash( (string) $_POST['fairflock_marquee_color_deep'] ) ) : '';
	$marquee_mid      = isset( $_POST['fairflock_marquee_color_mid'] ) ? fairflock_sanitize_hex_color( wp_unslash( (string) $_POST['fairflock_marquee_color_mid'] ) ) : '';
	$marquee_soft     = isset( $_POST['fairflock_marquee_color_soft'] ) ? fairflock_sanitize_hex_color( wp_unslash( (string) $_POST['fairflock_marquee_color_soft'] ) ) : '';

	update_option( 'fairflock_header_style', $header, false );
	update_option( 'fairflock_nav_layout', $nav, false );
	update_option( 'fairflock_content_width', $width, false );
	update_option( 'fairflock_shape_style', $shape, false );
	update_option( 'fairflock_mega_width', $mega, false );
	update_option( 'fairflock_hero_nav_layout', $hero_nav, false );
	update_option( 'fairflock_hero_height_vh', $hero_vh, false );
	update_option( 'fairflock_hero_height_mobile_vh', $hero_vh_mobile, false );
	update_option( 'fairflock_collections_cols', $cols, false );
	update_option( 'fairflock_product_card_hover', $hover, false );
	update_option( 'fairflock_glass_style', $glass, false );

	if ( function_exists( 'fairflock_checkout_mode_choices' ) ) {
		$checkout_mode = isset( $_POST['fairflock_checkout_mode'] ) ? sanitize_key( wp_unslash( (string) $_POST['fairflock_checkout_mode'] ) ) : 'light';
		update_option( 'fairflock_checkout_mode', array_key_exists( $checkout_mode, fairflock_checkout_mode_choices() ) ? $checkout_mode : 'light', false );
	}
	update_option( 'fairflock_marquee_color_deep', '' !== $marquee_deep ? $marquee_deep : $marquee_defaults['deep'], false );
	update_option( 'fairflock_marquee_color_mid', '' !== $marquee_mid ? $marquee_mid : $marquee_defaults['mid'], false );
	update_option( 'fairflock_marquee_color_soft', '' !== $marquee_soft ? $marquee_soft : $marquee_defaults['soft'], false );

	if ( function_exists( 'fairflock_google_rating_defaults' ) ) {
		$g_defaults = fairflock_google_rating_defaults();
		$g_enabled  = isset( $_POST['fairflock_google_rating_enabled'] ) ? 1 : 0;
		$g_seal     = isset( $_POST['fairflock_google_rating_show_seal'] ) ? 1 : 0;
		$g_product  = isset( $_POST['fairflock_google_rating_show_product'] ) ? 1 : 0;
		$g_name     = isset( $_POST['fairflock_google_rating_name'] )
			? sanitize_text_field( wp_unslash( (string) $_POST['fairflock_google_rating_name'] ) )
			: $g_defaults['name'];
		$g_rating   = isset( $_POST['fairflock_google_rating_score'] )
			? round( (float) wp_unslash( $_POST['fairflock_google_rating_score'] ), 1 )
			: $g_defaults['rating'];
		$g_count    = isset( $_POST['fairflock_google_rating_count'] )
			? max( 0, (int) wp_unslash( $_POST['fairflock_google_rating_count'] ) )
			: $g_defaults['count'];
		$g_url      = isset( $_POST['fairflock_google_rating_url'] )
			? esc_url_raw( wp_unslash( (string) $_POST['fairflock_google_rating_url'] ) )
			: $g_defaults['url'];

		if ( $g_rating < 0 ) {
			$g_rating = 0.0;
		}
		if ( $g_rating > 5 ) {
			$g_rating = 5.0;
		}
		if ( '' === $g_name ) {
			$g_name = $g_defaults['name'];
		}
		if ( '' === $g_url ) {
			$g_url = $g_defaults['url'];
		}

		update_option( 'fairflock_google_rating_enabled', $g_enabled, false );
		update_option( 'fairflock_google_rating_show_seal', $g_seal, false );
		update_option( 'fairflock_google_rating_show_product', $g_product, false );
		update_option( 'fairflock_google_rating_name', $g_name, false );
		update_option( 'fairflock_google_rating_score', $g_rating, false );
		update_option( 'fairflock_google_rating_count', $g_count, false );
		update_option( 'fairflock_google_rating_url', $g_url, false );
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'fairflock-header-style',
				'updated' => '1',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'fairflock_header_style_handle_admin_save' );

/**
 * Renders Darstellung admin screen.
 *
 * @since 0.9.173
 *
 * @return void
 */
function fairflock_header_style_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$header_current = fairflock_get_header_style();
	$header_choices = fairflock_header_style_choices();
	$nav_current    = fairflock_get_nav_layout();
	$nav_choices    = fairflock_nav_layout_choices();
	$width_current  = fairflock_get_content_width();
	$width_choices  = fairflock_content_width_choices();
	$shape_current  = fairflock_get_shape_style();
	$shape_choices  = fairflock_shape_style_choices();
	$mega_current   = fairflock_get_mega_width();
	$mega_choices   = fairflock_mega_width_choices();
	$hero_nav_cur   = fairflock_get_hero_nav_layout();
	$hero_nav_opts  = fairflock_hero_nav_layout_choices();
	$hero_vh        = fairflock_get_hero_height_vh();
	$hero_vh_mobile = fairflock_get_hero_height_mobile_vh();
	$cols_current   = fairflock_get_collections_cols();
	$cols_choices   = fairflock_collections_cols_choices();
	$hover_current  = fairflock_get_product_card_hover();
	$hover_choices  = fairflock_product_card_hover_choices();
	$glass_current  = fairflock_get_glass_style();
	$glass_choices  = fairflock_glass_style_choices();
	$marquee_colors = fairflock_get_marquee_gradient_colors();
	$marquee_defs   = fairflock_marquee_gradient_defaults();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Darstellung', 'fairflock' ); ?></h1>
		<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Einstellungen gespeichert.', 'fairflock' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'Globale Optik für Navigation, Inhaltsbreite, Formen, Mega-Menü, Hero, Google-Bewertung, Trust-Banner, Kollektionen und Produktkarten — gilt für den gesamten Shop.', 'fairflock' ); ?></p>
		<p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=fairflock-navigation' ) ); ?>">
				<?php esc_html_e( 'Menüpunkte bearbeiten (Titel und Links)', 'fairflock' ); ?>
			</a>
		</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'fairflock_header_style_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Nav-Design', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $header_choices as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_header_style" value="<?php echo esc_attr( $key ); ?>" <?php checked( $header_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Schwebend: abgerundete, deckende Leiste mit Abstand zum Rand (Standard). Randlos: volle Breite, oben bündig, ohne Rundungen. Die Navbar ist immer undurchsichtig — kein Glas-/Blur-Effekt.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Desktop-Nav-Layout', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $nav_choices as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_nav_layout" value="<?php echo esc_attr( $key ); ?>" <?php checked( $nav_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Anordnung von Logo, Menü, Suchleiste und Icons am Desktop. Auf dem Handy bleibt das Burger-Menü. Layouts mit Suchleiste blenden das Lupen-Icon aus.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Volle Breite', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $width_choices as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_content_width" value="<?php echo esc_attr( $key ); ?>" <?php checked( $width_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Inhaltsbreite: max. 1240px zentriert (Standard). Volle Breite: Inhalte nutzen die Viewport-Breite mit dem üblichen Seitenabstand.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Formen', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $shape_choices as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_shape_style" value="<?php echo esc_attr( $key ); ?>" <?php checked( $shape_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Abgerundet: weiche Ecken an Karten, Modals und Buttons (Standard). Eckig: alle Design-Radien auf 0.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Mega-Menü Breite', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $mega_choices as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_mega_width" value="<?php echo esc_attr( $key ); ?>" <?php checked( $mega_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Breite des Panels unter der Navigation. Bei Nav-Design „Randlos“ spannt das Mega-Menü immer über die volle Viewport-Breite. Inhalt und Spalten: Site Editor → Template-Teil „Mega-Menü“.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fairflock_hero_height_vh"><?php esc_html_e( 'Hero-Höhe Desktop', 'fairflock' ); ?></label></th>
					<td>
						<input
							type="number"
							name="fairflock_hero_height_vh"
							id="fairflock_hero_height_vh"
							value="<?php echo esc_attr( (string) $hero_vh ); ?>"
							min="40"
							max="100"
							step="1"
							class="small-text"
						/>
						<span>vh</span>
						<p class="description">
							<?php esc_html_e( 'Höhe der Hero-Slideshow ab Tablet-Querformat (≥961px). Standard: 80. Erlaubt: 40–100.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="fairflock_hero_height_mobile_vh"><?php esc_html_e( 'Hero-Höhe Mobil', 'fairflock' ); ?></label></th>
					<td>
						<input
							type="number"
							name="fairflock_hero_height_mobile_vh"
							id="fairflock_hero_height_mobile_vh"
							value="<?php echo esc_attr( (string) $hero_vh_mobile ); ?>"
							min="40"
							max="100"
							step="1"
							class="small-text"
						/>
						<span>vh</span>
						<p class="description">
							<?php esc_html_e( 'Höhe der Hero-Slideshow auf Mobil/Tablet (≤960px). Standard: 60. Erlaubt: 40–100.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Hero-Navigation', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $hero_nav_opts as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_hero_nav_layout" value="<?php echo esc_attr( $key ); ?>" <?php checked( $hero_nav_cur, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Pfeile und Punkte am unteren Hero-Rand — shopweit, unabhängig vom Block-Stil „Hero: Inhalt mittig“. „Neben den Punkten“ fasst alles zu einer mittigen Gruppe zusammen.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Kollektionen-Spalten', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $cols_choices as $key => $label ) : ?>
								<label style="display:inline-block;margin:0 16px 10px 0;">
									<input type="radio" name="fairflock_collections_cols" value="<?php echo esc_attr( (string) $key ); ?>" <?php checked( $cols_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Desktop-Raster der Kollektionen-Karten (Startseite und /kategorien/). Auf dem Handy bleibt der horizontale Slider. „Mehr anzeigen“ zeigt weiterhin 3 Reihen.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Produktkarten Hover', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $hover_choices as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_product_card_hover" value="<?php echo esc_attr( $key ); ?>" <?php checked( $hover_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Desktop: Beim Überfahren der Produktbilder. „Bildwechsel“ zeigt das erste Galeriebild; „Nur Zoom“ behält das Hauptbild und zoomt dem Cursor nach. Touch-Geräte sind unverändert.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Glassmorphism', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( $glass_choices as $key => $label ) : ?>
								<label style="display:block;margin:0 0 10px;">
									<input type="radio" name="fairflock_glass_style" value="<?php echo esc_attr( $key ); ?>" <?php checked( $glass_current, $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Hintergrund der Suchleiste, Such-Vorschläge und des Such-Overlays. Hell = helles Milchglas, Dunkel = dunkles Glas wie die Untermenüs.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<?php if ( function_exists( 'fairflock_checkout_mode_choices' ) ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Checkout', 'fairflock' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( fairflock_checkout_mode_choices() as $key => $label ) : ?>
								<label style="display:inline-block;margin:0 16px 10px 0;">
									<input type="radio" name="fairflock_checkout_mode" value="<?php echo esc_attr( $key ); ?>" <?php checked( fairflock_get_checkout_mode(), $key ); ?> />
									<strong><?php echo esc_html( $label ); ?></strong>
								</label>
							<?php endforeach; ?>
						</fieldset>
						<p class="description">
							<?php esc_html_e( 'Farbmodus der Kasse. Der Checkout hat ein eigenes, vom Theme unabhängiges Design — hier wählst du nur Hell oder Dunkel.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<?php endif; ?>
				<?php if ( function_exists( 'fairflock_google_rating_data' ) ) : ?>
					<?php
					$g_data = fairflock_google_rating_data();
					?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Google-Bewertung', 'fairflock' ); ?></th>
					<td>
						<p class="description" style="margin-top:0;">
							<?php esc_html_e( 'Steuert das runde Google-Siegel (unten links) und die Trust-Zeile auf jeder Produktseite. Das Google-Logo ist im Theme enthalten.', 'fairflock' ); ?>
						</p>
						<label style="display:block;margin:0 0 10px;">
							<input type="checkbox" name="fairflock_google_rating_enabled" value="1" <?php checked( ! empty( $g_data['enabled'] ) ); ?> />
							<?php esc_html_e( 'Google-Bewertung anzeigen', 'fairflock' ); ?>
						</label>
						<label style="display:block;margin:0 0 10px;">
							<input type="checkbox" name="fairflock_google_rating_show_seal" value="1" <?php checked( ! empty( $g_data['show_seal'] ) ); ?> />
							<?php esc_html_e( 'Schwimmendes Siegel (unten links)', 'fairflock' ); ?>
						</label>
						<label style="display:block;margin:0 0 16px;">
							<input type="checkbox" name="fairflock_google_rating_show_product" value="1" <?php checked( ! empty( $g_data['show_product'] ) ); ?> />
							<?php esc_html_e( 'Zeile auf Produktseiten (unter „In den Warenkorb“)', 'fairflock' ); ?>
						</label>
						<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px 20px;max-width:720px;">
							<label style="display:flex;flex-direction:column;gap:6px;">
								<span><strong><?php esc_html_e( 'Firmenname', 'fairflock' ); ?></strong></span>
								<input type="text" class="regular-text" name="fairflock_google_rating_name" value="<?php echo esc_attr( $g_data['name'] ); ?>" />
							</label>
							<label style="display:flex;flex-direction:column;gap:6px;">
								<span><strong><?php esc_html_e( 'Note (0–5)', 'fairflock' ); ?></strong></span>
								<input type="number" name="fairflock_google_rating_score" value="<?php echo esc_attr( (string) $g_data['rating'] ); ?>" min="0" max="5" step="0.1" style="max-width:8rem;" />
							</label>
							<label style="display:flex;flex-direction:column;gap:6px;">
								<span><strong><?php esc_html_e( 'Anzahl Bewertungen', 'fairflock' ); ?></strong></span>
								<input type="number" name="fairflock_google_rating_count" value="<?php echo esc_attr( (string) (int) $g_data['count'] ); ?>" min="0" step="1" style="max-width:8rem;" />
							</label>
							<label style="display:flex;flex-direction:column;gap:6px;grid-column:1/-1;">
								<span><strong><?php esc_html_e( 'Link (Google Maps / Profil)', 'fairflock' ); ?></strong></span>
								<input type="url" class="large-text" name="fairflock_google_rating_url" value="<?php echo esc_attr( $g_data['url'] ); ?>" placeholder="https://www.google.com/maps?cid=…" />
							</label>
						</div>
					</td>
				</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Trust-Banner Verlauf', 'fairflock' ); ?></th>
					<td>
						<p class="description" style="margin-top:0;">
							<?php esc_html_e( 'Hintergrund des laufenden Banners unter dem Hero. Drei Farben bilden den Verlauf — Vorschau aktualisiert sich sofort.', 'fairflock' ); ?>
						</p>
						<div
							id="ffMarqueePreview"
							aria-hidden="true"
							style="height:44px;margin:12px 0 16px;border-radius:8px;box-shadow:inset 0 1px 0 rgba(255,255,255,.28),inset 0 -1px 0 rgba(21,32,22,.22);display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;letter-spacing:.04em;text-transform:uppercase;font-weight:500;"
						>
							<?php esc_html_e( 'Vorschau · Trust-Banner', 'fairflock' ); ?>
						</div>
						<div style="display:flex;flex-wrap:wrap;gap:20px 28px;align-items:flex-start;">
							<label style="display:flex;flex-direction:column;gap:6px;">
								<span><strong><?php esc_html_e( 'Dunkler Ton', 'fairflock' ); ?></strong></span>
								<input
									type="text"
									class="ff-marquee-color"
									id="fairflock_marquee_color_deep"
									name="fairflock_marquee_color_deep"
									value="<?php echo esc_attr( $marquee_colors['deep'] ); ?>"
									data-default-color="<?php echo esc_attr( $marquee_defs['deep'] ); ?>"
								/>
							</label>
							<label style="display:flex;flex-direction:column;gap:6px;">
								<span><strong><?php esc_html_e( 'Mittlerer Ton', 'fairflock' ); ?></strong></span>
								<input
									type="text"
									class="ff-marquee-color"
									id="fairflock_marquee_color_mid"
									name="fairflock_marquee_color_mid"
									value="<?php echo esc_attr( $marquee_colors['mid'] ); ?>"
									data-default-color="<?php echo esc_attr( $marquee_defs['mid'] ); ?>"
								/>
							</label>
							<label style="display:flex;flex-direction:column;gap:6px;">
								<span><strong><?php esc_html_e( 'Heller Ton', 'fairflock' ); ?></strong></span>
								<input
									type="text"
									class="ff-marquee-color"
									id="fairflock_marquee_color_soft"
									name="fairflock_marquee_color_soft"
									value="<?php echo esc_attr( $marquee_colors['soft'] ); ?>"
									data-default-color="<?php echo esc_attr( $marquee_defs['soft'] ); ?>"
								/>
							</label>
						</div>
						<p style="margin:14px 0 0;">
							<button type="button" class="button" id="ffMarqueeReset">
								<?php esc_html_e( 'Auf Markenfarben zurücksetzen', 'fairflock' ); ?>
							</button>
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Speichern', 'fairflock' ), 'primary', 'fairflock_header_style_save' ); ?>
		</form>
	</div>
	<?php
}

/**
 * Markup for the desktop inline header search field.
 *
 * @since 0.9.259
 *
 * @return string
 */
function fairflock_get_header_inline_search_markup() {
	$action = home_url( '/' );
	$id     = 'ffHeaderInlineSearch';

	ob_start();
	?>
	<div class="ff-header__search">
		<form class="ff-header-inline-search" role="search" method="get" action="<?php echo esc_url( $action ); ?>">
			<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Suche', 'fairflock' ); ?></label>
			<span class="ff-header-inline-search__icon" aria-hidden="true"></span>
			<input
				id="<?php echo esc_attr( $id ); ?>"
				class="ff-header-inline-search__input"
				type="search"
				name="s"
				value="<?php echo esc_attr( get_search_query() ); ?>"
				placeholder="<?php echo esc_attr__( 'Suchen…', 'fairflock' ); ?>"
				autocomplete="off"
			/>
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
				<input type="hidden" name="post_type" value="product" />
			<?php endif; ?>
			<button type="submit" class="ff-header-inline-search__submit screen-reader-text">
				<?php esc_html_e( 'Suchen', 'fairflock' ); ?>
			</button>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Injects the inline search into the header bar (before icons).
 *
 * @since 0.9.259
 *
 * @param string               $block_content Rendered HTML.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function fairflock_inject_header_inline_search( $block_content, $block ) {
	if ( empty( $block['blockName'] ) || 'core/group' !== $block['blockName'] || ! is_string( $block_content ) ) {
		return $block_content;
	}

	$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( ! preg_match( '/(^|\s)ff-header__bar(\s|$)/', $class ) ) {
		return $block_content;
	}

	if ( str_contains( $block_content, 'ff-header__search' ) ) {
		return $block_content;
	}

	$search = fairflock_get_header_inline_search_markup();

	$updated = preg_replace(
		'/(<div[^>]*\bff-header__icons\b)/',
		$search . '$1',
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_core/group', 'fairflock_inject_header_inline_search', 20, 2 );

/**
 * Markup for the mobile nav burger (opens mega / menu panel).
 *
 * @since 0.9.261
 * @since 0.9.450 Left of logo; aria-controls mega panel.
 *
 * @return string
 */
function fairflock_get_header_nav_burger_markup() {
	return '<div class="wp-block-buttons ff-header__action-btns ff-header__menu-btns">'
		. '<div class="wp-block-button ff-nav-burger is-style-fill">'
		. '<a class="wp-block-button__link wp-element-button" href="#ff-open-menu" aria-label="'
		. esc_attr__( 'Menü', 'fairflock' )
		. '" aria-controls="ffMegaPanel" aria-expanded="false">'
		. esc_html__( 'Menü', 'fairflock' )
		. '</a></div></div>';
}

/**
 * Ensures the burger sits left of the logo inside .ff-header__brand
 * (customized Site-Editor headers often still keep it next to search).
 *
 * @since 0.9.450
 *
 * @param string               $block_content Rendered HTML.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function fairflock_ensure_burger_left_of_logo( $block_content, $block ) {
	if ( ! is_string( $block_content ) || '' === $block_content ) {
		return $block_content;
	}

	$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( ! preg_match( '/(^|\s)ff-header__bar(\s|$)/', $class ) ) {
		return $block_content;
	}

	$burger_html = '';

	/* Pull existing burger (+ optional buttons wrapper) out of the bar. */
	if ( preg_match(
		'/<div[^>]*class="[^"]*\bff-header__menu-btns\b[^"]*"[^>]*>[\s\S]*?\bff-nav-burger\b[\s\S]*?<\/div>\s*<\/div>/i',
		$block_content,
		$m
	) ) {
		$burger_html   = $m[0];
		$block_content = str_replace( $m[0], '', $block_content );
	} elseif ( preg_match(
		'/<div[^>]*class="[^"]*\bff-nav-burger\b[^"]*"[^>]*>[\s\S]*?<\/div>/i',
		$block_content,
		$m
	) ) {
		$burger_html   = '<div class="wp-block-buttons ff-header__action-btns ff-header__menu-btns">' . $m[0] . '</div>';
		$block_content = str_replace( $m[0], '', $block_content );
	} else {
		$burger_html = fairflock_get_header_nav_burger_markup();
	}

	/* Prefer brand group; fall back to start of the bar. */
	if ( preg_match( '/(<div[^>]*\bff-header__brand\b[^>]*>)/i', $block_content ) ) {
		$updated = preg_replace(
			'/(<div[^>]*\bff-header__brand\b[^>]*>)/i',
			'$1' . $burger_html,
			$block_content,
			1
		);
		return is_string( $updated ) ? $updated : $block_content;
	}

	$updated = preg_replace(
		'/(<div[^>]*\bff-header__bar\b[^>]*>)/i',
		'$1' . $burger_html,
		$block_content,
		1
	);

	return is_string( $updated ) ? $updated : $block_content;
}
add_filter( 'render_block_core/group', 'fairflock_ensure_burger_left_of_logo', 30, 2 );
