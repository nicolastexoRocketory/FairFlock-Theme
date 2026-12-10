<?php
/**
 * Customer new account — FairFlock.
 *
 * The mail never contains a password. It links to the page where the
 * customer sets or resets one.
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

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p><?php printf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $user_display_name ) ); ?></p>
<p>
	<?php
	printf(
		esc_html__( 'Thanks for creating an account on %s. Here’s a copy of your user details.', 'woocommerce' ),
		esc_html( $blogname )
	);
	?>
</p>
<p><?php echo wp_kses( sprintf( __( 'Username: <b>%s</b>', 'woocommerce' ), esc_html( $user_login ) ), array( 'b' => array() ) ); ?></p>
<p><?php esc_html_e( 'Dein Passwort steht nicht in dieser E-Mail. Lege es über diesen Link fest oder setze es dort neu:', 'fairflock' ); ?></p>
<p><a href="<?php echo esc_url( $password_url ); ?>"><?php esc_html_e( 'Passwort festlegen', 'fairflock' ); ?></a></p>
<p>
	<?php esc_html_e( 'You can access your account area to view orders, change your password, and more via the link below:', 'woocommerce' ); ?>
	<br />
	<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account', 'woocommerce' ); ?></a>
</p>

<?php
if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email );
