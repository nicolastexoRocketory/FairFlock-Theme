<?php
/**
 * Top-Bar über der Navbar (FairFlock → Top-Bar).
 *
 * @package FairFlock
 * @since 0.9.755
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default top bar settings.
 *
 * @since 0.9.755
 *
 * @return array<string, string>
 */
function fairflock_topbar_defaults() {
	return array(
		'enabled'    => '',
		'bg'         => '#111418',
		'color'      => '#ffffff',
		'text'       => '',
		'link_label' => '',
		'link_url'   => '',
	);
}

/**
 * Current top bar settings.
 *
 * @since 0.9.755
 *
 * @return array{enabled:bool,bg:string,color:string,text:string,link_label:string,link_url:string}
 */
function fairflock_topbar_settings() {
	$defaults = fairflock_topbar_defaults();
	$saved    = get_option( 'fairflock_topbar', array() );
	if ( ! is_array( $saved ) || array() === $saved ) {
		$saved = array();
		foreach ( $defaults as $key => $default ) {
			$saved[ $key ] = (string) get_theme_mod( 'fairflock_topbar_' . $key, $default );
		}
	}
	$raw = array_merge( $defaults, array_map( 'strval', $saved ) );

	$bg    = sanitize_hex_color( $raw['bg'] );
	$color = sanitize_hex_color( $raw['color'] );

	return array(
		'enabled'    => '1' === $raw['enabled'],
		'bg'         => $bg ? $bg : $defaults['bg'],
		'color'      => $color ? $color : $defaults['color'],
		'text'       => trim( $raw['text'] ),
		'link_label' => trim( $raw['link_label'] ),
		'link_url'   => trim( $raw['link_url'] ),
	);
}

/**
 * Whether the top bar is on and has something to show.
 *
 * @since 0.9.755
 *
 * @return bool
 */
function fairflock_topbar_is_active() {
	$s = fairflock_topbar_settings();
	return $s['enabled'] && ( '' !== $s['text'] || ( '' !== $s['link_label'] && '' !== $s['link_url'] ) );
}

/**
 * Registers FairFlock → Top-Bar.
 *
 * @since 0.9.756
 *
 * @return void
 */
function fairflock_topbar_register_admin_page() {
	add_submenu_page(
		'fairflock-setup',
		__( 'Top-Bar', 'fairflock' ),
		__( 'Top-Bar', 'fairflock' ),
		'manage_options',
		'fairflock-topbar',
		'fairflock_topbar_render_admin_page'
	);
}
add_action( 'admin_menu', 'fairflock_topbar_register_admin_page', 28 );

/**
 * Color picker on the Top-Bar admin page.
 *
 * @since 0.9.756
 *
 * @param string $hook Admin hook.
 * @return void
 */
function fairflock_topbar_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'fairflock-topbar' ) ) {
		return;
	}
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'wp-color-picker' );
	wp_add_inline_script(
		'wp-color-picker',
		'jQuery(function($){$(".ff-topbar-color").wpColorPicker();});'
	);
}
add_action( 'admin_enqueue_scripts', 'fairflock_topbar_admin_assets' );

/**
 * Saves top bar settings.
 *
 * @since 0.9.756
 *
 * @return void
 */
function fairflock_topbar_handle_admin_save() {
	if ( ! isset( $_POST['fairflock_topbar_save'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'fairflock_topbar_settings' );

	$in  = isset( $_POST['fairflock_topbar'] ) && is_array( $_POST['fairflock_topbar'] ) ? wp_unslash( $_POST['fairflock_topbar'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
	$def = fairflock_topbar_defaults();
	$bg  = isset( $in['bg'] ) ? sanitize_hex_color( (string) $in['bg'] ) : '';
	$ink = isset( $in['color'] ) ? sanitize_hex_color( (string) $in['color'] ) : '';

	update_option(
		'fairflock_topbar',
		array(
			'enabled'    => ! empty( $in['enabled'] ) ? '1' : '',
			'bg'         => $bg ? $bg : $def['bg'],
			'color'      => $ink ? $ink : $def['color'],
			'text'       => isset( $in['text'] ) ? sanitize_text_field( (string) $in['text'] ) : '',
			'link_label' => isset( $in['link_label'] ) ? sanitize_text_field( (string) $in['link_label'] ) : '',
			'link_url'   => isset( $in['link_url'] ) ? esc_url_raw( (string) $in['link_url'] ) : '',
		),
		false
	);

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'    => 'fairflock-topbar',
				'updated' => '1',
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}
add_action( 'admin_init', 'fairflock_topbar_handle_admin_save' );

/**
 * Renders the Top-Bar admin page.
 *
 * @since 0.9.756
 *
 * @return void
 */
function fairflock_topbar_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$s    = fairflock_topbar_settings();
	$name = static function ( $key ) {
		return 'fairflock_topbar[' . $key . ']';
	};
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Top-Bar', 'fairflock' ); ?></h1>
		<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Einstellungen gespeichert.', 'fairflock' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Schmale Leiste über der Navigation: Text links, Link rechts. Ohne Text und ohne Link bleibt sie unsichtbar.', 'fairflock' ); ?></p>
		<form method="post" action="">
			<?php wp_nonce_field( 'fairflock_topbar_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Aktiv', 'fairflock' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $name( 'enabled' ) ); ?>" value="1" <?php checked( true, $s['enabled'] ); ?> />
							<?php esc_html_e( 'Top-Bar auf der Website anzeigen', 'fairflock' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Farben', 'fairflock' ); ?></th>
					<td>
						<p style="display:flex;flex-wrap:wrap;gap:16px 24px;align-items:flex-start;margin:0;">
							<label>
								<span style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Hintergrundfarbe', 'fairflock' ); ?></span>
								<input type="text" class="ff-topbar-color" name="<?php echo esc_attr( $name( 'bg' ) ); ?>" value="<?php echo esc_attr( $s['bg'] ); ?>" data-default-color="#111418" />
							</label>
							<label>
								<span style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Textfarbe', 'fairflock' ); ?></span>
								<input type="text" class="ff-topbar-color" name="<?php echo esc_attr( $name( 'color' ) ); ?>" value="<?php echo esc_attr( $s['color'] ); ?>" data-default-color="#ffffff" />
							</label>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ffTopbarText"><?php esc_html_e( 'Text links', 'fairflock' ); ?></label></th>
					<td>
						<input type="text" class="large-text" id="ffTopbarText" name="<?php echo esc_attr( $name( 'text' ) ); ?>" value="<?php echo esc_attr( $s['text'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Link rechts', 'fairflock' ); ?></th>
					<td>
						<input type="text" class="regular-text" name="<?php echo esc_attr( $name( 'link_label' ) ); ?>" value="<?php echo esc_attr( $s['link_label'] ); ?>" placeholder="<?php esc_attr_e( 'Linktext', 'fairflock' ); ?>" aria-label="<?php esc_attr_e( 'Linktext', 'fairflock' ); ?>" />
						<input type="url" class="regular-text" name="<?php echo esc_attr( $name( 'link_url' ) ); ?>" value="<?php echo esc_attr( $s['link_url'] ); ?>" placeholder="https://" aria-label="<?php esc_attr_e( 'Link-URL', 'fairflock' ); ?>" />
						<p class="description"><?php esc_html_e( 'Der Link erscheint, wenn Linktext und URL gesetzt sind.', 'fairflock' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Speichern', 'fairflock' ), 'primary', 'fairflock_topbar_save' ); ?>
		</form>
	</div>
	<?php
}

/**
 * Enqueues the top bar CSS only while the bar is shown.
 *
 * @since 0.9.755
 *
 * @return void
 */
function fairflock_topbar_enqueue() {
	if ( ! fairflock_topbar_is_active() ) {
		return;
	}
	$s = fairflock_topbar_settings();
	wp_enqueue_style(
		'fairflock-topbar',
		FAIRFLOCK_URI . '/assets/css/topbar.css',
		array( 'fairflock-components' ),
		FAIRFLOCK_VERSION
	);
	wp_add_inline_style(
		'fairflock-topbar',
		sprintf( '.ff-topbar{--tb-bg:%1$s;--tb-ink:%2$s;}', $s['bg'], $s['color'] )
	);
}
add_action( 'wp_enqueue_scripts', 'fairflock_topbar_enqueue', 30 );

/**
 * Body class for the header offset.
 *
 * @since 0.9.755
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function fairflock_topbar_body_class( $classes ) {
	if ( fairflock_topbar_is_active() ) {
		$classes[] = 'ff-has-topbar';
	}
	return $classes;
}
add_filter( 'body_class', 'fairflock_topbar_body_class' );

/**
 * Top bar markup plus the script that reports its real height to the header.
 *
 * @since 0.9.755
 *
 * @return string
 */
function fairflock_topbar_markup() {
	$s    = fairflock_topbar_settings();
	$html = '';
	if ( '' !== $s['text'] ) {
		$html .= '<span class="ff-topbar__text">' . esc_html( $s['text'] ) . '</span>';
	}
	if ( '' !== $s['link_label'] && '' !== $s['link_url'] ) {
		$html .= '<a class="ff-topbar__link" href="' . esc_url( $s['link_url'] ) . '">' . esc_html( $s['link_label'] ) . '</a>';
	}

	$js = <<<'JS'
(function () {
	var bar = document.getElementById("ffTopbar");
	if (!bar) return;
	function sync() {
		document.documentElement.style.setProperty("--ff-topbar-height", bar.offsetHeight + "px");
		if (window.fairflockSyncHeaderClearance) window.fairflockSyncHeaderClearance();
	}
	sync();
	if (typeof ResizeObserver !== "undefined") {
		new ResizeObserver(sync).observe(bar);
	} else {
		window.addEventListener("resize", sync);
	}
})();
JS;

	return '<div class="ff-topbar" id="ffTopbar" role="region" aria-label="' . esc_attr__( 'Hinweis', 'fairflock' ) . '"><div class="ff-topbar__inner">' . $html . '</div></div>'
		. wp_get_inline_script_tag( $js );
}

/**
 * Prints the top bar directly before the root .ff-header group.
 *
 * Runs on render, so headers customized in the Site Editor get it as well.
 *
 * @since 0.9.755
 *
 * @param string               $block_content Rendered HTML.
 * @param array<string, mixed> $block         Parsed block.
 * @return string
 */
function fairflock_topbar_render_block( $block_content, $block ) {
	static $done = false;
	if ( $done || is_admin() || wp_is_serving_rest_request() ) {
		return $block_content;
	}
	$class = isset( $block['attrs']['className'] ) ? (string) $block['attrs']['className'] : '';
	if ( ! preg_match( '/(^|\s)ff-header(\s|$)/', $class ) || ! fairflock_topbar_is_active() ) {
		return $block_content;
	}
	$done = true;
	return fairflock_topbar_markup() . $block_content;
}
add_filter( 'render_block_core/group', 'fairflock_topbar_render_block', 40, 2 );
