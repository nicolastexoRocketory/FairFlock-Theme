<?php
/**
 * Electronic withdrawal function (§ 356a BGB).
 *
 * Two steps: "Vertrag widerrufen", then "Widerruf bestätigen".
 * Confirmation mail contains the declaration, date and time.
 * Does not cancel orders automatically.
 *
 * @package FairFlock
 * @since 0.9.749
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FAIRFLOCK_WITHDRAWAL_SLUG = 'vertrag-widerrufen';

/**
 * Public URL of the withdrawal function.
 *
 * @since 0.9.749
 *
 * @return string
 */
function fairflock_withdrawal_url() {
	return home_url( '/' . FAIRFLOCK_WITHDRAWAL_SLUG . '/' );
}

/**
 * Whether the current request is the withdrawal function.
 *
 * @since 0.9.749
 *
 * @return bool
 */
function fairflock_withdrawal_is_request() {
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( ! is_string( $path ) ) {
		return false;
	}
	$path = trim( rawurldecode( $path ), '/' );
	$home = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home = is_string( $home ) ? trim( $home, '/' ) : '';
	if ( '' !== $home && str_starts_with( $path, $home ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}
	return FAIRFLOCK_WITHDRAWAL_SLUG === $path;
}

/**
 * Shop contact used for withdrawal mails.
 *
 * @since 0.9.749
 *
 * @return array{name:string,email:string}
 */
function fairflock_withdrawal_shop() {
	$company = function_exists( 'fairflock_legal_company' ) ? fairflock_legal_company() : array();
	$name    = isset( $company['name'] ) ? (string) $company['name'] : get_bloginfo( 'name' );
	$email   = isset( $company['email'] ) ? (string) $company['email'] : (string) get_option( 'admin_email' );
	if ( ! is_email( $email ) ) {
		$email = (string) get_option( 'admin_email' );
	}
	return array(
		'name'  => $name,
		'email' => $email,
	);
}

/**
 * Client IP for rate limiting.
 *
 * @since 0.9.749
 *
 * @return string
 */
function fairflock_withdrawal_client_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
	return 'ff_wd_' . md5( $ip );
}

/**
 * Whether this client exceeded the submission limit.
 *
 * @since 0.9.749
 *
 * @return bool
 */
function fairflock_withdrawal_rate_limited() {
	return (int) get_transient( fairflock_withdrawal_client_key() ) >= 8;
}

/**
 * Count a withdrawal submission attempt.
 *
 * @since 0.9.749
 *
 * @return void
 */
function fairflock_withdrawal_rate_hit() {
	$key   = fairflock_withdrawal_client_key();
	$count = (int) get_transient( $key );
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );
}

/**
 * Sanitize and validate the first-step fields.
 *
 * @since 0.9.749
 *
 * @param array<string,mixed> $source Posted fields.
 * @return array{ok:bool,errors:array<int,string>,data:array<string,string>}
 */
function fairflock_withdrawal_validate( array $source ) {
	$data = array(
		'name'     => isset( $source['ff_wd_name'] ) ? sanitize_text_field( wp_unslash( (string) $source['ff_wd_name'] ) ) : '',
		'contract' => isset( $source['ff_wd_contract'] ) ? sanitize_text_field( wp_unslash( (string) $source['ff_wd_contract'] ) ) : '',
		'email'    => isset( $source['ff_wd_email'] ) ? sanitize_email( wp_unslash( (string) $source['ff_wd_email'] ) ) : '',
		'note'     => isset( $source['ff_wd_note'] ) ? sanitize_textarea_field( wp_unslash( (string) $source['ff_wd_note'] ) ) : '',
	);
	$errors = array();
	if ( '' === $data['name'] || strlen( $data['name'] ) > 120 ) {
		$errors[] = __( 'Bitte gib deinen Namen an.', 'fairflock' );
	}
	if ( '' === $data['contract'] || strlen( $data['contract'] ) > 180 ) {
		$errors[] = __( 'Bitte gib die Bestellnummer oder eine andere Angabe zum Vertrag an.', 'fairflock' );
	}
	if ( ! is_email( $data['email'] ) ) {
		$errors[] = __( 'Bitte gib eine gültige E-Mail-Adresse für die Eingangsbestätigung an.', 'fairflock' );
	}
	if ( strlen( $data['note'] ) > 1000 ) {
		$errors[] = __( 'Der Hinweis ist zu lang.', 'fairflock' );
	}
	return array(
		'ok'     => array() === $errors,
		'errors' => $errors,
		'data'   => $data,
	);
}

/**
 * Handle withdrawal form posts before the template renders.
 *
 * @since 0.9.749
 *
 * @return array<string,mixed>
 */
function fairflock_withdrawal_handle_post() {
	$state = array(
		'step'   => 'form',
		'errors' => array(),
		'data'   => array(
			'name'     => '',
			'contract' => '',
			'email'    => '',
			'note'     => '',
		),
		'token'  => '',
		'receipt'=> null,
	);

	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return $state;
	}

	$honeypot = isset( $_POST['ff_wd_company'] ) ? trim( (string) wp_unslash( $_POST['ff_wd_company'] ) ) : '';
	if ( '' !== $honeypot ) {
		$state['errors'][] = __( 'Die Anfrage konnte nicht gesendet werden.', 'fairflock' );
		return $state;
	}

	if ( fairflock_withdrawal_rate_limited() ) {
		$state['errors'][] = __( 'Zu viele Versuche. Bitte warte eine Stunde oder schreib uns per E-Mail.', 'fairflock' );
		return $state;
	}

	$action = isset( $_POST['ff_wd_action'] ) ? sanitize_key( wp_unslash( (string) $_POST['ff_wd_action'] ) ) : '';

	if ( 'review' === $action ) {
		if ( ! isset( $_POST['ff_wd_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['ff_wd_nonce'] ) ), 'fairflock_withdrawal_review' ) ) {
			$state['errors'][] = __( 'Die Sitzung ist abgelaufen. Bitte sende das Formular erneut.', 'fairflock' );
			return $state;
		}
		$checked = fairflock_withdrawal_validate( $_POST );
		$state['data'] = $checked['data'];
		if ( ! $checked['ok'] ) {
			$state['errors'] = $checked['errors'];
			return $state;
		}
		fairflock_withdrawal_rate_hit();
		$token = wp_generate_password( 32, false, false );
		set_transient(
			'ff_wd_pending_' . $token,
			$checked['data'],
			30 * MINUTE_IN_SECONDS
		);
		$state['step']  = 'confirm';
		$state['token'] = $token;
		return $state;
	}

	if ( 'confirm' === $action ) {
		if ( ! isset( $_POST['ff_wd_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['ff_wd_nonce'] ) ), 'fairflock_withdrawal_confirm' ) ) {
			$state['errors'][] = __( 'Die Sitzung ist abgelaufen. Bitte beginne den Widerruf erneut.', 'fairflock' );
			return $state;
		}
		$token = isset( $_POST['ff_wd_token'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ff_wd_token'] ) ) : '';
		$data  = '' !== $token ? get_transient( 'ff_wd_pending_' . $token ) : false;
		if ( ! is_array( $data ) ) {
			$state['errors'][] = __( 'Die Angaben sind abgelaufen. Bitte beginne den Widerruf erneut.', 'fairflock' );
			return $state;
		}
		$checked = fairflock_withdrawal_validate(
			array(
				'ff_wd_name'     => $data['name'] ?? '',
				'ff_wd_contract' => $data['contract'] ?? '',
				'ff_wd_email'    => $data['email'] ?? '',
				'ff_wd_note'     => $data['note'] ?? '',
			)
		);
		if ( ! $checked['ok'] ) {
			$state['errors'] = $checked['errors'];
			return $state;
		}

		$receipt = fairflock_withdrawal_send( $checked['data'] );
		delete_transient( 'ff_wd_pending_' . $token );
		if ( empty( $receipt['customer_sent'] ) ) {
			$state['step']   = 'confirm';
			$state['data']   = $checked['data'];
			$state['token']  = $token;
			set_transient( 'ff_wd_pending_' . $token, $checked['data'], 30 * MINUTE_IN_SECONDS );
			$state['errors'][] = __( 'Die Eingangsbestätigung konnte nicht per E-Mail gesendet werden. Bitte versuche es erneut oder schreib uns direkt.', 'fairflock' );
			return $state;
		}

		fairflock_withdrawal_rate_hit();
		$state['step']    = 'done';
		$state['data']    = $checked['data'];
		$state['receipt'] = $receipt;
		return $state;
	}

	return $state;
}

/**
 * Send confirmation to the customer and a copy to the shop.
 *
 * @since 0.9.749
 *
 * @param array<string,string> $data Validated declaration.
 * @return array{customer_sent:bool,shop_sent:bool,when:string,body:string}
 */
function fairflock_withdrawal_send( array $data ) {
	$shop = fairflock_withdrawal_shop();
	$when = wp_date( 'd.m.Y H:i:s' );
	$body = implode(
		"\n",
		array(
			__( 'Eingangsbestätigung Widerruf', 'fairflock' ),
			'',
			sprintf( /* translators: %s: shop name */ __( 'Anbieter: %s', 'fairflock' ), $shop['name'] ),
			sprintf( /* translators: %s: name */ __( 'Name: %s', 'fairflock' ), $data['name'] ),
			sprintf( /* translators: %s: contract reference */ __( 'Vertrag: %s', 'fairflock' ), $data['contract'] ),
			sprintf( /* translators: %s: email */ __( 'E-Mail für die Bestätigung: %s', 'fairflock' ), $data['email'] ),
			'' !== $data['note'] ? sprintf( /* translators: %s: note */ __( 'Hinweis: %s', 'fairflock' ), $data['note'] ) : '',
			sprintf( /* translators: %s: datetime */ __( 'Eingang: %s', 'fairflock' ), $when ),
			'',
			__( 'Wir haben deine Widerrufserklärung erhalten. Diese E-Mail bestätigt nur den Eingang, nicht die rechtliche Prüfung des Widerrufs.', 'fairflock' ),
		)
	);
	$body = trim( $body ) . "\n";

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	$customer_sent = wp_mail(
		$data['email'],
		__( 'Eingangsbestätigung deines Widerrufs', 'fairflock' ),
		$body,
		$headers
	);
	$shop_sent = false;
	if ( is_email( $shop['email'] ) ) {
		$shop_sent = wp_mail(
			$shop['email'],
			__( 'Neuer Widerruf über die Website', 'fairflock' ),
			$body,
			$headers
		);
	}

	fairflock_withdrawal_note_order( $data, $when );

	return array(
		'customer_sent' => (bool) $customer_sent,
		'shop_sent'     => (bool) $shop_sent,
		'when'          => $when,
		'body'          => $body,
	);
}

/**
 * Add a private order note when order number and billing email match.
 *
 * @since 0.9.749
 *
 * @param array<string,string> $data Declaration.
 * @param string               $when Timestamp.
 * @return void
 */
function fairflock_withdrawal_note_order( array $data, $when ) {
	if ( ! function_exists( 'wc_get_order' ) || ! ctype_digit( $data['contract'] ) ) {
		return;
	}
	$order = wc_get_order( (int) $data['contract'] );
	if ( ! $order instanceof WC_Order ) {
		return;
	}
	if ( strtolower( (string) $order->get_billing_email() ) !== strtolower( $data['email'] ) ) {
		return;
	}
	$order->add_order_note(
		sprintf(
			/* translators: 1: datetime, 2: customer name */
			__( 'Widerruf über die Website eingegangen am %1$s. Name: %2$s. Bestellung nicht automatisch storniert.', 'fairflock' ),
			$when,
			$data['name']
		),
		false,
		false
	);
}

/**
 * Render the withdrawal page and exit.
 *
 * @since 0.9.749
 *
 * @return void
 */
function fairflock_withdrawal_render() {
	if ( ! fairflock_withdrawal_is_request() ) {
		return;
	}

	status_header( 200 );
	nocache_headers();

	$state = fairflock_withdrawal_handle_post();
	$shop  = fairflock_withdrawal_shop();

	wp_enqueue_style(
		'fairflock-withdrawal',
		FAIRFLOCK_URI . '/assets/css/withdrawal.css',
		array(),
		FAIRFLOCK_VERSION
	);

	?><!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
	</head>
	<body <?php body_class( 'ff-withdrawal-page' ); ?>>
	<?php wp_body_open(); ?>
	<div class="wp-site-blocks">
		<header class="wp-block-template-part">
			<?php block_header_area(); ?>
		</header>
		<main class="ff-withdrawal" id="wp--skip-link--target">
			<h1><?php esc_html_e( 'Vertrag widerrufen', 'fairflock' ); ?></h1>
			<?php if ( 'done' === $state['step'] && is_array( $state['receipt'] ) ) : ?>
				<p><?php esc_html_e( 'Dein Widerruf ist eingegangen. Die Eingangsbestätigung wurde an deine E-Mail-Adresse gesendet.', 'fairflock' ); ?></p>
				<p><?php echo esc_html( sprintf( /* translators: %s: datetime */ __( 'Eingang: %s', 'fairflock' ), $state['receipt']['when'] ) ); ?></p>
			<?php elseif ( 'confirm' === $state['step'] ) : ?>
				<p><?php esc_html_e( 'Bitte prüfe deine Angaben. Der Widerruf wird erst mit dem nächsten Schritt übermittelt.', 'fairflock' ); ?></p>
				<?php fairflock_withdrawal_errors( $state['errors'] ); ?>
				<dl class="ff-withdrawal__summary">
					<div><dt><?php esc_html_e( 'Name', 'fairflock' ); ?></dt><dd><?php echo esc_html( $state['data']['name'] ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Vertrag', 'fairflock' ); ?></dt><dd><?php echo esc_html( $state['data']['contract'] ); ?></dd></div>
					<div><dt><?php esc_html_e( 'E-Mail', 'fairflock' ); ?></dt><dd><?php echo esc_html( $state['data']['email'] ); ?></dd></div>
					<?php if ( '' !== $state['data']['note'] ) : ?>
						<div><dt><?php esc_html_e( 'Hinweis', 'fairflock' ); ?></dt><dd><?php echo esc_html( $state['data']['note'] ); ?></dd></div>
					<?php endif; ?>
				</dl>
				<form method="post" action="<?php echo esc_url( fairflock_withdrawal_url() ); ?>">
					<?php wp_nonce_field( 'fairflock_withdrawal_confirm', 'ff_wd_nonce' ); ?>
					<input type="hidden" name="ff_wd_action" value="confirm">
					<input type="hidden" name="ff_wd_token" value="<?php echo esc_attr( $state['token'] ); ?>">
					<button type="submit"><?php esc_html_e( 'Widerruf bestätigen', 'fairflock' ); ?></button>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'Hier kannst du einen Vertrag widerrufen. Nach dem Absenden prüfst du deine Angaben und bestätigst den Widerruf in einem zweiten Schritt.', 'fairflock' ); ?></p>
				<?php fairflock_withdrawal_errors( $state['errors'] ); ?>
				<form method="post" action="<?php echo esc_url( fairflock_withdrawal_url() ); ?>" class="ff-withdrawal__form">
					<?php wp_nonce_field( 'fairflock_withdrawal_review', 'ff_wd_nonce' ); ?>
					<input type="hidden" name="ff_wd_action" value="review">
					<p class="ff-withdrawal__hp" aria-hidden="true">
						<label for="ff-wd-company"><?php esc_html_e( 'Firma', 'fairflock' ); ?></label>
						<input type="text" id="ff-wd-company" name="ff_wd_company" value="" tabindex="-1" autocomplete="off">
					</p>
					<p>
						<label for="ff-wd-name"><?php esc_html_e( 'Name', 'fairflock' ); ?></label>
						<input type="text" id="ff-wd-name" name="ff_wd_name" required maxlength="120" value="<?php echo esc_attr( $state['data']['name'] ); ?>" autocomplete="name">
					</p>
					<p>
						<label for="ff-wd-contract"><?php esc_html_e( 'Bestellnummer oder Angabe zum Vertrag', 'fairflock' ); ?></label>
						<input type="text" id="ff-wd-contract" name="ff_wd_contract" required maxlength="180" value="<?php echo esc_attr( $state['data']['contract'] ); ?>">
					</p>
					<p>
						<label for="ff-wd-email"><?php esc_html_e( 'E-Mail für die Eingangsbestätigung', 'fairflock' ); ?></label>
						<input type="email" id="ff-wd-email" name="ff_wd_email" required value="<?php echo esc_attr( $state['data']['email'] ); ?>" autocomplete="email">
					</p>
					<p>
						<label for="ff-wd-note"><?php esc_html_e( 'Hinweis (optional)', 'fairflock' ); ?></label>
						<textarea id="ff-wd-note" name="ff_wd_note" maxlength="1000" rows="4"><?php echo esc_textarea( $state['data']['note'] ); ?></textarea>
					</p>
					<button type="submit"><?php esc_html_e( 'Vertrag widerrufen', 'fairflock' ); ?></button>
				</form>
				<p class="ff-withdrawal__help">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: shop email */
							__( 'Du kannst den Widerruf auch per E-Mail an %s erklären.', 'fairflock' ),
							$shop['email']
						)
					);
					?>
				</p>
			<?php endif; ?>
		</main>
		<footer class="wp-block-template-part">
			<?php block_footer_area(); ?>
		</footer>
	</div>
	<?php wp_footer(); ?>
	</body>
	</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'fairflock_withdrawal_render', 0 );

/**
 * Print form errors.
 *
 * @since 0.9.749
 *
 * @param array<int,string> $errors Error messages.
 * @return void
 */
function fairflock_withdrawal_errors( array $errors ) {
	if ( ! $errors ) {
		return;
	}
	echo '<div class="ff-withdrawal__errors" role="alert"><ul>';
	foreach ( $errors as $error ) {
		echo '<li>' . esc_html( $error ) . '</li>';
	}
	echo '</ul></div>';
}

/**
 * Document title for the withdrawal function.
 *
 * @since 0.9.749
 *
 * @param array<string,string> $parts Title parts.
 * @return array<string,string>
 */
function fairflock_withdrawal_document_title( $parts ) {
	if ( fairflock_withdrawal_is_request() ) {
		$parts['title'] = __( 'Vertrag widerrufen', 'fairflock' );
	}
	return $parts;
}
add_filter( 'document_title_parts', 'fairflock_withdrawal_document_title' );

/**
 * Keep the withdrawal URL reachable even when a cache plugin sees a 404 early.
 *
 * @since 0.9.749
 *
 * @param bool $preempt Whether to short-circuit 404 handling.
 * @return bool
 */
function fairflock_withdrawal_pre_handle_404( $preempt ) {
	if ( fairflock_withdrawal_is_request() ) {
		return true;
	}
	return $preempt;
}
add_filter( 'pre_handle_404', 'fairflock_withdrawal_pre_handle_404' );

/**
 * Add the withdrawal link to customized footers.
 *
 * @since 0.9.749
 *
 * @param string $content Rendered block HTML.
 * @param array  $block   Block.
 * @return string
 */
function fairflock_withdrawal_footer_link( $content, $block ) {
	if ( ( $block['blockName'] ?? '' ) !== 'core/template-part' ) {
		return $content;
	}
	if ( ( $block['attrs']['slug'] ?? '' ) !== 'footer' ) {
		return $content;
	}
	if ( ! is_string( $content ) || str_contains( $content, 'vertrag-widerrufen' ) ) {
		return $content;
	}

	$url  = esc_url( fairflock_withdrawal_url() );
	$link = '<a href="' . $url . '">' . esc_html__( 'Vertrag widerrufen', 'fairflock' ) . '</a>';

	$updated = preg_replace(
		'/(<p class="[^"]*ff-footer__legal-inline[^"]*"[^>]*>)(.*?)(<\/p>)/s',
		'$1$2 ' . $link . '$3',
		$content,
		1,
		$count
	);
	if ( is_string( $updated ) && $count > 0 ) {
		return $updated;
	}

	return $content . '<p class="ff-footer__withdrawal"><a href="' . $url . '">' . esc_html__( 'Vertrag widerrufen', 'fairflock' ) . '</a></p>';
}
add_filter( 'render_block', 'fairflock_withdrawal_footer_link', 20, 2 );

/**
 * Append the withdrawal link on the withdrawal policy page.
 *
 * @since 0.9.749
 *
 * @param string $content Post content.
 * @return string
 */
function fairflock_withdrawal_policy_link( $content ) {
	if ( ! is_page( 'widerruf' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	if ( ! is_string( $content ) || str_contains( $content, 'vertrag-widerrufen' ) ) {
		return $content;
	}
	return $content . '<p class="ff-withdrawal-policy-link"><a href="' . esc_url( fairflock_withdrawal_url() ) . '">' . esc_html__( 'Vertrag widerrufen', 'fairflock' ) . '</a></p>';
}
add_filter( 'the_content', 'fairflock_withdrawal_policy_link', 20 );
