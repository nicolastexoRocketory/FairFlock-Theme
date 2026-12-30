<?php
/**
 * Short product category URLs without /produktkategorie/ base.
 *
 * Example: /dritte-halbzeit/ instead of /produktkategorie/dritte-halbzeit/
 * Old base URLs 301-redirect to the short form.
 *
 * @package FairFlock
 * @since 0.9.729
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current WooCommerce product category base slug (no slashes).
 *
 * @since 0.9.729
 *
 * @return string
 */
function fairflock_product_cat_base_slug() {
	$permalinks = get_option( 'woocommerce_permalinks', array() );
	$base       = is_array( $permalinks ) && ! empty( $permalinks['category_base'] )
		? (string) $permalinks['category_base']
		: 'produktkategorie';

	$base = trim( $base, '/' );
	if ( '' === $base ) {
		$base = 'produktkategorie';
	}

	/**
	 * Filters the product category base that FairFlock strips from public URLs.
	 *
	 * @since 0.9.729
	 *
	 * @param string $base Category base slug.
	 */
	return (string) apply_filters( 'fairflock_product_cat_base_slug', $base );
}

/**
 * Hierarchical path for a product_cat term (parent/child/…/slug).
 *
 * @since 0.9.729
 *
 * @param WP_Term $term Term.
 * @return string
 */
function fairflock_product_cat_path( WP_Term $term ) {
	$slugs = array( $term->slug );
	$ids   = get_ancestors( (int) $term->term_id, 'product_cat' );
	if ( is_array( $ids ) ) {
		foreach ( $ids as $ancestor_id ) {
			$ancestor = get_term( (int) $ancestor_id, 'product_cat' );
			if ( $ancestor instanceof WP_Term && ! is_wp_error( $ancestor ) ) {
				array_unshift( $slugs, $ancestor->slug );
			}
		}
	}
	return implode( '/', $slugs );
}

/**
 * Strip the category base from product_cat term links.
 *
 * @since 0.9.729
 *
 * @param string  $link     Term link.
 * @param WP_Term $term     Term.
 * @param string  $taxonomy Taxonomy.
 * @return string
 */
function fairflock_product_cat_term_link( $link, $term, $taxonomy ) {
	if ( 'product_cat' !== $taxonomy || ! is_string( $link ) || '' === $link ) {
		return $link;
	}

	$base = fairflock_product_cat_base_slug();
	$path = '/' . $base . '/';

	if ( false === strpos( $link, $path ) ) {
		return $link;
	}

	return str_replace( $path, '/', $link );
}
add_filter( 'term_link', 'fairflock_product_cat_term_link', 10, 3 );

/**
 * Exact rewrite rules for each product category path (no catch-all).
 *
 * @since 0.9.729
 *
 * @param array<string,string> $rules Rewrite rules.
 * @return array<string,string>
 */
function fairflock_product_cat_rewrite_rules( $rules ) {
	if ( ! is_array( $rules ) || ! taxonomy_exists( 'product_cat' ) ) {
		return $rules;
	}

	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return $rules;
	}

	$extra = array();
	foreach ( $terms as $term ) {
		if ( ! ( $term instanceof WP_Term ) ) {
			continue;
		}
		$path = trim( fairflock_product_cat_path( $term ), '/' );
		if ( '' === $path ) {
			continue;
		}
		$quoted = preg_quote( $path, '#' );

		$extra[ $quoted . '/?$' ]                 = 'index.php?product_cat=' . $term->slug;
		$extra[ $quoted . '/page/?([0-9]{1,})/?$' ] = 'index.php?product_cat=' . $term->slug . '&paged=$matches[1]';
		$extra[ $quoted . '/feed/(feed|rdf|rss|rss2|atom)/?$' ] = 'index.php?product_cat=' . $term->slug . '&feed=$matches[1]';
	}

	if ( empty( $extra ) ) {
		return $rules;
	}

	return $extra + $rules;
}
add_filter( 'rewrite_rules_array', 'fairflock_product_cat_rewrite_rules', 20 );

/**
 * Flush rewrites when product categories change.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_product_cat_schedule_flush() {
	update_option( 'fairflock_product_cat_short_urls_flushed', '', false );
}
add_action( 'created_product_cat', 'fairflock_product_cat_schedule_flush' );
add_action( 'edited_product_cat', 'fairflock_product_cat_schedule_flush' );
add_action( 'delete_product_cat', 'fairflock_product_cat_schedule_flush' );

/**
 * 301 old /produktkategorie/... URLs to the short form.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_product_cat_redirect_old_base() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	if ( empty( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}

	$request_uri = wp_unslash( $_SERVER['REQUEST_URI'] );
	$path        = (string) wp_parse_url( $request_uri, PHP_URL_PATH );
	if ( '' === $path ) {
		return;
	}

	$base   = fairflock_product_cat_base_slug();
	$needle = '/' . $base . '/';
	$pos    = strpos( $path, $needle );

	if ( false === $pos ) {
		if ( rtrim( $path, '/' ) === '/' . $base ) {
			wp_safe_redirect( home_url( '/shop/' ), 301 );
			exit;
		}
		return;
	}

	$short_path = substr( $path, 0, $pos ) . '/' . ltrim( substr( $path, $pos + strlen( $needle ) ), '/' );
	$short_path = '/' . ltrim( $short_path, '/' );

	$query  = (string) wp_parse_url( $request_uri, PHP_URL_QUERY );
	$target = home_url( user_trailingslashit( $short_path ) );
	if ( '' !== $query ) {
		$target .= '?' . $query;
	}

	wp_safe_redirect( $target, 301 );
	exit;
}
add_action( 'template_redirect', 'fairflock_product_cat_redirect_old_base', 1 );

/**
 * Flush rewrites once after enabling short category URLs.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_product_cat_maybe_flush_rewrites() {
	if ( get_option( 'fairflock_product_cat_short_urls_flushed' ) === '0.9.729' ) {
		return;
	}

	if ( function_exists( 'fairflock_is_site_editor_request' ) && fairflock_is_site_editor_request() ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'fairflock_product_cat_short_urls_flushed', '0.9.729', false );
}
add_action( 'init', 'fairflock_product_cat_maybe_flush_rewrites', 99 );
