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
		'bg'         => '',
		'color'      => '#ffffff',
		'text'       => '',
		'link_label' => '',
		'link_url'   => '',
		'hide_ids'   => '',
		'pad_x'      => '24',
		'pad_y'      => '8',
	);
}

/**
 * Theme accent hex (palette slug "brand"), including Global Styles overrides.
 *
 * @since 0.9.758
 *
 * @return string
 */
function fairflock_theme_accent_hex() {
	$fallback = '#377530';
	if ( function_exists( 'fairflock_color_palette_map' ) ) {
		$map = fairflock_color_palette_map();
		if ( ! empty( $map['brand'] ) ) {
			$fallback = (string) $map['brand'];
		}
	}
	if ( ! function_exists( 'wp_get_global_settings' ) ) {
		return $fallback;
	}
	$palette = wp_get_global_settings( array( 'color', 'palette' ) );
	$walk    = static function ( $items ) use ( &$walk ) {
		if ( ! is_array( $items ) ) {
			return '';
		}
		if ( isset( $items['slug'] ) && 'brand' === $items['slug'] && ! empty( $items['color'] ) ) {
			return (string) $items['color'];
		}
		foreach ( $items as $item ) {
			if ( is_array( $item ) ) {
				$found = $walk( $item );
				if ( '' !== $found ) {
					return $found;
				}
			}
		}
		return '';
	};
	$found = $walk( $palette );
	return '' !== $found ? $found : $fallback;
}

/**
 * First scalar string from a POST field.
 *
 * @since 0.9.758
 *
 * @param array<string,mixed> $in  Unslashed POST bag.
 * @param string              $key Field key.
 * @return string
 */
function fairflock_topbar_request_text( $in, $key ) {
	if ( ! isset( $in[ $key ] ) ) {
		return '';
	}
	$value = $in[ $key ];
	if ( is_array( $value ) ) {
		$value = reset( $value );
	}
	return is_scalar( $value ) ? (string) $value : '';
}

/**
 * Current top bar settings.
 *
 * @since 0.9.755
 *
 * @return array{enabled:bool,bg:string,bg_theme:bool,color:string,text:string,link_label:string,link_url:string,hide_ids:int[],pad_x:int,pad_y:int}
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

	$flat = array();
	foreach ( $saved as $key => $value ) {
		if ( is_scalar( $value ) || null === $value ) {
			$flat[ (string) $key ] = (string) $value;
		}
	}
	$raw = array_merge( $defaults, $flat );

	/* First load after 0.9.758: old default #111418 becomes theme accent. */
	if ( ! array_key_exists( 'pad_x', $saved ) && ( '#111418' === $raw['bg'] || '' === $raw['bg'] ) ) {
		$raw['bg'] = '';
	}

	$bg_theme = '' === $raw['bg'];
	$bg       = $bg_theme ? '' : sanitize_hex_color( $raw['bg'] );
	$color    = sanitize_hex_color( $raw['color'] );

	$hide_ids = array();
	foreach ( explode( ',', $raw['hide_ids'] ) as $id ) {
		$id = absint( $id );
		if ( $id > 0 ) {
			$hide_ids[] = $id;
		}
	}
	$hide_ids = array_values( array_unique( $hide_ids ) );

	return array(
		'enabled'    => '1' === $raw['enabled'],
		'bg'         => $bg ? $bg : '',
		'bg_theme'   => $bg_theme || ! $bg,
		'color'      => $color ? $color : $defaults['color'],
		'text'       => trim( $raw['text'] ),
		'link_label' => trim( $raw['link_label'] ),
		'link_url'   => trim( $raw['link_url'] ),
		'hide_ids'   => $hide_ids,
		'pad_x'      => min( 120, max( 0, (int) $raw['pad_x'] ) ),
		'pad_y'      => min( 48, max( 0, (int) $raw['pad_y'] ) ),
	);
}

/**
 * CSS background value: theme accent or a custom hex.
 *
 * @since 0.9.758
 *
 * @param array<string,mixed>|null $s Settings.
 * @return string
 */
function fairflock_topbar_bg_css( $s = null ) {
	$s = is_array( $s ) ? $s : fairflock_topbar_settings();
	if ( ! empty( $s['bg_theme'] ) || '' === $s['bg'] ) {
		return 'var(--wp--preset--color--brand, ' . fairflock_theme_accent_hex() . ')';
	}
	return $s['bg'];
}

/**
 * Whether this request is a page the top bar should skip.
 *
 * @since 0.9.758
 *
 * @param int[] $hide_ids Page IDs.
 * @return bool
 */
function fairflock_topbar_is_hidden_here( $hide_ids ) {
	if ( ! $hide_ids ) {
		return false;
	}
	$id = 0;
	if ( is_front_page() ) {
		$id = (int) get_option( 'page_on_front' );
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$id = (int) wc_get_page_id( 'shop' );
	} elseif ( is_singular() ) {
		$id = (int) get_queried_object_id();
	}
	return $id > 0 && in_array( $id, $hide_ids, true );
}

/**
 * Whether the top bar is on and has something to show on this request.
 *
 * @since 0.9.755
 *
 * @return bool
 */
function fairflock_topbar_is_active() {
	$s = fairflock_topbar_settings();
	if ( ! $s['enabled'] || ( '' === $s['text'] && ( '' === $s['link_label'] || '' === $s['link_url'] ) ) ) {
		return false;
	}
	return ! fairflock_topbar_is_hidden_here( $s['hide_ids'] );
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
	$js = <<<'JS'
jQuery(function($){
	$(".ff-topbar-color").wpColorPicker();
	function syncBg() {
		var on = $("#ffTopbarBgTheme").is(":checked");
		$(".ff-topbar-bg-custom").toggle(!on);
	}
	$("#ffTopbarBgTheme").on("change", syncBg);
	syncBg();
});
JS;
	wp_add_inline_script( 'wp-color-picker', $js );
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
	$ink = sanitize_hex_color( fairflock_topbar_request_text( $in, 'color' ) );

	$hide_ids = array();
	if ( isset( $in['hide_ids'] ) && is_array( $in['hide_ids'] ) ) {
		foreach ( $in['hide_ids'] as $id ) {
			$id = absint( $id );
			if ( $id > 0 ) {
				$hide_ids[] = $id;
			}
		}
	}
	$hide_ids = array_values( array_unique( $hide_ids ) );

	$bg_theme = ! empty( $in['bg_theme'] );
	$bg       = $bg_theme ? '' : sanitize_hex_color( fairflock_topbar_request_text( $in, 'bg' ) );
	$pad_x    = fairflock_topbar_request_text( $in, 'pad_x' );
	$pad_y    = fairflock_topbar_request_text( $in, 'pad_y' );

	update_option(
		'fairflock_topbar',
		array(
			'enabled'    => ! empty( $in['enabled'] ) ? '1' : '',
			'bg'         => $bg ? $bg : '',
			'color'      => $ink ? $ink : $def['color'],
			'text'       => sanitize_text_field( fairflock_topbar_request_text( $in, 'text' ) ),
			'link_label' => sanitize_text_field( fairflock_topbar_request_text( $in, 'link_label' ) ),
			'link_url'   => esc_url_raw( fairflock_topbar_request_text( $in, 'link_url' ) ),
			'hide_ids'   => implode( ',', $hide_ids ),
			'pad_x'      => (string) min( 120, max( 0, '' === $pad_x ? (int) $def['pad_x'] : (int) $pad_x ) ),
			'pad_y'      => (string) min( 48, max( 0, '' === $pad_y ? (int) $def['pad_y'] : (int) $pad_y ) ),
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

	$s      = fairflock_topbar_settings();
	$accent = fairflock_theme_accent_hex();
	$bg_val = $s['bg_theme'] ? $accent : $s['bg'];
	$name   = static function ( $key ) {
		return 'fairflock_topbar[' . $key . ']';
	};
	$pages = get_pages(
		array(
			'sort_column' => 'post_title',
			'number'      => 200,
		)
	);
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
						<p style="margin:0 0 12px;">
							<label>
								<input type="checkbox" id="ffTopbarBgTheme" name="<?php echo esc_attr( $name( 'bg_theme' ) ); ?>" value="1" <?php checked( true, $s['bg_theme'] ); ?> />
								<?php esc_html_e( 'Theme-Akzentfarbe als Hintergrund (Standard)', 'fairflock' ); ?>
							</label>
						</p>
						<p style="display:flex;flex-wrap:wrap;gap:16px 24px;align-items:flex-start;margin:0;" class="ff-topbar-bg-custom">
							<label>
								<span style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Hintergrundfarbe', 'fairflock' ); ?></span>
								<input type="text" class="ff-topbar-color" name="<?php echo esc_attr( $name( 'bg' ) ); ?>" value="<?php echo esc_attr( $bg_val ); ?>" data-default-color="<?php echo esc_attr( $accent ); ?>" />
							</label>
						</p>
						<p style="display:flex;flex-wrap:wrap;gap:16px 24px;align-items:flex-start;margin:12px 0 0;">
							<label>
								<span style="display:block;margin-bottom:6px;"><?php esc_html_e( 'Textfarbe', 'fairflock' ); ?></span>
								<input type="text" class="ff-topbar-color" name="<?php echo esc_attr( $name( 'color' ) ); ?>" value="<?php echo esc_attr( $s['color'] ); ?>" data-default-color="#ffffff" />
							</label>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Abstand zum Rand', 'fairflock' ); ?></th>
					<td>
						<label>
							<?php esc_html_e( 'Links/rechts', 'fairflock' ); ?>
							<input type="number" class="small-text" min="0" max="120" name="<?php echo esc_attr( $name( 'pad_x' ) ); ?>" value="<?php echo esc_attr( (string) $s['pad_x'] ); ?>" />
							px
						</label>
						<label style="margin-left:16px;">
							<?php esc_html_e( 'Oben/unten', 'fairflock' ); ?>
							<input type="number" class="small-text" min="0" max="48" name="<?php echo esc_attr( $name( 'pad_y' ) ); ?>" value="<?php echo esc_attr( (string) $s['pad_y'] ); ?>" />
							px
						</label>
						<p class="description"><?php esc_html_e( 'Innenabstand zwischen Text/Link und dem Rand der Leiste.', 'fairflock' ); ?></p>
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
				<tr>
					<th scope="row"><?php esc_html_e( 'Ausblenden auf', 'fairflock' ); ?></th>
					<td>
						<?php if ( $pages ) : ?>
							<div style="max-height:220px;overflow:auto;border:1px solid #c3c4c7;padding:8px 12px;background:#fff;max-width:420px;">
								<?php foreach ( $pages as $page ) : ?>
									<label style="display:block;margin:4px 0;">
										<input type="checkbox" name="<?php echo esc_attr( $name( 'hide_ids' ) ); ?>[]" value="<?php echo esc_attr( (string) $page->ID ); ?>" <?php checked( in_array( (int) $page->ID, $s['hide_ids'], true ) ); ?> />
										<?php echo esc_html( $page->post_title ); ?>
									</label>
								<?php endforeach; ?>
							</div>
							<p class="description"><?php esc_html_e( 'Auf diesen Seiten wird die Top-Bar nicht angezeigt.', 'fairflock' ); ?></p>
						<?php else : ?>
							<p class="description"><?php esc_html_e( 'Keine Seiten vorhanden.', 'fairflock' ); ?></p>
						<?php endif; ?>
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
		sprintf(
			'.ff-topbar{--tb-bg:%1$s;--tb-ink:%2$s;--tb-pad-x:%3$dpx;--tb-pad-y:%4$dpx;}',
			$s['bg_theme'] ? fairflock_topbar_bg_css( $s ) : $s['bg'],
			$s['color'],
			$s['pad_x'],
			$s['pad_y']
		)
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
