<?php
/**
 * Sitemap / index cleanup for shop SEO (Yoast-aware).
 *
 * @package FairFlock
 * @since 0.9.729
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option flag for one-time sitemap cleanup.
 *
 * @since 0.9.729
 */
define( 'FAIRFLOCK_SEO_SITEMAP_CLEANUP_VERSION', '0.9.729' );

/**
 * Run sitemap cleanup once after update.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_maybe_seo_sitemap_cleanup() {
	if ( get_option( 'fairflock_seo_sitemap_cleanup_version' ) === FAIRFLOCK_SEO_SITEMAP_CLEANUP_VERSION ) {
		return;
	}

	if ( get_stylesheet() !== 'fairflock' ) {
		return;
	}

	fairflock_seo_sitemap_cleanup();
	update_option( 'fairflock_seo_sitemap_cleanup_version', FAIRFLOCK_SEO_SITEMAP_CLEANUP_VERSION, false );
}
add_action( 'init', 'fairflock_maybe_seo_sitemap_cleanup', 30 );

/**
 * Apply Yoast + content cleanup for a leaner sitemap.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_seo_sitemap_cleanup() {
	fairflock_seo_configure_yoast_titles();
	fairflock_seo_noindex_utility_pages();
	fairflock_seo_noindex_unkategorisiert_terms();
	fairflock_seo_retire_junk_content();
	fairflock_seo_clear_yoast_cache();
}

/**
 * Yoast Search Appearance toggles that also remove types from the sitemap.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_seo_configure_yoast_titles() {
	$titles = get_option( 'wpseo_titles' );
	if ( ! is_array( $titles ) ) {
		$titles = array();
	}

	$titles['noindex-tax-product_tag'] = true;
	$titles['noindex-author-wpseo']    = true;
	$titles['disable-author']          = true;
	$titles['noindex-tax-category']    = true;

	update_option( 'wpseo_titles', $titles );
}

/**
 * Mark utility / duplicate legal pages as noindex (and thus out of sitemap).
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_seo_noindex_utility_pages() {
	$slugs = array(
		'warenkorb',
		'mein-konto',
		'kasse',
		'imprint',
		'terms',
		'data-security',
		'revocation',
		'payment-methods',
		'shipping-methods',
		'review-authenticity',
	);

	$front_id = (int) get_option( 'page_on_front' );

	foreach ( $slugs as $slug ) {
		$page = get_page_by_path( $slug );
		if ( ! ( $page instanceof WP_Post ) ) {
			continue;
		}
		if ( $front_id > 0 && (int) $page->ID === $front_id ) {
			continue;
		}
		update_post_meta( $page->ID, '_yoast_wpseo_meta-robots-noindex', '1' );
	}
}

/**
 * Noindex Unkategorisiert and its child product categories.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_seo_noindex_unkategorisiert_terms() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}

	$root = get_term_by( 'slug', 'unkategorisiert', 'product_cat' );
	if ( ! ( $root instanceof WP_Term ) ) {
		return;
	}

	$ids   = array( (int) $root->term_id );
	$kids  = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'child_of'   => (int) $root->term_id,
			'fields'     => 'ids',
		)
	);
	if ( ! is_wp_error( $kids ) && is_array( $kids ) ) {
		foreach ( $kids as $kid ) {
			$ids[] = (int) $kid;
		}
	}

	$meta = get_option( 'wpseo_taxonomy_meta' );
	if ( ! is_array( $meta ) ) {
		$meta = array();
	}
	if ( ! isset( $meta['product_cat'] ) || ! is_array( $meta['product_cat'] ) ) {
		$meta['product_cat'] = array();
	}

	foreach ( array_unique( $ids ) as $term_id ) {
		if ( $term_id <= 0 ) {
			continue;
		}
		if ( ! isset( $meta['product_cat'][ $term_id ] ) || ! is_array( $meta['product_cat'][ $term_id ] ) ) {
			$meta['product_cat'][ $term_id ] = array();
		}
		$meta['product_cat'][ $term_id ]['wpseo_noindex'] = 'noindex';
	}

	update_option( 'wpseo_taxonomy_meta', $meta );
}

/**
 * Remove default junk content from the public index.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_seo_retire_junk_content() {
	$hello = get_page_by_path( 'hallo-welt', OBJECT, 'post' );
	if ( $hello instanceof WP_Post && 'trash' !== $hello->post_status ) {
		wp_update_post(
			array(
				'ID'          => (int) $hello->ID,
				'post_status' => 'draft',
			)
		);
		update_post_meta( $hello->ID, '_yoast_wpseo_meta-robots-noindex', '1' );
	}

	// Note: on some shops the front page still uses slug "beispielseite" — never draft it.
}

/**
 * Ask Yoast to refresh indexables / sitemap caches when available.
 *
 * @since 0.9.729
 *
 * @return void
 */
function fairflock_seo_clear_yoast_cache() {
	if ( class_exists( 'WPSEO_Sitemaps_Cache' ) && method_exists( 'WPSEO_Sitemaps_Cache', 'clear' ) ) {
		WPSEO_Sitemaps_Cache::clear();
	}

	delete_transient( 'wpseo_sitemap_cache_validator' );
	delete_transient( 'wpseo_total_unindexed' );

	if ( function_exists( 'wp_cache_flush' ) ) {
		// Intentionally not flushing full object cache on multi-tenant hosts.
	}
}
