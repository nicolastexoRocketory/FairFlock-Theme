<?php
/**
 * Fixed bottom-left Google rating badge (FairFlock GmbH).
 *
 * @package FairFlock
 * @since 0.9.627
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Live Google Business Profile stats for FairFlock GmbH (Bünde).
 *
 * Sourced from the public Google listing (also mirrored on ProvenExpert
 * as “155 Bewertungen auf Google Maps”, score 4.9). Override via filter
 * when the listing changes.
 *
 * @since 0.9.627
 *
 * @return array{
 *   enabled: bool,
 *   name: string,
 *   rating: float,
 *   count: int,
 *   url: string
 * }
 */
function fairflock_google_rating_data() {
	$data = array(
		'enabled' => true,
		'name'    => 'FairFlock GmbH',
		'rating'  => 4.9,
		'count'   => 155,
		// Google Maps place via CID (Dünner Str. 12-14, 32257 Bünde).
		'url'     => 'https://www.google.com/maps?cid=10396167277008433310',
	);

	/**
	 * Filter Google rating badge data.
	 *
	 * @since 0.9.627
	 *
	 * @param array $data Badge data.
	 */
	$data = apply_filters( 'fairflock_google_rating_data', $data );

	$data['enabled'] = ! empty( $data['enabled'] );
	$data['name']    = isset( $data['name'] ) ? (string) $data['name'] : 'FairFlock GmbH';
	$data['rating']  = isset( $data['rating'] ) ? round( (float) $data['rating'], 1 ) : 4.9;
	$data['count']   = isset( $data['count'] ) ? max( 0, (int) $data['count'] ) : 0;
	$data['url']     = isset( $data['url'] ) ? esc_url_raw( (string) $data['url'] ) : '';

	if ( $data['rating'] < 0 ) {
		$data['rating'] = 0.0;
	}
	if ( $data['rating'] > 5 ) {
		$data['rating'] = 5.0;
	}

	return $data;
}

/**
 * Whether the badge should render on this request.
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
	if ( ! $data['enabled'] || $data['url'] === '' || $data['count'] < 1 ) {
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
 * Format rating for German locale (4,9).
 *
 * @since 0.9.627
 *
 * @param float $rating Rating 0–5.
 * @return string
 */
function fairflock_google_rating_format( $rating ) {
	$formatted = number_format( (float) $rating, 1, ',', '' );
	return $formatted;
}

/**
 * Inline Google "G" mark (official multicolor).
 *
 * @since 0.9.627
 *
 * @return string
 */
function fairflock_google_rating_g_svg() {
	return '<svg class="ff-google-rating__g" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="22" height="22" aria-hidden="true" focusable="false"><path fill="#FFC107" d="M43.611 20.083H42V20H24v8h11.303c-1.649 4.657-6.08 8-11.303 8-6.627 0-12-5.373-12-12s5.373-12 12-12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 12.955 4 4 12.955 4 24s8.955 20 20 20 20-8.955 20-20c0-1.341-.138-2.65-.389-3.917z"/><path fill="#FF3D00" d="M6.306 14.691l6.571 4.819C14.655 15.108 18.961 12 24 12c3.059 0 5.842 1.154 7.961 3.039l5.657-5.657C34.046 6.053 29.268 4 24 4 16.318 4 9.656 8.337 6.306 14.691z"/><path fill="#4CAF50" d="M24 44c5.166 0 9.86-1.977 13.409-5.192l-6.19-5.238C29.211 35.091 26.715 36 24 36c-5.202 0-9.619-3.317-11.283-7.946l-6.522 5.025C9.505 39.556 16.227 44 24 44z"/><path fill="#1976D2" d="M43.611 20.083H42V20H24v8h11.303c-.792 2.237-2.231 4.166-4.087 5.571.001-.001.002-.001.003-.002l6.19 5.238C36.971 39.205 44 34 44 24c0-1.341-.138-2.65-.389-3.917z"/></svg>';
}

/**
 * Five stars with partial fill matching the live rating.
 *
 * @since 0.9.627
 *
 * @param float $rating Rating 0–5.
 * @return string
 */
function fairflock_google_rating_stars_html( $rating ) {
	$rating = max( 0, min( 5, (float) $rating ) );
	$star   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>';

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

	$data     = fairflock_google_rating_data();
	$rating   = $data['rating'];
	$count    = $data['count'];
	$label    = fairflock_google_rating_format( $rating );
	/* translators: %s: review count */
	$count_label = sprintf(
		_n( '%s Bewertung', '%s Bewertungen', $count, 'fairflock' ),
		number_format_i18n( $count )
	);

	$aria = sprintf(
		/* translators: 1: business name, 2: rating, 3: review count */
		__( '%1$s: %2$s von 5 Sternen bei Google (%3$s). Bewertungen auf Google Maps öffnen.', 'fairflock' ),
		$data['name'],
		$label,
		$count_label
	);
	?>
	<a
		class="ff-google-rating"
		href="<?php echo esc_url( $data['url'] ); ?>"
		target="_blank"
		rel="noopener noreferrer"
		aria-label="<?php echo esc_attr( $aria ); ?>"
	>
		<span class="ff-google-rating__logo">
			<?php echo fairflock_google_rating_g_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
		</span>
		<span class="ff-google-rating__body">
			<span class="ff-google-rating__row">
				<?php echo fairflock_google_rating_stars_html( $rating ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG + escaped width. ?>
				<span class="ff-google-rating__score"><?php echo esc_html( $label ); ?></span>
			</span>
			<span class="ff-google-rating__meta">
				<span class="ff-google-rating__name"><?php echo esc_html( $data['name'] ); ?></span>
				<span class="ff-google-rating__sep" aria-hidden="true">·</span>
				<span class="ff-google-rating__count"><?php echo esc_html( $count_label ); ?></span>
			</span>
			<span class="ff-google-rating__source"><?php echo esc_html__( 'Google Bewertungen', 'fairflock' ); ?></span>
		</span>
	</a>
	<?php
}
add_action( 'wp_footer', 'fairflock_google_rating_render', 20 );
