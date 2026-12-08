<?php
/**
 * Product Collection editor UX — lock FairFlock slideshow layout + Ansehen colors.
 *
 * @package FairFlock
 * @since 0.9.140
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues editor script/CSS that hide Layout controls on product sliders.
 *
 * @since 0.9.140
 *
 * @return void
 */
function fairflock_enqueue_product_collection_editor_assets() {
	$js  = FAIRFLOCK_DIR . '/assets/js/editor-product-collection.js';
	$css = FAIRFLOCK_DIR . '/assets/css/editor-product-collection.css';
	$ansehen_js = FAIRFLOCK_DIR . '/assets/js/editor-products-ansehen.js';

	if ( is_readable( $js ) ) {
		wp_enqueue_script(
			'fairflock-editor-product-collection',
			FAIRFLOCK_URI . '/assets/js/editor-product-collection.js',
			array(
				'wp-blocks',
				'wp-data',
				'wp-dom-ready',
			),
			FAIRFLOCK_VERSION,
			true
		);
	}

	if ( is_readable( $css ) ) {
		wp_enqueue_style(
			'fairflock-editor-product-collection',
			FAIRFLOCK_URI . '/assets/css/editor-product-collection.css',
			array(),
			FAIRFLOCK_VERSION
		);
	}

	if ( is_readable( $ansehen_js ) ) {
		wp_enqueue_script(
			'fairflock-editor-products-ansehen',
			FAIRFLOCK_URI . '/assets/js/editor-products-ansehen.js',
			array(
				'wp-block-editor',
				'wp-components',
				'wp-compose',
				'wp-element',
				'wp-hooks',
				'wp-i18n',
			),
			FAIRFLOCK_VERSION,
			true
		);

		wp_localize_script(
			'fairflock-editor-products-ansehen',
			'fairflockProductsAnsehen',
			array(
				'i18n' => array(
					'panel'        => __( 'Ansehen-Button', 'fairflock' ),
					'background'   => __( 'Hintergrund', 'fairflock' ),
					'text'         => __( 'Text', 'fairflock' ),
					'aspectPanel'  => __( 'Produktbilder', 'fairflock' ),
					'aspectLabel'  => __( 'Bildformat auf Karten', 'fairflock' ),
					'aspectHelp'   => __( 'Standard 1:1. Portrait 2:3 oder 3:4 nur für diese Sammlung/diesen Slider.', 'fairflock' ),
					'aspect11'     => __( '1:1 (Standard)', 'fairflock' ),
					'aspect23'     => __( '2:3 (Hochformat)', 'fairflock' ),
					'aspect34'     => __( '3:4 (Hochformat)', 'fairflock' ),
				),
			)
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'fairflock_enqueue_product_collection_editor_assets' );

/**
 * Allows safe CSS color values for the Ansehen hover button.
 *
 * @since 0.9.257
 *
 * @param string $color Raw color from block metadata.
 * @return string Sanitized color or empty string.
 */
function fairflock_sanitize_prod_view_color( $color ) {
	$color = trim( (string) $color );
	if ( '' === $color ) {
		return '';
	}

	$hex = sanitize_hex_color( $color );
	if ( $hex ) {
		return $hex;
	}

	if ( preg_match( '/^var\(--wp--preset--color--[a-z0-9\-]+\)$/i', $color ) ) {
		return $color;
	}

	if ( preg_match( '/^(rgb|rgba|hsl|hsla)\(/i', $color ) ) {
		$cleaned = preg_replace( '/[^a-z0-9%,.\s()#\-]/i', '', $color );
		return is_string( $cleaned ) ? $cleaned : '';
	}

	return '';
}

/**
 * Normalizes product-card aspect metadata (1-1 / 2-3 / 3-4).
 *
 * @since 0.9.557
 *
 * @param mixed $raw Raw metadata value.
 * @return string '' or '1-1' for square, otherwise '2-3' or '3-4'.
 */
function fairflock_normalize_prod_aspect( $raw ) {
	$value = is_string( $raw ) ? $raw : '';
	if ( '2-3' === $value || '3-4' === $value || '1-1' === $value ) {
		return $value;
	}
	return '';
}

/**
 * CSS class for a product-card aspect token.
 *
 * @since 0.9.557
 *
 * @param string $aspect Aspect token from fairflock_normalize_prod_aspect().
 * @return string
 */
function fairflock_prod_aspect_class( $aspect ) {
	if ( '2-3' === $aspect ) {
		return 'ff-prod-aspect--23';
	}
	if ( '3-4' === $aspect ) {
		return 'ff-prod-aspect--34';
	}
	if ( '1-1' === $aspect ) {
		return 'ff-prod-aspect--11';
	}
	/* Empty = default square; still emit token when cleaning leftovers. */
	return 'ff-prod-aspect--11';
}

/**
 * Injects Ansehen colors + optional card aspect from block metadata.
 *
 * @since 0.9.257
 * @since 0.9.420 Aspect ratio (ffProdAspect / ff-prod-aspect--23).
 * @since 0.9.557 Aspect 3:4 (ff-prod-aspect--34).
 *
 * @param string               $block_content Rendered HTML.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function fairflock_render_products_ansehen_colors( $block_content, $block ) {
	if ( ! is_string( $block_content ) || '' === $block_content || ! is_array( $block ) ) {
		return $block_content;
	}

	$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( '' === $class ) {
		return $block_content;
	}

	$targets = array(
		'ff-pattern-products--woo',
		'ff-prod-slider',
		'ff-prod-slider__track',
		'ff-shop__collection',
		'ff-pattern-products__shell',
	);

	$matched = false;
	$padded  = ' ' . $class . ' ';
	foreach ( $targets as $token ) {
		if ( false !== strpos( $padded, ' ' . $token . ' ' ) ) {
			$matched = true;
			break;
		}
	}

	if ( ! $matched ) {
		return $block_content;
	}

	$meta = ( isset( $block['attrs']['metadata'] ) && is_array( $block['attrs']['metadata'] ) )
		? $block['attrs']['metadata']
		: array();

	$bg     = isset( $meta['ffProdViewBg'] ) ? fairflock_sanitize_prod_view_color( $meta['ffProdViewBg'] ) : '';
	$fg     = isset( $meta['ffProdViewFg'] ) ? fairflock_sanitize_prod_view_color( $meta['ffProdViewFg'] ) : '';
	$aspect = isset( $meta['ffProdAspect'] ) ? fairflock_normalize_prod_aspect( $meta['ffProdAspect'] ) : '';

	/*
	 * Per-slider control: if metadata is empty, keep an existing aspect class
	 * (do not force 1:1). Explicit ffProdAspect always wins and rewrites the class.
	 */
	if ( '' === $aspect ) {
		if ( preg_match( '/\bff-prod-aspect--23\b/', $class ) ) {
			$aspect = '2-3';
		} elseif ( preg_match( '/\bff-prod-aspect--34\b/', $class ) ) {
			$aspect = '3-4';
		} elseif ( preg_match( '/\bff-prod-aspect--11\b/', $class ) ) {
			$aspect = '1-1';
		}
	}

	if ( '' === $bg && '' === $fg && '' === $aspect ) {
		return $block_content;
	}

	$vars = '';
	if ( '' !== $bg ) {
		$vars .= '--ff-prod-view-bg:' . $bg . ';';
	}
	if ( '' !== $fg ) {
		$vars .= '--ff-prod-view-fg:' . $fg . ';';
	}
	if ( '2-3' === $aspect ) {
		$vars .= '--ff-product-aspect:2 / 3;';
	} elseif ( '3-4' === $aspect ) {
		$vars .= '--ff-product-aspect:3 / 4;';
	} elseif ( '1-1' === $aspect ) {
		$vars .= '--ff-product-aspect:1 / 1;';
	}

	$aspect_class = ( '2-3' === $aspect || '3-4' === $aspect || '1-1' === $aspect )
		? fairflock_prod_aspect_class( $aspect )
		: '';

	return (string) preg_replace_callback(
		'/^(\s*<[a-z0-9:-]+)([^>]*)>/i',
		static function ( $matches ) use ( $vars, $aspect_class ) {
			$tag   = $matches[1];
			$attrs = $matches[2];

			/* Always drop portrait/square aspect tokens, then apply the active one. */
			$attrs = preg_replace( '/\bff-prod-aspect--(?:11|23|34)\b/', '', $attrs );
			if ( '' !== $aspect_class ) {
				if ( preg_match( '/\sclass=(["\'])(.*?)\1/i', $attrs, $class_match ) ) {
					$quote   = $class_match[1];
					$classes = trim( preg_replace( '/\s+/', ' ', (string) $class_match[2] ) . ' ' . $aspect_class );
					$attrs   = preg_replace(
						'/\sclass=(["\'])(.*?)\1/i',
						' class=' . $quote . $classes . $quote,
						$attrs,
						1
					);
				} else {
					$attrs .= ' class="' . esc_attr( $aspect_class ) . '"';
				}
			}

			if ( '' !== $vars ) {
				/* Replace any previous --ff-product-aspect declaration. */
				if ( preg_match( '/\sstyle=(["\'])(.*?)\1/i', $attrs, $style_match ) ) {
					$quote   = $style_match[1];
					$style   = (string) $style_match[2];
					$style   = preg_replace( '/--ff-product-aspect\s*:[^;]*;?/i', '', $style );
					$style   = $vars . ltrim( (string) $style );
					$attrs   = preg_replace(
						'/\sstyle=(["\'])(.*?)\1/i',
						' style=' . $quote . $style . $quote,
						$attrs,
						1
					);
				} else {
					$attrs .= ' style="' . esc_attr( $vars ) . '"';
				}
			}

			return $tag . $attrs . '>';
		},
		$block_content,
		1
	);
}
add_filter( 'render_block', 'fairflock_render_products_ansehen_colors', 10, 2 );
