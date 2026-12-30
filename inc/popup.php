<?php
/**
 * Pop-up card (FairFlock → Pop-up).
 *
 * @package FairFlock
 * @since 0.9.507
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default pop-up settings.
 *
 * @since 0.9.507
 *
 * @return array<string, string>
 */
function fairflock_popup_defaults() {
	return array(
		'enabled'    => '',
		'tippspiel'  => '',
		'title'      => __( 'Vorfreude: Viel Spaß beim Spiel und unserer Mannschaft viel Erfolg!', 'fairflock' ),
		'text'       => __( 'Nur noch so lange, bis der Ball wieder fliegt – dann heißt es Anwurf! Trikot an, Stimme ölen und gemeinsam die Daumen drücken.', 'fairflock' ),
		'image_id'   => '0',
		'cta_label'  => __( 'Zum Fan-Shop', 'fairflock' ),
		'cta_url'    => '',
		'cta2_label' => '',
		'cta2_url'   => '',
		'delay'      => '0',
		'frequency'  => 'day',
		'generation' => '0',
	);
}

/**
 * Tippspiel-Inhalt für Pop-up und Account-Teaser.
 *
 * @since 0.9.713
 *
 * @return array{title:string,text:string,cta_label:string,cta_url:string}
 */
function fairflock_popup_tippspiel_content() {
	return array(
		'title'     => __( 'Nimm jetzt am Tippspiel teil!', 'fairflock' ),
		'text'      => __( 'Tipp die HEIM WM 27 Spiele, sammle Punkte mit deinem Verein und sichere dir deine Belohnung.', 'fairflock' ),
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
 * Saved settings merged over defaults.
 *
 * @since 0.9.507
 *
 * @return array<string, string>
 */
function fairflock_popup_settings() {
	$saved = get_option( 'fairflock_popup', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$flat  = array();
	foreach ( $saved as $key => $value ) {
		if ( is_scalar( $value ) || null === $value ) {
			$flat[ (string) $key ] = (string) $value;
		}
	}
	return array_merge( fairflock_popup_defaults(), $flat );
}

/**
 * First scalar string from a POST field.
 *
 * @since 0.9.758
 *
 * @param array<string,mixed> $in  Unslashed POST bag.
 * @param string              $key Field key.
 * @return string
 */
function fairflock_popup_request_text( $in, $key ) {
	if ( ! isset( $in[ $key ] ) ) {
		return '';
	}
	$value = $in[ $key ];
	if ( is_array( $value ) ) {
		$value = reset( $value );
	}
	return is_scalar( $value ) ? (string) $value : '';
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
 * Background image URL for the card, empty if none.
 *
 * @since 0.9.758
 *
 * @param array<string,string>|null $s Settings.
 * @return string
 */
function fairflock_popup_image_url( $s = null ) {
	$s  = is_array( $s ) ? $s : fairflock_popup_settings();
	$id = absint( $s['image_id'] ?? 0 );
	if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) {
		return '';
	}
	$url = wp_get_attachment_image_url( $id, 'large' );
	return is_string( $url ) ? $url : '';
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
	if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) ) {
		return false;
	}

	/**
	 * Filters whether the pop-up renders on the current page.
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
	wp_enqueue_script(
		'fairflock-popup',
		FAIRFLOCK_URI . '/assets/js/popup.js',
		array(),
		FAIRFLOCK_VERSION,
		true
	);

	$s = fairflock_popup_settings();

	$config = array(
		'delay'     => fairflock_popup_is_preview() ? 0 : max( 0, (int) $s['delay'] ) * 1000,
		'frequency' => fairflock_popup_is_preview() ? 'always' : $s['frequency'],
		'key'       => 'ffPopup_' . substr( md5( $s['title'] . '|' . $s['text'] . '|' . $s['image_id'] ), 0, 10 ),
		'gen'       => fairflock_popup_generation( $s ),
	);
	wp_add_inline_script( 'fairflock-popup', 'window.fairflockPopup = ' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'fairflock_popup_enqueue', 30 );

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

	$s         = fairflock_popup_settings();
	$cta_label = trim( (string) $s['cta_label'] );
	$cta_url   = trim( (string) $s['cta_url'] );
	if ( fairflock_popup_is_tippspiel_mode() ) {
		$tip     = fairflock_popup_tippspiel_content();
		$cta_url = $tip['cta_url'];
		if ( '' === $cta_label ) {
			$cta_label = $tip['cta_label'];
		}
	}
	$cta2_label = trim( (string) $s['cta2_label'] );
	$cta2_url   = trim( (string) $s['cta2_url'] );
	$has_cta    = '' !== $cta_label && '' !== $cta_url;
	$has_cta2   = '' !== $cta2_label && '' !== $cta2_url;
	$image      = fairflock_popup_image_url( $s );
	$style      = '' !== $image ? ' style="--pp-image:url(&quot;' . esc_url( $image ) . '&quot;)"' : '';
	?>
	<div class="ff-popup<?php echo '' !== $image ? ' has-image' : ''; ?>" id="ffPopup" hidden>
		<div class="ff-popup__backdrop" data-ff-popup-close></div>
		<div class="ff-popup__dialog" role="dialog" aria-modal="true" aria-labelledby="ffPopupTitle" aria-describedby="ffPopupText" tabindex="-1"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
			<button type="button" class="ff-popup__close" data-ff-popup-close aria-label="<?php esc_attr_e( 'Schließen', 'fairflock' ); ?>">
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
			</button>
			<div class="ff-popup__body">
				<h2 class="ff-popup__title" id="ffPopupTitle"><?php echo esc_html( $s['title'] ); ?></h2>
				<p class="ff-popup__text" id="ffPopupText"><?php echo nl2br( esc_html( $s['text'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></p>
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
 * Media picker + Tippspiel-Felder on the Pop-up admin page.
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
	wp_enqueue_media();
	wp_enqueue_script( 'jquery' );
	$tip = fairflock_popup_tippspiel_content();
	$js  = 'window.fairflockPopupTippspiel = ' . wp_json_encode(
		array(
			'title'     => $tip['title'],
			'text'      => $tip['text'],
			'cta_label' => $tip['cta_label'],
			'cta_url'   => $tip['cta_url'],
		)
	) . ';';
	$js .= <<<'JS'
(function ($) {
	var frame;
	function applyTippspiel() {
		var tip = window.fairflockPopupTippspiel || {};
		if ($("#ffPopupTitle").length) $("#ffPopupTitle").val(tip.title || "");
		if ($("#ffPopupText").length) $("#ffPopupText").val(tip.text || "");
		$('input[name="fairflock_popup[cta_label]"]').val(tip.cta_label || "");
		$('input[name="fairflock_popup[cta_url]"]').val(tip.cta_url || "");
	}
	function syncTippspielUi() {
		var on = $("#ffPopupTippspiel").is(":checked");
		$(".ff-popup-tippspiel-note").toggle(on);
		$('input[name="fairflock_popup[cta_url]"]').prop("readonly", on);
	}
	$(function () {
		$("#ffPopupTippspiel").on("change", function () {
			if (this.checked) applyTippspiel();
			syncTippspielUi();
		});
		syncTippspielUi();
		$("#ffPopupImagePick").on("click", function (e) {
			e.preventDefault();
			if (frame) { frame.open(); return; }
			frame = wp.media({
				title: $("#ffPopupImagePick").data("title") || "",
				button: { text: $("#ffPopupImagePick").data("button") || "" },
				library: { type: "image" },
				multiple: false
			});
			frame.on("select", function () {
				var att = frame.state().get("selection").first().toJSON();
				var src = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
				$("#ffPopupImageId").val(att.id);
				$("#ffPopupImagePreview").attr("src", src).show();
				$("#ffPopupImageRemove").show();
			});
			frame.open();
		});
		$("#ffPopupImageRemove").on("click", function (e) {
			e.preventDefault();
			$("#ffPopupImageId").val("0");
			$("#ffPopupImagePreview").hide().attr("src", "");
			$(this).hide();
		});
	});
})(jQuery);
JS;
	wp_add_inline_script( 'jquery', $js );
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

	$enabled   = ! empty( $in['enabled'] ) ? '1' : '';
	$tippspiel = ! empty( $in['tippspiel'] ) ? '1' : '';

	$frequency = sanitize_key( fairflock_popup_request_text( $in, 'frequency' ) );
	if ( ! array_key_exists( $frequency, fairflock_popup_frequency_choices() ) ) {
		$frequency = $def['frequency'];
	}

	$title     = isset( $in['title'] ) ? sanitize_text_field( fairflock_popup_request_text( $in, 'title' ) ) : $def['title'];
	$text      = isset( $in['text'] ) ? sanitize_textarea_field( fairflock_popup_request_text( $in, 'text' ) ) : $def['text'];
	$cta_label = sanitize_text_field( fairflock_popup_request_text( $in, 'cta_label' ) );
	$cta_url   = esc_url_raw( fairflock_popup_request_text( $in, 'cta_url' ) );
	$image_id  = absint( fairflock_popup_request_text( $in, 'image_id' ) );
	if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
		$image_id = 0;
	}

	if ( '1' === $tippspiel ) {
		$tip     = fairflock_popup_tippspiel_content();
		$just_on = '1' !== ( $previous['tippspiel'] ?? '' );
		if ( $just_on ) {
			$title     = $tip['title'];
			$text      = $tip['text'];
			$cta_label = $tip['cta_label'];
		} else {
			if ( '' === $title ) {
				$title = $tip['title'];
			}
			if ( '' === $text ) {
				$text = $tip['text'];
			}
			if ( '' === $cta_label ) {
				$cta_label = $tip['cta_label'];
			}
		}
		$cta_url = $tip['cta_url'];
	}

	$settings = array(
		'enabled'    => $enabled,
		'tippspiel'  => $tippspiel,
		'title'      => $title,
		'text'       => $text,
		'image_id'   => (string) $image_id,
		'cta_label'  => $cta_label,
		'cta_url'    => $cta_url,
		'cta2_label' => sanitize_text_field( fairflock_popup_request_text( $in, 'cta2_label' ) ),
		'cta2_url'   => esc_url_raw( fairflock_popup_request_text( $in, 'cta2_url' ) ),
		'delay'      => (string) min( 60, max( 0, (int) fairflock_popup_request_text( $in, 'delay' ) ) ),
		'frequency'  => $frequency,
		'generation' => (string) fairflock_popup_generation( $previous ),
	);
	update_option( 'fairflock_popup', $settings, false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'fairflock-popup',
				'updated' => '1',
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

	$s               = fairflock_popup_settings();
	$s['generation'] = (string) ( fairflock_popup_generation( $s ) + 1 );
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
	$preview = add_query_arg( 'ff_popup_preview', '1', home_url( '/' ) );
	$updated = isset( $_GET['updated'] ) ? sanitize_key( wp_unslash( (string) $_GET['updated'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$name    = static function ( $key ) {
		return 'fairflock_popup[' . $key . ']';
	};
	$image_id  = absint( $s['image_id'] );
	$image_src = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
	$live      = '1' === $s['enabled'];
	$why       = $live
		? __( 'Bereit: Auf Shop-Seiten (nicht Warenkorb/Kasse/Konto) wird das Pop-up ausgeliefert. Wer es schon geschlossen hat, sieht es je nach Häufigkeit erst wieder später — zum Testen „Bei jedem Seitenaufruf“ wählen oder Vorschau nutzen.', 'fairflock' )
		: __( 'Noch nicht aktiv — Haken bei „Pop-up auf der Website anzeigen“ setzen.', 'fairflock' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Pop-up', 'fairflock' ); ?></h1>
		<?php if ( '1' === $updated ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Einstellungen gespeichert.', 'fairflock' ); ?></p></div>
		<?php elseif ( 'reset' === $updated ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pop-up zurückgesetzt. Alle Besucher sehen es beim nächsten Seitenaufruf wieder, auch wer es schon geschlossen hat.', 'fairflock' ); ?></p></div>
		<?php endif; ?>

		<div class="notice <?php echo $live ? 'notice-success' : 'notice-warning'; ?>" style="padding:12px 16px;">
			<p style="margin:0 0 6px;"><strong><?php echo $live ? esc_html__( 'Status: sichtbar für Besucher', 'fairflock' ) : esc_html__( 'Status: wird aktuell nicht angezeigt', 'fairflock' ); ?></strong></p>
			<p style="margin:0;"><?php echo esc_html( $why ); ?></p>
		</div>

		<p><?php esc_html_e( 'Eine Karte mit Hintergrundbild, Titel, Text und Buttons. Warenkorb, Kasse und Kundenkonto bleiben frei.', 'fairflock' ); ?></p>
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
					<th scope="row"><?php esc_html_e( 'Hintergrundbild', 'fairflock' ); ?></th>
					<td>
						<input type="hidden" id="ffPopupImageId" name="<?php echo esc_attr( $name( 'image_id' ) ); ?>" value="<?php echo esc_attr( (string) $image_id ); ?>" />
						<p style="margin:0 0 8px;">
							<img id="ffPopupImagePreview" src="<?php echo $image_src ? esc_url( $image_src ) : ''; ?>" alt="" style="display:<?php echo $image_src ? 'block' : 'none'; ?>;max-width:280px;height:auto;border-radius:8px;background:#111;" />
						</p>
						<p style="margin:0;">
							<button type="button" class="button" id="ffPopupImagePick" data-title="<?php esc_attr_e( 'Hintergrundbild wählen', 'fairflock' ); ?>" data-button="<?php esc_attr_e( 'Verwenden', 'fairflock' ); ?>"><?php esc_html_e( 'Bild wählen', 'fairflock' ); ?></button>
							<button type="button" class="button" id="ffPopupImageRemove" style="<?php echo $image_src ? '' : 'display:none;'; ?>"><?php esc_html_e( 'Bild entfernen', 'fairflock' ); ?></button>
						</p>
						<p class="description"><?php esc_html_e( 'Füllt die Karte. Text liegt auf einem dunklen Verlauf, damit er lesbar bleibt.', 'fairflock' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ffPopupTitle"><?php esc_html_e( 'Titel', 'fairflock' ); ?></label></th>
					<td><input type="text" class="large-text" id="ffPopupTitle" name="<?php echo esc_attr( $name( 'title' ) ); ?>" value="<?php echo esc_attr( $s['title'] ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="ffPopupText"><?php esc_html_e( 'Text', 'fairflock' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="4" id="ffPopupText" name="<?php echo esc_attr( $name( 'text' ) ); ?>"><?php echo esc_textarea( $s['text'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Button 1 (optional)', 'fairflock' ); ?></th>
					<td>
						<input type="text" class="regular-text" id="ffPopupCtaLabel" name="<?php echo esc_attr( $name( 'cta_label' ) ); ?>" value="<?php echo esc_attr( $s['cta_label'] ); ?>" placeholder="<?php esc_attr_e( 'Beschriftung', 'fairflock' ); ?>" aria-label="<?php esc_attr_e( 'Button 1: Beschriftung', 'fairflock' ); ?>" />
						<input type="url" class="regular-text" name="<?php echo esc_attr( $name( 'cta_url' ) ); ?>" value="<?php echo esc_attr( $s['cta_url'] ); ?>" placeholder="https://" aria-label="<?php esc_attr_e( 'Button 1: Link', 'fairflock' ); ?>" />
						<p class="description"><?php esc_html_e( 'Nur sichtbar, wenn Beschriftung und Link gesetzt sind.', 'fairflock' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Button 2 (optional)', 'fairflock' ); ?></th>
					<td>
						<input type="text" class="regular-text" id="ffPopupCta2Label" name="<?php echo esc_attr( $name( 'cta2_label' ) ); ?>" value="<?php echo esc_attr( $s['cta2_label'] ); ?>" placeholder="<?php esc_attr_e( 'Beschriftung', 'fairflock' ); ?>" aria-label="<?php esc_attr_e( 'Button 2: Beschriftung', 'fairflock' ); ?>" />
						<input type="url" class="regular-text" name="<?php echo esc_attr( $name( 'cta2_url' ) ); ?>" value="<?php echo esc_attr( $s['cta2_url'] ); ?>" placeholder="https://" aria-label="<?php esc_attr_e( 'Button 2: Link', 'fairflock' ); ?>" />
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
						<p class="description"><?php esc_html_e( 'Ändern sich Titel, Text oder Bild, sehen alle Besucher das Pop-up erneut. Mit „Pop-up zurücksetzen“ geht das, ohne den Inhalt zu ändern.', 'fairflock' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Speichern', 'fairflock' ), 'primary', 'fairflock_popup_save' ); ?>
		</form>
	</div>
	<?php
}
