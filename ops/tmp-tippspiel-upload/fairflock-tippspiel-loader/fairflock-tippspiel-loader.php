<?php
/**
 * Plugin Name: FairFlock Tippspiel Loader
 * Description: One-shot: legt Tippspiel in wp-content/fairflock-custom/ ab. Danach deaktivieren/löschen.
 * Version: 0.15.78
 * Author: Rocketory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

register_activation_hook( __FILE__, 'ff_tippspiel_loader_sync' );

/**
 * Copy tippspiel module into fairflock-custom when the source actually changed.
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
		$same = is_file( $dst )
			&& filesize( $src ) === filesize( $dst )
			&& md5_file( $src ) === md5_file( $dst );
		if ( $same ) {
			$ok = true;
		} else {
			$tmp = $dst . '.tmp';
			if ( copy( $src, $tmp ) && rename( $tmp, $dst ) ) {
				$ok = true;
				delete_option( 'ah_hwm27_flush' );
			} elseif ( is_file( $tmp ) ) {
				unlink( $tmp );
			}
		}
	}
	$index = $dir . '/index.php';
	if ( ! file_exists( $index ) ) {
		file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}
	return $ok;
}

add_action( 'plugins_loaded', 'ff_tippspiel_loader_sync', 1 );
