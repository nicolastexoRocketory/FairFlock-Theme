<?php
/**
 * Countdown pop-up (FairFlock → Pop-up).
 *
 * @package FairFlock
 * @since 0.9.507
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default (placeholder) pop-up settings.
 *
 * @since 0.9.507
 *
 * @return array<string, string>
 */
function fairflock_popup_defaults() {
	return array(
		'enabled'   => '',
		'tippspiel' => '',
		'title'     => __( 'Vorfreude: Viel Spaß beim Spiel und unserer Mannschaft viel Erfolg!', 'fairflock' ),
		'text'      => __( 'Nur noch so lange, bis der Ball wieder fliegt – dann heißt es Anwurf! Trikot an, Stimme ölen und gemeinsam die Daumen drücken.', 'fairflock' ),
		'end'       => '',
		'done_text' => __( 'Anwurf! Jetzt geht’s los – wir drücken die Daumen.', 'fairflock' ),
		'cta_label' => __( 'Zum Fan-Shop', 'fairflock' ),
		'cta_url'   => '',
		'delay'     => '0',
		'frequency' => 'day',
		'after_end' => 'hide',
		'surface'   => '#111418',
		'accent'    => '#c8102e',
		'ink'       => '#ffffff',
		'plain'      => '',
		'cta_bg'     => '',
		'cta_ink'    => '',
		'cta2_label' => '',
		'cta2_url'   => '',
		'cta2_bg'    => '',
		'cta2_ink'   => '',
		'generation' => '0',
	);
}

/**
 * Tippspiel-Inhalt für Pop-up und Account-Teaser.
 *
 * @since 0.9.713
 *
 * @return array{title:string,text:string,done_text:string,cta_label:string,cta_url:string}
 */
function fairflock_popup_tippspiel_content() {
	return array(
		'title'     => __( 'Nimm jetzt am Tippspiel teil!', 'fairflock' ),
		'text'      => __( 'Tipp die HEIM WM 27 Spiele, sammle Punkte mit deinem Verein und sichere dir deine Belohnung.', 'fairflock' ),
		'done_text' => __( 'Das Tippspiel läuft – jetzt mitmachen und tippen!', 'fairflock' ),
		'cta_label' => __( 'Zum Tippspiel', 'fairflock' ),
		'cta_url'   => fairflock_popup_tippspiel_url(),
	);
}

/**
 * URL des Tippspiel-Konto-Endpunkts.
 *
 * @since 0.9.713
 *
 * @return string
 */
function fairflock_popup_tippspiel_url() {
	if ( class_exists( 'AH_Hwm27_Tippspiel_App', false ) ) {
		$url = AH_Hwm27_Tippspiel_App::public_page_url();
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}

	if ( function_exists( 'wc_get_account_endpoint_url' ) ) {
		$url = wc_get_account_endpoint_url( 'tippspiel' );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}

	$account = function_exists( 'fairflock_get_account_url' )
		? fairflock_get_account_url()
		: home_url( '/mein-konto/' );

	return trailingslashit( $account ) . 'tippspiel/';
}

/**
 * Ob das Pop-up im Tippspiel-Modus läuft.
 *
 * @since 0.9.713
 *
 * @return bool
 */
function fairflock_popup_is_tippspiel_mode() {
	$s = fairflock_popup_settings();
	return '1' === ( $s['tippspiel'] ?? '' );
}

/**
 * Display frequency choices.
 *
 * @since 0.9.507
 *
 * @return array<string, string>
 */
function fairflock_popup_frequency_choices() {
	return array(
		'session' => __( 'Einmal pro Browser-Sitzung', 'fairflock' ),
		'day'     => __( 'Höchstens einmal pro Tag', 'fairflock' ),
		'week'    => __( 'Höchstens einmal pro Woche', 'fairflock' ),
		'always'  => __( 'Bei jedem Seitenaufruf (nur zum Testen)', 'fairflock' ),
	);
}

/**
 * Behaviour once the countdown has ended.
 *
 * @since 0.9.507
 *
 * @return array<string, string>
 */
function fairflock_popup_after_end_choices() {
	return array(
		'hide' => __( 'Pop-up nicht mehr anzeigen', 'fairflock' ),
		'show' => __( 'Weiter anzeigen mit Abschluss-Text', 'fairflock' ),
	);
}

/**
 * Saved settings merged over defaults.
 *
 * @since 0.9.507
 *
 * @return array<string, string>
 */
function fairflock_popup_settings() {
	$saved = get_option( 'fairflock_popup', array() );
	$saved = is_array( $saved ) ? $saved : array();
	return array_merge( fairflock_popup_defaults(), array_map( 'strval', $saved ) );
}

/**
 * Seen-token generation. Incremented when an admin resets the pop-up for all visitors.
 *
 * @since 0.9.757
 *
 * @param array<string,string>|null $s Settings.
 * @return int
 */
function fairflock_popup_generation( $s = null ) {
	$s = is_array( $s ) ? $s : fairflock_popup_settings();
	return max( 0, (int) ( $s['generation'] ?? 0 ) );
}

/**
 * Sanitizes a pop-up hex color or returns default.
 *
 * @since 0.9.512
 *
 * @param string $color   Raw.
 * @param string $fallback Fallback hex.
 * @return string
 */
function fairflock_popup_color( $color, $fallback ) {
	$clean = function_exists( 'fairflock_sanitize_hex_color' )
		? fairflock_sanitize_hex_color( (string) $color )
		: '';
	if ( '' === $clean && function_exists( 'sanitize_hex_color' ) ) {
		$tmp = sanitize_hex_color( (string) $color );
		$clean = is_string( $tmp ) ? $tmp : '';
	}
	return '' !== $clean ? $clean : $fallback;
}

/**
 * Design colors for the pop-up (FairFlock → Pop-up).
 *
 * @since 0.9.512
 *
 * @return array{surface:string,accent:string,ink:string}
 */
function fairflock_popup_design_colors() {
	$s = fairflock_popup_settings();
	$d = fairflock_popup_defaults();
	return array(
		'surface' => fairflock_popup_color( $s['surface'] ?? '', $d['surface'] ),
		'accent'  => fairflock_popup_color( $s['accent'] ?? '', $d['accent'] ),
		'ink'     => fairflock_popup_color( $s['ink'] ?? '', $d['ink'] ),
	);
}

/**
 * Inline CSS variables for pop-up design colors.
 *
 * @since 0.9.512
 *
 * @return string
 */
function fairflock_popup_design_css() {
	$c = fairflock_popup_design_colors();
	return fairflock_popup_button_css() . sprintf(
		'.ff-popup{--pp-surface:%1$s;--pp-accent:%2$s;--pp-ink:%3$s;--pp-ink-2:color-mix(in srgb,%3$s 72%%, transparent);--pp-tile:color-mix(in srgb,%3$s 10%%, transparent);--pp-tile-solid:color-mix(in srgb,%3$s 9%%, %1$s);--pp-line:color-mix(in srgb,%3$s 16%%, transparent);}',
		esc_attr( $c['surface'] ),
		esc_attr( $c['accent'] ),
		esc_attr( $c['ink'] )
	);
}

/**
 * Inline CSS variables for the button colors. Empty colors keep the popup.css defaults.
 *
 * @since 0.9.755
 *
 * @return string
 */
function fairflock_popup_button_css() {
	$s    = fairflock_popup_settings();
	$vars = '';
	foreach ( array(
		'cta_bg'   => '--pp-cta-bg',
		'cta_ink'  => '--pp-cta-ink',
		'cta2_bg'  => '--pp-cta2-bg',
		'cta2_ink' => '--pp-cta2-ink',
	) as $key => $var ) {
		$color = fairflock_popup_color( $s[ $key ], '' );
		if ( '' === $color ) {
			continue;
		}
		$vars .= $var . ':' . $color . ';';
		if ( 'cta2_bg' === $key ) {
			$vars .= '--pp-cta2-line:transparent;';
		}
	}
	return '' !== $vars ? '.ff-popup{' . $vars . '}' : '';
}

/**
 * Normalizes a datetime-local value to "Y-m-d\TH:i" (site timezone).
 *
 * Browsers often submit seconds ("…T18:00:00"); we accept that and trim it.
 *
 * @since 0.9.510
 *
 * @param string $raw Raw form value.
 * @return string Empty string if invalid.
 */
function fairflock_popup_normalize_end( $raw ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	$raw = str_replace( ' ', 'T', $raw );
	if ( preg_match( '/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})(?::\d{2})?$/', $raw, $m ) ) {
		return $m[1] . 'T' . $m[2];
	}
	return '';
}

/**
 * Countdown end as Unix timestamp (site timezone), 0 if unset/invalid.
 *
 * @since 0.9.507
 *
 * @param string $local Local datetime "Y-m-d\TH:i" (seconds optional).
 * @return int
 */
function fairflock_popup_end_timestamp( $local ) {
	$local = fairflock_popup_normalize_end( $local );
	if ( '' === $local ) {
		return 0;
	}
	$date = date_create_immutable_from_format( 'Y-m-d\TH:i', $local, wp_timezone() );
	return $date ? $date->getTimestamp() : 0;
}

/**
 * Whether an admin preview was requested (?ff_popup_preview=1).
 *
 * @since 0.9.507
 *
 * @return bool
 */
function fairflock_popup_is_preview() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview flag.
	return ! empty( $_GET['ff_popup_preview'] ) && current_user_can( 'manage_options' );
}

/**
 * Whether the pop-up should render on this request.
 *
 * @since 0.9.507
 *
 * @return bool
 */
function fairflock_popup_should_render() {
	if ( is_admin() || wp_doing_ajax() || is_feed() || is_embed() ) {
		return false;
	}
	if ( fairflock_popup_is_preview() ) {
		return true;
	}

	$s = fairflock_popup_settings();
	if ( '1' !== $s['enabled'] ) {
		return false;
	}
	$end = fairflock_popup_end_timestamp( $s['end'] );
	if ( $end <= 0 ) {
		return false;
	}
	if ( $end <= time() && 'hide' === $s['after_end'] ) {
		return false;
	}
	if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) ) {
		return false;
	}

	/**
	 * Filters whether the countdown pop-up renders on the current page.
	 *
	 * @since 0.9.507
	 *
	 * @param bool $render Render.
	 */
	return (bool) apply_filters( 'fairflock_popup_should_render', true );
}

/**
 * Enqueues pop-up assets when it renders.
 *
 * @since 0.9.507
 *
 * @return void
 */
function fairflock_popup_enqueue() {
	if ( ! fairflock_popup_should_render() ) {
		return;
	}

	wp_enqueue_style(
		'fairflock-popup',
		FAIRFLOCK_URI . '/assets/css/popup.css',
		array(),
		FAIRFLOCK_VERSION
	);
	wp_add_inline_style( 'fairflock-popup', fairflock_popup_design_css() );
	wp_enqueue_script(
		'fairflock-popup',
		FAIRFLOCK_URI . '/assets/js/popup.js',
		array(),
		FAIRFLOCK_VERSION,
		true
	);

	$s   = fairflock_popup_settings();
	$end = fairflock_popup_end_timestamp( $s['end'] );
	if ( $end <= 0 ) {
		$end = time() + WEEK_IN_SECONDS;
	}

	$config = array(
		'end'       => $end * 1000,
		'now'       => time() * 1000,
		'delay'     => fairflock_popup_is_preview() ? 0 : max( 0, (int) $s['delay'] ) * 1000,
		'frequency' => fairflock_popup_is_preview() ? 'always' : $s['frequency'],
		'afterEnd'  => $s['after_end'],
		'key'       => 'ffPopup_' . substr( md5( $s['title'] . '|' . $s['text'] . '|' . $s['end'] ), 0, 10 ),
		'gen'       => fairflock_popup_generation( $s ),
		'genUrl'    => admin_url( 'admin-ajax.php' ),
	);
	wp_add_inline_script( 'fairflock-popup', 'window.fairflockPopup = ' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'fairflock_popup_enqueue', 30 );

/**
 * Live generation for cached HTML (Cloudflare): dismissed visitors still see a reset.
 *
 * @since 0.9.757
 *
 * @return void
 */
function fairflock_popup_ajax_generation() {
	wp_send_json_success( array( 'g' => fairflock_popup_generation() ) );
}
add_action( 'wp_ajax_fairflock_popup_generation', 'fairflock_popup_ajax_generation' );
add_action( 'wp_ajax_nopriv_fairflock_popup_generation', 'fairflock_popup_ajax_generation' );

/**
 * Rotating handball for the pop-up background.
 *
 * Meridian seams scale on X like a globe turning around its vertical axis;
 * equator seam + shading gradient sell the sphere.
 *
 * @since 0.9.508
 *
 * @return string SVG markup.
 */
function fairflock_popup_ball_svg() {
	$meridians = '';
	foreach ( array( 0, 1, 2 ) as $i ) {
		$meridians .= '<ellipse class="ff-ball__meridian" rx="48" ry="48" style="--ff-ball-i:' . $i . '"/>';
	}

	return '<svg class="ff-ball" viewBox="-50 -50 100 100" focusable="false">'
		. '<defs>'
		. '<radialGradient id="ffBallShade" cx="34%" cy="28%" r="78%">'
		. '<stop offset="0" stop-color="#fff" stop-opacity="0.5"/>'
		. '<stop offset="0.42" stop-color="#fff" stop-opacity="0.08"/>'
		. '<stop offset="1" stop-color="#000" stop-opacity="0.6"/>'
		. '</radialGradient>'
		. '<clipPath id="ffBallClip"><circle r="48"/></clipPath>'
		. '</defs>'
		. '<g class="ff-ball__float"><g transform="rotate(-22)">'
		. '<circle class="ff-ball__body" r="48"/>'
		. '<g class="ff-ball__seams" clip-path="url(#ffBallClip)">'
		. '<ellipse class="ff-ball__equator" rx="48" ry="13"/>'
		. $meridians
		. '</g>'
		. '<circle r="48" fill="url(#ffBallShade)"/>'
		. '<circle class="ff-ball__rim" r="47.4"/>'
		. '</g></g>'
		. '</svg>';
}

/**
 * Prints the pop-up markup in the footer.
 *
 * @since 0.9.507
 *
 * @return void
 */
function fairflock_popup_render() {
	if ( ! fairflock_popup_should_render() ) {
		return;
	}

	$s     = fairflock_popup_settings();
	$units = array(
		'days'    => __( 'Tage', 'fairflock' ),
		'hours'   => __( 'Std.', 'fairflock' ),
		'minutes' => __( 'Min.', 'fairflock' ),
		'seconds' => __( 'Sek.', 'fairflock' ),
	);

	$cta_label = trim( (string) $s['cta_label'] );
	$cta_url   = trim( (string) $s['cta_url'] );
	if ( fairflock_popup_is_tippspiel_mode() ) {
		$tip = fairflock_popup_tippspiel_content();
		$cta_url = $tip['cta_url'];
		if ( '' === $cta_label ) {
			$cta_label = $tip['cta_label'];
		}
	}
	$cta2_label = trim( (string) $s['cta2_label'] );
	$cta2_url   = trim( (string) $s['cta2_url'] );
	$has_cta    = '' !== $cta_label && '' !== $cta_url;
	$has_cta2   = '' !== $cta2_label && '' !== $cta2_url;
	?>
	<div class="ff-popup" id="ffPopup" hidden>
		<div class="ff-popup__backdrop" data-ff-popup-close></div>
		<div class="ff-popup__dialog" role="dialog" aria-modal="true" aria-labelledby="ffPopupTitle" aria-describedby="ffPopupText" tabindex="-1">
			<?php if ( '1' !== $s['plain'] ) : ?>
			<div class="ff-popup__bg" aria-hidden="true"><?php echo fairflock_popup_ball_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></div>
			<?php endif; ?>
			<button type="button" class="ff-popup__close" data-ff-popup-close aria-label="<?php esc_attr_e( 'Schließen', 'fairflock' ); ?>">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
			</button>
			<div class="ff-popup__body">
				<h2 class="ff-popup__title" id="ffPopupTitle"><?php echo esc_html( $s['title'] ); ?></h2>
				<p class="ff-popup__text" id="ffPopupText"><?php echo nl2br( esc_html( $s['text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></p>
				<div class="ff-popup__countdown" role="timer" aria-live="off">
					<?php foreach ( $units as $unit => $label ) : ?>
						<div class="ff-popup__unit">
							<span class="ff-popup__num" data-ff-unit="<?php echo esc_attr( $unit ); ?>">00</span>
							<span class="ff-popup__label"><?php echo esc_html( $label ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<p class="ff-popup__done" hidden><?php echo esc_html( $s['done_text'] ); ?></p>
				<?php if ( $has_cta || $has_cta2 ) : ?>
					<div class="ff-popup__actions">
						<?php if ( $has_cta ) : ?>
							<a class="ff-popup__cta" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
						<?php endif; ?>
						<?php if ( $has_cta2 ) : ?>
							<a class="ff-popup__cta ff-popup__cta--2" href="<?php echo esc_url( $cta2_url ); ?>"><?php echo esc_html( $cta2_label ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'fairflock_popup_render', 5 );

/**
 * Account-Dashboard: Tippspiel-Teaser oben.
 *
 * @since 0.9.713
 *
 * @return void
 */
function fairflock_popup_account_teaser() {
	if ( ! fairflock_popup_is_tippspiel_mode() ) {
		return;
	}
	if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}
	if ( class_exists( 'AH_Hwm27_Tippspiel_App', false ) && AH_Hwm27_Tippspiel_App::is_joined() ) {
		return;
	}

	$tip = fairflock_popup_tippspiel_content();
	?>
	<section class="ff-tippspiel-teaser" aria-labelledby="ffTippspielTeaserTitle">
		<div class="ff-tippspiel-teaser__copy">
			<p class="ff-tippspiel-teaser__eyebrow"><?php esc_html_e( 'HEIM WM 27', 'fairflock' ); ?></p>
			<h2 class="ff-tippspiel-teaser__title" id="ffTippspielTeaserTitle"><?php echo esc_html( $tip['title'] ); ?></h2>
			<p class="ff-tippspiel-teaser__text"><?php echo esc_html( $tip['text'] ); ?></p>
		</div>
		<a class="ff-tippspiel-teaser__cta" href="<?php echo esc_url( $tip['cta_url'] ); ?>"><?php echo esc_html( $tip['cta_label'] ); ?></a>
	</section>
	<?php
}

/**
 * Registers the admin page.
 *
 * @since 0.9.507
 *
 * @return void
 */
function fairflock_popup_register_admin_page() {
	add_submenu_page(
		'fairflock-setup',
		__( 'Pop-up', 'fairflock' ),
		__( 'Pop-up', 'fairflock' ),
		'manage_options',
		'fairflock-popup',
		'fairflock_popup_render_admin_page'
	);
}
add_action( 'admin_menu', 'fairflock_popup_register_admin_page', 30 );

/**
 * Color picker + live preview on the Pop-up admin page.
 *
 * @since 0.9.512
 *
 * @param string $hook Admin hook.
 * @return void
 */
function fairflock_popup_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'fairflock-popup' ) ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	$tip = fairflock_popup_tippspiel_content();
	$js  = 'window.fairflockPopupTippspiel = ' . wp_json_encode(
		array(
			'title'     => $tip['title'],
			'text'      => $tip['text'],
			'done_text' => $tip['done_text'],
			'cta_label' => $tip['cta_label'],
			'cta_url'   => $tip['cta_url'],
		)
	) . ';';
	$js .= <<<'JS'
(function ($) {
	function paint() {
		var surface = $("#ffPopupSurface").val() || "#111418";
		var accent = $("#ffPopupAccent").val() || "#c8102e";
		var ink = $("#ffPopupInk").val() || "#ffffff";
		var box = document.getElementById("ffPopupDesignPreview");
		if (!box) return;
		box.style.color = ink;
		var plain = $("#ffPopupPlain").is(":checked");
		box.style.background = plain ? surface : "radial-gradient(120% 80% at 50% 0%," + accent + ", transparent 70%), " + surface;
		var ball = box.querySelector(".ff-popup-admin-preview__ball");
		if (ball) {
			ball.style.background = accent;
			ball.style.display = plain ? "none" : "";
		}
		var b1 = document.getElementById("ffPopupPreviewCta");
		var b2 = document.getElementById("ffPopupPreviewCta2");
		if (b1) {
			b1.textContent = $("#ffPopupCtaLabel").val();
			b1.style.display = b1.textContent ? "" : "none";
			b1.style.background = $("#ffPopupCtaBg").val() || ink;
			b1.style.color = $("#ffPopupCtaInk").val() || surface;
		}
		if (b2) {
			var bg2 = $("#ffPopupCta2Bg").val();
			b2.textContent = $("#ffPopupCta2Label").val();
			b2.style.display = b2.textContent ? "" : "none";
			b2.style.background = bg2 || "transparent";
			b2.style.color = $("#ffPopupCta2Ink").val() || ink;
			b2.style.boxShadow = bg2 ? "none" : "inset 0 0 0 1px currentColor";
		}
	}
	function applyTippspiel() {
		var tip = window.fairflockPopupTippspiel || {};
		if ($("#ffPopupTitle").length) $("#ffPopupTitle").val(tip.title || "");
		if ($("#ffPopupText").length) $("#ffPopupText").val(tip.text || "");
		if ($("#ffPopupDone").length) $("#ffPopupDone").val(tip.done_text || "");
		$('input[name="fairflock_popup[cta_label]"]').val(tip.cta_label || "");
		$('input[name="fairflock_popup[cta_url]"]').val(tip.cta_url || "");
		paint();
	}
	function syncTippspielUi() {
		var on = $("#ffPopupTippspiel").is(":checked");
		$(".ff-popup-tippspiel-note").toggle(on);
		$('input[name="fairflock_popup[cta_url]"]').prop("readonly", on);
	}
	$(function () {
		$(".ff-popup-color").wpColorPicker({
			change: function () { setTimeout(paint, 10); },
			clear: function () { setTimeout(paint, 10); }
		});
		$("#ffPopupTippspiel").on("change", function () {
			if (this.checked) applyTippspiel();
			syncTippspielUi();
		});
		$("#ffPopupPlain").on("change", paint);
		$("#ffPopupCtaLabel, #ffPopupCta2Label").on("input", paint);
		syncTippspielUi();
		paint();
	});
})(jQuery);
JS;
	wp_add_inline_script( 'wp-color-picker', $js );
}
add_action( 'admin_enqueue_scripts', 'fairflock_popup_admin_assets' );

/**
 * Saves pop-up settings.
 *
 * @since 0.9.507
 *
 * @return void
 */
function fairflock_popup_handle_admin_save() {
	if ( ! isset( $_POST['fairflock_popup_save'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'fairflock_popup_settings' );

	$in       = isset( $_POST['fairflock_popup'] ) && is_array( $_POST['fairflock_popup'] ) ? wp_unslash( $_POST['fairflock_popup'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
	$def      = fairflock_popup_defaults();
	$previous = fairflock_popup_settings();

	$end_raw   = isset( $in['end'] ) ? sanitize_text_field( (string) $in['end'] ) : '';
	$end       = fairflock_popup_normalize_end( $end_raw );
	$enabled   = ! empty( $in['enabled'] ) ? '1' : '';
	$tippspiel = ! empty( $in['tippspiel'] ) ? '1' : '';

	$status = '1';
	if ( '1' === $enabled && '' === $end ) {
		$status = 'no_end';
	}

	$frequency = isset( $in['frequency'] ) ? sanitize_key( (string) $in['frequency'] ) : $def['frequency'];
	if ( ! array_key_exists( $frequency, fairflock_popup_frequency_choices() ) ) {
		$frequency = $def['frequency'];
	}
	$after_end = isset( $in['after_end'] ) ? sanitize_key( (string) $in['after_end'] ) : $def['after_end'];
	if ( ! array_key_exists( $after_end, fairflock_popup_after_end_choices() ) ) {
		$after_end = $def['after_end'];
	}

	$title     = isset( $in['title'] ) ? sanitize_text_field( (string) $in['title'] ) : $def['title'];
	$text      = isset( $in['text'] ) ? sanitize_textarea_field( (string) $in['text'] ) : $def['text'];
	$done_text = isset( $in['done_text'] ) ? sanitize_text_field( (string) $in['done_text'] ) : $def['done_text'];
	$cta_label = isset( $in['cta_label'] ) ? sanitize_text_field( (string) $in['cta_label'] ) : '';
	$cta_url   = isset( $in['cta_url'] ) ? esc_url_raw( (string) $in['cta_url'] ) : '';

	if ( '1' === $tippspiel ) {
		$tip      = fairflock_popup_tippspiel_content();
		$previous = fairflock_popup_settings();
		$just_on  = '1' !== ( $previous['tippspiel'] ?? '' );
		if ( $just_on ) {
			$title     = $tip['title'];
			$text      = $tip['text'];
			$done_text = $tip['done_text'];
			$cta_label = $tip['cta_label'];
		} else {
			if ( '' === $title ) {
				$title = $tip['title'];
			}
			if ( '' === $text ) {
				$text = $tip['text'];
			}
			if ( '' === $done_text ) {
				$done_text = $tip['done_text'];
			}
			if ( '' === $cta_label ) {
				$cta_label = $tip['cta_label'];
			}
		}
		$cta_url = $tip['cta_url'];
	}

	$settings = array(
		'enabled'   => $enabled,
		'tippspiel' => $tippspiel,
		'title'     => $title,
		'text'      => $text,
		'end'       => $end,
		'done_text' => $done_text,
		'cta_label' => $cta_label,
		'cta_url'   => $cta_url,
		'delay'     => (string) min( 60, max( 0, isset( $in['delay'] ) ? (int) $in['delay'] : 0 ) ),
		'frequency' => $frequency,
		'after_end' => $after_end,
		'surface'   => fairflock_popup_color( isset( $in['surface'] ) ? (string) $in['surface'] : '', $def['surface'] ),
		'accent'    => fairflock_popup_color( isset( $in['accent'] ) ? (string) $in['accent'] : '', $def['accent'] ),
		'ink'       => fairflock_popup_color( isset( $in['ink'] ) ? (string) $in['ink'] : '', $def['ink'] ),
		'plain'      => ! empty( $in['plain'] ) ? '1' : '',
		'cta_bg'     => fairflock_popup_color( isset( $in['cta_bg'] ) ? (string) $in['cta_bg'] : '', '' ),
		'cta_ink'    => fairflock_popup_color( isset( $in['cta_ink'] ) ? (string) $in['cta_ink'] : '', '' ),
		'cta2_label' => isset( $in['cta2_label'] ) ? sanitize_text_field( (string) $in['cta2_label'] ) : '',
		'cta2_url'   => isset( $in['cta2_url'] ) ? esc_url_raw( (string) $in['cta2_url'] ) : '',
		'cta2_bg'    => fairflock_popup_color( isset( $in['cta2_bg'] ) ? (string) $in['cta2_bg'] : '', '' ),
		'cta2_ink'   => fairflock_popup_color( isset( $in['cta2_ink'] ) ? (string) $in['cta2_ink'] : '', '' ),
		'generation' => (string) fairflock_popup_generation( $previous ),
	);
	update_option( 'fairflock_popup', $settings, false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'fairflock-popup',
				'updated' => $status,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'fairflock_popup_handle_admin_save' );

/**
 * Resets the pop-up so every visitor sees it again (new seen-token generation).
 *
 * @since 0.9.757
 *
 * @return void
 */
function fairflock_popup_handle_admin_reset() {
	if ( ! isset( $_POST['fairflock_popup_reset'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'fairflock_popup_reset' );

	$s                 = fairflock_popup_settings();
	$s['generation']   = (string) ( fairflock_popup_generation( $s ) + 1 );
	update_option( 'fairflock_popup', $s, false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'fairflock-popup',
				'updated' => 'reset',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'fairflock_popup_handle_admin_reset' );

/**
 * Renders the admin page.
 *
 * @since 0.9.507
 *
 * @return void
 */
function fairflock_popup_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$s       = fairflock_popup_settings();
	$design  = fairflock_popup_design_colors();
	$s       = array_merge( $s, $design );
	$end     = fairflock_popup_end_timestamp( $s['end'] );
	$preview = add_query_arg( 'ff_popup_preview', '1', home_url( '/' ) );
	$updated = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( (string) $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$name    = static function ( $key ) {
		return 'fairflock_popup[' . $key . ']';
	};

	$live = false;
	$why  = '';
	if ( '1' !== $s['enabled'] ) {
		$why = __( 'Noch nicht aktiv — Haken bei „Pop-up auf der Website anzeigen“ setzen.', 'fairflock' );
	} elseif ( $end <= 0 ) {
		$why = __( 'Kein gültiges Enddatum — ohne Datum erscheint das Pop-up nicht. Bitte Datum/Uhrzeit setzen und speichern.', 'fairflock' );
	} elseif ( $end <= time() && 'hide' === $s['after_end'] ) {
		$why = __( 'Das Enddatum liegt in der Vergangenheit und „Nach Ablauf“ ist auf Ausblenden gestellt.', 'fairflock' );
	} else {
		$live = true;
		$why  = __( 'Bereit: Auf Shop-Seiten (nicht Warenkorb/Kasse/Konto) wird das Pop-up ausgeliefert. Wer es schon geschlossen hat, sieht es je nach Häufigkeit erst wieder später — zum Testen „Bei jedem Seitenaufruf“ wählen oder Vorschau nutzen.', 'fairflock' );
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Pop-up mit Countdown', 'fairflock' ); ?></h1>
		<?php if ( '1' === $updated ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Einstellungen gespeichert.', 'fairflock' ); ?></p></div>
		<?php elseif ( 'reset' === $updated ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pop-up zurückgesetzt. Alle Besucher sehen es beim nächsten Seitenaufruf wieder, auch wer es schon geschlossen hat.', 'fairflock' ); ?></p></div>
		<?php elseif ( 'no_end' === $updated ) : ?>
			<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Gespeichert, aber ohne gültiges Enddatum. Das Pop-up bleibt deshalb unsichtbar, bis Datum und Uhrzeit gesetzt sind.', 'fairflock' ); ?></p></div>
		<?php endif; ?>

		<div class="notice <?php echo $live ? 'notice-success' : 'notice-warning'; ?>" style="padding:12px 16px;">
			<p style="margin:0 0 6px;"><strong><?php echo $live ? esc_html__( 'Status: sichtbar für Besucher', 'fairflock' ) : esc_html__( 'Status: wird aktuell nicht angezeigt', 'fairflock' ); ?></strong></p>
			<p style="margin:0;"><?php echo esc_html( $why ); ?></p>
			<?php if ( $end > 0 ) : ?>
				<p style="margin:8px 0 0;color:#50575e;">
					<?php
					printf(
						/* translators: %s: formatted local datetime */
						esc_html__( 'Gespeichertes Ende: %s', 'fairflock' ),
						esc_html( wp_date( 'd.m.Y H:i', $end ) )
					);
					?>
				</p>
			<?php endif; ?>
		</div>

		<p><?php esc_html_e( 'Zeigt Besuchern ein Pop-up mit Countdown bis zum eingestellten Zeitpunkt (z. B. dem nächsten Anwurf). Warenkorb, Kasse und Kundenkonto bleiben frei.', 'fairflock' ); ?></p>
		<p>
			<a class="button" href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Vorschau öffnen', 'fairflock' ); ?></a>
			<span class="description"><?php esc_html_e( 'Nur für Admins sichtbar — zeigt das Pop-up sofort, auch wenn es deaktiviert ist.', 'fairflock' ); ?></span>
		</p>
		<form method="post" action="" style="margin:0 0 1.5em;">
			<?php wp_nonce_field( 'fairflock_popup_reset' ); ?>
			<?php
			submit_button(
				__( 'Pop-up zurücksetzen', 'fairflock' ),
				'secondary',
				'fairflock_popup_reset',
				false,
				array(
					'onclick' => 'return confirm(' . wp_json_encode( __( 'Pop-up für alle Besucher zurücksetzen? Wer es schon geschlossen hat, sieht es beim nächsten Besuch wieder.', 'fairflock' ) ) . ');',
				)
			);
			?>
			<p class="description" style="display:inline;margin-left:8px;"><?php esc_html_e( 'Setzt die „schon gesehen“-Marke zurück. Inhalt und Einstellungen bleiben unverändert.', 'fairflock' ); ?></p>
		</form>

		<form method="post" action="">
			<?php wp_nonce_field( 'fairflock_popup_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Aktiv', 'fairflock' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name( 'enabled' ) ); ?>" value="1" <?php checked( '1', $s['enabled'] ); ?> />
							<?php esc_html_e( 'Pop-up auf der Website anzeigen', 'fairflock' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tippspiel', 'fairflock' ); ?></th>
					<td>
						<label>
							<input type="checkbox" id="ffPopupTippspiel" name="<?php echo esc_attr( $name( 'tippspiel' ) ); ?>" value="1" <?php checked( '1', $s['tippspiel'] ?? '' ); ?> />
							<?php esc_html_e( 'Pop-up für das Tippspiel nutzen', 'fairflock' ); ?>
						</label>
						<p class="description ff-popup-tippspiel-note"<?php echo '1' === ( $s['tippspiel'] ?? '' ) ? '' : ' style="display:none"'; ?>>
							<?php esc_html_e( 'Titel, Text und Button werden aufs Tippspiel gesetzt. Der Button führt immer zu Mein Konto → Tippspiel. Zusätzlich erscheint im Account-Dashboard der Teaser „Nimm jetzt am Tippspiel teil!“.', 'fairflock' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ffPopupEnd"><?php esc_html_e( 'Countdown endet am', 'fairflock' ); ?></label></th>
					<td>
						<input type="datetime-local" id="ffPopupEnd" name="<?php echo esc_attr( $name( 'end' ) ); ?>" value="<?php echo esc_attr( fairflock_popup_normalize_end( $s['end'] ) ); ?>" step="60" />
						<p class="description">
							<?php
							printf(
								/* translators: %s: timezone name */
								esc_html__( 'Zeitzone der Website: %s. Ohne Datum wird das Pop-up nicht angezeigt.', 'fairflock' ),
								esc_html( wp_timezone_string() )
							);
							if ( $end > 0 && $end <= time() ) {
								echo ' <strong>' . esc_html__( 'Dieser Zeitpunkt liegt in der Vergangenheit.', 'fairflock' ) . '</strong>';
							}
							?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ffPopupTitle"><?php esc_html_e( 'Titel', 'fairflock' ); ?></label></th>
					<td><input type="text" class="large-text" id="ffPopupTitle" name="<?php echo esc_attr( $name( 'title' ) ); ?>" value="<?php echo esc_attr( $s['title'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="ffPopupText"><?php esc_html_e( 'Text', 'fairflock' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="3" id="ffPopupText" name="<?php echo esc_attr( $name( 'text' ) ); ?>"><?php echo esc_textarea( $s['text'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Steht über dem Countdown.', 'fairflock' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ffPopupDone"><?php esc_html_e( 'Text nach Ablauf', 'fairflock' ); ?></label></th>
					<td>
						<input type="text" class="large-text" id="ffPopupDone" name="<?php echo esc_attr( $name( 'done_text' ) ); ?>" value="<?php echo esc_attr( $s['done_text'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Ersetzt den Countdown, sobald er bei 0 ist.', 'fairflock' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Nach Ablauf', 'fairflock' ); ?></th>
					<td>
						<?php foreach ( fairflock_popup_after_end_choices() as $key => $label ) : ?>
							<label style="display:block;margin-bottom:6px;">
								<input type="radio" name="<?php echo esc_attr( $name( 'after_end' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['after_end'], $key ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Button 1 (optional)', 'fairflock' ); ?></th>
					<td>
						<input type="text" class="regular-text" id="ffPopupCtaLabel" name="<?php echo esc_attr( $name( 'cta_label' ) ); ?>" value="<?php echo esc_attr( $s['cta_label'] ); ?>" placeholder="<?php esc_attr_e( 'Beschriftung', 'fairflock' ); ?>" aria-label="<?php esc_attr_e( 'Button 1: Beschriftung', 'fairflock' ); ?>" />
						<input type="url" class="regular-text" name="<?php echo esc_attr( $name( 'cta_url' ) ); ?>" value="<?php echo esc_attr( $s['cta_url'] ); ?>" placeholder="https://" aria-label="<?php esc_attr_e( 'Button 1: Link', 'fairflock' ); ?>" />
						<div style="display:flex;flex-wrap:wrap;gap:16px 24px;align-items:flex-start;margin:12px 0 0;">
							<div>
								<label for="ffPopupCtaBg" style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Buttonfarbe', 'fairflock' ); ?></label>
								<input type="text" class="ff-popup-color" id="ffPopupCtaBg" name="<?php echo esc_attr( $name( 'cta_bg' ) ); ?>" value="<?php echo esc_attr( $s['cta_bg'] ); ?>" />
							</div>
							<div>
								<label for="ffPopupCtaInk" style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Textfarbe', 'fairflock' ); ?></label>
								<input type="text" class="ff-popup-color" id="ffPopupCtaInk" name="<?php echo esc_attr( $name( 'cta_ink' ) ); ?>" value="<?php echo esc_attr( $s['cta_ink'] ); ?>" />
							</div>
						</div>
						<p class="description"><?php esc_html_e( 'Nur sichtbar, wenn Beschriftung und Link gesetzt sind. Leere Farben richten sich nach dem Design unten.', 'fairflock' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Button 2 (optional)', 'fairflock' ); ?></th>
					<td>
						<input type="text" class="regular-text" id="ffPopupCta2Label" name="<?php echo esc_attr( $name( 'cta2_label' ) ); ?>" value="<?php echo esc_attr( $s['cta2_label'] ); ?>" placeholder="<?php esc_attr_e( 'Beschriftung', 'fairflock' ); ?>" aria-label="<?php esc_attr_e( 'Button 2: Beschriftung', 'fairflock' ); ?>" />
						<input type="url" class="regular-text" name="<?php echo esc_attr( $name( 'cta2_url' ) ); ?>" value="<?php echo esc_attr( $s['cta2_url'] ); ?>" placeholder="https://" aria-label="<?php esc_attr_e( 'Button 2: Link', 'fairflock' ); ?>" />
						<div style="display:flex;flex-wrap:wrap;gap:16px 24px;align-items:flex-start;margin:12px 0 0;">
							<div>
								<label for="ffPopupCta2Bg" style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Buttonfarbe', 'fairflock' ); ?></label>
								<input type="text" class="ff-popup-color" id="ffPopupCta2Bg" name="<?php echo esc_attr( $name( 'cta2_bg' ) ); ?>" value="<?php echo esc_attr( $s['cta2_bg'] ); ?>" />
							</div>
							<div>
								<label for="ffPopupCta2Ink" style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Textfarbe', 'fairflock' ); ?></label>
								<input type="text" class="ff-popup-color" id="ffPopupCta2Ink" name="<?php echo esc_attr( $name( 'cta2_ink' ) ); ?>" value="<?php echo esc_attr( $s['cta2_ink'] ); ?>" />
							</div>
						</div>
						<p class="description"><?php esc_html_e( 'Nur sichtbar, wenn Beschriftung und Link gesetzt sind. Leere Farben richten sich nach dem Design unten.', 'fairflock' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Design', 'fairflock' ); ?></th>
					<td>
						<div id="ffPopupDesignPreview" class="ff-popup-admin-preview" style="position:relative;overflow:hidden;max-width:360px;margin:0 0 16px;padding:28px 24px;border-radius:16px;color:#fff;background:#111418;box-shadow:0 12px 32px rgba(0,0,0,.28);">
							<span class="ff-popup-admin-preview__ball" style="position:absolute;right:-28px;bottom:-36px;width:120px;height:120px;border-radius:50%;opacity:.35;"></span>
							<strong style="position:relative;display:block;margin:0 0 8px;font-size:1.05rem;line-height:1.25;"><?php echo esc_html( $s['title'] ); ?></strong>
							<span style="position:relative;display:block;opacity:.75;font-size:13px;line-height:1.45;"><?php echo esc_html( wp_html_excerpt( $s['text'], 90, '…' ) ); ?></span>
							<div style="position:relative;display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:16px;">
								<?php foreach ( array( '21', '01', '53', '14' ) as $n ) : ?>
									<span style="padding:10px 4px;border:1px solid rgba(255,255,255,.16);border-radius:10px;text-align:center;font-weight:800;font-size:1.1rem;background:rgba(255,255,255,.08);"><?php echo esc_html( $n ); ?></span>
								<?php endforeach; ?>
							</div>
							<div style="position:relative;display:flex;flex-wrap:wrap;gap:8px;margin-top:16px;">
								<span id="ffPopupPreviewCta" style="padding:8px 14px;border-radius:8px;font-weight:700;"></span>
								<span id="ffPopupPreviewCta2" style="padding:8px 14px;border-radius:8px;font-weight:700;"></span>
							</div>
						</div>
						<div style="display:flex;flex-wrap:wrap;gap:16px 24px;align-items:flex-start;margin:0;">
							<div>
								<label for="ffPopupSurface" style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Hintergrund', 'fairflock' ); ?></label>
								<input type="text" class="ff-popup-color" id="ffPopupSurface" name="<?php echo esc_attr( $name( 'surface' ) ); ?>" value="<?php echo esc_attr( $s['surface'] ); ?>" data-default-color="#111418" />
							</div>
							<div>
								<label for="ffPopupAccent" style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Akzent (Ball / Glow)', 'fairflock' ); ?></label>
								<input type="text" class="ff-popup-color" id="ffPopupAccent" name="<?php echo esc_attr( $name( 'accent' ) ); ?>" value="<?php echo esc_attr( $s['accent'] ); ?>" data-default-color="#c8102e" />
							</div>
							<div>
								<label for="ffPopupInk" style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Textfarbe', 'fairflock' ); ?></label>
								<input type="text" class="ff-popup-color" id="ffPopupInk" name="<?php echo esc_attr( $name( 'ink' ) ); ?>" value="<?php echo esc_attr( $s['ink'] ); ?>" data-default-color="#ffffff" />
							</div>
						</div>
						<p>
							<label>
								<input type="checkbox" id="ffPopupPlain" name="<?php echo esc_attr( $name( 'plain' ) ); ?>" value="1" <?php checked( '1', $s['plain'] ); ?> />
								<?php esc_html_e( 'Nur die Hintergrundfarbe zeigen (ohne Farbverlauf und Ball)', 'fairflock' ); ?>
							</label>
						</p>
						<p class="description"><?php esc_html_e( 'Unabhängig von den Markenfarben. Standard: dunkler Hintergrund mit heller Schrift.', 'fairflock' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ffPopupDelay"><?php esc_html_e( 'Verzögerung', 'fairflock' ); ?></label></th>
					<td>
						<input type="number" min="0" max="60" class="small-text" id="ffPopupDelay" name="<?php echo esc_attr( $name( 'delay' ) ); ?>" value="<?php echo esc_attr( $s['delay'] ); ?>" />
						<?php esc_html_e( 'Sekunden nach dem Laden der Seite', 'fairflock' ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Häufigkeit', 'fairflock' ); ?></th>
					<td>
						<?php foreach ( fairflock_popup_frequency_choices() as $key => $label ) : ?>
							<label style="display:block;margin-bottom:6px;">
								<input type="radio" name="<?php echo esc_attr( $name( 'frequency' ) ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['frequency'], $key ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Ändern sich Titel, Text oder Datum, sehen alle Besucher das Pop-up erneut. Mit „Pop-up zurücksetzen“ geht das, ohne den Inhalt zu ändern.', 'fairflock' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Speichern', 'fairflock' ), 'primary', 'fairflock_popup_save' ); ?>
		</form>
	</div>
	<?php
}
