<?php
/**
 * Customer new account — FairFlock.
 *
 * If the customer already chose a password at registration, this mail must not
 * ask them to set one. It explains the account and points to the inbox/spam.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package FairFlock
 * @version 10.9.0
 */

defined( 'ABSPATH' ) || exit;

$password_generated = ! empty( $password_generated );
$set_password_url   = isset( $set_password_url ) ? (string) $set_password_url : '';
$password_url       = function_exists( 'fairflock_account_set_password_url' )
	? fairflock_account_set_password_url( $password_generated, $set_password_url )
	: ( $password_generated && '' !== $set_password_url ? $set_password_url : wp_lostpassword_url() );
$account_url        = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' );

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p><?php printf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $user_display_name ) ); ?></p>
<p>
	<?php
	printf(
		/* translators: %s: site name */
		esc_html__( 'danke für dein Konto bei %s.', 'fairflock' ),
		esc_html( $blogname )
	);
	?>
</p>
<p><?php echo wp_kses( sprintf( __( 'Benutzername: <b>%s</b>', 'fairflock' ), esc_html( $user_login ) ), array( 'b' => array() ) ); ?></p>

<?php if ( $password_generated ) : ?>
	<p><?php esc_html_e( 'Bitte lege jetzt dein Passwort über diesen Link fest:', 'fairflock' ); ?></p>
	<p><a href="<?php echo esc_url( $password_url ); ?>"><?php esc_html_e( 'Passwort festlegen', 'fairflock' ); ?></a></p>
<?php else : ?>
	<p><?php esc_html_e( 'Dein Passwort hast du bereits bei der Registrierung festgelegt – es steht nicht in dieser E-Mail.', 'fairflock' ); ?></p>
	<p><?php esc_html_e( 'Bitte bestätige bzw. nutze dein Konto mit einem Klick auf „Mein Konto“. Wenn du diese Mail im Spam findest, markiere sie als „Kein Spam“.', 'fairflock' ); ?></p>
<?php endif; ?>

<p>
	<?php esc_html_e( 'Zu deinem Konto:', 'fairflock' ); ?>
	<br />
	<a href="<?php echo esc_url( $account_url ); ?>"><?php esc_html_e( 'Mein Konto', 'fairflock' ); ?></a>
</p>

<?php if ( ! $password_generated ) : ?>
	<p><?php esc_html_e( 'Passwort vergessen? Dann kannst du es hier neu setzen:', 'fairflock' ); ?> <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Passwort zurücksetzen', 'fairflock' ); ?></a></p>
<?php endif; ?>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
