<?php
/**
 * Product and checkout notices for guarantee, manufacturer data and personalized goods.
 *
 * Outputs Germanized shortcodes when they contain content. Does not invent manufacturer data.
 *
 * @package FairFlock
 * @since 0.9.749
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether rendered legal HTML contains text or a notice image.
 *
 * The harmonized guarantee notice is an image. Stripping tags would otherwise
 * treat that notice as empty.
 *
 * @since 0.9.752
 *
 * @param string $html Rendered HTML.
 * @return bool
 */
function fairflock_legal_html_has_content( $html ) {
	if ( ! is_string( $html ) || '' === trim( $html ) ) {
		return false;
	}
	if ( '' !== trim( wp_strip_all_tags( $html ) ) ) {
		return true;
	}
	return (bool) preg_match( '/<(img|svg|picture)\b/i', $html );
}

/**
 * Render a shortcode only when it produces visible text or a notice image.
 *
 * @since 0.9.749
 *
 * @param string $shortcode Shortcode name.
 * @param string $atts      Optional shortcode attributes, already sanitized by the caller.
 * @return string
 */
function fairflock_legal_shortcode_html( $shortcode, $atts = '' ) {
	$shortcode = sanitize_key( $shortcode );
	if ( '' === $shortcode || ! shortcode_exists( $shortcode ) ) {
		return '';
	}
	$atts = trim( (string) $atts );
	$html = do_shortcode( '[' . $shortcode . ( '' !== $atts ? ' ' . $atts : '' ) . ']' );
	if ( ! fairflock_legal_html_has_content( $html ) ) {
		return '';
	}
	return $html;
}

/**
 * Guarantee notice markup.
 *
 * Prefers the Germanized harmonized notice. Falls back to a short statutory note
 * so the product page is not silent when the plugin graphic is not configured.
 *
 * @since 0.9.749
 *
 * @return string
 */
function fairflock_legal_guarantee_markup() {
	$plugin = fairflock_legal_shortcode_html( 'gzd_legal_guarantee', 'variant="full"' );
	if ( '' !== $plugin ) {
		return '<div class="ff-legal-guarantee">' . $plugin . '</div>';
	}

	return '<div class="ff-legal-guarantee ff-legal-guarantee--fallback">'
		. '<p><strong>' . esc_html__( 'Gesetzliche Gewährleistung', 'fairflock' ) . '</strong></p>'
		. '<p>' . esc_html__( 'Für Waren gilt das gesetzliche Gewährleistungsrecht. Es beträgt mindestens zwei Jahre. Die Einzelheiten richten sich nach den gesetzlichen Vorschriften.', 'fairflock' ) . '</p>'
		. '</div>';
}

/**
 * Manufacturer and safety markup from Germanized, only when filled.
 *
 * @since 0.9.749
 *
 * @return string
 */
function fairflock_legal_manufacturer_markup() {
	$parts = array();
	foreach ( array( 'gzd_product_manufacturer', 'gzd_product_safety_information', 'gzd_product_safety_instructions' ) as $shortcode ) {
		$html = fairflock_legal_shortcode_html( $shortcode );
		if ( '' !== $html ) {
			$parts[] = $html;
		}
	}
	if ( ! $parts ) {
		return '';
	}
	return '<div class="ff-legal-manufacturer"><h3>' . esc_html__( 'Hersteller und Produktsicherheit', 'fairflock' ) . '</h3>' . implode( '', $parts ) . '</div>';
}

/**
 * Notice for products with customer text or logo upload.
 *
 * @since 0.9.749
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_legal_personalized_notice( $product ) {
	$personalized = ( function_exists( 'fairflock_product_has_personal_text' ) && fairflock_product_has_personal_text( $product ) )
		|| ( function_exists( 'fairflock_product_has_logo_upload' ) && fairflock_product_has_logo_upload( $product ) );
	if ( ! $personalized ) {
		return '';
	}

	return '<p class="ff-legal-personalized">'
		. esc_html__( 'Wenn dieses Produkt nach deinen Vorgaben angefertigt wird, besteht kein Widerrufsrecht. Die Einzelheiten stehen in der Widerrufsbelehrung.', 'fairflock' )
		. '</p>';
}

/**
 * Combined legal block for the single product summary.
 *
 * @since 0.9.749
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_legal_markup( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$html  = fairflock_legal_guarantee_markup();
	$html .= fairflock_legal_manufacturer_markup();
	$html .= fairflock_legal_personalized_notice( $product );

	if ( ! fairflock_legal_html_has_content( $html ) ) {
		return '';
	}

	return '<div class="ff-product-legal">' . $html . '</div>';
}

/**
 * Append legal notices after the add-to-cart layout.
 *
 * @since 0.9.749
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_legal_after_add_to_cart( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/add-to-cart-form' ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) || ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-product-legal' ) ) {
		return $content;
	}

	$product = wc_get_product( get_the_ID() );
	$markup  = fairflock_product_legal_markup( $product );
	if ( '' === $markup ) {
		return $content;
	}

	return $content . $markup;
}
add_filter( 'render_block', 'fairflock_product_legal_after_add_to_cart', 40, 2 );

/**
 * Show the guarantee notice directly above the order button area.
 *
 * @since 0.9.749
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_checkout_guarantee_notice( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/checkout-actions-block' ) {
		return $content;
	}
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return $content;
	}
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-legal-guarantee' ) ) {
		return $content;
	}

	return fairflock_legal_guarantee_markup() . $content;
}
add_filter( 'render_block', 'fairflock_checkout_guarantee_notice', 20, 2 );

/**
 * Enqueue product legal styles on product and checkout.
 *
 * @since 0.9.749
 *
 * @return void
 */
function fairflock_product_legal_enqueue() {
	$load = ( function_exists( 'is_product' ) && is_product() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() );
	if ( ! $load ) {
		return;
	}
	wp_enqueue_style(
		'fairflock-product-legal',
		FAIRFLOCK_URI . '/assets/css/product-legal.css',
		array(),
		FAIRFLOCK_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'fairflock_product_legal_enqueue', 40 );
