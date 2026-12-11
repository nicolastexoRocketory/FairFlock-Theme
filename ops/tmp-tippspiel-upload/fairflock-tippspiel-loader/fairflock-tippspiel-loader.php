<?php
/**
 * Plugin Name: FairFlock Tippspiel Loader
 * Description: One-shot: legt Tippspiel in wp-content/fairflock-custom/ ab. Danach deaktivieren/löschen.
 * Version: 0.14.21
 * Author: Rocketory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

register_activation_hook( __FILE__, 'ff_tippspiel_loader_sync' );

/**
 * Copy tippspiel module into fairflock-custom (safe to repeat).
 *
 * @return bool
 */
function ff_tippspiel_loader_sync() {
	$dir = WP_CONTENT_DIR . '/fairflock-custom';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	$src = plugin_dir_path( __FILE__ ) . 'heim-wm-27-tippspiel.php';
	$dst = $dir . '/heim-wm-27-tippspiel.php';
	$ok  = false;
	if ( is_readable( $src ) ) {
		$ok = (bool) copy( $src, $dst );
	}
	$index = $dir . '/index.php';
	if ( ! file_exists( $index ) ) {
		file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}
	if ( $ok ) {
		delete_option( 'ah_hwm27_flush' );
	}
	return $ok;
}

// While active, sync on every request (covers zip overwrite without re-activation).
add_action( 'plugins_loaded', 'ff_tippspiel_loader_sync', 1 );
