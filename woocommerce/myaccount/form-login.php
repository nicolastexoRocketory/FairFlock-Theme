<?php
/**
 * Login / Register — FairFlock override.
 *
 * Eine Card im Theme-Verlauf, darin zwei Akkordeon-Items („Einloggen“ / „Konto erstellen“);
 * die Felder klappen erst nach Klick animiert auf. Hooks, Nonces und Feldnamen
 * entsprechen dem WooCommerce-Original (9.9.0).
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package FairFlock
 * @version 9.9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp;

$ff_can_register = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
$ff_is_tippspiel = isset( $wp->query_vars['tippspiel'] );
$ff_return_url   = trailingslashit( home_url( $wp->request ) );

// phpcs:disable WordPress.Security.NonceVerification.Missing -- read-only: reopen the panel that was just submitted.
$ff_open = '';
if ( isset( $_POST['register'] ) && $ff_can_register ) {
	$ff_open = 'register';
} elseif ( isset( $_POST['login'] ) || ! $ff_can_register ) {
	$ff_open = 'login';
}
// phpcs:enable

$ff_button_class = wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '';

do_action( 'woocommerce_before_customer_login_form' );
?>

<div class="ff-auth<?php echo $ff_open ? ' has-open' : ''; ?>" id="customer_login" data-ff-auth<?php echo $ff_open ? ' data-ff-auth-open="' . esc_attr( $ff_open ) . '"' : ''; ?>>

	<div class="ff-auth__head">
		<p class="ff-auth__eyebrow"><?php echo $ff_is_tippspiel ? esc_html__( 'Tippspiel', 'fairflock' ) : esc_html__( 'Mein Konto', 'fairflock' ); ?></p>
		<h2 class="ff-auth__title"><?php echo $ff_is_tippspiel ? esc_html__( 'Jetzt mitmachen', 'fairflock' ) : esc_html__( 'Willkommen', 'fairflock' ); ?></h2>
		<p class="ff-auth__lead">
			<?php
			echo $ff_is_tippspiel
				? esc_html__( 'Melde dich an oder lege kostenlos ein Konto an – danach geht es direkt zum Tippspiel.', 'fairflock' )
				: esc_html__( 'Melde dich an oder lege kostenlos ein Konto an. Auch für das Tippspiel notwendig.', 'fairflock' );
			?>
		</p>
	</div>

	<div class="ff-auth__item">
	<?php if ( $ff_can_register ) : ?>
		<h3 class="ff-auth__item-head">
			<button type="button" class="ff-auth__trigger" id="ff-auth-login-trigger" data-ff-auth-choice="login" aria-controls="ff-auth-login" aria-expanded="<?php echo 'login' === $ff_open ? 'true' : 'false'; ?>">
				<span class="ff-auth__trigger-text">
					<span class="ff-auth__trigger-title"><?php esc_html_e( 'Einloggen', 'fairflock' ); ?></span>
					<span class="ff-auth__trigger-sub"><?php esc_html_e( 'Du hast schon ein Konto', 'fairflock' ); ?></span>
				</span>
				<span class="ff-auth__chevron" aria-hidden="true"></span>
			</button>
		</h3>
	<?php endif; ?>

	<div class="ff-auth__panel<?php echo 'login' === $ff_open ? ' is-open' : ''; ?>" id="ff-auth-login" data-ff-auth-panel="login"<?php echo $ff_can_register ? ' role="region" aria-labelledby="ff-auth-login-trigger"' : ''; ?>>
		<div class="ff-auth__panel-inner">

			<form class="woocommerce-form woocommerce-form-login login" method="post" novalidate>

				<?php do_action( 'woocommerce_login_form_start' ); ?>

				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="username"><?php esc_html_e( 'Username or email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
					<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) && isset( $_POST['login'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
				</p>
				<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
					<label for="password"><?php esc_html_e( 'Password', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
					<input class="woocommerce-Input woocommerce-Input--text input-text" type="password" name="password" id="password" autocomplete="current-password" required aria-required="true" />
				</p>

				<?php do_action( 'woocommerce_login_form' ); ?>

				<div class="ff-auth__row">
					<label class="woocommerce-form__label woocommerce-form__label-for-checkbox woocommerce-form-login__rememberme">
						<input class="woocommerce-form__input woocommerce-form__input-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever" /> <span><?php esc_html_e( 'Remember me', 'woocommerce' ); ?></span>
					</label>
					<a class="ff-auth__link" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Lost your password?', 'woocommerce' ); ?></a>
				</div>

				<p class="form-row ff-auth__submit">
					<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
					<input type="hidden" name="redirect" value="<?php echo esc_url( $ff_return_url ); ?>" />
					<button type="submit" class="woocommerce-button button woocommerce-form-login__submit<?php echo esc_attr( $ff_button_class ); ?>" name="login" value="<?php esc_attr_e( 'Log in', 'woocommerce' ); ?>"><?php esc_html_e( 'Einloggen', 'fairflock' ); ?></button>
				</p>

				<?php do_action( 'woocommerce_login_form_end' ); ?>

			</form>

		</div>
	</div>
	</div>

	<?php if ( $ff_can_register ) : ?>
	<div class="ff-auth__item">
		<h3 class="ff-auth__item-head">
			<button type="button" class="ff-auth__trigger" id="ff-auth-register-trigger" data-ff-auth-choice="register" aria-controls="ff-auth-register" aria-expanded="<?php echo 'register' === $ff_open ? 'true' : 'false'; ?>">
				<span class="ff-auth__trigger-text">
					<span class="ff-auth__trigger-title"><?php esc_html_e( 'Konto erstellen', 'fairflock' ); ?></span>
					<span class="ff-auth__trigger-sub"><?php esc_html_e( 'Neu hier? Kostenlos registrieren', 'fairflock' ); ?></span>
				</span>
				<span class="ff-auth__chevron" aria-hidden="true"></span>
			</button>
		</h3>

		<div class="ff-auth__panel<?php echo 'register' === $ff_open ? ' is-open' : ''; ?>" id="ff-auth-register" data-ff-auth-panel="register" role="region" aria-labelledby="ff-auth-register-trigger">
			<div class="ff-auth__panel-inner">
				<span id="ff-account-register" class="ff-account-register-target" tabindex="-1"></span>

				<form method="post" class="woocommerce-form woocommerce-form-register register" <?php do_action( 'woocommerce_register_form_tag' ); ?> >

					<?php do_action( 'woocommerce_register_form_start' ); ?>

					<?php if ( 'no' === get_option( 'woocommerce_registration_generate_username' ) ) : ?>

						<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
							<label for="reg_username"><?php esc_html_e( 'Username', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
							<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="username" id="reg_username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) && isset( $_POST['register'] ) ) ? esc_attr( wp_unslash( $_POST['username'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
						</p>

					<?php endif; ?>

					<?php
					$ff_reg_first = '';
					$ff_reg_last  = '';
					// phpcs:disable WordPress.Security.NonceVerification.Missing -- repopulate after a failed register post.
					if ( isset( $_POST['register'] ) ) {
						if ( isset( $_POST['account_first_name'] ) && is_string( $_POST['account_first_name'] ) ) {
							$ff_reg_first = sanitize_text_field( wp_unslash( $_POST['account_first_name'] ) );
						}
						if ( isset( $_POST['account_last_name'] ) && is_string( $_POST['account_last_name'] ) ) {
							$ff_reg_last = sanitize_text_field( wp_unslash( $_POST['account_last_name'] ) );
						}
					}
					// phpcs:enable WordPress.Security.NonceVerification.Missing
					?>
					<div class="ff-auth__names">
						<p class="woocommerce-form-row form-row">
							<label for="reg_account_first_name"><?php esc_html_e( 'Vorname', 'fairflock' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
							<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_first_name" id="reg_account_first_name" autocomplete="given-name" maxlength="40" value="<?php echo esc_attr( $ff_reg_first ); ?>" required aria-required="true" />
						</p>
						<p class="woocommerce-form-row form-row">
							<label for="reg_account_last_name"><?php esc_html_e( 'Nachname', 'fairflock' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
							<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="account_last_name" id="reg_account_last_name" autocomplete="family-name" maxlength="40" value="<?php echo esc_attr( $ff_reg_last ); ?>" required aria-required="true" />
						</p>
					</div>

					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
						<input type="email" class="woocommerce-Input woocommerce-Input--text input-text" name="email" id="reg_email" autocomplete="email" value="<?php echo ( ! empty( $_POST['email'] ) ) ? esc_attr( wp_unslash( $_POST['email'] ) ) : ''; ?>" required aria-required="true" /><?php // @codingStandardsIgnoreLine ?>
					</p>

					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_password"><?php esc_html_e( 'Passwort', 'fairflock' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
						<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password" id="reg_password" autocomplete="new-password" required aria-required="true" minlength="6" />
						<span class="description"><?php esc_html_e( 'Mindestens 6 Zeichen.', 'fairflock' ); ?></span>
					</p>
					<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
						<label for="reg_password2"><?php esc_html_e( 'Passwort wiederholen', 'fairflock' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span><span class="screen-reader-text"><?php esc_html_e( 'Required', 'woocommerce' ); ?></span></label>
						<input type="password" class="woocommerce-Input woocommerce-Input--text input-text" name="password2" id="reg_password2" autocomplete="new-password" required aria-required="true" minlength="6" />
					</p>

					<?php do_action( 'woocommerce_register_form' ); ?>

					<p class="ff-auth__email-hint"><?php esc_html_e( 'Nach dem Anlegen bekommst du eine E-Mail. Bitte den Link darin nutzen und bei Bedarf den Spam-Ordner prüfen – in der Mail steht kein Passwort.', 'fairflock' ); ?></p>

					<p class="woocommerce-form-row form-row ff-auth__submit">
						<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
						<button type="submit" class="woocommerce-Button woocommerce-button button<?php echo esc_attr( $ff_button_class ); ?> woocommerce-form-register__submit" name="register" value="<?php esc_attr_e( 'Register', 'woocommerce' ); ?>"><?php esc_html_e( 'Konto erstellen', 'fairflock' ); ?></button>
					</p>

					<?php do_action( 'woocommerce_register_form_end' ); ?>

				</form>

			</div>
		</div>
	</div>
	<?php endif; ?>

	<noscript><style>.ff-auth__panel{grid-template-rows:1fr!important}.ff-auth__panel-inner{opacity:1!important;transform:none!important}.ff-auth__chevron{display:none!important}</style></noscript>

</div>

<?php do_action( 'woocommerce_after_customer_login_form' ); ?>
