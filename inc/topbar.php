<?php
/**
 * Top-Bar über der Navbar (Design → Customizer → Top-Bar).
 *
 * @package FairFlock
 * @since 0.9.755
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default top bar settings (theme mod name => value).
 *
 * @since 0.9.755
 *
 * @return array<string, string>
 */
function fairflock_topbar_defaults() {
	return array(
		'fairflock_topbar_enabled'    => '',
		'fairflock_topbar_bg'         => '#111418',
		'fairflock_topbar_color'      => '#ffffff',
		'fairflock_topbar_text'       => '',
		'fairflock_topbar_link_label' => '',
		'fairflock_topbar_link_url'   => '',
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
	$raw = array();
	foreach ( fairflock_topbar_defaults() as $key => $default ) {
		$raw[ $key ] = trim( (string) get_theme_mod( $key, $default ) );
	}
	$defaults = fairflock_topbar_defaults();
	$bg       = sanitize_hex_color( $raw['fairflock_topbar_bg'] );
	$color    = sanitize_hex_color( $raw['fairflock_topbar_color'] );

	return array(
		'enabled'    => '1' === $raw['fairflock_topbar_enabled'],
		'bg'         => $bg ? $bg : $defaults['fairflock_topbar_bg'],
		'color'      => $color ? $color : $defaults['fairflock_topbar_color'],
		'text'       => $raw['fairflock_topbar_text'],
		'link_label' => $raw['fairflock_topbar_link_label'],
		'link_url'   => $raw['fairflock_topbar_link_url'],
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
 * Sanitizes the on/off setting.
 *
 * @since 0.9.755
 *
 * @param mixed $value Raw.
 * @return string
 */
function fairflock_topbar_sanitize_checkbox( $value ) {
	return ! empty( $value ) && 'false' !== $value ? '1' : '';
}

/**
 * Registers the Customizer section.
 *
 * @since 0.9.755
 *
 * @param WP_Customize_Manager $wp_customize Manager.
 * @return void
 */
function fairflock_topbar_customize_register( $wp_customize ) {
	$defaults = fairflock_topbar_defaults();

	$wp_customize->add_section(
		'fairflock_topbar',
		array(
			'title'       => __( 'Top-Bar', 'fairflock' ),
			'description' => __( 'Schmale Leiste über der Navigation: Text links, Link rechts.', 'fairflock' ),
			'priority'    => 30,
		)
	);

	$fields = array(
		'fairflock_topbar_enabled'    => array(
			'label'    => __( 'Top-Bar anzeigen', 'fairflock' ),
			'type'     => 'checkbox',
			'sanitize' => 'fairflock_topbar_sanitize_checkbox',
		),
		'fairflock_topbar_bg'         => array(
			'label'    => __( 'Hintergrundfarbe', 'fairflock' ),
			'type'     => 'color',
			'sanitize' => 'sanitize_hex_color',
		),
		'fairflock_topbar_color'      => array(
			'label'    => __( 'Textfarbe', 'fairflock' ),
			'type'     => 'color',
			'sanitize' => 'sanitize_hex_color',
		),
		'fairflock_topbar_text'       => array(
			'label'    => __( 'Text links', 'fairflock' ),
			'type'     => 'text',
			'sanitize' => 'sanitize_text_field',
		),
		'fairflock_topbar_link_label' => array(
			'label'       => __( 'Linktext rechts', 'fairflock' ),
			'description' => __( 'Der Link erscheint, wenn Linktext und URL gesetzt sind.', 'fairflock' ),
			'type'        => 'text',
			'sanitize'    => 'sanitize_text_field',
		),
		'fairflock_topbar_link_url'   => array(
			'label'    => __( 'Link-URL', 'fairflock' ),
			'type'     => 'url',
			'sanitize' => 'esc_url_raw',
		),
	);

	foreach ( $fields as $id => $field ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $defaults[ $id ],
				'sanitize_callback' => $field['sanitize'],
			)
		);

		$control = array(
			'label'       => $field['label'],
			'description' => $field['description'] ?? '',
			'section'     => 'fairflock_topbar',
		);
		if ( 'color' === $field['type'] ) {
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, $control ) );
			continue;
		}
		$control['type'] = $field['type'];
		$wp_customize->add_control( $id, $control );
	}
}
add_action( 'customize_register', 'fairflock_topbar_customize_register' );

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
