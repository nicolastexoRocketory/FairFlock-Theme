<?php
/**
 * Category overview page — live product categories as a card grid.
 *
 * @package FairFlock
 * @since 0.9.99
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preferred slug ranks when WooCommerce menu_order ties (all 0).
 *
 * Roots: Heim WM → Dritte Halbzeit → Kabine → Kollektionen → Bekleidung → Basics.
 * Gender / types stay consistent under every parent.
 *
 * @since 0.9.615
 *
 * @return array<string, int>
 */
function fairflock_preferred_category_slug_ranks() {
	return array(
		'heim-wm'            => 10,
		'dritte-halbzeit'    => 20,
		'kabine'             => 30,
		'kollektionen'       => 40,
		'bekleidung'         => 50,
		'basics'             => 60,
		'herren'             => 100,
		'heim-wm-herren'     => 100,
		'girls'              => 110,
		'damen'              => 110,
		'heim-wm-damen'      => 110,
		/* Product types: Hoodies → T-Shirts → Beanies → Caps */
		'hoodies'            => 10,
		'damen-hoodies'      => 10,
		'heim-wm-hoodies'    => 10,
		'heim-wm-damen-hoodies' => 10,
		'heim-wm-herren-hoodies' => 10,
		't-shirts'           => 20,
		'damen-t-shirts'     => 20,
		'heim-wm-t-shirts'   => 20,
		'heim-wm-damen-t-shirts' => 20,
		'heim-wm-herren-t-shirts' => 20,
		'beanies'            => 30,
		'damen-beanies'      => 30,
		'heim-wm-beanies'    => 30,
		'heim-wm-damen-beanies' => 30,
		'heim-wm-herren-beanies' => 30,
		'cap'                => 40,
		'caps'               => 40,
		'damen-cap'          => 40,
		'heim-wm-cap'        => 40,
		'heim-wm-caps'       => 40,
		'heim-wm-damen-cap'  => 40,
		'heim-wm-herren-cap' => 40,
		'neuzugaenge-babys'  => 900,
		'handtuecher'        => 200,
		'island-merchandise' => 20,
		'isl'                => 20,
		'island-muetzen'     => 200,
		'island-handtuecher' => 210,
		'kabine-island-handtuecher' => 210,
		'trikots'            => 220,
		'positions-kollektion' => 30,
		'positions-t-shirts' => 200,
		'positions-kollektion-handtuecher' => 210,
		'positions-handtuecher' => 210,
	);
}

/**
 * WooCommerce category menu order (term meta `order`), else WP_Term->menu_order.
 *
 * @since 0.9.619
 *
 * @param WP_Term $term Term.
 * @return int
 */
function fairflock_category_term_menu_order( WP_Term $term ) {
	$meta = get_term_meta( (int) $term->term_id, 'order', true );
	if ( $meta !== '' && $meta !== false && is_numeric( $meta ) ) {
		return (int) $meta;
	}
	if ( isset( $term->menu_order ) && is_numeric( $term->menu_order ) ) {
		return (int) $term->menu_order;
	}
	return 0;
}

/**
 * Sort category terms: WC menu order first, then preferred slug ranks, then name.
 *
 * @since 0.9.615
 * @since 0.9.619 Reads WooCommerce `order` term meta (WP_Term->menu_order is often unset).
 *
 * @param array<int, WP_Term> $terms Terms.
 * @return array<int, WP_Term>
 */
function fairflock_sort_category_terms( array $terms ) {
	if ( count( $terms ) < 2 ) {
		return $terms;
	}

	$ranks = fairflock_preferred_category_slug_ranks();

	usort(
		$terms,
		static function ( $a, $b ) use ( $ranks ) {
			if ( ! $a instanceof WP_Term || ! $b instanceof WP_Term ) {
				return 0;
			}
			$ma = fairflock_category_term_menu_order( $a );
			$mb = fairflock_category_term_menu_order( $b );
			if ( $ma !== $mb ) {
				return $ma <=> $mb;
			}
			$ra = $ranks[ $a->slug ] ?? 1000;
			$rb = $ranks[ $b->slug ] ?? 1000;
			if ( $ra !== $rb ) {
				return $ra <=> $rb;
			}
			return strcasecmp( $a->name, $b->name );
		}
	);

	return array_values( $terms );
}

/**
 * Product categories for the overview (skips Uncategorized / shop default).
 *
 * @since 0.9.99
 * @since 0.9.250 Optional extra term IDs to exclude.
 * @since 0.9.567 Optional top-level categories only.
 * @since 0.9.588 Ordered by WooCommerce menu_order (Products → Categories).
 *
 * @param array<int, int> $extra_exclude Extra term IDs to exclude.
 * @param bool            $parents_only  Only Überkategorien (parent 0).
 * @return array<int, WP_Term>
 */
function fairflock_get_category_overview_terms( $extra_exclude = array(), $parents_only = false ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$exclude = array();
	$default = (int) get_option( 'default_product_cat', 0 );
	if ( $default > 0 ) {
		$exclude[] = $default;
	}

	if ( is_array( $extra_exclude ) ) {
		foreach ( $extra_exclude as $id ) {
			$id = (int) $id;
			if ( $id > 0 ) {
				$exclude[] = $id;
			}
		}
	}

	$exclude = array_values( array_unique( array_filter( array_map( 'intval', $exclude ) ) ) );

	/*
	 * menu_order = WooCommerce-Reihenfolge (Produkte → Kategorien, per Drag & Drop).
	 * Gilt für Über- und Unterkategorien im Mega-Menü und der Kategorie-Übersicht.
	 */
	$query = array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'orderby'    => 'menu_order',
		'order'      => 'ASC',
		'exclude'    => $exclude,
	);
	if ( $parents_only ) {
		$query['parent'] = 0;
	}

	$terms = get_terms( $query );

	if ( ! is_array( $terms ) ) {
		return array();
	}

	$out = array();
	foreach ( $terms as $term ) {
		if ( ! $term instanceof WP_Term ) {
			continue;
		}
		if ( $term->slug === 'uncategorized' ) {
			continue;
		}
		$out[] = $term;
	}

	return fairflock_sort_category_terms( $out );
}

/**
 * Parses excluded category IDs from a collections section className.
 *
 * Token: ff-collections-exclude-{id}-{id}-…
 *
 * @since 0.9.250
 *
 * @param string $class_name Block className.
 * @return array<int, int>
 */
function fairflock_collections_parse_exclude_ids( $class_name ) {
	if ( ! preg_match( '/(?:^|\s)ff-collections-exclude-((?:\d+-)*\d+)(?:\s|$)/', (string) $class_name, $m ) ) {
		return array();
	}

	$ids = array();
	foreach ( explode( '-', $m[1] ) as $part ) {
		$id = (int) $part;
		if ( $id > 0 ) {
			$ids[] = $id;
		}
	}

	$ids = array_values( array_unique( $ids ) );
	sort( $ids, SORT_NUMERIC );

	return $ids;
}

/**
 * Whether the collections section is in titles-only (no images) mode.
 *
 * Token: ff-collections-titles
 *
 * @since 0.9.383
 *
 * @param string $class_name Block className.
 * @return bool
 */
function fairflock_collections_is_titles_only( $class_name ) {
	return (bool) preg_match( '/(?:^|\s)ff-collections-titles(?:\s|$)/', (string) $class_name );
}

/**
 * Whether titles-only cards show a blurred category image behind the title.
 *
 * Token: ff-collections-titles-blur (implies titles-only).
 *
 * @since 0.9.463
 *
 * @param string $class_name Block className.
 * @return bool
 */
function fairflock_collections_has_titles_blur( $class_name ) {
	return (bool) preg_match( '/(?:^|\s)ff-collections-titles-blur(?:\s|$)/', (string) $class_name );
}

/**
 * Whether the collections section lists only top-level categories.
 *
 * Default: Überkategorien only (avoids duplicate child names like „Hoodies“).
 * Opt out with token: ff-collections-all
 * Explicit token still supported: ff-collections-parents
 *
 * @since 0.9.567
 * @since 0.9.657 Default parents-only unless ff-collections-all.
 *
 * @param string $class_name Block className.
 * @return bool
 */
function fairflock_collections_is_parents_only( $class_name ) {
	$class_name = (string) $class_name;
	if ( preg_match( '/(?:^|\s)ff-collections-all(?:\s|$)/', $class_name ) ) {
		return false;
	}

	return true;
}

/**
 * Block markup for one category card.
 *
 * @since 0.9.99
 * @since 0.9.133 Optional CTA label for collections vs categories.
 * @since 0.9.383 Optional titles-only mode (h2, no image/desc).
 * @since 0.9.463 Optional blurred category image behind titles-only cards.
 *
 * @param WP_Term $term        Category.
 * @param int     $index       Zero-based index (first card is brand).
 * @param string  $cta_label   Link label (default: Zur Kategorie).
 * @param bool    $titles_only No images; centered h2 title only.
 * @param bool    $titles_blur Blurred category image behind title (titles-only).
 * @return string
 */
function fairflock_get_category_overview_card_markup( WP_Term $term, $index, $cta_label = '', $titles_only = false, $titles_blur = false ) {
	$link = get_term_link( $term );
	if ( is_wp_error( $link ) ) {
		$link = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	}

	$title = esc_html( $term->name );
	$href  = esc_url( (string) $link );

	if ( $cta_label === '' ) {
		$cta_label = __( 'Zur Kategorie →', 'fairflock' );
	}
	$cta = esc_html( $cta_label );

	$classes   = array( 'ff-collection-card' );
	$bg_html   = '';
	$desc_html = '';
	$meta_cls  = 'ff-collection-card__meta';

	$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	$image    = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'large' ) : '';
	$img_url  = ( is_string( $image ) && $image !== '' ) ? esc_url( $image ) : '';

	if ( $titles_only ) {
		$classes[] = 'ff-collection-card--titles';
		$meta_cls .= ' ff-collection-card__meta--hidden';
		if ( $titles_blur && $img_url !== '' ) {
			$classes[] = 'ff-collection-card--titles-blur';
			$classes[] = 'has-cat-image';
			$bg_html   = <<<HTML
				<!-- wp:html -->
				<div class="ff-collection-card__bg ff-collection-card__bg--blur" style="background-image:url({$img_url})" aria-hidden="true"></div>
				<!-- /wp:html -->
HTML;
		}
		$heading = <<<HTML
				<!-- wp:heading {"level":2,"textAlign":"center"} -->
				<h2 class="wp-block-heading has-text-align-center">{$title}</h2>
				<!-- /wp:heading -->
HTML;
	} else {
		$desc = trim( wp_strip_all_tags( (string) $term->description ) );
		if ( $desc === '' ) {
			$count = (int) $term->count;
			$desc  = sprintf(
				/* translators: %s: product count */
				_n( '%s Artikel', '%s Artikel', $count, 'fairflock' ),
				number_format_i18n( $count )
			);
		}
		$desc      = esc_html( $desc );
		$desc_html = <<<HTML

				<!-- wp:paragraph -->
				<p>{$desc}</p>
				<!-- /wp:paragraph -->
HTML;

		if ( $img_url !== '' ) {
			$classes[] = 'has-cat-image';
			// Background via wp:html — custom style on core/group breaks block validation in the editor.
			$bg_html   = <<<HTML
				<!-- wp:html -->
				<div class="ff-collection-card__bg" style="background-image:url({$img_url})" aria-hidden="true"></div>
				<!-- /wp:html -->
HTML;
		} elseif ( 0 === (int) $index ) {
			$classes[] = 'is-brand';
		} else {
			$classes[] = 'ff-collection-card--' . ( ( (int) $index % 8 ) + 1 );
		}

		$heading = <<<HTML
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">{$title}</h3>
				<!-- /wp:heading -->
HTML;
	}

	$class_attr = esc_attr( implode( ' ', $classes ) );
	$meta_attr  = esc_attr( $meta_cls );
	$aria       = esc_attr(
		sprintf(
			/* translators: %s: category/collection name */
			__( '%s – Zur Kollektion', 'fairflock' ),
			$term->name
		)
	);

	return <<<HTML
			<!-- wp:group {"className":"{$class_attr}","style":{"spacing":{"blockGap":"8px"}},"layout":{"type":"default"}} -->
			<div class="wp-block-group {$class_attr}">
{$bg_html}{$heading}{$desc_html}
				<!-- wp:paragraph {"className":"{$meta_attr}"} -->
				<p class="{$meta_attr}"><a href="{$href}" aria-label="{$aria}">{$cta}</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
HTML;
}

/**
 * Card markup only (for homepage collections grid).
 *
 * @since 0.9.133
 * @since 0.9.250 Optional category IDs to exclude.
 *
 * @param array<int, int> $exclude      Extra term IDs to exclude.
 * @param bool            $titles_only  No images; centered h2 only.
 * @param bool            $titles_blur  Blurred category image behind title.
 * @param bool            $parents_only Only Überkategorien.
 * @return string
 */
function fairflock_get_collections_cards_markup( $exclude = array(), $titles_only = false, $titles_blur = false, $parents_only = false ) {
	$shop  = esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ) );
	$terms = fairflock_get_category_overview_terms( $exclude, $parents_only );
	$cta   = __( 'Zur Kollektion →', 'fairflock' );
	$cards = '';

	if ( $terms ) {
		foreach ( $terms as $i => $term ) {
			$cards .= fairflock_get_category_overview_card_markup( $term, (int) $i, $cta, $titles_only, $titles_blur ) . "\n";
		}
		return $cards;
	}

	$placeholders = array(
		array( 'FairFlock Essentials', 'Die Kernstücke deiner Marke — klar, stark, wiedererkennbar.', 'is-brand' ),
		array( 'Neuheiten', 'Frisch im Sortiment.', 'ff-collection-card--1' ),
		array( 'Bestsellers', 'Die starken Dauerbrenner.', 'ff-collection-card--2' ),
	);
	foreach ( $placeholders as $item ) {
		$mod   = $titles_only ? 'ff-collection-card--titles' : esc_attr( $item[2] );
		$title = esc_html( $item[0] );
		$text  = esc_html( $item[1] );
		$label = esc_html( $cta );
		$aria  = esc_attr(
			sprintf(
				/* translators: %s: category/collection name */
				__( '%s – Zur Kollektion', 'fairflock' ),
				$item[0]
			)
		);
		$meta_cls = $titles_only ? 'ff-collection-card__meta ff-collection-card__meta--hidden' : 'ff-collection-card__meta';
		if ( $titles_only ) {
			$cards .= <<<HTML
			<!-- wp:group {"className":"ff-collection-card {$mod}","style":{"spacing":{"blockGap":"8px"}},"layout":{"type":"default"}} -->
			<div class="wp-block-group ff-collection-card {$mod}">
				<!-- wp:heading {"level":2,"textAlign":"center"} -->
				<h2 class="wp-block-heading has-text-align-center">{$title}</h2>
				<!-- /wp:heading -->
				<!-- wp:paragraph {"className":"{$meta_cls}"} -->
				<p class="{$meta_cls}"><a href="{$shop}" aria-label="{$aria}">{$label}</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

HTML;
		} else {
			$cards .= <<<HTML
			<!-- wp:group {"className":"ff-collection-card {$mod}","style":{"spacing":{"blockGap":"8px"}},"layout":{"type":"default"}} -->
			<div class="wp-block-group ff-collection-card {$mod}">
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">{$title}</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>{$text}</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph {"className":"ff-collection-card__meta"} -->
				<p class="ff-collection-card__meta"><a href="{$shop}" aria-label="{$aria}">{$label}</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->

HTML;
		}
	}

	return $cards;
}

/**
 * Replaces the collections grid inner HTML with live category cards.
 *
 * @since 0.9.250
 *
 * @param string $html     Rendered section HTML.
 * @param string $inner    Replacement inner HTML.
 * @return string|null
 */
function fairflock_collections_replace_grid_inner( $html, $inner ) {
	if ( ! is_string( $html ) || $html === '' || ! is_string( $inner ) ) {
		return null;
	}

	if ( ! preg_match( '/<div\b(?=[^>]*\bff-collections-grid\b)[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) ) {
		return null;
	}

	$open_tag   = $m[0][0];
	$open_start = (int) $m[0][1];
	$inner_start = $open_start + strlen( $open_tag );
	$pos         = $inner_start;
	$depth       = 1;
	$len         = strlen( $html );

	while ( $pos < $len && $depth > 0 ) {
		$next_open  = stripos( $html, '<div', $pos );
		$next_close = stripos( $html, '</div>', $pos );

		if ( false === $next_close ) {
			return null;
		}

		if ( false !== $next_open && $next_open < $next_close ) {
			++$depth;
			$pos = $next_open + 4;
			continue;
		}

		--$depth;
		if ( 0 === $depth ) {
			$before = substr( $html, 0, $inner_start );
			$after  = substr( $html, $next_close );
			return $before . $inner . $after;
		}
		$pos = $next_close + 6;
	}

	return null;
}

/**
 * Live-replaces collections grid cards on the frontend (respects exclusions).
 *
 * @since 0.9.250
 *
 * @param string               $block_content Rendered HTML.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function fairflock_render_collections_section( $block_content, $block ) {
	if ( empty( $block['blockName'] ) || 'core/group' !== $block['blockName'] ) {
		return $block_content;
	}

	$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
	$class = isset( $attrs['className'] ) ? (string) $attrs['className'] : '';

	if ( ! str_contains( $class, 'ff-pattern-collections' ) ) {
		return $block_content;
	}

	$exclude      = fairflock_collections_parse_exclude_ids( $class );
	$titles_only  = fairflock_collections_is_titles_only( $class );
	$titles_blur  = $titles_only && fairflock_collections_has_titles_blur( $class );
	$parents_only = fairflock_collections_is_parents_only( $class );
	$markup       = fairflock_get_collections_cards_markup( $exclude, $titles_only, $titles_blur, $parents_only );
	$live        = do_blocks( $markup );

	if ( ! is_string( $live ) || $live === '' ) {
		return $block_content;
	}

	$replaced = fairflock_collections_replace_grid_inner( $block_content, $live );

	return is_string( $replaced ) ? $replaced : $block_content;
}
add_filter( 'render_block_core/group', 'fairflock_render_collections_section', 20, 2 );

/**
 * Full collections section markup (homepage widget + /kategorien/).
 *
 * @since 0.9.142
 *
 * @param array<string, mixed> $args {
 *     @type bool   $show_more_link Show “Alle Produkte →” (default true).
 *     @type string $heading        Section heading.
 *     @type string $lead           Section lead.
 *     @type string $anchor         Optional HTML id / block anchor.
 *     @type string $extra_class    Extra section class.
 * }
 * @return string
 */
function fairflock_get_collections_section_markup( array $args = array() ) {
	$show_more = ! isset( $args['show_more_link'] ) || (bool) $args['show_more_link'];
	$heading   = isset( $args['heading'] ) ? (string) $args['heading'] : __( 'Kollektionen', 'fairflock' );
	$lead      = isset( $args['lead'] ) ? (string) $args['lead'] : __( 'Alle Welten auf einen Blick — von Neuheiten bis Klassikern.', 'fairflock' );
	$anchor    = isset( $args['anchor'] ) ? (string) $args['anchor'] : 'kollektionen';
	$extra     = isset( $args['extra_class'] ) ? trim( (string) $args['extra_class'] ) : '';
	if ( $extra === '' ) {
		$extra = 'ff-collections-parents';
	} elseif (
		! preg_match( '/(?:^|\s)ff-collections-(?:parents|all)(?:\s|$)/', $extra )
	) {
		$extra = trim( $extra . ' ff-collections-parents' );
	}

	$shop        = esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' ) );
	$section_cls = trim( 'ff-pattern-collections ' . $extra );
	$titles_only = fairflock_collections_is_titles_only( $section_cls );
	$cards       = fairflock_get_collections_cards_markup(
		fairflock_collections_parse_exclude_ids( $section_cls ),
		$titles_only,
		$titles_only && fairflock_collections_has_titles_blur( $section_cls ),
		fairflock_collections_is_parents_only( $section_cls )
	);

	$heading_esc = esc_html( $heading );
	$lead_esc    = esc_html( $lead );
	$anchor_esc  = esc_attr( $anchor );
	$chev_prev   = fairflock_chevron_svg( array( 'dir' => 'left', 'size' => 16 ) );
	$chev_next   = fairflock_chevron_svg( array( 'dir' => 'right', 'size' => 16 ) );
	$expand_more     = __( 'Mehr anzeigen', 'fairflock' );
	$expand_less     = __( 'Weniger anzeigen', 'fairflock' );
	$expand_more_esc = esc_html( $expand_more );
	$expand_less_esc = esc_html( $expand_less );

	$more_html = '';
	if ( $show_more ) {
		$more_label = esc_html__( 'Alle Produkte →', 'fairflock' );
		$more_html  = <<<HTML
				<!-- wp:paragraph {"className":"ff-pattern-link-more","style":{"typography":{"fontStyle":"normal","fontWeight":"700"}}} -->
				<p class="ff-pattern-link-more" style="font-style:normal;font-weight:700"><a href="{$shop}">{$more_label}</a></p>
				<!-- /wp:paragraph -->
HTML;
	}

	$anchor_attr = $anchor !== '' ? ',"anchor":"' . $anchor_esc . '"' : '';
	$id_attr     = $anchor !== '' ? ' id="' . $anchor_esc . '"' : '';

	return <<<HTML
<!-- wp:group {"metadata":{"name":"Kollektionen"},"align":"full","className":"{$section_cls}","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|70","left":"0","right":"0"},"margin":{"top":"0","bottom":"0"},"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}{$anchor_attr}} -->
<div{$id_attr} class="wp-block-group alignfull {$section_cls}" style="margin-top:0;margin-bottom:0;padding-top:var(--wp--preset--spacing--70);padding-right:0;padding-bottom:var(--wp--preset--spacing--70);padding-left:0">
	<!-- wp:group {"className":"ff-pattern-collections__shell","style":{"spacing":{"padding":{"left":"0","right":"0"},"blockGap":"var:preset|spacing|40"}},"layout":{"type":"default"}} -->
	<div class="wp-block-group ff-pattern-collections__shell">
		<!-- wp:group {"className":"ff-pattern-section-head","layout":{"type":"constrained","contentSize":"34rem"}} -->
		<div class="wp-block-group ff-pattern-section-head">
			<!-- wp:heading -->
			<h2 class="wp-block-heading">{$heading_esc}</h2>
			<!-- /wp:heading -->

			<!-- wp:paragraph {"textColor":"muted"} -->
			<p class="has-muted-color has-text-color">{$lead_esc}</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"ff-collections-grid","style":{"spacing":{"blockGap":"0"}},"layout":{"type":"default"}} -->
		<div class="wp-block-group ff-collections-grid">
{$cards}
		</div>
		<!-- /wp:group -->

		<!-- wp:group {"className":"ff-card-slider__actions","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
		<div class="wp-block-group ff-card-slider__actions">
{$more_html}
			<!-- wp:buttons {"metadata":{"name":"Slider-Pfeile"},"className":"ff-card-slider__nav","style":{"spacing":{"blockGap":"8px"}},"layout":{"type":"flex","flexWrap":"nowrap"}} -->
			<div class="wp-block-buttons ff-card-slider__nav">
				<!-- wp:button {"metadata":{"name":"Zurück"},"className":"ff-card-slider__btn ff-card-slider__btn\u002d\u002dprev is-style-outline"} -->
				<div class="wp-block-button ff-card-slider__btn ff-card-slider__btn--prev is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-cards-prev">{$chev_prev}</a></div>
				<!-- /wp:button -->

				<!-- wp:button {"metadata":{"name":"Weiter"},"className":"ff-card-slider__btn ff-card-slider__btn\u002d\u002dnext is-style-outline"} -->
				<div class="wp-block-button ff-card-slider__btn ff-card-slider__btn--next is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-cards-next">{$chev_next}</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:group -->

		<!-- wp:buttons {"className":"ff-collections-expand","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"center"}} -->
		<div class="wp-block-buttons ff-collections-expand">
			<!-- wp:button {"metadata":{"name":"Mehr anzeigen"},"className":"ff-collections-expand__btn ff-collections-expand__btn\u002d\u002dmore is-style-outline"} -->
			<div class="wp-block-button ff-collections-expand__btn ff-collections-expand__btn--more is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-collections-more">{$expand_more_esc}</a></div>
			<!-- /wp:button -->

			<!-- wp:button {"metadata":{"name":"Weniger anzeigen"},"className":"ff-collections-expand__btn ff-collections-expand__btn\u002d\u002dless is-style-outline"} -->
			<div class="wp-block-button ff-collections-expand__btn ff-collections-expand__btn--less is-style-outline"><a class="wp-block-button__link wp-element-button" href="#ff-collections-less">{$expand_less_esc}</a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
HTML;
}

/**
 * Full pattern markup for the category overview page.
 *
 * @since 0.9.99
 * @since 0.9.142 Same shell/grid as homepage collections, without “Alle Produkte”.
 * @since 0.9.251 Prefer template-part collections (same widget as homepage).
 *
 * @return string
 */
function fairflock_get_category_overview_markup() {
	return '<!-- wp:template-part {"slug":"collections","theme":"fairflock","area":"uncategorized"} /-->';
}

/**
 * Page body for legacy seeds (prefer empty + template page-kategorien.html).
 *
 * @since 0.9.99
 * @since 0.9.251 Empty — template owns the live collections widget.
 *
 * @return string
 */
function fairflock_get_category_overview_page_content() {
	return '';
}

/**
 * One-time: publish /kategorien/ without overwriting an existing page.
 *
 * @since 0.9.99
 * @since 0.9.251 Empty body — page-kategorien.html loads the collections template-part.
 *
 * @return void
 */
function fairflock_maybe_seed_category_overview_page() {
	if ( get_option( 'fairflock_category_overview_page' ) === '1' ) {
		return;
	}

	if ( get_stylesheet() !== 'fairflock' ) {
		return;
	}

	$existing = get_page_by_path( 'kategorien' );
	if ( $existing instanceof WP_Post && $existing->post_status === 'publish' ) {
		update_option( 'fairflock_category_overview_page', '1' );
		return;
	}

	$page_id = wp_insert_post(
		array(
			'post_title'   => __( 'Kollektionen', 'fairflock' ),
			'post_name'    => 'kategorien',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_content' => '',
		),
		true
	);

	if ( ! is_wp_error( $page_id ) && (int) $page_id > 0 ) {
		update_option( 'fairflock_category_overview_page', '1' );
	}
}
add_action( 'init', 'fairflock_maybe_seed_category_overview_page', 35 );
