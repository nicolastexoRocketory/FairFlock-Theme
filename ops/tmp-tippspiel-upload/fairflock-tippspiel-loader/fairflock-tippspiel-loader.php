<?php
/**
 * Plugin Name: FairFlock Tippspiel Loader
 * Description: One-shot: legt Tippspiel in wp-content/fairflock-custom/ ab. Danach deaktivieren/löschen.
 * Version: 0.4.8
 * Author: Rocketory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

register_activation_hook( __FILE__, 'ff_tippspiel_loader_activate' );

function ff_tippspiel_loader_activate() {
	$dir = WP_CONTENT_DIR . '/fairflock-custom';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	$src = plugin_dir_path( __FILE__ ) . 'heim-wm-27-tippspiel.php';
	$dst = $dir . '/heim-wm-27-tippspiel.php';
	if ( is_readable( $src ) ) {
		copy( $src, $dst );
	}
	$index = $dir . '/index.php';
	if ( ! file_exists( $index ) ) {
		file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}
}
