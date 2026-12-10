<?php
/**
 * Customer new account (plain text) — FairFlock.
 *
 * The mail never contains a password.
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

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

echo sprintf( esc_html__( 'Hi %s,', 'woocommerce' ), esc_html( $user_display_name ) ) . "\n\n";
echo sprintf( esc_html__( 'Thanks for creating an account on %s. Here’s a copy of your user details.', 'woocommerce' ), esc_html( $blogname ) ) . "\n\n";
echo sprintf( esc_html__( 'Username: %s.', 'woocommerce' ), esc_html( $user_login ) ) . "\n\n";
echo esc_html__( 'Dein Passwort steht nicht in dieser E-Mail. Lege es über diesen Link fest oder setze es dort neu:', 'fairflock' ) . "\n\n";
echo esc_url( $password_url ) . "\n\n";
echo esc_html__( 'You can access your account area to view orders, change your password, and more via the link below:', 'woocommerce' ) . "\n\n";
echo esc_url( wc_get_page_permalink( 'myaccount' ) ) . "\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
