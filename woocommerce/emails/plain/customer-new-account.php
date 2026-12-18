<?php
/**
 * Customer new account (plain text) — FairFlock.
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

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

echo sprintf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $user_display_name ) ) . "\n\n";
echo sprintf(
	/* translators: %s: site name */
	esc_html__( 'danke für dein Konto bei %s.', 'fairflock' ),
	esc_html( $blogname )
) . "\n\n";
echo sprintf( esc_html__( 'Benutzername: %s', 'fairflock' ), esc_html( $user_login ) ) . "\n\n";

if ( $password_generated ) {
	echo esc_html__( 'Bitte lege jetzt dein Passwort über diesen Link fest:', 'fairflock' ) . "\n\n";
	echo esc_url( $password_url ) . "\n\n";
} else {
	echo esc_html__( 'Dein Passwort hast du bereits bei der Registrierung festgelegt – es steht nicht in dieser E-Mail.', 'fairflock' ) . "\n\n";
	echo esc_html__( 'Bitte bestätige bzw. nutze dein Konto über „Mein Konto“. Wenn du diese Mail im Spam findest, markiere sie als „Kein Spam“.', 'fairflock' ) . "\n\n";
}

echo esc_html__( 'Zu deinem Konto:', 'fairflock' ) . "\n";
echo esc_url( $account_url ) . "\n\n";

if ( ! $password_generated ) {
	echo esc_html__( 'Passwort vergessen? Dann kannst du es hier neu setzen:', 'fairflock' ) . "\n";
	echo esc_url( wp_lostpassword_url() ) . "\n\n";
}

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
