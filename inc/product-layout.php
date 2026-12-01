<?php
/**
 * Shared product buy-column layout (popup + single product page).
 *
 * @package FairFlock
 * @since 0.9.305
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tax / shipping note under the price.
 *
 * @since 0.9.305
 * @since 0.9.341 Optional CSS class for product cards vs buy sidebar.
 *
 * @param string $class CSS class on the paragraph.
 * @return string
 */
function fairflock_product_tax_note_markup( $class = 'ff-product-buy__tax' ) {
	$class = preg_replace( '/[^a-zA-Z0-9_\-\s]/', '', (string) $class );
	$class = trim( preg_replace( '/\s+/', ' ', (string) $class ) );
	if ( '' === $class ) {
		$class = 'ff-product-buy__tax';
	}
	return '<p class="' . esc_attr( $class ) . '">' . esc_html__( 'zzgl. Versandkosten | inkl. MwSt', 'fairflock' ) . '</p>';
}

/**
 * Stock fact chip.
 *
 * @since 0.9.305
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_stock_fact_markup( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	if ( ! $product->is_in_stock() ) {
		$text = __( 'Nicht vorrätig', 'fairflock' );
		$cls  = ' is-out';
	} elseif ( $product->is_on_backorder() ) {
		$text = __( 'Nachlieferung', 'fairflock' );
		$cls  = ' is-backorder';
	} else {
		$text = __( 'Auf Lager', 'fairflock' );
		$cls  = ' is-in';
	}

	$icon = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M3.5 8 12 4l8.5 4v8L12 20l-8.5-4V8z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><path d="M12 12.2 20.5 8M12 12.2V20M12 12.2 3.5 8" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/></svg>';

	return '<span class="ff-product-buy__fact' . esc_attr( $cls ) . '">' . $icon . esc_html( $text ) . '</span>';
}

/**
 * Delivery fact chip with optional info tip.
 *
 * @since 0.9.305
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_delivery_fact_markup( $product ) {
	if ( ! function_exists( 'fairflock_product_delivery_view' ) ) {
		return '';
	}
	$view = fairflock_product_delivery_view( $product );
	if ( ! is_array( $view ) || '' === $view['label'] ) {
		return '';
	}

	$icon = '<svg viewBox="0 0 24 24" width="18" height="16" aria-hidden="true"><path d="M2.5 7.5h11v7.5h-11z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><path d="M13.5 10.5h4.2L21 14v1.5h-7.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><circle cx="6.5" cy="17.2" r="1.5" fill="none" stroke="currentColor" stroke-width="1.75"/><circle cx="17" cy="17.2" r="1.5" fill="none" stroke="currentColor" stroke-width="1.75"/></svg>';
	$info = function_exists( 'fairflock_delivery_info_markup' ) ? fairflock_delivery_info_markup( $view['tooltip'] ) : '';

	return '<span class="ff-product-buy__fact">' . $icon . esc_html( $view['label'] ) . $info . '</span>';
}

/**
 * Stock + delivery row under the price.
 *
 * @since 0.9.305
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_facts_markup( $product ) {
	$stock    = fairflock_product_stock_fact_markup( $product );
	$delivery = fairflock_product_delivery_fact_markup( $product );
	if ( '' === $stock && '' === $delivery ) {
		return '';
	}

	$rule = ( $stock && $delivery )
		? '<span class="ff-product-buy__fact-rule" aria-hidden="true"></span>'
		: '';

	return '<p class="ff-product-buy__facts">' . $stock . $rule . $delivery . '</p>';
}

/**
 * One meta row for the Produktinfos tip.
 *
 * @since 0.9.305
 *
 * @param string $label Label.
 * @param string $value_html Safe HTML value.
 * @return string
 */
function fairflock_product_infos_row( $label, $value_html ) {
	$value_html = trim( (string) $value_html );
	if ( '' === $value_html ) {
		return '';
	}
	return '<div class="ff-product-modal__meta-row"><dt>' . esc_html( $label ) . '</dt><dd>' . $value_html . '</dd></div>';
}

/**
 * Produktinfos (i) hover block.
 *
 * @since 0.9.305
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_infos_markup( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	$rows = '';

	$sku = $product->get_sku();
	if ( $sku ) {
		$rows .= fairflock_product_infos_row( __( 'Art.-Nr.', 'fairflock' ), esc_html( $sku ) );
	}

	$tags = get_the_terms( $product->get_id(), 'product_tag' );
	if ( is_array( $tags ) && $tags ) {
		$names = array();
		foreach ( $tags as $tag ) {
			$names[] = $tag->name;
		}
		$rows .= fairflock_product_infos_row( __( 'Schlagwörter', 'fairflock' ), esc_html( implode( ', ', $names ) ) );
	}

	$cats = get_the_terms( $product->get_id(), 'product_cat' );
	if ( is_array( $cats ) && $cats ) {
		$links = array();
		foreach ( $cats as $cat ) {
			$url = get_term_link( $cat );
			if ( is_wp_error( $url ) ) {
				$links[] = esc_html( $cat->name );
			} else {
				$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $cat->name ) . '</a>';
			}
		}
		$rows .= fairflock_product_infos_row( __( 'Kategorie', 'fairflock' ), implode( ', ', $links ) );
	}

	$weight = $product->get_weight();
	if ( $weight !== '' && $weight !== null ) {
		$rows .= fairflock_product_infos_row(
			__( 'Gewicht', 'fairflock' ),
			esc_html( wc_format_weight( $weight ) )
		);
	}

	$dims = function_exists( 'wc_format_dimensions' ) ? wc_format_dimensions( $product->get_dimensions( false ) ) : '';
	if ( $dims && __( 'N/A', 'woocommerce' ) !== $dims ) {
		$rows .= fairflock_product_infos_row( __( 'Maße', 'fairflock' ), esc_html( $dims ) );
	}

	if ( '' === $rows ) {
		return '';
	}

	return '<div class="ff-product-infos">'
		. '<span class="ff-product-infos__label">' . esc_html__( 'Produktinfos', 'fairflock' ) . '</span>'
		. '<button type="button" class="ff-product-infos__btn" aria-label="' . esc_attr__( 'Produktinformationen anzeigen', 'fairflock' ) . '"><span aria-hidden="true">i</span></button>'
		. '<span class="ff-product-infos__tip" role="tooltip"><dl class="ff-product-infos__meta">' . $rows . '</dl></span>'
		. '</div>';
}

/**
 * Long description HTML for the buy column.
 *
 * @since 0.9.305
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_description_markup( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$html = (string) $product->get_description();
	if ( '' === trim( wp_strip_all_tags( $html ) ) ) {
		return '';
	}

	// Avoid duplicating the Kurzbeschreibung when it was pasted into the long text.
	$short = (string) $product->get_short_description();
	if ( '' !== trim( wp_strip_all_tags( $short ) ) ) {
		$norm_long  = preg_replace( '/\s+/u', '', wp_strip_all_tags( $html ) );
		$norm_short = preg_replace( '/\s+/u', '', wp_strip_all_tags( $short ) );
		if ( is_string( $norm_long ) && is_string( $norm_short ) && '' !== $norm_short
			&& strlen( $norm_long ) > strlen( $norm_short )
			&& str_ends_with( $norm_long, $norm_short ) ) {
			$html = fairflock_product_description_without_short( $html, $short );
			if ( '' === trim( wp_strip_all_tags( (string) $html ) ) ) {
				return '';
			}
		}
	}

	return '<div class="ff-product-buy__description">' . wc_format_content( $html ) . '</div>';
}

/**
 * Remove a trailing short-description copy from long description HTML.
 *
 * @since 0.9.339
 *
 * @param string $long  Long description HTML.
 * @param string $short Short description HTML.
 * @return string
 */
function fairflock_product_description_without_short( $long, $short ) {
	$long  = (string) $long;
	$short = trim( (string) $short );
	if ( '' === $short || '' === trim( wp_strip_all_tags( $long ) ) ) {
		return $long;
	}

	$short_plain = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $short ) ) );
	if ( ! is_string( $short_plain ) || '' === $short_plain ) {
		return $long;
	}

	// Exact HTML suffix.
	$long_trim  = rtrim( $long );
	$short_trim = rtrim( $short );
	if ( str_ends_with( $long_trim, $short_trim ) ) {
		return rtrim( substr( $long_trim, 0, -strlen( $short_trim ) ) );
	}

	// Plain-text suffix: cut the last N characters of plain text from the HTML by
	// removing trailing elements until the plain suffix is gone.
	$plain_long = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $long ) ) );
	if ( ! is_string( $plain_long ) || ! str_ends_with( $plain_long, $short_plain ) ) {
		return $long;
	}

	if ( class_exists( 'DOMDocument' ) ) {
		$document = new DOMDocument();
		$previous = libxml_use_internal_errors( true );
		$wrapped  = '<div id="ff-desc-root">' . $long . '</div>';
		$loaded   = $document->loadHTML( '<?xml encoding="utf-8">' . $wrapped, LIBXML_HTML_NODEFDTD );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( $loaded ) {
			$root = $document->getElementById( 'ff-desc-root' );
			if ( $root instanceof DOMElement ) {
				$guard = 0;
				while ( $guard < 40 && $root->lastChild ) {
					$guard++;
					$plain_now = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $document->saveHTML( $root ) ) ) );
					if ( ! is_string( $plain_now ) || ! str_ends_with( $plain_now, $short_plain ) ) {
						break;
					}
					$root->removeChild( $root->lastChild );
					$plain_after = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $document->saveHTML( $root ) ) ) );
					if ( is_string( $plain_after ) && ! str_ends_with( $plain_after, $short_plain ) ) {
						$inner = '';
						foreach ( $root->childNodes as $child ) {
							$chunk = $document->saveHTML( $child );
							if ( is_string( $chunk ) ) {
								$inner .= $chunk;
							}
						}
						return $inner;
					}
				}
			}
		}
	}

	return $long;
}

/**
 * Raw short description HTML when it differs from the long description.
 *
 * @since 0.9.324
 *
 * @param WC_Product $product Product.
 * @return string Empty when missing or identical to long description.
 */
function fairflock_product_excerpt_html( $product ) {
	if ( ! $product instanceof WC_Product ) {
		return '';
	}
	$html = $product->get_short_description();
	if ( '' === trim( wp_strip_all_tags( (string) $html ) ) ) {
		return '';
	}
	$long  = trim( preg_replace( '/\s+/', '', wp_strip_all_tags( (string) $product->get_description() ) ) );
	$short = trim( preg_replace( '/\s+/', '', wp_strip_all_tags( (string) $html ) ) );
	if ( $long && $long === $short ) {
		return '';
	}
	return (string) $html;
}

/**
 * Short description as a collapsed accordion item.
 *
 * @since 0.9.305
 * @since 0.9.315 Product page uses a dedicated card under the hero.
 * @since 0.9.324 Always accordion, collapsed by default.
 *
 * @param WC_Product $product Product.
 * @param string     $class   Extra class on the details element.
 * @return string
 */
function fairflock_product_excerpt_markup( $product, $class = 'ff-product-buy__excerpt' ) {
	$html = fairflock_product_excerpt_html( $product );
	if ( '' === $html ) {
		return '';
	}

	$extra = preg_replace( '/[^a-zA-Z0-9_\-\s]/', '', (string) $class );
	$extra = trim( preg_replace( '/\s+/', ' ', (string) $extra ) );

	$classes = 'ff-product-excerpt-acc';
	if ( '' !== $extra ) {
		$classes .= ' ' . $extra;
	}

	return '<details class="' . esc_attr( $classes ) . '">'
		. '<summary class="ff-product-excerpt-acc__summary">'
		. '<span class="ff-product-excerpt-acc__title">' . esc_html__( 'Weitere Informationen', 'fairflock' ) . '</span>'
		. '<span class="ff-product-excerpt-acc__icon" aria-hidden="true"></span>'
		. '</summary>'
		. '<div class="ff-product-excerpt-acc__clip">'
		. '<div class="ff-product-excerpt-acc__clip-inner">'
		. '<div class="ff-product-excerpt-acc__body">' . wc_format_content( $html ) . '</div>'
		. '</div></div>'
		. '</details>';
}

/**
 * Short-description card markup under the product hero.
 *
 * @since 0.9.315
 * @since 0.9.324 Accordion card, collapsed by default.
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_excerpt_card_markup( $product ) {
	$inner = fairflock_product_excerpt_markup( $product, 'ff-product__excerpt-card' );
	if ( '' === $inner ) {
		return '';
	}
	return $inner;
}

/**
 * Whether this rendered block sits in the single-product summary column.
 *
 * @since 0.9.305
 *
 * @param array $block Block data.
 * @return bool
 */
function fairflock_is_single_product_summary_block( $block ) {
	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	if ( ! empty( $attrs['isDescendentOfQueryLoop'] ) ) {
		return false;
	}
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	if ( false !== strpos( $class, 'ff-prod-card__price' ) ) {
		return false;
	}
	return ! empty( $attrs['isDescendentOfSingleProductTemplate'] );
}

/**
 * After price: tax note + stock/delivery facts.
 *
 * @since 0.9.305
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_layout_after_price( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/product-price' ) {
		return $content;
	}
	if ( ! fairflock_is_single_product_summary_block( $block ) ) {
		return $content;
	}
	if ( ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}
	$product = wc_get_product( get_the_ID() );
	if ( ! $product instanceof WC_Product ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-product-buy__tax' ) ) {
		return $content;
	}

	/* Pegador: Facts sitzen unter dem ATC, nicht unter dem Preis. */
	$wrap  = '<div class="ff-product-buy__price-row">';
	$wrap .= $content;
	$wrap .= fairflock_product_tax_note_markup();
	$wrap .= '</div>';

	return $wrap;
}
add_filter( 'render_block', 'fairflock_product_layout_after_price', 14, 2 );

/**
 * After add-to-cart form: facts, Produktdetails accordion, size/excerpt stack.
 *
 * @since 0.9.685
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_layout_after_add_to_cart( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'woocommerce/add-to-cart-form' !== $name ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) || ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-product-buy__after-cart' ) ) {
		return $content;
	}

	$product = wc_get_product( get_the_ID() );
	if ( ! $product instanceof WC_Product ) {
		return $content;
	}

	$parts = '';
	$facts = fairflock_product_facts_markup( $product );
	if ( $facts ) {
		$parts .= $facts;
	}

	$desc = fairflock_product_description_markup( $product );
	if ( $desc ) {
		$parts .= '<details class="ff-product-excerpt-acc ff-product-buy__details-acc">'
			. '<summary class="ff-product-excerpt-acc__summary">'
			. '<span class="ff-product-excerpt-acc__title">' . esc_html__( 'Produktdetails', 'fairflock' ) . '</span>'
			. '<span class="ff-product-excerpt-acc__icon" aria-hidden="true"></span>'
			. '</summary>'
			. '<div class="ff-product-excerpt-acc__clip"><div class="ff-product-excerpt-acc__clip-inner">'
			. '<div class="ff-product-excerpt-acc__body">' . $desc . '</div>'
			. '</div></div></details>';
	}

	$stack = fairflock_product_acc_stack_markup( $product );
	if ( $stack ) {
		$parts .= $stack;
	}

	if ( '' === $parts ) {
		return $content;
	}

	return $content . '<div class="ff-product-buy__after-cart">' . $parts . '</div>';
}
add_filter( 'render_block', 'fairflock_product_layout_after_add_to_cart', 26, 2 );

/**
 * After product title (buy column): compact Produktinfos tip only.
 *
 * Description + accordion stack sit below ATC (Pegador order).
 *
 * @since 0.9.305
 * @since 0.9.685 Pegador: title stays lean; details move under ATC.
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_layout_after_title( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/post-title' ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) || ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	if ( ! empty( $attrs['isLink'] ) || ! empty( $attrs['isDescendentOfQueryLoop'] ) ) {
		return $content;
	}
	$ns = isset( $attrs['__woocommerceNamespace'] ) ? (string) $attrs['__woocommerceNamespace'] : '';
	if ( $ns && false === strpos( $ns, 'product-title' ) && false === strpos( $ns, 'product-query/product-title' ) ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-product-infos' ) ) {
		return $content;
	}

	$product = wc_get_product( get_the_ID() );
	if ( ! $product instanceof WC_Product ) {
		return $content;
	}

	$infos = fairflock_product_infos_markup( $product );
	if ( '' === $infos ) {
		return $content;
	}

	return $content . '<div class="ff-product-buy__copy">' . $infos . '</div>';
}
add_filter( 'render_block', 'fairflock_product_layout_after_title', 12, 2 );

/**
 * Accordion stack: Größentabelle above „Weitere Informationen“, 4px gap.
 *
 * @since 0.9.342
 *
 * @param WC_Product $product Product.
 * @return string
 */
function fairflock_product_acc_stack_markup( $product ) {
	$table = function_exists( 'fairflock_product_table_markup' ) ? fairflock_product_table_markup( $product ) : '';
	$excerpt = fairflock_product_excerpt_card_markup( $product );
	if ( '' === $table && '' === $excerpt ) {
		return '';
	}
	return '<div class="ff-product-acc-stack">' . $table . $excerpt . '</div>';
}

/**
 * Whether rendered columns look like the single-product hero.
 *
 * Matches ff-product__hero or a product-page gallery + buy pair, so customized
 * Site Editor templates still get the Amazon layout.
 *
 * @since 0.9.337
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block data.
 * @return bool
 */
function fairflock_is_product_hero_columns_html( $content, $block ) {
	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	if ( false !== strpos( $class, 'ff-product__hero' ) ) {
		return true;
	}
	if ( ! is_string( $content ) || '' === $content ) {
		return false;
	}
	$has_gallery = str_contains( $content, 'woocommerce-product-gallery' )
		|| str_contains( $content, 'product-image-gallery' )
		|| str_contains( $content, 'wc-block-woocommerce-product-gallery' );
	if ( ! $has_gallery ) {
		return false;
	}
	return str_contains( $content, 'add-to-cart' )
		|| str_contains( $content, 'product-price' )
		|| str_contains( $content, 'ff-product-buy__price-row' );
}

/**
 * Class token helpers for column role classes.
 *
 * @since 0.9.337
 *
 * @param DOMElement $el    Element.
 * @param string     $token Class to ensure.
 * @return void
 */
function fairflock_dom_ensure_class( $el, $token ) {
	if ( ! $el instanceof DOMElement ) {
		return;
	}
	$current = preg_split( '/\s+/', trim( (string) $el->getAttribute( 'class' ) ) );
	$current = is_array( $current ) ? array_filter( $current ) : array();
	if ( ! in_array( $token, $current, true ) ) {
		$current[] = $token;
		$el->setAttribute( 'class', implode( ' ', $current ) );
	}
}

/**
 * Direct child column elements of a columns root.
 *
 * @since 0.9.337
 *
 * @param DOMElement $columns Columns root.
 * @return array<int, DOMElement>
 */
function fairflock_dom_column_children( $columns ) {
	$out = array();
	if ( ! $columns instanceof DOMElement ) {
		return $out;
	}
	foreach ( $columns->childNodes as $child ) {
		if ( ! $child instanceof DOMElement ) {
			continue;
		}
		$class = ' ' . (string) $child->getAttribute( 'class' ) . ' ';
		if ( false !== strpos( $class, ' wp-block-column ' ) || 'wp-block-column' === trim( $class ) ) {
			$out[] = $child;
		}
	}
	return $out;
}

/**
 * Whether a node (or its HTML) matches a buy-sidebar piece.
 *
 * @since 0.9.337
 *
 * @param DOMElement $el Element.
 * @return bool
 */
function fairflock_dom_is_buy_piece( $el ) {
	if ( ! $el instanceof DOMElement ) {
		return false;
	}
	$class = ' ' . (string) $el->getAttribute( 'class' ) . ' ';
	$needles = array(
		' ff-product-buy__price-row ',
		' ff-product-buy__facts ',
		' wp-block-woocommerce-product-price ',
		' wc-block-components-product-price ',
		' wp-block-add-to-cart-form ',
		' wp-block-woocommerce-add-to-cart-form ',
	);
	foreach ( $needles as $needle ) {
		if ( false !== strpos( $class, $needle ) ) {
			return true;
		}
	}
	$tag = strtolower( $el->tagName );
	if ( 'form' === $tag ) {
		$form_class = ' ' . (string) $el->getAttribute( 'class' ) . ' ';
		if ( false !== strpos( $form_class, ' cart ' ) || 'cart' === trim( $form_class ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Enforce Pegador 2-column hero: Galerie (~68%) | sticky Buy (~32%).
 *
 * Merges a legacy middle info column into the buy column and drops extras.
 *
 * @since 0.9.337
 * @since 0.9.685 Amazon 3-col → Pegador 2-col.
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_product_layout_enforce_amazon_hero( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/columns' ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) || ! is_string( $content ) || '' === $content ) {
		return $content;
	}
	if ( ! fairflock_is_product_hero_columns_html( $content, $block ) ) {
		return $content;
	}
	if ( ! class_exists( 'DOMDocument' ) ) {
		return $content;
	}

	$document = new DOMDocument();
	$previous = libxml_use_internal_errors( true );
	$wrapped  = '<div id="ff-amazon-root">' . $content . '</div>';
	$loaded   = $document->loadHTML( '<?xml encoding="utf-8">' . $wrapped, LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	if ( ! $loaded ) {
		return $content;
	}

	$root = $document->getElementById( 'ff-amazon-root' );
	if ( ! $root instanceof DOMElement ) {
		return $content;
	}

	$columns = null;
	foreach ( $root->childNodes as $child ) {
		if ( ! $child instanceof DOMElement ) {
			continue;
		}
		$class = ' ' . (string) $child->getAttribute( 'class' ) . ' ';
		if ( false !== strpos( $class, ' wp-block-columns ' ) || 'wp-block-columns' === trim( $class ) ) {
			$columns = $child;
			break;
		}
	}
	if ( ! $columns instanceof DOMElement ) {
		foreach ( $root->childNodes as $child ) {
			if ( $child instanceof DOMElement ) {
				$columns = $child;
				break;
			}
		}
	}
	if ( ! $columns instanceof DOMElement ) {
		return $content;
	}

	fairflock_dom_ensure_class( $columns, 'ff-product__hero' );
	fairflock_dom_ensure_class( $columns, 'alignwide' );

	$cols = fairflock_dom_column_children( $columns );
	if ( count( $cols ) < 1 ) {
		return $content;
	}

	$gallery = null;
	$info    = null;
	$buy     = null;
	foreach ( $cols as $col ) {
		$class = ' ' . (string) $col->getAttribute( 'class' ) . ' ';
		$html  = $document->saveHTML( $col );
		$html  = is_string( $html ) ? $html : '';
		if ( ! $gallery && ( false !== strpos( $class, ' ff-product__gallery ' ) || str_contains( $html, 'woocommerce-product-gallery' ) || str_contains( $html, 'product-image-gallery' ) ) ) {
			$gallery = $col;
			continue;
		}
		if ( ! $buy && ( false !== strpos( $class, ' ff-product__buy ' ) || false !== strpos( $class, ' ff-product__summary ' ) ) ) {
			$buy = $col;
			continue;
		}
		if ( ! $info && ( false !== strpos( $class, ' ff-product__info ' ) || str_contains( $html, 'wp-block-post-title' ) ) ) {
			$info = $col;
			continue;
		}
	}

	if ( ! $gallery ) {
		$gallery = $cols[0];
	}
	if ( ! $buy ) {
		foreach ( $cols as $col ) {
			if ( $col !== $gallery && $col !== $info ) {
				$buy = $col;
				break;
			}
		}
	}
	if ( ! $buy && $info && $info !== $gallery ) {
		$buy  = $info;
		$info = null;
	}
	if ( ! $buy ) {
		return $content;
	}

	fairflock_dom_ensure_class( $gallery, 'ff-product__gallery' );
	fairflock_dom_ensure_class( $buy, 'ff-product__buy' );
	fairflock_dom_ensure_class( $buy, 'ff-product__summary' );

	/* Legacy middle info column → prepend into buy (title first). */
	if ( $info instanceof DOMElement && $info !== $buy && $info !== $gallery ) {
		$nodes = array();
		foreach ( iterator_to_array( $info->childNodes ) as $child ) {
			$nodes[] = $child;
		}
		$first = $buy->firstChild;
		foreach ( $nodes as $node ) {
			if ( $first ) {
				$buy->insertBefore( $node, $first );
			} else {
				$buy->appendChild( $node );
			}
		}
		if ( $info->parentNode ) {
			$info->parentNode->removeChild( $info );
		}
	}

	/* Drop any leftover columns that are neither gallery nor buy. */
	foreach ( fairflock_dom_column_children( $columns ) as $col ) {
		if ( $col !== $gallery && $col !== $buy && $col->parentNode ) {
			/* Move stray title/price into buy before removing. */
			foreach ( iterator_to_array( $col->childNodes ) as $child ) {
				$buy->appendChild( $child );
			}
			$col->parentNode->removeChild( $col );
		}
	}

	$gallery->setAttribute( 'style', 'flex-basis:68%' );
	$buy->setAttribute( 'style', 'flex-basis:32%' );

	$columns->appendChild( $gallery );
	$columns->appendChild( $buy );

	$inner = '';
	foreach ( $root->childNodes as $child ) {
		$chunk = $document->saveHTML( $child );
		if ( is_string( $chunk ) ) {
			$inner .= $chunk;
		}
	}
	return '' !== $inner ? $inner : $content;
}
add_filter( 'render_block', 'fairflock_product_layout_enforce_amazon_hero', 18, 2 );

/**
 * Fallback: if the info-column title hook did not run, append the accordion
 * stack after the product hero so customized templates still get it.
 *
 * @since 0.9.315
 * @since 0.9.342 Size table above excerpt, shared accordion look.
 * @since 0.9.354 Prefer middle column via after_title; this is fallback only.
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_layout_after_hero( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/columns' ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) || ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}
	if ( ! fairflock_is_product_hero_columns_html( $content, $block ) ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-product-acc-stack' ) ) {
		return $content;
	}

	$product = wc_get_product( get_the_ID() );
	if ( ! $product instanceof WC_Product ) {
		return $content;
	}

	$stack = fairflock_product_acc_stack_markup( $product );
	if ( '' === $stack ) {
		return $content;
	}

	return $content . $stack;
}
add_filter( 'render_block', 'fairflock_product_layout_after_hero', 20, 2 );

/**
 * Hide classic product-meta in the summary (replaced by Produktinfos tip).
 *
 * @since 0.9.305
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_layout_hide_summary_meta( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/product-meta' ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) ) {
		return $content;
	}
	return '';
}
add_filter( 'render_block', 'fairflock_product_layout_hide_summary_meta', 16, 2 );

/**
 * Hide raw short-description blocks on the product page.
 *
 * Kurzbeschreibung belongs only in the „Weitere Informationen“ accordion.
 * Customized Site Editor templates often still render post-excerpt / product-summary
 * in the info column, which duplicates the accordion content.
 *
 * @since 0.9.339
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_layout_hide_inline_excerpt( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'core/post-excerpt' !== $name && 'woocommerce/product-summary' !== $name ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) ) {
		return $content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	if ( ! empty( $attrs['isDescendentOfQueryLoop'] ) ) {
		return $content;
	}

	// Keep collection / card summaries; only strip single-product template copies.
	$ns = isset( $attrs['__woocommerceNamespace'] ) ? (string) $attrs['__woocommerceNamespace'] : '';
	if ( $ns && false !== strpos( $ns, 'product-collection' ) ) {
		return $content;
	}

	return '';
}
add_filter( 'render_block', 'fairflock_product_layout_hide_inline_excerpt', 16, 2 );

/**
 * Resolve the current single-product ID for related heading/section.
 *
 * @since 0.9.355
 *
 * @return int
 */
function fairflock_related_products_product_id() {
	$product_id = 0;
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product_id = (int) get_queried_object_id();
	}
	if ( $product_id <= 0 ) {
		$product_id = (int) get_the_ID();
	}
	if ( $product_id <= 0 ) {
		global $product;
		if ( is_object( $product ) && is_a( $product, 'WC_Product' ) ) {
			$product_id = (int) $product->get_id();
		}
	}
	return $product_id > 0 ? $product_id : 0;
}

/**
 * Related-products section heading on single product.
 * Uses the (primary / deepest) product category name when available.
 *
 * @since 0.9.312
 *
 * @return string
 */
function fairflock_related_products_heading() {
	$fallback   = __( 'Mehr von dieser Art', 'fairflock' );
	$product_id = fairflock_related_products_product_id();
	if ( $product_id <= 0 ) {
		return $fallback;
	}

	$primary_id = 0;
	if ( class_exists( 'WPSEO_Primary_Term' ) ) {
		$primary    = new WPSEO_Primary_Term( 'product_cat', $product_id );
		$primary_id = (int) $primary->get_primary_term();
	} elseif ( function_exists( 'rank_math_get_primary_term_id' ) ) {
		$primary_id = (int) rank_math_get_primary_term_id( 'product_cat', $product_id );
	}

	if ( $primary_id > 0 ) {
		$primary_term = get_term( $primary_id, 'product_cat' );
		if ( $primary_term && ! is_wp_error( $primary_term ) && $primary_term->name ) {
			return (string) $primary_term->name;
		}
	}

	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( ( empty( $terms ) || is_wp_error( $terms ) ) && function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $product_id );
		if ( $product instanceof WC_Product ) {
			$ids = $product->get_category_ids();
			if ( ! empty( $ids ) ) {
				$terms = array();
				foreach ( $ids as $tid ) {
					$term = get_term( (int) $tid, 'product_cat' );
					if ( $term && ! is_wp_error( $term ) ) {
						$terms[] = $term;
					}
				}
			}
		}
	}
	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return $fallback;
	}

	$default_cat = (int) get_option( 'default_product_cat' );
	$best        = null;
	$best_depth  = -1;
	foreach ( $terms as $term ) {
		if ( $default_cat && (int) $term->term_id === $default_cat && count( $terms ) > 1 ) {
			continue;
		}
		$depth = count( get_ancestors( (int) $term->term_id, 'product_cat' ) );
		if ( $depth > $best_depth ) {
			$best_depth = $depth;
			$best       = $term;
		}
	}
	if ( ! $best ) {
		$best = $terms[0];
	}

	return $best->name ? (string) $best->name : $fallback;
}

/**
 * Classic Woo related.php heading.
 *
 * @since 0.9.312
 *
 * @param string $heading Default heading.
 * @return string
 */
function fairflock_related_products_heading_filter( $heading ) {
	unset( $heading );
	return fairflock_related_products_heading();
}
add_filter( 'woocommerce_product_related_products_heading', 'fairflock_related_products_heading_filter' );

/**
 * Woo gettext: “Related products” → category heading.
 *
 * @since 0.9.312
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $domain      Text domain.
 * @return string
 */
function fairflock_related_products_gettext( $translation, $text, $domain ) {
	if ( 'woocommerce' !== $domain || 'Related products' !== $text ) {
		return $translation;
	}
	return fairflock_related_products_heading();
}
add_filter( 'gettext', 'fairflock_related_products_gettext', 20, 3 );

/**
 * Replace saved “Ähnliche Produkte” headings in related collections.
 *
 * @since 0.9.312
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_related_products_heading_render( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/heading' || '' === $content ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) ) {
		return $content;
	}

	$plain = trim( wp_strip_all_tags( $content ) );
	$known = array(
		'Related products',
		'Ähnliche Produkte',
		'Ähnliche produkte',
		'Produkte aus dieser Kategorie',
		'Mehr von dieser Art',
	);
	if ( ! in_array( $plain, $known, true ) ) {
		return $content;
	}

	$label = esc_html( fairflock_related_products_heading() );
	return (string) preg_replace(
		'/(>)([^<]*)(<\/h[1-6]>)/u',
		'$1' . $label . '$3',
		$content,
		1
	);
}
add_filter( 'render_block', 'fairflock_related_products_heading_render', 20, 2 );

/**
 * Force category title on the related-products section head (any saved heading).
 *
 * @since 0.9.355
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_related_slider_force_heading( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/group' || '' === $content ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) ) {
		return $content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	if ( false === strpos( $class, 'ff-related-slider' ) || false !== strpos( $class, 'ff-related-slider__head' ) ) {
		return $content;
	}

	$label = esc_html( fairflock_related_products_heading() );
	$updated = preg_replace(
		'/(<h[1-6]\b[^>]*>)(.*?)(<\/h[1-6]>)/us',
		'$1' . $label . '$3',
		$content,
		1
	);
	return is_string( $updated ) ? $updated : $content;
}
add_filter( 'render_block', 'fairflock_related_slider_force_heading', 25, 2 );

/**
 * Build related-products section HTML (pattern).
 *
 * @since 0.9.355
 *
 * @return string
 */
function fairflock_related_products_section_html() {
	if ( function_exists( 'do_blocks' ) ) {
		$html = do_blocks( '<!-- wp:pattern {"slug":"fairflock/related-products"} /-->' );
		if ( is_string( $html ) && '' !== trim( $html ) ) {
			return $html;
		}
	}

	$label = esc_html( fairflock_related_products_heading() );
	return '<div class="wp-block-group alignwide ff-related-slider ff-pattern-products--woo">'
		. '<div class="wp-block-group ff-pattern-section-head ff-related-slider__head">'
		. '<h2 class="wp-block-heading">' . $label . '</h2>'
		. '</div></div>';
}

/**
 * Ensure the related/category products section exists on the product main.
 * Customized Site Editor templates often drop the pattern.
 *
 * @since 0.9.355
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_product_layout_ensure_related( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/group' || '' === $content ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) ) {
		return $content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	$tag   = isset( $attrs['tagName'] ) ? (string) $attrs['tagName'] : 'div';

	$is_product_main = ( 'main' === $tag && false !== strpos( $class, 'ff-product' ) )
		|| ( 'ff-product' === trim( $class ) )
		|| (bool) preg_match( '/\bff-product\b/', $class );
	if ( ! $is_product_main ) {
		return $content;
	}
	/* Only the outer product shell — avoid nested groups. */
	if ( false === strpos( $content, 'ff-product__hero' ) && false === strpos( $content, 'ff-product__gallery' ) ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-related-slider' ) || str_contains( $content, 'related-products' ) ) {
		return $content;
	}

	$related = fairflock_related_products_section_html();
	if ( '' === trim( $related ) ) {
		return $content;
	}

	if ( preg_match( '/<\/main>\s*$/i', $content ) ) {
		return (string) preg_replace( '/<\/main>\s*$/i', $related . '</main>', $content, 1 );
	}

	return $content . $related;
}
add_filter( 'render_block', 'fairflock_product_layout_ensure_related', 30, 2 );
