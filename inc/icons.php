<?php
/**
 * Shared FairFlock icons — canonical stroke chevron (Größentabelle-Akkordeon).
 *
 * Path: M6 9l6 6 6-6 · stroke 2.25 · round caps/joins.
 *
 * @package FairFlock
 * @since 0.9.376
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical chevron path (points down).
 *
 * @since 0.9.376
 *
 * @return string
 */
function fairflock_chevron_path() {
	return 'M6 9l6 6 6-6';
}

/**
 * Stroke chevron SVG markup.
 *
 * @since 0.9.376
 *
 * @param array{dir?:string,size?:int|string,class?:string} $args Direction down|up|left|right, size, class.
 * @return string
 */
function fairflock_chevron_svg( $args = array() ) {
	$dir   = isset( $args['dir'] ) ? (string) $args['dir'] : 'down';
	$size  = isset( $args['size'] ) ? $args['size'] : 16;
	$class = isset( $args['class'] ) ? trim( (string) $args['class'] ) : 'ff-chevron';
	$ok    = array( 'down', 'up', 'left', 'right' );
	if ( ! in_array( $dir, $ok, true ) ) {
		$dir = 'down';
	}
	$class = trim( $class . ' ff-chevron--' . $dir );

	return sprintf(
		'<svg class="%1$s" viewBox="0 0 24 24" width="%2$s" height="%2$s" aria-hidden="true" focusable="false"><path d="%3$s" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		esc_attr( $class ),
		esc_attr( (string) $size ),
		esc_attr( fairflock_chevron_path() )
	);
}

/**
 * URL-encoded SVG for CSS mask-image (black stroke on transparent).
 *
 * @since 0.9.376
 *
 * @return string
 */
function fairflock_chevron_mask_url() {
	$svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none'><path d='M6 9l6 6 6-6' stroke='black' stroke-width='2.25' stroke-linecap='round' stroke-linejoin='round'/></svg>";
	return 'url("data:image/svg+xml,' . rawurlencode( $svg ) . '")';
}

/**
 * WP core strips empty core/button blocks. Slider arrows often lose their SVG
 * in the Site Editor — rebuild them so prev/next stay visible.
 *
 * @since 0.9.652
 *
 * @param string               $content Block HTML (may be empty).
 * @param array<string,mixed>  $block   Parsed block.
 * @return string
 */
function fairflock_restore_slider_nav_button( $content, $block ) {
	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	if ( '' === $class ) {
		return $content;
	}

	$is_slider_btn = false !== strpos( $class, 'ff-card-slider__btn' )
		|| false !== strpos( $class, 'ff-prod-slider__btn' );
	if ( ! $is_slider_btn ) {
		return $content;
	}

	$is_prev = false !== strpos( $class, '--prev' ) || false !== strpos( $class, 'is-prev' );
	$is_next = false !== strpos( $class, '--next' ) || false !== strpos( $class, 'is-next' );
	if ( ! $is_prev && ! $is_next ) {
		return $content;
	}

	if ( is_string( $content ) && false !== strpos( $content, 'ff-chevron' ) ) {
		return $content;
	}

	$dir   = $is_prev ? 'left' : 'right';
	$label = $is_prev ? __( 'Zurück', 'fairflock' ) : __( 'Weiter', 'fairflock' );
	$href  = $is_prev ? '#ff-prod-prev' : '#ff-prod-next';

	$inner = isset( $block['innerHTML'] ) ? (string) $block['innerHTML'] : '';
	$probe = is_string( $content ) && '' !== $content ? $content : $inner;
	if ( preg_match( '/href=["\']([^"\']+)["\']/', $probe, $m ) ) {
		$href = $m[1];
	}

	if ( false !== strpos( $href, 'reviews' ) ) {
		$href = $is_prev ? '#ff-reviews-prev' : '#ff-reviews-next';
	} elseif ( false !== strpos( $href, 'cards' ) ) {
		$href = $is_prev ? '#ff-cards-prev' : '#ff-cards-next';
	} elseif ( false !== strpos( $class, 'ff-prod-slider' ) || false !== strpos( $href, 'prod' ) ) {
		$href = $is_prev ? '#ff-prod-prev' : '#ff-prod-next';
	} elseif ( false !== strpos( $class, 'ff-card-slider' ) ) {
		$href = $is_prev ? '#ff-cards-prev' : '#ff-cards-next';
	}

	$chev = fairflock_chevron_svg(
		array(
			'dir'  => $dir,
			'size' => 16,
		)
	);

	/* Fragment-only hrefs: esc_url() can drop them depending on context. */
	$safe_href = preg_match( '/^#[A-Za-z0-9_-]+$/', $href )
		? $href
		: esc_url( $href );

	return sprintf(
		'<div class="wp-block-button %1$s"><a class="wp-block-button__link wp-element-button" href="%2$s" aria-label="%3$s">%4$s</a></div>',
		esc_attr( $class ),
		esc_attr( $safe_href ),
		esc_attr( $label ),
		$chev
	);
}
add_filter( 'render_block_core/button', 'fairflock_restore_slider_nav_button', 20, 2 );

/**
 * Hero-Navigation, wenn der Site Editor den HTML-Block mit Pfeilen und Punkten verworfen hat.
 *
 * Ohne [data-fs-dots] startet hero-slider.js nicht: kein Wechsel, kein Autoplay.
 *
 * @since 0.9.741
 *
 * @return string
 */
function fairflock_hero_slider_nav_html() {
	$prev = fairflock_chevron_svg(
		array(
			'dir'  => 'left',
			'size' => 16,
		)
	);
	$next = fairflock_chevron_svg(
		array(
			'dir'  => 'right',
			'size' => 16,
		)
	);

	return '<div class="fs-nav">'
		. '<button type="button" class="slider-btn" data-fs-prev aria-label="' . esc_attr__( 'Vorheriger Slide', 'fairflock' ) . '">' . $prev . '</button>'
		. '<div class="fs-dots" data-fs-dots role="tablist" aria-label="' . esc_attr__( 'Slides', 'fairflock' ) . '"></div>'
		. '<button type="button" class="slider-btn" data-fs-next aria-label="' . esc_attr__( 'Nächster Slide', 'fairflock' ) . '">' . $next . '</button>'
		. '</div>';
}

/**
 * @since 0.9.741
 *
 * @param string              $content Block HTML.
 * @param array<string,mixed> $block   Parsed block.
 * @return string
 */
function fairflock_ensure_hero_slider_nav( $content, $block ) {
	if ( ! is_string( $content ) || '' === $content ) {
		return $content;
	}
	if ( is_admin() ) {
		return $content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	if ( ! preg_match( '/(?:^|\s)fs-slider(?:\s|$)/', $class ) ) {
		return $content;
	}
	if ( false !== strpos( $content, 'data-fs-dots' ) || false !== strpos( $content, 'data-fs-prev' ) ) {
		return $content;
	}

	$nav = fairflock_hero_slider_nav_html();
	$pos = strrpos( $content, '</div>' );
	if ( false === $pos ) {
		return $content . $nav;
	}

	return substr( $content, 0, $pos ) . $nav . substr( $content, $pos );
}
add_filter( 'render_block_core/group', 'fairflock_ensure_hero_slider_nav', 20, 2 );
