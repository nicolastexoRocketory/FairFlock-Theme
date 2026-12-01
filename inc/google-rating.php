<?php
/**
 * Google rating badge + product trust row (theme settings).
 *
 * @package FairFlock
 * @since 0.9.627
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default Google Business Profile stats (FairFlock GmbH, Bünde).
 *
 * @since 0.9.679
 *
 * @return array{
 *   enabled: bool,
 *   show_seal: bool,
 *   show_product: bool,
 *   name: string,
 *   rating: float,
 *   count: int,
 *   url: string
 * }
 */
function fairflock_google_rating_defaults() {
	return array(
		'enabled'      => true,
		'show_seal'    => true,
		'show_product' => true,
		'name'         => 'FairFlock GmbH',
		'rating'       => 4.9,
		'count'        => 155,
		// Google Business Profile / Maps (FairFlock GmbH, Dünner Str. 12-14, 32257 Bünde).
		'url'          => 'https://www.google.com/maps?cid=10396167277008433310&hl=de',
	);
}

/**
 * Live Google rating data from FairFlock → Darstellung (fallback: defaults).
 *
 * @since 0.9.627
 *
 * @return array{
 *   enabled: bool,
 *   show_seal: bool,
 *   show_product: bool,
 *   name: string,
 *   rating: float,
 *   count: int,
 *   url: string
 * }
 */
function fairflock_google_rating_data() {
	$defaults = fairflock_google_rating_defaults();

	$enabled_opt = get_option( 'fairflock_google_rating_enabled', null );
	$seal_opt    = get_option( 'fairflock_google_rating_show_seal', null );
	$product_opt = get_option( 'fairflock_google_rating_show_product', null );
	$name_opt    = get_option( 'fairflock_google_rating_name', null );
	$rating_opt  = get_option( 'fairflock_google_rating_score', null );
	$count_opt   = get_option( 'fairflock_google_rating_count', null );
	$url_opt     = get_option( 'fairflock_google_rating_url', null );

	$data = array(
		'enabled'      => null === $enabled_opt ? $defaults['enabled'] : (bool) (int) $enabled_opt,
		'show_seal'    => null === $seal_opt ? $defaults['show_seal'] : (bool) (int) $seal_opt,
		'show_product' => null === $product_opt ? $defaults['show_product'] : (bool) (int) $product_opt,
		'name'         => ( null !== $name_opt && '' !== trim( (string) $name_opt ) ) ? (string) $name_opt : $defaults['name'],
		'rating'       => null !== $rating_opt && '' !== (string) $rating_opt ? (float) $rating_opt : $defaults['rating'],
		'count'        => null !== $count_opt && '' !== (string) $count_opt ? (int) $count_opt : $defaults['count'],
		'url'          => ( null !== $url_opt && '' !== trim( (string) $url_opt ) ) ? (string) $url_opt : $defaults['url'],
	);

	/**
	 * Filter Google rating badge data.
	 *
	 * @since 0.9.627
	 *
	 * @param array $data Badge data.
	 */
	$data = apply_filters( 'fairflock_google_rating_data', $data );

	$data['enabled']      = ! empty( $data['enabled'] );
	$data['show_seal']    = ! empty( $data['show_seal'] );
	$data['show_product'] = ! empty( $data['show_product'] );
	$data['name']         = isset( $data['name'] ) ? sanitize_text_field( (string) $data['name'] ) : $defaults['name'];
	$data['rating']       = isset( $data['rating'] ) ? round( (float) $data['rating'], 1 ) : $defaults['rating'];
	$data['count']        = isset( $data['count'] ) ? max( 0, (int) $data['count'] ) : 0;
	$data['url']          = isset( $data['url'] ) ? esc_url_raw( (string) $data['url'] ) : '';

	if ( $data['rating'] < 0 ) {
		$data['rating'] = 0.0;
	}
	if ( $data['rating'] > 5 ) {
		$data['rating'] = 5.0;
	}

	return $data;
}

/**
 * Whether rating data is complete enough to show.
 *
 * @since 0.9.679
 *
 * @param array|null $data Optional preloaded data.
 * @return bool
 */
function fairflock_google_rating_is_ready( $data = null ) {
	$data = is_array( $data ) ? $data : fairflock_google_rating_data();
	return ! empty( $data['enabled'] )
		&& $data['url'] !== ''
		&& (int) $data['count'] >= 1;
}

/**
 * Whether the floating seal should render on this request.
 *
 * @since 0.9.627
 *
 * @return bool
 */
function fairflock_google_rating_should_render() {
	if ( is_admin() || wp_doing_ajax() || is_feed() ) {
		return false;
	}

	$data = fairflock_google_rating_data();
	if ( ! fairflock_google_rating_is_ready( $data ) || empty( $data['show_seal'] ) ) {
		return false;
	}

	/**
	 * Filter whether the Google rating badge renders.
	 *
	 * @since 0.9.627
	 *
	 * @param bool  $show Whether to show.
	 * @param array $data Badge data.
	 */
	return (bool) apply_filters( 'fairflock_google_rating_should_render', true, $data );
}

/**
 * Whether the product-page trust row should render.
 *
 * @since 0.9.679
 *
 * @return bool
 */
function fairflock_google_rating_should_render_product() {
	if ( is_admin() || wp_doing_ajax() || is_feed() ) {
		return false;
	}
	if ( ! is_singular( 'product' ) ) {
		return false;
	}

	$data = fairflock_google_rating_data();
	if ( ! fairflock_google_rating_is_ready( $data ) || empty( $data['show_product'] ) ) {
		return false;
	}

	/**
	 * Filter whether the product Google trust row renders.
	 *
	 * @since 0.9.679
	 *
	 * @param bool  $show Whether to show.
	 * @param array $data Badge data.
	 */
	return (bool) apply_filters( 'fairflock_google_rating_should_render_product', true, $data );
}

/**
 * Format rating for German locale (4,9).
 *
 * @since 0.9.627
 *
 * @param float $rating Rating 0–5.
 * @return string
 */
function fairflock_google_rating_format( $rating ) {
	return number_format( (float) $rating, 1, ',', '' );
}

/**
 * Inline Google "G" mark (official multicolor) — shipped with the theme.
 *
 * @since 0.9.627
 *
 * @param int $size Pixel size.
 * @return string
 */
function fairflock_google_rating_g_svg( $size = 18 ) {
	$size = max( 12, min( 48, (int) $size ) );
	return '<svg class="ff-google-rating__g" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false"><path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/><path fill="#FF3D00" d="M6.306 14.691l6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/><path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238C29.211 35.091 26.715 36 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/><path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303c-.792 2.237-2.231 4.166-4.087 5.571.001-.001.002-.001.003-.002l6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/></svg>';
}

/**
 * Five stars with partial fill matching the live rating.
 *
 * @since 0.9.627
 *
 * @param float $rating Rating 0–5.
 * @param int   $size   Star pixel size.
 * @return string
 */
function fairflock_google_rating_stars_html( $rating, $size = 13 ) {
	$rating = max( 0, min( 5, (float) $rating ) );
	$size   = max( 10, min( 24, (int) $size ) );
	$star   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>';

	$html = '<span class="ff-google-rating__stars" aria-hidden="true">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$fill = max( 0, min( 1, $rating - ( $i - 1 ) ) );
		$pct  = (int) round( $fill * 100 );
		$html .= '<span class="ff-google-rating__star">';
		$html .= '<span class="ff-google-rating__star-empty">' . $star . '</span>';
		$html .= '<span class="ff-google-rating__star-fill" style="width:' . $pct . '%">' . $star . '</span>';
		$html .= '</span>';
	}
	$html .= '</span>';

	return $html;
}

/**
 * Shared aria label for Google rating links.
 *
 * @since 0.9.679
 *
 * @param array $data Rating data.
 * @return string
 */
function fairflock_google_rating_aria_label( $data ) {
	$label = fairflock_google_rating_format( $data['rating'] );
	$count_label = sprintf(
		/* translators: %s: review count */
		_n( '%s Bewertung', '%s Bewertungen', (int) $data['count'], 'fairflock' ),
		number_format_i18n( (int) $data['count'] )
	);

	return sprintf(
		/* translators: 1: business name, 2: rating, 3: review count */
		__( '%1$s: %2$s von 5 Sternen bei Google (%3$s). Bewertungen auf Google Maps öffnen.', 'fairflock' ),
		$data['name'],
		$label,
		$count_label
	);
}

/**
 * Print the fixed badge in the footer.
 *
 * @since 0.9.627
 *
 * @return void
 */
function fairflock_google_rating_render() {
	if ( ! fairflock_google_rating_should_render() ) {
		return;
	}

	$data  = fairflock_google_rating_data();
	$label = fairflock_google_rating_format( $data['rating'] );
	$aria  = fairflock_google_rating_aria_label( $data );
	?>
	<a
		class="ff-google-rating"
		href="<?php echo esc_url( $data['url'] ); ?>"
		target="_blank"
		rel="noopener noreferrer"
		aria-label="<?php echo esc_attr( $aria ); ?>"
	>
		<span class="ff-google-rating__seal" aria-hidden="true">
			<span class="ff-google-rating__logo">
				<?php echo fairflock_google_rating_g_svg( 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			</span>
			<span class="ff-google-rating__score"><?php echo esc_html( $label ); ?></span>
			<?php echo fairflock_google_rating_stars_html( $data['rating'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG + escaped width. ?>
			<span class="ff-google-rating__count"><?php echo esc_html( number_format_i18n( (int) $data['count'] ) ); ?></span>
		</span>
	</a>
	<?php
}
add_action( 'wp_footer', 'fairflock_google_rating_render', 20 );

/**
 * Inline product-page trust row (same settings as the floating seal).
 *
 * @since 0.9.679
 *
 * @return string
 */
function fairflock_google_rating_product_markup() {
	if ( ! empty( $GLOBALS['fairflock_google_trust_printed'] ) ) {
		return '';
	}
	if ( ! fairflock_google_rating_should_render_product() ) {
		return '';
	}

	$data  = fairflock_google_rating_data();
	$label = fairflock_google_rating_format( $data['rating'] );
	$aria  = fairflock_google_rating_aria_label( $data );
	$text  = sprintf(
		/* translators: 1: rating e.g. 4,9, 2: review count */
		__( '%1$s · %2$s Bewertungen auf Google', 'fairflock' ),
		$label,
		number_format_i18n( (int) $data['count'] )
	);

	$html  = '<a class="ff-product-google-trust" href="' . esc_url( $data['url'] ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $aria ) . '">';
	$html .= '<span class="ff-product-google-trust__logo" aria-hidden="true">' . fairflock_google_rating_g_svg( 16 ) . '</span>';
	$html .= fairflock_google_rating_stars_html( $data['rating'], 12 );
	$html .= '<span class="ff-product-google-trust__text">' . esc_html( $text ) . '</span>';
	$html .= '</a>';

	$GLOBALS['fairflock_google_trust_printed'] = true;

	return $html;
}

/**
 * Append Google trust row after the single-product add-to-cart form.
 *
 * @since 0.9.679
 *
 * @param string               $content Rendered HTML.
 * @param array<string, mixed> $block   Parsed block.
 * @return string
 */
function fairflock_google_rating_after_add_to_cart( $content, $block ) {
	$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	if ( 'woocommerce/add-to-cart-form' !== $name ) {
		return $content;
	}
	if ( ! is_singular( 'product' ) || ! is_string( $content ) || '' === $content ) {
		return $content;
	}
	if ( str_contains( $content, 'ff-product-google-trust' ) ) {
		return $content;
	}

	$trust = fairflock_google_rating_product_markup();
	if ( '' === $trust ) {
		return $content;
	}

	return $content . $trust;
}
add_filter( 'render_block', 'fairflock_google_rating_after_add_to_cart', 28, 2 );

/**
 * Classic (non-block) add-to-cart form: trust row under the button.
 *
 * @since 0.9.679
 *
 * @return void
 */
function fairflock_google_rating_after_add_to_cart_button() {
	if ( ! is_singular( 'product' ) ) {
		return;
	}
	echo fairflock_google_rating_product_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup builder escapes.
}
add_action( 'woocommerce_after_add_to_cart_button', 'fairflock_google_rating_after_add_to_cart_button', 20 );
