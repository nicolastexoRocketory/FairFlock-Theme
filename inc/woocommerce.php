<?php
/**
 * WooCommerce integration (safe when plugin is inactive).
 *
 * @package FairFlock
 * @since 0.2.0
 * @since 0.7.0 Shop block templates + Woo product pattern when active.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the current request is a WooCommerce surface.
 *
 * Includes classic shop views and pages that typically embed cart/checkout blocks.
 *
 * @since 0.2.0
 *
 * @return bool
 */
function fairflock_is_woocommerce_view() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return false;
	}

	if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		return true;
	}

	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return true;
	}

	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return true;
	}

	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return true;
	}

	return false;
}

/**
 * Dequeues classic WooCommerce stylesheets off shop surfaces.
 *
 * Does not touch WooCommerce Blocks stylesheets: those belong on pages that
 * render product/cart blocks (e.g. homepage patterns) and load on demand.
 *
 * @since 0.2.0
 *
 * @return void
 */
function fairflock_dequeue_woocommerce_styles() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	if ( fairflock_is_woocommerce_view() ) {
		return;
	}

	wp_dequeue_style( 'woocommerce-general' );
	wp_dequeue_style( 'woocommerce-layout' );
	wp_dequeue_style( 'woocommerce-smallscreen' );
}
add_action( 'wp_enqueue_scripts', 'fairflock_dequeue_woocommerce_styles', 99 );

/**
 * Limits classic WooCommerce stylesheets to shop surfaces.
 *
 * @since 0.2.0
 *
 * @param array $styles Style handles queued by WooCommerce.
 * @return array
 */
function fairflock_woocommerce_enqueue_styles( $styles ) {
	if ( ! is_array( $styles ) ) {
		return array();
	}

	if ( ! fairflock_is_woocommerce_view() ) {
		return array();
	}

	return $styles;
}
add_filter( 'woocommerce_enqueue_styles', 'fairflock_woocommerce_enqueue_styles' );

/**
 * Shop default sort: newest first (“Nach Aktualität” / Neueste zuerst).
 *
 * @since 0.9.550
 *
 * @param string $orderby Current default orderby.
 * @return string
 */
function fairflock_default_catalog_orderby( $orderby ) {
	unset( $orderby );
	return 'date';
}
add_filter( 'woocommerce_default_catalog_orderby', 'fairflock_default_catalog_orderby' );

/**
 * Persist WooCommerce default catalog orderby as date (newest first).
 *
 * @since 0.9.550
 *
 * @return void
 */
function fairflock_ensure_catalog_orderby_date() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	if ( get_option( 'woocommerce_default_catalog_orderby' ) === 'date' ) {
		return;
	}
	update_option( 'woocommerce_default_catalog_orderby', 'date' );
}
add_action( 'init', 'fairflock_ensure_catalog_orderby_date', 20 );

/**
 * Remove classic WooCommerce “Angebot!” / sale flash on product images.
 *
 * @since 0.9.131
 *
 * @param string $html Sale flash HTML.
 * @return string
 */
function fairflock_remove_sale_flash( $html ) {
	return '';
}
add_filter( 'woocommerce_sale_flash', 'fairflock_remove_sale_flash', 10, 1 );

/**
 * Disable WooCommerce, core, and Yoast SEO breadcrumbs globally.
 *
 * Covers both default templates and customized Site Editor DB templates.
 *
 * @since 0.9.747
 *
 * @return void
 */
function fairflock_disable_classic_breadcrumbs() {
	if ( ! apply_filters( 'fairflock_disable_breadcrumbs', true ) ) {
		return;
	}
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
}
add_action( 'wp', 'fairflock_disable_classic_breadcrumbs', 20 );

/**
 * Return no breadcrumb items when WooCommerce queries them.
 *
 * @since 0.9.747
 *
 * @param array<int, array{0:string,1:string}> $crumbs Crumbs.
 * @return array<int, array{0:string,1:string}>
 */
function fairflock_empty_woocommerce_breadcrumb( $crumbs ) {
	if ( ! apply_filters( 'fairflock_disable_breadcrumbs', true ) ) {
		return $crumbs;
	}
	return array();
}
add_filter( 'woocommerce_get_breadcrumb', 'fairflock_empty_woocommerce_breadcrumb', 999 );

/**
 * Suppress breadcrumb blocks globally on the frontend.
 *
 * @since 0.9.747
 *
 * @param string $content Rendered block HTML.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_hide_breadcrumb_blocks( $content, $block ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $content;
	}
	$name = $block['blockName'] ?? '';
	if ( ! in_array( $name, array( 'woocommerce/breadcrumbs', 'yoast-seo/breadcrumbs', 'core/breadcrumbs' ), true ) ) {
		return $content;
	}
	if ( ! apply_filters( 'fairflock_disable_breadcrumbs', true ) ) {
		return $content;
	}
	return '';
}
add_filter( 'render_block', 'fairflock_hide_breadcrumb_blocks', 99, 2 );

/**
 * Suppress Yoast SEO breadcrumb HTML output globally.
 *
 * @since 0.9.747
 *
 * @param string $output Rendered breadcrumb HTML.
 * @return string
 */
function fairflock_empty_yoast_breadcrumb( $output ) {
	if ( ! apply_filters( 'fairflock_disable_breadcrumbs', true ) ) {
		return $output;
	}
	return '';
}
add_filter( 'wpseo_breadcrumb_output', 'fairflock_empty_yoast_breadcrumb', 999 );

/**
 * Prevents Woo from auto-inserting customer-account after Navigation.
 *
 * The account icon lives explicitly in the header actions (left of search).
 *
 * @since 0.9.1
 *
 * @param array  $hooked_blocks      Hooked block types.
 * @param string $relative_position  before|after.
 * @param string $anchor_block_type  Anchor block name.
 * @param mixed  $context            Template context.
 * @return array
 */
function fairflock_unhook_customer_account_after_nav( $hooked_blocks, $relative_position, $anchor_block_type, $context ) {
	if ( 'core/navigation' !== $anchor_block_type || 'after' !== $relative_position ) {
		return $hooked_blocks;
	}

	return array_values(
		array_filter(
			(array) $hooked_blocks,
			static function ( $block_name ) {
				return 'woocommerce/customer-account' !== $block_name;
			}
		)
	);
}
add_filter( 'hooked_block_types', 'fairflock_unhook_customer_account_after_nav', 20, 4 );

/**
 * Registers Woo-dependent block patterns once WooCommerce is active.
 *
 * @since 0.7.0
 * @since 0.9.56 Collection slider pattern (products of one category).
 *
 * @return void
 */
function fairflock_register_woocommerce_patterns() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	register_block_pattern(
		'fairflock/product-collection',
		array(
			'title'       => __( 'Produkt-Collection', 'fairflock' ),
			'description' => __( 'Produkt-Slider mit WooCommerce-Produkten. Im Editor den Block „Produktsammlung“ wählen → unter Filter Kategorie/Kollektion setzen oder alle Produkte lassen.', 'fairflock' ),
			'categories'  => array( 'fairflock', 'fairflock-shop', 'woocommerce' ),
			'keywords'    => array(
				__( 'Produkte', 'fairflock' ),
				__( 'Kategorie', 'fairflock' ),
				__( 'Kollektion', 'fairflock' ),
				__( 'Slider', 'fairflock' ),
			),
			'content'     => fairflock_get_product_collection_pattern_content(),
		)
	);

	register_block_pattern(
		'fairflock/collections-slider',
		array(
			'title'       => __( 'Kollektionen Slider', 'fairflock' ),
			'description' => __( 'Produkt-Slider für eine Kollektion (Produktkategorie). Kategorie im Editor: Produktsammlung auswählen → Filter → Kategorien.', 'fairflock' ),
			'categories'  => array( 'fairflock', 'fairflock-shop', 'woocommerce' ),
			'keywords'    => array(
				__( 'Kollektion', 'fairflock' ),
				__( 'Slider', 'fairflock' ),
				__( 'Kategorie', 'fairflock' ),
				'collection',
			),
			'content'     => fairflock_get_collections_slider_pattern_content(),
		)
	);

	register_block_pattern(
		'fairflock/bestsellers-slider',
		array(
			'title'       => __( 'Bestseller Slider', 'fairflock' ),
			'description' => __( 'Produkt-Slider für die Kategorie „Bestseller“ (Slug bestseller / bestsellers).', 'fairflock' ),
			'categories'  => array( 'fairflock', 'fairflock-shop', 'woocommerce' ),
			'keywords'    => array(
				__( 'Bestseller', 'fairflock' ),
				__( 'Slider', 'fairflock' ),
				__( 'Kategorie', 'fairflock' ),
			),
			'content'     => fairflock_get_bestsellers_slider_pattern_content(),
		)
	);
}
add_action( 'init', 'fairflock_register_woocommerce_patterns', 12 );

/**
 * Picks a product category for collection-slider defaults.
 *
 * Prefers a non-default category; falls back to the shop default category.
 *
 * @since 0.9.56
 *
 * @return WP_Term|null
 */
function fairflock_get_default_collection_term() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return null;
	}

	$exclude = array();
	$default = (int) get_option( 'default_product_cat', 0 );
	if ( $default > 0 ) {
		$exclude[] = $default;
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'number'     => 1,
			'exclude'    => $exclude,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( ( empty( $terms ) || is_wp_error( $terms ) ) && $default > 0 ) {
		$term = get_term( $default, 'product_cat' );
		return ( $term instanceof WP_Term ) ? $term : null;
	}

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return null;
	}

	return $terms[0];
}

/**
 * Shared product-slider section markup (shop-wide or one collection).
 *
 * @since 0.9.56
 *
 * @param array<string, mixed> $args {
 *     @type string               $name       Block metadata name.
 *     @type string               $extra_class Extra section class.
 *     @type string               $heading    Section heading.
 *     @type string               $lead       Section lead.
 *     @type string               $more_url   CTA URL.
 *     @type string               $more_label CTA label (without arrow).
 *     @type int                  $query_id   Product Collection queryId.
 *     @type array<string, mixed> $tax_query  taxQuery attribute (e.g. product_cat => ids).
 *     @type string               $collection Woo collection name (optional).
 * }
 * @return string
 */
function fairflock_get_product_slider_pattern_markup( array $args ) {
	$name        = isset( $args['name'] ) ? (string) $args['name'] : __( 'Produkt-Collection', 'fairflock' );
	$extra_class = isset( $args['extra_class'] ) ? trim( (string) $args['extra_class'] ) : '';
	$heading     = isset( $args['heading'] ) ? (string) $args['heading'] : esc_html__( 'Hier stehen deine Produkte', 'fairflock' );
	$lead        = isset( $args['lead'] ) ? (string) $args['lead'] : esc_html__( 'Aktuelle Stücke aus dem Shop — bereit zum Entdecken.', 'fairflock' );
	$more_url    = isset( $args['more_url'] ) ? (string) $args['more_url'] : esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ) );
	$more_label  = isset( $args['more_label'] ) ? (string) $args['more_label'] : esc_html__( 'Alle Artikel →', 'fairflock' );
	$query_id    = isset( $args['query_id'] ) ? (int) $args['query_id'] : 21;
	$tax_query   = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array();
	$collection  = isset( $args['collection'] ) ? (string) $args['collection'] : '';

	$section_class = trim( 'ff-pattern-products ff-pattern-products--woo ' . $extra_class );
	$prev_label    = esc_attr__( 'Zurück', 'fairflock' );
	$next_label    = esc_attr__( 'Weiter', 'fairflock' );
	$chev_prev     = fairflock_chevron_svg( array( 'dir' => 'left', 'size' => 16 ) );
	$chev_next     = fairflock_chevron_svg( array( 'dir' => 'right', 'size' => 16 ) );
	$name_attr     = esc_attr( $name );
	$heading_html  = esc_html( $heading );
	$lead_html     = esc_html( $lead );
	$more_url_attr = esc_url( $more_url );
	$more_label_esc = esc_html( $more_label );

	$query_for_json = array(
		'perPage'                  => 8,
		'pages'                    => 0,
		'offset'                   => 0,
		'postType'                 => 'product',
		'order'                    => 'desc',
		'orderBy'                  => 'date',
		'search'                   => '',
		'exclude'                  => array(),
		'inherit'                  => false,
		'taxQuery'                 => $tax_query ? $tax_query : new stdClass(),
		'isProductCollectionBlock' => true,
		'woocommerceStockStatus'   => array( 'instock', 'onbackorder' ),
	);

	$collection_attrs = array(
		'queryId'              => $query_id,
		'query'                => $query_for_json,
		'displayLayout'        => array(
			'type'          => 'flex',
			'columns'       => 4,
			'shrinkColumns' => true,
		),
		'queryContextIncludes' => array( 'collection' ),
		'className'            => 'ff-shop__collection ff-prod-slider__track',
	);

	if ( $collection !== '' ) {
		$collection_attrs['collection'] = $collection;
	}

	$collection_json = wp_json_encode( $collection_attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	if ( ! is_string( $collection_json ) ) {
		$collection_json = '{}';
	}

	return <<<HTML
<!-- wp:group {"metadata":{"name":"{$name_attr}"},"align":"full","className":"{$section_class}","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70","left":"0","right":"0"},"margin":{"top":"0","bottom":"0"},"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
<div class="wp-block-group alignfull {$section_class}" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--70);padding-right:0;padding-bottom:var(--wp--preset--spacing--70);padding-left:0">
	<!-- wp:group {"className":"ff-pattern-products__shell","style":{"spacing":{"padding":{"left":"0","right":"0"},"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
	<div class="wp-block-group ff-pattern-products__shell">
		<!-- wp:group {"className":"ff-pattern-section-head ff-pattern-products__head","layout":{"type":"constrained","contentSize":"34rem"}} -->
		<div class="wp-block-group ff-pattern-section-head ff-pattern-products__head">
			<!-- wp:heading -->
			<h2 class="wp-block-heading">{$heading_html}</h2>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"textColor":"muted"} -->
			<p class="has-muted-color has-text-color">{$lead_html}</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"ff-prod-slider","layout":{"type":"default"}} -->
		<div class="wp-block-group ff-prod-slider">
			<!-- wp:woocommerce/product-collection {$collection_json} -->
			<div class="wp-block-woocommerce-product-collection ff-shop__collection ff-prod-slider__track">
				<!-- wp:woocommerce/product-template -->
					<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"thumbnail","isDescendentOfQueryLoop":true,"className":"ff-prod-card__media"} /-->
					<!-- wp:group {"className":"ff-prod-card__body","style":{"spacing":{"blockGap":"6px","padding":{"top":"var:preset|spacing|20","bottom":"var:preset|spacing|20","left":"var:preset|spacing|20","right":"var:preset|spacing|20"}}},"layout":{"type":"default"}} -->
					<div class="wp-block-group ff-prod-card__body" style="padding-top:var(--wp--preset--spacing--20);padding-right:var(--wp--preset--spacing--20);padding-bottom:var(--wp--preset--spacing--20);padding-left:var(--wp--preset--spacing--20)">
						<!-- wp:post-title {"textAlign":"left","level":3,"isLink":true,"fontSize":"medium","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
						<!-- wp:woocommerce/product-price {"textAlign":"left","isDescendentOfQueryLoop":true,"fontSize":"medium","className":"ff-prod-card__price"} /-->
					</div>
					<!-- /wp:group -->
				<!-- /wp:woocommerce/product-template -->
			</div>
			<!-- /wp:woocommerce/product-collection -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"ff-prod-slider__actions","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
		<div class="wp-block-group ff-prod-slider__actions">
			<!-- wp:paragraph {"className":"ff-pattern-link-more","style":{"typography":{"fontStyle":"normal","fontWeight":"700"}}} -->
			<p class="ff-pattern-link-more" style="font-style:normal;font-weight:700"><a href="{$more_url_attr}">{$more_label_esc}</a></p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons {"metadata":{"name":"Slider-Pfeile"},"className":"ff-prod-slider__nav","style":{"spacing":{"blockGap":"8px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
			<div class="wp-block-buttons ff-prod-slider__nav">
				<!-- wp:button {"metadata":{"name":"Zurück"},"className":"ff-prod-slider__btn ff-card-slider__btn ff-card-slider__btn--prev is-style-outline"} -->
				<div class="wp-block-button ff-prod-slider__btn ff-card-slider__btn ff-card-slider__btn--prev is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-prod-prev" aria-label="{$prev_label}">{$chev_prev}</a></div>
				<!-- /wp:button -->

				<!-- wp:button {"metadata":{"name":"Weiter"},"className":"ff-prod-slider__btn ff-card-slider__btn ff-card-slider__btn--next is-style-outline"} -->
				<div class="wp-block-button ff-prod-slider__btn ff-card-slider__btn ff-card-slider__btn--next is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-prod-next" aria-label="{$next_label}">{$chev_next}</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
HTML;
}

/**
 * Markup for the Woo product-collection pattern.
 *
 * Homepage teaser mirrors the styleguide products section: section head,
 * prev/next controls, horizontal product track, shop link.
 *
 * @since 0.7.0
 * @since 0.9.4 Styleguide slider layout + shop CTA.
 * @since 0.9.56 Shared slider markup helper.
 *
 * @return string
 */
function fairflock_get_product_collection_pattern_content() {
	return fairflock_get_product_slider_pattern_markup(
		array(
			'name'       => __( 'Produkt-Collection', 'fairflock' ),
			'heading'    => __( 'Hier stehen deine Produkte', 'fairflock' ),
			'lead'       => __( 'Aktuelle Stücke aus dem Shop — bereit zum Entdecken.', 'fairflock' ),
			'more_url'   => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ),
			'more_label' => __( 'Alle Artikel →', 'fairflock' ),
			'query_id'   => 21,
			'tax_query'  => array(),
		)
	);
}

/**
 * Markup for the “Kollektionen Slider” pattern (one product category).
 *
 * @since 0.9.56
 *
 * @return string
 */
function fairflock_get_collections_slider_pattern_content() {
	$term     = fairflock_get_default_collection_term();
	$tax_query = array();
	$more_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$heading   = __( 'Kollektion', 'fairflock' );
	$lead      = __( 'Produkte aus einer Kollektion — Kategorie im Editor unter Filter wählen.', 'fairflock' );
	$more_label = __( 'Zur Kollektion', 'fairflock' );

	if ( $term instanceof WP_Term ) {
		$tax_query[ 'product_cat' ] = array( (int) $term->term_id );
		$link                       = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$more_url = $link;
		}
		$heading = sprintf(
			/* translators: %s: product category name */
			__( 'Kollektion: %s', 'fairflock' ),
			$term->name
		);
		$lead = __( 'Nur Produkte aus dieser Kollektion — im Editor die Kategorie unter „Filter“ ändern.', 'fairflock' );
	}

	return fairflock_get_product_slider_pattern_markup(
		array(
			'name'        => __( 'Kollektionen Slider', 'fairflock' ),
			'extra_class' => 'ff-pattern-products--collection',
			'heading'     => $heading,
			'lead'        => $lead,
			'more_url'    => $more_url,
			'more_label'  => $more_label,
			'query_id'    => 42,
			'tax_query'   => $tax_query,
			'collection'  => 'woocommerce/product-collection/by-category',
		)
	);
}

/**
 * Finds the Bestseller product category (slug or name).
 *
 * @since 0.9.252
 *
 * @return WP_Term|null
 */
function fairflock_get_bestsellers_term() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return null;
	}

	$slugs = array( 'bestseller', 'bestsellers', 'best-seller', 'best-sellers' );
	foreach ( $slugs as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term instanceof WP_Term ) {
			return $term;
		}
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'number'     => 50,
		)
	);

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return null;
	}

	foreach ( $terms as $term ) {
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		$name = function_exists( 'mb_strtolower' ) ? mb_strtolower( $term->name ) : strtolower( $term->name );
		if ( $name === 'bestseller' || $name === 'bestsellers' ) {
			return $term;
		}
	}

	return null;
}

/**
 * Markup for the Bestseller product slider (Kollektionen-Seite).
 *
 * @since 0.9.252
 *
 * @return string
 */
function fairflock_get_bestsellers_slider_pattern_content() {
	$term      = fairflock_get_bestsellers_term();
	$tax_query = array();
	$more_url  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$heading   = __( 'Bestseller', 'fairflock' );
	$lead      = __( 'Die beliebtesten Stücke — Kategorie „Bestseller“ im Shop anlegen bzw. zuweisen.', 'fairflock' );
	$more_label = __( 'Alle Bestseller →', 'fairflock' );

	if ( $term instanceof WP_Term ) {
		$tax_query['product_cat'] = array( (int) $term->term_id );
		$link                     = get_term_link( $term );
		if ( ! is_wp_error( $link ) ) {
			$more_url = $link;
		}
		$heading = $term->name;
		$lead    = __( 'Aktuelle Highlights aus der Bestseller-Kategorie.', 'fairflock' );
	}

	return fairflock_get_product_slider_pattern_markup(
		array(
			'name'        => __( 'Bestseller', 'fairflock' ),
			'extra_class' => 'ff-pattern-products--bestsellers',
			'heading'     => $heading,
			'lead'        => $lead,
			'more_url'    => $more_url,
			'more_label'  => $more_label,
			'query_id'    => 52,
			'tax_query'   => $tax_query,
			'collection'  => 'woocommerce/product-collection/by-category',
		)
	);
}

/**
 * Keep the shop catalog live + German shop page title for Alle Produkte.
 *
 * WooCommerce defaults to Coming Soon (store-only), which replaces shop and
 * category templates with a placeholder. That must stay off for FairFlock shops
 * even if Coming Soon is re-enabled later in WooCommerce settings.
 *
 * @since 0.9.72
 *
 * @return void
 */
function fairflock_maybe_setup_shop_catalog() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	/* Always enforce — not one-shot. Coming Soon can be toggled back on in WC. */
	if ( get_option( 'woocommerce_coming_soon' ) === 'yes' ) {
		update_option( 'woocommerce_coming_soon', 'no' );
	}

	if ( get_option( 'fairflock_shop_catalog_ready' ) === '1' ) {
		return;
	}

	$shop_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
	if ( $shop_id > 0 ) {
		$shop = get_post( $shop_id );
		if ( $shop instanceof WP_Post ) {
			$title = trim( (string) $shop->post_title );
			if ( $title === '' || strcasecmp( $title, 'Shop' ) === 0 ) {
				wp_update_post(
					array(
						'ID'         => $shop_id,
						'post_title' => __( 'Alle Produkte', 'fairflock' ),
					)
				);
			}
		}
	}

	update_option( 'fairflock_shop_catalog_ready', '1' );
}
add_action( 'init', 'fairflock_maybe_setup_shop_catalog', 30 );

/**
 * Price filter block markup for the shop sidebar.
 *
 * @since 0.9.102
 *
 * @return string
 */
function fairflock_get_shop_price_filter_markup() {
	return '				<!-- wp:woocommerce/product-filter-price {"className":"ff-shop__filter-group"} -->
				<div class="wp-block-woocommerce-product-filter-price ff-shop__filter-group">
					<!-- wp:heading {"level":3,"style":{"spacing":{"margin":{"top":"0","bottom":"0.625rem"}}}} -->
					<h3 class="wp-block-heading" style="margin-top:0;margin-bottom:0.625rem">Preis</h3>
					<!-- /wp:heading -->

					<!-- wp:woocommerce/product-filter-price-slider {"lock":{"remove":true}} -->
					<div class="wp-block-woocommerce-product-filter-price-slider wc-block-product-filter-price-slider"></div>
					<!-- /wp:woocommerce/product-filter-price-slider -->
				</div>
				<!-- /wp:woocommerce/product-filter-price -->
';
}

/**
 * One-time: restore the price slider in customized shop templates.
 *
 * @since 0.9.102
 *
 * @return void
 */
function fairflock_maybe_restore_shop_price_filter() {
	if ( get_option( 'fairflock_shop_price_filter' ) === '1' ) {
		return;
	}

	if ( get_stylesheet() !== 'fairflock' ) {
		return;
	}

	$block = fairflock_get_shop_price_filter_markup();
	$templates = get_posts(
		array(
			'post_type'      => 'wp_template',
			'post_status'    => array( 'publish', 'draft', 'auto-draft' ),
			'posts_per_page' => 40,
			'no_found_rows'  => true,
		)
	);

	foreach ( $templates as $template ) {
		if ( ! $template instanceof WP_Post || ! is_string( $template->post_content ) ) {
			continue;
		}

		if ( ! str_contains( $template->post_content, 'ff-shop__filters' ) ) {
			continue;
		}

		if ( str_contains( $template->post_content, 'product-filter-price' ) ) {
			continue;
		}

		$updated = preg_replace(
			'/(<!--\s*wp:woocommerce\/product-filter-status)/',
			$block . "\n\t\t\t\t$1",
			$template->post_content,
			1
		);

		if ( ! is_string( $updated ) || $updated === $template->post_content ) {
			$updated = preg_replace(
				'/(<!--\s*\/wp:woocommerce\/product-filter-taxonomy\s*-->)/',
				"$1\n\n" . $block,
				$template->post_content,
				1
			);
		}

		if ( ! is_string( $updated ) || $updated === $template->post_content ) {
			continue;
		}

		wp_update_post(
			array(
				'ID'           => (int) $template->ID,
				'post_content' => $updated,
			),
			true
		);
	}

	update_option( 'fairflock_shop_price_filter', '1' );
}
add_action( 'init', 'fairflock_maybe_restore_shop_price_filter', 36 );

/**
 * Suppress the top “added to cart” banner — feedback is on the button + drawer.
 *
 * @since 0.9.228
 *
 * @param string $message Notice HTML.
 * @return string
 */
function fairflock_suppress_add_to_cart_banner( $message ) {
	return '';
}
add_filter( 'wc_add_to_cart_message_html', 'fairflock_suppress_add_to_cart_banner' );
add_filter( 'woocommerce_add_to_cart_message_html', 'fairflock_suppress_add_to_cart_banner' );

/**
 * Remember a successful add so the next page load can open the cart drawer.
 *
 * Skips AJAX/REST (drawer opens immediately via JS in those flows).
 *
 * @since 0.9.228
 *
 * @return void
 */
function fairflock_flag_just_added_to_cart() {
	if ( wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	WC()->session->set( 'ff_atc_feedback', 1 );
}
add_action( 'woocommerce_add_to_cart', 'fairflock_flag_just_added_to_cart', 20 );

/**
 * Expose just-added flag to the cart drawer script.
 *
 * @since 0.9.228
 *
 * @return void
 */
function fairflock_expose_just_added_flag() {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	if ( ! WC()->session->get( 'ff_atc_feedback' ) ) {
		return;
	}
	WC()->session->set( 'ff_atc_feedback', null );

	if ( wp_script_is( 'fairflock-cart-drawer', 'enqueued' ) ) {
		wp_add_inline_script( 'fairflock-cart-drawer', 'window.fairflockJustAddedToCart=true;', 'before' );
	}
}
add_action( 'wp_enqueue_scripts', 'fairflock_expose_just_added_flag', 25 );

/**
 * Products per row chosen in the shop toolbar (1–5; mobile uses 1–2).
 *
 * @since 0.9.269
 * @since 0.9.605 Mobile allows 1–2 columns.
 *
 * @return int
 */
function fairflock_shop_columns_count() {
	$n = 2;
	if ( isset( $_COOKIE['ff_shop_cols'] ) ) {
		$raw = absint( wp_unslash( $_COOKIE['ff_shop_cols'] ) );
		if ( $raw >= 1 && $raw <= 4 ) {
			$n = $raw;
		}
	}
	return $n;
}

/**
 * Applies the saved column count before the grid paints.
 *
 * @since 0.9.269
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fairflock_shop_columns_body_class( $classes ) {
	if ( ! function_exists( 'is_woocommerce' ) ) {
		return $classes;
	}

	$listing = ( function_exists( 'is_shop' ) && is_shop() )
		|| ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() )
		|| ( function_exists( 'is_search' ) && is_search() );

	if ( ! $listing ) {
		return $classes;
	}

	$classes[] = 'is-cols-' . fairflock_shop_columns_count();
	return $classes;
}
add_filter( 'body_class', 'fairflock_shop_columns_body_class' );

/**
 * Column picker immediately left of the catalog sort control.
 *
 * @since 0.9.269
 *
 * @param string $content Rendered block.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_shop_columns_control( $content, $block ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $content;
	}
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/catalog-sorting' ) {
		return $content;
	}

	$current = fairflock_shop_columns_count();
	$options = '';
	foreach ( array( 1, 2, 3, 4 ) as $cols ) {
		$options .= sprintf(
			'<button type="button" class="ff-shop-cols__option" role="menuitemradio" data-cols="%1$d" aria-checked="%2$s" aria-label="%3$s">%1$d</button>',
			$cols,
			$cols === $current ? 'true' : 'false',
			/* translators: %d: number of product columns */
			esc_attr( sprintf( _n( '%d Spalte', '%d Spalten', $cols, 'fairflock' ), $cols ) )
		);
	}

	$control  = '<div class="ff-shop-cols">';
	$control .= '<span class="ff-shop__control-label">' . esc_html__( 'Spalten', 'fairflock' ) . '</span>';
	$control .= '<button type="button" class="ff-shop-cols__btn" aria-expanded="false" aria-controls="ff-shop-cols-menu" aria-label="' . esc_attr__( 'Spalten', 'fairflock' ) . '">';
	$control .= '<span class="ff-shop-cols__label ff-shop-cols__label--name">' . esc_html__( 'Spalten', 'fairflock' ) . '</span>';
	$control .= '<span class="ff-shop-cols__label ff-shop-cols__label--value">' . esc_html( (string) $current ) . '</span>';
	$control .= '<span class="ff-shop-cols__chevron" aria-hidden="true"></span>';
	$control .= '</button>';
	$control .= '<div class="ff-shop-cols__menu" id="ff-shop-cols-menu" role="region" aria-label="' . esc_attr__( 'Spalten', 'fairflock' ) . '" hidden>';
	$control .= $options;
	$control .= '</div></div>';

	/* Kurze Sortier-Labels — lange Woo-Texte passen nicht in die Mobile-Toolbar. */
	$short_labels = array(
		'Nach Beliebtheit sortieren'           => __( 'Beliebtheit', 'fairflock' ),
		'Nach Durchschnittsbewertung sortieren' => __( 'Bewertung', 'fairflock' ),
		'Nach Aktualität sortieren'            => __( 'Neueste', 'fairflock' ),
		'Nach Preis sortieren: aufsteigend'    => __( 'Preis ↑', 'fairflock' ),
		'Nach Preis sortieren: absteigend'     => __( 'Preis ↓', 'fairflock' ),
	);
	$sorting = strtr( $content, $short_labels );

	$sort  = '<div class="ff-shop__sort">';
	$sort .= '<span class="ff-shop__control-label">' . esc_html__( 'Sortierung', 'fairflock' ) . '</span>';
	$sort .= $sorting;
	$sort .= '</div>';

	if ( ! has_action( 'wp_footer', 'fairflock_shop_columns_script' ) ) {
		add_action( 'wp_footer', 'fairflock_shop_columns_script' );
	}

	return '<div class="ff-shop__view">' . $control . $sort . '</div>';
}
add_filter( 'render_block', 'fairflock_shop_columns_control', 10, 2 );

/**
 * Keeps the column choice for the next visit.
 *
 * @since 0.9.269
 *
 * @return void
 */
function fairflock_shop_columns_script() {
	?>
	<script>
	(function () {
		var mobileMq = window.matchMedia("(max-width: 900px)");

		/* Move toolbar into filter sidebar (covers customized templates). */
		document.querySelectorAll(".ff-shop__layout").forEach(function (layout) {
			var filters = layout.querySelector(".ff-shop__filters");
			var toolbar = layout.querySelector(".ff-shop__toolbar");
			if (!filters || !toolbar || filters.contains(toolbar)) return;
			filters.insertBefore(toolbar, filters.firstChild);
		});

		/*
		 * Toolbar (Ansicht/Sortierung) immer im Overlay-/Filter-Content.
		 * Mobil: Ergebnisanzahl vor dem „Filter“-Trigger lassen; Desktop: zurück in Toolbar.
		 */
		function placeShopToolbar() {
			document.querySelectorAll(".ff-shop__filters").forEach(function (filters) {
				var toolbar = filters.querySelector(".ff-shop__toolbar");
				if (!toolbar) return;
				toolbar.classList.remove("ff-shop__toolbar--mobile-top");

				var openBtn = filters.querySelector(
					":scope > .wc-block-product-filters__open-overlay, .wc-block-product-filters__open-overlay"
				);
				var overlayContent = filters.querySelector(".wc-block-product-filters__overlay-content");
				var count =
					filters.querySelector(
						".ff-shop__results--mobile-out, .ff-shop__toolbar .woocommerce-result-count, .ff-shop__toolbar .wp-block-woocommerce-product-results-count, .ff-shop__toolbar .wc-block-product-results-count"
					) ||
					toolbar.querySelector(
						".woocommerce-result-count, .wp-block-woocommerce-product-results-count, .wc-block-product-results-count"
					);

				if (mobileMq.matches && count && openBtn && openBtn.parentElement) {
					if (count.parentElement !== openBtn.parentElement || count.nextElementSibling !== openBtn) {
						openBtn.parentElement.insertBefore(count, openBtn);
					}
					count.classList.add("ff-shop__results--mobile-out");
				} else if (count && !toolbar.contains(count)) {
					count.classList.remove("ff-shop__results--mobile-out");
					toolbar.insertBefore(count, toolbar.firstChild);
				}

				var host = overlayContent || filters;
				if (toolbar.parentElement !== host) {
					host.insertBefore(toolbar, host.firstChild);
				}
			});
		}

		function labelFilterTrigger() {
			var label = <?php echo wp_json_encode( __( 'Filter', 'fairflock' ) ); ?>;
			document.querySelectorAll(".ff-shop .wc-block-product-filters__open-overlay").forEach(function (btn) {
				btn.setAttribute("aria-label", label);
				var textEl = null;
				btn.querySelectorAll("span").forEach(function (span) {
					if (span.closest("svg")) return;
					if (span.children.length && span.querySelector("svg")) return;
					textEl = span;
				});
				if (textEl) {
					textEl.textContent = label;
					return;
				}
				Array.prototype.forEach.call(btn.childNodes, function (node) {
					if (node.nodeType === 3 && node.textContent.trim()) {
						node.textContent = " " + label + " ";
					}
				});
			});
		}

		placeShopToolbar();
		labelFilterTrigger();
		window.setTimeout(placeShopToolbar, 50);
		window.setTimeout(labelFilterTrigger, 50);
		window.setTimeout(placeShopToolbar, 250);
		window.setTimeout(labelFilterTrigger, 250);
		if (typeof mobileMq.addEventListener === "function") {
			mobileMq.addEventListener("change", placeShopToolbar);
		} else if (typeof mobileMq.addListener === "function") {
			mobileMq.addListener(placeShopToolbar);
		}

		/*
		 * Mobile filter drawer: keep WC close (X) in the header; label the
		 * footer apply control as a text link. No MutationObserver / portal.
		 */
		function enhanceFilterDrawer() {
			document.querySelectorAll(".wc-block-product-filters").forEach(function (root) {
				var apply = root.querySelector(".wc-block-product-filters__apply");
				if (!apply) return;
				var label = apply.querySelector("span") || apply;
				var text = <?php echo wp_json_encode( __( 'Filter anwenden', 'fairflock' ) ); ?>;
				if (label.textContent !== text) {
					label.textContent = text;
				}
				/* Legacy footer “Schließen” from older theme builds. */
				root.querySelectorAll(".ff-shop-filter-close").forEach(function (el) {
					el.remove();
				});
			});
			placeShopToolbar();
			labelFilterTrigger();
		}

		enhanceFilterDrawer();
		document.addEventListener(
			"click",
			function (e) {
				var t = e.target;
				if (!t || !t.closest) return;
				if (!t.closest(".wc-block-product-filters__open-overlay")) return;
				window.setTimeout(enhanceFilterDrawer, 0);
				window.setTimeout(enhanceFilterDrawer, 120);
			},
			true
		);

		var roots = document.querySelectorAll(".ff-shop-cols");
		if (!roots.length) return;
		var classes = ["is-cols-1", "is-cols-2", "is-cols-3", "is-cols-4", "is-cols-5"];

		function clampCols(n) {
			n = parseInt(n, 10) || 0;
			if (mobileMq.matches) {
				if (n < 1 || n > 2) return 2;
				return n;
			}
			if (n < 1 || n > 4) return 4;
			return n;
		}

		function apply(n) {
			n = clampCols(n);
			var i;
			for (i = 0; i < classes.length; i++) {
				document.body.classList.remove(classes[i]);
			}
			document.body.classList.add("is-cols-" + n);
			document.cookie = "ff_shop_cols=" + n + ";path=/;max-age=31536000;SameSite=Lax";
			roots.forEach(function (root) {
				var valueLabel = root.querySelector(".ff-shop-cols__label--value");
				root.querySelectorAll(".ff-shop-cols__option").forEach(function (option) {
					var on = option.getAttribute("data-cols") === String(n);
					option.setAttribute("aria-checked", on ? "true" : "false");
					if (on && valueLabel) {
						valueLabel.textContent = String(n);
					}
				});
			});
		}

		function closeAll(except) {
			roots.forEach(function (root) {
				if (root === except) return;
				var btn = root.querySelector(".ff-shop-cols__btn");
				var menu = root.querySelector(".ff-shop-cols__menu");
				if (!btn || !menu) return;
				btn.setAttribute("aria-expanded", "false");
				menu.hidden = true;
			});
		}

		roots.forEach(function (root) {
			var btn = root.querySelector(".ff-shop-cols__btn");
			var menu = root.querySelector(".ff-shop-cols__menu");
			if (!btn || !menu) return;

			btn.addEventListener("click", function () {
				var open = btn.getAttribute("aria-expanded") === "true";
				closeAll(root);
				btn.setAttribute("aria-expanded", open ? "false" : "true");
				menu.hidden = open;
				if (!open) {
					var current = menu.querySelector('[aria-checked="true"]') || menu.querySelector(".ff-shop-cols__option");
					if (current) current.focus();
				}
			});

			menu.addEventListener("click", function (event) {
				var option = event.target.closest(".ff-shop-cols__option");
				if (!option) return;
				apply(option.getAttribute("data-cols"));
				/* Keep accordion open — like category filter sections. */
				btn.focus();
			});
		});

		document.addEventListener("keydown", function (event) {
			if (event.key === "Escape") closeAll();
		});

		var saved = document.cookie.match(/(?:^|; )ff_shop_cols=([1-4])/);
		apply(saved ? saved[1] : (mobileMq.matches ? "2" : "4"));

		if (typeof mobileMq.addEventListener === "function") {
			mobileMq.addEventListener("change", function () {
				var again = document.cookie.match(/(?:^|; )ff_shop_cols=([1-4])/);
				apply(again ? again[1] : (mobileMq.matches ? "2" : "4"));
			});
		}
	})();
	</script>
	<?php
}

/**
 * Shop filter blocks that become accordion sections.
 *
 * @since 0.9.338
 *
 * @return array<int, string>
 */
function fairflock_shop_filter_accordion_blocks() {
	return array(
		'woocommerce/product-filter-taxonomy',
		'woocommerce/product-filter-price',
		'woocommerce/product-filter-status',
		'woocommerce/product-filter-attribute',
		'woocommerce/product-filter-rating',
	);
}

/**
 * Collapse each shop filter group into a closed <details> accordion.
 *
 * Works for customized Site Editor templates via render_block.
 *
 * @since 0.9.338
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_shop_filter_accordion( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( ! in_array( $name, fairflock_shop_filter_accordion_blocks(), true ) ) {
		return $content;
	}
	if ( ! is_string( $content ) || '' === $content || str_contains( $content, 'ff-shop__filter-acc' ) ) {
		return $content;
	}
	if ( ! preg_match( '/<h[2-4][^>]*>(.*?)<\/h[2-4]>/is', $content, $match, PREG_OFFSET_CAPTURE ) ) {
		return $content;
	}

	$title_html = $match[0][0];
	$title_pos  = (int) $match[0][1];
	$title_len  = strlen( $title_html );
	$plain      = trim( wp_strip_all_tags( $match[1][0] ) );
	if ( '' === $plain ) {
		return $content;
	}

	$before = substr( $content, 0, $title_pos );
	$after  = substr( $content, $title_pos + $title_len );

	// Move the last closing tag of the outer wrapper after the accordion body.
	$close_pos = strrpos( $after, '</div>' );
	if ( false === $close_pos ) {
		return $content;
	}
	$body  = substr( $after, 0, $close_pos );
	$close = substr( $after, $close_pos );

	$summary = '<summary class="ff-shop__filter-acc__summary">'
		. '<span class="ff-shop__filter-acc__title">' . esc_html( $plain ) . '</span>'
		. '<span class="ff-shop__filter-acc__icon" aria-hidden="true"></span>'
		. '</summary>';

	$acc = '<details class="ff-shop__filter-acc">'
		. $summary
		. '<div class="ff-shop__filter-acc__body">' . $body . '</div>'
		. '</details>';

	// Ensure outer class keeps filter-group for existing CSS.
	if ( false === strpos( $before, 'ff-shop__filter-group' ) && preg_match( '/class="([^"]*)"/', $before, $cls ) ) {
		$before = preg_replace(
			'/class="([^"]*)"/',
			'class="' . trim( $cls[1] . ' ff-shop__filter-group' ) . '"',
			$before,
			1
		);
	}

	return $before . $acc . $close;
}
add_filter( 'render_block', 'fairflock_shop_filter_accordion', 16, 2 );

/**
 * Markup for the hierarchical category checkbox filter.
 *
 * @since 0.9.595
 *
 * @return string
 */
function fairflock_get_shop_category_tree_filter_markup() {
	return '				<!-- wp:woocommerce/product-filter-taxonomy {"taxonomy":"product_cat","displayStyle":"woocommerce/product-filter-checkbox-list","sortOrder":"menu_order-asc","showCounts":false,"className":"ff-shop__filter-group ff-shop__filter-cats"} -->
				<div class="wp-block-woocommerce-product-filter-taxonomy ff-shop__filter-group ff-shop__filter-cats">
					<!-- wp:heading {"level":3,"style":{"spacing":{"margin":{"top":"0","bottom":"0.625rem"}}}} -->
					<h3 class="wp-block-heading" style="margin-top:0;margin-bottom:0.625rem">Kategorie</h3>
					<!-- /wp:heading -->

					<!-- wp:woocommerce/product-filter-checkbox-list {"lock":{"remove":true}} -->
					<div class="wp-block-woocommerce-product-filter-checkbox-list wc-block-product-filter-checkbox-list"></div>
					<!-- /wp:woocommerce/product-filter-checkbox-list -->
				</div>
				<!-- /wp:woocommerce/product-filter-taxonomy -->
';
}

/**
 * One-time: switch customized shop templates from category chips to checkbox tree.
 *
 * @since 0.9.595
 *
 * @return void
 */
function fairflock_maybe_migrate_shop_category_tree_filter() {
	if ( get_option( 'fairflock_shop_category_tree' ) === '1' ) {
		return;
	}

	if ( get_stylesheet() !== 'fairflock' ) {
		return;
	}

	$templates = get_posts(
		array(
			'post_type'      => 'wp_template',
			'post_status'    => array( 'publish', 'draft', 'auto-draft' ),
			'posts_per_page' => 40,
			'no_found_rows'  => true,
		)
	);

	$replacement = fairflock_get_shop_category_tree_filter_markup();

	foreach ( $templates as $template ) {
		if ( ! $template instanceof WP_Post || ! is_string( $template->post_content ) ) {
			continue;
		}

		if ( ! str_contains( $template->post_content, 'ff-shop__filters' ) ) {
			continue;
		}

		if ( str_contains( $template->post_content, 'ff-shop__filter-cats' ) ) {
			continue;
		}

		if ( ! str_contains( $template->post_content, 'product-filter-taxonomy' ) ) {
			continue;
		}

		$updated = preg_replace(
			'/<!--\s*wp:woocommerce\/product-filter-taxonomy\b[^>]*"taxonomy"\s*:\s*"product_cat"[^>]*>.*?<!--\s*\/wp:woocommerce\/product-filter-taxonomy\s*-->/s',
			$replacement,
			$template->post_content,
			1
		);

		if ( ! is_string( $updated ) || $updated === $template->post_content ) {
			continue;
		}

		wp_update_post(
			array(
				'ID'           => (int) $template->ID,
				'post_content' => $updated,
			),
			true
		);
	}

	update_option( 'fairflock_shop_category_tree', '1' );
}
add_action( 'init', 'fairflock_maybe_migrate_shop_category_tree_filter', 37 );

/**
 * Current product category term id on category archives (0 otherwise).
 *
 * @since 0.9.662
 *
 * @return int
 */
function fairflock_shop_current_product_cat_id() {
	if ( ! ( function_exists( 'is_product_category' ) && is_product_category() ) ) {
		return 0;
	}
	$current = get_queried_object();
	if ( ! ( $current instanceof WP_Term ) || $current->taxonomy !== 'product_cat' ) {
		return 0;
	}
	return (int) $current->term_id;
}

/**
 * Flat hierarchical category nav items for the shop filter (links, not checkboxes).
 *
 * Always lists the full taxonomy — independent of the current shop/category query.
 *
 * @since 0.9.662
 *
 * @param array<int, array<int, WP_Term>> $by_parent Children keyed by parent term id.
 * @param int                            $parent_id Parent to render.
 * @param int                            $depth     Nesting depth.
 * @param int                            $current_id Active category term id.
 * @param array<int, int>                $ancestors Ancestor term ids of the current category.
 * @return string
 */
function fairflock_shop_category_nav_items_html( array $by_parent, $parent_id, $depth, $current_id, array $ancestors ) {
	$parent_id = (int) $parent_id;
	if ( empty( $by_parent[ $parent_id ] ) ) {
		return '';
	}

	$html          = '';
	$toggle_label  = esc_attr__( 'Unterkategorien', 'fairflock' );
	$toggle_icon   = '<span class="ff-shop__cat-tree-toggle-icon" aria-hidden="true"></span>';

	foreach ( $by_parent[ $parent_id ] as $term ) {
		if ( ! ( $term instanceof WP_Term ) ) {
			continue;
		}

		$term_id      = (int) $term->term_id;
		$has_children = ! empty( $by_parent[ $term_id ] );
		$url          = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}

		$classes = array( 'ff-shop__cat-tree-item', 'ff-shop__cat-nav-item' );
		if ( $depth > 0 ) {
			$classes[] = 'has-depth-' . min( (int) $depth, 8 );
			/* Standard: Unterkategorien eingeklappt */
			$classes[] = 'is-ff-cat-collapsed';
		}
		if ( $has_children ) {
			$classes[] = 'has-ff-cat-children';
			$classes[] = 'is-ff-cat-branch-closed';
		}
		if ( $term_id === (int) $current_id ) {
			$classes[] = 'is-current';
		}
		if ( in_array( $term_id, $ancestors, true ) ) {
			$classes[] = 'is-ancestor';
		}

		$html .= '<li class="' . esc_attr( implode( ' ', $classes ) ) . '"'
			. ' data-ff-term-id="' . esc_attr( (string) $term_id ) . '"'
			. ' data-ff-depth="' . esc_attr( (string) (int) $depth ) . '"';
		if ( $parent_id > 0 ) {
			$html .= ' data-ff-parent="' . esc_attr( (string) $parent_id ) . '"';
		}
		if ( $depth > 0 ) {
			$html .= ' aria-hidden="true"';
		}
		$html .= '>';

		if ( $has_children ) {
			$html .= '<button type="button" class="ff-shop__cat-tree-toggle" aria-expanded="false" aria-label="'
				. $toggle_label . '">' . $toggle_icon . '</button>';
		}

		$html .= '<a class="ff-shop__cat-nav-link" href="' . esc_url( $url ) . '"';
		if ( $term_id === (int) $current_id ) {
			$html .= ' aria-current="page"';
		}
		$html .= '>' . esc_html( $term->name ) . '</a></li>';

		$html .= fairflock_shop_category_nav_items_html( $by_parent, $term_id, (int) $depth + 1, $current_id, $ancestors );
	}

	return $html;
}

/**
 * Full category navigation markup for the shop filter sidebar.
 *
 * @since 0.9.662
 *
 * @return string
 */
function fairflock_get_shop_category_nav_markup() {
	$terms = function_exists( 'fairflock_get_category_overview_terms' )
		? fairflock_get_category_overview_terms( array(), false )
		: array();

	if ( empty( $terms ) ) {
		return '';
	}

	$by_parent = array();
	foreach ( $terms as $term ) {
		if ( ! ( $term instanceof WP_Term ) ) {
			continue;
		}
		$parent = (int) $term->parent;
		if ( ! isset( $by_parent[ $parent ] ) ) {
			$by_parent[ $parent ] = array();
		}
		$by_parent[ $parent ][] = $term;
	}

	$current_id = fairflock_shop_current_product_cat_id();
	$ancestors  = array();
	if ( $current_id > 0 ) {
		$raw = get_ancestors( $current_id, 'product_cat' );
		if ( is_array( $raw ) ) {
			$ancestors = array_map( 'intval', $raw );
		}
	}

	$items = fairflock_shop_category_nav_items_html( $by_parent, 0, 0, $current_id, $ancestors );
	if ( '' === $items ) {
		return '';
	}

	$title = esc_html__( 'Kategorie', 'fairflock' );
	$label = esc_attr__( 'Kategorien', 'fairflock' );

	return '<div class="wp-block-woocommerce-product-filter-taxonomy ff-shop__filter-group ff-shop__filter-cats ff-shop__filter-cats--nav">'
		. '<h3 class="wp-block-heading" style="margin-top:0;margin-bottom:0.625rem">' . $title . '</h3>'
		. '<nav class="ff-shop__cat-tree ff-shop__cat-nav" data-ff-cat-tree="1" data-ff-cats-expanded="0" aria-label="' . $label . '">'
		. '<ul class="ff-shop__cat-nav-list">' . $items . '</ul>'
		. '</nav>'
		. '</div>';
}

/**
 * Replace the WC product_cat checkbox filter with a full category link tree.
 *
 * Always shows every category (not only those in the current result set) and
 * navigates to the category archive instead of multi-select filtering.
 *
 * @since 0.9.662
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_shop_category_nav_filter( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'woocommerce/product-filter-taxonomy' !== $name ) {
		return $content;
	}

	$attrs = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
	if ( ( $attrs['taxonomy'] ?? '' ) !== 'product_cat' ) {
		return $content;
	}

	$nav = fairflock_get_shop_category_nav_markup();
	return '' !== $nav ? $nav : $content;
}
add_filter( 'render_block', 'fairflock_shop_category_nav_filter', 14, 2 );

/**
 * Ensure product_cat taxonomy filters carry the category-tree class
 * (legacy path when the nav replacement did not run).
 *
 * @since 0.9.595
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_shop_category_tree_taxonomy_class( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'woocommerce/product-filter-taxonomy' !== $name ) {
		return $content;
	}
	$attrs = is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
	if ( ( $attrs['taxonomy'] ?? '' ) !== 'product_cat' ) {
		return $content;
	}
	if ( ! is_string( $content ) || '' === $content || str_contains( $content, 'ff-shop__filter-cats' ) ) {
		return $content;
	}

	$processor = new WP_HTML_Tag_Processor( $content );
	if ( $processor->next_tag() ) {
		$processor->add_class( 'ff-shop__filter-cats' );
		$processor->add_class( 'ff-shop__filter-group' );
		return $processor->get_updated_html();
	}

	return $content;
}
add_filter( 'render_block', 'fairflock_shop_category_tree_taxonomy_class', 15, 2 );

/**
 * Current catalog display mode for Woo shop/category archives.
 *
 * Mirrors WooCommerce customizer settings:
 * - products
 * - subcategories
 * - both
 *
 * @since 0.9.596
 *
 * @return string
 */
function fairflock_catalog_archive_display_mode() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return 'products';
	}

	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$mode = (string) get_option( 'woocommerce_category_archive_display', 'products' );
		return in_array( $mode, array( 'subcategories', 'both', 'products' ), true ) ? $mode : 'products';
	}

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$mode = (string) get_option( 'woocommerce_shop_page_display', 'products' );
		return in_array( $mode, array( 'subcategories', 'both', 'products' ), true ) ? $mode : 'products';
	}

	return 'products';
}

/**
 * Category terms for the current shop/category archive, based on Woo settings.
 *
 * Shop archive: top-level categories.
 * Category archive: direct children of the current category.
 *
 * @since 0.9.596
 *
 * @return array<int, WP_Term>
 */
function fairflock_get_catalog_archive_terms() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$mode = fairflock_catalog_archive_display_mode();
	if ( ! in_array( $mode, array( 'subcategories', 'both' ), true ) ) {
		return array();
	}

	$default = (int) get_option( 'default_product_cat', 0 );
	$exclude = $default > 0 ? array( $default ) : array();

	if ( function_exists( 'is_shop' ) && is_shop() ) {
		if ( function_exists( 'fairflock_get_category_overview_terms' ) ) {
			return fairflock_get_category_overview_terms( $exclude, true );
		}
		return array();
	}

	if ( ! ( function_exists( 'is_product_category' ) && is_product_category() ) ) {
		return array();
	}

	$current = get_queried_object();
	if ( ! ( $current instanceof WP_Term ) || $current->taxonomy !== 'product_cat' ) {
		return array();
	}

	$direct = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'orderby'    => 'menu_order',
			'order'      => 'ASC',
			'parent'     => (int) $current->term_id,
			'exclude'    => $exclude,
		)
	);

	if ( ! is_array( $direct ) ) {
		return array();
	}

	/*
	 * Direct children only. Gender-first (Bekleidung → Herren/Damen → Hoodies)
	 * and collection drills (Island Merch → Mützen/Handtücher/Trikots) need the
	 * immediate next level — not flattened grandchildren mixed in.
	 */
	$out = array();
	foreach ( $direct as $term ) {
		if ( ! ( $term instanceof WP_Term ) || $term->slug === 'uncategorized' ) {
			continue;
		}
		$out[] = $term;
	}

	if ( function_exists( 'fairflock_sort_category_terms' ) ) {
		$out = fairflock_sort_category_terms( $out );
	}

	return array_values( $out );
}

/**
 * Archive category cards markup for shop/category pages.
 *
 * @since 0.9.596
 *
 * @param array<int, WP_Term> $terms Terms to render.
 * @return string
 */
function fairflock_get_catalog_archive_cards_markup( array $terms ) {
	if ( empty( $terms ) || ! function_exists( 'fairflock_get_category_overview_card_markup' ) ) {
		return '';
	}

	$cards = '';
	foreach ( array_values( $terms ) as $index => $term ) {
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		$cards .= fairflock_get_category_overview_card_markup( $term, (int) $index, __( 'Zur Kategorie →', 'fairflock' ) ) . "\n";
	}

	if ( $cards === '' ) {
		return '';
	}

	$expand_more = esc_html__( 'Mehr anzeigen', 'fairflock' );
	$expand_less = esc_html__( 'Weniger anzeigen', 'fairflock' );

	return '<div class="ff-shop__archive-cats ff-pattern-collections ff-pattern-collections--archive">'
		. '<div class="wp-block-group ff-collections-grid">' . do_blocks( $cards ) . '</div>'
		. '<div class="wp-block-buttons ff-collections-expand">'
		. '<div class="wp-block-button ff-collections-expand__btn ff-collections-expand__btn--more is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-collections-more">' . $expand_more . '</a></div>'
		. '<div class="wp-block-button ff-collections-expand__btn ff-collections-expand__btn--less is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-collections-less">' . $expand_less . '</a></div>'
		. '</div>'
		. '</div>';
}

/**
 * Respect Woo catalog display settings on shop/category archives.
 *
 * The theme archive template contains a product collection block by default,
 * which would otherwise always show products even when Woo is set to show
 * categories or subcategories.
 *
 * @since 0.9.596
 *
 * @param string $content Rendered block HTML.
 * @param array  $block   Parsed block data.
 * @return string
 */
function fairflock_shop_archive_respect_catalog_display( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'woocommerce/product-collection' !== $name ) {
		return $content;
	}

	if ( is_admin() || wp_doing_ajax() || ! class_exists( 'WooCommerce' ) ) {
		return $content;
	}

	if ( ! ( ( function_exists( 'is_shop' ) && is_shop() ) || ( function_exists( 'is_product_category' ) && is_product_category() ) ) ) {
		return $content;
	}

	$mode       = fairflock_catalog_archive_display_mode();
	$terms      = fairflock_get_catalog_archive_terms();
	$cards_html = fairflock_get_catalog_archive_cards_markup( $terms );

	if ( $mode === 'subcategories' ) {
		return $cards_html !== '' ? $cards_html : $content;
	}

	if ( $mode === 'both' && $cards_html !== '' ) {
		return $cards_html . $content;
	}

	return $content;
}
add_filter( 'render_block', 'fairflock_shop_archive_respect_catalog_display', 18, 2 );

/**
 * Force modern German labels on shop pagination controls.
 *
 * @since 0.9.338
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_shop_pagination_labels( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'core/query-pagination-next' === $name ) {
		$label = __( 'Nächste Seite', 'fairflock' );
		if ( ! str_contains( $content, $label ) ) {
			$content = preg_replace(
				'/>([^<]*)<\/a>/',
				'>' . esc_html( $label ) . '</a>',
				$content,
				1
			);
		}
		return is_string( $content ) ? $content : '';
	}
	if ( 'core/query-pagination-previous' === $name ) {
		$label = __( 'Vorherige Seite', 'fairflock' );
		if ( ! str_contains( $content, $label ) ) {
			$content = preg_replace(
				'/>([^<]*)<\/a>/',
				'>' . esc_html( $label ) . '</a>',
				$content,
				1
			);
		}
		return is_string( $content ) ? $content : '';
	}
	return $content;
}
add_filter( 'render_block', 'fairflock_shop_pagination_labels', 16, 2 );

/**
 * Delivery sentence for a product card.
 *
 * @since 0.9.292
 *
 * @param WC_Product $product Product.
 * @return string Empty when the product names no delivery time.
 */
function fairflock_product_delivery_label( $product ) {
	if ( function_exists( 'fairflock_product_delivery_view' ) ) {
		$view = fairflock_product_delivery_view( $product );
		return is_array( $view ) ? $view['label'] : '';
	}

	return '';
}

/**
 * Truck icon plus the delivery sentence, for a product card.
 *
 * @since 0.9.292
 *
 * @param string $label Already translated label.
 * @return string
 */
function fairflock_product_delivery_markup( $label, $tooltip = '' ) {
	$icon = '<svg viewBox="0 0 24 24" width="18" height="16" aria-hidden="true"><path d="M2.5 7.5h11v7.5h-11z" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><path d="M13.5 10.5h4.2L21 14v1.5h-7.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/><circle cx="6.5" cy="17.2" r="1.5" fill="none" stroke="currentColor" stroke-width="1.75"/><circle cx="17" cy="17.2" r="1.5" fill="none" stroke="currentColor" stroke-width="1.75"/></svg>';
	$info = function_exists( 'fairflock_delivery_info_markup' ) ? fairflock_delivery_info_markup( $tooltip ) : '';

	return '<p class="ff-prod-card__delivery">' . $icon . '<span>' . esc_html( $label ) . '</span>' . $info . '</p>';
}

/**
 * Strip Woo / Germanized / German Market tax & shipping footnotes from card prices.
 *
 * @since 0.9.341
 *
 * @param string $html Price block HTML.
 * @return string
 */
function fairflock_strip_product_card_price_legal( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return '';
	}

	$patterns = array(
		'/<small[^>]*class="[^"]*woocommerce-price-suffix[^"]*"[^>]*>.*?<\/small>/is',
		'/<span[^>]*class="[^"]*woocommerce-price-suffix[^"]*"[^>]*>.*?<\/span>/is',
		'/<p[^>]*class="[^"]*wc-gzd-additional-info[^"]*"[^>]*>.*?<\/p>/is',
		'/<div[^>]*class="[^"]*wc-gzd-additional-info[^"]*"[^>]*>.*?<\/div>/is',
		'/<span[^>]*class="[^"]*wc-gzd-additional-info[^"]*"[^>]*>.*?<\/span>/is',
		'/<p[^>]*class="[^"]*woocommerce-de_price_taxrate[^"]*"[^>]*>.*?<\/p>/is',
		'/<span[^>]*class="[^"]*woocommerce-de_price_taxrate[^"]*"[^>]*>.*?<\/span>/is',
		'/<p[^>]*class="[^"]*woocommerce_de_versandkosten[^"]*"[^>]*>.*?<\/p>/is',
		'/<span[^>]*class="[^"]*woocommerce_de_versandkosten[^"]*"[^>]*>.*?<\/span>/is',
		'/<a[^>]*class="[^"]*woocommerce_de_versandkosten[^"]*"[^>]*>.*?<\/a>/is',
		'/<p[^>]*class="[^"]*wc-gzd-shipping-costs-info[^"]*"[^>]*>.*?<\/p>/is',
		'/<span[^>]*class="[^"]*tax_label[^"]*"[^>]*>.*?<\/span>/is',
	);
	foreach ( $patterns as $pattern ) {
		$html = preg_replace( $pattern, '', $html );
	}

	return is_string( $html ) ? $html : '';
}

/**
 * Shows tax note + „Lieferung in X Tagen“ under the price on product cards.
 *
 * Injected on render so a customized collection in the Site Editor still
 * gets the lines. Replaces plugin footnotes like „inkl. 0 % MwSt.“ /
 * „plus Shipping Costs“. The single-product price stays unchanged.
 *
 * @since 0.9.292
 * @since 0.9.341 Unified „zzgl. Versandkosten | inkl. MwSt“ under card prices.
 *
 * @param string        $content  Rendered block.
 * @param array         $block    Block data.
 * @param WP_Block|null $instance Block instance, when WordPress passes it.
 * @return string
 */
function fairflock_render_product_card_delivery( $content, $block, $instance = null ) {
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/product-price' ) {
		return $content;
	}
	if ( ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}

	$attrs     = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$is_single = ! empty( $attrs['isDescendentOfSingleProductTemplate'] );
	$class     = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	$is_card   = ! empty( $attrs['isDescendentOfQueryLoop'] ) || false !== strpos( $class, 'ff-prod-card__price' );
	if ( $is_single || ! $is_card ) {
		return $content;
	}

	$content = fairflock_strip_product_card_price_legal( $content );
	if ( ! str_contains( $content, 'ff-prod-card__tax' )
		&& ! str_contains( $content, 'ff-product-buy__tax' )
		&& function_exists( 'fairflock_product_tax_note_markup' ) ) {
		$content .= fairflock_product_tax_note_markup( 'ff-prod-card__tax' );
	}

	$product = null;
	if ( $instance instanceof WP_Block ) {
		$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		if ( $post_id > 0 ) {
			$product = wc_get_product( $post_id );
		}
	}
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product();
	}
	if ( ! $product instanceof WC_Product ) {
		return $content;
	}

	if ( str_contains( $content, 'ff-prod-card__delivery' ) ) {
		return $content;
	}

	$view = function_exists( 'fairflock_product_delivery_view' ) ? fairflock_product_delivery_view( $product ) : null;
	if ( ! is_array( $view ) || '' === $view['label'] ) {
		return $content;
	}

	return $content . fairflock_product_delivery_markup( $view['label'], $view['tooltip'] );
}
add_filter( 'render_block', 'fairflock_render_product_card_delivery', 12, 3 );

/**
 * Hide leftover Germanized / German Market footnotes after the price block.
 *
 * Runs late so plugin output appended after our card notes is still removed.
 *
 * @since 0.9.341
 *
 * @param string $content Rendered HTML.
 * @param array  $block   Block data.
 * @return string
 */
function fairflock_hide_product_card_legal_siblings( $content, $block ) {
	$name = $block['blockName'] ?? '';
	if ( 'woocommerce/product-price' !== $name ) {
		return $content;
	}
	$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class   = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	$is_card = ! empty( $attrs['isDescendentOfQueryLoop'] ) || false !== strpos( $class, 'ff-prod-card__price' );
	if ( ! $is_card || ! empty( $attrs['isDescendentOfSingleProductTemplate'] ) ) {
		return $content;
	}
	return fairflock_strip_product_card_price_legal( $content );
}
add_filter( 'render_block', 'fairflock_hide_product_card_legal_siblings', 99, 2 );

/**
 * Injects the first gallery image as a hover swap on product cards.
 *
 * Featured image stays default; on hover the second attached image shows.
 *
 * @since 0.9.336
 *
 * @param string        $content  Rendered block.
 * @param array         $block    Block data.
 * @param WP_Block|null $instance Block instance.
 * @return string
 */
function fairflock_render_product_card_hover_image( $content, $block, $instance = null ) {
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/product-image' ) {
		return $content;
	}
	if ( function_exists( 'fairflock_product_card_hover_swap_enabled' ) && ! fairflock_product_card_hover_swap_enabled() ) {
		return $content;
	}
	if ( ! function_exists( 'wc_get_product' ) || false !== strpos( $content, 'ff-prod-card__hover-img' ) ) {
		return $content;
	}

	$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class   = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	$is_card = ! empty( $attrs['isDescendentOfQueryLoop'] ) || false !== strpos( $class, 'ff-prod-card__media' );
	if ( ! $is_card ) {
		return $content;
	}

	$product = null;
	if ( $instance instanceof WP_Block ) {
		$post_id = isset( $instance->context['postId'] ) ? (int) $instance->context['postId'] : 0;
		if ( $post_id > 0 ) {
			$product = wc_get_product( $post_id );
		}
	}
	if ( ! $product instanceof WC_Product ) {
		$product = wc_get_product();
	}
	if ( ! $product instanceof WC_Product ) {
		return $content;
	}

	$gallery = $product->get_gallery_image_ids();
	if ( empty( $gallery ) ) {
		return $content;
	}

	$second_id = (int) $gallery[0];
	if ( $second_id <= 0 ) {
		return $content;
	}

	$size  = ( ! empty( $attrs['imageSizing'] ) && 'full-product' === $attrs['imageSizing'] )
		? 'woocommerce_single'
		: 'woocommerce_thumbnail';
	$hover = wp_get_attachment_image(
		$second_id,
		$size,
		false,
		array(
			'class'       => 'ff-prod-card__hover-img',
			'alt'         => '',
			'loading'     => 'lazy',
			'decoding'    => 'async',
			'aria-hidden' => 'true',
		)
	);
	if ( ! is_string( $hover ) || '' === $hover ) {
		return $content;
	}

	if ( preg_match( '/<img\b[^>]*>/i', $content, $match, PREG_OFFSET_CAPTURE ) ) {
		$pos = $match[0][1] + strlen( $match[0][0] );
		return substr( $content, 0, $pos ) . $hover . substr( $content, $pos );
	}

	return $content;
}
add_filter( 'render_block', 'fairflock_render_product_card_hover_image', 12, 3 );

/**
 * Adds a cart/quick-add icon on product-card thumbnails.
 *
 * Simple products are added straight to cart. Variable/personalized products
 * open the product popup so required options can be chosen there.
 *
 * @since 0.9.599
 *
 * @param string        $content  Rendered block.
 * @param array         $block    Block data.
 * @param WP_Block|null $instance Block instance.
 * @return string
 */
function fairflock_render_product_card_thumb_cart( $content, $block, $instance = null ) {
	if ( ( $block['blockName'] ?? '' ) !== 'woocommerce/product-image' ) {
		return $content;
	}
	if ( ! is_string( $content ) || $content === '' || false !== strpos( $content, 'ff-prod-card__thumb-cart' ) ) {
		return $content;
	}
	if ( ! function_exists( 'wc_get_product' ) ) {
		return $content;
	}

	$attrs   = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class   = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	$is_card = ! empty( $attrs['isDescendentOfQueryLoop'] ) || false !== strpos( $class, 'ff-prod-card__media' );
	if ( ! $is_card ) {
		return $content;
	}

	$post_id = 0;
	if ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) {
		$post_id = (int) $instance->context['postId'];
	}

	$product = $post_id > 0 ? wc_get_product( $post_id ) : wc_get_product();
	if ( ! $product instanceof WC_Product ) {
		return $content;
	}

	$has_personalization = ( function_exists( 'fairflock_product_has_logo_upload' ) && fairflock_product_has_logo_upload( $product ) )
		|| ( function_exists( 'fairflock_product_has_personal_text' ) && fairflock_product_has_personal_text( $product ) );

	$mode = ( $product->is_purchasable() && $product->is_in_stock() && ! $has_personalization ) ? 'add' : 'modal';

	$product_url = get_permalink( $product->get_id() );
	if ( ! is_string( $product_url ) || $product_url === '' ) {
		$product_url = home_url( '/' );
	}

	$label = ( 'add' === $mode )
		? esc_attr__( 'Direkt in den Warenkorb', 'fairflock' )
		: esc_attr__( 'Produkt auswählen', 'fairflock' );

	$icon = '<svg viewBox="0 0 24 24" aria-hidden="true" fill="none">'
		. '<path d="M4 6h2l1.4 8.2a1 1 0 0 0 1 .8H18a1 1 0 0 0 1-.8L20.6 8H7.2" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>'
		. '<circle cx="10" cy="19" r="1.35" fill="currentColor"/>'
		. '<circle cx="17" cy="19" r="1.35" fill="currentColor"/>'
		. '</svg>';

	$button = '<button type="button" class="ff-prod-card__thumb-cart"'
		. ' data-ff-thumb-cart="' . esc_attr( $mode ) . '"'
		. ' data-ff-product-url="' . esc_url( $product_url ) . '"';
	if ( $has_personalization ) {
		$button .= ' data-ff-personalized="1"';
	}
	if ( 'add' === $mode && $product->is_type( 'simple' ) ) {
		$button .= ' data-ff-add-id="' . esc_attr( (string) $product->get_id() ) . '"';
	}
	$button .= ' aria-label="' . $label . '">' . $icon . '</button>';

	$close = strrpos( $content, '</div>' );
	if ( false === $close ) {
		return $content . $button;
	}

	return substr( $content, 0, $close ) . $button . substr( $content, $close );
}
add_filter( 'render_block', 'fairflock_render_product_card_thumb_cart', 13, 3 );

/**
 * Appends a real „Ansehen“ link after the product-card body (sibling inside the card).
 * CSS ::after was not clickable (pointer-events: none).
 *
 * @since 0.9.462
 *
 * @param string               $content  Rendered block.
 * @param array<string, mixed> $block    Block data.
 * @param WP_Block|null        $instance Block instance.
 * @return string
 */
function fairflock_render_product_card_ansehen_link( $content, $block, $instance = null ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/group' ) {
		return $content;
	}
	if ( ! is_string( $content ) || $content === '' ) {
		return $content;
	}
	if ( false !== strpos( $content, 'ff-prod-card__ansehen' ) ) {
		return $content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';
	if ( false === strpos( $class, 'ff-prod-card__body' ) ) {
		return $content;
	}

	$post_id = 0;
	if ( $instance instanceof WP_Block && isset( $instance->context['postId'] ) ) {
		$post_id = (int) $instance->context['postId'];
	}
	if ( $post_id <= 0 ) {
		return $content;
	}

	$url = get_permalink( $post_id );
	if ( ! is_string( $url ) || $url === '' ) {
		return $content;
	}

	$link = sprintf(
		'<a class="ff-prod-card__ansehen" href="%1$s">%2$s</a>',
		esc_url( $url ),
		esc_html__( 'Ansehen', 'fairflock' )
	);

	return $content . $link;
}
add_filter( 'render_block', 'fairflock_render_product_card_ansehen_link', 14, 3 );

/**
 * Square frame size (px) for product thumbs in WooCommerce emails.
 *
 * @since 0.9.478
 */
const FAIRFLOCK_EMAIL_ORDER_THUMB_PX = 48;

/**
 * Order-email product thumbs: 1:1 frame, 2:3 source cropped top-center (shop cards).
 *
 * @since 0.9.478
 *
 * @param string                $image Image HTML.
 * @param WC_Order_Item_Product $item  Order line item.
 * @return string
 */
function fairflock_email_order_item_thumbnail( $image, $item ) {
	$product = null;
	if ( is_a( $item, 'WC_Order_Item_Product' ) ) {
		$product = $item->get_product();
	}
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return $image;
	}

	$px    = (int) FAIRFLOCK_EMAIL_ORDER_THUMB_PX;
	$style = sprintf(
		'width:%1$dpx;height:%1$dpx;max-width:%1$dpx;object-fit:cover;object-position:top center;display:block;border:0;outline:none;margin:0;vertical-align:top;',
		$px
	);

	return $product->get_image(
		'woocommerce_thumbnail',
		array(
			'class'  => 'ff-email-order-thumb',
			'style'  => $style,
			'width'  => $px,
			'height' => $px,
		)
	);
}
add_filter( 'woocommerce_order_item_thumbnail', 'fairflock_email_order_item_thumbnail', 20, 2 );

/**
 * Email CSS: keep order thumbs top-centered inside the 1:1 slot.
 *
 * @since 0.9.478
 *
 * @param string $css Email CSS.
 * @return string
 */
function fairflock_email_styles_order_thumbs( $css ) {
	$px = (int) FAIRFLOCK_EMAIL_ORDER_THUMB_PX;
	$css .= "
/* FairFlock: Produktbilder in Bestell-Mails wie Shop-Karten (1:1, oben mittig) */
.email-order-item-thumbnail {
	width: {$px}px !important;
	max-width: {$px}px !important;
	height: {$px}px !important;
	overflow: hidden !important;
	vertical-align: top !important;
	line-height: 0 !important;
}
.email-order-item-thumbnail img,
img.ff-email-order-thumb {
	width: {$px}px !important;
	height: {$px}px !important;
	max-width: {$px}px !important;
	object-fit: cover !important;
	object-position: top center !important;
	display: block !important;
	border: 0 !important;
	margin: 0 !important;
	vertical-align: top !important;
}
";
	return $css;
}
add_filter( 'woocommerce_email_styles', 'fairflock_email_styles_order_thumbs', 20 );

/**
 * Footer: Theme-Platzhalter /cart/ und /my-account/ auf die echten WooCommerce-Seiten
 * (z. B. /warenkorb/, /mein-konto/) umbiegen — auch wenn der Footer im Website-Editor angepasst wurde.
 *
 * @since 0.9.712
 *
 * @param string $block_content Rendered template part.
 * @param array  $block         Block data.
 * @return string
 */
function fairflock_footer_shop_links( $block_content, $block ) {
	if ( empty( $block['attrs']['slug'] ) || 'footer' !== (string) $block['attrs']['slug'] ) {
		return $block_content;
	}
	if ( ! function_exists( 'wc_get_cart_url' ) || ! function_exists( 'wc_get_page_permalink' ) ) {
		return $block_content;
	}

	$map = array(
		'/cart/'       => wc_get_cart_url(),
		'/my-account/' => wc_get_page_permalink( 'myaccount' ),
	);
	$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

	$processor = new WP_HTML_Tag_Processor( $block_content );
	while ( $processor->next_tag( 'a' ) ) {
		$href = $processor->get_attribute( 'href' );
		if ( ! is_string( $href ) || '' === $href ) {
			continue;
		}
		$path = (string) wp_parse_url( $href, PHP_URL_PATH );
		$host = wp_parse_url( $href, PHP_URL_HOST );
		if ( $host && wp_parse_url( home_url(), PHP_URL_HOST ) !== $host ) {
			continue;
		}
		$relative = '/' . ltrim( substr( $path, strlen( rtrim( $home_path, '/' ) ) ), '/' );
		$relative = trailingslashit( $relative );
		if ( isset( $map[ $relative ] ) && $map[ $relative ] ) {
			$processor->set_attribute( 'href', esc_url( $map[ $relative ] ) );
		}
	}

	return $processor->get_updated_html();
}
add_filter( 'render_block_core/template-part', 'fairflock_footer_shop_links', 20, 2 );
