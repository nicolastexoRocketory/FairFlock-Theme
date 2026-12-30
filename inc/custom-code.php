<?php
/**
 * Custom PHP modules loader (file-based, not eval-from-DB).
 *
 * Drop PHP files into wp-content/fairflock-custom/ (survives theme updates).
 * Enable/disable them under FairFlock → Custom Code.
 *
 * Example Tippspiel: copy heim-wm-27-tippspiel.wpcode.php into that folder.
 *
 * @package FairFlock
 * @since 0.9.730
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Absolute path to the custom-code directory.
 *
 * @since 0.9.730
 *
 * @return string
 */
function fairflock_custom_code_dir() {
	$dir = trailingslashit( WP_CONTENT_DIR ) . 'fairflock-custom';

	/**
	 * Filters the directory that holds FairFlock custom PHP modules.
	 *
	 * @since 0.9.730
	 *
	 * @param string $dir Absolute path without trailing slash preference (may include slash).
	 */
	return untrailingslashit( (string) apply_filters( 'fairflock_custom_code_dir', $dir ) );
}

/**
 * Ensures the custom-code directory exists with a protective index.php.
 *
 * @since 0.9.730
 *
 * @return string Absolute directory path.
 */
function fairflock_custom_code_ensure_dir() {
	$dir = fairflock_custom_code_dir();

	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}

	$index = $dir . '/index.php';
	if ( ! file_exists( $index ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- one-time bootstrap file.
		file_put_contents( $index, "<?php\n// Silence is golden.\n" );
	}

	$htaccess = $dir . '/.htaccess';
	if ( ! file_exists( $htaccess ) ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $htaccess, "Deny from all\n" );
	}

	return $dir;
}

/**
 * Disabled module basenames.
 *
 * @since 0.9.730
 *
 * @return array<int, string>
 */
function fairflock_custom_code_disabled() {
	$disabled = get_option( 'fairflock_custom_code_disabled', array() );
	if ( ! is_array( $disabled ) ) {
		return array();
	}
	return array_values( array_filter( array_map( 'strval', $disabled ) ) );
}

/**
 * Whether a basename is a safe custom module filename.
 *
 * @since 0.9.730
 *
 * @param string $basename File name.
 * @return bool
 */
function fairflock_custom_code_is_safe_basename( $basename ) {
	$basename = (string) $basename;
	if ( '' === $basename || 'index.php' === $basename ) {
		return false;
	}
	if ( ! preg_match( '/^[A-Za-z0-9][A-Za-z0-9._-]{0,180}\.php$/', $basename ) ) {
		return false;
	}
	if ( false !== strpos( $basename, '..' ) ) {
		return false;
	}
	return true;
}

/**
 * Lists available custom PHP modules in the directory.
 *
 * @since 0.9.730
 *
 * @return array<int, array{file:string,path:string,enabled:bool,size:int,mtime:int}>
 */
function fairflock_custom_code_list_modules() {
	$dir = fairflock_custom_code_dir();
	if ( ! is_dir( $dir ) ) {
		return array();
	}

	$disabled = fairflock_custom_code_disabled();
	$files    = glob( $dir . '/*.php' );
	if ( ! is_array( $files ) ) {
		return array();
	}

	$modules = array();
	foreach ( $files as $path ) {
		$basename = basename( $path );
		if ( ! fairflock_custom_code_is_safe_basename( $basename ) ) {
			continue;
		}
		$real = realpath( $path );
		if ( false === $real || ! is_file( $real ) ) {
			continue;
		}
		$modules[] = array(
			'file'    => $basename,
			'path'    => $real,
			'enabled' => ! in_array( $basename, $disabled, true ),
			'size'    => (int) filesize( $real ),
			'mtime'   => (int) filemtime( $real ),
		);
	}

	usort(
		$modules,
		static function ( $a, $b ) {
			return strcasecmp( $a['file'], $b['file'] );
		}
	);

	return $modules;
}

/**
 * Heavy editor / admin / REST request. Custom modules (Tippspiel) must not
 * boot there: they exhaust PHP-FPM and nginx answers 503 for the whole shop,
 * often still after leaving Design → Editor.
 *
 * Own FairFlock / Tippspiel screens and their ajax stay allowed.
 *
 * @since 0.9.754
 *
 * @return bool
 */
function fairflock_is_site_editor_request() {
	$page = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? (string) $_GET['page'] : '';
	if ( '' !== $page && ( str_starts_with( $page, 'fairflock-' ) || str_starts_with( $page, 'ah-hwm27' ) ) ) {
		return false;
	}

	$action = isset( $_REQUEST['action'] ) && is_scalar( $_REQUEST['action'] ) ? (string) $_REQUEST['action'] : '';
	if ( '' !== $action && ( str_starts_with( $action, 'fairflock_' ) || str_starts_with( $action, 'ah_hwm27' ) ) ) {
		return false;
	}

	$pagenow = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';
	$script  = isset( $_SERVER['SCRIPT_FILENAME'] ) ? basename( (string) $_SERVER['SCRIPT_FILENAME'] ) : '';

	$editor_scripts = array(
		'site-editor.php',
		'post.php',
		'post-new.php',
		'widgets.php',
		'nav-menus.php',
		'customize.php',
		'revision.php',
		'admin-ajax.php',
		'admin-post.php',
	);
	if ( in_array( $pagenow, $editor_scripts, true ) || in_array( $script, $editor_scripts, true ) ) {
		return true;
	}

	if ( function_exists( 'is_admin' ) && is_admin() ) {
		return true;
	}

	$uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$ref = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : '';
	$needles = array( 'site-editor.php', '/wp-admin/post.php', '/wp-admin/post-new.php', '/wp-admin/site-editor' );
	foreach ( array( $uri, $ref ) as $hay ) {
		if ( '' === $hay ) {
			continue;
		}
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $hay, $needle ) ) {
				return true;
			}
		}
	}

	if ( isset( $_GET['wp_theme_preview'] ) || ( isset( $_GET['canvas'] ) && 'edit' === $_GET['canvas'] ) ) {
		return true;
	}

	if ( '' !== $uri && ( false !== strpos( $uri, '/wp-json/' ) || false !== strpos( $uri, 'rest_route=' ) ) ) {
		if ( false !== strpos( $uri, '/wc/' ) || false !== strpos( $uri, '/wc-admin/' ) ) {
			return false;
		}
		return true;
	}

	return false;
}

/**
 * Loads enabled custom PHP modules once per request.
 *
 * @since 0.9.730
 *
 * @return void
 */
function fairflock_custom_code_load_modules() {
	static $loaded = false;
	if ( $loaded ) {
		return;
	}
	$loaded = true;

	if ( fairflock_is_site_editor_request() ) {
		return;
	}

	$dir = fairflock_custom_code_dir();
	if ( ! is_dir( $dir ) ) {
		return;
	}

	$dir_real = realpath( $dir );
	if ( false === $dir_real ) {
		return;
	}

	/**
	 * Fires before FairFlock custom modules are included.
	 *
	 * @since 0.9.730
	 */
	do_action( 'fairflock_custom_code_before_load' );

	foreach ( fairflock_custom_code_list_modules() as $module ) {
		if ( empty( $module['enabled'] ) ) {
			continue;
		}

		$path = (string) $module['path'];
		// Stay inside the custom directory (no symlink escape).
		if ( 0 !== strpos( $path, $dir_real . DIRECTORY_SEPARATOR ) ) {
			continue;
		}

		/**
		 * Filters whether a custom module should load.
		 *
		 * @since 0.9.730
		 *
		 * @param bool   $load   Whether to load.
		 * @param string $file   Basename.
		 * @param string $path   Absolute path.
		 */
		if ( ! apply_filters( 'fairflock_custom_code_should_load', true, $module['file'], $path ) ) {
			continue;
		}

		include_once $path;
	}

	/**
	 * Fires after FairFlock custom modules were included.
	 *
	 * @since 0.9.730
	 */
	do_action( 'fairflock_custom_code_after_load' );
}
add_action( 'after_setup_theme', 'fairflock_custom_code_load_modules', 20 );

/**
 * Registers FairFlock → Custom Code admin screen.
 *
 * @since 0.9.730
 *
 * @return void
 */
function fairflock_custom_code_register_admin_page() {
	add_submenu_page(
		'fairflock-setup',
		__( 'Custom Code', 'fairflock' ),
		__( 'Custom Code', 'fairflock' ),
		'manage_options',
		'fairflock-custom-code',
		'fairflock_custom_code_render_admin_page'
	);
}
add_action( 'admin_menu', 'fairflock_custom_code_register_admin_page', 28 );

/**
 * Saves enable/disable state for custom modules.
 *
 * @since 0.9.730
 *
 * @return void
 */
function fairflock_custom_code_handle_admin_save() {
	if ( ! isset( $_POST['fairflock_custom_code_save'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'fairflock_custom_code_settings' );

	fairflock_custom_code_ensure_dir();

	$modules  = fairflock_custom_code_list_modules();
	$enabled  = isset( $_POST['fairflock_custom_code_enabled'] ) && is_array( $_POST['fairflock_custom_code_enabled'] )
		? array_map( 'sanitize_file_name', wp_unslash( $_POST['fairflock_custom_code_enabled'] ) )
		: array();
	$disabled = array();

	foreach ( $modules as $module ) {
		$file = $module['file'];
		if ( ! in_array( $file, $enabled, true ) ) {
			$disabled[] = $file;
		}
	}

	update_option( 'fairflock_custom_code_disabled', array_values( array_unique( $disabled ) ), false );

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'fairflock-custom-code',
				'updated' => '1',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'fairflock_custom_code_handle_admin_save' );

/**
 * Renders the Custom Code admin page.
 *
 * @since 0.9.730
 *
 * @return void
 */
function fairflock_custom_code_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$dir     = fairflock_custom_code_ensure_dir();
	$modules = fairflock_custom_code_list_modules();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Custom Code', 'fairflock' ); ?></h1>

		<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Einstellungen gespeichert.', 'fairflock' ); ?></p></div>
		<?php endif; ?>

		<p>
			<?php
			echo esc_html__(
				'Hier bindest du individuelle PHP-Module ein (z. B. Tippspiel). Dateien liegen außerhalb des Themes und bleiben bei Updates erhalten.',
				'fairflock'
			);
			?>
		</p>

		<div class="card" style="max-width:52rem;padding:1rem 1.25rem;margin:1rem 0;">
			<p style="margin-top:0"><strong><?php esc_html_e( 'Ordner', 'fairflock' ); ?></strong></p>
			<code style="display:block;word-break:break-all;"><?php echo esc_html( $dir ); ?></code>
			<ol style="margin:0.75rem 0 0">
				<li><?php esc_html_e( 'PHP-Datei in diesen Ordner legen (z. B. heim-wm-27-tippspiel.php).', 'fairflock' ); ?></li>
				<li><?php esc_html_e( 'Unten aktivieren und speichern.', 'fairflock' ); ?></li>
				<li><?php esc_html_e( 'Kein PHP aus der Datenbank — nur Dateien von der Festplatte (sicherer als WPCode-eval).', 'fairflock' ); ?></li>
			</ol>
			<p class="description" style="margin-bottom:0">
				<?php esc_html_e( 'Hinweis: Wenn dieselbe Datei zusätzlich als MU-Plugin liegt, verhindert die class_exists-Absicherung doppelte Klassen — trotzdem nur eine Quelle nutzen.', 'fairflock' ); ?>
			</p>
		</div>

		<form method="post" action="">
			<?php wp_nonce_field( 'fairflock_custom_code_settings' ); ?>

			<?php if ( empty( $modules ) ) : ?>
				<p><em><?php esc_html_e( 'Noch keine PHP-Module gefunden. Lege eine .php-Datei in den Ordner oben.', 'fairflock' ); ?></em></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:52rem">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Aktiv', 'fairflock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Datei', 'fairflock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Größe', 'fairflock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Geändert', 'fairflock' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $modules as $module ) : ?>
							<tr>
								<td>
									<label>
										<input
											type="checkbox"
											name="fairflock_custom_code_enabled[]"
											value="<?php echo esc_attr( $module['file'] ); ?>"
											<?php checked( ! empty( $module['enabled'] ) ); ?>
										/>
									</label>
								</td>
								<td><code><?php echo esc_html( $module['file'] ); ?></code></td>
								<td><?php echo esc_html( size_format( (int) $module['size'] ) ); ?></td>
								<td>
									<?php
									echo esc_html(
										wp_date(
											get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
											(int) $module['mtime']
										)
									);
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<?php submit_button( __( 'Speichern', 'fairflock' ), 'primary', 'fairflock_custom_code_save' ); ?>
		</form>
	</div>
	<?php
}
