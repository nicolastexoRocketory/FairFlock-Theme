<?php
/**
 * My Account overview popup (header icon).
 *
 * @package FairFlock
 * @since 0.9.24
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Account page URL (WooCommerce or fallback).
 *
 * @since 0.9.24
 *
 * @return string
 */
function fairflock_get_account_url() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'myaccount' );
		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/my-account/' );
}

/**
 * Prints the account popup shell in the footer.
 *
 * @since 0.9.24
 *
 * @return void
 */
function fairflock_print_account_popup() {
	if ( is_admin() ) {
		return;
	}

	$account_url = fairflock_get_account_url();
	$logged_in   = is_user_logged_in();
	$user        = $logged_in ? wp_get_current_user() : null;
	$display     = $user ? ( $user->display_name ? $user->display_name : $user->user_login ) : '';
	?>
	<div class="ff-account-layer" id="ffAccountLayer" aria-hidden="true">
		<div class="ff-account-backdrop" id="ffAccountBackdrop"></div>
		<div
			class="ff-account-modal<?php echo $logged_in ? '' : ' ff-account-modal--guest'; ?>"
			id="ffAccountModal"
			role="dialog"
			aria-modal="true"
			aria-labelledby="ffAccountTitle"
			tabindex="-1"
		>
			<div class="ff-account-modal__head">
				<h2 id="ffAccountTitle"><?php echo esc_html__( 'Mein Konto', 'fairflock' ); ?></h2>
				<button type="button" class="ff-account-modal__close" id="ffAccountClose" aria-label="<?php echo esc_attr__( 'Konto schließen', 'fairflock' ); ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"/></svg>
				</button>
			</div>

			<div class="ff-account-modal__body">
				<?php if ( $logged_in ) : ?>
					<p class="ff-account-modal__hello">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: user display name */
								__( 'Hallo, %s', 'fairflock' ),
								$display
							)
						);
						?>
					</p>

					<?php if ( function_exists( 'wc_get_account_menu_items' ) ) : ?>
						<nav class="ff-account-modal__nav" aria-label="<?php echo esc_attr__( 'Konto-Menü', 'fairflock' ); ?>">
							<ul>
								<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
									<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
										<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>">
											<?php echo esc_html( $label ); ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</nav>
					<?php else : ?>
						<p class="ff-account-modal__note">
							<a href="<?php echo esc_url( $account_url ); ?>"><?php echo esc_html__( 'Zur Konto-Seite', 'fairflock' ); ?></a>
						</p>
					<?php endif; ?>

					<a class="ff-account-modal__full" href="<?php echo esc_url( $account_url ); ?>">
						<?php echo esc_html__( 'Konto-Seite öffnen →', 'fairflock' ); ?>
					</a>
				<?php else : ?>
					<p class="ff-account-modal__note">
						<?php echo esc_html__( 'Melde dich an, um Bestellungen und Daten zu verwalten.', 'fairflock' ); ?>
					</p>

					<div class="ff-account-modal__login">
						<?php
						if ( function_exists( 'woocommerce_login_form' ) ) {
							woocommerce_login_form(
								array(
									'redirect' => $account_url,
								)
							);
						} else {
							wp_login_form(
								array(
									'redirect'       => $account_url,
									'label_username' => __( 'Benutzername oder E-Mail', 'fairflock' ),
									'label_password' => __( 'Passwort', 'fairflock' ),
									'label_remember' => __( 'Angemeldet bleiben', 'fairflock' ),
									'label_log_in'   => __( 'Anmelden', 'fairflock' ),
								)
							);
						}
						?>
					</div>

					<p class="ff-account-modal__links">
						<a href="<?php echo esc_url( wp_lostpassword_url( $account_url ) ); ?>">
							<?php echo esc_html__( 'Passwort vergessen?', 'fairflock' ); ?>
						</a>
						<?php if ( get_option( 'users_can_register' ) || 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) : ?>
							<span aria-hidden="true">·</span>
							<a class="ff-account-modal__register" href="<?php echo esc_url( trailingslashit( $account_url ) . '#ff-account-register' ); ?>">
								<?php echo esc_html__( 'Registrieren', 'fairflock' ); ?>
							</a>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'fairflock_print_account_popup', 5 );

/**
 * Prefer “Registrieren” as the Woo register column heading.
 *
 * @since 0.9.732
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $domain      Text domain.
 * @return string
 */
function fairflock_account_register_heading_text( $translation, $text, $domain ) {
	if ( 'woocommerce' !== $domain || 'Register' !== $text ) {
		return $translation;
	}
	if ( ! is_account_page() || is_user_logged_in() ) {
		return $translation;
	}
	return __( 'Registrieren', 'fairflock' );
}
add_filter( 'gettext', 'fairflock_account_register_heading_text', 20, 3 );

/**
 * Customers choose their password on the form. Woo must not generate one.
 *
 * @since 0.9.740
 *
 * @return string
 */
function fairflock_registration_password_option() {
	return 'no';
}
add_filter( 'pre_option_woocommerce_registration_generate_password', 'fairflock_registration_password_option' );

/**
 * Link in the welcome mail: the one-time set-password link when Woo generated
 * a password, otherwise the normal “lost password” page. Never a password.
 *
 * @since 0.9.740
 *
 * @param bool   $password_generated Whether Woo generated the password.
 * @param string $set_password_url   One-time link from the new-account email.
 * @return string
 */
function fairflock_account_set_password_url( $password_generated, $set_password_url ) {
	if ( $password_generated && is_string( $set_password_url ) && '' !== $set_password_url ) {
		return $set_password_url;
	}
	return wp_lostpassword_url();
}

/**
 * Require a chosen password and a matching repeat. No generated password.
 *
 * @since 0.9.740
 *
 * @param WP_Error $errors   Registration errors.
 * @param string   $username Username.
 * @param string   $password Posted password.
 * @param string   $email    Email.
 * @return WP_Error
 */
function fairflock_validate_registration_password( $errors, $username, $password, $email ) {
	unset( $username, $email );
	if ( ! $errors instanceof WP_Error ) {
		$errors = new WP_Error();
	}
	$password = (string) $password;
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Woo already checked the register nonce.
	$confirm = isset( $_POST['password2'] ) ? (string) wp_unslash( $_POST['password2'] ) : '';
	$length  = function_exists( 'mb_strlen' ) ? mb_strlen( $password ) : strlen( $password );

	if ( '' === $password ) {
		$errors->add( 'registration-error-missing-password', __( 'Bitte lege ein Passwort fest.', 'fairflock' ) );
	} elseif ( $length < 6 ) {
		$errors->add( 'registration-error-short-password', __( 'Das Passwort muss mindestens 6 Zeichen haben.', 'fairflock' ) );
	} elseif ( ! hash_equals( $password, $confirm ) ) {
		$errors->add( 'registration-error-password-mismatch', __( 'Die beiden Passwörter stimmen nicht überein.', 'fairflock' ) );
	}
	return $errors;
}
add_filter( 'woocommerce_process_registration_errors', 'fairflock_validate_registration_password', 10, 4 );

/**
 * WooCommerce password meter: allow weak passwords (0–4 scale, default 3).
 * Registration already enforces a short minimum length server-side.
 *
 * @since 0.9.746
 *
 * @return int
 */
function fairflock_min_password_strength() {
	return 1;
}
add_filter( 'woocommerce_min_password_strength', 'fairflock_min_password_strength' );

/**
 * One name part from “Konto erstellen”, or empty when this is not that form.
 *
 * @since 0.9.744
 *
 * @param string $key Posted field name.
 * @return string
 */
function fairflock_posted_account_name_part( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Woo already checked the register nonce.
	if ( empty( $_POST['register'] ) || ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
		return '';
	}
	$name = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
	$name = trim( (string) preg_replace( '/\s+/u', ' ', $name ) );
	return is_string( $name ) ? $name : '';
}

/**
 * “Konto erstellen” requires Vorname and Nachname. Checkout stays unchanged.
 *
 * @since 0.9.744
 *
 * @param WP_Error $errors   Registration errors.
 * @param string   $username Username.
 * @param string   $password Posted password.
 * @param string   $email    Email.
 * @return WP_Error
 */
function fairflock_validate_registration_name( $errors, $username, $password, $email ) {
	unset( $username, $password, $email );
	if ( ! $errors instanceof WP_Error ) {
		$errors = new WP_Error();
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same request as the register nonce check.
	if ( empty( $_POST['register'] ) ) {
		return $errors;
	}
	$parts = array(
		'account_first_name' => array(
			'value'   => fairflock_posted_account_name_part( 'account_first_name' ),
			'missing' => __( 'Bitte gib deinen Vornamen an.', 'fairflock' ),
			'invalid' => __( 'Bitte gib deinen Vornamen an.', 'fairflock' ),
			'long'    => __( 'Der Vorname darf höchstens 40 Zeichen haben.', 'fairflock' ),
		),
		'account_last_name'  => array(
			'value'   => fairflock_posted_account_name_part( 'account_last_name' ),
			'missing' => __( 'Bitte gib deinen Nachnamen an.', 'fairflock' ),
			'invalid' => __( 'Bitte gib deinen Nachnamen an.', 'fairflock' ),
			'long'    => __( 'Der Nachname darf höchstens 40 Zeichen haben.', 'fairflock' ),
		),
	);
	foreach ( $parts as $code => $part ) {
		$length = function_exists( 'mb_strlen' ) ? mb_strlen( $part['value'] ) : strlen( $part['value'] );
		if ( '' === $part['value'] ) {
			$errors->add( 'registration-error-missing-' . $code, $part['missing'] );
		} elseif ( $length < 2 || ! preg_match( '/\p{L}/u', $part['value'] ) ) {
			$errors->add( 'registration-error-invalid-' . $code, $part['invalid'] );
		} elseif ( $length > 40 ) {
			$errors->add( 'registration-error-long-' . $code, $part['long'] );
		}
	}
	return $errors;
}
add_filter( 'woocommerce_process_registration_errors', 'fairflock_validate_registration_name', 10, 4 );

/**
 * Store Vorname and Nachname on the new customer.
 *
 * @since 0.9.744
 *
 * @param array<string,mixed> $data Customer data for wp_insert_user.
 * @return array<string,mixed>
 */
function fairflock_registration_customer_name( $data ) {
	$first = fairflock_posted_account_name_part( 'account_first_name' );
	$last  = fairflock_posted_account_name_part( 'account_last_name' );
	if ( '' === $first || '' === $last || ! is_array( $data ) ) {
		return $data;
	}
	$data['first_name']    = $first;
	$data['last_name']     = $last;
	$data['display_name']  = trim( $first . ' ' . $last );
	return $data;
}
add_filter( 'woocommerce_new_customer_data', 'fairflock_registration_customer_name' );

/**
 * The success notice must not claim that a password was emailed.
 *
 * @since 0.9.740
 *
 * @param string $translation Translated text.
 * @param string $text        Original text.
 * @param string $domain      Text domain.
 * @return string
 */
function fairflock_registration_success_text( $translation, $text, $domain ) {
	if ( 'woocommerce' !== $domain || is_admin() ) {
		return $translation;
	}
	if ( 'Your account was created successfully. Your login details have been sent to your email address.' === $text
		|| 'Your account was created successfully and a password has been sent to your email address.' === $text
		|| 'Your account was created successfully and a password has been sent to your email address' === $text ) {
		return __( 'Dein Konto ist angelegt. Melde dich mit dem Passwort an, das du gerade gewählt hast. Du bekommst eine Bestätigungsmail – bitte auch den Spam-Ordner prüfen.', 'fairflock' );
	}
	return $translation;
}
add_filter( 'gettext', 'fairflock_registration_success_text', 20, 3 );

/**
 * Markup for the header profile icon button.
 *
 * @since 0.9.447
 *
 * @return string
 */
function fairflock_account_icon_button_html() {
	return '<div class="wp-block-buttons ff-header__action-btns ff-header__account-btns">'
		. '<div class="wp-block-button ff-account is-style-fill">'
		. '<a class="wp-block-button__link wp-element-button" href="#ff-open-account" aria-label="'
		. esc_attr__( 'Konto', 'fairflock' )
		. '" aria-controls="ffAccountLayer" aria-expanded="false">'
		. esc_html__( 'Konto', 'fairflock' )
		. '</a></div></div>';
}

/**
 * Ensures the profile icon is present inside .ff-header__icons
 * (covers Site-Editor copies that still miss the button).
 * Visual order via CSS: Suche → Konto → Warenkorb.
 *
 * @since 0.9.447
 *
 * @param string $block_content Rendered HTML.
 * @param array  $block         Parsed block.
 * @return string
 */
function fairflock_ensure_header_account_icon( $block_content, $block ) {
	if ( is_admin() || empty( $block['attrs']['className'] ) ) {
		return $block_content;
	}

	$class = (string) $block['attrs']['className'];
	if ( false === strpos( $class, 'ff-header__icons' ) ) {
		return $block_content;
	}

	/* Already has our button — keep as-is (order from CSS/template). */
	if ( false !== strpos( $block_content, 'ff-account' ) && false !== strpos( $block_content, '#ff-open-account' ) ) {
		return $block_content;
	}

	$button = fairflock_account_icon_button_html();

	/* Drop a non-functional Woo account block so we don’t show two icons. */
	$block_content = preg_replace(
		'/<div[^>]*class="[^"]*wp-block-woocommerce-customer-account[^"]*"[^>]*>.*?<\/div>/is',
		'',
		$block_content,
		1
	);

	/* Insert before cart so DOM order matches Suche → Konto → Warenkorb. */
	if ( preg_match( '/(<div[^>]*\bff-header__cart-btns\b[^>]*>)/', $block_content, $m, PREG_OFFSET_CAPTURE ) ) {
		$pos = (int) $m[1][1];
		return substr( $block_content, 0, $pos ) . $button . substr( $block_content, $pos );
	}

	if ( preg_match( '/<\/div>\s*$/', $block_content ) ) {
		return preg_replace( '/<\/div>\s*$/', $button . '</div>', $block_content, 1 );
	}

	return $block_content . $button;
}
add_filter( 'render_block_core/group', 'fairflock_ensure_header_account_icon', 25, 2 );
