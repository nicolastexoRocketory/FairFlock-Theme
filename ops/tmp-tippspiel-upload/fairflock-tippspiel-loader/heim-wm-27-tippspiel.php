<?php
/**
 * HEIM WM 27 Tippspiel – All-in-one (WPCode / MU-Plugin)
 *
 * WPCode: Typ „PHP Snippet“, „Run everywhere“.
 * Öffnendes <?php in WPCode weglassen, falls der Editor es schon setzt.
 *
 * Voraussetzungen: WooCommerce aktiv.
 * Einstieg: Mein Konto → Tippspiel
 *
 * @package Amateurhandball
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AH_Hwm27_Tippspiel_App', false ) ) {

final class AH_Hwm27_Tippspiel_App {
	const VERSION         = '0.15.23';
	const ENDPOINT        = 'tippspiel';
	const OPT_MATCHES     = 'ah_hwm27_matches';
	const OPT_RESULTS     = 'ah_hwm27_results';
	const OPT_STOCK       = 'ah_hwm27_stock';
	const OPT_TEAMS       = 'ah_hwm27_teams';
	const OPT_BONUS       = 'ah_hwm27_bonus_results';
	const OPT_HEROES      = 'ah_hwm27_heroes';
	const OPT_TERMS       = 'ah_hwm27_terms';
	const OPT_POPUPS      = 'ah_hwm27_popups';
	const OPT_NATIONS     = 'ah_hwm27_nations';
	const OPT_LEADS       = 'ah_hwm27_leads';
	const META_PROFILE    = 'ah_hwm27_profile';
	const META_ADDRESS    = 'ah_hwm27_address';
	const META_TIPS       = 'ah_hwm27_tips';
	const META_TEAM       = 'ah_hwm27_team';
	const META_SKIP_TEAM  = 'ah_hwm27_skip_team';
	const META_BONUS      = 'ah_hwm27_bonus';
	const META_FLASH      = 'ah_hwm27_flash';
	const META_JOIN_DRAFT = 'ah_hwm27_join_draft';
	const NONCE           = 'ah_hwm27_nonce';
	const SIZES           = array( 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL' );
	const SHIP_MIN        = 10;
	const TOP_TIPPERS     = 5;
	const CONFIRM_TTL     = 172800; // 48h
	const CONFIRM_RESEND  = 60; // Sekunden zwischen Mails
	const TIP_LOCK_BEFORE = 300; // 5 Min. vor Anpfiff Tipps zu
	const BONUS_WINNER_PTS = 5;
	const BONUS_SEMI_PTS   = 2; // pro richtigem Halbfinalisten
	const SHORTCODE        = 'tippspiel';

	/** @var bool */
	private static $booted = false;

	/** @var string Link-Basis, wenn per Shortcode eingebettet. */
	private static $base_override = '';

	/** @var string Rücksprung nach Formularen, wenn per Shortcode eingebettet. */
	private static $return_override = '';

	/** @var bool Shortcode wurde in diesem Request schon gerendert. */
	private static $shortcode_rendered = false;

	public static function init() {
		// WPCode lädt oft erst nach plugins_loaded – deshalb sofort booten, wenn möglich.
		if ( class_exists( 'WooCommerce', false ) || did_action( 'woocommerce_loaded' ) || did_action( 'plugins_loaded' ) ) {
			self::boot();
		}
		add_action( 'woocommerce_loaded', array( __CLASS__, 'boot' ), 5 );
		add_action( 'plugins_loaded', array( __CLASS__, 'boot' ), 20 );
	}

	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		self::$booted = true;

		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu_item' ), 20 );
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render_endpoint' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 100 );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'gewinnspiel', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp', array( __CLASS__, 'shortcode_nocache' ), 0 );
		add_action( 'send_headers', array( __CLASS__, 'shortcode_nocache' ), 0 );
		add_action( 'template_redirect', array( __CLASS__, 'shortcode_nocache' ), 0 );
		add_filter( 'wp_headers', array( __CLASS__, 'shortcode_cache_headers' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'remember_embed_return' ) );
		add_filter( 'woocommerce_registration_redirect', array( __CLASS__, 'wc_register_redirect' ) );
		add_action( 'admin_post_ah_hwm27_action', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_post_nopriv_ah_hwm27_action', array( __CLASS__, 'handle_post' ) );
		add_action( 'init', array( __CLASS__, 'maybe_confirm_from_link' ), 20 );
		add_action( 'wp_ajax_ah_hwm27_teams', array( __CLASS__, 'ajax_teams' ) );
		add_action( 'wp_ajax_nopriv_ah_hwm27_teams', array( __CLASS__, 'ajax_teams' ) );
		add_action( 'wp_ajax_ah_hwm27_view', array( __CLASS__, 'ajax_view' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'admin_handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 100 );
		add_action( 'woocommerce_edit_account_form', array( __CLASS__, 'account_team_field' ) );
		add_action( 'woocommerce_save_account_details', array( __CLASS__, 'save_account_team' ), 20 );
		add_filter( 'woocommerce_login_redirect', array( __CLASS__, 'wc_login_redirect' ), 20, 2 );
		add_filter( 'login_redirect', array( __CLASS__, 'wp_login_redirect' ), 20, 3 );
		add_filter( 'document_title_parts', array( __CLASS__, 'document_title_parts' ), 20 );
		add_filter( 'the_title', array( __CLASS__, 'filter_account_page_title' ), 20, 2 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );

		if ( did_action( 'init' ) ) {
			self::ensure_defaults();
			self::add_endpoint();
			self::maybe_flush_rewrites( true );
		} else {
			add_action( 'init', array( __CLASS__, 'ensure_defaults' ), 5 );
			// Endpoint zuerst registrieren, danach flushen — sonst fehlt /mein-konto/tippspiel/.
			add_action( 'init', array( __CLASS__, 'add_endpoint' ), 10 );
			add_action( 'init', array( __CLASS__, 'maybe_flush_rewrites' ), 11 );
		}
	}

	public static function query_vars( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;
		return $vars;
	}

	public static function maybe_flush_rewrites( $force = false ) {
		$flag = get_option( 'ah_hwm27_flush' );
		if ( $force || self::VERSION !== $flag ) {
			flush_rewrite_rules( false );
			update_option( 'ah_hwm27_flush', self::VERSION, false );
		}
	}

	public static function ensure_defaults() {
		if ( ! get_option( self::OPT_MATCHES ) ) {
			update_option(
				self::OPT_MATCHES,
				array(
					array(
						'id'     => 'm01',
						'when'   => '2027-01-13 20:30:00',
						'home'   => 'Deutschland',
						'away'   => 'Tunesien',
						'double' => 1,
					),
					array(
						'id'     => 'm02',
						'when'   => '2027-01-14 18:00:00',
						'home'   => 'Island',
						'away'   => 'Spanien',
						'double' => 1,
					),
					array(
						'id'     => 'm03',
						'when'   => '2027-01-15 15:30:00',
						'home'   => 'Färöer',
						'away'   => 'Kroatien',
						'double' => 1,
					),
					array(
						'id'     => 'm04',
						'when'   => '2027-01-16 20:30:00',
						'home'   => 'Frankreich',
						'away'   => 'Norwegen',
						'double' => 0,
					),
					array(
						'id'     => 'm05',
						'when'   => '2027-01-17 18:00:00',
						'home'   => 'Deutschland',
						'away'   => 'Island',
						'double' => 1,
					),
					array(
						'id'     => 'm06',
						'when'   => '2027-01-22 18:00:00',
						'home'   => 'Deutschland',
						'away'   => 'Frankreich',
						'double' => 1,
					),
				),
				false
			);
		}
		self::ensure_ko_placeholder_matches();

		if ( ! get_option( self::OPT_RESULTS ) ) {
			update_option( self::OPT_RESULTS, array(), false );
		}

		if ( ! get_option( self::OPT_STOCK ) ) {
			$sizes = array_fill_keys( self::SIZES, 40 );
			update_option(
				self::OPT_STOCK,
				array(
					'track_jersey_by_size' => 0,
					'jersey_left'          => 300,
					'jersey_total'         => 300,
					'jersey'               => $sizes,
					'shirt'                => array_fill_keys( self::SIZES, 70 ),
					'shirt_total'          => 500,
					'shirt_left'           => 500,
				),
				false
			);
		}

		if ( ! get_option( self::OPT_TEAMS ) ) {
			update_option(
				self::OPT_TEAMS,
				array( 'HC Bünde', 'TuS Spenge', 'HTC Handball OWL', 'TV Emsdetten' ),
				false
			);
		}

		self::maybe_migrate_live_data();
	}

	/**
	 * Kleine, nicht-destruktive Korrekturen bestehender Live-Daten.
	 * Benutzer, Teilnehmer, Größenbestände und Spiele bleiben unverändert.
	 */
	private static function maybe_migrate_live_data() {
		$flag = (string) get_option( 'ah_hwm27_migrated', '' );
		if ( self::VERSION === $flag ) {
			return;
		}

		$html = get_option( self::OPT_TERMS, '' );
		if ( is_string( $html ) && '' !== $html ) {
			$fixed = self::normalize_terms_copy( $html );
			if ( $fixed !== $html ) {
				update_option( self::OPT_TERMS, $fixed, false );
			}
		}

		$stock = get_option( self::OPT_STOCK, array() );
		if ( is_array( $stock ) && self::tracks_jersey_by_size( $stock ) ) {
			$synced = self::sync_stock_totals_from_sizes( $stock );
			if ( $synced !== $stock ) {
				update_option( self::OPT_STOCK, $synced, false );
			}
		}

		update_option( 'ah_hwm27_migrated', self::VERSION, false );
	}

	/**
	 * KO-Spiele mit Platzhaltern anlegen, damit Tipper früh tippen können.
	 * Vorhandene IDs werden nicht überschrieben.
	 */
	private static function ensure_ko_placeholder_matches() {
		$matches = get_option( self::OPT_MATCHES, array() );
		if ( ! is_array( $matches ) ) {
			$matches = array();
		}
		$have = array();
		foreach ( $matches as $m ) {
			if ( ! empty( $m['id'] ) ) {
				$have[ (string) $m['id'] ] = true;
			}
		}
		$add = array(
			array(
				'id'     => 'ko_hf1',
				'when'   => '2027-01-29 18:00:00',
				'home'   => 'Sieger VF 1',
				'away'   => 'Sieger VF 2',
				'double' => 1,
			),
			array(
				'id'     => 'ko_hf2',
				'when'   => '2027-01-29 20:30:00',
				'home'   => 'Sieger VF 3',
				'away'   => 'Sieger VF 4',
				'double' => 1,
			),
			array(
				'id'     => 'ko_p3',
				'when'   => '2027-01-31 15:30:00',
				'home'   => 'Verlierer HF 1',
				'away'   => 'Verlierer HF 2',
				'double' => 0,
			),
			array(
				'id'     => 'ko_fin',
				'when'   => '2027-01-31 18:00:00',
				'home'   => 'Sieger HF 1',
				'away'   => 'Sieger HF 2',
				'double' => 1,
			),
		);
		$changed = false;
		foreach ( $add as $row ) {
			if ( isset( $have[ $row['id'] ] ) ) {
				continue;
			}
			$matches[] = $row;
			$changed   = true;
		}
		if ( $changed ) {
			update_option( self::OPT_MATCHES, array_values( $matches ), false );
		}
	}

	public static function add_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );
	}

	public static function menu_item( $items ) {
		if ( ! is_array( $items ) ) {
			$items = array();
		}
		// Immer sichtbar, direkt nach Dashboard / am Anfang.
		$label = __( 'Tippspiel', 'ah-hwm27' );
		$new   = array();
		$added = false;
		foreach ( $items as $key => $text ) {
			$new[ $key ] = $text;
			if ( 'dashboard' === $key ) {
				$new[ self::ENDPOINT ] = $label;
				$added                 = true;
			}
		}
		if ( ! $added ) {
			$new = array( self::ENDPOINT => $label ) + $new;
		}
		return $new;
	}

	public static function assets() {
		if ( ! is_account_page() && ! self::page_has_shortcode() ) {
			return;
		}
		self::enqueue_assets();
	}

	/**
	 * Aktuelle Seite enthält [tippspiel] (Editor-Inhalt oder Elementor-Daten).
	 */
	private static function page_has_shortcode() {
		if ( self::$shortcode_rendered ) {
			return true;
		}
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			$post = get_post();
		}
		return self::post_has_tippspiel_shortcode( $post );
	}

	/**
	 * @param mixed $post Post object.
	 */
	private static function post_has_tippspiel_shortcode( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		$content   = (string) $post->post_content;
		$elementor = (string) get_post_meta( $post->ID, '_elementor_data', true );
		foreach ( array( self::SHORTCODE, 'gewinnspiel' ) as $tag ) {
			if ( has_shortcode( $content, $tag ) ) {
				return true;
			}
			if ( '' !== $elementor && false !== stripos( $elementor, '[' . $tag ) ) {
				return true;
			}
		}
		// Öffentliche Gewinnspiel-Seite: Shortcode kann im Builder liegen, ohne im Roh-Inhalt zu stehen.
		if ( in_array( (string) $post->post_name, array( 'gewinnspiel-2027', 'gewinnspiel', 'tippspiel' ), true ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Persönliche Inhalte: Seiten mit Shortcode nie cachen.
	 */
	public static function shortcode_nocache() {
		if ( ! self::page_has_shortcode() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( ! defined( 'DONOTCACHEOBJECT' ) ) {
			define( 'DONOTCACHEOBJECT', true );
		}
		if ( ! defined( 'DONOTCACHEDB' ) ) {
			define( 'DONOTCACHEDB', true );
		}
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0' );
			header( 'CDN-Cache-Control: no-store' );
			header( 'Cloudflare-CDN-Cache-Control: no-store' );
			header( 'Vary: Cookie', false );
		}
	}

	/**
	 * @param array<string,string> $headers Response headers.
	 * @return array<string,string>
	 */
	public static function shortcode_cache_headers( $headers ) {
		if ( ! self::page_has_shortcode() ) {
			return $headers;
		}
		$headers['Cache-Control']                  = 'private, no-store, no-cache, must-revalidate, max-age=0';
		$headers['CDN-Cache-Control']              = 'no-store';
		$headers['Cloudflare-CDN-Cache-Control']   = 'no-store';
		$headers['Pragma']                         = 'no-cache';
		$headers['Expires']                        = 'Wed, 11 Jan 1984 05:00:00 GMT';
		return $headers;
	}

	/**
	 * Login von der Tippspiel-Seite soll danach wieder auf diese Seite führen.
	 */
	public static function remember_embed_return() {
		if ( ! isset( $_GET['ah_tippspiel_return'] ) || ! is_string( $_GET['ah_tippspiel_return'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$url = self::clean_own_url( wp_unslash( $_GET['ah_tippspiel_return'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! self::redirect_is_tippspiel_page( $url ) ) {
			return;
		}
		setcookie(
			'ah_hwm27_return',
			$url,
			array(
				'expires'  => time() + 15 * MINUTE_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE['ah_hwm27_return'] = $url;
	}

	/**
	 * @param string $url URL.
	 */
	private static function redirect_is_tippspiel_page( $url ) {
		$url = self::clean_own_url( (string) $url );
		if ( '' === $url ) {
			return false;
		}
		$post_id = url_to_postid( $url );
		if ( ! $post_id ) {
			return false;
		}
		$post = get_post( $post_id );
		if ( ! $post ) {
			return false;
		}
		return self::post_has_tippspiel_shortcode( $post );
	}

	/**
	 * @return string
	 */
	private static function take_embed_return() {
		static $taken = null;
		if ( null !== $taken ) {
			return $taken;
		}
		$raw = isset( $_COOKIE['ah_hwm27_return'] ) ? wp_unslash( $_COOKIE['ah_hwm27_return'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$url = is_string( $raw ) ? self::clean_own_url( $raw ) : '';
		if ( '' === $url || ! self::redirect_is_tippspiel_page( $url ) ) {
			$taken = '';
			return '';
		}
		$taken = $url;
		setcookie(
			'ah_hwm27_return',
			'',
			array(
				'expires'  => time() - HOUR_IN_SECONDS,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		return $url;
	}

	private static function enqueue_assets() {
		if ( wp_script_is( 'ah-hwm27', 'enqueued' ) ) {
			return;
		}
		// Nach Theme-account.css laden, sonst gewinnt dessen 2-Spalten-Grid.
		$deps = array();
		if ( wp_style_is( 'fairflock-account', 'registered' ) || wp_style_is( 'fairflock-account', 'enqueued' ) ) {
			$deps[] = 'fairflock-account';
		}
		wp_register_style( 'ah-hwm27', false, $deps, self::VERSION );
		wp_enqueue_style( 'ah-hwm27' );
		wp_add_inline_style( 'ah-hwm27', self::css() );
		wp_register_script( 'ah-hwm27', false, array(), self::VERSION, true );
		wp_enqueue_script( 'ah-hwm27' );
		wp_add_inline_script( 'ah-hwm27', self::js() );
		wp_localize_script(
			'ah-hwm27',
			'ahHwm27',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( self::NONCE ),
				'base'  => function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( self::ENDPOINT ) : '',
			)
		);
	}

	public static function css() {
		return '
.ah-hwm27.ah-hwm27-embed{
	width:100%;
	max-width:none;
	margin:0;
	padding-top:0;
}
body.ah-hwm27-embed-page .ff-header,
body.ah-hwm27-embed-page .ff-page__title,
body.ah-hwm27-embed-page .wp-block-post-title,
body.ah-hwm27-embed-page .ff-legal-page__title,
body.ah-hwm27-embed-page .elementor-page-title,
body.ah-hwm27-embed-page .elementor-widget-theme-page-title,
body.ah-hwm27-embed-page main.ff-page > h1,
body.ah-hwm27-embed-page main.ff-page > h2{
	display:none !important;
}
html body.ah-hwm27-embed-page:not(.home):not(.front-page) .wp-site-blocks main.wp-block-group.ff-page,
html body.ah-hwm27-embed-page .ff-page,
html body.ah-hwm27-embed-page .wp-block-group.ff-page{
	padding-top:96px !important;
	margin-top:0 !important;
}
html body.admin-bar.ah-hwm27-embed-page:not(.home):not(.front-page) .wp-site-blocks main.wp-block-group.ff-page,
html body.admin-bar.ah-hwm27-embed-page .ff-page,
html body.admin-bar.ah-hwm27-embed-page .wp-block-group.ff-page{
	padding-top:128px !important;
}
@media (max-width:782px){
	html body.admin-bar.ah-hwm27-embed-page:not(.home):not(.front-page) .wp-site-blocks main.wp-block-group.ff-page,
	html body.admin-bar.ah-hwm27-embed-page .ff-page,
	html body.admin-bar.ah-hwm27-embed-page .wp-block-group.ff-page{
		padding-top:142px !important;
	}
}
body.ah-hwm27-embed-page .wp-block-post-content,
body.ah-hwm27-embed-page .entry-content,
body.ah-hwm27-embed-page .elementor-section,
body.ah-hwm27-embed-page .elementor-container,
body.ah-hwm27-embed-page .elementor-widget-wrap,
body.ah-hwm27-embed-page .elementor-widget-container,
body.ah-hwm27-embed-page .e-con{
	margin-top:0 !important;
	padding-top:0 !important;
}
body.ah-hwm27-embed-page .ah-hwm27-layout{
	display:block !important;
	width:min(1180px, calc(100% - 32px));
	margin-inline:auto;
}
body.ah-hwm27-embed-page .ah-embed-bar{
	position:fixed;
	top:0;
	left:0;
	right:0;
	z-index:500;
	display:flex;
	align-items:center;
	justify-content:center;
	min-height:64px;
	margin:0;
	padding:8px 16px;
	border:0;
	border-bottom:1px solid var(--ah-line, rgba(255,255,255,.14));
	background:var(--ff-account-panel, var(--ff-trust-surface, #1c1c1c));
	box-sizing:border-box;
}
body.admin-bar.ah-hwm27-embed-page .ah-embed-bar{top:32px}
@media (max-width:782px){
	body.admin-bar.ah-hwm27-embed-page .ah-embed-bar{top:46px}
}
body.ah-hwm27-embed-page .ah-embed-logo{
	display:flex;
	align-items:center;
	line-height:0;
	text-decoration:none;
}
body.ah-hwm27-embed-page .ah-embed-logo img{
	display:block;
	height:45px;
	width:auto;
	max-width:160px;
	object-fit:contain;
}
body.ah-hwm27-embed-page .ah-embed-logo-text{
	color:#fff;
	font-weight:700;
	font-size:1.05rem;
	line-height:1.2;
}
body.ah-hwm27-embed-page .ah-embed-shop{
	display:none;
	align-items:center;
	position:absolute;
	right:16px;
	top:50%;
	transform:translateY(-50%);
	z-index:3;
	min-height:36px;
	padding:0 14px;
	border:1px solid rgba(255,255,255,.35);
	border-radius:8px;
	color:#fff !important;
	font-size:.875rem;
	font-weight:700;
	line-height:1;
	text-decoration:none !important;
	white-space:nowrap;
}
body.ah-hwm27-embed-page .ah-embed-shop:hover,
body.ah-hwm27-embed-page .ah-embed-shop:focus-visible{
	background:rgba(255,255,255,.1);
	color:#fff !important;
	text-decoration:none !important;
}
body.ah-hwm27-embed-page .ah-embed-burger{
	display:none;
	position:absolute;
	right:12px;
	top:50%;
	transform:translateY(-50%);
	width:44px;
	height:44px;
	margin:0;
	padding:0;
	border:0;
	border-radius:0;
	background:transparent;
	color:#fff;
	cursor:pointer;
	place-items:center;
}
body.ah-hwm27-embed-page .ah-burger{
	display:inline-grid;
	gap:5px;
	width:22px;
}
body.ah-hwm27-embed-page .ah-burger i{
	display:block;
	height:2px;
	background:currentColor;
	border-radius:2px;
	transition:transform .2s ease, opacity .2s ease;
}
body.ah-hwm27-embed-page:has(#ah-hwm27-nav.is-open) .ah-burger i:nth-child(1){
	transform:translateY(7px) rotate(45deg);
}
body.ah-hwm27-embed-page:has(#ah-hwm27-nav.is-open) .ah-burger i:nth-child(2){
	opacity:0;
}
body.ah-hwm27-embed-page:has(#ah-hwm27-nav.is-open) .ah-burger i:nth-child(3){
	transform:translateY(-7px) rotate(-45deg);
}
body.ah-hwm27-embed-page .ah-hwm27.ah-js .ah-toc-toggle{display:none !important}
@media (max-width:960px){
	body.ah-hwm27-embed-page .ah-embed-burger{display:grid}
	body.ah-hwm27-embed-page .ah-embed-bar:not(:has(.ah-embed-burger)) .ah-embed-shop{display:inline-flex}
	body.ah-hwm27-embed-page .ah-hwm27.ah-js #ah-hwm27-nav{
		display:none;
		position:fixed;
		top:64px;
		left:0;
		right:0;
		z-index:490;
		max-height:calc(100vh - 64px);
		margin:0;
		padding:14px 20px 18px;
		overflow:auto;
		background:var(--ff-account-panel, var(--ff-trust-surface, #1c1c1c));
		border-bottom:1px solid var(--ah-line, rgba(255,255,255,.14));
		box-sizing:border-box;
	}
	body.admin-bar.ah-hwm27-embed-page .ah-hwm27.ah-js #ah-hwm27-nav{top:96px}
	body.ah-hwm27-embed-page .ah-hwm27.ah-js #ah-hwm27-nav.is-open{display:block}
	body.ah-hwm27-embed-page .ah-hwm27.ah-js #ah-hwm27-nav .ah-toc-body{display:block}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc a,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent{
		transition:color .2s ease;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc a:hover,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc a:focus-visible,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc a.is-active,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc a.is-active:hover,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent:hover,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent:focus-visible{
		background:color-mix(in srgb, #fff 8%, transparent) !important;
		box-shadow:none !important;
		color:#fff !important;
		text-decoration:none !important;
		border-radius:8px;
	}
}
@media (max-width:782px){
	body.admin-bar.ah-hwm27-embed-page .ah-hwm27.ah-js #ah-hwm27-nav{top:110px}
}
body.ah-hwm27-embed-page .ah-toc-parent{
	display:flex;
	align-items:center;
	width:100%;
	margin:0 0 8px;
	padding:0;
	border:0;
	background:transparent;
	color:var(--ah-muted, rgba(255,255,255,.68));
	font:inherit;
	font-size:.75rem;
	font-weight:700;
	letter-spacing:.04em;
	line-height:1.3;
	text-align:left;
	text-transform:uppercase;
	cursor:pointer;
}
@media (min-width:961px){
	body.ah-hwm27-embed-page .ah-embed-bar{overflow:visible}
	body.ah-hwm27-embed-page .ah-embed-logo{
		position:relative;
		z-index:2;
	}
	body.ah-hwm27-embed-page #ah-hwm27-nav{
		position:absolute;
		top:0;
		bottom:0;
		left:0;
		z-index:1;
		display:flex;
		width:calc(50% - 96px);
		margin:0;
		background:transparent !important;
	}
	body.ah-hwm27-embed-page .ah-embed-shop{display:inline-flex}
	body.ah-hwm27-embed-page .ah-toc-shop{display:none !important}
	body.ah-hwm27-embed-page .ah-toc-body{
		display:flex !important;
		align-items:stretch;
		width:100%;
		height:100%;
		padding:0 12px;
	}
	body.ah-hwm27-embed-page .ah-toc-group,
	body.ah-hwm27-embed-page .ah-toc{
		display:contents;
	}
	body.ah-hwm27-embed-page .ah-toc-title{display:none}
	body.ah-hwm27-embed-page .ah-toc > li{
		position:relative;
		display:flex;
		align-items:stretch;
	}
	body.ah-hwm27-embed-page .ah-toc > li:has(.ah-toc-sub)::after{
		content:"";
		position:absolute;
		left:0;
		right:0;
		top:100%;
		height:10px;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent{
		position:relative;
		display:inline-flex !important;
		align-items:stretch;
		align-self:stretch;
		gap:7px;
		width:auto;
		height:100%;
		margin:0;
		padding:0 16px !important;
		border:0 !important;
		border-radius:0;
		background:transparent !important;
		box-shadow:none !important;
		color:rgba(255,255,255,.62) !important;
		font-size:.9375rem;
		font-weight:600;
		letter-spacing:normal;
		line-height:1;
		text-decoration:none !important;
		text-transform:none;
		white-space:nowrap;
		cursor:pointer;
		transition:color .18s ease;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a > .ah-icon{display:none}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a > span,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent > span{
		position:relative;
		display:inline-flex;
		align-items:center;
		height:auto;
		align-self:stretch;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a > span::after,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent > span::after{
		content:"";
		position:absolute;
		left:0;
		right:0;
		bottom:0;
		height:2px;
		border-radius:2px 2px 0 0;
		background:#fff;
		transform:scaleX(0);
		transform-origin:center;
		transition:transform .2s ease;
		pointer-events:none;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a:hover,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a:focus-visible,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a.is-active,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a.is-active:hover,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:hover > a,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:focus-within > a,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent:hover,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent:focus-visible,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:hover > .ah-toc-parent,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:focus-within > .ah-toc-parent{
		background:transparent !important;
		box-shadow:none !important;
		color:#fff !important;
		text-decoration:none !important;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a:focus-visible,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent:focus-visible{
		outline:2px solid rgba(255,255,255,.7);
		outline-offset:-6px;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li > a.is-active > span::after,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:hover > a > span::after,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:focus-within > a > span::after,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent:hover > span::after,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-parent:focus-visible > span::after,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:hover > .ah-toc-parent > span::after,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc > li:focus-within > .ah-toc-parent > span::after{
		transform:scaleX(1);
	}
	body.ah-hwm27-embed-page .ah-toc > li:has(.ah-toc-sub) > a::after,
	body.ah-hwm27-embed-page .ah-toc-parent::after{
		content:"";
		align-self:center;
		flex:none;
		width:6px;
		height:6px;
		margin:0 0 1px 1px;
		border:0;
		border-right:1.5px solid currentColor;
		border-bottom:1.5px solid currentColor;
		transform:translateY(-1px) rotate(45deg);
		opacity:.75;
		transition:transform .2s ease, opacity .2s ease;
	}
	body.ah-hwm27-embed-page .ah-toc > li:hover > a::after,
	body.ah-hwm27-embed-page .ah-toc > li:focus-within > a::after,
	body.ah-hwm27-embed-page .ah-toc > li:hover > .ah-toc-parent::after,
	body.ah-hwm27-embed-page .ah-toc > li:focus-within > .ah-toc-parent::after{
		transform:translateY(2px) rotate(225deg);
		opacity:1;
	}
	body.ah-hwm27-embed-page .ah-toc-sub{
		display:grid;
		gap:2px;
		position:absolute;
		top:calc(100% + 10px);
		left:8px;
		min-width:248px;
		margin:0;
		padding:8px;
		border:1px solid rgba(255,255,255,.12);
		border-radius:12px;
		background:#141414;
		box-shadow:0 18px 44px rgba(0,0,0,.45);
		z-index:6;
		opacity:0;
		visibility:hidden;
		transform:translateY(4px);
		pointer-events:none;
		transition:opacity .16s ease, transform .16s ease, visibility .16s ease;
	}
	body.ah-hwm27-embed-page .ah-toc > li:hover > .ah-toc-sub,
	body.ah-hwm27-embed-page .ah-toc > li:focus-within > .ah-toc-sub{
		opacity:1;
		visibility:visible;
		transform:translateY(0);
		pointer-events:auto;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a{
		display:flex !important;
		align-items:center;
		gap:10px;
		min-height:40px;
		margin:0;
		padding:8px 12px !important;
		border-radius:8px;
		background:transparent !important;
		color:rgba(255,255,255,.78) !important;
		font-size:.9375rem;
		font-weight:500;
		line-height:1.3;
		white-space:nowrap;
		text-decoration:none !important;
		transition:background .15s ease, color .15s ease;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a .ah-icon{
		width:16px;
		height:16px;
		opacity:.7;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a:hover,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a:focus-visible{
		background:rgba(255,255,255,.08) !important;
		box-shadow:none !important;
		color:#fff !important;
		text-decoration:none !important;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a.is-active,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a.is-active:hover{
		background:rgba(255,255,255,.12) !important;
		box-shadow:none !important;
		color:#fff !important;
		font-weight:600;
		text-decoration:none !important;
	}
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a.is-active .ah-icon,
	body.ah-hwm27-embed-page .ah-hwm27 #ah-hwm27-nav .ah-toc-sub a:hover .ah-icon{opacity:1}
}
.ah-hwm27{
	/* Neutrale UI – keine Theme-/Brand-Farben. Nur Statusmeldungen sind farbig. */
	--ah-ink: color-mix(in srgb, #fff 86%, transparent);
	--ah-muted: color-mix(in srgb, #fff 68%, transparent);
	--ah-line: color-mix(in srgb, currentColor 14%, transparent);
	--ah-panel: color-mix(in srgb, currentColor 5%, transparent);
	--ah-field: color-mix(in srgb, currentColor 7%, transparent);
	--ah-field-line: color-mix(in srgb, currentColor 20%, transparent);
	--ah-accent: currentColor;
	--ah-accent-ring: color-mix(in srgb, currentColor 22%, transparent);
	--ah-btn: #2a2e33;
	--ah-btn-text: #fff;
	--ah-ok: #1f8a3c;
	--ah-ok-bg: color-mix(in srgb, #1f8a3c 16%, transparent);
	--ah-ok-line: color-mix(in srgb, #1f8a3c 42%, transparent);
	--ah-info: #1a6bb5;
	--ah-info-bg: color-mix(in srgb, #1a6bb5 16%, transparent);
	--ah-info-line: color-mix(in srgb, #1a6bb5 42%, transparent);
	--ah-warn: #c62828;
	--ah-warn-bg: color-mix(in srgb, #c62828 16%, transparent);
	--ah-warn-line: color-mix(in srgb, #c62828 42%, transparent);
	--ah-radius: 8px;
	--ah-radius-md: 14px;
	color: var(--ah-ink);
	font-family: inherit;
	display:flex;
	flex-direction:column;
	gap:16px;
	width:100%;
	min-width:0;
}
.ah-hwm27 *{box-sizing:border-box}
.ah-hwm27 h1{
	margin:0 0 16px;
	font-family: inherit;
	font-size:clamp(1.85rem, 3.6vw, 2.35rem);
	font-weight:700;
	letter-spacing:-0.02em;
	line-height:1.2;
	text-transform:none;
	color:var(--ah-ink);
}
/* Abstände: Titel → zugehöriger Text 1rem, Bereich → nächster Bereich 2rem. */
.ah-hwm27 h2,.ah-hwm27 h3{
	margin:0 0 1rem;
	font-family: inherit;
	font-weight:700;
	letter-spacing:-.01em;
	line-height:1.25;
	text-transform:none;
	color:var(--ah-ink);
}
.ah-hwm27 h2{font-size:clamp(1.7rem, 2.8vw, 2.05rem)}
.ah-hwm27 h3{font-size:1.4rem}
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 h2:not(.ah-hero-title),
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 h2:not(.ah-hero-title){
	margin:0 0 1rem !important;
	font-size:clamp(1.7rem, 2.8vw, 2.05rem) !important;
	line-height:1.25 !important;
}
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 h3,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 h3{
	margin:0 0 1rem !important;
	font-size:1.4rem !important;
	line-height:1.25 !important;
}
.ah-hwm27 :is(h2,h3) + p{margin-top:0}
.ah-hwm27 .ah-card > h2 + p,
.ah-hwm27 .ah-hero + .ah-card > h2:first-child + p{margin:0 0 2rem}
.ah-hwm27 .ah-card{
	background:transparent;
	border:0;
	border-radius:0;
	padding:0;
	margin:0 0 2rem;
}
.ah-hwm27 .ah-card:last-child{margin-bottom:0}
.ah-hwm27 .ah-muted{color:var(--ah-muted)}
.ah-hwm27 .ah-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.ah-hwm27 .ah-share{position:relative;display:inline-flex;vertical-align:middle}
.ah-hwm27 .ah-share-toggle{
	display:inline-flex !important;
	align-items:center;
	gap:8px;
}
.ah-hwm27 .ah-share-toggle .ah-icon{width:16px;height:16px;flex:none}
.ah-hwm27 .ah-share-menu{
	position:absolute;
	left:0;
	top:calc(100% + 6px);
	z-index:50;
	min-width:min(100%, 240px);
	width:max-content;
	padding:6px;
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius-md);
	background:#25292e;
	box-shadow:0 12px 28px rgba(0,0,0,.45);
	display:grid;
	gap:2px;
}
.ah-hwm27 .ah-share-menu[hidden]{display:none !important}
.ah-hwm27 .ah-share-menu .ah-share-item,
.ah-hwm27 .ah-share-menu a.ah-share-item,
.ah-hwm27 .ah-share-menu button.ah-share-item{
	display:flex !important;
	align-items:center;
	gap:8px;
	width:100%;
	margin:0;
	padding:10px 12px !important;
	border:0 !important;
	border-radius:var(--ah-radius) !important;
	background:#25292e !important;
	background-color:#25292e !important;
	color:var(--ah-ink) !important;
	font:inherit;
	font-weight:600;
	font-size:.9375rem;
	letter-spacing:normal !important;
	text-transform:none !important;
	text-align:left;
	text-decoration:none !important;
	cursor:pointer;
	box-shadow:none !important;
}
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 .ah-share-menu .ah-share-item:hover,
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 .ah-share-menu .ah-share-item:focus-visible,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 .ah-share-menu .ah-share-item:hover,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 .ah-share-menu .ah-share-item:focus-visible,
.ah-hwm27 .ah-share-menu .ah-share-item:hover,
.ah-hwm27 .ah-share-menu .ah-share-item:focus-visible{
	background:#30353b !important;
	background-color:#30353b !important;
	color:var(--ah-ink) !important;
	text-decoration:none !important;
	outline:none;
}
.ah-hwm27 .ah-share-menu .ah-icon{opacity:.7;flex:none}
.ah-hwm27 .ah-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
@media(max-width:640px){.ah-hwm27 .ah-grid{grid-template-columns:1fr}}
/* Formulare: ein Look für Text, Datum, Zahl, Auswahl, Textfeld, Checkbox (Theme-Styles überschreiben). */
.ah-hwm27 label{
	display:block;
	margin:0 0 6px;
	font-size:.875rem;
	font-weight:600;
	color:var(--ah-ink);
	text-transform:none;
	letter-spacing:normal;
}
.ah-hwm27 input[type=text],
.ah-hwm27 input[type=email],
.ah-hwm27 input[type=date],
.ah-hwm27 input[type=number],
.ah-hwm27 select,
.ah-hwm27 textarea{
	-webkit-appearance:none !important;
	appearance:none !important;
	display:block;
	width:100% !important;
	min-height:48px !important;
	margin:0 !important;
	padding:12px 14px !important;
	border:1px solid var(--ah-field-line) !important;
	border-radius:var(--ah-radius) !important;
	background-color:var(--ah-field) !important;
	box-shadow:none !important;
	color:var(--ah-ink) !important;
	font:inherit !important;
	font-size:1rem !important;
	line-height:1.4 !important;
	transition:border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
}
.ah-hwm27 textarea{min-height:96px !important;resize:vertical}
.ah-hwm27 select{
	padding-right:42px !important;
	background-image:url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%239aa3ad%27 stroke-width=%272.2%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27%3E%3Cpath d=%27m6 9 6 6 6-6%27/%3E%3C/svg%3E") !important;
	background-repeat:no-repeat !important;
	background-position:right 14px center !important;
	background-size:18px 18px !important;
	cursor:pointer;
}
.ah-hwm27 select option{color:#1c1c1c;background:#fff}
.ah-hwm27 input[type=date]{color-scheme:light dark}
.ah-hwm27 input:hover:not(:disabled),
.ah-hwm27 select:hover:not(:disabled),
.ah-hwm27 textarea:hover:not(:disabled){border-color:color-mix(in srgb, currentColor 32%, transparent) !important}
.ah-hwm27 input:focus-visible,
.ah-hwm27 select:focus-visible,
.ah-hwm27 textarea:focus-visible,
.ah-hwm27 input[type=text]:focus,
.ah-hwm27 input[type=email]:focus,
.ah-hwm27 input[type=date]:focus,
.ah-hwm27 input[type=number]:focus,
.ah-hwm27 select:focus,
.ah-hwm27 textarea:focus{
	outline:none !important;
	border-color:var(--ah-accent) !important;
	box-shadow:0 0 0 3px var(--ah-accent-ring) !important;
}
.ah-hwm27 input:disabled,
.ah-hwm27 select:disabled,
.ah-hwm27 textarea:disabled{
	opacity:.55;
	cursor:not-allowed;
	background-color:color-mix(in srgb, currentColor 4%, transparent) !important;
}
.ah-hwm27 input[type=number]{-moz-appearance:textfield !important}
.ah-hwm27 input[type=number]::-webkit-outer-spin-button,
.ah-hwm27 input[type=number]::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.ah-hwm27 input[type=checkbox],
.ah-hwm27 input[type=radio]{
	-webkit-appearance:none !important;
	appearance:none !important;
	flex:0 0 auto;
	width:20px !important;
	height:20px !important;
	min-height:0 !important;
	margin:0 !important;
	padding:0 !important;
	border:1.5px solid color-mix(in srgb, currentColor 40%, transparent) !important;
	border-radius:6px !important;
	background:transparent no-repeat center / 14px 14px !important;
	box-shadow:none !important;
	color:inherit !important;
	cursor:pointer;
	transition:background-color .15s ease, border-color .15s ease;
}
.ah-hwm27 input[type=radio]{border-radius:50% !important}
.ah-hwm27 input[type=checkbox]:checked,
.ah-hwm27 input[type=radio]:checked{
	border-color:var(--ah-ink) !important;
	background-color:var(--ah-ink) !important;
	background-image:url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27 fill=%27none%27 stroke=%27%231c1c1c%27 stroke-width=%273.2%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27%3E%3Cpath d=%27M20 6 9 17l-5-5%27/%3E%3C/svg%3E") !important;
}
.ah-hwm27 input[type=checkbox]:focus-visible,
.ah-hwm27 input[type=radio]:focus-visible{
	outline:none !important;
	box-shadow:0 0 0 3px var(--ah-accent-ring) !important;
}
.ah-hwm27 .ah-field{margin:0 0 16px}
.ah-hwm27 .ah-field-error{
	margin:.4rem 0 0;
	color:#f0a8a8;
	font-size:.875rem;
	line-height:1.35;
}
.ah-hwm27 .ah-field.is-invalid input,
.ah-hwm27 .ah-field.is-invalid select,
.ah-hwm27 .ah-check.is-invalid input{
	border-color:#c45c5c !important;
}
.ah-hwm27 .ah-btn[disabled],
.ah-hwm27 button.ah-btn:disabled{
	opacity:.45 !important;
	pointer-events:none;
	cursor:not-allowed;
}
/* Primary: Theme setzt sonst a:not(.button){background:transparent!important} */
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn:not(.secondary),
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn:not(.secondary),
.ah-hwm27 a.ah-btn:not(.secondary),
.ah-hwm27 .ah-btn:not(.secondary),
.ah-hwm27 button.ah-btn:not(.secondary){
	display:inline-flex !important;
	align-items:center;
	justify-content:center;
	gap:8px;
	min-height:48px;
	padding:10px 20px !important;
	border:1px solid transparent !important;
	border-radius:var(--ah-radius) !important;
	background:var(--ah-btn) !important;
	color:var(--ah-btn-text) !important;
	font-family:inherit !important;
	font-size:1rem !important;
	font-weight:700 !important;
	letter-spacing:normal !important;
	text-transform:none !important;
	text-decoration:none !important;
	box-shadow:none !important;
	cursor:pointer;
	line-height:1.2;
}
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn:not(.secondary):hover,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn:not(.secondary):hover,
.ah-hwm27 a.ah-btn:not(.secondary):hover,
.ah-hwm27 .ah-btn:not(.secondary):hover{
	filter:brightness(1.08);
	color:var(--ah-btn-text) !important;
	background:var(--ah-btn) !important;
}
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn.secondary,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn.secondary,
.ah-hwm27 a.ah-btn.secondary,
.ah-hwm27 .ah-btn.secondary{
	display:inline-flex !important;
	align-items:center;
	justify-content:center;
	gap:8px;
	min-height:48px;
	padding:10px 20px !important;
	border:1px solid var(--ah-line) !important;
	border-radius:var(--ah-radius) !important;
	background:transparent !important;
	color:var(--ah-ink) !important;
	font-family:inherit !important;
	font-size:1rem !important;
	font-weight:700 !important;
	letter-spacing:normal !important;
	text-transform:none !important;
	text-decoration:none !important;
	box-shadow:none !important;
	cursor:pointer;
	line-height:1.2;
}
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn.secondary:hover,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 a.ah-btn.secondary:hover,
.ah-hwm27 a.ah-btn.secondary:hover,
.ah-hwm27 .ah-btn.secondary:hover{
	filter:none;
	color:var(--ah-ink) !important;
	background:color-mix(in srgb, currentColor 6%, transparent) !important;
}
.ah-hwm27 .ah-rewards{
	display:grid;
	grid-template-columns:1fr 1fr;
	gap:12px;
	margin:0 0 24px;
}
@media(max-width:640px){.ah-hwm27 .ah-rewards{grid-template-columns:1fr}}
.ah-hwm27 .ah-reward{
	display:flex;
	flex-direction:column;
	gap:10px;
	background:var(--ah-panel);
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius-md);
	padding:16px;
}
.ah-hwm27 .ah-reward h2{
	margin:0;
	font-size:1.0625rem;
}
.ah-hwm27 .ah-reward p{
	margin:0;
	color:var(--ah-muted);
	font-size:.9375rem;
	line-height:1.4;
	flex:1;
}
.ah-hwm27 .ah-reward .ah-btn{align-self:flex-start;margin-top:4px}
/* Tippspiel VOLLBREIT oben, Account-Nav darunter – Theme-Grid 240px|1fr hart überschreiben. */
html body.woocommerce-account.ah-hwm27-endpoint,
html body.ff-account-page.ah-hwm27-endpoint,
html body.woocommerce-account:has(.ah-hwm27),
html body.ff-account-page:has(.ah-hwm27){
	--ff-account-max: 1180px;
}
html body.woocommerce-account.ah-hwm27-endpoint .woocommerce:has(.woocommerce-MyAccount-navigation),
html body.ff-account-page.ah-hwm27-endpoint .woocommerce:has(.woocommerce-MyAccount-navigation),
html body.woocommerce-account .woocommerce:has(.woocommerce-MyAccount-navigation):has(.ah-hwm27),
html body.ff-account-page .woocommerce:has(.woocommerce-MyAccount-navigation):has(.ah-hwm27){
	display:grid !important;
	grid-template-columns:minmax(0, 1fr) !important;
	grid-template-rows:auto auto !important;
	gap:var(--ff-account-gap, 24px) !important;
	align-items:stretch !important;
}
html body.woocommerce-account.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-content,
html body.ff-account-page.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-content,
html body.woocommerce-account .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-content,
html body.ff-account-page .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-content{
	grid-column:1 / -1 !important;
	grid-row:1 !important;
	order:0 !important;
	float:none !important;
	width:100% !important;
	max-width:none !important;
	min-width:0 !important;
	background:transparent !important;
	border:0 !important;
	box-shadow:none !important;
	padding:0 !important;
	gap:0 !important;
}
html body.woocommerce-account.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-navigation,
html body.ff-account-page.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-navigation,
html body.woocommerce-account .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-navigation,
html body.ff-account-page .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-navigation{
	grid-column:1 / -1 !important;
	grid-row:2 !important;
	order:0 !important;
	float:none !important;
	width:100% !important;
	max-width:none !important;
	min-width:0 !important;
	position:static !important;
}
html body.woocommerce-account.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-navigation ul,
html body.ff-account-page.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-navigation ul,
html body.woocommerce-account .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-navigation ul,
html body.ff-account-page .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-navigation ul{
	display:flex !important;
	flex-wrap:wrap;
	gap:6px;
}
html body.woocommerce-account.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-navigation a,
html body.ff-account-page.ah-hwm27-endpoint .woocommerce > .woocommerce-MyAccount-navigation a,
html body.woocommerce-account .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-navigation a,
html body.ff-account-page .woocommerce:has(.ah-hwm27) > .woocommerce-MyAccount-navigation a{
	width:auto !important;
	white-space:nowrap;
}
html body.woocommerce-account.ah-hwm27-endpoint .woocommerce > .woocommerce-notices-wrapper,
html body.ff-account-page.ah-hwm27-endpoint .woocommerce > .woocommerce-notices-wrapper,
html body.woocommerce-account .woocommerce:has(.ah-hwm27) > .woocommerce-notices-wrapper,
html body.ff-account-page .woocommerce:has(.ah-hwm27) > .woocommerce-notices-wrapper{
	grid-column:1 / -1 !important;
}
.ah-hwm27-layout{
	display:grid !important;
	grid-template-columns:minmax(200px, 28%) minmax(0, 72%) !important;
	gap:22px 28px;
	align-items:start;
	width:100%;
	min-width:0;
}
.ah-hwm27 #ah-hwm27-nav{
	margin:0;
	min-width:0;
	box-shadow:none !important;
}
.ah-hwm27 .ah-toc-sub .ah-icon{width:15px;height:15px}
.ah-hwm27 #ah-hwm27-nav{
	padding:0;
	border:0 !important;
	background:transparent !important;
}
.ah-hwm27 .ah-toc-group{margin:0 0 22px}
.ah-hwm27 .ah-toc-group:last-child{margin-bottom:0}
.ah-hwm27 .ah-toc-title{
	margin:0 0 8px;
	font-size:.75rem;
	font-weight:700;
	letter-spacing:.04em;
	text-transform:uppercase;
	color:var(--ah-muted);
}
.ah-hwm27 .ah-toc{
	list-style:none;
	margin:0;
	padding:0;
	display:grid;
	gap:2px;
}
.ah-hwm27 .ah-toc > li{margin:0;padding:0}
.ah-hwm27 .ah-toc a{
	display:flex !important;
	align-items:center;
	gap:9px;
	padding:8px 10px !important;
	border-radius:var(--ah-radius);
	color:var(--ah-ink) !important;
	text-decoration:none !important;
	font-weight:600;
	font-size:.9375rem;
	line-height:1.3;
	background:transparent !important;
	border:0 !important;
	box-shadow:none !important;
}
.ah-hwm27 .ah-toc a .ah-icon{flex:0 0 auto;opacity:.55}
.ah-hwm27 .ah-toc a:hover,
.ah-hwm27 .ah-toc a:focus-visible{
	background:color-mix(in srgb, #fff 8%, transparent) !important;
	color:#fff !important;
	text-decoration:underline !important;
	text-underline-offset:3px;
	outline:none;
}
.ah-hwm27 .ah-toc > li > a.is-active{background:transparent !important;color:#fff !important}
.ah-hwm27 .ah-toc > li > a.is-active:hover{background:color-mix(in srgb, currentColor 7%, transparent) !important}
.ah-hwm27 .ah-toc-group:last-child .ah-toc > li > a.is-active,
.ah-hwm27 .ah-toc-sub a.is-active{
	background:color-mix(in srgb, currentColor 10%, transparent) !important;
	color:#fff !important;
	font-weight:600;
}
.ah-hwm27 .ah-toc a.is-active .ah-icon{opacity:1}
.ah-hwm27 .ah-toc-sub{
	list-style:none;
	margin:2px 0 8px;
	padding:0 0 0 12px;
	display:grid;
	gap:1px;
	border-left:1px solid var(--ah-line);
}
.ah-hwm27 .ah-toc-sub a{
	font-size:.875rem;
	font-weight:500;
	padding:6px 10px !important;
	color:var(--ah-muted) !important;
}
.ah-hwm27 .ah-toc-sub a:hover,
.ah-hwm27 .ah-toc-sub a:focus-visible{
	color:#fff !important;
	text-decoration:underline !important;
	text-underline-offset:3px;
}
.ah-hwm27 .ah-shell,
.ah-hwm27 .ah-shell.is-bare{
	min-width:0;
	background:transparent;
	border:0;
	border-radius:0;
	padding:0;
	box-shadow:none;
}
.ah-hwm27 #ah-hwm27-panel{min-height:120px;transition:opacity .15s ease;scroll-margin-top:96px}
.ah-hwm27 #ah-hwm27-panel.is-loading,
.ah-hwm27 #ah-hwm27-nav.is-loading{opacity:.5;pointer-events:none}
.ah-hwm27 .ah-section{margin:0 0 28px}
.ah-hwm27 .ah-section>h2{margin:0 0 1rem}
.ah-hwm27 .ah-start-paths>h2,
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 .ah-start-paths>h2,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 .ah-start-paths>h2{
	margin:0 0 2rem !important;
}
.ah-hwm27 .ah-section>p.ah-lead{
	margin:0 0 14px;
	color:var(--ah-muted);
	font-size:.975rem;
	line-height:1.45;
	max-width:42rem;
}
.ah-hwm27 .ah-path-grid{
	display:grid;
	grid-template-columns:1fr 1fr;
	gap:14px;
}
@media(max-width:640px){.ah-hwm27 .ah-path-grid{grid-template-columns:1fr}}
.ah-hwm27 .ah-toc-toggle{display:none}
@media(max-width:960px){
	.ah-hwm27,
	.ah-hwm27-layout{overflow:visible}
	.ah-hwm27-layout{display:block !important}
	.ah-hwm27.ah-js #ah-hwm27-nav{
		position:sticky;
		top:var(--ff-menu-top, calc(var(--ff-header-top, 0px) + var(--ff-header-height, 56px)));
		z-index:40;
		margin:0 0 16px;
	}
	.ah-hwm27.ah-js .ah-toc-toggle{
		display:flex !important;
		align-items:center;
		justify-content:space-between;
		gap:12px;
		position:relative;
		top:auto;
		z-index:1;
		width:100vw;
		max-width:100vw;
		min-height:52px;
		margin:0 0 0 calc(50% - 50vw);
		padding:12px 16px !important;
		border:0 !important;
		border-bottom:1px solid var(--ah-line) !important;
		border-radius:0 !important;
		background:var(--ff-account-panel, var(--ff-trust-surface, #1c1c1c)) !important;
		color:var(--ah-ink) !important;
		font:inherit;
		font-weight:700;
		font-size:1rem;
		text-align:left;
		text-transform:none;
		letter-spacing:normal;
		box-shadow:none !important;
		cursor:pointer;
		box-sizing:border-box;
	}
	.ah-hwm27.ah-js .ah-toc-toggle:focus-visible{outline:2px solid var(--ah-accent-ring, currentColor);outline-offset:2px}
	.ah-hwm27 .ah-toc-toggle-text{display:flex;flex-direction:column;min-width:0}
	.ah-hwm27 .ah-toc-toggle-area{
		font-size:.6875rem;
		font-weight:700;
		letter-spacing:.04em;
		text-transform:uppercase;
		color:var(--ah-muted);
	}
	.ah-hwm27 .ah-toc-toggle-current{font-size:1rem;font-weight:700;line-height:1.3}
	.ah-hwm27 .ah-toc-chevron{flex:none;transition:transform .2s ease}
	.ah-hwm27 #ah-hwm27-nav.is-open .ah-toc-chevron{transform:rotate(180deg)}
	.ah-hwm27.ah-js .ah-toc-body{display:none}
	.ah-hwm27.ah-js #ah-hwm27-nav.is-open .ah-toc-body{
		display:block;
		width:100vw;
		max-width:100vw;
		margin:0 0 0 calc(50% - 50vw);
		padding:14px 16px 16px;
		border:0;
		border-bottom:1px solid var(--ah-line);
		border-radius:0;
		background:var(--ff-account-panel, var(--ff-trust-surface, #1c1c1c));
		box-sizing:border-box;
	}
}
@media(max-width:960px) and (prefers-reduced-motion:reduce){
	.ah-hwm27 .ah-toc-chevron{transition:none}
}
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 .ah-path-card,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 .ah-path-card,
.ah-hwm27 .ah-path-card{
	position:relative;
	display:flex !important;
	flex-direction:column;
	min-height:100%;
	padding:0 !important;
	border:1px solid var(--ah-line) !important;
	border-radius:var(--ah-radius-md) !important;
	background:var(--ah-panel) !important;
	box-shadow:none !important;
	overflow:hidden;
}
.ah-hwm27 .ah-path-card.is-done{
	border-color:var(--ah-ok-line) !important;
	background:var(--ah-ok-bg) !important;
}
.ah-hwm27 .ah-path-media{
	display:block;
	aspect-ratio:16 / 9;
	background:var(--ah-field);
	overflow:hidden;
}
.ah-hwm27 .ah-path-media img{
	display:block;
	width:100% !important;
	height:100% !important;
	max-width:none !important;
	object-fit:cover;
	margin:0 !important;
	border-radius:0 !important;
	transform:scale(1);
	transition:transform .55s ease;
}
.ah-hwm27 .ah-path-card:hover .ah-path-media img,
.ah-hwm27 .ah-path-card:focus-within .ah-path-media img{
	transform:scale(1.08);
}
@media (prefers-reduced-motion:reduce){
	.ah-hwm27 .ah-path-media img{transition:none}
	.ah-hwm27 .ah-path-card:hover .ah-path-media img,
	.ah-hwm27 .ah-path-card:focus-within .ah-path-media img{transform:none}
}
.ah-hwm27 .ah-path-body{
	position:relative;
	display:flex;
	flex-direction:column;
	gap:10px;
	flex:1;
	padding:16px 18px 18px;
}
.ah-hwm27 .ah-path-card h3,
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 .ah-path-card h3,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 .ah-path-card h3{
	margin:0 !important;
	padding-right:28px;
	font-size:1.4rem !important;
	font-weight:700 !important;
	line-height:1.25 !important;
	color:var(--ah-ink) !important;
}
.ah-hwm27 .ah-path-card p{
	margin:0 !important;
	color:var(--ah-muted) !important;
	font-size:.9rem !important;
	line-height:1.45 !important;
}
.ah-hwm27 .ah-path-card{cursor:pointer}
.ah-hwm27 .ah-path-card .ah-btn{align-self:flex-start;margin-top:auto}
.ah-hwm27 .ah-path-media img{pointer-events:none}
.ah-hwm27 .ah-path-card .ah-btn::after{
	content:"";
	position:absolute;
	z-index:2;
	left:0;
	width:100%;
	bottom:0;
	top:-100vmax;
}
.ah-hwm27 .ah-path-check{
	position:absolute;
	top:14px;
	right:14px;
	z-index:1;
	display:grid;
	place-items:center;
	width:26px;
	height:26px;
	border-radius:999px;
	background:var(--ah-ok);
	color:#fff;
	font-size:.875rem;
	font-weight:700;
	line-height:1;
}
.ah-hwm27 .ah-tabs.ah-subtabs{
	padding-bottom:12px;
	margin-bottom:14px;
	border-bottom-style:dashed;
}
.ah-hwm27 .ah-tabs.ah-subtabs a,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs.ah-subtabs a{
	min-height:32px;
	padding:5px 10px !important;
	font-size:.8125rem !important;
}
.ah-hwm27 .ah-missing-list{
	margin:0;
	padding:0;
	list-style:none;
}
.ah-hwm27 .ah-missing-list li{
	display:flex;
	justify-content:space-between;
	gap:12px;
	padding:6px 0;
	border-bottom:1px solid var(--ah-line);
	font-size:.9375rem;
}
.ah-hwm27 .ah-missing-list li:last-child{border-bottom:0}
.ah-hwm27 .ah-missing-list .ah-miss-label{color:var(--ah-muted)}
.ah-hwm27 .ah-missing-list .ah-miss-value{font-weight:600;text-align:right}
.ah-hwm27 .ah-missing-list .is-empty{color:var(--ah-warn);font-weight:700}
.ah-hwm27 .ah-bonus{
	margin:0 0 1.5rem;
	padding:0;
	border:0;
	border-radius:0;
	background:transparent;
}
.ah-hwm27 .ah-bonus > .ah-muted{margin:0 0 1.25rem}
.ah-hwm27 .ah-bonus .ah-field{margin:0 0 1.5rem}
.ah-hwm27 .ah-bonus .ah-field:last-child{margin-bottom:0}
.ah-hwm27 .ah-bonus .ah-field > label{
	display:block;
	margin:0 0 .65rem;
	font-weight:700;
	line-height:1.3;
}
.ah-hwm27 .ah-semi-list{
	display:grid;
	grid-template-columns:1fr 1fr;
	gap:6px;
	padding:0;
	min-width:0;
}
.ah-hwm27 .ah-semi-list label{
	display:flex;
	align-items:center;
	gap:8px;
	min-height:0;
	min-width:0;
	margin:0;
	padding:7px 10px;
	border:1px solid var(--ah-field-line);
	border-radius:var(--ah-radius);
	background:var(--ah-field);
	font-size:.875rem;
	font-weight:500;
	line-height:1;
	color:var(--ah-ink);
	cursor:pointer;
	transition:border-color .15s ease, background-color .15s ease;
}
.ah-hwm27 .ah-semi-list input[type=checkbox]{
	width:16px !important;
	height:16px !important;
	margin:0 !important;
	align-self:center;
	flex:0 0 16px;
	translate:0 0;
}
.ah-hwm27 .ah-semi-list .ah-semi-name{
	display:block;
	margin:0;
	padding:0;
	line-height:1.2;
	overflow-wrap:anywhere;
}
.ah-hwm27 .ah-semi-list label:hover{border-color:color-mix(in srgb, currentColor 32%, transparent)}
.ah-hwm27 .ah-semi-list label:has(input:checked){
	border-color:#fff;
	background:transparent;
	color:#fff;
	font-weight:700;
}
.ah-hwm27 .ah-semi-list label:has(input:checked) .ah-semi-name{color:#fff}
.ah-hwm27 .ah-semi-list label:has(input:disabled),
.ah-hwm27 .ah-semi-list label:has(input.is-capped){cursor:not-allowed;opacity:.6}
.ah-hwm27 .ah-semi-list input.is-capped{pointer-events:none}
@media(max-width:400px){.ah-hwm27 .ah-semi-list{grid-template-columns:1fr}}
.ah-hwm27 .ah-timeline{
	list-style:none;
	margin:0;
	padding:0;
	border:0;
}
.ah-hwm27 .ah-timeline-step{
	position:relative;
	margin:0 0 14px;
	padding:0 0 0 40px;
}
.ah-hwm27 .ah-timeline-step:last-child{margin-bottom:0}
.ah-hwm27 .ah-timeline-step:not(:last-child)::before{
	content:"";
	position:absolute;
	left:13px;
	top:40px;
	bottom:-14px;
	width:2px;
	background:var(--ah-line);
}
.ah-hwm27 .ah-timeline-marker{
	position:absolute;
	left:0;
	top:12px;
	width:28px;
	height:28px;
	border-radius:50%;
	background:var(--ah-panel);
	border:2px solid var(--ah-line);
	display:grid;
	place-items:center;
	font-size:.75rem;
	font-weight:700;
	color:var(--ah-muted);
	box-sizing:border-box;
	z-index:1;
}
.ah-hwm27 .ah-timeline-step.is-done .ah-timeline-marker{
	background:var(--ah-ok);
	border-color:var(--ah-ok);
	color:#fff;
}
.ah-hwm27 .ah-timeline-card{
	background:var(--ah-panel);
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius-md);
	padding:14px 16px;
}
.ah-hwm27 .ah-timeline-step.is-done .ah-timeline-card{
	border-color:var(--ah-ok-line);
	background:var(--ah-ok-bg);
}
.ah-hwm27 .ah-timeline-step.is-locked .ah-timeline-card{
	opacity:.72;
}
.ah-hwm27 .ah-timeline-step.is-collapsed .ah-timeline-body{
	display:none;
}
.ah-hwm27 .ah-timeline-step.is-collapsed .ah-timeline-card{
	padding:10px 14px;
}
.ah-hwm27 .ah-timeline-step.is-collapsed .ah-timeline-head{
	margin:0;
}
.ah-hwm27 .ah-timeline-head{
	display:flex;
	flex-wrap:wrap;
	align-items:center;
	justify-content:space-between;
	gap:8px;
	margin:0 0 4px;
}
.ah-hwm27 .ah-timeline-step.is-done.is-collapsed .ah-timeline-head{
	cursor:pointer;
}
.ah-hwm27 .ah-timeline-head strong{font-size:1rem}
.ah-hwm27 .ah-timeline-state{
	font-size:.75rem;
	font-weight:700;
	letter-spacing:.03em;
	text-transform:uppercase;
	color:var(--ah-info);
}
.ah-hwm27 .ah-timeline-step.is-done .ah-timeline-state{color:var(--ah-ok)}
.ah-hwm27 .ah-timeline-step.is-locked .ah-timeline-state{color:var(--ah-muted)}
.ah-hwm27 .ah-timeline-card p{margin:0;color:var(--ah-muted);font-size:.875rem}
.ah-hwm27 .ah-timeline-card .ah-row{margin-top:10px}
.ah-hwm27 .ah-banner{
	display:flex;
	align-items:flex-start;
	gap:10px;
	padding:12px 14px;
	border-radius:var(--ah-radius);
	margin:0 0 12px;
	border:1px solid var(--ah-line);
	background:var(--ah-field);
	color:var(--ah-ink);
	font-size:.9375rem;
	line-height:1.45;
}
.ah-hwm27 .ah-banner-body{
	flex:1 1 auto;
	min-width:0;
	color:var(--ah-ink);
	font-weight:500;
}
.ah-hwm27 .ah-banner-body > :first-child{margin-top:0}
.ah-hwm27 .ah-banner-body > :last-child{margin-bottom:0}
.ah-hwm27 .ah-banner.ok::before,
.ah-hwm27 .ah-banner.info::before,
.ah-hwm27 .ah-banner.warn::before,
.ah-hwm27 .ah-banner.error::before{
	content:"";
	flex:0 0 auto;
	width:1.35rem;
	height:1.35rem;
	margin-top:.12em;
	border-radius:999px;
	display:inline-grid;
	place-items:center;
	font-size:.72rem;
	font-weight:800;
	line-height:1;
	color:#fff;
}
.ah-hwm27 .ah-banner.ok{
	border-color:var(--ah-ok-line);
	background:var(--ah-ok-bg);
}
.ah-hwm27 .ah-banner.ok::before{
	content:"✓";
	background:var(--ah-ok);
}
.ah-hwm27 .ah-banner.info{
	border-color:var(--ah-info-line);
	background:var(--ah-info-bg);
}
.ah-hwm27 .ah-banner.info::before{
	content:"i";
	background:var(--ah-info);
	font-family:Georgia, "Times New Roman", serif;
	font-style:italic;
	font-size:.85rem;
}
.ah-hwm27 .ah-banner.warn,
.ah-hwm27 .ah-banner.error{
	border-color:var(--ah-warn-line);
	background:var(--ah-warn-bg);
}
.ah-hwm27 .ah-banner.warn::before,
.ah-hwm27 .ah-banner.error::before{
	content:"!";
	background:var(--ah-warn);
}
.ah-hwm27 .ah-meta-box{
	padding:12px 14px;
	border-radius:var(--ah-radius);
	margin:0 0 12px;
	border:1px solid var(--ah-line);
	background:var(--ah-field);
	color:var(--ah-ink);
}
.ah-hwm27 .ah-meta-box .ah-facts{margin:0}
.ah-hwm27 .ah-meta-box > p{margin:10px 0 0}

/* Tippspiel-Untertabs = gleiche Sprache wie Konto-Navigation */
.ah-hwm27 .ah-tabs{
	display:block;
	margin:0 0 16px;
	padding:0 0 16px;
	border-bottom:1px solid var(--ah-line);
}
.ah-hwm27 .ah-tabs ul{
	list-style:none !important;
	margin:0 !important;
	padding:0 !important;
	display:flex;
	flex-wrap:wrap;
	gap:6px;
}
.ah-hwm27 .ah-tabs li{
	list-style:none !important;
	margin:0 !important;
	padding:0 !important;
}
.ah-hwm27 .ah-tabs a,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs a{
	display:flex !important;
	align-items:center;
	min-height:36px;
	padding:6px 12px !important;
	border:0 !important;
	border-radius:var(--ah-radius) !important;
	background:color-mix(in srgb, currentColor 5%, transparent) !important;
	box-shadow:none !important;
	color:var(--ah-ink) !important;
	font-family:inherit !important;
	font-size:.875rem !important;
	font-weight:600 !important;
	letter-spacing:normal !important;
	line-height:1.3 !important;
	text-transform:none !important;
	text-decoration:none !important;
	white-space:nowrap;
}
.ah-hwm27 .ah-tabs a:hover,
.ah-hwm27 .ah-tabs a:focus-visible,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs a:hover,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs a:focus-visible{
	background:color-mix(in srgb, currentColor 10%, transparent) !important;
	color:var(--ah-ink) !important;
	outline:none;
}
.ah-hwm27 .ah-tabs li.is-active a,
.ah-hwm27 .ah-tabs a.active,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs li.is-active a,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs a.active{
	background:var(--ah-btn) !important;
	color:var(--ah-btn-text) !important;
}
.ah-hwm27 table{width:100%;border-collapse:collapse;font-size:.9375rem}
.ah-hwm27 th,.ah-hwm27 td{
	text-align:left;
	padding:12px 8px;
	border-bottom:1px solid var(--ah-line);
	vertical-align:middle;
}
.ah-hwm27 th{
	font-size:.75rem;
	font-weight:700;
	letter-spacing:.04em;
	text-transform:uppercase;
	color:var(--ah-muted);
}
.ah-hwm27 .ah-score{display:inline-flex;gap:8px;align-items:center}
.ah-hwm27 .ah-score input[type=number]{
	width:60px !important;
	min-height:52px !important;
	height:52px !important;
	padding:8px 4px !important;
	text-align:center;
	font-size:1.25rem !important;
	font-weight:700 !important;
	font-variant-numeric:tabular-nums;
}
.ah-hwm27 .ah-score .ah-score-sep{padding:0;margin:0;font-size:1.25rem;font-weight:700;line-height:1;color:var(--ah-muted)}
.ah-hwm27 .ah-pill{
	display:inline-flex;
	align-items:center;
	gap:3px;
	font-size:.75rem;
	font-weight:700;
	line-height:1;
	padding:4px 8px;
	border-radius:999px;
	border:1px solid var(--ah-line);
	color:var(--ah-muted);
	background:var(--ah-field);
}
.ah-hwm27 .ah-pill.double{
	border-color:color-mix(in srgb, currentColor 28%, transparent);
	color:var(--ah-ink);
	background:color-mix(in srgb, currentColor 8%, transparent);
}
.ah-hwm27 .ah-pill-icon{flex:none}
.ah-hwm27 .screen-reader-text{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.ah-hwm27 .ah-pill.open{
	border-color:color-mix(in srgb, currentColor 28%, transparent);
	color:var(--ah-ink);
	background:color-mix(in srgb, currentColor 8%, transparent);
}
.ah-hwm27 .ah-countdown{
	display:block;
	font-size:1.0625rem;
	font-weight:700;
	font-variant-numeric:tabular-nums;
	line-height:1.2;
	color:var(--ah-ink);
	white-space:nowrap;
}
.ah-hwm27 .ah-tip-table tbody tr{height:96px}
.ah-hwm27 .ah-tip-table tbody td{
	height:96px;
	box-sizing:border-box;
	vertical-align:middle;
}
.ah-hwm27 .ah-tip-match{
	display:flex;
	flex-direction:column;
	justify-content:center;
	gap:6px;
	min-height:52px;
}
.ah-hwm27 .ah-tip-name{
	display:flex;
	flex-wrap:wrap;
	align-items:center;
	gap:8px;
}
.ah-hwm27 .ah-tip-name > strong{line-height:1.25}
.ah-hwm27 .ah-tip-name .ah-pill{flex:none}
.ah-hwm27 .ah-deadline-until{display:none}
.ah-hwm27 .ah-match-meta{
	display:flex;
	flex-wrap:wrap;
	align-items:center;
	gap:6px 8px;
	min-height:22px;
}
.ah-hwm27 .ah-match-meta .ah-muted{margin:0;line-height:1.2}
.ah-hwm27 .ah-deadline-cell{
	line-height:1.25;
}
.ah-hwm27 .ah-deadline-date{display:block;margin-top:2px;font-size:.875rem;line-height:1.2;color:var(--ah-muted)}
.ah-hwm27 .ah-deadline-state{display:block;font-size:.875rem;font-weight:700;line-height:1.2;color:var(--ah-muted)}
@media(max-width:640px){
	.ah-hwm27 .ah-tip-table thead{display:none}
	.ah-hwm27 details.ah-day .ah-tip-table{border-spacing:0}
	.ah-hwm27 .ah-tip-table tbody tr{
		display:grid;
		grid-template-columns:1fr;
		align-items:center;
		gap:10px;
		height:auto;
		min-height:0;
		margin:0 0 10px;
		padding:14px 16px;
		border:1px solid var(--ah-line);
		border-radius:12px;
		background:var(--ah-field);
	}
	.ah-hwm27 .ah-tip-table tbody td,
	.ah-hwm27 .ah-tip-table tbody td:first-child,
	.ah-hwm27 .ah-tip-table tbody td:last-child{
		height:auto;
		padding:0;
		border:0;
		border-radius:0;
		background:transparent;
	}
	.ah-hwm27 .ah-tip-table td:first-child{order:1}
	.ah-hwm27 .ah-tip-table td[data-label="Dein Tipp"]{order:2}
	.ah-hwm27 .ah-tip-table .ah-deadline-cell{order:3}
	.ah-hwm27 .ah-tip-table .ah-countdown{display:none}
	.ah-hwm27 .ah-tip-table .ah-deadline-cell::before{content:none}
	.ah-hwm27 .ah-tip-table .ah-deadline-until{display:inline}
	.ah-hwm27 .ah-tip-table .ah-deadline-date{
		margin:0;
		font-size:.6875rem;
		font-weight:400;
		letter-spacing:.06em;
		line-height:1.3;
		text-transform:uppercase;
		color:var(--ah-muted);
	}
}
.ah-hwm27 .ah-suggest{position:relative}
.ah-hwm27 .ah-suggest-list{
	position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:40;
	background:#25292e;
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius);
	max-height:220px;overflow:auto;
	box-shadow:0 12px 28px rgba(0,0,0,.45);
}
.ah-hwm27 .ah-suggest-list button{
	display:flex;width:100%;justify-content:space-between;gap:10px;
	border:0;border-bottom:1px solid var(--ah-line);
	background:#25292e;color:var(--ah-ink);
	text-align:left;padding:10px 12px;cursor:pointer;font:inherit;
}
.ah-hwm27 .ah-suggest-list button:last-child{border-bottom:0}
.ah-hwm27 .ah-suggest-list button:hover{background:#30353b}
.ah-hwm27 .ah-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.ah-hwm27 .ah-chip{
	border:1px solid var(--ah-line);
	border-radius:999px;
	padding:6px 10px;
	background:var(--ah-field);
	color:var(--ah-muted);
	font-size:.875rem;
	cursor:pointer;
}
.ah-hwm27 .ah-chip strong{color:var(--ah-ink)}
.ah-hwm27 .ah-check{display:flex;gap:12px;align-items:flex-start;margin:12px 0;font-size:.9375rem}
.ah-hwm27 .ah-check input[type=checkbox]{margin-top:1px !important}
.ah-hwm27 .ah-check label{margin:0;font-weight:500;line-height:1.45;color:var(--ah-ink);cursor:pointer}
.ah-hwm27 .ah-pill.ok{border-color:var(--ah-ok-line);color:var(--ah-ok);background:var(--ah-ok-bg)}
.ah-hwm27 .ah-lead{margin:0 0 2rem;color:var(--ah-muted);font-size:1.0625rem;line-height:1.5;max-width:42rem}
.ah-hwm27 .ah-subhead,
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 h3.ah-subhead,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 h3.ah-subhead{
	margin:3rem 0 1rem !important;
}
.ah-hwm27 .ah-hero{
	position:relative;
	display:block;
	margin:0 0 2rem;
	border-radius:var(--ah-radius-md);
	overflow:hidden;
	background:var(--ah-field);
	isolation:isolate;
	line-height:0;
}
.ah-hwm27 .ah-hero-img{
	position:relative;
	display:block;
	z-index:0;
	width:100% !important;
	height:auto !important;
	max-width:none !important;
	object-fit:contain;
	margin:0 !important;
	border-radius:0 !important;
	vertical-align:middle;
}
.ah-hwm27 .ah-hero::after{
	content:"";
	position:absolute;
	inset:0;
	z-index:1;
	pointer-events:none;
	background:linear-gradient(180deg, rgba(0,0,0,.05) 0%, rgba(0,0,0,.25) 45%, rgba(0,0,0,.72) 100%);
}
.ah-hwm27 .ah-hero-text{
	position:absolute;
	left:0;
	right:0;
	bottom:0;
	z-index:2;
	padding:20px 22px;
	color:#fff;
	line-height:1.3;
}
.ah-hwm27 .ah-hero--band .ah-hero-img{
	position:absolute;
	inset:0;
	width:100% !important;
	height:100% !important;
	object-fit:cover;
}
.ah-hwm27 .ah-hero--band .ah-hero-text{
	position:relative;
	left:auto;
	right:auto;
	bottom:auto;
	padding:2em;
	line-height:1.2;
}
.ah-hwm27 .ah-hero-area{
	display:block;
	margin:0 0 .35em;
	font-size:.8125rem;
	font-weight:700;
	letter-spacing:.06em;
	text-transform:uppercase;
	color:rgba(255,255,255,.9);
}
.ah-hwm27 .ah-hero-area.ah-hero-area--sentence{
	max-width:36rem;
	font-size:clamp(.9rem, 2.2vw, 1.05rem);
	font-weight:600;
	letter-spacing:normal;
	text-transform:none;
	line-height:1.35;
	color:rgba(255,255,255,.95);
}
.ah-hwm27 h2.ah-hero-title,
body.woocommerce-account .woocommerce-MyAccount-content .ah-hwm27 h2.ah-hero-title,
.ff-account-page .woocommerce-MyAccount-content .ah-hwm27 h2.ah-hero-title{
	margin:0 !important;
	font-size:clamp(2.15rem, 4.6vw, 3rem) !important;
	line-height:1.12 !important;
	color:#fff !important;
	text-shadow:0 1px 12px rgba(0,0,0,.35);
}
.ah-hwm27 .ah-hero + .ah-card > h2:first-child{display:none}
.ah-hwm27 .ah-terms{display:grid;gap:10px}
.ah-hwm27 .ah-terms > *:first-child{margin-top:0}
.ah-hwm27 .ah-terms > *:last-child{margin-bottom:0}
.ah-hwm27 .ah-terms p{margin:0;line-height:1.5}
.ah-hwm27 .ah-steps{list-style:none;margin:0;padding:0;display:grid;gap:16px}
.ah-hwm27 .ah-step{display:flex;gap:12px;align-items:flex-start;margin:0;padding:0}
.ah-hwm27 .ah-step-num{
	flex:0 0 auto;
	display:grid;
	place-items:center;
	width:26px;
	height:26px;
	border:1px solid var(--ah-line);
	border-radius:50%;
	color:var(--ah-muted);
	font-weight:700;
	font-size:.8125rem;
}
.ah-hwm27 .ah-step.is-done .ah-step-num{border-color:var(--ah-ok-line);color:var(--ah-ok)}
.ah-hwm27 .ah-step-actions{margin-top:10px}
.ah-hwm27 .ah-step-actions .ah-row{margin-top:0}
.ah-hwm27 .ah-ms{margin:0 0 2rem}
.ah-hwm27 .ah-ms-track{
	display:grid;
	grid-template-columns:1fr 1fr;
	gap:0;
	margin:0 0 1.25rem;
	border-bottom:1px solid var(--ah-line);
}
.ah-hwm27 .ah-ms-tab{
	appearance:none;
	display:flex;
	align-items:center;
	justify-content:center;
	gap:8px;
	width:100%;
	margin:0;
	padding:12px 10px;
	border:0;
	border-bottom:2px solid transparent;
	margin-bottom:-1px;
	background:transparent;
	color:var(--ah-muted);
	font:inherit;
	font-weight:700;
	font-size:.9375rem;
	cursor:pointer;
}
.ah-hwm27 .ah-ms-tab.is-active{
	color:var(--ah-ink);
	border-bottom-color:currentColor;
}
.ah-hwm27 .ah-ms-num{
	display:grid;
	place-items:center;
	width:22px;
	height:22px;
	border:1px solid currentColor;
	border-radius:999px;
	font-size:.75rem;
	line-height:1;
	opacity:.85;
}
.ah-hwm27 .ah-ms-tab.is-active .ah-ms-num,
.ah-hwm27 .ah-ms-tab.is-done .ah-ms-num{
	background:color-mix(in srgb, currentColor 12%, transparent);
}
.ah-hwm27 .ah-ms-tab.is-done{color:var(--ah-ink)}
.ah-hwm27 .ah-ms-panel[hidden]{display:none !important}
.ah-hwm27 .ah-ms-nav{
	display:flex;
	flex-wrap:wrap;
	gap:8px;
	align-items:center;
	margin-top:16px;
}
.ah-hwm27 .ah-ms-nav .ah-ms-next,
.ah-hwm27 .ah-ms-nav .ah-ms-submit{margin-left:auto}
.ah-hwm27 .ah-ms-nav .ah-ms-next,
.ah-hwm27 .ah-ms-nav .ah-ms-submit.is-done{
	display:inline-flex !important;
	align-items:center;
	gap:8px;
}
.ah-hwm27 .ah-ms-nav .ah-ms-next .ah-icon,
.ah-hwm27 .ah-ms-nav .ah-ms-submit .ah-icon{flex:none}
.ah-hwm27 .ah-step-body{min-width:0;padding-top:2px}
.ah-hwm27 .ah-step-body strong{font-size:.9375rem}
.ah-hwm27 .ah-step-body p{margin:2px 0 0;color:var(--ah-muted);font-size:.9375rem;line-height:1.45}
.ah-hwm27 .ah-points-table td:first-child{width:auto;font-weight:700}
.ah-hwm27 details.ah-day{border:0;border-radius:0;margin:0;padding:0;background:transparent;overflow:visible}
.ah-hwm27 details.ah-day + details.ah-day{margin-top:8px;padding-top:8px;border-top:1px solid var(--ah-line)}
.ah-hwm27 details.ah-day summary{display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:700;padding:14px 0}
.ah-hwm27 details.ah-day summary::-webkit-details-marker{display:none}
.ah-hwm27 details.ah-day summary::marker{content:none}
.ah-hwm27 details.ah-day summary::before{content:"";flex:none;width:8px;height:8px;margin-top:-3px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);transition:transform .32s cubic-bezier(.22,1,.36,1)}
.ah-hwm27 details.ah-day[open] summary::before{transform:rotate(225deg)}
.ah-hwm27 details.ah-day .ah-day-body{overflow:hidden}
.ah-hwm27 details.ah-day.is-ready .ah-day-body{transition:height .32s cubic-bezier(.22,1,.36,1)}
@media(prefers-reduced-motion:reduce){
.ah-hwm27 details.ah-day summary::before,.ah-hwm27 details.ah-day.is-ready .ah-day-body{transition:none}
}
.ah-hwm27 .ah-form-part{margin:0 0 28px}
.ah-hwm27 .ah-form-part h3{margin:0 0 10px}
.ah-hwm27 details.ah-day .ah-tip-table{margin:0;border-collapse:separate;border-spacing:0 10px}
.ah-hwm27 .ah-tip-table thead th{border:0;padding:4px 8px 0}
.ah-hwm27 .ah-tip-table tbody td{background:var(--ah-field);border-top:1px solid var(--ah-line);border-bottom:1px solid var(--ah-line)}
.ah-hwm27 .ah-tip-table tbody td:first-child{border-left:1px solid var(--ah-line);border-radius:12px 0 0 12px;padding-left:16px}
.ah-hwm27 .ah-tip-table tbody td:last-child{border-right:1px solid var(--ah-line);border-radius:0 12px 12px 0;padding-right:16px}
@media(max-width:640px){
.ah-hwm27 details.ah-day .ah-tip-table{border-spacing:0}
.ah-hwm27 .ah-tip-table tbody td,
.ah-hwm27 .ah-tip-table tbody td:first-child,
.ah-hwm27 .ah-tip-table tbody td:last-child{background:transparent;border:0;border-radius:0;padding-left:0;padding-right:0}
}
dialog.ah-terms-dialog,
dialog.ah-flow-dialog{
	max-width:min(640px, calc(100% - 32px));
	width:100%;
	border:0;
	border-radius:16px;
	padding:24px;
	background:#141414;
	color:#fff;
}
dialog.ah-terms-dialog::backdrop,
dialog.ah-flow-dialog::backdrop{background:rgba(0,0,0,.62)}
.ah-hwm27 dialog.ah-flow-dialog h2{margin:0 0 .6rem;font-size:1.35rem;color:#fff}
.ah-hwm27 dialog.ah-flow-dialog .ah-flow-text{margin:0 0 .75rem;color:rgba(255,255,255,.82);line-height:1.45}
.ah-hwm27 dialog.ah-flow-dialog .ah-flow-note{margin:0 0 1.1rem;color:rgba(255,255,255,.65);font-size:.9375rem;line-height:1.4}
.ah-hwm27 dialog.ah-flow-dialog .ah-row{margin-top:4px}
.ah-hwm27 .ah-score input[maxlength]{width:3.2em;text-align:center}
.ah-hwm27 .ah-points-table td{padding:10px 8px}
.ah-hwm27 .ah-howto-note{margin:2rem 0;font-size:.9375rem}
.ah-hwm27 .ah-submit-note{margin:.55rem 0 0;font-size:.875rem;color:var(--ah-muted)}
.ah-hwm27 .ah-progress-head{display:flex;justify-content:space-between;gap:12px;margin:0 0 8px}
.ah-hwm27 .ah-progress-head span{color:var(--ah-muted);font-variant-numeric:tabular-nums}
.ah-hwm27 .ah-progress{height:6px;border-radius:999px;background:var(--ah-field);overflow:hidden}
.ah-hwm27 .ah-progress i{display:block;height:100%;border-radius:999px;background:currentColor;opacity:.7}
.ah-hwm27 .ah-stat{
	background:var(--ah-field);
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius);
	padding:14px;
}
.ah-hwm27 .ah-stat strong{
	display:block;
	font-family:var(--wp--preset--font-family--heading, inherit);
	font-size:1.75rem;
	font-weight:400;
	letter-spacing:-.02em;
	color:var(--ah-ink);
}
.ah-hwm27 .ah-stat span{
	color:var(--ah-muted);
	font-size:.8125rem;
	font-weight:600;
}
.ah-hwm27 .ah-facts{
	display:grid;
	gap:8px;
	margin:0;
	padding:0;
	list-style:none;
}
.ah-hwm27 .ah-facts li{
	display:flex;
	flex-wrap:wrap;
	gap:6px 10px;
	align-items:baseline;
}
.ah-hwm27 .ah-facts .ah-fact-label{
	color:var(--ah-muted);
	min-width:7.5rem;
}
.ah-hwm27 .ah-facts .ah-fact-value{font-weight:600;color:var(--ah-ink)}
.woocommerce-EditAccountForm .ah-hwm27-account-team{
	margin:1.5rem 0 1rem;
	padding:1rem 0 0;
	border:0;
	border-top:1px solid var(--ah-line, #d8dee6);
}
.woocommerce-EditAccountForm .ah-hwm27-account-team legend{
	padding:0;
	margin:0 0 .75rem;
	font-weight:700;
	font-size:1rem;
}
';
	}

	public static function js() {
		return <<<'JS'
(function(){
  function qs(s,ctx){return (ctx||document).querySelector(s)}
  function qsa(s,ctx){return Array.prototype.slice.call((ctx||document).querySelectorAll(s))}
  function setExistingLead(form, leadName, hasLeadFlag){
    if(!form) return;
    var note=qs('[data-ah-existing-lead]', form);
    var addLead=qs('input[name="add_lead"]', form);
    var addWrap=qs('[data-ah-add-lead-wrap]', form);
    var leadFields=qs('[data-ah-lead-fields]', form);
    var name=String(leadName||'').trim();
    var hasLead=!!hasLeadFlag || !!name;
    form.setAttribute('data-ah-team-has-lead', hasLead?'1':'0');
    if(note){
      note.hidden=!hasLead;
      note.textContent=hasLead?(name?('Teamlead: '+name):'Teamlead ist bereits eingetragen.'):'';
    }
    if(addWrap) addWrap.hidden=hasLead;
    if(hasLead){
      if(addLead){ addLead.checked=false; addLead.disabled=true; }
      if(leadFields){
        leadFields.hidden=true;
        qsa('input', leadFields).forEach(function(el){ el.required=false; });
      }
    }else{
      if(addLead) addLead.disabled=false;
      if(addWrap) addWrap.hidden=false;
    }
  }
  function bindSuggest(){
    if(!window.ahHwm27) return;
    qsa('input[name="ah_hwm27_team"]').forEach(function(input){
      if(input.getAttribute('data-bound-suggest')) return;
      input.setAttribute('data-bound-suggest','1');
      var wrap=input.closest('.ah-suggest')||input.parentElement;
      var box=wrap?qs('.ah-suggest-list', wrap):null;
      var form=input.closest('form');
      function applyLeadFromItems(items, typed){
        var lead='';
        var hasLead=false;
        var typedLc=String(typed||'').trim().toLowerCase();
        (items||[]).forEach(function(it){
          if(typedLc && String(it.name||'').toLowerCase()===typedLc){
            lead=it.lead||'';
            hasLead=!!it.has_lead || !!lead;
          }
        });
        setExistingLead(form, lead, hasLead);
      }
      function render(items, typed){
        if(!box) return;
        if(!items.length){
          box.innerHTML='<div style="padding:10px 12px;color:#9aa3ad;font-size:12px">'+(typed?('Neue Mannschaft: „'+typed+'“'):'Namen der Mannschaft eintippen')+'</div>';
          box.hidden=false;
          setExistingLead(form, '', false);
          return;
        }
        box.innerHTML=items.map(function(it){
          var n=it.count||0;
          var c=n===1?'1 Mitspieler':(n+' Mitspieler');
          var hasLead=!!it.has_lead || !!(it.lead&&String(it.lead).trim());
          var leadAttr=' data-lead="'+(it.lead?String(it.lead).replace(/"/g,'&quot;'):'')+'" data-has-lead="'+(hasLead?'1':'0')+'"';
          return '<button type="button" data-team="'+it.name.replace(/"/g,'&quot;')+'"'+leadAttr+'><span>'+it.name+'</span><span style="color:#9aa3ad">'+c+'</span></button>';
        }).join('');
        box.hidden=false;
        applyLeadFromItems(items, typed);
        qsa('button[data-team]', box).forEach(function(btn){
          btn.addEventListener('click', function(e){
            e.preventDefault();
            input.value=btn.getAttribute('data-team')||'';
            box.hidden=true;
            setExistingLead(form, btn.getAttribute('data-lead')||'', btn.getAttribute('data-has-lead')==='1');
          });
        });
      }
      function fetchTeams(q){
        var body=new FormData();
        body.append('action','ah_hwm27_teams');
        body.append('nonce', ahHwm27.nonce);
        body.append('q', q||'');
        fetch(ahHwm27.ajax,{method:'POST',credentials:'same-origin',body:body})
          .then(function(r){return r.json()})
          .then(function(data){ if(data&&data.success) render(data.data.items||[], q); });
      }
      input.addEventListener('focus', function(){ fetchTeams(input.value); });
      input.addEventListener('input', function(){ fetchTeams(input.value); });
      document.addEventListener('click', function(e){
        if(box && !input.contains(e.target) && !box.contains(e.target)) box.hidden=true;
      });
    });
    qsa('[data-pick-team]').forEach(function(btn){
      if(btn.getAttribute('data-bound-pick')) return;
      btn.setAttribute('data-bound-pick','1');
      btn.addEventListener('click', function(e){
        e.preventDefault();
        var input=qs('input[name="ah_hwm27_team"]');
        if(!input) return;
        input.value=btn.getAttribute('data-pick-team')||'';
        var ev=document.createEvent('Event');
        ev.initEvent('input', true, true);
        input.dispatchEvent(ev);
        input.focus();
      });
    });
  }
	function bindBonusSemis(){
    var boxes=qsa('.ah-hwm27 input[name="bonus_semis[]"]');
    if(!boxes.length) return;
    boxes.forEach(function(b){ if(b.disabled) b.setAttribute('data-locked','1'); });
    if(boxes.every(function(b){ return b.getAttribute('data-locked'); })) return;
    function sync(){
      var on=boxes.filter(function(b){ return b.checked; });
      if(on.length>4){
        on.slice(4).forEach(function(b){ b.checked=false; });
        on=boxes.filter(function(b){ return b.checked; });
      }
      boxes.forEach(function(b){
        if(b.getAttribute('data-locked')) return;
        // Nur optisch sperren – disabled-Felder würden beim Speichern fehlen.
        b.setAttribute('aria-disabled', (!b.checked && on.length>=4) ? 'true' : 'false');
        b.classList.toggle('is-capped', !b.checked && on.length>=4);
      });
    }
    boxes.forEach(function(b){
      b.addEventListener('change', sync);
      b.addEventListener('click', function(e){
        if(b.getAttribute('aria-disabled')==='true'){ e.preventDefault(); b.checked=false; }
      });
    });
    sync();
  }
  function bindStepToggle(){
    qsa('.ah-hwm27 .ah-timeline-step.is-done .ah-timeline-head[data-ah-toggle-step]').forEach(function(head){
      if(head.getAttribute('data-bound')) return;
      head.setAttribute('data-bound','1');
      head.addEventListener('click', function(){
        var step=head.closest('.ah-timeline-step');
        if(!step) return;
        step.classList.toggle('is-collapsed');
        head.setAttribute('aria-expanded', step.classList.contains('is-collapsed') ? 'false' : 'true');
      });
      head.addEventListener('keydown', function(e){
        if(e.key==='Enter'||e.key===' '){ e.preventDefault(); head.click(); }
      });
    });
  }
  function bindCopy(){
    qsa('[data-ah-copy]').forEach(function(btn){
      if(btn.getAttribute('data-bound')) return;
      btn.setAttribute('data-bound','1');
      btn.addEventListener('click', function(e){
        e.preventDefault();
        var sel=btn.getAttribute('data-ah-copy');
        var el=sel?qs(sel):null;
        if(!el) return;
        copyText(el.value||el.textContent||'', btn);
      });
    });
  }
  function copyText(text, btn){
    if(!text||!navigator.clipboard||!navigator.clipboard.writeText) return;
    navigator.clipboard.writeText(text).then(function(){
      if(!btn) return;
      var label=btn.querySelector('span')||btn;
      var old=label.textContent;
      label.textContent='Kopiert';
      setTimeout(function(){ label.textContent=old; }, 1500);
    }).catch(function(){});
  }
  function setShareOpen(share, open){
    if(!share) return;
    share.classList.toggle('is-open', open);
    var btn=qs('.ah-share-toggle', share);
    var menu=qs('.ah-share-menu', share);
    if(btn) btn.setAttribute('aria-expanded', open?'true':'false');
    if(menu) menu.hidden=!open;
  }
  function bindShare(){
    qsa('[data-ah-share]').forEach(function(share){
      if(share.getAttribute('data-bound')) return;
      share.setAttribute('data-bound','1');
      var btn=qs('.ah-share-toggle', share);
      if(!btn) return;
      btn.addEventListener('click', function(e){
        e.preventDefault();
        e.stopPropagation();
        var open=!share.classList.contains('is-open');
        qsa('[data-ah-share].is-open').forEach(function(other){ if(other!==share) setShareOpen(other, false); });
        setShareOpen(share, open);
      });
      qsa('[data-ah-copy-text]', share).forEach(function(item){
        item.addEventListener('click', function(e){
          e.preventDefault();
          copyText(item.getAttribute('data-ah-copy-text')||'', item);
        });
      });
      qsa('[data-ah-share-url]', share).forEach(function(item){
        item.addEventListener('click', function(e){
          e.preventDefault();
          var url=item.getAttribute('data-ah-share-url')||'';
          setShareOpen(share, false);
          if(!url) return;
          if(url.indexOf('mailto:')===0){ window.location.href=url; return; }
          window.open(url, '_blank', 'noopener,noreferrer');
        });
      });
    });
  }
	function bindTeamForm(){
    qsa('form[data-ah-team-form]').forEach(function(form){
      if(form.getAttribute('data-bound-team')) return;
      form.setAttribute('data-bound-team','1');
      var input=qs('input[name="ah_hwm27_team"]', form);
      var lead=qs('[data-ah-lead-fields]', form);
      var teamWrap=qs('[data-ah-team-fields]', form);
      var radios=qsa('input[name="wants_team"]', form);
      var addLead=qs('input[name="add_lead"]', form);
      var leadPart=qs('[data-ah-lead-part]', form);
      function sync(){
        var wants=true;
        if(radios.length){
          var on=radios.filter(function(r){ return r.checked; })[0];
          wants=!!(on && on.value==='1');
        }
        if(teamWrap) teamWrap.hidden=!wants;
        if(leadPart && radios.length) leadPart.hidden=!wants;
        if(!wants){
          if(addLead){ addLead.checked=false; addLead.disabled=false; }
          setExistingLead(form, '', false);
        }
        var hasExisting=form.getAttribute('data-ah-team-has-lead')==='1';
        if(hasExisting){
          if(addLead){ addLead.checked=false; addLead.disabled=true; }
          var addWrap=qs('[data-ah-add-lead-wrap]', form);
          if(addWrap) addWrap.hidden=true;
        }
        var showLead=!!(addLead && addLead.checked && !addLead.disabled && !hasExisting);
        if(lead){
          lead.hidden=!showLead;
          qsa('input', lead).forEach(function(el){ el.required=showLead; });
        }
      }
      if(input) input.addEventListener('input', sync);
      radios.forEach(function(r){ r.addEventListener('change', sync); });
      if(addLead) addLead.addEventListener('change', sync);
      sync();
    });
  }
  function bindTerms(){
    qsa('[data-ah-terms]').forEach(function(link){
      if(link.getAttribute('data-bound')) return;
      link.setAttribute('data-bound','1');
      link.addEventListener('click', function(e){
        var dialog=qs('#ah-terms-dialog');
        if(!dialog || !dialog.showModal) return;
        e.preventDefault();
        if(!dialog.open) dialog.showModal();
      });
    });
    qsa('[data-ah-terms-close]').forEach(function(btn){
      if(btn.getAttribute('data-bound')) return;
      btn.setAttribute('data-bound','1');
      btn.addEventListener('click', function(){
        var dialog=btn.closest('dialog');
        if(dialog) dialog.close();
      });
    });
  }
  function bindScoreLimit(){
    qsa('.ah-hwm27 .ah-score input').forEach(function(el){
      if(el.getAttribute('data-bound-score')) return;
      el.setAttribute('data-bound-score','1');
      el.addEventListener('input', function(){
        el.value=String(el.value||'').replace(/\D/g,'').slice(0,2);
      });
    });
  }
  function bindTipsMultistep(){
    qsa('[data-ah-ms-root]').forEach(function(root){
      if(root.getAttribute('data-bound-ms')) return;
      root.setAttribute('data-bound-ms','1');
      function show(id){
        qsa('[data-ah-ms-panel]', root).forEach(function(p){
          var on=p.getAttribute('data-ah-ms-panel')===id;
          p.hidden=!on;
        });
        qsa('[data-ah-ms-tab]', root).forEach(function(tab){
          var on=tab.getAttribute('data-ah-ms-tab')===id;
          tab.classList.toggle('is-active', on);
          tab.setAttribute('aria-selected', on?'true':'false');
        });
      }
      function scrollToTabs(){
        var track=qs('.ah-ms-track', root)||root;
        var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var offset=parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--ff-menu-top'));
        if(!isFinite(offset)||offset<0) offset=fixedTopOffset();
        var toggle=qs('.ah-toc-toggle');
        if(toggle&&getComputedStyle(toggle).display!=='none') offset+=toggle.getBoundingClientRect().height;
        var y=track.getBoundingClientRect().top+window.pageYOffset-offset;
        window.scrollTo({top:Math.max(0,y), behavior:reduce?'auto':'smooth'});
      }
      qsa('[data-ah-ms-tab]', root).forEach(function(tab){
        tab.addEventListener('click', function(){ show(tab.getAttribute('data-ah-ms-tab')||'tippen'); });
      });
      qsa('[data-ah-ms-go]', root).forEach(function(btn){
        btn.addEventListener('click', function(){
          show(btn.getAttribute('data-ah-ms-go')||'tippen');
          scrollToTabs();
        });
      });
    });
  }
  function bindDayAccordion(){
    var days=qsa('details.ah-day');
    var reduce=window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function snapClose(day){
      if(!day) return;
      var body=qs('.ah-day-body', day);
      day.open=false;
      if(body){
        body.style.height='0px';
        body.removeAttribute('data-anim');
      }
    }
    function animateClose(day, done){
      var body=qs('.ah-day-body', day);
      if(!day.open){ if(done) done(); return; }
      if(!body || reduce){
        snapClose(day);
        if(done) done();
        return;
      }
      if(body.getAttribute('data-anim')==='1'){ if(done) done(); return; }
      body.setAttribute('data-anim','1');
      body.style.height=body.scrollHeight+'px';
      void body.offsetHeight;
      window.requestAnimationFrame(function(){ body.style.height='0px'; });
      var finished=false;
      function finish(){
        if(finished) return;
        finished=true;
        body.removeEventListener('transitionend', onEnd);
        window.clearTimeout(timer);
        body.removeAttribute('data-anim');
        day.open=false;
        if(done) done();
      }
      var onEnd=function(ev){ if(ev.propertyName==='height') finish(); };
      var timer=window.setTimeout(finish, 400);
      body.addEventListener('transitionend', onEnd);
    }
    function closeOthers(except, done){
      var open=days.filter(function(d){ return d!==except && d.open; });
      if(!open.length){ if(done) done(); return; }
      var left=open.length;
      open.forEach(function(other){
        animateClose(other, function(){
          left--;
          if(left<=0 && done) done();
        });
      });
    }
    function scrollToDay(day){
      var summary=qs('summary', day);
      if(!summary) return;
      var offset=fixedTopOffset();
      var toggle=qs('.ah-toc-toggle');
      if(toggle&&getComputedStyle(toggle).display!=='none') offset+=toggle.getBoundingClientRect().height;
      var y=summary.getBoundingClientRect().top+window.pageYOffset-offset-8;
      window.scrollTo({top:Math.max(0,y), behavior:reduce?'auto':'smooth'});
    }
    function openDay(day, body){
      day.open=true;
      if(reduce){
        body.style.height='auto';
        scrollToDay(day);
        return;
      }
      body.setAttribute('data-anim','1');
      body.style.height='0px';
      var target=body.scrollHeight;
      window.requestAnimationFrame(function(){ body.style.height=target+'px'; });
      scrollToDay(day);
      var finished=false;
      function finish(){
        if(finished) return;
        finished=true;
        body.removeEventListener('transitionend', onEnd);
        window.clearTimeout(timer);
        body.removeAttribute('data-anim');
        if(day.open) body.style.height='auto';
      }
      var onEnd=function(ev){ if(ev.propertyName==='height') finish(); };
      var timer=window.setTimeout(finish, 400);
      body.addEventListener('transitionend', onEnd);
    }
    days.forEach(function(day){
      if(day.getAttribute('data-bound-day')) return;
      day.setAttribute('data-bound-day','1');
      var summary=qs('summary', day);
      var body=qs('.ah-day-body', day);
      if(!summary || !body) return;
      body.style.height = day.open ? 'auto' : '0px';
      day.classList.add('is-ready');
      summary.addEventListener('click', function(e){
        e.preventDefault();
        if(body.getAttribute('data-anim')==='1') return;
        if(day.open){
          animateClose(day);
          return;
        }
        closeOthers(day, function(){ openDay(day, body); });
      });
    });
  }
  function ageFromDob(value){
    if(!value) return null;
    var parts=String(value).split('-');
    if(parts.length!==3) return null;
    var y=+parts[0], m=+parts[1], d=+parts[2];
    if(!y||!m||!d) return null;
    var today=new Date();
    var age=today.getFullYear()-y;
    var tm=today.getMonth()+1, td=today.getDate();
    if(m>tm || (m===tm && d>td)) age--;
    return age>=0 && age<130 ? age : null;
  }
  function bindJoinForm(){
    qsa('form[data-ah-join-form]').forEach(function(form){
      if(form.getAttribute('data-bound-join')) return;
      form.setAttribute('data-bound-join','1');
      var dob=qs('#ah-dob', form);
      var submit=qs('button[type="submit"]', form);
      var ageHint=qs('[data-ah-dob-hint]', form);
      function syncAge(){
        if(!dob) return;
        var age=ageFromDob(dob.value);
        var under=age!==null && age<18;
        var field=dob.closest('.ah-field');
        var err=field?qs('.ah-field-error[data-ah-live-dob]', field):null;
        if(!err && field){
          err=document.createElement('p');
          err.className='ah-field-error';
          err.setAttribute('data-ah-live-dob','1');
          field.appendChild(err);
        }
        if(err){
          err.hidden=!under;
          err.textContent=under?'Du musst mindestens 18 Jahre alt sein.':'';
        }
        if(field) field.classList.toggle('is-invalid', under);
        if(ageHint) ageHint.hidden=under;
        if(submit) submit.disabled=under;
      }
      if(dob){
        dob.addEventListener('change', syncAge);
        dob.addEventListener('input', syncAge);
        syncAge();
      }
      form.addEventListener('submit', function(e){
        if(!dob) return;
        var age=ageFromDob(dob.value);
        if(age!==null && age<18){
          e.preventDefault();
          syncAge();
          var field=dob.closest('.ah-field')||dob;
          field.scrollIntoView({behavior:'smooth', block:'center'});
          dob.focus();
        }
      });
    });
    var firstErr=qs('.ah-hwm27 .ah-field-error:not([hidden])');
    if(firstErr){
      var reduce=window.matchMedia&&window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      window.setTimeout(function(){
        firstErr.scrollIntoView({behavior:reduce?'auto':'smooth', block:'center'});
        var field=firstErr.closest('.ah-field, .ah-check');
        var input=field?qs('input,select,textarea', field):null;
        if(input) input.focus();
      }, 80);
    }
  }
  function cleanFlowPopupUrl(){
    try{
      var u=new URL(window.location.href);
      if(!u.searchParams.has('ah_popup')) return;
      u.searchParams.delete('ah_popup');
      history.replaceState(history.state||{}, '', u.pathname+u.search+u.hash);
    }catch(e){}
  }
  function closeFlowPopup(){
    qsa('dialog.ah-flow-dialog').forEach(function(dialog){
      try{ if(dialog.open) dialog.close(); }catch(e){}
      if(dialog.parentNode) dialog.parentNode.removeChild(dialog);
    });
    cleanFlowPopupUrl();
  }
  function bindFlowPopup(){
    var dialog=qs('dialog.ah-flow-dialog[data-ah-flow-popup]');
    if(!dialog||dialog.getAttribute('data-bound-flow')) return;
    dialog.setAttribute('data-bound-flow','1');
    dialog.addEventListener('click', function(e){
      var hit=e.target.closest&&e.target.closest('a, button, [data-ah-flow-close]');
      if(!hit||!dialog.contains(hit)) return;
      // Dialog liegt außerhalb von #ah-hwm27-panel – bei AJAX-Nav sonst offen bleiben.
      var href=(hit.tagName==='A') ? (hit.getAttribute('href')||'') : '';
      if(href){
        e.preventDefault();
        e.stopPropagation();
        closeFlowPopup();
        navigate(href, true, 'panel');
        return;
      }
      e.preventDefault();
      closeFlowPopup();
    });
    dialog.addEventListener('close', cleanFlowPopupUrl);
    if(dialog.showModal && !dialog.open){
      try{ dialog.showModal(); }catch(e){}
    }
  }
  function rebind(){ bindSuggest(); bindBonusSemis(); bindStepToggle(); bindCopy(); bindShare(); bindTeamForm(); bindTerms(); bindScoreLimit(); bindTipsMultistep(); bindDayAccordion(); bindJoinForm(); bindFlowPopup(); }
  function appRoot(){ return qs('.ah-hwm27[data-ah-ajax]'); }
  function appBase(){
    var root=appRoot();
    return (root&&root.getAttribute('data-ah-base'))||(window.ahHwm27&&ahHwm27.base)||'';
  }
  function tippspielUrl(href){
    var base=appBase();
    if(!href||!base) return null;
    try{
      var u=new URL(href, location.href);
      var b=new URL(base, location.href);
      if(u.origin!==b.origin) return null;
      // Gleiches Tippspiel-Konto-Endpoint (Query view/goal/tab erlaubt).
      var path=u.pathname.replace(/\/+$/,'');
      var basePath=b.pathname.replace(/\/+$/,'');
      if(path!==basePath) return null;
      return u;
    }catch(e){ return null; }
  }
  function syncSideNav(view){
    qsa('#ah-hwm27-nav a[data-ah-view]').forEach(function(a){
      var on=(a.getAttribute('data-ah-view')||'').split(' ').indexOf(view)>-1;
      a.classList.toggle('is-active', on);
      if(on) a.setAttribute('aria-current','page'); else a.removeAttribute('aria-current');
    });
    var shell=qs('[data-ah-shell]');
    if(shell) shell.classList.toggle('is-bare', (view||'')==='start');
  }
  function isStacked(){
    return window.matchMedia && window.matchMedia('(max-width: 960px)').matches;
  }
  function fixedTopOffset(){
    var bottom=0;
    (document.elementsFromPoint ? document.elementsFromPoint(window.innerWidth/2, 2) : []).forEach(function(el){
      for(var n=el; n && n!==document.body; n=n.parentElement){
        var pos=getComputedStyle(n).position;
        if(pos==='fixed'||pos==='sticky'){ bottom=Math.max(bottom, n.getBoundingClientRect().bottom); break; }
      }
    });
    return Math.min(bottom, window.innerHeight/3);
  }
  function scrollToPanel(panel){
    var reduce=window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var top=panel.getBoundingClientRect().top + window.pageYOffset - fixedTopOffset() - 12;
    window.scrollTo({top:Math.max(0, top), behavior:reduce?'auto':'smooth'});
  }
  function navigate(href, push, source){
    closeFlowPopup();
    var u=tippspielUrl(href);
    var panel=qs('#ah-hwm27-panel');
    var scrollAfter=source==='panel' || (source==='nav' && isStacked());
    if(!u||!panel||!window.ahHwm27){
      location.href=(scrollAfter && href.indexOf('#')<0) ? href+'#ah-hwm27-panel' : href;
      return;
    }
    var view=u.searchParams.get('view')||'';
    var goal=u.searchParams.get('goal')||'';
    var tab=u.searchParams.get('tab')||'';
    var hash=u.hash||'';
    var nav=qs('#ah-hwm27-nav');
    panel.classList.add('is-loading');
    if(nav) nav.classList.add('is-loading');
    var body=new FormData();
    body.append('action','ah_hwm27_view');
    body.append('nonce', ahHwm27.nonce);
    body.append('view', view);
    body.append('base', appBase());
    if(goal) body.append('goal', goal);
    if(tab) body.append('tab', tab);
    fetch(ahHwm27.ajax,{method:'POST',credentials:'same-origin',body:body})
      .then(function(r){ return r.json(); })
      .then(function(data){
        if(!data||!data.success||!data.data||typeof data.data.html!=='string') throw new Error('bad');
        if(nav && typeof data.data.nav==='string') nav.innerHTML=data.data.nav;
        panel.innerHTML=data.data.html;
        syncSideNav(data.data.view||view);
        if(push){
          var next=data.data.url||u.pathname+u.search;
          if(hash) next+=hash;
          history.pushState({ahHwm27:1}, '', next);
        }
        rebind();
        panel.classList.remove('is-loading');
        if(nav) nav.classList.remove('is-loading');
        if(hash){
          var el=qs(hash)||qs(hash, panel);
          if(el&&el.scrollIntoView) el.scrollIntoView({behavior:'smooth',block:'start'});
        } else if(scrollAfter && (source==='nav' || panel.getBoundingClientRect().top < fixedTopOffset())){
          scrollToPanel(panel);
        }
      })
      .catch(function(){
        location.href=(scrollAfter && href.indexOf('#')<0) ? href+'#ah-hwm27-panel' : href;
      });
  }
  function bindAjaxNav(){
    var root=appRoot();
    if(!root) return;
    root.addEventListener('click', function(e){
      var a=e.target.closest&&e.target.closest('a');
      if(!a||!root.contains(a)) return;
      if(e.defaultPrevented) return;
      if(e.metaKey||e.ctrlKey||e.shiftKey||e.altKey) return;
      if(a.target&&a.target!==''&&a.target!=='_self') return;
      if(a.hasAttribute('download')) return;
      if(!tippspielUrl(a.href)) return;
      e.preventDefault();
      navigate(a.href, true, a.closest('#ah-hwm27-nav') ? 'nav' : (a.closest('#ah-hwm27-panel') ? 'panel' : ''));
    });
    window.addEventListener('popstate', function(){
      if(!qs('#ah-hwm27-panel')) return;
      navigate(location.href, false);
    });
  }
  function countdownLabel(secs){
    secs=Math.max(0,Math.floor(secs));
    var d=Math.floor(secs/86400), h=Math.floor(secs%86400/3600), m=Math.floor(secs%3600/60), s=secs%60;
    function p(n){return (n<10?'0':'')+n}
    var hms=p(h)+':'+p(m)+':'+p(s);
    return d ? d+(d===1?' Tag ':' Tage ')+hms : hms;
  }
  function tickCountdowns(){
    qsa('[data-ah-deadline]').forEach(function(el){
      var table=el.closest('[data-ah-now]');
      if(table && table._ahOffset===undefined){
        table._ahOffset=parseInt(table.getAttribute('data-ah-now'),10)*1000-Date.now();
      }
      var now=Date.now()+(table?table._ahOffset:0);
      var left=(parseInt(el.getAttribute('data-ah-deadline'),10)*1000-now)/1000;
      if(left>0){ el.textContent=countdownLabel(left); return; }
      var cell=el.parentNode, row=el.closest('tr');
      cell.classList.add('is-closed');
      cell.innerHTML='<span class="ah-deadline-state">Tipp geschlossen</span>';
      if(row) qsa('input',row).forEach(function(i){ i.disabled=true; });
    });
  }
  function setTocOpen(nav, open){
    if(!nav) return;
    nav.classList.toggle('is-open', open);
    var btn=qs('.ah-toc-toggle', nav);
    if(btn) btn.setAttribute('aria-expanded', open?'true':'false');
    var burger=qs('.ah-embed-burger');
    if(burger) burger.setAttribute('aria-expanded', open?'true':'false');
  }
  function bindTocDropdown(){
    qsa('.ah-hwm27').forEach(function(r){ r.classList.add('ah-js'); });
    document.addEventListener('click', function(e){
      var nav=qs('#ah-hwm27-nav');
      if(nav){
        var burger=e.target.closest&&e.target.closest('.ah-embed-burger');
        var btn=e.target.closest&&e.target.closest('.ah-toc-toggle');
        if(burger){ setTocOpen(nav, !nav.classList.contains('is-open')); }
        else if(btn&&nav.contains(btn)){ setTocOpen(nav, !nav.classList.contains('is-open')); }
        else if(!nav.contains(e.target) || (e.target.closest&&e.target.closest('a'))) setTocOpen(nav, false);
      }
      qsa('[data-ah-share].is-open').forEach(function(share){
        if(!share.contains(e.target)) setShareOpen(share, false);
      });
    });
    document.addEventListener('keydown', function(e){
      if(e.key!=='Escape') return;
      var nav=qs('#ah-hwm27-nav');
      if(nav&&nav.classList.contains('is-open')){
        setTocOpen(nav, false);
        var tbtn=qs('.ah-embed-burger')||qs('.ah-toc-toggle', nav); if(tbtn) tbtn.focus();
      }
      qsa('[data-ah-share].is-open').forEach(function(share){
        setShareOpen(share, false);
        var sbtn=qs('.ah-share-toggle', share); if(sbtn) sbtn.focus();
      });
    });
  }
  function boot(){ bindTocDropdown(); bindAjaxNav(); rebind(); tickCountdowns(); setInterval(tickCountdowns,1000); }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
JS;
	}

	public static function get_profile( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		$profile = get_user_meta( $user_id, self::META_PROFILE, true );
		$profile = is_array( $profile ) ? $profile : array();
		if ( '' === trim( (string) ( $profile['name'] ?? '' ) ) ) {
			$profile['name'] = self::account_display_name( $user_id );
		}
		$profile['email'] = self::account_email( $user_id );
		$profile['team']  = self::account_team( $user_id );
		return $profile;
	}

	public static function account_display_name( $user_id ) {
		$first = trim( (string) get_user_meta( $user_id, 'first_name', true ) );
		$last  = trim( (string) get_user_meta( $user_id, 'last_name', true ) );
		$full  = trim( $first . ' ' . $last );
		if ( '' !== $full ) {
			return $full;
		}
		$user = get_userdata( $user_id );
		return $user ? (string) $user->display_name : '';
	}

	public static function account_email( $user_id ) {
		$user = get_userdata( $user_id );
		return $user ? (string) $user->user_email : '';
	}

	public static function account_team( $user_id ) {
		$team = self::normalize_team( get_user_meta( $user_id, self::META_TEAM, true ) );
		if ( '' !== $team ) {
			return $team;
		}
		// Ältere Tippspiel-Profile: einmalig übernehmen.
		$legacy = get_user_meta( $user_id, self::META_PROFILE, true );
		if ( is_array( $legacy ) && ! empty( $legacy['team'] ) ) {
			$team = self::normalize_team( $legacy['team'] );
			if ( '' !== $team ) {
				update_user_meta( $user_id, self::META_TEAM, $team );
			}
		}
		return $team;
	}

	/**
	 * Nutzer hat den optionalen Team-Schritt bewusst übersprungen.
	 *
	 * @param int $user_id User ID.
	 */
	public static function user_skipped_team( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		return $user_id > 0 && (int) get_user_meta( $user_id, self::META_SKIP_TEAM, true ) === 1;
	}

	public static function account_edit_url() {
		return wc_get_endpoint_url( 'edit-account', '', wc_get_page_permalink( 'myaccount' ) );
	}

	public static function account_team_field() {
		$user_id = get_current_user_id();
		$team    = self::account_team( $user_id );
		$teams   = self::suggested_teams();
		echo '<fieldset class="ah-hwm27 ah-hwm27-account-team">';
		echo '<legend>' . esc_html__( 'Tippspiel', 'ah-hwm27' ) . '</legend>';
		echo '<div class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide ah-field">';
		echo '<label for="ah-team-input">' . esc_html__( 'Mannschaft', 'ah-hwm27' ) . '</label>';
		echo '<span class="ah-suggest" style="display:block;position:relative">';
		echo '<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="ah_hwm27_team" id="ah-team-input" value="' . esc_attr( $team ) . '" autocomplete="off" placeholder="z. B. TuS Bünde" />';
		echo '<div class="ah-suggest-list" hidden></div></span>';
		echo '<span class="description">' . esc_html__( 'Für die Übersicht der teilnehmenden Mannschaften. Bestehende Mannschaft wählen oder neuen Namen eintippen.', 'ah-hwm27' ) . '</span>';
		echo '</div>';
		if ( '' !== $team ) {
			echo '<p class="ah-row"><a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'einladen', self::base_url() ) ) . '">' . esc_html__( 'Freunde einladen', 'ah-hwm27' ) . '</a></p>';
		}
		if ( $teams ) {
			echo '<div class="ah-chips">';
			foreach ( array_slice( (array) $teams, 0, 8 ) as $item ) {
				echo '<button type="button" class="ah-chip" data-pick-team="' . esc_attr( $item ) . '"><strong>' . esc_html( $item ) . '</strong> · ' . esc_html( self::people_label( self::team_count( $item ) ) ) . '</button>';
			}
			echo '</div>';
		}
		echo '</fieldset>';
	}

	public static function save_account_team( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! isset( $_POST['ah_hwm27_team'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		$team = self::normalize_team( wp_unslash( $_POST['ah_hwm27_team'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' !== $team ) {
			$team = self::upsert_team( $team );
		}
		update_user_meta( $user_id, self::META_TEAM, $team );
		if ( '' !== $team ) {
			delete_user_meta( $user_id, self::META_SKIP_TEAM );
		}

		$profile = get_user_meta( $user_id, self::META_PROFILE, true );
		if ( is_array( $profile ) && ! empty( $profile['confirmed'] ) ) {
			$profile['team']  = $team;
			$profile['name']  = self::account_display_name( $user_id );
			$profile['email'] = self::account_email( $user_id );
			update_user_meta( $user_id, self::META_PROFILE, $profile );
		}
	}

	public static function is_joined( $user_id = 0 ) {
		$p = self::get_profile( $user_id );
		return ! empty( $p['confirmed'] );
	}

	/**
	 * Anmeldung ausgefüllt, Bestätigungsmail noch offen.
	 *
	 * @param int $user_id User ID.
	 */
	public static function is_pending( $user_id = 0 ) {
		if ( self::is_joined( $user_id ) ) {
			return false;
		}
		$raw = get_user_meta( $user_id ? (int) $user_id : get_current_user_id(), self::META_PROFILE, true );
		return is_array( $raw ) && ! empty( $raw['confirm_token'] ) && empty( $raw['confirmed'] );
	}

	public static function normalize_team( $name ) {
		$name = preg_replace( '/\s+/', ' ', trim( wp_strip_all_tags( (string) $name ) ) );
		return $name;
	}

	public static function upsert_team( $name ) {
		$name = self::normalize_team( $name );
		if ( '' === $name ) {
			return '';
		}
		$teams = get_option( self::OPT_TEAMS, array() );
		if ( ! is_array( $teams ) ) {
			$teams = array();
		}
		foreach ( $teams as $existing ) {
			if ( 0 === strcasecmp( $existing, $name ) ) {
				return $existing;
			}
		}
		$teams[] = $name;
		natcasesort( $teams );
		$teams = array_values( $teams );
		update_option( self::OPT_TEAMS, $teams, false );
		return $name;
	}

	public static function team_count( $name ) {
		$name = strtolower( self::normalize_team( $name ) );
		$users = get_users(
			array(
				'meta_key' => self::META_PROFILE,
				'fields'   => array( 'ID' ),
				'number'   => 5000,
			)
		);
		$count = 0;
		foreach ( $users as $user ) {
			$p = self::get_profile( $user->ID );
			if ( empty( $p['confirmed'] ) ) {
				continue;
			}
			if ( strtolower( self::normalize_team( $p['team'] ?? '' ) ) === $name ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Mannschaften mit mindestens einem bestätigten Mitglied – für Autocomplete und Chips.
	 *
	 * @return string[]
	 */
	public static function suggested_teams() {
		$out = array();
		foreach ( (array) get_option( self::OPT_TEAMS, array() ) as $team ) {
			$team = self::normalize_team( $team );
			if ( '' === $team || self::team_count( $team ) < 1 ) {
				continue;
			}
			$out[] = $team;
		}
		return $out;
	}

	/**
	 * Noch offene (nicht bestätigte) Anmeldungen zu dieser Mannschaft.
	 *
	 * @param string $name Team name.
	 */
	private static function team_pending_count( $name ) {
		$name  = strtolower( self::normalize_team( $name ) );
		$count = 0;
		$users = get_users(
			array(
				'meta_key' => self::META_PROFILE,
				'fields'   => array( 'ID' ),
				'number'   => 5000,
			)
		);
		foreach ( $users as $user ) {
			$raw = get_user_meta( $user->ID, self::META_PROFILE, true );
			if ( ! is_array( $raw ) || ! empty( $raw['confirmed'] ) ) {
				continue;
			}
			$team = self::normalize_team( $raw['team'] ?? get_user_meta( $user->ID, self::META_TEAM, true ) );
			if ( strtolower( $team ) === $name ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Mannschaft aus der gespeicherten Liste und den Teamlead-Daten entfernen.
	 *
	 * @param string $name Team name.
	 * @return bool
	 */
	private static function remove_team_record( $name ) {
		$name = self::normalize_team( $name );
		if ( '' === $name ) {
			return false;
		}
		$teams   = get_option( self::OPT_TEAMS, array() );
		$teams   = is_array( $teams ) ? $teams : array();
		$kept    = array();
		$removed = false;
		foreach ( $teams as $existing ) {
			if ( 0 === strcasecmp( self::normalize_team( $existing ), $name ) ) {
				$removed = true;
				continue;
			}
			$kept[] = $existing;
		}
		if ( $removed ) {
			update_option( self::OPT_TEAMS, array_values( $kept ), false );
		}
		$leads = get_option( self::OPT_LEADS, array() );
		if ( is_array( $leads ) && isset( $leads[ self::team_key( $name ) ] ) ) {
			unset( $leads[ self::team_key( $name ) ] );
			update_option( self::OPT_LEADS, $leads, false );
			$removed = true;
		}
		return $removed;
	}

	/**
	 * Leere Mannschaft löschen. Belegte Mannschaften bleiben unangetastet.
	 *
	 * @param string $name Team name.
	 * @return true|WP_Error
	 */
	private static function admin_delete_team( $name ) {
		$name = self::normalize_team( $name );
		if ( '' === $name || ! self::team_exists( $name ) ) {
			return new WP_Error( 'missing', 'Mannschaft nicht gefunden.' );
		}
		if ( self::team_count( $name ) > 0 ) {
			return new WP_Error( 'occupied', 'Diese Mannschaft hat noch bestätigte Mitspieler und kann nicht gelöscht werden.' );
		}
		if ( self::team_pending_count( $name ) > 0 ) {
			return new WP_Error( 'pending', 'Zu dieser Mannschaft gibt es noch eine offene Anmeldung. Bitte zuerst die Bestätigung abwarten oder die Anmeldung löschen.' );
		}
		if ( ! self::remove_team_record( $name ) ) {
			return new WP_Error( 'missing', 'Mannschaft nicht gefunden.' );
		}
		return true;
	}

	public static function tip_points( $tip, $result, $double ) {
		if ( ! is_array( $tip ) || ! is_array( $result ) ) {
			return 0;
		}
		if ( ! isset( $tip['h'], $tip['a'], $result['h'], $result['a'] ) || '' === $tip['h'] || '' === $tip['a'] || '' === $result['h'] || '' === $result['a'] ) {
			return 0;
		}
		$th = (int) $tip['h'];
		$ta = (int) $tip['a'];
		$rh = (int) $result['h'];
		$ra = (int) $result['a'];
		$p  = 0;
		$same_winner = ( $th > $ta && $rh > $ra ) || ( $th < $ta && $rh < $ra ) || ( $th === $ta && $rh === $ra );
		$both_decisive = ( $th !== $ta ) && ( $rh !== $ra );
		if ( $th === $rh && $ta === $ra ) {
			$p = 4;
		} elseif ( $both_decisive && $same_winner && abs( $th - $ta ) === abs( $rh - $ra ) ) {
			$p = 3;
		} elseif ( $same_winner ) {
			$p = 2;
		}
		return $double ? $p * 2 : $p;
	}

	public static function user_points( $user_id ) {
		$tips    = get_user_meta( $user_id, self::META_TIPS, true );
		$tips    = is_array( $tips ) ? $tips : array();
		$results = get_option( self::OPT_RESULTS, array() );
		$sum     = 0;
		foreach ( get_option( self::OPT_MATCHES, array() ) as $match ) {
			$id = $match['id'];
			$sum += self::tip_points( $tips[ $id ] ?? null, $results[ $id ] ?? null, ! empty( $match['double'] ) );
		}
		$sum += self::bonus_points( $user_id );
		return $sum;
	}

	/**
	 * @param int $user_id User ID.
	 */
	public static function bonus_points( $user_id ) {
		$tip = self::get_bonus_tip( $user_id );
		$res = self::get_bonus_results();
		if ( empty( $res['winner'] ) && empty( $res['semis'] ) ) {
			return 0;
		}
		$pts = 0;
		if ( ! empty( $res['winner'] ) && ! empty( $tip['winner'] )
			&& self::team_key( $tip['winner'] ) === self::team_key( $res['winner'] ) ) {
			$pts += self::BONUS_WINNER_PTS;
		}
		$tip_semis = array_map( array( __CLASS__, 'team_key' ), (array) ( $tip['semis'] ?? array() ) );
		$res_semis = array_map( array( __CLASS__, 'team_key' ), (array) ( $res['semis'] ?? array() ) );
		$res_semis = array_filter( $res_semis );
		foreach ( $tip_semis as $key ) {
			if ( '' !== $key && in_array( $key, $res_semis, true ) ) {
				$pts += self::BONUS_SEMI_PTS;
			}
		}
		return $pts;
	}

	private static function team_key( $name ) {
		return strtolower( self::normalize_team( (string) $name ) );
	}

	public static function get_bonus_tip( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		$tip     = get_user_meta( $user_id, self::META_BONUS, true );
		if ( ! is_array( $tip ) ) {
			return array(
				'winner' => '',
				'semis'  => array(),
				'locked' => false,
			);
		}
		$semis = isset( $tip['semis'] ) && is_array( $tip['semis'] ) ? array_values( $tip['semis'] ) : array();
		$semis = array_values(
			array_filter(
				array_map(
					static function ( $t ) {
						return self::normalize_team( (string) $t );
					},
					$semis
				)
			)
		);
		return array(
			'winner' => self::normalize_team( (string) ( $tip['winner'] ?? '' ) ),
			'semis'  => $semis,
			'locked' => ! empty( $tip['locked'] ),
		);
	}

	public static function get_bonus_results() {
		$res = get_option( self::OPT_BONUS, array() );
		if ( ! is_array( $res ) ) {
			return array(
				'winner' => '',
				'semis'  => array(),
			);
		}
		$semis = isset( $res['semis'] ) && is_array( $res['semis'] ) ? array_values( $res['semis'] ) : array();
		$semis = array_values(
			array_filter(
				array_map(
					static function ( $t ) {
						return self::normalize_team( (string) $t );
					},
					$semis
				)
			)
		);
		return array(
			'winner' => self::normalize_team( (string) ( $res['winner'] ?? '' ) ),
			'semis'  => $semis,
		);
	}

	public static function bonus_tip_complete( $user_id = 0 ) {
		$tip = self::get_bonus_tip( $user_id );
		if ( '' === $tip['winner'] ) {
			return false;
		}
		$seen = array();
		foreach ( $tip['semis'] as $name ) {
			$key = self::team_key( (string) $name );
			if ( '' === $key ) {
				continue;
			}
			$seen[ $key ] = true;
		}
		return count( $seen ) >= 4;
	}

	public static function reward_label( $user_id ) {
		$p = self::get_profile( $user_id );
		if ( empty( $p['confirmed'] ) ) {
			return 'Anmeldung noch nicht abgeschlossen';
		}
		$joined = self::joined_users_sorted();
		$idx    = -1;
		foreach ( $joined as $i => $uid ) {
			if ( (int) $uid === (int) $user_id ) {
				$idx = $i;
				break;
			}
		}
		$size = $p['size'] ?? '';
		if ( $idx < 0 ) {
			return 'Noch keine Belohnung';
		}
		if ( $idx < 300 ) {
			return $size ? ( 'Trikot in Größe ' . $size ) : 'Trikot';
		}
		if ( $idx < 800 ) {
			return $size ? ( 'T-Shirt in Größe ' . $size ) : 'T-Shirt';
		}
		return 'Rabattcode für den Shop';
	}

	/**
	 * Plain-language people count, e.g. "3 Mitspieler".
	 */
	public static function people_label( $count ) {
		$count = (int) $count;
		if ( 1 === $count ) {
			return '1 Mitspieler';
		}
		return $count . ' Mitspieler';
	}

	/**
	 * Plain-language points, e.g. "0 Punkte".
	 */
	public static function points_label( $points ) {
		$points = (int) $points;
		if ( 1 === $points ) {
			return '1 Punkt';
		}
		return $points . ' Punkte';
	}

	/**
	 * Shop-Kunden nach Login auf „Mein Konto“ schicken (nicht wp-admin/profile.php).
	 *
	 * @param string           $redirect Redirect URL.
	 * @param \WP_User|false   $user     User.
	 */
	public static function wc_login_redirect( $redirect, $user ) {
		if ( $user instanceof WP_User && self::user_should_use_my_account( $user ) ) {
			$back = self::take_embed_return();
			if ( '' !== $back ) {
				return $back;
			}
			$account = wc_get_page_permalink( 'myaccount' );
			// Endpoints like /mein-konto/tippspiel/ keep their target after login.
			if ( is_string( $redirect ) && '' !== $redirect && 0 === strpos( $redirect, $account ) ) {
				return $redirect;
			}
			return $account;
		}
		return $redirect;
	}

	/**
	 * @param string $redirect Redirect URL.
	 */
	public static function wc_register_redirect( $redirect ) {
		$back = self::take_embed_return();
		return '' !== $back ? $back : $redirect;
	}

	/**
	 * @param string           $redirect Redirect URL.
	 * @param string           $requested Requested redirect.
	 * @param \WP_User|WP_Error $user User.
	 */
	public static function wp_login_redirect( $redirect, $requested, $user ) {
		if ( $user instanceof WP_User && self::user_should_use_my_account( $user ) ) {
			$back = self::take_embed_return();
			if ( '' !== $back ) {
				return $back;
			}
			$target = is_string( $requested ) && '' !== $requested ? $requested : $redirect;
			if ( self::redirect_is_tippspiel_page( $target ) ) {
				return $target;
			}
			return wc_get_page_permalink( 'myaccount' );
		}
		return $redirect;
	}

	/**
	 * @param \WP_User $user User.
	 */
	private static function user_should_use_my_account( $user ) {
		if ( user_can( $user, 'manage_woocommerce' ) || user_can( $user, 'edit_posts' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Spiele chronologisch nach Anstoß.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function sorted_matches() {
		$matches = array_values( (array) get_option( self::OPT_MATCHES, array() ) );
		usort(
			$matches,
			static function ( $a, $b ) {
				return self::match_ts( $a ) <=> self::match_ts( $b );
			}
		);
		return $matches;
	}

	/** Anstoß als Unix-Zeitstempel (Website-Zeitzone). */
	public static function match_ts( $match ) {
		$when = trim( (string) ( $match['when'] ?? '' ) );
		if ( '' === $when ) {
			return 0;
		}
		try {
			$d = new DateTimeImmutable( $when, wp_timezone() );
			return $d->getTimestamp();
		} catch ( Exception $e ) {
			$ts = strtotime( $when );
			return $ts ? (int) $ts : 0;
		}
	}

	/**
	 * Einzelwertung: Punkte absteigend, bei Gleichstand frühere Anmeldung zuerst.
	 * Platz bei gleichem Punktestand gleich (dense ranking).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function ranking() {
		$rows = array();
		foreach ( self::joined_users_sorted() as $uid ) {
			$p      = self::get_profile( $uid );
			$rows[] = array(
				'uid'  => (int) $uid,
				'name' => (string) ( '' !== ( $p['nickname'] ?? '' ) ? $p['nickname'] : ( $p['name'] ?? '' ) ),
				'team' => (string) ( $p['team'] ?? '' ),
				'pts'  => self::user_points( $uid ),
				'at'   => (int) ( $p['confirmed_at'] ?? 0 ),
			);
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return ( $b['pts'] <=> $a['pts'] ) ?: ( $a['at'] <=> $b['at'] );
			}
		);
		$prev = null;
		$rank = 0;
		foreach ( $rows as $i => $row ) {
			if ( $row['pts'] !== $prev ) {
				$rank = $i + 1;
				$prev = $row['pts'];
			}
			$rows[ $i ]['rank'] = $rank;
		}
		return $rows;
	}

	public static function joined_users_sorted() {
		$users = get_users(
			array(
				'meta_key' => self::META_PROFILE,
				'fields'   => array( 'ID' ),
				'number'   => 5000,
			)
		);
		$list = array();
		foreach ( $users as $user ) {
			$p = self::get_profile( $user->ID );
			if ( empty( $p['confirmed'] ) ) {
				continue;
			}
			$list[] = array(
				'id'   => (int) $user->ID,
				'at'   => (int) ( $p['confirmed_at'] ?? 0 ),
			);
		}
		usort(
			$list,
			static function ( $a, $b ) {
				return $a['at'] <=> $b['at'];
			}
		);
		return array_map(
			static function ( $row ) {
				return $row['id'];
			},
			$list
		);
	}

	/**
	 * Tipps gesperrt: Ergebnis steht ODER weniger als 5 Min. bis Anpfiff.
	 *
	 * @param array<string,mixed> $match Match row.
	 */
	public static function match_locked( $match ) {
		if ( self::match_has_result( $match ) ) {
			return true;
		}
		$ts = self::match_ts( $match );
		return $ts > 0 && time() >= ( $ts - self::TIP_LOCK_BEFORE );
	}

	/**
	 * Tipp endgültig gespeichert (beide Werte gesetzt und als locked markiert).
	 *
	 * @param mixed $tip Tip row.
	 */
	public static function tip_is_final( $tip ) {
		if ( ! is_array( $tip ) ) {
			return false;
		}
		if ( empty( $tip['locked'] ) ) {
			return false;
		}
		return '' !== (string) ( $tip['h'] ?? '' ) && '' !== (string) ( $tip['a'] ?? '' );
	}

	/**
	 * Bonusfragen vom Nutzer bereits final gespeichert.
	 *
	 * @param int $uid User ID.
	 */
	public static function bonus_user_locked( $uid ) {
		$bonus = self::get_bonus_tip( $uid );
		return ! empty( $bonus['locked'] );
	}

	/**
	 * Anpfiff schon vorbei (für Ergebnis-Eingabe).
	 *
	 * @param array<string,mixed> $match Match row.
	 */
	public static function match_kickoff_passed( $match ) {
		$ts = self::match_ts( $match );
		return $ts > 0 && time() >= $ts;
	}

	/**
	 * @param array<string,mixed> $match Match row.
	 */
	public static function match_has_result( $match ) {
		$id      = (string) ( $match['id'] ?? '' );
		$results = get_option( self::OPT_RESULTS, array() );
		if ( ! $id || ! is_array( $results ) || ! isset( $results[ $id ] ) || ! is_array( $results[ $id ] ) ) {
			return false;
		}
		return '' !== (string) ( $results[ $id ]['h'] ?? '' ) && '' !== (string) ( $results[ $id ]['a'] ?? '' );
	}

	/**
	 * Tippschluss der Bonusfragen: 5 Minuten vor dem ersten Anstoß aus dem Backend.
	 */
	public static function bonus_deadline_ts() {
		$first = 0;
		foreach ( self::sorted_matches() as $match ) {
			$ts = self::match_ts( $match );
			if ( $ts <= 0 ) {
				continue;
			}
			if ( 0 === $first || $ts < $first ) {
				$first = $ts;
			}
		}
		return $first > 0 ? $first - self::TIP_LOCK_BEFORE : 0;
	}

	/**
	 * Bonusfragen zu: ab dem Backend-Datum (5 Min. vor dem ersten Spiel) oder wenn die Auswertung steht.
	 * Eine schon gespeicherte Antwort bleibt bis dahin änderbar.
	 */
	public static function bonus_locked() {
		$res = self::get_bonus_results();
		if ( '' !== $res['winner'] && 4 === count( $res['semis'] ) ) {
			return true;
		}
		$deadline = self::bonus_deadline_ts();
		return $deadline > 0 && time() >= $deadline;
	}

	/**
	 * Nationalmannschaften für Bonusfragen.
	 * Gespeicherte Liste aus dem Backend, sonst die echten Gegner aus den Spielen.
	 *
	 * @return string[]
	 */
	public static function tournament_nations() {
		$stored = get_option( self::OPT_NATIONS, null );
		if ( is_array( $stored ) ) {
			$names = self::clean_nation_list( $stored );
			if ( $names ) {
				return $names;
			}
		}
		return self::nations_from_matches();
	}

	/**
	 * Mannschaftsnamen aus den angelegten Spielen.
	 *
	 * @return string[]
	 */
	private static function nations_from_matches() {
		$names = array();
		foreach ( (array) get_option( self::OPT_MATCHES, array() ) as $match ) {
			foreach ( array( 'home', 'away' ) as $side ) {
				$names[] = (string) ( $match[ $side ] ?? '' );
			}
		}
		return self::clean_nation_list( $names );
	}

	/**
	 * @param array<int,mixed> $raw Roh-Namen.
	 * @return string[]
	 */
	private static function clean_nation_list( $raw ) {
		$names = array();
		foreach ( (array) $raw as $item ) {
			$name = self::normalize_team( sanitize_text_field( (string) $item ) );
			if ( '' === $name || self::is_placeholder_team( $name ) ) {
				continue;
			}
			if ( function_exists( 'mb_substr' ) ) {
				$name = mb_substr( $name, 0, 80 );
			}
			$names[ self::team_key( $name ) ] = $name;
			if ( count( $names ) >= 64 ) {
				break;
			}
		}
		$names = array_values( $names );
		usort(
			$names,
			static function ( $a, $b ) {
				return strcasecmp( $a, $b );
			}
		);
		return $names;
	}

	public static function is_placeholder_team( $name ) {
		$n = trim( (string) $name );
		if ( '' === $n ) {
			return true;
		}
		return (bool) preg_match(
			'/^(tbd|n\.?\s*n\.?|offen|sieger|gewinner|verlierer|platz|hf\b|vf\b|af\b|finale|halbfinale|viertelfinale|achtelfinale|spiel um)/iu',
			$n
		);
	}

	public static function match_label( $match ) {
		$home = trim( (string) ( $match['home'] ?? '' ) );
		$away = trim( (string) ( $match['away'] ?? '' ) );
		return $home . ' – ' . $away;
	}

	/**
	 * Browser-Titel: „My account“ → „Mein Konto“, auf Tippspiel-Unterseiten mit View.
	 *
	 * @param array<string,string> $parts Title parts.
	 * @return array<string,string>
	 */
	public static function document_title_parts( $parts ) {
		if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return $parts;
		}
		if ( isset( $parts['title'] ) && preg_match( '/^My account$/i', (string) $parts['title'] ) ) {
			$parts['title'] = 'Mein Konto';
		}
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( self::ENDPOINT ) ) {
			$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'tippen'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$labels = array(
				'tippspiel'    => 'Tippspiel',
				'anleitung'    => 'Wie es geht',
				'anleitung-trikots' => 'Trikots – Wie es geht',
				'tippen'       => 'Tippen',
				'ergebnisse'   => 'Ergebnisse',
				'rangliste'    => 'Rangliste',
				'teilnehmer'   => 'Teilnehmende Mannschaften',
				'anmeldung'    => 'Anmeldung',
				'trikots'      => 'Trikots gewinnen',
				'mannschaften' => 'Team zusammenstellen',
				'admin'        => 'Verwaltung',
			);
			$parts['title'] = ( $labels[ $view ] ?? 'Tippspiel' ) . ' – Mein Konto';
		}
		return $parts;
	}

	/**
	 * Seitentitel im Theme (falls die Konto-Seite noch „My account“ heißt).
	 *
	 * @param string $title   Title.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public static function filter_account_page_title( $title, $post_id = 0 ) {
		if ( is_admin() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
			return $title;
		}
		if ( preg_match( '/^My account$/i', (string) $title ) ) {
			return 'Mein Konto';
		}
		return $title;
	}

	/**
	 * Body-Klasse auf Tippspiel-Endpoint – Layout-CSS schlägt Theme-Grid.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( self::ENDPOINT ) ) {
			$classes[] = 'ah-hwm27-endpoint';
		}
		if ( self::page_has_shortcode() ) {
			$classes[] = 'ah-hwm27-embed-page';
		}
		return $classes;
	}

	public static function render_endpoint() {
		if ( ! is_user_logged_in() ) {
			echo '<div class="ah-hwm27"><div class="ah-card"><p>Bitte anmelden, um am Tippspiel teilzunehmen.</p></div></div>';
			return;
		}
		self::render_app();
	}

	/**
	 * [tippspiel] oder [gewinnspiel] – ganzer Gewinnspiel-Bereich auf einer eigenen Seite.
	 *
	 * Beispiele: [tippspiel] · [gewinnspiel] · [tippspiel ansicht="rangliste"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		self::$shortcode_rendered = true;
		self::shortcode_nocache();
		$atts   = shortcode_atts( array( 'ansicht' => '' ), $atts, self::SHORTCODE );
		$single = sanitize_key( (string) $atts['ansicht'] );
		$single = in_array( $single, array( '', 'komplett', 'alle' ), true ) ? '' : $single;

		// Im Editor (Elementor/REST) nichts Persönliches rendern.
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! function_exists( 'wc_get_account_endpoint_url' ) ) {
			return '<div class="ah-hwm27"><div class="ah-card"><p class="ah-muted">Tippspiel' . ( '' !== $single ? ' – ' . esc_html( $single ) : '' ) . '</p></div></div>';
		}

		self::enqueue_assets();

		if ( ! is_user_logged_in() ) {
			$here  = self::clean_own_url( get_permalink() );
			$login = add_query_arg( 'ah_tippspiel_return', $here, wc_get_page_permalink( 'myaccount' ) );
			return '<div class="ah-hwm27 ah-hwm27-embed">' . self::embed_bar_html( false ) . '<div class="ah-card"><h2>HEIM WM 27 Tippspiel</h2>'
				. '<p class="ah-muted">Melde dich mit deinem Shop-Konto an, um mitzutippen. Danach geht es auf dieser Seite weiter.</p>'
				. '<p><a class="ah-btn" href="' . esc_url( $login ) . '">Anmelden oder Konto erstellen</a></p></div></div>';
		}

		$here = self::clean_own_url( get_permalink() );
		$prev = array( self::$base_override, self::$return_override );

		self::$return_override = $here;
		self::$base_override   = '' === $single ? $here : '';

		ob_start();
		if ( '' === $single ) {
			self::render_app();
		} else {
			self::render_single( $single );
		}
		$html = (string) ob_get_clean();

		self::$base_override   = $prev[0];
		self::$return_override = $prev[1];
		return $html;
	}

	/**
	 * Eine einzelne Ansicht ohne Navigation (Links führen ins komplette Tippspiel).
	 *
	 * @param string $view View slug.
	 */
	private static function render_single( $view ) {
		$uid  = get_current_user_id();
		$view = self::normalize_view( $view, $uid );
		if ( 'admin' === $view ) {
			$view = self::is_joined( $uid ) ? 'tippen' : 'anmeldung';
		}
		echo '<div class="ah-hwm27 ah-hwm27-single">';
		self::render_notices( $uid );
		self::render_panel( $uid, self::base_url(), $view );
		self::maybe_render_flow_popup( $uid, self::base_url() );
		echo '</div>';
	}

	private static function render_notices( $uid ) {
		$has_popup = isset( $_GET['ah_popup'] ) && '' !== sanitize_key( wp_unslash( $_GET['ah_popup'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$flash     = get_user_meta( $uid, self::META_FLASH, true );
		if ( is_string( $flash ) && '' !== $flash ) {
			delete_user_meta( $uid, self::META_FLASH );
			if ( ! $has_popup ) {
				self::echo_banner( 'ok', esc_html( $flash ) );
			}
		}
		if ( isset( $_GET['ah_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$msg = sanitize_text_field( wp_unslash( $_GET['ah_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			// Bonus-Hinweis darf neben dem Popup stehen; Erfolgsbanner ersetzen Popups.
			self::echo_banner( $has_popup ? 'info' : 'ok', esc_html( $msg ) );
		}
		if ( isset( $_GET['ah_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$err = sanitize_text_field( wp_unslash( $_GET['ah_err'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			self::echo_banner( 'warn', esc_html( $err ), 'alert' );
		}
	}

	/**
	 * Komplettes Tippspiel mit Seitennavigation (Konto-Endpoint oder Shortcode).
	 */
	private static function render_app() {
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base = self::base_url();
		$uid  = get_current_user_id();
		$view = self::normalize_view( $view, $uid );

		$is_embed = '' !== self::$base_override;
		echo '<div class="ah-hwm27' . ( $is_embed ? ' ah-hwm27-embed' : '' ) . '" data-ah-ajax="1" data-ah-base="' . esc_url( $base ) . '">';
		if ( $is_embed ) {
			echo '<div class="ah-embed-bar">';
			echo self::embed_logo_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<aside id="ah-hwm27-nav" aria-label="' . esc_attr__( 'Tippspiel Navigation', 'ah-hwm27' ) . '">';
			self::render_side_nav( $uid, $base, $view );
			echo '</aside>';
			echo self::embed_shop_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo self::embed_burger_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
		}
		self::render_notices( $uid );

		echo '<div class="ah-hwm27-layout">';
		if ( ! $is_embed ) {
			echo '<aside id="ah-hwm27-nav" aria-label="' . esc_attr__( 'Tippspiel Navigation', 'ah-hwm27' ) . '">';
			self::render_side_nav( $uid, $base, $view );
			echo '</aside>';
		}

		echo '<div class="ah-shell' . ( 'start' === $view ? ' is-bare' : '' ) . '" data-ah-shell>';
		echo '<div id="ah-hwm27-panel">';
		self::render_panel( $uid, $base, $view );
		echo '</div>';
		echo '</div>';
		echo '</div>';
		self::maybe_render_flow_popup( $uid, $base );
		echo '</div>';
	}

	/**
	 * Banner mit Icon + lesbarem Textkörper (kein zerrissenes Flex-Markup).
	 *
	 * @param string $type ok|info|warn|error.
	 * @param string $html Inner HTML (bereits escaped).
	 * @param string $role ARIA role.
	 */
	private static function echo_banner( $type, $html, $role = 'status' ) {
		$type = in_array( $type, array( 'ok', 'info', 'warn', 'error' ), true ) ? $type : 'info';
		echo '<div class="ah-banner ' . esc_attr( $type ) . '" role="' . esc_attr( $role ) . '">';
		echo '<div class="ah-banner-body">' . $html . '</div>';
		echo '</div>';
	}

	/**
	 * Panel-Inhalt – auch für AJAX.
	 *
	 * @param int    $uid  User ID.
	 * @param string $base Base URL.
	 * @param string $view View slug.
	 */
	/**
	 * Bereiche mit eigenem Titelbild und ihre Ansichten.
	 *
	 * @return array<string,array{label:string,views:string[]}>
	 */
	public static function hero_areas() {
		return array(
			'gewinnspiel' => array(
				'label' => 'Gewinnspiel',
				'views' => array( 'start' ),
			),
			'tippspiel'   => array(
				'label' => 'Tippspiel',
				'views' => array( 'anleitung', 'anleitung-trikots', 'tippen', 'ergebnisse', 'rangliste' ),
			),
			'trikots'     => array(
				'label' => 'Team',
				'views' => array( 'mannschaften', 'einladen', 'teilnehmer' ),
			),
			'mehr'        => array(
				'label' => 'Mehr',
				'views' => array( 'anmeldung', 'bedingungen', 'admin' ),
			),
		);
	}

	/**
	 * @param string $view View slug.
	 * @param int    $uid  User ID.
	 */
	private static function view_title( $view, $uid ) {
		$titles = array(
			'start'             => 'Start',
			'anleitung'         => 'Wie es geht',
			'tippen'            => 'Tipps abgeben',
			'ergebnisse'        => 'Ergebnisse',
			'rangliste'         => 'Rangliste',
			'anleitung-trikots' => 'Wie es geht',
			'mannschaften'      => 'Team zusammenstellen',
			'einladen'          => 'Freunde einladen',
			'teilnehmer'        => 'Teilnehmende Mannschaften',
			'anmeldung'         => self::is_joined( $uid ) ? 'Meine Daten' : 'Mitmachen',
			'bedingungen'       => 'Teilnahmebedingungen',
			'admin'             => 'Verwaltung',
		);
		return $titles[ $view ] ?? 'Tippspiel';
	}

	/**
	 * Bereichsschlüssel für eine Ansicht, oder leer.
	 *
	 * @param string $view View slug.
	 */
	private static function hero_area_key_for_view( $view ) {
		foreach ( self::hero_areas() as $key => $area ) {
			if ( in_array( $view, $area['views'], true ) ) {
				return $key;
			}
		}
		return '';
	}

	/**
	 * @param string $view View slug.
	 */
	private static function hero_area_label( $view ) {
		$key = self::hero_area_key_for_view( $view );
		if ( '' === $key ) {
			return '';
		}
		$areas = self::hero_areas();
		return (string) ( $areas[ $key ]['label'] ?? '' );
	}

	/**
	 * Titelbild des Bereichs hat Vorrang. Hintergrundbild nur als Fallback
	 * (dünner Titelbalken), wenn für den Bereich kein Bild gesetzt ist.
	 *
	 * @param string $view View slug.
	 * @return array{id:int,band:bool}
	 */
	private static function hero_for_view( $view ) {
		$area_key = self::hero_area_key_for_view( $view );
		if ( '' !== $area_key ) {
			$area_id = self::hero_image_id( $area_key );
			if ( $area_id ) {
				return array( 'id' => $area_id, 'band' => false );
			}
		}
		$bg = self::hero_image_id( 'hintergrund' );
		if ( $bg ) {
			return array( 'id' => $bg, 'band' => true );
		}
		return array( 'id' => 0, 'band' => false );
	}

	/**
	 * Titelbild des Bereichs mit Seitentitel. Ohne Bild: keine Ausgabe.
	 *
	 * @param string $view View slug.
	 * @param int    $uid  User ID.
	 */
	private static function render_hero( $view, $uid ) {
		$hero = self::hero_for_view( $view );
		if ( empty( $hero['id'] ) ) {
			return;
		}
		echo '<header class="ah-hero' . ( ! empty( $hero['band'] ) ? ' ah-hero--band' : '' ) . '">';
		echo wp_get_attachment_image( (int) $hero['id'], 'large', false, array( 'class' => 'ah-hero-img', 'alt' => '', 'loading' => 'eager', 'sizes' => '(max-width: 960px) 100vw, 820px' ) );
		$eyebrow = ( 'start' === $view )
			? array( 'text' => '', 'sentence' => false )
			: self::hero_eyebrow( $view );
		echo '<div class="ah-hero-text">';
		if ( '' !== $eyebrow['text'] ) {
			$class = 'ah-hero-area' . ( ! empty( $eyebrow['sentence'] ) ? ' ah-hero-area--sentence' : '' );
			echo '<span class="' . esc_attr( $class ) . '">' . esc_html( $eyebrow['text'] ) . '</span>';
		}
		echo '<h2 class="ah-hero-title">' . esc_html( self::view_title( $view, $uid ) ) . '</h2></div>';
		echo '</header>';
	}

	/**
	 * Übertitel im Hero (Bereichsname oder seitenbezogener Claim).
	 *
	 * @param string $view View slug.
	 * @return array{text:string,sentence:bool}
	 */
	private static function hero_eyebrow( $view ) {
		if ( 'mannschaften' === $view ) {
			return array(
				'text'     => 'Ab ' . self::SHIP_MIN . ' Mitspielern gibt’s Trikots fürs ganze Team.',
				'sentence' => true,
			);
		}
		$label = self::hero_area_label( $view );
		return array(
			'text'     => $label,
			'sentence' => false,
		);
	}

	private static function render_panel( $uid, $base, $view ) {
		self::render_hero( $view, $uid );
		switch ( $view ) {
			case 'start':
				self::render_start( $uid, $base );
				break;
			case 'anleitung':
				self::render_howto_tips( $uid, $base );
				break;
			case 'anleitung-trikots':
				self::render_howto_jerseys( $uid, $base );
				break;
			case 'anmeldung':
				self::render_join( $uid );
				break;
			case 'tippen':
				self::render_tips( $uid );
				break;
			case 'ergebnisse':
				self::render_results( $uid );
				break;
			case 'rangliste':
				self::render_rank();
				break;
			case 'mannschaften':
				self::render_teams( $uid, $base );
				break;
			case 'einladen':
				self::render_invite( $uid, $base );
				break;
			case 'teilnehmer':
				self::render_participating_teams();
				break;
			case 'bedingungen':
				self::render_terms();
				break;
			case 'admin':
				if ( self::can_manage() ) {
					self::render_admin();
				} else {
					self::echo_banner( 'warn', esc_html__( 'Dieser Bereich ist nur für die Shop-Verwaltung.', 'ah-hwm27' ), 'alert' );
					echo '<p><a class="ah-btn secondary" href="' . esc_url( $base ) . '">Zur Übersicht</a></p>';
				}
				break;
			default:
				if ( self::is_joined( $uid ) ) {
					self::render_tips( $uid );
				} else {
					self::render_join( $uid );
				}
		}
	}

	/**
	 * AJAX: Tippspiel-View ohne Seitenreload laden.
	 */
	public static function ajax_view() {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => 'not_logged_in' ), 401 );
		}
		check_ajax_referer( self::NONCE, 'nonce' );

		$view = isset( $_POST['view'] ) ? sanitize_key( wp_unslash( $_POST['view'] ) ) : '';
		$goal = isset( $_POST['goal'] ) ? sanitize_key( wp_unslash( $_POST['goal'] ) ) : '';
		$tab  = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';

		// Bestehende Renderer lesen $_GET.
		$_GET['view'] = $view;
		if ( '' !== $goal ) {
			$_GET['goal'] = $goal;
		} else {
			unset( $_GET['goal'] );
		}
		if ( '' !== $tab ) {
			$_GET['tab'] = $tab;
		} else {
			unset( $_GET['tab'] );
		}

		$embed = isset( $_POST['base'] ) ? self::clean_own_url( wp_unslash( $_POST['base'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$acct  = self::clean_own_url( wc_get_account_endpoint_url( self::ENDPOINT ) );
		if ( '' !== $embed && $embed !== $acct ) {
			self::$base_override   = $embed;
			self::$return_override = $embed;
		}

		$uid  = get_current_user_id();
		$view = self::normalize_view( $view, $uid );
		$base = self::base_url();

		ob_start();
		self::render_side_nav( $uid, $base, $view );
		$nav = ob_get_clean();

		ob_start();
		self::render_panel( $uid, $base, $view );
		$html = ob_get_clean();

		$url_args = array( 'view' => $view );
		if ( '' !== $goal ) {
			$url_args['goal'] = $goal;
		}
		if ( '' !== $tab && 'rangliste' === $view ) {
			$url_args['tab'] = $tab;
		}

		wp_send_json_success(
			array(
				'nav'  => $nav,
				'html' => $html,
				'view' => $view,
				'url'  => add_query_arg( $url_args, $base ),
			)
		);
	}

	/**
	 * Alias-Views auflösen.
	 *
	 * @param string $view View slug.
	 * @param int    $uid  User ID.
	 */
	private static function normalize_view( $view, $uid ) {
		$fallback = 'start';
		if ( '' === $view || 'uebersicht' === $view || 'tippspiel' === $view || 'gewinnspiel' === $view ) {
			return $fallback;
		}
		if ( 'trikots' === $view ) {
			return 'anleitung-trikots';
		}
		if ( 'einladen' === $view ) {
			return 'mannschaften';
		}
		if ( 'rangliste' === $view && isset( $_GET['tab'] ) && 'verein' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return 'teilnehmer';
		}
		$allowed = array( 'start', 'anleitung', 'anleitung-trikots', 'anmeldung', 'tippen', 'ergebnisse', 'rangliste', 'mannschaften', 'einladen', 'teilnehmer', 'bedingungen', 'admin' );
		return in_array( $view, $allowed, true ) ? $view : $fallback;
	}

	/**
	 * Haupt-Tab-Gruppe für die aktuelle View.
	 *
	 * @param string $view View slug.
	 */
	private static function main_nav_key( $view ) {
		if ( in_array( $view, array( 'mannschaften', 'trikots' ), true ) ) {
			return 'trikots';
		}
		if ( 'admin' === $view ) {
			return 'admin';
		}
		return 'tippspiel';
	}

	/**
	 * @param string $base   Base URL.
	 * @param string $target Target view for the link.
	 * @param string $label  Label.
	 * @param string $main   Active main key.
	 * @param string $key    Main key this tab represents (defaults to $target).
	 */
	private static function main_tab( $base, $target, $label, $main, $key = '' ) {
		$key    = '' !== $key ? $key : $target;
		$active = ( $main === $key );
		printf(
			'<li class="%1$s"><a class="%2$s" href="%3$s" data-ah-main="%4$s"%5$s>%6$s</a></li>',
			esc_attr( $active ? 'is-active' : '' ),
			esc_attr( $active ? 'active' : '' ),
			esc_url( add_query_arg( 'view', $target, $base ) ),
			esc_attr( $key ),
			$active ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}

	private static function tab( $base, $view, $label, $current ) {
		$url    = add_query_arg( 'view', $view, $base );
		$active = ( $current === $view );
		printf(
			'<li class="%1$s"><a class="%2$s" href="%3$s"%4$s>%5$s</a></li>',
			esc_attr( $active ? 'is-active' : '' ),
			esc_attr( $active ? 'active' : '' ),
			esc_url( $url ),
			$active ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}

	private static function render_tippspiel_subnav( $base, $view, $uid ) {
		echo '<nav class="ah-tabs ah-subtabs" aria-label="Tippspiel Unterbereiche"><ul>';
		self::tab( $base, 'tippen', 'Tippen', $view );
		self::tab( $base, 'ergebnisse', 'Ergebnisse', $view );
		self::tab( $base, 'rangliste', 'Rangliste', $view );
		self::tab(
			$base,
			'anmeldung',
			self::is_joined( $uid ) ? 'Meine Daten' : ( self::is_pending( $uid ) ? 'Bestätigen' : 'Mitmachen' ),
			$view
		);
		echo '</ul></nav>';
	}

	private static function render_trikots_subnav( $base, $view ) {
		echo '<nav class="ah-tabs ah-subtabs" aria-label="Trikots Unterbereiche"><ul>';
		self::tab( $base, 'mannschaften', 'Mannschaften', $view );
		echo '</ul></nav>';
	}

	private static function action_url() {
		return admin_url( 'admin-post.php' );
	}

	/**
	 * Ziel für Tippspiel-Links: Konto-Endpoint oder die Seite mit dem Shortcode.
	 */
	public static function base_url() {
		if ( '' !== self::$base_override ) {
			return self::$base_override;
		}
		return function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( self::ENDPOINT ) : home_url( '/' );
	}

	/**
	 * Ziel nach dem Absenden eines Formulars (bleibt auf der eingebetteten Seite).
	 */
	public static function return_url() {
		return '' !== self::$return_override ? self::$return_override : self::base_url();
	}

	private static function return_field() {
		echo '<input type="hidden" name="ah_return" value="' . esc_url( self::return_url() ) . '" />';
	}

	/**
	 * Nur URLs dieser Website, ohne Tippspiel-Statusparameter.
	 *
	 * @param string $url URL.
	 */
	private static function clean_own_url( $url ) {
		$url = esc_url_raw( (string) $url );
		if ( '' === $url || wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return '';
		}
		return remove_query_arg( array( 'view', 'tab', 'goal', 'ah_msg', 'ah_err', 'ah_popup' ), $url );
	}

	/**
	 * Feste Leiste der Shortcode-Seite: Logo mittig, Burger nur im Markup für schmale Fenster.
	 *
	 * @param bool $with_burger Burger-Button ausgeben.
	 * @return string
	 */
	private static function embed_logo_html() {
		$logo_id = (int) get_option( 'site_logo' );
		if ( $logo_id <= 0 ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
		}
		$logo = '';
		if ( $logo_id > 0 ) {
			$logo = wp_get_attachment_image(
				$logo_id,
				'medium',
				false,
				array(
					'class' => 'ah-embed-logo-img',
					'alt'   => get_bloginfo( 'name' ),
				)
			);
		}
		if ( '' === $logo ) {
			$logo = '<span class="ah-embed-logo-text">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
		}
		return '<a class="ah-embed-logo" href="' . esc_url( home_url( '/' ) ) . '">' . $logo . '</a>';
	}

	private static function embed_burger_html() {
		return '<button type="button" class="ah-embed-burger" aria-expanded="false" aria-controls="ah-hwm27-nav">'
			. '<span class="ah-burger" aria-hidden="true"><i></i><i></i><i></i></span>'
			. '<span class="screen-reader-text">Menü</span></button>';
	}

	private static function embed_shop_url() {
		$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		if ( ! is_string( $shop ) || '' === $shop ) {
			$shop = home_url( '/' );
		}
		return $shop;
	}

	private static function embed_shop_html() {
		return '<a class="ah-embed-shop" href="' . esc_url( self::embed_shop_url() ) . '">Zurück zum Shop</a>';
	}

	/**
	 * Feste Leiste der Shortcode-Seite: Logo mittig, Burger nur im Markup für schmale Fenster.
	 *
	 * @param bool $with_burger Burger-Button ausgeben.
	 * @return string
	 */
	private static function embed_bar_html( $with_burger ) {
		$html  = '<div class="ah-embed-bar">';
		$html .= self::embed_logo_html();
		$html .= self::embed_shop_html();
		if ( $with_burger ) {
			$html .= self::embed_burger_html();
		}
		$html .= '</div>';
		return $html;
	}

	/**
	 * Linke Inhaltsverzeichnis-Navigation.
	 *
	 * @param int    $uid  User ID.
	 * @param string $base Base URL.
	 * @param string $view Active view.
	 */
	public static function render_side_nav( $uid, $base, $view ) {
		$menu_items = array(
			array( 'start', 'Start', 'home' ),
			array( 'tippen', 'Tipps abgeben', 'pencil' ),
			array( 'mannschaften', 'Mannschaft erstellen (optional)', 'users' ),
			array( 'ergebnisse', 'Ergebnisse', 'check' ),
			array( 'rangliste', 'Rangliste', 'trophy' ),
			array( 'teilnehmer', 'Teilnehmende Mannschaften', 'list' ),
		);

		echo '<button type="button" class="ah-toc-toggle" aria-expanded="false" aria-controls="ah-toc-body">';
		echo '<span class="ah-toc-toggle-text">Gewinnspiel Menü</span>';
		echo '<svg class="ah-toc-chevron" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		echo '<span class="screen-reader-text"> – Inhaltsverzeichnis öffnen</span></button>';
		echo '<div class="ah-toc-body" id="ah-toc-body">';

		echo '<div class="ah-toc-group">';
		echo '<p class="ah-toc-title">Menü</p>';
		echo '<ul class="ah-toc">';
		foreach ( $menu_items as $item ) {
			echo '<li>';
			self::toc_anchor( $base, $item[0], $item[1], $view, $item[2] );
			echo '</li>';
		}
		echo '</ul></div>';

		$embed_nav = '' !== self::$base_override;
		echo '<div class="ah-toc-group">';
		if ( $embed_nav ) {
			echo '<ul class="ah-toc"><li>';
			echo '<button type="button" class="ah-toc-parent"><span>Mehr</span></button>';
			echo '<ul class="ah-toc-sub">';
		} else {
			echo '<p class="ah-toc-title">Mehr</p>';
			echo '<ul class="ah-toc">';
		}
		echo '<li>';
		self::toc_anchor( $base, 'anmeldung', self::is_joined( $uid ) ? 'Meine Daten' : 'Mitmachen', $view, 'user' );
		echo '</li><li>';
		self::toc_anchor( $base, 'bedingungen', 'Teilnahmebedingungen', $view, 'file' );
		echo '</li>';
		if ( self::can_manage() ) {
			echo '<li>';
			self::toc_anchor( $base, 'admin', 'Verwaltung', $view, 'sliders' );
			echo '</li>';
		}
		if ( $embed_nav ) {
			echo '</ul></li></ul></div>';
			echo '<div class="ah-toc-group ah-toc-shop"><ul class="ah-toc"><li>';
			echo '<a href="' . esc_url( self::embed_shop_url() ) . '">Zurück zum Shop</a>';
			echo '</li></ul></div>';
		} else {
			echo '</ul></div>';
		}
		echo '</div>';
	}

	/**
	 * @param string   $base       Base URL.
	 * @param string   $target     View slug for href.
	 * @param string   $label      Label.
	 * @param string   $current    Current view.
	 * @param string   $icon       Icon name.
	 * @param string[] $active_for Views that mark this link active.
	 */
	private static function toc_anchor( $base, $target, $label, $current, $icon = '', $active_for = array() ) {
		$active_for = $active_for ? $active_for : array( $target );
		$active     = in_array( $current, $active_for, true );
		printf(
			'<a class="%1$s" href="%2$s" data-ah-view="%3$s"%4$s>%5$s<span>%6$s</span></a>',
			esc_attr( $active ? 'is-active' : '' ),
			esc_url( add_query_arg( 'view', $target, $base ) ),
			esc_attr( implode( ' ', $active_for ) ),
			$active ? ' aria-current="page"' : '',
			'' !== $icon ? self::icon( $icon ) : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $label )
		);
	}

	/**
	 * Inline-Icon (Strich, currentColor).
	 *
	 * @param string $name Icon name.
	 */
	private static function icon( $name ) {
		$paths = array(
			'home'      => '<path d="m3 10 9-7 9 7"/><path d="M5 10v10a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V10"/>',
			'help'      => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
			'pencil'    => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
			'check'     => '<path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
			'trophy'    => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0Z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
			'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
			'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
			'list'      => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
			'user'      => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
			'file'      => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
			'sliders'   => '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
			'target'    => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
			'shirt'     => '<path d="M20.4 6.6 16 4a4 4 0 0 1-8 0L3.6 6.6a1 1 0 0 0-.5 1.2l1.4 3.5a1 1 0 0 0 1 .6H7v8a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-8h1.5a1 1 0 0 0 1-.6l1.4-3.5a1 1 0 0 0-.5-1.2Z"/>',
			'share'     => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
			'link'      => '<path d="M10 13a5 5 0 0 0 7.5.5l2-2a5 5 0 0 0-7.1-7.1l-1.2 1.2"/><path d="M14 11a5 5 0 0 0-7.5-.5l-2 2a5 5 0 0 0 7.1 7.1l1.2-1.2"/>',
			'copy'      => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
			'mail'      => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 7L2 7"/>',
			'whatsapp'  => '<path d="M20.5 11.6A8.5 8.5 0 0 1 7.1 19.2L3.5 20.5l1.4-3.5A8.5 8.5 0 1 1 20.5 11.6Z"/><path d="M9.2 9.8c.3-.6.5-.6.8-.6h.6c.2 0 .4 0 .5.4l.8 2c.1.2 0 .4-.1.6l-.4.5c-.1.1-.2.3 0 .5.3.5 1 1.4 2 2 .7.4 1 .3 1.3.2l1-.5c.2-.1.4 0 .5.1l1.6 1c.2.1.3.3.2.5-.3.9-1.5 1.5-2.3 1.4-2.2-.2-5.4-2-7-4.8-1-1.6-1.2-2.8-1.1-3.5.1-.7.8-1.6 1.5-1.8Z"/>',
			'arrow-right' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg class="ah-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Onboarding-Schritte in der Shell-Card unter dem Hero.
	 */
	public static function render_onboarding_steps( $uid, $base ) {
		if ( self::is_joined( $uid ) ) {
			return;
		}

		$pending     = self::is_pending( $uid );
		$name        = self::account_display_name( $uid );
		$email       = self::account_email( $uid );
		$team        = self::account_team( $uid );
		$team_n      = '' !== $team ? self::team_count( $team ) : 0;
		$account_url = self::account_edit_url();
		$join_url    = add_query_arg( 'view', 'anmeldung', $base );
		$goal        = isset( $_GET['goal'] ) ? sanitize_key( wp_unslash( $_GET['goal'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $goal, array( 'tipper', 'team' ), true ) ) {
			return;
		}

		$has_name  = '' !== $name;
		$has_email = '' !== $email;
		$has_team  = '' !== $team;
		$data_ok   = $has_name && $has_email;
		$is_in     = false;

		$steps   = array();
		$steps[] = array(
			'title' => 'Deine fehlenden Daten',
			'done'  => $data_ok,
			'desc'  => '',
			'kind'  => 'missing',
		);

		$join_step = array(
			'title' => 'Tippspiel mitmachen',
			'done'  => $is_in,
			'desc'  => $pending
				? 'Anmeldung gespeichert – bitte den Link in der Bestätigungsmail anklicken.'
				: 'Größe wählen, Geburtsdatum angeben und per E-Mail bestätigen.',
			'kind'  => 'join',
		);
		$team_step = array(
			'title' => 'Mannschaft eintragen',
			'done'  => $has_team,
			'desc'  => $has_team ? $team : 'Mannschaft suchen oder neuen Namen eintippen.',
			'kind'  => 'team',
		);

		if ( 'tipper' === $goal ) {
			$steps[] = $join_step;
			$steps[] = $team_step;
		} else {
			$steps[] = $team_step;
			$steps[] = $join_step;
		}

		echo '<section class="ah-section" id="ah-onboarding" aria-labelledby="ah-next-title">';
		echo '<h2 id="ah-next-title">Deine nächsten Schritte</h2>';
		echo '<ol class="ah-timeline">';
		$i         = 0;
		$prev_done = true;
		foreach ( $steps as $step ) {
			++$i;
			$done     = ! empty( $step['done'] );
			$unlocked = $prev_done;
			$locked   = ! $unlocked;
			// Nur der erste offene + freigeschaltete Schritt ist ausgeklappt.
			$expanded = $unlocked && ! $done;
			$classes  = 'ah-timeline-step';
			if ( $done ) {
				$classes .= ' is-done';
			}
			if ( $locked ) {
				$classes .= ' is-locked';
			}
			if ( ! $expanded ) {
				$classes .= ' is-collapsed';
			}

			$state_label = $done ? 'Erledigt' : ( $locked ? 'Gesperrt' : 'Offen' );

			echo '<li class="' . esc_attr( $classes ) . '">';
			echo '<div class="ah-timeline-marker" aria-hidden="true">' . ( $done ? '✓' : esc_html( (string) $i ) ) . '</div>';
			echo '<div class="ah-timeline-card">';
			echo '<div class="ah-timeline-head"' . ( $done ? ' data-ah-toggle-step="1" role="button" tabindex="0" aria-expanded="false"' : '' ) . '>';
			echo '<strong>' . esc_html( $step['title'] ) . '</strong>';
			echo '<span class="ah-timeline-state">' . esc_html( $state_label ) . '</span></div>';
			echo '<div class="ah-timeline-body">';

			if ( 'missing' === $step['kind'] ) {
				echo '<ul class="ah-missing-list">';
				echo '<li><span class="ah-miss-label">Name</span><span class="ah-miss-value' . ( $has_name ? '' : ' is-empty' ) . '">' . esc_html( $has_name ? $name : 'fehlt noch' ) . '</span></li>';
				echo '<li><span class="ah-miss-label">E-Mail</span><span class="ah-miss-value' . ( $has_email ? '' : ' is-empty' ) . '">' . esc_html( $has_email ? $email : 'fehlt noch' ) . '</span></li>';
				echo '</ul>';
				echo '<div class="ah-row" style="margin-top:10px"><a class="ah-btn' . ( $data_ok ? ' secondary' : '' ) . '" href="' . esc_url( $account_url ) . '">Zu den Kontodetails</a></div>';
			} elseif ( 'team' === $step['kind'] ) {
				if ( $has_team ) {
					echo '<p>' . esc_html( $team ) . ' · ' . esc_html( self::people_label( $team_n ) ) . '</p>';
				} else {
					echo '<p>' . esc_html( $step['desc'] ) . '</p>';
				}
				if ( $unlocked ) {
					echo '<form method="post" action="' . esc_url( self::action_url() ) . '" style="margin-top:8px">';
					echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
					self::return_field();
					echo '<input type="hidden" name="ah_do" value="save_team" />';
					echo '<input type="hidden" name="ah_goal" value="' . esc_attr( $goal ) . '" />';
					wp_nonce_field( self::NONCE, 'ah_nonce' );
					echo '<div class="ah-field" style="margin-bottom:8px"><label for="ah-team-input">Mannschaft</label>';
					echo '<span class="ah-suggest" style="display:block;position:relative">';
					echo '<input type="text" name="ah_hwm27_team" id="ah-team-input" value="' . esc_attr( $team ) . '" autocomplete="off" placeholder="z. B. TuS Bünde" />';
					echo '<div class="ah-suggest-list" hidden></div></span></div>';
					echo '<div class="ah-row">';
					echo '<button class="ah-btn' . ( $has_team ? ' secondary' : '' ) . '" type="submit">' . esc_html( $has_team ? 'Mannschaft ändern' : 'Mannschaft speichern' ) . '</button>';
					if ( $has_team ) {
						echo '<a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'einladen', $base ) ) . '">Freunde einladen</a>';
					}
					echo '</div>';
					echo '</form>';
				}
			} else {
				echo '<p>' . esc_html( $step['desc'] ) . '</p>';
				if ( ! $is_in && $unlocked ) {
					$ready = ( 'tipper' === $goal ) ? $data_ok : ( $data_ok && $has_team );
					$label = $pending ? 'Zur Bestätigung' : 'Jetzt mitmachen';
					echo '<div class="ah-row" style="margin-top:10px">';
					if ( $ready || $pending ) {
						echo '<a class="ah-btn" href="' . esc_url( $join_url ) . '">' . esc_html( $label ) . '</a>';
					} else {
						echo '<span class="ah-btn" style="opacity:.45;pointer-events:none" aria-disabled="true">' . esc_html( $label ) . '</span>';
					}
					echo '</div>';
				} elseif ( $locked ) {
					echo '<p class="ah-muted" style="margin:0;font-size:.875rem">Zuerst den vorherigen Schritt erledigen.</p>';
				}
			}

			echo '</div></div></li>';
			$prev_done = $prev_done && $done;
		}
		echo '</ol></section>';
	}

	/**
	 * Fortschritts-Timeline analog FairFlock-Einrichtung.
	 *
	 * @param array{open:int,tipped:int,done:bool} $tips_prog Tip progress.
	 */
	private static function render_progress_timeline( $uid, $base, $account_url, $tips_prog ) {
		$name  = self::account_display_name( $uid );
		$email = self::account_email( $uid );
		$team  = self::account_team( $uid );
		$is_in = self::is_joined( $uid );

		$steps = array(
			array(
				'title' => 'Name im Konto',
				'desc'  => '' !== $name ? $name : 'Vor- und Nachname unter Kontodetails eintragen.',
				'done'  => '' !== $name,
				'links' => array(
					array( 'url' => $account_url, 'label' => 'Zu den Kontodetails', 'primary' => '' === $name ),
				),
			),
			array(
				'title' => 'E-Mail im Konto',
				'desc'  => '' !== $email ? $email : 'E-Mail-Adresse unter Kontodetails hinterlegen.',
				'done'  => '' !== $email,
				'links' => array(
					array( 'url' => $account_url, 'label' => 'Zu den Kontodetails', 'primary' => '' === $email ),
				),
			),
			array(
				'title' => 'Team zusammenstellen',
				'desc'  => '' !== $team ? $team : 'Mannschaft unter Kontodetails eintragen oder neu anlegen.',
				'done'  => '' !== $team,
				'links' => array(
					array(
						'url'     => $account_url,
						'label'   => '' !== $team ? 'Mannschaft ändern' : 'Mannschaft eintragen',
						'primary' => '' === $team,
					),
				),
			),
			array(
				'title' => 'Tippspiel-Anmeldung',
				'desc'  => $is_in
					? 'Du bist dabei. Trikotgröße und Teilnahme sind bestätigt.'
					: ( self::is_pending( $uid )
						? 'Anmeldung gespeichert – bitte den Link in der Bestätigungsmail anklicken.'
						: 'Größe wählen, Geburtsdatum angeben und per E-Mail bestätigen.' ),
				'done'  => $is_in,
				'links' => $is_in ? array() : array(
					array(
						'url'     => add_query_arg( 'view', 'anmeldung', $base ),
						'label'   => self::is_pending( $uid ) ? 'Zur Bestätigung' : 'Jetzt mitmachen',
						'primary' => ( '' !== $name && '' !== $email && '' !== $team ),
					),
				),
			),
		);

		if ( $is_in ) {
			$open   = (int) $tips_prog['open'];
			$tipped = (int) $tips_prog['tipped'];
			$steps[] = array(
				'title' => 'Bonusfragen',
				'desc'  => ! empty( $tips_prog['bonus'] )
					? 'Turniersieger und Halbfinalisten sind gesetzt.'
					: ( self::bonus_locked()
						? 'Bonusfragen sind geschlossen (nicht rechtzeitig beantwortet).'
						: 'Vor dem ersten Spiel: Turniersieger und 4 Halbfinalisten tippen.' ),
				'done'  => ! empty( $tips_prog['bonus'] ),
				'links' => array(
					array(
						'url'     => add_query_arg( 'view', 'tippen', $base ),
						'label'   => 'Zu den Bonusfragen',
						'primary' => empty( $tips_prog['bonus'] ) && ! self::bonus_locked(),
					),
				),
			);
			$steps[] = array(
				'title' => 'Offene Spiele tippen',
				'desc'  => $open > 0
					? ( $tipped . ' von ' . $open . ' offenen Spielen getippt (auch KO mit Platzhaltern).' )
					: 'Aktuell keine offenen Spiele – deine Punkte siehst du unter „Ergebnisse“.',
				'done'  => ( 0 === $open ) || ( $tipped >= $open ),
				'links' => array(
					array( 'url' => add_query_arg( 'view', 'tippen', $base ), 'label' => 'Zum Tippen', 'primary' => $open > 0 && $tipped < $open ),
				),
			);
		}

		$done_n = 0;
		foreach ( $steps as $step ) {
			if ( ! empty( $step['done'] ) ) {
				++$done_n;
			}
		}
		$total = count( $steps );
		$pct   = $total ? (int) round( $done_n / $total * 100 ) : 0;

		echo '<p class="ah-muted" style="margin:0 0 8px">' . esc_html( $done_n . ' von ' . $total . ' erledigt · ' . $pct . '%' ) . '</p>';
		echo '<div class="ah-bar" aria-hidden="true" style="margin:0 0 16px;height:8px;border-radius:999px;background:color-mix(in srgb,currentColor 10%,transparent);overflow:hidden"><i style="display:block;height:100%;width:' . esc_attr( (string) $pct ) . '%;background:currentColor;border-radius:999px;opacity:.85"></i></div>';
		echo '<ol class="ah-timeline">';
		$i = 0;
		foreach ( $steps as $step ) {
			++$i;
			$done = ! empty( $step['done'] );
			echo '<li class="ah-timeline-step' . ( $done ? ' is-done' : '' ) . '">';
			echo '<div class="ah-timeline-marker" aria-hidden="true">' . ( $done ? '✓' : esc_html( (string) $i ) ) . '</div>';
			echo '<div class="ah-timeline-card"><div class="ah-timeline-head"><strong>' . esc_html( $step['title'] ) . '</strong>';
			echo '<span class="ah-timeline-state">' . esc_html( $done ? 'Erledigt' : 'Offen' ) . '</span></div>';
			echo '<p>' . esc_html( $step['desc'] ) . '</p>';
			if ( ! empty( $step['links'] ) ) {
				echo '<div class="ah-row">';
				foreach ( $step['links'] as $link ) {
					$cls = ! empty( $link['primary'] ) ? 'ah-btn button' : 'ah-btn secondary';
					echo '<a class="' . esc_attr( $cls ) . '" href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a>';
				}
				echo '</div>';
			}
			echo '</div></li>';
		}
		echo '</ol>';
	}

	/**
	 * @return array{open:int,tipped:int,done:bool}
	 */
	public static function tips_progress( $uid ) {
		$tips   = get_user_meta( $uid, self::META_TIPS, true );
		$tips   = is_array( $tips ) ? $tips : array();
		$open   = 0;
		$tipped = 0;
		foreach ( self::sorted_matches() as $match ) {
			if ( self::match_locked( $match ) ) {
				continue;
			}
			++$open;
			$t = $tips[ $match['id'] ] ?? null;
			if ( is_array( $t ) && '' !== (string) ( $t['h'] ?? '' ) && '' !== (string) ( $t['a'] ?? '' ) ) {
				++$tipped;
			}
		}
		$bonus_ok   = self::bonus_tip_complete( $uid ) || self::bonus_locked();
		$matches_ok = ( 0 === $open ) || ( $tipped >= $open );
		return array(
			'open'   => $open,
			'tipped' => $tipped,
			'bonus'  => self::bonus_tip_complete( $uid ),
			'done'   => $matches_ok && $bonus_ok,
		);
	}

	/**
	 * Schritt-Karten für „Wie es geht“.
	 *
	 * @param array<int,array{title:string,text:string,done?:bool,action?:callable}> $steps Steps.
	 */
	private static function render_howto_steps( $steps ) {
		echo '<ol class="ah-steps">';
		$i = 0;
		foreach ( $steps as $step ) {
			++$i;
			$done = ! empty( $step['done'] );
			echo '<li class="ah-step' . ( $done ? ' is-done' : '' ) . '">';
			echo '<span class="ah-step-num" aria-hidden="true">' . ( $done ? '✓' : esc_html( (string) $i ) ) . '</span>';
			echo '<div class="ah-step-body"><strong>' . esc_html( $step['title'] ) . '</strong>';
			if ( $done ) {
				echo '<span class="screen-reader-text"> (erledigt)</span>';
			}
			echo '<p>' . esc_html( $step['text'] ) . '</p>';
			if ( ! empty( $step['action'] ) && is_callable( $step['action'] ) ) {
				echo '<div class="ah-step-actions">';
				call_user_func( $step['action'] );
				echo '</div>';
			}
			echo '</div></li>';
		}
		echo '</ol>';
	}

	/**
	 * Startseite: Gewinnspiel wählen.
	 *
	 * @param int    $uid  User ID.
	 * @param string $base Base URL.
	 */
	/**
	 * Titelbild-ID eines Bereichs aus dem Backend.
	 *
	 * @param string $area_key Hero-area key.
	 */
	private static function hero_image_id( $area_key ) {
		$heroes = get_option( self::OPT_HEROES, array() );
		$id     = is_array( $heroes ) ? absint( $heroes[ $area_key ] ?? 0 ) : 0;
		return ( $id && wp_attachment_is_image( $id ) ) ? $id : 0;
	}

	public static function render_start( $uid, $base ) {
		self::render_howto_tips( $uid, $base );
	}

	/**
	 * Bild oben auf einer Start-Card; ohne Backend-Bild kein Media-Block.
	 *
	 * @param string $area_key Hero-area key.
	 * @param string $alt      Alt text.
	 */
	private static function render_path_media( $area_key, $alt ) {
		$id = self::hero_image_id( $area_key );
		if ( ! $id ) {
			return;
		}
		echo '<div class="ah-path-media">';
		echo wp_get_attachment_image( $id, 'large', false, array( 'alt' => $alt, 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 100vw, 420px' ) );
		echo '</div>';
	}

	public static function render_howto_tips( $uid, $base ) {
		$joined     = self::is_joined( $uid );
		$pending    = self::is_pending( $uid );
		$prog       = $joined ? self::tips_progress( $uid ) : array( 'bonus' => false, 'open' => 0, 'tipped' => 0 );
		$team       = self::account_team( $uid );
		$team_n     = '' !== $team ? self::team_count( $team ) : 0;
		$bonus_ok   = $joined && ( ! empty( $prog['bonus'] ) || self::bonus_user_locked( $uid ) );
		$matches_ok = $joined && (
			( (int) $prog['open'] > 0 && (int) $prog['tipped'] >= (int) $prog['open'] )
			|| ( 0 === (int) $prog['open'] && ( (int) $prog['tipped'] > 0 || $bonus_ok ) )
		);
		$tips_done  = $bonus_ok && $matches_ok;
		$team_done  = ( '' !== $team && $team_n >= self::SHIP_MIN ) || self::user_skipped_team( $uid );
		// Nur der erste offene Schritt bekommt den CTA (durchklicken).
		$focus      = ! $joined ? 'join' : ( ! $tips_done ? 'tips' : ( ! $team_done ? 'team' : '' ) );

		echo '<div class="ah-card"><h2>Tippspiel – so geht’s</h2>';
		self::render_howto_steps(
			array(
				array(
					'title'  => 'Anmelden und bestätigen',
					'text'   => 'Trikotgröße wählen, Teilnahmebedingungen annehmen und den Link in der Bestätigungsmail anklicken.',
					'done'   => $joined,
					'action' => ( 'join' === $focus )
						? static function () use ( $base, $pending ) {
							echo '<div class="ah-row">';
							echo '<a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'anmeldung', $base ) ) . '">' . esc_html( $pending ? 'Zur Bestätigung' : 'Jetzt mitmachen' ) . '</a>';
							echo '</div>';
						}
						: null,
				),
				array(
					'title'  => 'Spiele tippen',
					'text'   => 'Bonusfragen (Turniersieger + 4 Halbfinalisten) und alle Spiele tippen. Tipps und Bonus bleiben bis 5 Minuten vor dem jeweiligen Anpfiff bzw. dem ersten Spiel änderbar.',
					'done'   => $tips_done,
					'action' => ( 'tips' === $focus )
						? static function () use ( $base ) {
							echo '<div class="ah-row">';
							echo '<a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'tippen', $base ) ) . '">Tipps abgeben</a>';
							echo '</div>';
						}
						: null,
				),
				array(
					'title'  => 'Mannschaft erstellen (optional) und Trikots gewinnen',
					'text'   => 'Verein eintragen, Mitspieler einladen und ab ' . self::SHIP_MIN . ' bestätigten Teilnehmern Trikots fürs ganze Team holen – unabhängig von der Tipprangliste.',
					'done'   => $team_done,
					'action' => ( 'team' === $focus )
						? static function () use ( $base, $team, $uid ) {
							$skipped = self::user_skipped_team( $uid );
							echo '<div class="ah-row">';
							echo '<a class="ah-btn secondary" href="' . esc_url( add_query_arg( 'view', 'mannschaften', $base ) ) . '">' . esc_html( '' !== $team ? 'Zum Team' : 'Mannschaft erstellen' ) . '</a>';
							if ( '' === $team && ! $skipped ) {
								echo '<form method="post" action="' . esc_url( self::action_url() ) . '">';
								echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
								self::return_field();
								echo '<input type="hidden" name="ah_do" value="skip_team" />';
								wp_nonce_field( self::NONCE, 'ah_nonce' );
								echo '<button class="ah-btn secondary" type="submit">Ich möchte kein Team erstellen</button>';
								echo '</form>';
							}
							echo '</div>';
						}
						: null,
				),
				array(
					'title' => 'Punkte sammeln',
					'text'  => 'Nach jedem Spiel siehst du deine Punkte unter „Ergebnisse“ und deinen Platz in der Rangliste. Extra-Pakete gibt’s für die Top Tipper.',
				),
			)
		);

		echo '<h3 class="ah-subhead">Punkte</h3>';
		echo '<table class="ah-points-table"><thead><tr><th>Trefferart</th><th>Beispiel (Tipp vs. Ergebnis)</th><th>Punkte</th></tr></thead><tbody>';
		echo '<tr><td>Exaktes Ergebnis</td><td>Tipp 21:19, Ergebnis 21:19</td><td>4 Punkte</td></tr>';
		echo '<tr><td>Richtige Tordifferenz (nur bei Sieg oder Niederlage)</td><td>Tipp 21:19, Ergebnis 24:22</td><td>3 Punkte</td></tr>';
		echo '<tr><td>Richtige Tendenz (inklusive Remis)</td><td>Tipp 21:19, Ergebnis 25:20</td><td>2 Punkte</td></tr>';
		echo '<tr><td>Falsch</td><td>Tipp 21:19, Ergebnis 18:22</td><td>0 Punkte</td></tr>';
		echo '<tr><td>' . self::double_pill() . '</td><td>Markierte Spiele</td><td>doppelte Punkte</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<tr><td>Turniersieger</td><td>Bonusfrage</td><td>' . esc_html( (string) self::BONUS_WINNER_PTS ) . ' Punkte</td></tr>';
		echo '<tr><td>Halbfinalist</td><td>Bonusfrage, je Team</td><td>' . esc_html( (string) self::BONUS_SEMI_PTS ) . ' Punkte</td></tr>';
		echo '</tbody></table>';
		echo '<p class="ah-howto-note">Hinweis: Ein Unentschieden zählt als Tendenz (2 Punkte). Ein exaktes Unentschieden zählt als Ergebnis (4 Punkte). Die Tordifferenz gibt es nur bei Sieg oder Niederlage.</p>';

		echo '<p class="ah-howto-note"><strong>Gewinn:</strong> Extra-Pakete für die besten ' . esc_html( (string) self::TOP_TIPPERS ) . ' Tipper.</p>';

		if ( $joined ) {
			echo '<div class="ah-row">';
			echo '<a class="ah-btn secondary" href="' . esc_url( add_query_arg( 'view', 'rangliste', $base ) ) . '">Zur Rangliste</a>';
			echo '</div>';
		}
		echo '</div>';
	}

	public static function render_howto_jerseys( $uid, $base ) {
		// Deep-Link „anleitung-trikots“: gleiche Start-Anleitung (Team-Schritt ist dort integriert).
		self::render_howto_tips( $uid, $base );
	}

	public static function render_teams( $uid, $base ) {
		$teams = self::suggested_teams();
		$my    = self::account_team( $uid );
		echo '<div class="ah-card"><h2>Team zusammenstellen</h2>';
		echo '<p class="ah-muted">Verein eintragen, Mitspieler einladen – unabhängig von der Tipprangliste.</p>';

		if ( '' !== $my ) {
			$team_n = self::team_count( $my );
			$lead   = self::team_lead_name( $my );
			echo '<div class="ah-meta-box"><ul class="ah-facts">';
			echo '<li><span class="ah-fact-label">Mannschaft</span><span class="ah-fact-value">' . esc_html( $my ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Teamlead</span><span class="ah-fact-value">' . esc_html( '' !== $lead ? $lead : 'noch nicht eingetragen' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Mitspieler</span><span class="ah-fact-value">' . esc_html( self::people_label( $team_n ) ) . ' / ' . esc_html( (string) self::SHIP_MIN ) . '</span></li>';
			echo '</ul></div>';
			if ( '' === $lead ) {
				self::render_claim_lead_form( $uid );
			}
			if ( self::invite_share_data( $uid, $base ) ) {
				echo '<h3 class="ah-subhead">Freunde einladen</h3>';
				echo '<div class="ah-row">';
				self::render_invite_share( $uid, $base, 'Freunde einladen' );
				echo '</div>';
			}
		} else {
			echo '<form method="post" action="' . esc_url( self::action_url() ) . '" data-ah-team-form data-ah-teams="' . esc_attr( implode( "\n", $teams ) ) . '">';
			echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
			self::return_field();
			echo '<input type="hidden" name="ah_do" value="save_team" />';
			wp_nonce_field( self::NONCE, 'ah_nonce' );
			echo '<div class="ah-field"><label for="ah-team-input">Deine Mannschaft</label>';
			echo '<span class="ah-suggest" style="display:block;position:relative">';
			echo '<input type="text" name="ah_hwm27_team" id="ah-team-input" value="' . esc_attr( $my ) . '" autocomplete="off" placeholder="z. B. TuS Bünde" />';
			echo '<div class="ah-suggest-list" hidden></div></span>';
			echo '<span class="description">Bestehende Mannschaft wählen oder einen neuen Namen eintippen.</span></div>';
			self::render_lead_part();
			echo '<div class="ah-row">';
			echo '<button class="ah-btn" type="submit">Mannschaft eintragen</button>';
			echo '</div>';
			echo '</form>';
		}

		self::render_joined_people( $uid );
		echo '</div>';
	}

	/**
	 * Bestätigte Mitspieler, Spielername und Mannschaft. Keine E-Mail, kein voller Name.
	 *
	 * @param int $uid Current user.
	 */
	private static function render_joined_people( $uid ) {
		$my_team = self::account_team( $uid );
		echo '<h3 class="ah-subhead">Wer schon dabei ist</h3>';
		if ( '' === $my_team ) {
			echo '<p class="ah-muted">Trage zuerst deine Mannschaft ein – dann siehst du hier deine Mitspieler.</p>';
			return;
		}

		$rows = array();
		foreach ( self::joined_users_sorted() as $id ) {
			$profile = self::get_profile( $id );
			$team    = self::normalize_team( $profile['team'] ?? '' );
			if ( '' === $team || 0 !== strcasecmp( $team, $my_team ) ) {
				continue;
			}
			$nick = trim( (string) ( $profile['nickname'] ?? '' ) );
			if ( '' === $nick ) {
				$nick = trim( (string) ( $profile['name'] ?? '' ) );
			}
			if ( '' === $nick ) {
				$nick = 'Mitspieler';
			}
			$rows[] = array(
				'name' => $nick,
				'you'  => (int) $id === (int) $uid,
				'lead' => self::team_lead_id( $team ) === (int) $id,
			);
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return strcasecmp( (string) $a['name'], (string) $b['name'] );
			}
		);

		if ( ! $rows ) {
			echo '<p class="ah-muted">In deiner Mannschaft ist noch niemand bestätigt.</p>';
			return;
		}
		echo '<table><thead><tr><th>Spielername</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$marks = array();
			if ( $row['lead'] ) {
				$marks[] = 'Teamlead';
			}
			if ( $row['you'] ) {
				$marks[] = 'Du';
			}
			$label = $row['name'];
			if ( $marks ) {
				$label .= ' · ' . implode( ' · ', $marks );
			}
			echo '<tr><td>' . esc_html( $label ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Einladungs-URL und -text für Share-Aktionen.
	 *
	 * @param int    $uid  User ID.
	 * @param string $base Tippspiel-URL.
	 * @return array{team:string,url:string,text:string}|null
	 */
	private static function invite_share_data( $uid, $base ) {
		$team = self::account_team( $uid );
		if ( '' === $team ) {
			return null;
		}
		$url  = $base;
		$text = "Ich habe ein Team zur Handball Heim-WM erstellt: " . $team . ".\nKomm mit zum Tippspiel!\n\n"
			. "Gewinnmöglichkeiten:\n"
			. "• Top Tipper: Extra-Pakete für die besten " . (string) self::TOP_TIPPERS . " Tipper\n"
			. "• Mannschaft: Ab " . (string) self::SHIP_MIN . " Mitspielern Trikots fürs ganze Team\n\n"
			. "Hier mitmachen: " . $url;
		return array(
			'team' => $team,
			'url'  => $url,
			'text' => $text,
		);
	}

	/**
	 * Teilen-Button mit Dropdown: Link, WhatsApp, E-Mail.
	 *
	 * @param int    $uid   User ID.
	 * @param string $base  Tippspiel-URL.
	 * @param string $label Button-Label.
	 */
	private static function render_invite_share( $uid, $base, $label = 'Freunde einladen' ) {
		$data = self::invite_share_data( $uid, $base );
		if ( ! $data ) {
			echo '<a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'mannschaften', $base ) ) . '">Team zusammenstellen</a>';
			return;
		}
		$mail_subject = 'HEIM WM 27 Tippspiel – mit ' . $data['team'];
		$wa_url       = 'https://wa.me/?text=' . rawurlencode( $data['text'] );
		$mail_url     = 'mailto:?subject=' . rawurlencode( $mail_subject ) . '&body=' . rawurlencode( $data['text'] );

		echo '<div class="ah-share" data-ah-share>';
		echo '<button type="button" class="ah-btn ah-share-toggle" aria-expanded="false" aria-haspopup="menu">';
		echo self::icon( 'share' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<span>' . esc_html( $label ) . '</span></button>';
		echo '<div class="ah-share-menu" role="menu" hidden>';
		echo '<button type="button" class="ah-share-item" role="menuitem" data-ah-copy-text="' . esc_attr( $data['url'] ) . '">';
		echo self::icon( 'link' ) . '<span>Link kopieren</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<button type="button" class="ah-share-item" role="menuitem" data-ah-copy-text="' . esc_attr( $data['text'] ) . '">';
		echo self::icon( 'copy' ) . '<span>Nachricht kopieren</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<button type="button" class="ah-share-item" role="menuitem" data-ah-share-url="' . esc_url( $wa_url ) . '">';
		echo self::icon( 'whatsapp' ) . '<span>Auf WhatsApp teilen</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<button type="button" class="ah-share-item" role="menuitem" data-ah-share-url="' . esc_url( $mail_url ) . '">';
		echo self::icon( 'mail' ) . '<span>Per E-Mail versenden</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div></div>';
	}

	/**
	 * Freunde einladen – Share-Menü.
	 */
	public static function render_invite( $uid, $base ) {
		$team   = self::account_team( $uid );
		$team_n = '' !== $team ? self::team_count( $team ) : 0;
		echo '<div class="ah-card"><h2>Freunde einladen</h2>';
		echo '<p class="ah-muted">Je mehr Mitspieler aus deiner Mannschaft mitmachen, desto näher rückt das Trikot-Kontingent (ab ' . esc_html( (string) self::SHIP_MIN ) . ').</p>';
		if ( '' === $team ) {
			self::echo_banner( 'info', 'Trage zuerst unter „Team zusammenstellen“ dein Team ein.' );
			echo '<p><a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'mannschaften', $base ) ) . '">Team zusammenstellen</a></p></div>';
			return;
		}
		echo '<div class="ah-meta-box"><ul class="ah-facts">';
		echo '<li><span class="ah-fact-label">Mannschaft</span><span class="ah-fact-value">' . esc_html( $team ) . '</span></li>';
		echo '<li><span class="ah-fact-label">Mitspieler</span><span class="ah-fact-value">' . esc_html( self::people_label( $team_n ) ) . ' / ' . esc_html( (string) self::SHIP_MIN ) . '</span></li>';
		echo '</ul></div>';
		echo '<div class="ah-row">';
		self::render_invite_share( $uid, $base, 'Freunde einladen' );
		echo '</div></div>';
	}

	/**
	 * Standardtexte für Übergabe-Popups (nach Tipps / nach Anmeldung).
	 *
	 * @return array{after_tips:array<string,string>,after_join:array<string,string>}
	 */
	public static function default_popup_copy() {
		return array(
			'after_tips' => array(
				'title'         => 'Erfolgreich, du bist dabei!',
				'text'          => 'Deine Tipps sind gespeichert. Du nimmst am Tippspiel teil.',
				'team_text'     => 'Optional: Erstelle jetzt eine Mannschaft. Ab ' . (string) self::SHIP_MIN . ' bestätigten Mitspielern bekommt euer Team kostenlose Trikots.',
				'winners_text'  => 'Gewinner werden per E-Mail benachrichtigt.',
				'btn_primary'   => 'Mannschaft erstellen',
				'btn_secondary' => 'Schließen',
			),
			'after_join' => array(
				'title'         => 'Anmeldung bestätigt',
				'text'          => 'Alles klar – als Nächstes tippst du Spiele und Bonusfragen.',
				'team_text'     => '',
				'winners_text'  => 'Gewinner werden per E-Mail benachrichtigt.',
				'btn_primary'   => 'Tipps abgeben',
				'btn_secondary' => 'Später',
			),
		);
	}

	/**
	 * Popup-Texte aus Option oder Standard.
	 *
	 * @param string $key after_tips|after_join.
	 * @return array<string,string>
	 */
	public static function popup_copy( $key ) {
		$defaults = self::default_popup_copy();
		if ( ! isset( $defaults[ $key ] ) ) {
			return array();
		}
		$stored = get_option( self::OPT_POPUPS, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$block  = isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ? $stored[ $key ] : array();
		$out    = $defaults[ $key ];
		foreach ( $out as $field => $fallback ) {
			if ( isset( $block[ $field ] ) && is_string( $block[ $field ] ) && '' !== trim( $block[ $field ] ) ) {
				$out[ $field ] = sanitize_text_field( $block[ $field ] );
			}
		}
		return $out;
	}

	/**
	 * Übergabe-Dialog nach Tipps oder Anmeldung (per ?ah_popup=).
	 *
	 * @param int    $uid  User ID.
	 * @param string $base Tippspiel-URL.
	 */
	private static function maybe_render_flow_popup( $uid, $base ) {
		$key = isset( $_GET['ah_popup'] ) ? sanitize_key( wp_unslash( $_GET['ah_popup'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $key, array( 'after_tips', 'after_join' ), true ) ) {
			return;
		}
		$copy = self::popup_copy( $key );
		if ( ! $copy ) {
			return;
		}

		$primary_url   = $base;
		$primary_label = (string) ( $copy['btn_primary'] ?? '' );
		if ( 'after_tips' === $key ) {
			$team = self::account_team( $uid );
			$primary_url = add_query_arg( 'view', 'mannschaften', $base );
			if ( '' !== $team ) {
				$primary_label = 'Zum Team';
			}
		} else {
			$primary_url = add_query_arg( 'view', 'tippen', $base );
		}

		echo '<dialog class="ah-flow-dialog" data-ah-flow-popup="' . esc_attr( $key ) . '">';
		echo '<h2>' . esc_html( (string) ( $copy['title'] ?? '' ) ) . '</h2>';
		if ( ! empty( $copy['text'] ) ) {
			echo '<p class="ah-flow-text">' . esc_html( (string) $copy['text'] ) . '</p>';
		}
		if ( ! empty( $copy['team_text'] ) ) {
			echo '<p class="ah-flow-text">' . esc_html( (string) $copy['team_text'] ) . '</p>';
		}
		if ( ! empty( $copy['winners_text'] ) ) {
			echo '<p class="ah-flow-note">' . esc_html( (string) $copy['winners_text'] ) . '</p>';
		}
		echo '<div class="ah-row">';
		if ( '' !== $primary_label ) {
			echo '<a class="ah-btn" href="' . esc_url( $primary_url ) . '">' . esc_html( $primary_label ) . '</a>';
		}
		$secondary = (string) ( $copy['btn_secondary'] ?? 'Schließen' );
		echo '<button type="button" class="ah-btn secondary" data-ah-flow-close>' . esc_html( $secondary ) . '</button>';
		echo '</div></dialog>';
	}

	/**
	 * Standard-Teilnahmebedingungen (HTML), bis im Backend etwas anderes gespeichert wurde.
	 */
	public static function default_terms_html() {
		return '<p>Teilnahme nur mit Shop-Konto. Pro Person eine Anmeldung. Gespeicherte Tipps bleiben bis 5 Minuten vor dem jeweiligen Anpfiff änderbar.</p>'
			. '<p>Gewinne: Extra-Pakete für die besten ' . (int) self::TOP_TIPPERS . ' Tipper sowie Mannschafts-Trikots ab ' . (int) self::SHIP_MIN . ' bestätigten Mitspielern einer Mannschaft.</p>'
			. '<p>Gewinner werden per E-Mail benachrichtigt und müssen sich innerhalb von 14 Tagen zurückmelden.</p>'
			. '<p>Die Teilnahmebestätigung erfolgt per E-Mail. Ohne Bestätigung ist kein Tippen möglich. Der Rechtsweg ist ausgeschlossen.</p>'
			. '<p>Ich bin einverstanden, dass mein Name und der Name meiner Mannschaft in der Rangliste öffentlich sichtbar sind sowie dass meine Mannschaft in der Mannschaftsübersicht sichtbar ist und für weitere Teilnehmer am Trikot-Gewinnspiel (wenn diese sich der Mannschaft zugehörig fühlen) als ihre Mannschaft gewählt werden kann.</p>'
			. '<p>Mit der Anmeldung akzeptierst du diese Bedingungen und die Verarbeitung der angegebenen Daten für das Tippspiel.</p>';
	}

	/**
	 * Aktuelle Teilnahmebedingungen (aus Option oder Standard).
	 */
	public static function terms_html() {
		$html = get_option( self::OPT_TERMS, '' );
		if ( ! is_string( $html ) || '' === trim( wp_strip_all_tags( $html ) ) ) {
			return self::default_terms_html();
		}
		return wp_kses_post( self::normalize_terms_copy( $html ) );
	}

	/**
	 * Veralteten Satz zur Tipp-Sperre an die echte 5-Minuten-Regel angleichen.
	 *
	 * @param string $html Terms HTML.
	 */
	private static function normalize_terms_copy( $html ) {
		$old = 'Gespeicherte Tipps sind endgültig und nicht mehr änderbar.';
		$new = 'Gespeicherte Tipps bleiben bis 5 Minuten vor dem jeweiligen Anpfiff änderbar.';
		return str_replace( $old, $new, (string) $html );
	}

	/**
	 * Teilnahmebedingungen (editierbar im Backend).
	 */
	public static function render_terms() {
		echo '<div class="ah-card"><h2>Teilnahmebedingungen</h2>';
		echo '<div class="ah-meta-box ah-terms">' . self::terms_html() . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post in terms_html()
	}

	public static function render_join( $uid ) {
		$account_url = self::account_edit_url();
		if ( self::is_joined( $uid ) ) {
			$p      = self::get_profile( $uid );
			$stock  = get_option( self::OPT_STOCK, array() );
			$jersey = self::stock_article_left( $stock, 'jersey' );
			echo '<div class="ah-card"><h2>Meine Daten</h2>';
			echo '<div class="ah-meta-box"><ul class="ah-facts">';
			echo '<li><span class="ah-fact-label">Name</span><span class="ah-fact-value">' . esc_html( $p['name'] ?? '' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">E-Mail</span><span class="ah-fact-value">' . esc_html( $p['email'] ?? '' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Mannschaft</span><span class="ah-fact-value">' . esc_html( $p['team'] ?? '' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Trikotgröße</span><span class="ah-fact-value">' . esc_html( $p['size'] ?? '' ) . '</span></li>';
			echo '</ul>';
			echo '<p><a href="' . esc_url( $account_url ) . '">In den Kontodetails ändern</a></p></div>';
			self::echo_banner( 'ok', 'Deine Belohnung: ' . esc_html( self::reward_label( $uid ) ) );
			self::echo_banner( 'info', esc_html( 1 === $jersey ? 'Noch 1 Trikot verfügbar' : ( 'Noch ' . $jersey . ' Trikots verfügbar' ) ) );
			echo '</div>';
			return;
		}

		if ( self::is_pending( $uid ) ) {
			$p     = self::get_profile( $uid );
			$email = (string) ( $p['email'] ?? self::account_email( $uid ) );
			$msg   = 'Wir haben dir eine Bestätigungsmail';
			if ( '' !== $email ) {
				$msg .= ' an <strong>' . esc_html( $email ) . '</strong>';
			}
			$msg .= ' geschickt. Bitte den Link in der Mail anklicken – erst dann bist du dabei und kannst tippen.';
			echo '<div class="ah-card"><h2>E-Mail bestätigen</h2>';
			self::echo_banner( 'info', $msg );
			echo '<div class="ah-meta-box"><ul class="ah-facts">';
			echo '<li><span class="ah-fact-label">Trikotgröße</span><span class="ah-fact-value">' . esc_html( (string) ( $p['size'] ?? '' ) ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Mannschaft</span><span class="ah-fact-value">' . esc_html( (string) ( $p['team'] ?? '' ) ) . '</span></li>';
			echo '</ul></div>';
			echo '<form method="post" action="' . esc_url( self::action_url() ) . '">';
			echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
			self::return_field();
			echo '<input type="hidden" name="ah_do" value="resend_confirm" />';
			wp_nonce_field( self::NONCE, 'ah_nonce' );
			echo '<button class="ah-btn" type="submit">Bestätigungsmail erneut senden</button>';
			echo '</form>';
			echo '<p class="ah-muted" style="margin-top:12px">Keine Mail? Spam-Ordner prüfen oder erneut senden.</p></div>';
			return;
		}

		$email = self::account_email( $uid );
		$stock = get_option( self::OPT_STOCK, array() );
		$teams = self::suggested_teams();
		$draft = get_user_meta( $uid, self::META_JOIN_DRAFT, true );
		$draft = is_array( $draft ) ? $draft : array();
		if ( $draft ) {
			delete_user_meta( $uid, self::META_JOIN_DRAFT );
		}
		$errors = isset( $draft['errors'] ) && is_array( $draft['errors'] ) ? $draft['errors'] : array();
		$values = isset( $draft['values'] ) && is_array( $draft['values'] ) ? $draft['values'] : array();
		$nick_v = (string) ( $values['nickname'] ?? '' );
		$name_v = (string) ( $values['full_name'] ?? self::account_display_name( $uid ) );
		$dob_v  = (string) ( $values['dob'] ?? '' );
		$size_v = (string) ( $values['size'] ?? '' );
		$team_v = (string) ( $values['team'] ?? '' );
		$want_v = isset( $values['wants_team'] ) ? (string) $values['wants_team'] : '0';
		$nl_v   = ! empty( $values['newsletter'] );
		$keep_v = ! empty( $values['keep_account'] );
		$terms_v = ! empty( $values['terms'] );

		echo '<div class="ah-card"><h2>Mitmachen beim Tippspiel</h2>';
		echo '<p class="ah-muted">Die E-Mail kommt aus deinem Shop-Konto.</p>';
		if ( '' === $email ) {
			self::echo_banner( 'info', 'Bitte zuerst eine E-Mail unter Kontodetails eintragen.' );
			echo '<a class="ah-btn" href="' . esc_url( $account_url ) . '">Zu den Kontodetails</a></div>';
			return;
		}
		if ( $errors ) {
			self::echo_banner( 'warn', 'Bitte prüfe die markierten Felder.', 'alert' );
		}
		echo '<p class="ah-muted">E-Mail: ' . esc_html( $email ) . '</p>';
		self::echo_field_error( $errors, 'email' );

		echo '<form method="post" action="' . esc_url( self::action_url() ) . '" data-ah-join-form data-ah-team-form data-ah-teams="' . esc_attr( implode( "\n", $teams ) ) . '">';
		echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
		self::return_field();
		echo '<input type="hidden" name="ah_do" value="join" />';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<section class="ah-form-part"><h3>Persönliche Daten</h3>';
		echo '<div class="ah-field' . ( isset( $errors['nickname'] ) ? ' is-invalid' : '' ) . '"><label for="ah-nick">Spielername (Spitzname)</label><input type="text" name="nickname" id="ah-nick" maxlength="40" required value="' . esc_attr( $nick_v ) . '" />';
		self::echo_field_error( $errors, 'nickname' );
		echo '</div>';
		echo '<div class="ah-field' . ( isset( $errors['full_name'] ) ? ' is-invalid' : '' ) . '"><label for="ah-full">Voller Name</label><input type="text" name="full_name" id="ah-full" maxlength="80" required value="' . esc_attr( $name_v ) . '" />';
		self::echo_field_error( $errors, 'full_name' );
		echo '</div>';
		echo '<div class="ah-field' . ( isset( $errors['dob'] ) ? ' is-invalid' : '' ) . '"><label for="ah-dob">Geburtsdatum</label><input type="date" name="dob" id="ah-dob" required value="' . esc_attr( $dob_v ) . '" />';
		echo '<p class="description" data-ah-dob-hint>Teilnahme ab 18 Jahren.</p>';
		self::echo_field_error( $errors, 'dob' );
		echo '</div>';
		self::render_size_field( $stock, $size_v, isset( $errors['size'] ) );
		self::echo_field_error( $errors, 'size' );
		echo '<p class="ah-howto-note">Wir versuchen, die Größen zu berücksichtigen, können aber keine Garantie geben. Nur solange der Vorrat reicht.</p>';
		echo '</section>';
		echo '<section class="ah-form-part"><h3>Mannschaft</h3>';
		echo '<fieldset class="ah-field"><legend>Mannschaft</legend>';
		echo '<label><input type="radio" name="wants_team" value="0"' . ( '1' !== $want_v ? ' checked' : '' ) . ' /> Nein</label> ';
		echo '<label><input type="radio" name="wants_team" value="1"' . ( '1' === $want_v ? ' checked' : '' ) . ' /> Ja</label>';
		echo '</fieldset>';
		echo '<div data-ah-team-fields' . ( '1' === $want_v ? '' : ' hidden' ) . '>';
		echo '<div class="ah-field' . ( isset( $errors['team'] ) ? ' is-invalid' : '' ) . '"><label for="ah-team-input">Name der Mannschaft</label>';
		echo '<span class="ah-suggest" style="display:block;position:relative">';
		echo '<input type="text" name="ah_hwm27_team" id="ah-team-input" autocomplete="off" placeholder="z. B. TuS Bünde" value="' . esc_attr( $team_v ) . '" />';
		echo '<div class="ah-suggest-list" hidden></div></span>';
		echo '<span class="description">Bestehende Mannschaft wählen oder einen neuen Namen eintippen.</span>';
		self::echo_field_error( $errors, 'team' );
		echo '</div>';
		echo '</div></section>';
		self::render_lead_part( '1' !== $want_v );
		self::echo_field_error( $errors, 'add_lead' );
		echo '<div class="ah-check' . ( isset( $errors['terms'] ) ? ' is-invalid' : '' ) . '"><input type="checkbox" name="terms" id="ah-terms" value="1"' . ( $terms_v ? ' checked' : '' ) . ' required /><label for="ah-terms">Ich akzeptiere die <a href="' . esc_url( add_query_arg( 'view', 'bedingungen', self::base_url() ) ) . '" data-ah-terms>Teilnahmebedingungen</a></label></div>';
		self::echo_field_error( $errors, 'terms' );
		echo '<dialog class="ah-terms-dialog" id="ah-terms-dialog">';
		echo '<div class="ah-terms">' . self::terms_html() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<button type="button" class="ah-btn secondary" data-ah-terms-close>Schließen</button></dialog>';
		echo '<div class="ah-check"><input type="checkbox" name="newsletter" id="ah-nl" value="1"' . ( $nl_v ? ' checked' : '' ) . ' /><label for="ah-nl">Ja, ich möchte den Amateurhandball Newsletter</label></div>';
		echo '<div class="ah-check"><input type="checkbox" name="keep_account" id="ah-keep" value="1"' . ( $keep_v ? ' checked' : '' ) . ' /><label for="ah-keep">Mein Konto nach der WM behalten (für den Shop)</label></div>';
		echo '<button class="ah-btn" type="submit">Jetzt teilnehmen</button>';
		echo '<p class="ah-submit-note">Teilnahme ab 18.</p>';
		echo '</form></div>';
	}

	/**
	 * Feldfehler unter dem Input.
	 *
	 * @param array<string,string> $errors Field => message.
	 * @param string               $key    Field key.
	 */
	private static function echo_field_error( $errors, $key ) {
		if ( empty( $errors[ $key ] ) ) {
			return;
		}
		echo '<p class="ah-field-error">' . esc_html( (string) $errors[ $key ] ) . '</p>';
	}

	/**
	 * Team-Lead als eigener Abschnitt: Name, Kontakt-E-Mail und Anschrift.
	 */
	private static function render_lead_part( $start_hidden = false ) {
		echo '<section class="ah-form-part" data-ah-lead-part' . ( $start_hidden ? ' hidden' : '' ) . '><h3>Teamlead</h3>';
		echo '<p class="ah-howto-note">Hinweis: Versand der Trikots nur an den Teamlead, bei mindestens ' . esc_html( (string) self::SHIP_MIN ) . ' Teilnehmenden je Mannschaft. Dafür brauchen wir Name, Kontakt-E-Mail und Anschrift.</p>';
		echo '<p class="ah-muted" data-ah-existing-lead hidden></p>';
		echo '<div class="ah-check" data-ah-add-lead-wrap><input type="checkbox" name="add_lead" id="ah-add-lead" value="1" /><label for="ah-add-lead">Teamlead hinzufügen</label></div>';
		echo '<div data-ah-lead-fields hidden>';
		self::render_lead_fields();
		echo '</div></section>';
	}

	/**
	 * Formular: Teamlead nachträglich eintragen, wenn die Mannschaft noch keinen hat.
	 *
	 * @param int $uid User ID.
	 */
	private static function render_claim_lead_form( $uid ) {
		$addr  = get_user_meta( $uid, self::META_ADDRESS, true );
		$addr  = is_array( $addr ) ? $addr : array();
		$name  = (string) ( $addr['name'] ?? self::account_display_name( $uid ) );
		$email = (string) ( $addr['email'] ?? self::account_email( $uid ) );

		echo '<h3 class="ah-subhead">Teamlead eintragen</h3>';
		echo '<p class="ah-muted">Für eure Mannschaft fehlt noch der Teamlead. An diese Person gehen die Trikots – deshalb Name, Kontakt-E-Mail und Anschrift.</p>';
		echo '<form method="post" action="' . esc_url( self::action_url() ) . '">';
		echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
		self::return_field();
		echo '<input type="hidden" name="ah_do" value="save_lead" />';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		self::render_lead_fields( $name, $email, (string) ( $addr['street'] ?? '' ), (string) ( $addr['zip'] ?? '' ), (string) ( $addr['city'] ?? '' ) );
		echo '<div class="ah-row"><button class="ah-btn" type="submit">Teamlead speichern</button></div>';
		echo '</form>';
	}

	/**
	 * Felder für Teamlead-Kontaktdaten.
	 *
	 * @param string $name   Prefill name.
	 * @param string $email  Prefill email.
	 * @param string $street Prefill street.
	 * @param string $zip    Prefill zip.
	 * @param string $city   Prefill city.
	 */
	private static function render_lead_fields( $name = '', $email = '', $street = '', $zip = '', $city = '' ) {
		echo '<div class="ah-field"><label for="ah-lead-name">Name</label><input type="text" name="ah_lead_name" id="ah-lead-name" maxlength="80" value="' . esc_attr( $name ) . '" required /></div>';
		echo '<div class="ah-field"><label for="ah-lead-email">Kontakt-E-Mail</label><input type="email" name="ah_lead_email" id="ah-lead-email" maxlength="120" value="' . esc_attr( $email ) . '" required /></div>';
		echo '<div class="ah-field"><label for="ah-street">Straße und Hausnummer</label><input type="text" name="ah_street" id="ah-street" maxlength="120" value="' . esc_attr( $street ) . '" required /></div>';
		echo '<div class="ah-field"><label for="ah-zip">Postleitzahl</label><input type="text" name="ah_zip" id="ah-zip" maxlength="12" value="' . esc_attr( $zip ) . '" required /></div>';
		echo '<div class="ah-field"><label for="ah-city">Ort</label><input type="text" name="ah_city" id="ah-city" maxlength="80" value="' . esc_attr( $city ) . '" required /></div>';
	}

	/**
	 * Größenauswahl: Trikots, solange welche da sind. Sonst Heim-WM-T-Shirts.
	 *
	 * @param array<string,mixed> $stock    Stock option.
	 * @param string              $selected Prefill size.
	 * @param bool                $invalid  Mark field as invalid.
	 */
	private static function render_size_field( $stock, $selected = '', $invalid = false ) {
		$by_size = self::tracks_jersey_by_size( $stock );
		$shirts  = self::stock_article_left( $stock, 'jersey' ) <= 0;
		$label   = $shirts ? 'Heim-WM-T-Shirt' : 'Trikotgröße';
		echo '<div class="ah-field' . ( $invalid ? ' is-invalid' : '' ) . '"><label for="ah-size">' . esc_html( $label ) . '</label><select name="size" id="ah-size" required>';
		echo '<option value=""' . ( '' === $selected ? ' selected' : '' ) . ' disabled>Größe wählen</option>';
		foreach ( self::SIZES as $size ) {
			if ( $shirts ) {
				$left = $by_size ? (int) ( $stock['shirt'][ $size ] ?? 0 ) : ( self::stock_article_left( $stock, 'shirt' ) > 0 ? 1 : 0 );
			} else {
				$left = $by_size ? (int) ( $stock['jersey'][ $size ] ?? 0 ) : 1;
			}
			printf(
				'<option value="%1$s"%2$s%3$s>Größe %1$s%4$s</option>',
				esc_attr( $size ),
				selected( $selected, $size, false ),
				disabled( $left <= 0, true, false ),
				$left <= 0 ? ' – nicht verfügbar' : ''
			);
		}
		echo '</select></div>';
		if ( $shirts ) {
			self::echo_banner( 'info', 'Die Trikots sind vergriffen. Es gibt Heim-WM-T-Shirts, solange der Vorrat reicht.' );
		}
	}

	public static function render_tips( $uid ) {
		if ( ! self::is_joined( $uid ) ) {
			$pending = self::is_pending( $uid );
			echo '<div class="ah-card">';
			self::echo_banner(
				'info',
				$pending
					? 'Bitte zuerst die Teilnahme per E-Mail bestätigen – dann kannst du tippen.'
					: 'Bitte zuerst mitmachen – dann kannst du tippen.'
			);
			echo '<p><a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'anmeldung', self::base_url() ) ) . '">' . (
				$pending ? 'Zur Bestätigung' : 'Zur Anmeldung'
			) . '</a></p></div>';
			return;
		}
		$tips    = get_user_meta( $uid, self::META_TIPS, true );
		$tips    = is_array( $tips ) ? $tips : array();
		$results = get_option( self::OPT_RESULTS, array() );
		$matches = self::sorted_matches();
		$points  = self::user_points( $uid );
		$bonus   = self::get_bonus_tip( $uid );
		$nations = self::tournament_nations();
		$b_lock  = self::bonus_locked();
		$b_pts   = self::bonus_points( $uid );
		$b_res   = self::get_bonus_results();

		$bonus_done = self::bonus_tip_complete( $uid );
		$rows       = array();
		foreach ( $matches as $match ) {
			if ( ! self::match_has_result( $match ) ) {
				$rows[] = $match;
			}
		}
		$can_edit_tips = false;
		foreach ( $rows as $match ) {
			if ( ! self::match_locked( $match ) ) {
				$can_edit_tips = true;
				break;
			}
		}
		$can_save    = $can_edit_tips || ! $b_lock;
		$results_url = add_query_arg( 'view', 'ergebnisse', self::base_url() );

		echo '<div class="ah-card"><h2>Deine Tipps</h2>';
		echo '<p class="ah-muted">Aktuell: ' . esc_html( self::points_label( $points ) ) . '. Gespeicherte Tipps kannst du bis 5 Minuten vor Anpfiff ändern.</p>';
		echo '<form method="post" action="' . esc_url( self::action_url() ) . '" data-ah-ms>';
		echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
		self::return_field();
		echo '<input type="hidden" name="ah_do" value="tips" />';
		wp_nonce_field( self::NONCE, 'ah_nonce' );

		echo '<div class="ah-ms" data-ah-ms-root>';
		echo '<div class="ah-ms-track" role="tablist" aria-label="Tipps abgeben">';
		echo '<button type="button" class="ah-ms-tab is-active" role="tab" aria-selected="true" data-ah-ms-tab="tippen"><span class="ah-ms-num">1</span><span>Tippen</span></button>';
		echo '<button type="button" class="ah-ms-tab' . ( $bonus_done ? ' is-done' : '' ) . '" role="tab" aria-selected="false" data-ah-ms-tab="bonus"><span class="ah-ms-num">' . ( $bonus_done ? '✓' : '2' ) . '</span><span>Bonusfragen</span></button>';
		echo '</div>';

		echo '<div class="ah-ms-panel" data-ah-ms-panel="tippen" role="tabpanel">';
		if ( ! $rows ) {
			self::echo_banner( 'info', 'Aktuell gibt es keine Spiele zum Tippen. Deine Punkte findest du unter <a href="' . esc_url( $results_url ) . '">Ergebnisse</a>.' );
		}
		$days = array();
		foreach ( $rows as $match ) {
			$ts  = self::match_ts( $match );
			$key = $ts ? wp_date( 'Y-m-d', $ts ) : 'offen';
			if ( ! isset( $days[ $key ] ) ) {
				$days[ $key ] = array();
			}
			$days[ $key ][] = $match;
		}
		$day_i = 0;
		foreach ( $days as $day_key => $day_matches ) {
			++$day_i;
			$label = 'offen' === $day_key ? 'Termin folgt' : wp_date( 'l, d.m.Y', self::match_ts( $day_matches[0] ) );
			echo '<details class="ah-day"' . ( 1 === $day_i ? ' open' : '' ) . '>';
			echo '<summary>' . esc_html( $label ) . '</summary>';
			echo '<div class="ah-day-body"><div class="ah-day-body-inner">';
			echo '<table class="ah-tip-table" data-ah-now="' . esc_attr( (string) time() ) . '"><thead><tr><th>Spiel</th><th>Noch tippbar bis</th><th>Dein Tipp</th></tr></thead><tbody>';
		foreach ( $day_matches as $match ) {
			$id       = $match['id'];
			$ts       = self::match_ts( $match );
			$tip      = $tips[ $id ] ?? array( 'h' => '', 'a' => '' );
			$locked   = self::match_locked( $match );
			$tbd      = self::is_placeholder_team( $match['home'] ?? '' ) || self::is_placeholder_team( $match['away'] ?? '' );
			echo '<tr><td><div class="ah-tip-match"><div class="ah-tip-name"><strong>' . esc_html( self::match_label( $match ) ) . '</strong>';
			if ( ! empty( $match['double'] ) ) {
				echo self::double_pill(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div><div class="ah-match-meta">';
			echo '<span class="ah-muted">' . esc_html( $ts ? wp_date( 'D d.m.Y H:i', $ts ) : '' ) . '</span>';
			if ( $tbd ) {
				echo '<span class="ah-pill">Teams noch offen</span>';
			}
			echo '</div></div>';
			$counting = ! $locked && $ts;
			echo '</td><td class="ah-deadline-cell' . ( $counting ? '' : ' is-closed' ) . '" data-label="Noch tippbar bis">';
			if ( $locked ) {
				echo '<span class="ah-deadline-state">Tipp geschlossen</span>';
			} elseif ( $ts ) {
				$deadline = $ts - self::TIP_LOCK_BEFORE;
				printf(
					'<time class="ah-countdown" datetime="%1$s" data-ah-deadline="%2$s">%3$s</time><span class="ah-deadline-date"><span class="ah-deadline-until">Noch tippbar bis </span>%4$s Uhr</span>',
					esc_attr( wp_date( 'c', $deadline ) ),
					esc_attr( (string) $deadline ),
					esc_html( self::countdown_label( $deadline - time() ) ),
					esc_html( wp_date( 'D d.m., H:i', $deadline ) )
				);
			} else {
				echo '<span class="ah-deadline-state">Termin folgt</span>';
			}
			echo '</td><td data-label="Dein Tipp"><div class="ah-score">';
			printf(
				'<input type="text" inputmode="numeric" maxlength="2" pattern="[0-9]{0,2}" name="tips[%1$s][h]" value="%2$s" %3$s aria-label="Tore Heim" /><span class="ah-score-sep" aria-hidden="true">:</span><input type="text" inputmode="numeric" maxlength="2" pattern="[0-9]{0,2}" name="tips[%1$s][a]" value="%4$s" %3$s aria-label="Tore Gast" />',
				esc_attr( $id ),
				esc_attr( (string) ( $tip['h'] ?? '' ) ),
				disabled( $locked, true, false ),
				esc_attr( (string) ( $tip['a'] ?? '' ) )
			);
			echo '</div></td></tr>';
		}
			echo '</tbody></table></div></div></details>';
		}
		echo '<div class="ah-ms-nav">';
		echo '<button type="button" class="ah-btn ah-ms-next" data-ah-ms-go="bonus"><span>Weiter</span>';
		echo self::icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</button></div></div>';

		echo '<div class="ah-ms-panel" data-ah-ms-panel="bonus" role="tabpanel" hidden>';
		echo '<div class="ah-bonus">';
		$bonus_deadline = self::bonus_deadline_ts();
		echo '<p class="ah-muted">';
		if ( $b_lock ) {
			echo '<strong>Geschlossen.</strong>';
		} elseif ( $bonus_deadline > 0 ) {
			echo 'Änderbar bis ' . esc_html( wp_date( 'D d.m.Y, H:i', $bonus_deadline ) ) . ' Uhr, auch wenn du schon geantwortet hast.';
		} else {
			echo 'Änderbar bis 5 Minuten vor dem ersten Spiel, auch nach dem Speichern.';
		}
		echo '</p>';
		if ( ! $nations ) {
			echo '<div class="ah-banner warn">Noch keine Turnier-Teams in den Spielen – bitte unter Verwaltung echte Mannschaftsnamen eintragen.</div>';
		} else {
			echo '<div class="ah-field"><label for="ah-bonus-winner">Wer gewinnt das Turnier?</label>';
			echo '<select name="bonus_winner" id="ah-bonus-winner" ' . disabled( $b_lock, true, false ) . '>';
			echo '<option value="">Bitte wählen</option>';
			foreach ( $nations as $nation ) {
				printf(
					'<option value="%1$s" %2$s>%3$s</option>',
					esc_attr( $nation ),
					selected( $bonus['winner'], $nation, false ),
					esc_html( $nation )
				);
			}
			echo '</select></div>';
			echo '<p class="ah-muted" style="margin:0 0 12px">Wer erreicht das Halbfinale? Vier verschiedene Teams.</p>';
			for ( $slot = 1; $slot <= 4; $slot++ ) {
				$picked = (string) ( $bonus['semis'][ $slot - 1 ] ?? '' );
				echo '<div class="ah-field">';
				echo '<label for="ah-semi-' . esc_attr( (string) $slot ) . '">Halbfinalist ' . esc_html( (string) $slot ) . '</label>';
				echo '<select name="bonus_semi[]" id="ah-semi-' . esc_attr( (string) $slot ) . '" ' . disabled( $b_lock, true, false ) . '>';
				echo '<option value="">Bitte wählen</option>';
				foreach ( $nations as $nation ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( $nation ),
						selected( self::team_key( $picked ), self::team_key( $nation ), false ),
						esc_html( $nation )
					);
				}
				echo '</select></div>';
			}
		}
		if ( '' !== $b_res['winner'] || ! empty( $b_res['semis'] ) ) {
			echo '<p class="ah-muted" style="margin-top:10px">Bonus-Punkte bisher: <strong>' . esc_html( (string) $b_pts ) . '</strong>';
			echo ' (Sieger ' . esc_html( (string) self::BONUS_WINNER_PTS ) . ' · Halbfinalist je ' . esc_html( (string) self::BONUS_SEMI_PTS ) . ')</p>';
		}
		echo '</div>';
		echo '<div class="ah-ms-nav">';
		echo '<button type="button" class="ah-btn secondary" data-ah-ms-go="tippen">Zurück</button>';
		if ( $can_save ) {
			echo '<button class="ah-btn ah-ms-submit" type="submit">Tipps speichern</button>';
		} else {
			echo '<button class="ah-btn ah-ms-submit is-done" type="button" disabled>Bereits abgegeben</button>';
		}
		echo '</div></div>';

		echo '</div></form></div>';
	}

	/**
	 * Restzeit als „2 Tage 04:12:33“; muss zur JS-Variante in js() passen.
	 *
	 * @param int $secs Sekunden bis zum Tippschluss.
	 */
	private static function countdown_label( $secs ) {
		$secs = max( 0, (int) $secs );
		$days = intdiv( $secs, DAY_IN_SECONDS );
		$hms  = sprintf( '%02d:%02d:%02d', intdiv( $secs % DAY_IN_SECONDS, HOUR_IN_SECONDS ), intdiv( $secs % HOUR_IN_SECONDS, 60 ), $secs % 60 );
		if ( 0 === $days ) {
			return $hms;
		}
		return $days . ( 1 === $days ? ' Tag ' : ' Tage ' ) . $hms;
	}

	/**
	 * Badge für Spiele mit doppelter Punktzahl.
	 */
	private static function double_pill() {
		return '<span class="ah-pill double" title="Doppelte Punkte"><svg class="ah-pill-icon" viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M13 2 4 14h6l-1 8 9-12h-6l1-8z"/></svg>x2<span class="screen-reader-text"> – doppelte Punkte</span></span>';
	}

	/**
	 * Eigene Seite: Spiele mit Ergebnis, eigener Tipp und Punkte.
	 *
	 * @param int $uid User ID.
	 */
	public static function render_results( $uid ) {
		$base = self::base_url();
		if ( ! self::is_joined( $uid ) ) {
			echo '<div class="ah-card">';
			self::echo_banner( 'info', 'Bitte zuerst mitmachen – dann siehst du hier deine Punkte.' );
			echo '<p><a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'anmeldung', $base ) ) . '">Zur Anmeldung</a></p></div>';
			return;
		}
		$tips    = get_user_meta( $uid, self::META_TIPS, true );
		$tips    = is_array( $tips ) ? $tips : array();
		$results = get_option( self::OPT_RESULTS, array() );
		$b_res   = self::get_bonus_results();

		echo '<div class="ah-card"><h2>Ergebnisse</h2>';
		echo '<p class="ah-muted">Gesamt: <strong>' . esc_html( self::points_label( self::user_points( $uid ) ) ) . '</strong>';
		if ( '' !== $b_res['winner'] || ! empty( $b_res['semis'] ) ) {
			echo ' · davon Bonusfragen: ' . esc_html( self::points_label( self::bonus_points( $uid ) ) );
		}
		echo '</p>';

		$rows = array();
		foreach ( self::sorted_matches() as $match ) {
			if ( self::match_has_result( $match ) ) {
				$rows[] = $match;
			}
		}
		if ( ! $rows ) {
			self::echo_banner( 'info', 'Noch keine Ergebnisse. Sobald ein Spiel vorbei ist, siehst du hier dein Ergebnis und deine Punkte.' );
			echo '</div>';
			return;
		}

		echo '<table><thead><tr><th>Spiel</th><th>Ergebnis</th><th>Dein Tipp</th><th>Punkte</th></tr></thead><tbody>';
		foreach ( array_reverse( $rows ) as $match ) {
			$id     = $match['id'];
			$ts     = self::match_ts( $match );
			$res    = $results[ $id ] ?? null;
			$tip    = $tips[ $id ] ?? null;
			$double = ! empty( $match['double'] );
			$has    = is_array( $tip ) && '' !== (string) ( $tip['h'] ?? '' ) && '' !== (string) ( $tip['a'] ?? '' );
			echo '<tr><td><strong>' . esc_html( self::match_label( $match ) ) . '</strong>';
			echo '<div class="ah-muted">' . esc_html( $ts ? wp_date( 'D d.m.Y', $ts ) : '' ) . '</div>';
			if ( $double ) {
				echo ' ' . self::double_pill(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</td><td><strong>' . esc_html( $res['h'] . ':' . $res['a'] ) . '</strong></td>';
			echo '<td>' . esc_html( $has ? $tip['h'] . ':' . $tip['a'] : 'kein Tipp' ) . '</td>';
			echo '<td><strong>' . esc_html( (string) self::tip_points( $tip, $res, $double ) ) . '</strong></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function render_rank() {
		echo '<div class="ah-card"><h2>Rangliste</h2>';
		$rows = self::ranking();
		echo '<table><thead><tr><th>Platz</th><th>Spielername</th><th>Mannschaft</th><th>Punkte</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr><td>' . esc_html( (string) $row['rank'] ) . '</td><td>' . esc_html( $row['name'] ) . '</td><td>' . esc_html( $row['team'] ) . '</td><td><strong>' . esc_html( (string) $row['pts'] ) . '</strong></td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="4" class="ah-muted">Noch niemand tippt mit.</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Mannschaften mit mindestens einem Mitspieler, bisher die Mannschaftswertung.
	 */
	public static function render_participating_teams() {
		$teams = get_option( self::OPT_TEAMS, array() );
		$rows  = array();
		foreach ( (array) $teams as $team ) {
			$count = self::team_count( $team );
			if ( $count < 1 ) {
				continue;
			}
			$rows[] = array(
				'team'  => $team,
				'count' => $count,
				'pts'   => self::team_points( $team ),
			);
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return ( $b['pts'] <=> $a['pts'] ) ?: ( $b['count'] <=> $a['count'] );
			}
		);
		echo '<div class="ah-card"><h2>Teilnehmende Mannschaften</h2>';
		echo '<table><thead><tr><th>Platz</th><th>Mannschaft</th><th>Mitspieler</th><th>Punkte</th></tr></thead><tbody>';
		$prev = null;
		$rank = 0;
		foreach ( $rows as $i => $row ) {
			if ( $row['pts'] !== $prev ) {
				$rank = $i + 1;
				$prev = $row['pts'];
			}
			echo '<tr><td>' . esc_html( (string) $rank ) . '</td><td>' . esc_html( $row['team'] ) . '</td><td>' . esc_html( (string) $row['count'] ) . '</td><td><strong>' . esc_html( (string) $row['pts'] ) . '</strong></td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="4" class="ah-muted">Noch keine Mannschaften dabei.</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function team_points( $team ) {
		$team = strtolower( self::normalize_team( $team ) );
		$sum  = 0;
		foreach ( self::joined_users_sorted() as $uid ) {
			$p = self::get_profile( $uid );
			if ( strtolower( self::normalize_team( $p['team'] ?? '' ) ) === $team ) {
				$sum += self::user_points( $uid );
			}
		}
		return $sum;
	}

	/**
	 * Shop-Manager und Administratoren dürfen Ergebnisse/Bestand pflegen.
	 */
	public static function can_manage() {
		return current_user_can( 'manage_woocommerce' );
	}

	public static function render_admin() {
		if ( ! self::can_manage() ) {
			echo '<div class="ah-card"><div class="ah-banner warn">Nur für Shop-Verwaltung sichtbar.</div></div>';
			return;
		}
		$stock  = get_option( self::OPT_STOCK, array() );
		$base   = self::admin_page_url();
		$joined = count( self::joined_users_sorted() );
		$jersey = self::stock_article_left( $stock, 'jersey' );
		echo '<div class="ah-card"><h2>Verwaltung</h2>';
		echo '<p class="ah-muted">Nur für Administratoren und Shop-Manager. Hier pflegst du Spiele, Ergebnisse und den Trikot-Bestand – alles in der Shop-Verwaltung.</p>';
		echo '<div class="ah-row" style="margin:12px 0">';
		echo '<a class="ah-btn button" href="' . esc_url( self::admin_page_url( 'ergebnisse' ) ) . '">Ergebnisse eintragen</a>';
		echo '<a class="ah-btn secondary" href="' . esc_url( self::admin_page_url( 'spiele' ) ) . '">Spiele bearbeiten</a>';
		echo '<a class="ah-btn secondary" href="' . esc_url( self::admin_page_url( 'laender' ) ) . '">Länder bearbeiten</a>';
		echo '<a class="ah-btn secondary" href="' . esc_url( self::admin_page_url( 'bestand' ) ) . '">Trikot-Bestand</a>';
		echo '<a class="ah-btn secondary" href="' . esc_url( self::admin_page_url( 'teilnehmer' ) ) . '">Teilnehmerliste</a>';
		echo '</div>';
		echo '<ul class="ah-facts">';
		echo '<li><span class="ah-fact-label">Mitspieler</span><span class="ah-fact-value">' . esc_html( (string) $joined ) . '</span></li>';
		echo '<li><span class="ah-fact-label">Trikots frei</span><span class="ah-fact-value">' . esc_html( (string) $jersey ) . '</span></li>';
		echo '</ul>';
		echo '<p style="margin-top:12px"><a href="' . esc_url( $base ) . '">Zur Tippspiel-Verwaltung öffnen</a></p></div>';
	}

	public static function handle_post() {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Bitte zuerst in deinem Konto anmelden.', 'ah-hwm27' ) );
		}
		check_admin_referer( self::NONCE, 'ah_nonce' );
		$do  = isset( $_POST['ah_do'] ) ? sanitize_key( wp_unslash( $_POST['ah_do'] ) ) : '';
		$uid = get_current_user_id();
		$base = isset( $_POST['ah_return'] ) ? self::clean_own_url( wp_unslash( $_POST['ah_return'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $base ) {
			$base = wc_get_account_endpoint_url( self::ENDPOINT );
		}

		if ( 'join' === $do ) {
			$result = self::handle_join( $uid );
			if ( is_wp_error( $result ) ) {
				wp_safe_redirect( add_query_arg( array( 'view' => 'anmeldung' ), $base ) );
				exit;
			}
			wp_safe_redirect(
				add_query_arg(
					array(
						'view'   => 'anmeldung',
						'ah_msg' => rawurlencode( 'Bitte bestätige deine Teilnahme über den Link in der E-Mail.' ),
					),
					$base
				)
			);
			exit;
		}
		if ( 'skip_team' === $do ) {
			update_user_meta( $uid, self::META_SKIP_TEAM, 1 );
			wp_safe_redirect(
				add_query_arg(
					array(
						'view'   => 'start',
						'ah_msg' => rawurlencode( 'Alles klar – du tippst ohne Team. Mannschaft bleibt optional.' ),
					),
					$base
				)
			);
			exit;
		}
		if ( 'save_team' === $do ) {
			if ( '' !== self::account_team( $uid ) ) {
				wp_safe_redirect( add_query_arg( 'view', 'mannschaften', $base ) );
				exit;
			}
			$team = isset( $_POST['ah_hwm27_team'] ) ? self::normalize_team( wp_unslash( $_POST['ah_hwm27_team'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$team = self::assign_team( $uid, $team );
			if ( '' !== $team ) {
				delete_user_meta( $uid, self::META_SKIP_TEAM );
			}
			$profile = get_user_meta( $uid, self::META_PROFILE, true );
			if ( is_array( $profile ) ) {
				$profile['team'] = $team;
				update_user_meta( $uid, self::META_PROFILE, $profile );
			}
			wp_safe_redirect(
				add_query_arg(
					array(
						'view'   => 'mannschaften',
						'ah_msg' => rawurlencode( '' !== $team ? 'Mannschaft gespeichert.' : 'Mannschaft entfernt.' ),
					),
					$base
				)
			);
			exit;
		}
		if ( 'save_lead' === $do ) {
			$result = self::claim_team_lead( $uid );
			if ( is_wp_error( $result ) ) {
				wp_die( esc_html( $result->get_error_message() ) );
			}
			wp_safe_redirect(
				add_query_arg(
					array(
						'view'   => 'mannschaften',
						'ah_msg' => rawurlencode( 'Teamlead gespeichert. Die Trikots gehen an diese Adresse.' ),
					),
					$base
				)
			);
			exit;
		}
		if ( 'resend_confirm' === $do ) {
			$ok   = self::resend_confirm_mail( $uid );
			$args = array( 'view' => 'anmeldung' );
			if ( $ok ) {
				$args['ah_msg'] = rawurlencode( 'Bestätigungsmail wurde erneut gesendet.' );
			} else {
				$args['ah_err'] = rawurlencode( 'Bitte warte kurz, bevor du die Mail erneut anforderst.' );
			}
			wp_safe_redirect( add_query_arg( $args, $base ) );
			exit;
		}
		if ( 'tips' === $do ) {
			$invalid = self::handle_tips( $uid );
			$args    = array(
				'view' => 'tippen',
			);
			if ( $invalid ) {
				$args['ah_err'] = rawurlencode( self::invalid_tips_message( $invalid ) );
			} else {
				$args['ah_popup'] = 'after_tips';
				if ( ! self::bonus_locked() && ! self::bonus_tip_complete( $uid ) ) {
					$args['ah_msg'] = rawurlencode( 'Bonusfragen: bitte Turniersieger und genau 4 Halbfinalisten wählen.' );
				}
			}
			wp_safe_redirect( add_query_arg( $args, $base ) );
			exit;
		}
		if ( 'results' === $do && self::can_manage() ) {
			self::handle_results();
			wp_safe_redirect( add_query_arg( array( 'view' => 'admin', 'ah_msg' => rawurlencode( 'Die Ergebnisse wurden gespeichert.' ) ), $base ) );
			exit;
		}
		if ( 'stock' === $do && self::can_manage() ) {
			self::handle_stock();
			wp_safe_redirect( add_query_arg( array( 'view' => 'admin', 'ah_msg' => rawurlencode( 'Der Bestand wurde gespeichert.' ) ), $base ) );
			exit;
		}
		wp_safe_redirect( $base );
		exit;
	}

	/**
	 * Mannschaft zuweisen. Eine neue Mannschaft braucht die Anschrift des Team-Leads.
	 *
	 * @param int    $uid  User ID.
	 * @param string $team Team name, already normalized or empty.
	 * @return string Stored team name.
	 */
	private static function assign_team( $uid, $team ) {
		$team = self::normalize_team( $team );
		if ( '' === $team ) {
			update_user_meta( $uid, self::META_TEAM, '' );
			return '';
		}
		$creating = ! self::team_exists( $team );
		$add_lead = ! empty( $_POST['add_lead'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $creating && ! $add_lead ) {
			wp_die( esc_html__( 'Bitte „Teamlead hinzufügen“ wählen. Die Trikots gehen an diese Person.', 'ah-hwm27' ) );
		}
		if ( $add_lead ) {
			$existing = self::team_lead_id( $team );
			if ( ! $creating && $existing > 0 && $existing !== (int) $uid ) {
				wp_die( esc_html__( 'Diese Mannschaft hat schon einen Team-Lead. Du kannst beitreten, ohne einen weiteren einzutragen.', 'ah-hwm27' ) );
			}
			$saved = self::save_lead_address_from_post( $uid );
			if ( is_wp_error( $saved ) ) {
				wp_die( esc_html( $saved->get_error_message() ) );
			}
		}
		$team = self::upsert_team( $team );
		update_user_meta( $uid, self::META_TEAM, $team );
		delete_user_meta( $uid, self::META_SKIP_TEAM );
		if ( $creating || $add_lead ) {
			self::set_team_lead_if_empty( $team, $uid );
		}
		return $team;
	}

	/**
	 * Teamlead für die eigene Mannschaft nachtragen (wenn noch keiner gesetzt ist).
	 *
	 * @param int $uid User ID.
	 * @return true|WP_Error
	 */
	private static function claim_team_lead( $uid ) {
		$team = self::account_team( $uid );
		if ( '' === $team ) {
			return new WP_Error( 'no_team', __( 'Bitte zuerst eine Mannschaft eintragen.', 'ah-hwm27' ) );
		}
		$existing = self::team_lead_id( $team );
		if ( $existing > 0 && $existing !== (int) $uid ) {
			return new WP_Error( 'has_lead', __( 'Diese Mannschaft hat schon einen Teamlead.', 'ah-hwm27' ) );
		}
		$saved = self::save_lead_address_from_post( $uid );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		self::set_team_lead_if_empty( $team, $uid );
		// Falls der aktuelle User schon Lead war: Adresse aktualisiert; Key sicher setzen.
		$leads = get_option( self::OPT_LEADS, array() );
		if ( ! is_array( $leads ) ) {
			$leads = array();
		}
		$key = self::team_key( $team );
		$leads[ $key ] = (int) $uid;
		update_option( self::OPT_LEADS, $leads, false );
		return true;
	}

	/**
	 * @param int $uid User ID.
	 * @return true|WP_Error
	 */
	private static function save_lead_address_from_post( $uid ) {
		$lead_name  = isset( $_POST['ah_lead_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ah_lead_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$lead_email = isset( $_POST['ah_lead_email'] ) ? sanitize_email( wp_unslash( $_POST['ah_lead_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$street     = isset( $_POST['ah_street'] ) ? sanitize_text_field( wp_unslash( $_POST['ah_street'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$zip        = isset( $_POST['ah_zip'] ) ? sanitize_text_field( wp_unslash( $_POST['ah_zip'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$city       = isset( $_POST['ah_city'] ) ? sanitize_text_field( wp_unslash( $_POST['ah_city'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === $lead_name || '' === $lead_email || ! is_email( $lead_email ) || '' === $street || '' === $zip || '' === $city ) {
			return new WP_Error( 'incomplete', __( 'Bitte Name, Kontakt-E-Mail und Anschrift des Teamleads angeben.', 'ah-hwm27' ) );
		}
		update_user_meta(
			$uid,
			self::META_ADDRESS,
			array(
				'name'   => $lead_name,
				'email'  => $lead_email,
				'street' => $street,
				'zip'    => $zip,
				'city'   => $city,
			)
		);
		return true;
	}

	/**
	 * @param string $team Team name.
	 * @param int    $uid  User ID.
	 */
	private static function set_team_lead_if_empty( $team, $uid ) {
		$leads = get_option( self::OPT_LEADS, array() );
		if ( ! is_array( $leads ) ) {
			$leads = array();
		}
		$key = self::team_key( $team );
		if ( empty( $leads[ $key ] ) ) {
			$leads[ $key ] = (int) $uid;
			update_option( self::OPT_LEADS, $leads, false );
		}
	}

	/**
	 * @param string $team Team name.
	 */
	private static function team_exists( $team ) {
		$team = self::normalize_team( $team );
		if ( '' === $team ) {
			return false;
		}
		foreach ( (array) get_option( self::OPT_TEAMS, array() ) as $existing ) {
			if ( 0 === strcasecmp( (string) $existing, $team ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Größe muss zur aktuellen Auswahl passen: Trikot, solange welche da sind, sonst T-Shirt.
	 *
	 * @param string $size Size key.
	 * @return string Empty if ok, otherwise error message.
	 */
	private static function size_availability_error( $size ) {
		$stock = get_option( self::OPT_STOCK, array() );
		if ( ! is_array( $stock ) ) {
			$stock = array();
		}
		$by_size = self::tracks_jersey_by_size( $stock );
		$jerseys = self::stock_article_left( $stock, 'jersey' ) > 0;
		if ( $jerseys ) {
			if ( $by_size && (int) ( $stock['jersey'][ $size ] ?? 0 ) <= 0 ) {
				return __( 'Diese Trikotgröße ist nicht mehr verfügbar.', 'ah-hwm27' );
			}
			return '';
		}
		$shirt_ok = $by_size
			? (int) ( $stock['shirt'][ $size ] ?? 0 ) > 0
			: self::stock_article_left( $stock, 'shirt' ) > 0;
		if ( ! $shirt_ok ) {
			return __( 'Diese Größe ist nicht mehr verfügbar.', 'ah-hwm27' );
		}
		return '';
	}

	/**
	 * Größe muss zur aktuellen Auswahl passen: Trikot, solange welche da sind, sonst T-Shirt.
	 *
	 * @param string $size Size key.
	 */
	private static function assert_size_available( $size ) {
		$err = self::size_availability_error( $size );
		if ( '' !== $err ) {
			wp_die( esc_html( $err ) );
		}
	}

	/**
	 * Anzeigename des Team-Leads einer Mannschaft.
	 *
	 * @param string $team Team name.
	 */
	private static function team_lead_name( $team ) {
		$id = self::team_lead_id( $team );
		if ( $id <= 0 ) {
			return '';
		}
		$addr = get_user_meta( $id, self::META_ADDRESS, true );
		if ( is_array( $addr ) && '' !== trim( (string) ( $addr['name'] ?? '' ) ) ) {
			return (string) $addr['name'];
		}
		$profile = self::get_profile( $id );
		return (string) ( $profile['name'] ?? '' );
	}

	/**
	 * Teamlead gekürzt: Vorname + Nachname-Initial (z. B. „Max M.“).
	 *
	 * @param string $team Team name.
	 */
	private static function team_lead_short_name( $team ) {
		return self::short_person_name( self::team_lead_name( $team ) );
	}

	/**
	 * Voller Name → „Vorname N.“.
	 *
	 * @param string $full Full name.
	 */
	private static function short_person_name( $full ) {
		$full = trim( preg_replace( '/\s+/u', ' ', (string) $full ) );
		if ( '' === $full ) {
			return '';
		}
		$parts = preg_split( '/\s+/u', $full );
		if ( ! is_array( $parts ) || ! $parts ) {
			return $full;
		}
		if ( 1 === count( $parts ) ) {
			return $parts[0];
		}
		$first   = $parts[0];
		$last    = $parts[ count( $parts ) - 1 ];
		$initial = function_exists( 'mb_substr' )
			? mb_strtoupper( mb_substr( $last, 0, 1 ) )
			: strtoupper( substr( $last, 0, 1 ) );
		return $first . ' ' . $initial . '.';
	}

	/**
	 * @param string $team Team name.
	 */
	private static function team_lead_id( $team ) {
		$leads = get_option( self::OPT_LEADS, array() );
		if ( ! is_array( $leads ) ) {
			return 0;
		}
		$key = self::team_key( $team );
		return ! empty( $leads[ $key ] ) ? (int) $leads[ $key ] : 0;
	}

	/**
	 * Tippspiel-Anmeldung speichern oder Feldfehler zurückgeben.
	 *
	 * @param int $uid User ID.
	 * @return true|WP_Error
	 */
	private static function handle_join( $uid ) {
		if ( self::is_joined( $uid ) || self::is_pending( $uid ) ) {
			return true;
		}
		$email       = self::account_email( $uid );
		$nickname    = isset( $_POST['nickname'] ) ? sanitize_text_field( wp_unslash( $_POST['nickname'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$name        = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$wants_team  = isset( $_POST['wants_team'] ) && '1' === (string) wp_unslash( $_POST['wants_team'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$dob         = isset( $_POST['dob'] ) ? sanitize_text_field( wp_unslash( $_POST['dob'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$size        = isset( $_POST['size'] ) ? sanitize_text_field( wp_unslash( $_POST['size'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$terms       = ! empty( $_POST['terms'] );
		$newsletter  = ! empty( $_POST['newsletter'] );
		$keep        = ! empty( $_POST['keep_account'] );
		$posted_team = isset( $_POST['ah_hwm27_team'] ) ? self::normalize_team( wp_unslash( $_POST['ah_hwm27_team'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$add_lead    = ! empty( $_POST['add_lead'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$errors = array();
		$values = array(
			'nickname'     => $nickname,
			'full_name'    => $name,
			'dob'          => $dob,
			'size'         => $size,
			'team'         => $posted_team,
			'wants_team'   => $wants_team ? '1' : '0',
			'newsletter'   => $newsletter ? 1 : 0,
			'keep_account' => $keep ? 1 : 0,
			'terms'        => $terms ? 1 : 0,
		);

		if ( ! $email ) {
			$errors['email'] = __( 'Bitte zuerst eine E-Mail unter Mein Konto hinterlegen.', 'ah-hwm27' );
		}
		if ( '' === $nickname ) {
			$errors['nickname'] = __( 'Bitte einen Spielernamen angeben.', 'ah-hwm27' );
		}
		if ( '' === $name ) {
			$errors['full_name'] = __( 'Bitte den vollen Namen angeben.', 'ah-hwm27' );
		}
		if ( '' === $dob ) {
			$errors['dob'] = __( 'Bitte dein Geburtsdatum angeben.', 'ah-hwm27' );
		} else {
			$age = self::age_from_dob( $dob );
			if ( null === $age || $age < 18 ) {
				$errors['dob'] = __( 'Du musst mindestens 18 Jahre alt sein.', 'ah-hwm27' );
			}
		}
		if ( ! $terms ) {
			$errors['terms'] = __( 'Bitte die Teilnahmebedingungen akzeptieren.', 'ah-hwm27' );
		}
		if ( ! in_array( $size, self::SIZES, true ) ) {
			$errors['size'] = __( 'Bitte eine verfügbare Größe wählen.', 'ah-hwm27' );
		} else {
			$size_err = self::size_availability_error( $size );
			if ( '' !== $size_err ) {
				$errors['size'] = $size_err;
			}
		}
		if ( $wants_team ) {
			if ( '' === $posted_team ) {
				$errors['team'] = __( 'Bitte den Namen der Mannschaft angeben.', 'ah-hwm27' );
			} elseif ( ! self::team_exists( $posted_team ) && ! $add_lead ) {
				$errors['add_lead'] = __( 'Neue Mannschaft: bitte „Teamlead hinzufügen“ wählen. Die Trikots gehen an diese Person.', 'ah-hwm27' );
			}
		}

		if ( $errors ) {
			update_user_meta(
				$uid,
				self::META_JOIN_DRAFT,
				array(
					'errors' => $errors,
					'values' => $values,
				)
			);
			return new WP_Error( 'join_invalid', __( 'Bitte prüfe die markierten Felder.', 'ah-hwm27' ) );
		}

		$team = '';
		if ( $wants_team ) {
			$team = self::assign_team( $uid, $posted_team );
		} else {
			update_user_meta( $uid, self::META_TEAM, '' );
		}

		delete_user_meta( $uid, self::META_JOIN_DRAFT );

		// Bestand erst bei Mail-Bestätigung abbuchen – hier nur Pending speichern.
		$raw_token = wp_generate_password( 32, false, false );
		update_user_meta(
			$uid,
			self::META_PROFILE,
			array(
				'name'            => $name,
				'nickname'        => $nickname,
				'email'           => $email,
				'dob'             => $dob,
				'team'            => $team,
				'size'            => $size,
				'newsletter'      => $newsletter ? 1 : 0,
				'keep_account'    => $keep ? 1 : 0,
				'article'         => '',
				'confirmed'       => 0,
				'confirmed_at'    => 0,
				'confirm_token'   => hash( 'sha256', $raw_token ),
				'confirm_sent_at' => time(),
			)
		);

		self::send_confirm_mail( $uid, $raw_token );
		return true;
	}

	/**
	 * Bestätigungslink aus der E-Mail (auch ohne Login).
	 */
	public static function maybe_confirm_from_link() {
		if ( empty( $_GET['ah_hwm27_confirm'] ) || empty( $_GET['u'] ) || empty( $_GET['t'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$uid   = absint( $_GET['u'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token = sanitize_text_field( wp_unslash( $_GET['t'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base  = function_exists( 'wc_get_account_endpoint_url' )
			? wc_get_account_endpoint_url( self::ENDPOINT )
			: home_url( '/' );

		if ( self::is_joined( $uid ) ) {
			$dest = add_query_arg(
				array(
					'view'   => 'tippen',
					'ah_msg' => rawurlencode( 'Deine Teilnahme ist bereits bestätigt.' ),
				),
				$base
			);
			if ( ! is_user_logged_in() ) {
				wp_safe_redirect( wp_login_url( $dest ) );
				exit;
			}
			wp_safe_redirect( $dest );
			exit;
		}

		$result = self::confirm_participation( $uid, $token );
		if ( is_wp_error( $result ) ) {
			$code = $result->get_error_code();
			if ( 'already' === $code ) {
				$dest = add_query_arg(
					array(
						'view'   => 'tippen',
						'ah_msg' => rawurlencode( 'Deine Teilnahme ist bereits bestätigt.' ),
					),
					$base
				);
				if ( ! is_user_logged_in() ) {
					wp_safe_redirect( wp_login_url( $dest ) );
					exit;
				}
				wp_safe_redirect( $dest );
				exit;
			}
			$login = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
			wp_safe_redirect(
				add_query_arg(
					array(
						'ah_err' => rawurlencode( $result->get_error_message() ),
					),
					is_user_logged_in() ? add_query_arg( 'view', 'anmeldung', $base ) : $login
				)
			);
			exit;
		}

		$dest = add_query_arg(
			array(
				'view'     => 'tippen',
				'ah_popup' => 'after_join',
			),
			$base
		);
		if ( ! is_user_logged_in() ) {
			$login = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url( $dest );
			wp_safe_redirect( $login );
			exit;
		}
		wp_safe_redirect( $dest );
		exit;
	}

	/**
	 * @param int    $uid   User ID.
	 * @param string $token Klartext-Token aus dem Link.
	 * @return true|WP_Error
	 */
	private static function confirm_participation( $uid, $token ) {
		$uid = (int) $uid;
		if ( $uid <= 0 || '' === $token ) {
			return new WP_Error( 'invalid', __( 'Ungültiger Bestätigungslink.', 'ah-hwm27' ) );
		}
		if ( self::is_joined( $uid ) ) {
			return new WP_Error( 'already', __( 'Bereits bestätigt.', 'ah-hwm27' ) );
		}

		$profile = get_user_meta( $uid, self::META_PROFILE, true );
		if ( ! is_array( $profile ) || empty( $profile['confirm_token'] ) ) {
			return new WP_Error( 'missing', __( 'Keine offene Anmeldung gefunden. Bitte erneut teilnehmen.', 'ah-hwm27' ) );
		}

		$sent_at = (int) ( $profile['confirm_sent_at'] ?? 0 );
		if ( $sent_at > 0 && ( time() - $sent_at ) > self::CONFIRM_TTL ) {
			return new WP_Error( 'expired', __( 'Der Bestätigungslink ist abgelaufen. Bitte eine neue Mail anfordern.', 'ah-hwm27' ) );
		}

		$expect = (string) $profile['confirm_token'];
		if ( ! hash_equals( $expect, hash( 'sha256', $token ) ) ) {
			return new WP_Error( 'invalid', __( 'Ungültiger Bestätigungslink.', 'ah-hwm27' ) );
		}

		$size = isset( $profile['size'] ) ? (string) $profile['size'] : '';
		if ( ! in_array( $size, self::SIZES, true ) ) {
			return new WP_Error( 'size', __( 'Trikotgröße fehlt. Bitte erneut teilnehmen.', 'ah-hwm27' ) );
		}

		$article = self::reserve_stock_for_size( $size );
		if ( is_wp_error( $article ) ) {
			return $article;
		}

		$profile['article']         = $article;
		$profile['confirmed']       = 1;
		$profile['confirmed_at']    = time();
		$profile['name']            = self::account_display_name( $uid );
		$profile['email']           = self::account_email( $uid );
		$profile['team']            = self::account_team( $uid );
		unset( $profile['confirm_token'], $profile['confirm_sent_at'] );
		update_user_meta( $uid, self::META_PROFILE, $profile );

		if ( ! get_user_meta( $uid, self::META_TIPS, true ) ) {
			update_user_meta( $uid, self::META_TIPS, array() );
		}

		return true;
	}

	/**
	 * @param string $size Size key.
	 * @return string|WP_Error article slug
	 */
	private static function reserve_stock_for_size( $size ) {
		return self::with_stock_lock(
			static function () use ( $size ) {
				$stock   = get_option( self::OPT_STOCK, array() );
				$by_size = self::tracks_jersey_by_size( $stock );
				$article = 'jersey';

				if ( $by_size ) {
					if ( self::stock_article_left( $stock, 'jersey' ) <= 0 || (int) ( $stock['jersey'][ $size ] ?? 0 ) <= 0 ) {
						$article = 'shirt';
						if ( (int) ( $stock['shirt'][ $size ] ?? 0 ) <= 0 ) {
							return new WP_Error( 'sold_out', __( 'Diese Größe ist leider ausverkauft. Bitte eine andere Größe wählen und erneut teilnehmen.', 'ah-hwm27' ) );
						}
						$stock['shirt'][ $size ] = (int) $stock['shirt'][ $size ] - 1;
					} else {
						$stock['jersey'][ $size ] = (int) $stock['jersey'][ $size ] - 1;
					}
					$stock = self::sync_stock_totals_from_sizes( $stock );
				} elseif ( self::stock_article_left( $stock, 'jersey' ) <= 0 ) {
					$article    = 'shirt';
					$shirt_left = self::stock_article_left( $stock, 'shirt' );
					if ( $shirt_left <= 0 ) {
						return new WP_Error( 'sold_out', __( 'Leider sind keine Trikots oder T-Shirts mehr verfügbar.', 'ah-hwm27' ) );
					}
					$stock['shirt_left'] = $shirt_left - 1;
				} else {
					$stock['jersey_left'] = self::stock_article_left( $stock, 'jersey' ) - 1;
				}

				update_option( self::OPT_STOCK, $stock, false );
				return $article;
			}
		);
	}

	/**
	 * @param int    $uid       User ID.
	 * @param string $raw_token Klartext-Token.
	 */
	private static function send_confirm_mail( $uid, $raw_token ) {
		$email = self::account_email( $uid );
		if ( '' === $email ) {
			return false;
		}
		$name = self::account_display_name( $uid );
		$url  = add_query_arg(
			array(
				'ah_hwm27_confirm' => '1',
				'u'                => (int) $uid,
				't'                => $raw_token,
			),
			home_url( '/' )
		);

		$subject = 'Tippspiel-Teilnahme bestätigen – Amateurhandball';
		$lines   = array(
			$name ? ( 'Hallo ' . $name . ',' ) : 'Hallo,',
			'',
			'bitte bestätige deine Teilnahme am HEIM WM 27 Tippspiel mit einem Klick auf diesen Link:',
			'',
			$url,
			'',
			'Der Link ist 48 Stunden gültig. Danach kannst du tippen.',
			'',
			'Viele Grüße',
			'Amateurhandball',
		);
		list( $from_email, $from_name ) = self::confirm_mail_from();
		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'From: ' . $from_name . ' <' . $from_email . '>',
		);
		$force_from = static function ( $phpmailer ) use ( $from_email, $from_name ) {
			try {
				$phpmailer->setFrom( $from_email, $from_name, false );
				$phpmailer->Sender = $from_email;
			} catch ( \Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
				unset( $e );
			}
		};
		add_action( 'phpmailer_init', $force_from, 9999 );
		$sent = (bool) wp_mail( $email, $subject, implode( "\n", $lines ), $headers );
		remove_action( 'phpmailer_init', $force_from, 9999 );
		return $sent;
	}

	/**
	 * Absender der Bestätigungsmail.
	 *
	 * Nutzt FairFlock → Formular, wenn dort ein Name steht.
	 * Sonst „Amateurhandball“, nie den WordPress-Standard.
	 *
	 * @return array{0:string,1:string} E-Mail, Name.
	 */
	private static function confirm_mail_from() {
		$name  = 'Amateurhandball';
		$email = sanitize_email( (string) get_option( 'admin_email' ) );

		if ( function_exists( 'fairflock_form_get_opts' ) && function_exists( 'fairflock_form_get_from' ) ) {
			list( $opt_email, $opt_name ) = fairflock_form_get_from( fairflock_form_get_opts() );
			if ( is_email( $opt_email ) ) {
				$email = $opt_email;
			}
			$opt_name = trim( str_replace( array( "\r", "\n", '<', '>' ), '', wp_strip_all_tags( (string) $opt_name ) ) );
			if ( '' !== $opt_name && 'WordPress' !== $opt_name ) {
				$name = $opt_name;
			}
		}

		if ( ! is_email( $email ) ) {
			$host = wp_parse_url( home_url(), PHP_URL_HOST );
			$host = is_string( $host ) ? preg_replace( '/^www\./', '', strtolower( $host ) ) : '';
			$email = 'info@' . ( $host ? $host : 'localhost' );
		}

		return array( $email, $name );
	}

	/**
	 * @param int $uid User ID.
	 * @return bool Ob eine Mail gesendet wurde.
	 */
	private static function resend_confirm_mail( $uid ) {
		if ( self::is_joined( $uid ) || ! self::is_pending( $uid ) ) {
			return false;
		}
		$profile = get_user_meta( $uid, self::META_PROFILE, true );
		if ( ! is_array( $profile ) ) {
			return false;
		}
		$sent_at = (int) ( $profile['confirm_sent_at'] ?? 0 );
		if ( $sent_at > 0 && ( time() - $sent_at ) < self::CONFIRM_RESEND ) {
			return false;
		}

		$raw_token                      = wp_generate_password( 32, false, false );
		$profile['confirm_token']       = hash( 'sha256', $raw_token );
		$profile['confirm_sent_at']     = time();
		$profile['name']                = self::account_display_name( $uid );
		$profile['email']               = self::account_email( $uid );
		$profile['team']                = self::account_team( $uid );
		update_user_meta( $uid, self::META_PROFILE, $profile );

		return self::send_confirm_mail( $uid, $raw_token );
	}

	/**
	 * Serialisiert Bestandsänderungen (GET_LOCK), damit parallele Beitritte nicht Abbuchungen verlieren.
	 *
	 * @param callable $callback Callback that mutates stock.
	 * @return mixed|WP_Error
	 */
	private static function with_stock_lock( $callback ) {
		global $wpdb;
		$lock_name = 'ah_hwm27_stock';
		$got       = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $lock_name, 5 ) );
		if ( 1 !== $got ) {
			return new WP_Error( 'lock', __( 'Der Bestand ist gerade ausgelastet. Bitte in ein paar Sekunden erneut versuchen.', 'ah-hwm27' ) );
		}
		try {
			return $callback();
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}
	}

	private static function age_from_dob( $dob ) {
		try {
			$d = new DateTimeImmutable( $dob );
			$t = new DateTimeImmutable( 'today' );
			return (int) $d->diff( $t )->y;
		} catch ( Exception $e ) {
			return null;
		}
	}

	/**
	 * @param int $uid User ID.
	 * @return string[] Labels of matches with invalid submitted scores.
	 */
	private static function handle_tips( $uid ) {
		if ( ! self::is_joined( $uid ) ) {
			return array();
		}
		$posted  = isset( $_POST['tips'] ) && is_array( $_POST['tips'] ) ? wp_unslash( $_POST['tips'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$current = get_user_meta( $uid, self::META_TIPS, true );
		$current = is_array( $current ) ? $current : array();
		$invalid = array();
		foreach ( get_option( self::OPT_MATCHES, array() ) as $match ) {
			$id = $match['id'];
			if ( self::match_locked( $match ) ) {
				continue;
			}
			if ( ! isset( $posted[ $id ] ) || ! is_array( $posted[ $id ] ) ) {
				continue;
			}
			$h = isset( $posted[ $id ]['h'] ) ? trim( (string) $posted[ $id ]['h'] ) : '';
			$a = isset( $posted[ $id ]['a'] ) ? trim( (string) $posted[ $id ]['a'] ) : '';
			// Beide Felder leer: noch kein Tipp für dieses Spiel, vorhandener Tipp bleibt.
			if ( '' === $h && '' === $a ) {
				continue;
			}
			if ( ! preg_match( '/^\d{1,2}$/', $h ) || ! preg_match( '/^\d{1,2}$/', $a ) ) {
				$invalid[] = self::match_label( $match );
				continue;
			}
			$current[ $id ] = array(
				'h' => (string) (int) $h,
				'a' => (string) (int) $a,
			);
		}
		update_user_meta( $uid, self::META_TIPS, $current );
		self::handle_bonus_tip( $uid );
		return $invalid;
	}

	/**
	 * @param string[] $labels Match labels.
	 */
	private static function invalid_tips_message( $labels ) {
		$labels = array_values( array_filter( array_map( 'strval', (array) $labels ) ) );
		if ( ! $labels ) {
			return 'Einige Tipps waren ungültig und wurden nicht gespeichert. Bitte nur ganze Zahlen von 0 bis 99 eintragen.';
		}
		$shown = array_slice( $labels, 0, 8 );
		$list  = implode( ', ', $shown );
		if ( count( $labels ) > 8 ) {
			$list .= ' und ' . ( count( $labels ) - 8 ) . ' weitere';
		}
		return 'Einige Tipps waren ungültig und wurden nicht gespeichert: ' . $list . '. Bitte beide Tore als ganze Zahl von 0 bis 99 eintragen. Negative Zahlen und unvollständige Felder sind nicht erlaubt.';
	}

	private static function handle_bonus_tip( $uid ) {
		if ( self::bonus_locked() ) {
			return;
		}
		$nations = self::tournament_nations();
		$allowed = array();
		foreach ( $nations as $nation ) {
			$allowed[ self::team_key( $nation ) ] = $nation;
		}
		$winner_raw = isset( $_POST['bonus_winner'] ) ? sanitize_text_field( wp_unslash( $_POST['bonus_winner'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$winner     = '';
		if ( '' !== $winner_raw && isset( $allowed[ self::team_key( $winner_raw ) ] ) ) {
			$winner = $allowed[ self::team_key( $winner_raw ) ];
		}

		$semis_in = isset( $_POST['bonus_semis'] ) && is_array( $_POST['bonus_semis'] ) ? wp_unslash( $_POST['bonus_semis'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! $semis_in && isset( $_POST['bonus_semi'] ) && is_array( $_POST['bonus_semi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$semis_in = wp_unslash( $_POST['bonus_semi'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		$semis    = array();
		foreach ( $semis_in as $item ) {
			$name = sanitize_text_field( (string) $item );
			$key  = self::team_key( $name );
			if ( isset( $allowed[ $key ] ) && ! isset( $semis[ $key ] ) ) {
				$semis[ $key ] = $allowed[ $key ];
			}
		}
		$semis = array_values( $semis );
		if ( count( $semis ) > 4 ) {
			$semis = array_slice( $semis, 0, 4 );
		}

		// Unvollständig: nichts überschreiben (Tipp-Speichern bleibt möglich).
		if ( '' === $winner || count( $semis ) < 4 ) {
			return;
		}

		update_user_meta(
			$uid,
			self::META_BONUS,
			array(
				'winner' => $winner,
				'semis'  => $semis,
				'locked' => 0,
			)
		);
	}

	private static function handle_results() {
		$posted  = isset( $_POST['results'] ) && is_array( $_POST['results'] ) ? wp_unslash( $_POST['results'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$results = get_option( self::OPT_RESULTS, array() );
		if ( ! is_array( $results ) ) {
			$results = array();
		}
		foreach ( (array) get_option( self::OPT_MATCHES, array() ) as $match ) {
			$id = $match['id'] ?? '';
			if ( ! $id || ! isset( $posted[ $id ] ) || ! is_array( $posted[ $id ] ) ) {
				continue;
			}
			// Ergebnisse erst nach Anpfiff (nicht schon in der 5-Min-Tipp-Sperre).
			if ( ! self::match_kickoff_passed( $match ) ) {
				continue;
			}
			$h     = isset( $posted[ $id ]['h'] ) ? trim( (string) $posted[ $id ]['h'] ) : '';
			$a     = isset( $posted[ $id ]['a'] ) ? trim( (string) $posted[ $id ]['a'] ) : '';
			$clear = ! empty( $_POST['results_clear'][ $id ] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			if ( $clear && ( '' === $h || '' === $a ) ) {
				unset( $results[ $id ] );
				continue;
			}
			// Leere Felder lassen ein vorhandenes Ergebnis unangetastet (kein stilles Löschen).
			if ( '' === $h || '' === $a ) {
				continue;
			}
			$results[ $id ] = array(
				'h' => (string) max( 0, min( 99, (int) $h ) ),
				'a' => (string) max( 0, min( 99, (int) $a ) ),
			);
		}
		update_option( self::OPT_RESULTS, $results, false );
	}

	private static function handle_stock() {
		self::save_stock_from_request( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}

	/**
	 * @param array<string,mixed> $request Request data.
	 */
	private static function save_stock_from_request( $request ) {
		$stock = get_option( self::OPT_STOCK, array() );
		if ( ! is_array( $stock ) ) {
			$stock = array();
		}
		if ( ! isset( $stock['jersey'] ) || ! is_array( $stock['jersey'] ) ) {
			$stock['jersey'] = array_fill_keys( self::SIZES, 0 );
		}
		if ( ! isset( $stock['shirt'] ) || ! is_array( $stock['shirt'] ) ) {
			$stock['shirt'] = array_fill_keys( self::SIZES, 0 );
		}

		$stock['track_jersey_by_size'] = empty( $request['track_jersey_by_size'] ) ? 0 : 1;

		if ( isset( $request['jersey_left'] ) ) {
			$stock['jersey_left'] = max( 0, (int) $request['jersey_left'] );
		}
		if ( isset( $request['jersey_total'] ) ) {
			$stock['jersey_total'] = max( 0, (int) $request['jersey_total'] );
		}
		if ( isset( $request['shirt_total'] ) ) {
			$stock['shirt_total'] = max( 0, (int) $request['shirt_total'] );
		}
		if ( isset( $request['shirt_left'] ) ) {
			$stock['shirt_left'] = max( 0, (int) $request['shirt_left'] );
		}

		if ( ! empty( $stock['track_jersey_by_size'] ) && isset( $request['jersey'] ) && is_array( $request['jersey'] ) ) {
			foreach ( self::SIZES as $size ) {
				if ( isset( $request['jersey'][ $size ] ) ) {
					$stock['jersey'][ $size ] = max( 0, (int) $request['jersey'][ $size ] );
				}
			}
		} elseif ( isset( $request['jersey_m'] ) ) {
			$stock['jersey']['M'] = max( 0, (int) $request['jersey_m'] );
		}

		if ( ! empty( $stock['track_jersey_by_size'] ) && isset( $request['shirt'] ) && is_array( $request['shirt'] ) ) {
			foreach ( self::SIZES as $size ) {
				if ( isset( $request['shirt'][ $size ] ) ) {
					$stock['shirt'][ $size ] = max( 0, (int) $request['shirt'][ $size ] );
				}
			}
		}

		if ( isset( $request['jersey_total'] ) && ! isset( $request['jersey_left'] ) ) {
			$stock['jersey_left'] = (int) $stock['jersey_total'];
		}
		if ( isset( $request['shirt_total'] ) && ! isset( $request['shirt_left'] ) ) {
			$stock['shirt_left'] = (int) $stock['shirt_total'];
		}

		if ( ! empty( $stock['track_jersey_by_size'] ) ) {
			$stock = self::sync_stock_totals_from_sizes( $stock );
		}

		update_option( self::OPT_STOCK, $stock, false );
		return $stock;
	}

	/**
	 * @param array<string,mixed> $stock Stock option.
	 */
	public static function tracks_jersey_by_size( $stock = null ) {
		if ( null === $stock ) {
			$stock = get_option( self::OPT_STOCK, array() );
		}
		return ! empty( $stock['track_jersey_by_size'] );
	}

	/**
	 * Summe der Einzelgrößen XS–3XL.
	 *
	 * @param array<string,mixed> $stock   Stock option.
	 * @param string              $article jersey|shirt.
	 */
	public static function stock_sizes_sum( $stock, $article ) {
		$sum   = 0;
		$sizes = ( is_array( $stock ) && isset( $stock[ $article ] ) && is_array( $stock[ $article ] ) ) ? $stock[ $article ] : array();
		foreach ( self::SIZES as $size ) {
			$sum += max( 0, (int) ( $sizes[ $size ] ?? 0 ) );
		}
		return $sum;
	}

	/**
	 * Verfügbare Stückzahl. Bei Größenführung gilt die Summe der Einzelgrößen.
	 *
	 * @param array<string,mixed> $stock   Stock option.
	 * @param string              $article jersey|shirt.
	 */
	public static function stock_article_left( $stock, $article = 'jersey' ) {
		if ( ! is_array( $stock ) ) {
			$stock = array();
		}
		if ( self::tracks_jersey_by_size( $stock ) ) {
			return self::stock_sizes_sum( $stock, $article );
		}
		if ( 'shirt' === $article ) {
			return max( 0, (int) ( $stock['shirt_left'] ?? $stock['shirt_total'] ?? 0 ) );
		}
		return max( 0, (int) ( $stock['jersey_left'] ?? 0 ) );
	}

	/**
	 * Gesamtbestand aus den Einzelgrößen ableiten. Größenwerte selbst bleiben unverändert.
	 *
	 * @param array<string,mixed> $stock Stock option.
	 * @return array<string,mixed>
	 */
	private static function sync_stock_totals_from_sizes( $stock ) {
		if ( ! is_array( $stock ) ) {
			return array();
		}
		$stock['jersey_left'] = self::stock_sizes_sum( $stock, 'jersey' );
		$stock['shirt_left']  = self::stock_sizes_sum( $stock, 'shirt' );
		return $stock;
	}

	public static function ajax_teams() {
		check_ajax_referer( self::NONCE, 'nonce' );
		$q = isset( $_POST['q'] ) ? self::normalize_team( wp_unslash( $_POST['q'] ) ) : '';
		$q_l = strtolower( $q );
		$items = array();
		foreach ( self::suggested_teams() as $team ) {
			if ( $q_l && false === strpos( strtolower( $team ), $q_l ) ) {
				continue;
			}
			$lead_id = self::team_lead_id( $team );
			$items[] = array(
				'name'     => $team,
				'count'    => self::team_count( $team ),
				'lead'     => $lead_id > 0 ? self::team_lead_short_name( $team ) : '',
				'has_lead' => $lead_id > 0,
			);
		}
		usort(
			$items,
			static function ( $a, $b ) {
				return $b['count'] <=> $a['count'] ?: strcasecmp( $a['name'], $b['name'] );
			}
		);
		wp_send_json_success( array( 'items' => array_slice( $items, 0, 8 ) ) );
	}

	public static function admin_bar( $bar ) {
		if ( ! is_object( $bar ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'ah-hwm27',
				'title' => 'Tippspiel',
				'href'  => self::admin_page_url(),
			)
		);
		$bar->add_node(
			array(
				'id'     => 'ah-hwm27-results',
				'parent' => 'ah-hwm27',
				'title'  => 'Ergebnisse',
				'href'   => self::admin_page_url( 'ergebnisse' ),
			)
		);
		$bar->add_node(
			array(
				'id'     => 'ah-hwm27-matches',
				'parent' => 'ah-hwm27',
				'title'  => 'Spiele',
				'href'   => self::admin_page_url( 'spiele' ),
			)
		);
	}

	public static function admin_menu() {
		add_submenu_page(
			'woocommerce',
			'HEIM WM Tippspiel',
			'HEIM WM Tippspiel',
			'manage_woocommerce',
			'ah-hwm27',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * @param string $tab Tab slug.
	 * @param array<string,string> $extra Extra query args.
	 */
	public static function admin_page_url( $tab = 'uebersicht', $extra = array() ) {
		$args = array_merge(
			array(
				'page' => 'ah-hwm27',
				'tab'  => $tab,
			),
			$extra
		);
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	public static function admin_current_tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'uebersicht'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ok  = array( 'uebersicht', 'gewinner', 'spiele', 'laender', 'ergebnisse', 'bestand', 'teilnehmer', 'titelbilder', 'bedingungen', 'popups', 'zuruecksetzen' );
		return in_array( $tab, $ok, true ) ? $tab : 'uebersicht';
	}

	/**
	 * Mannschaften mit mind. SHIP_MIN bestätigten Mitspielern, absteigend nach Anzahl.
	 *
	 * @return array<int,array{team:string,count:int}>
	 */
	public static function teams_ready_for_shipping() {
		$teams = (array) get_option( self::OPT_TEAMS, array() );
		$rows  = array();
		foreach ( $teams as $team ) {
			$n = self::team_count( $team );
			if ( $n < self::SHIP_MIN ) {
				continue;
			}
			$rows[] = array(
				'team'  => (string) $team,
				'count' => $n,
			);
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return ( $b['count'] <=> $a['count'] ) ?: strcasecmp( $a['team'], $b['team'] );
			}
		);
		return $rows;
	}

	public static function admin_assets( $hook ) {
		if ( 'woocommerce_page_ah-hwm27' !== $hook ) {
			return;
		}
		$css = '
.ah-hwm27-admin{max-width:1100px}
.ah-hwm27-admin .ah-admin-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin:16px 0 24px}
.ah-hwm27-admin .ah-admin-card{background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:14px 16px}
.ah-hwm27-admin .ah-admin-card strong{display:block;font-size:1.6rem;line-height:1.2;margin-bottom:4px}
.ah-hwm27-admin .ah-admin-card span{color:#646970;font-size:12px}
.ah-hwm27-admin .ah-admin-panel{background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:18px 20px;margin:0 0 18px}
.ah-hwm27-admin .ah-admin-panel h2{margin-top:0;padding-top:0;font-size:1.15rem}
.ah-hwm27-admin .ah-admin-actions{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 0}
.ah-hwm27-admin .ah-match-grid{width:100%;border-collapse:collapse}
.ah-hwm27-admin .ah-match-grid th,.ah-hwm27-admin .ah-match-grid td{padding:10px 8px;vertical-align:middle;border-bottom:1px solid #dcdcde}
.ah-hwm27-admin .ah-match-grid input[type=text],
.ah-hwm27-admin .ah-match-grid input[type=datetime-local]{width:100%;max-width:220px}
.ah-hwm27-admin .ah-drag-col{width:36px;cursor:grab;color:#787c82;text-align:center}
.ah-hwm27-admin .ah-drag-col .dashicons{margin-top:4px}
.ah-hwm27-admin .ah-match-grid tr.ui-sortable-helper{display:table;background:#fff;box-shadow:0 4px 14px rgba(0,0,0,.12)}
.ah-hwm27-admin .ah-match-grid tr.ui-sortable-placeholder{visibility:visible!important;background:#f0f6fc;outline:1px dashed #2271b1}
.ah-hwm27-admin .ah-match-grid tr.ui-sortable-placeholder td{border-bottom:0}
.ah-hwm27-admin .ah-double-col{width:88px;text-align:center}
.ah-hwm27-admin .ah-delete-col{width:48px;text-align:center}
.ah-hwm27-admin .ah-delete-col .button-link-delete{color:#b32d2e;border:0;background:transparent;cursor:pointer;padding:4px}
.ah-hwm27-admin .ah-delete-col .button-link-delete:hover{color:#8a2424}
.ah-hwm27-admin .ah-score-row{display:flex;align-items:center;gap:10px}
.ah-hwm27-admin .ah-score-row input[type=number]{
	width:4.5rem;height:3rem;font-size:1.4rem;font-weight:700;text-align:center;
	border:2px solid #8c8f94;border-radius:6px
}
.ah-hwm27-admin .ah-score-row input[type=number]:focus{border-color:#2271b1;box-shadow:0 0 0 1px #2271b1;outline:0}
.ah-hwm27-admin .ah-score-colon{font-size:1.5rem;font-weight:700;color:#1d2327}
.ah-hwm27-admin .ah-match-meta{color:#646970;font-size:12px;margin-top:4px}
.ah-hwm27-admin .ah-badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#f0f0f1;color:#1d2327}
.ah-hwm27-admin .ah-badge.is-open{background:#fcf0e3;color:#9a5b00}
.ah-hwm27-admin .ah-badge.is-done{background:#edfaef;color:#1e6e34}
.ah-hwm27-admin .ah-badge.is-live{background:#e7f0fa;color:#135e96}
.ah-hwm27-admin .ah-sticky-bar{
	position:sticky;bottom:0;z-index:20;background:#f6f7f7;border-top:1px solid #c3c4c7;
	padding:12px 0;margin-top:16px;display:flex;gap:10px;align-items:center;flex-wrap:wrap
}
.ah-hwm27-admin .ah-add-grid{display:grid;grid-template-columns:1.2fr 1.2fr 1fr auto auto;gap:10px;align-items:end}
@media (max-width:900px){.ah-hwm27-admin .ah-add-grid{grid-template-columns:1fr 1fr}}
.ah-hwm27-admin .ah-field label{display:block;font-weight:600;margin-bottom:4px}
.ah-hwm27-admin .ah-field input[type=text],
.ah-hwm27-admin .ah-field input[type=datetime-local]{width:100%}
.ah-hwm27-admin .ah-filter-bar{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.ah-hwm27-admin .ah-filter-bar a{text-decoration:none}
.ah-hwm27-admin .ah-filter-bar a.is-active{font-weight:700}
.ah-hwm27-admin .ah-empty{padding:18px;background:#f6f7f7;border:1px dashed #c3c4c7;border-radius:4px;color:#646970}
.ah-hwm27-admin .ah-team-block{margin:0 0 22px}
.ah-hwm27-admin .ah-team-block h3{margin:0 0 8px;font-size:1rem}
.ah-hwm27-admin .ah-hero-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}
.ah-hwm27-admin .ah-hero-pick{border:1px solid #dcdcde;border-radius:4px;padding:14px}
.ah-hwm27-admin .ah-hero-pick h3{margin:0 0 10px;font-size:1rem}
.ah-hwm27-admin .ah-hero-preview img{display:block;width:100%;aspect-ratio:16/6;object-fit:cover;border-radius:4px}
.ah-hwm27-admin .ah-hero-empty{display:grid;place-items:center;aspect-ratio:16/6;margin:0;background:#f6f7f7;border:1px dashed #c3c4c7;border-radius:4px;color:#646970}
.ah-hwm27-admin .ah-hero-empty[hidden],.ah-hwm27-admin .ah-hero-preview[hidden],.ah-hwm27-admin [data-hero-remove][hidden]{display:none}
';
		wp_register_style( 'ah-hwm27-admin', false, array(), self::VERSION );
		wp_enqueue_style( 'ah-hwm27-admin' );
		wp_add_inline_style( 'ah-hwm27-admin', $css );

		$js = <<<'JS'
(function($){
	document.querySelectorAll('.ah-score-row input[type=number]').forEach(function(input){
		input.addEventListener('keydown', function(e){
			if(e.key!=='Enter' && e.key!==':') return;
			e.preventDefault();
			var row=input.closest('.ah-score-row');
			if(!row) return;
			var inputs=row.querySelectorAll('input[type=number]');
			var idx=Array.prototype.indexOf.call(inputs, input);
			if(idx===0 && inputs[1]){ inputs[1].focus(); inputs[1].select(); }
			else {
				var next=row.closest('tr');
				next=next && next.nextElementSibling;
				while(next && !next.querySelector('.ah-score-row input')) next=next.nextElementSibling;
				var first=next && next.querySelector('.ah-score-row input');
				if(first){ first.focus(); first.select(); }
			}
		});
		input.addEventListener('focus', function(){ input.select(); });
	});
	var toggle=document.getElementById('track_jersey_by_size');
	var jersey=document.getElementById('ah-hwm27-jersey-sizes');
	var shirt=document.getElementById('ah-hwm27-shirt-sizes');
	if(toggle && jersey){
		function sync(){
			jersey.hidden=!toggle.checked;
			if(shirt) shirt.hidden=!toggle.checked;
		}
		toggle.addEventListener('change', sync);
		sync();
	}
	document.querySelectorAll('[data-clear-result]').forEach(function(btn){
		btn.addEventListener('click', function(e){
			e.preventDefault();
			var row=btn.closest('tr');
			if(!row) return;
			row.querySelectorAll('.ah-score-row input[type=number]').forEach(function(i){ i.value=''; });
			var flag=row.querySelector('[data-clear-flag]');
			if(flag) flag.value='1';
		});
	});
	var $tbody=$('#ah-hwm27-matches-body');
	if($tbody.length && $.fn.sortable){
		$tbody.sortable({
			handle:'.ah-drag-handle',
			axis:'y',
			helper:function(e,ui){
				ui.children().each(function(){ $(this).width($(this).width()); });
				return ui;
			},
			placeholder:'ui-sortable-placeholder',
			update:function(){
				$tbody.find('tr').each(function(){
					var id=$(this).attr('data-match-id');
					$(this).find('.ah-match-order').val(id);
				});
			}
		});
	}
	$(document).on('click','[data-hero-choose]',function(e){
		e.preventDefault();
		if(!window.wp || !wp.media) return;
		var $box=$(this).closest('[data-hero-pick]');
		var frame=wp.media({title:'Titelbild wählen',button:{text:'Als Titelbild verwenden'},library:{type:'image'},multiple:false});
		frame.on('select',function(){
			var att=frame.state().get('selection').first().toJSON();
			var url=(att.sizes && (att.sizes.medium_large||att.sizes.large||att.sizes.full)||att).url;
			$box.find('[data-hero-id]').val(att.id);
			$box.find('.ah-hero-preview img').attr('src',url);
			$box.find('.ah-hero-preview').prop('hidden',false);
			$box.find('.ah-hero-empty').prop('hidden',true);
			$box.find('[data-hero-remove]').prop('hidden',false);
		});
		frame.open();
	});
	$(document).on('click','[data-hero-remove]',function(e){
		e.preventDefault();
		var $box=$(this).closest('[data-hero-pick]');
		$box.find('[data-hero-id]').val('');
		$box.find('.ah-hero-preview').prop('hidden',true);
		$box.find('.ah-hero-empty').prop('hidden',false);
		$(this).prop('hidden',true);
	});
	$(document).on('click','[data-delete-match]',function(e){
		e.preventDefault();
		var $row=$(this).closest('tr');
		var label=($row.find('input[name$="[home]"]').val()||'')+' – '+($row.find('input[name$="[away]"]').val()||'');
				if(!window.confirm('Dieses Spiel wirklich löschen?\n'+label)) return;
		$row.remove();
	});
	function ahSyncStockTotals(){
		var track=document.getElementById('track_jersey_by_size');
		if(!track || !track.checked) return;
		function sum(prefix){
			var total=0;
			document.querySelectorAll('input[name^="'+prefix+'["]').forEach(function(input){
				total += Math.max(0, parseInt(input.value, 10) || 0);
			});
			return total;
		}
		var jersey=document.getElementById('jersey_left');
		var shirt=document.getElementById('shirt_left');
		if(jersey){ jersey.value=String(sum('jersey')); }
		if(shirt){ shirt.value=String(sum('shirt')); }
	}
	document.querySelectorAll('#ah-hwm27-jersey-sizes input, #ah-hwm27-shirt-sizes input, #track_jersey_by_size').forEach(function(el){
		el.addEventListener('input', ahSyncStockTotals);
		el.addEventListener('change', ahSyncStockTotals);
	});
	ahSyncStockTotals();
})(jQuery);
JS;
		if ( 'titelbilder' === self::admin_current_tab() ) {
			wp_enqueue_media();
		}
		wp_register_script( 'ah-hwm27-admin', false, array( 'jquery', 'jquery-ui-sortable' ), self::VERSION, true );
		wp_enqueue_script( 'ah-hwm27-admin' );
		wp_add_inline_script( 'ah-hwm27-admin', $js );
	}

	public static function admin_handle_save() {
		if ( ! is_admin() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( ! empty( $_GET['ah_hwm27_export'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			check_admin_referer( self::NONCE, 'ah_nonce' );
			self::admin_export_participants_csv();
			exit;
		}

		if ( empty( $_POST['ah_hwm27_admin'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		check_admin_referer( self::NONCE, 'ah_nonce' );
		$action = sanitize_key( wp_unslash( $_POST['ah_hwm27_admin'] ) );
		$msg    = 'Gespeichert.';
		$tab    = 'uebersicht';

		switch ( $action ) {
			case 'add_match':
				$added = self::admin_add_match_from_request( wp_unslash( $_POST ) );
				$msg   = $added ? 'Das Spiel wurde hinzugefügt.' : 'Spiel nicht gespeichert – bitte Heim, Gast und gültige Anstoßzeit angeben.';
				$tab   = 'spiele';
				break;
			case 'save_matches':
				self::admin_save_matches_from_request( wp_unslash( $_POST ) );
				$msg = 'Die Spiele wurden gespeichert.';
				$tab = 'spiele';
				break;
			case 'save_results':
				self::handle_results();
				$msg = 'Die Ergebnisse wurden gespeichert. Nur Spiele nach Anpfiff; leere Felder ändern nichts.';
				$tab = 'ergebnisse';
				break;
			case 'save_bonus_results':
				self::admin_save_bonus_results( wp_unslash( $_POST ) );
				$msg = 'Bonus-Auswertung gespeichert.';
				$tab = 'ergebnisse';
				break;
			case 'save_stock':
				self::save_stock_from_request( wp_unslash( $_POST ) );
				$msg = 'Der Bestand wurde gespeichert.';
				$tab = 'bestand';
				break;
			case 'save_heroes':
				$posted = isset( $_POST['heroes'] ) && is_array( $_POST['heroes'] ) ? wp_unslash( $_POST['heroes'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$old    = get_option( self::OPT_HEROES, array() );
				$old    = is_array( $old ) ? $old : array();
				$heroes = array();
				$keys   = array_merge( array_keys( self::hero_areas() ), array( 'hintergrund' ) );
				foreach ( $keys as $key ) {
					if ( array_key_exists( $key, $posted ) ) {
						$id = absint( $posted[ $key ] );
						if ( $id && wp_attachment_is_image( $id ) ) {
							$heroes[ $key ] = $id;
						}
					} elseif ( ! empty( $old[ $key ] ) && wp_attachment_is_image( (int) $old[ $key ] ) ) {
						$heroes[ $key ] = (int) $old[ $key ];
					}
				}
				update_option( self::OPT_HEROES, $heroes, false );
				$msg = 'Die Titelbilder wurden gespeichert.';
				$tab = 'titelbilder';
				break;
			case 'save_nations':
				$raw   = isset( $_POST['ah_nations'] ) ? wp_unslash( $_POST['ah_nations'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$lines = preg_split( '/\R/u', is_string( $raw ) ? $raw : '' );
				$names = self::clean_nation_list( is_array( $lines ) ? $lines : array() );
				if ( ! $names ) {
					delete_option( self::OPT_NATIONS );
					$msg = 'Länderliste geleert. Die Bonusfragen nutzen wieder die Mannschaften aus den Spielen.';
				} else {
					update_option( self::OPT_NATIONS, $names, false );
					$msg = sprintf( '%d Länder gespeichert.', count( $names ) );
				}
				$tab = 'laender';
				break;
			case 'save_terms':
				$raw = isset( $_POST['ah_terms'] ) ? wp_unslash( $_POST['ah_terms'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$html = is_string( $raw ) ? trim( wp_kses_post( $raw ) ) : '';
				if ( '' === wp_strip_all_tags( $html ) ) {
					delete_option( self::OPT_TERMS );
					$msg = 'Die Teilnahmebedingungen wurden auf den Standard zurückgesetzt.';
				} else {
					update_option( self::OPT_TERMS, $html, false );
					$msg = 'Die Teilnahmebedingungen wurden gespeichert.';
				}
				$tab = 'bedingungen';
				break;
			case 'save_popups':
				$defaults = self::default_popup_copy();
				$posted   = isset( $_POST['ah_popups'] ) ? wp_unslash( $_POST['ah_popups'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$posted   = is_array( $posted ) ? $posted : array();
				$clean    = array();
				$all_empty = true;
				foreach ( $defaults as $key => $fields ) {
					$block = isset( $posted[ $key ] ) && is_array( $posted[ $key ] ) ? $posted[ $key ] : array();
					$clean[ $key ] = array();
					foreach ( $fields as $field => $fallback ) {
						$val = isset( $block[ $field ] ) ? sanitize_text_field( (string) $block[ $field ] ) : '';
						$clean[ $key ][ $field ] = $val;
						if ( '' !== trim( $val ) ) {
							$all_empty = false;
						}
					}
				}
				if ( $all_empty ) {
					delete_option( self::OPT_POPUPS );
					$msg = 'Popup-Texte auf Standard zurückgesetzt.';
				} else {
					update_option( self::OPT_POPUPS, $clean, false );
					$msg = 'Popup-Texte wurden gespeichert.';
				}
				$tab = 'popups';
				break;
			case 'delete_participant':
				$deleted = self::admin_delete_participant( isset( $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0 );
				$msg     = $deleted ? 'Teilnehmer wurde gelöscht. Bestand wurde zurückgebucht.' : 'Teilnehmer konnte nicht gelöscht werden.';
				$tab     = 'teilnehmer';
				break;
			case 'delete_team':
				$team_name = isset( $_POST['team'] ) ? self::normalize_team( wp_unslash( $_POST['team'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$removed   = self::admin_delete_team( $team_name );
				if ( is_wp_error( $removed ) ) {
					$msg = $removed->get_error_message();
				} else {
					$msg = 'Mannschaft „' . $team_name . '“ wurde gelöscht.';
				}
				$tab = 'teilnehmer';
				break;
			case 'reset_all':
				$confirm = isset( $_POST['ah_reset_confirm'] ) ? trim( (string) wp_unslash( $_POST['ah_reset_confirm'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$tab     = 'zuruecksetzen';
				if ( ! self::is_reset_confirm_word( $confirm ) ) {
					$msg = 'Zurücksetzen abgebrochen – bitte genau ZURÜCKSETZEN eintippen.';
					break;
				}
				$stats = self::admin_reset_all();
				$msg   = sprintf(
					'Tippspiel zurückgesetzt: %1$d Teilnehmer, %2$d Tipps, %3$d Mannschafts-Zuordnungen entfernt. Spiele, Bestand und Teams sind auf Werkseinstellung.',
					(int) ( $stats['profiles'] ?? 0 ),
					(int) ( $stats['tips'] ?? 0 ),
					(int) ( $stats['teams'] ?? 0 )
				);
				break;
			default:
				return;
		}

		wp_safe_redirect(
			self::admin_page_url(
				$tab,
				array(
					'updated' => rawurlencode( $msg ),
				)
			)
		);
		exit;
	}

	/**
	 * @param array<string,mixed> $request Request.
	 */
	/**
	 * @param array<string,mixed> $request Request.
	 * @return bool True wenn angelegt.
	 */
	private static function admin_add_match_from_request( $request ) {
		$home = isset( $request['new_home'] ) ? sanitize_text_field( $request['new_home'] ) : '';
		$away = isset( $request['new_away'] ) ? sanitize_text_field( $request['new_away'] ) : '';
		$when = isset( $request['new_when'] ) ? sanitize_text_field( $request['new_when'] ) : '';
		$when = self::normalize_match_when_local( $when );
		if ( '' === $home || '' === $away || '' === $when ) {
			return false;
		}
		$matches   = get_option( self::OPT_MATCHES, array() );
		$matches   = is_array( $matches ) ? $matches : array();
		$matches[] = array(
			'id'     => self::next_match_id( $matches ),
			'when'   => $when,
			'home'   => $home,
			'away'   => $away,
			'double' => empty( $request['new_double'] ) ? 0 : 1,
		);
		self::persist_matches( $matches );
		return true;
	}

	/**
	 * @param array<string,mixed> $request Request.
	 */
	private static function admin_save_matches_from_request( $request ) {
		$posted = isset( $request['matches'] ) && is_array( $request['matches'] ) ? $request['matches'] : array();
		$order  = isset( $request['match_order'] ) && is_array( $request['match_order'] ) ? $request['match_order'] : array_keys( $posted );
		$order  = array_values( array_unique( array_map( 'sanitize_key', $order ) ) );

		$old_ids = array();
		foreach ( (array) get_option( self::OPT_MATCHES, array() ) as $old ) {
			if ( ! empty( $old['id'] ) ) {
				$old_ids[] = sanitize_key( $old['id'] );
			}
		}

		$out = array();
		foreach ( $order as $id ) {
			if ( ! $id || ! isset( $posted[ $id ] ) || ! is_array( $posted[ $id ] ) ) {
				continue;
			}
			$row  = $posted[ $id ];
			$home = isset( $row['home'] ) ? sanitize_text_field( $row['home'] ) : '';
			$away = isset( $row['away'] ) ? sanitize_text_field( $row['away'] ) : '';
			$when = isset( $row['when'] ) ? self::normalize_match_when_local( sanitize_text_field( $row['when'] ) ) : '';
			if ( '' === $home || '' === $away || '' === $when ) {
				continue;
			}
			$out[] = array(
				'id'     => $id,
				'when'   => $when,
				'home'   => $home,
				'away'   => $away,
				'double' => empty( $row['double'] ) ? 0 : 1,
			);
		}
		self::persist_matches( $out );

		$kept    = array_map(
			static function ( $m ) {
				return $m['id'];
			},
			$out
		);
		$deleted = array_diff( $old_ids, $kept );
		if ( $deleted ) {
			$results = get_option( self::OPT_RESULTS, array() );
			if ( is_array( $results ) ) {
				foreach ( $deleted as $id ) {
					unset( $results[ $id ] );
				}
				update_option( self::OPT_RESULTS, $results, false );
			}
		}
	}

	/**
	 * @param array<int,array<string,mixed>> $matches Matches.
	 */
	private static function persist_matches( $matches ) {
		update_option( self::OPT_MATCHES, array_values( $matches ), false );
	}

	/**
	 * @param array<int,array<string,mixed>> $matches Matches.
	 */
	private static function next_match_id( $matches ) {
		$max = 0;
		foreach ( $matches as $match ) {
			if ( preg_match( '/^m(\d+)$/', (string) ( $match['id'] ?? '' ), $m ) ) {
				$max = max( $max, (int) $m[1] );
			}
		}
		return 'm' . str_pad( (string) ( $max + 1 ), 2, '0', STR_PAD_LEFT );
	}

	/**
	 * Matches are stored as wall-clock strings (site local, no TZ).
	 */
	private static function match_when_input_value( $when ) {
		$when = trim( (string) $when );
		if ( '' === $when ) {
			return '';
		}
		if ( preg_match( '/^(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2})/', $when, $m ) ) {
			return $m[1] . 'T' . $m[2];
		}
		$ts = strtotime( $when );
		return $ts ? date_i18n( 'Y-m-d\TH:i', $ts ) : '';
	}

	private static function normalize_match_when_local( $raw ) {
		$raw = trim( str_replace( 'T', ' ', (string) $raw ) );
		if ( '' === $raw ) {
			return '';
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw ) ) {
			return $raw . ':00';
		}
		if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $raw ) ) {
			return $raw;
		}
		return '';
	}

	/**
	 * Entfernt Tippspiel-Teilnahme (nicht das WP-Konto) und bucht Bestand zurück.
	 *
	 * @param int $user_id User ID.
	 */
	private static function admin_delete_participant( $user_id ) {
		$user_id = (int) $user_id;
		if ( $user_id <= 0 || ! self::is_joined( $user_id ) ) {
			return false;
		}

		$profile = get_user_meta( $user_id, self::META_PROFILE, true );
		$profile = is_array( $profile ) ? $profile : array();
		$size    = isset( $profile['size'] ) ? (string) $profile['size'] : '';
		$article = isset( $profile['article'] ) ? (string) $profile['article'] : 'jersey';

		$restored = self::with_stock_lock(
			static function () use ( $size, $article ) {
				$stock = get_option( self::OPT_STOCK, array() );
				if ( ! is_array( $stock ) ) {
					$stock = array();
				}
				$by_size = self::tracks_jersey_by_size( $stock );

				if ( 'shirt' === $article ) {
					if ( $by_size && '' !== $size && isset( $stock['shirt'][ $size ] ) ) {
						$stock['shirt'][ $size ] = (int) $stock['shirt'][ $size ] + 1;
					}
					if ( ! $by_size ) {
						$stock['shirt_left'] = (int) ( $stock['shirt_left'] ?? 0 ) + 1;
					}
				} else {
					if ( $by_size && '' !== $size && isset( $stock['jersey'][ $size ] ) ) {
						$stock['jersey'][ $size ] = (int) $stock['jersey'][ $size ] + 1;
					}
					if ( ! $by_size ) {
						$stock['jersey_left'] = (int) ( $stock['jersey_left'] ?? 0 ) + 1;
					}
				}
				if ( $by_size ) {
					$stock = self::sync_stock_totals_from_sizes( $stock );
				}
				update_option( self::OPT_STOCK, $stock, false );
				return true;
			}
		);

		if ( is_wp_error( $restored ) ) {
			return false;
		}

		$team = self::normalize_team( $profile['team'] ?? get_user_meta( $user_id, self::META_TEAM, true ) );
		if ( '' !== $team && self::team_lead_id( $team ) === $user_id ) {
			$leads = get_option( self::OPT_LEADS, array() );
			if ( is_array( $leads ) ) {
				unset( $leads[ self::team_key( $team ) ] );
				update_option( self::OPT_LEADS, $leads, false );
			}
		}
		delete_user_meta( $user_id, self::META_PROFILE );
		delete_user_meta( $user_id, self::META_TIPS );
		delete_user_meta( $user_id, self::META_BONUS );
		delete_user_meta( $user_id, self::META_ADDRESS );
		delete_user_meta( $user_id, self::META_TEAM );
		delete_user_meta( $user_id, self::META_SKIP_TEAM );
		if ( '' !== $team && self::team_count( $team ) < 1 && self::team_pending_count( $team ) < 1 ) {
			self::remove_team_record( $team );
		}
		return true;
	}

	private static function admin_export_participants_csv() {
		$filename = 'heim-wm-27-teilnehmer-' . gmdate( 'Ymd-His' ) . '.csv';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );
		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			return;
		}
		fprintf( $out, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );
		fputcsv( $out, array( '#', 'Spielername', 'Name', 'E-Mail', 'Mannschaft', 'Team-Lead', 'Straße', 'PLZ', 'Ort', 'Größe', 'Artikel', 'Punkte', 'Bestätigt am' ), ';' );
		$n = 0;
		foreach ( self::joined_users_sorted() as $uid ) {
			++$n;
			$p    = self::get_profile( $uid );
			$addr = get_user_meta( $uid, self::META_ADDRESS, true );
			$addr = is_array( $addr ) ? $addr : array();
			$lead = self::team_lead_id( (string) ( $p['team'] ?? '' ) ) === (int) $uid ? 'ja' : '';
			fputcsv(
				$out,
				array(
					$n,
					$p['nickname'] ?? '',
					$p['name'] ?? '',
					$p['email'] ?? '',
					$p['team'] ?? '',
					$lead,
					$addr['street'] ?? '',
					$addr['zip'] ?? '',
					$addr['city'] ?? '',
					$p['size'] ?? '',
					$p['article'] ?? '',
					self::user_points( $uid ),
					! empty( $p['confirmed_at'] ) ? wp_date( 'd.m.Y H:i', (int) $p['confirmed_at'] ) : '',
				),
				';'
			);
		}
		fclose( $out );
	}

	public static function render_admin_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$tab = self::admin_current_tab();
		$url = wc_get_account_endpoint_url( self::ENDPOINT );

		echo '<div class="wrap ah-hwm27-admin">';
		echo '<h1>HEIM WM 27 Tippspiel</h1>';
		echo '<p>Zur Teilnehmer-Ansicht: <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">Mein Konto → Tippspiel</a></p>';

		if ( ! empty( $_GET['updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$notice = sanitize_text_field( wp_unslash( $_GET['updated'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$class  = ( false !== stripos( $notice, 'abgebrochen' ) || false !== stripos( $notice, 'nicht' ) || false !== stripos( $notice, 'noch' ) ) ? 'notice-error' : 'notice-success';
			echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
		}

		$tabs = array(
			'uebersicht'    => 'Übersicht',
			'gewinner'      => 'Gewinner',
			'spiele'        => 'Spiele',
			'laender'       => 'Länder',
			'ergebnisse'    => 'Ergebnisse',
			'bestand'       => 'Trikots &amp; T-Shirts',
			'teilnehmer'    => 'Teilnehmer',
			'titelbilder'   => 'Titelbilder',
			'bedingungen'   => 'Teilnahmebedingungen',
			'popups'        => 'Popups',
			'zuruecksetzen' => 'Zurücksetzen',
		);
		echo '<nav class="nav-tab-wrapper wp-clearfix" aria-label="Tippspiel Bereiche">';
		foreach ( $tabs as $slug => $label ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s">%3$s</a>',
				esc_url( self::admin_page_url( $slug ) ),
				$tab === $slug ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		switch ( $tab ) {
			case 'gewinner':
				self::admin_tab_winners();
				break;
			case 'spiele':
				self::admin_tab_matches();
				break;
			case 'laender':
				self::admin_tab_nations();
				break;
			case 'ergebnisse':
				self::admin_tab_results();
				break;
			case 'bestand':
				self::admin_tab_stock();
				break;
			case 'teilnehmer':
				self::admin_tab_participants();
				break;
			case 'titelbilder':
				self::admin_tab_heroes();
				break;
			case 'bedingungen':
				self::admin_tab_terms();
				break;
			case 'popups':
				self::admin_tab_popups();
				break;
			case 'zuruecksetzen':
				self::admin_tab_reset();
				break;
			default:
				self::admin_tab_overview();
		}
		echo '</div>';
	}

	/**
	 * Backend „Länder“: Liste für Turniersieger und Halbfinale.
	 */
	private static function admin_tab_nations() {
		$stored = get_option( self::OPT_NATIONS, null );
		$list   = is_array( $stored ) && $stored ? self::clean_nation_list( $stored ) : self::nations_from_matches();
		$value  = implode( "\n", $list );

		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'laender' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_nations" />';
		echo '<div class="ah-admin-panel"><h2>Teilnehmende Länder</h2>';
		echo '<p class="description">Ein Land pro Zeile. Diese Liste erscheint bei den Bonusfragen (Turniersieger und Halbfinale). Platzhalter wie „Sieger“ oder „TBD“ werden ignoriert. Leer speichern stellt die automatische Liste aus den Spielen wieder her.</p>';
		echo '<textarea name="ah_nations" rows="18" class="large-text code" maxlength="8000">' . esc_textarea( $value ) . '</textarea>';
		echo '</div>';
		echo '<p><button type="submit" class="button button-primary">Länder speichern</button></p>';
		echo '</form>';
	}

	/**
	 * Backend „Popups“: Texte für Übergabe-Dialoge.
	 */
	private static function admin_tab_popups() {
		$defaults = self::default_popup_copy();
		$stored   = get_option( self::OPT_POPUPS, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$labels   = array(
			'after_tips' => 'Nach Tipps abgeben',
			'after_join' => 'Nach Anmeldung / E-Mail-Bestätigung',
		);
		$fields   = array(
			'title'         => 'Titel',
			'text'          => 'Haupttext',
			'team_text'     => 'Zusatz (z. B. Mannschaft / Trikots)',
			'winners_text'  => 'Hinweis Gewinner',
			'btn_primary'   => 'Primär-Button',
			'btn_secondary' => 'Sekundär-Button',
		);

		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'popups' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_popups" />';
		echo '<div class="ah-admin-panel"><h2>Übergabe-Popups</h2>';
		echo '<p class="description">Texte der Dialoge nach dem Tippen und nach der Anmeldungsbestätigung. Leere Felder nutzen den Standard. Alles leer speichern setzt auf Standard zurück.</p>';
		foreach ( $defaults as $key => $fallback ) {
			$block = isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ? $stored[ $key ] : array();
			echo '<h3 style="margin-top:1.5rem">' . esc_html( $labels[ $key ] ?? $key ) . '</h3>';
			echo '<table class="form-table" role="presentation"><tbody>';
			foreach ( $fields as $field => $label ) {
				$val = isset( $block[ $field ] ) && is_string( $block[ $field ] ) && '' !== trim( $block[ $field ] )
					? $block[ $field ]
					: (string) ( $fallback[ $field ] ?? '' );
				echo '<tr><th scope="row"><label for="ah-popup-' . esc_attr( $key . '-' . $field ) . '">' . esc_html( $label ) . '</label></th><td>';
				$name = 'ah_popups[' . $key . '][' . $field . ']';
				if ( in_array( $field, array( 'text', 'team_text', 'winners_text' ), true ) ) {
					echo '<textarea class="large-text" rows="3" id="ah-popup-' . esc_attr( $key . '-' . $field ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
				} else {
					echo '<input type="text" class="regular-text" id="ah-popup-' . esc_attr( $key . '-' . $field ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" />';
				}
				echo '<p class="description">Standard: ' . esc_html( (string) ( $fallback[ $field ] ?? '' ) ) . '</p>';
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
		echo '<p><button type="submit" class="button button-primary">Popup-Texte speichern</button></p>';
		echo '</form>';
	}

	/**
	 * Backend „Teilnahmebedingungen“: Text für die öffentliche Bedingungen-Seite.
	 */
	private static function admin_tab_terms() {
		$stored = get_option( self::OPT_TERMS, '' );
		$value  = ( is_string( $stored ) && '' !== trim( wp_strip_all_tags( $stored ) ) ) ? self::normalize_terms_copy( $stored ) : self::default_terms_html();

		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'bedingungen' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_terms" />';
		echo '<div class="ah-admin-panel"><h2>Teilnahmebedingungen</h2>';
		echo '<p class="description">Dieser Text erscheint unter „Teilnahmebedingungen“ und wird mit der Checkbox bei der Anmeldung akzeptiert. Leer speichern stellt den Standardtext wieder her. Das Zurücksetzen des Tippspiels löscht diesen Text nicht.</p>';
		wp_editor(
			$value,
			'ah_terms',
			array(
				'textarea_name' => 'ah_terms',
				'textarea_rows' => 16,
				'media_buttons' => false,
				'teeny'         => true,
				'quicktags'     => true,
			)
		);
		echo '</div>';
		echo '<p><button type="submit" class="button button-primary">Teilnahmebedingungen speichern</button></p>';
		echo '</form>';
	}

	/**
	 * Eine Titelbild-Karte im Backend.
	 *
	 * @param string               $key    Option key.
	 * @param string               $label  Visible label.
	 * @param array<string,mixed>  $heroes Saved map.
	 */
	private static function admin_hero_pick( $key, $label, $heroes ) {
		$id  = absint( $heroes[ $key ] ?? 0 );
		$src = $id ? wp_get_attachment_image_url( $id, 'medium_large' ) : '';
		echo '<div class="ah-hero-pick" data-hero-pick>';
		echo '<h3>' . esc_html( $label ) . '</h3>';
		echo '<div class="ah-hero-preview"' . ( $src ? '' : ' hidden' ) . '><img src="' . esc_url( (string) $src ) . '" alt="" /></div>';
		echo '<p class="ah-hero-empty"' . ( $src ? ' hidden' : '' ) . '>Kein Bild gewählt</p>';
		echo '<input type="hidden" name="heroes[' . esc_attr( $key ) . ']" value="' . esc_attr( $id ? (string) $id : '' ) . '" data-hero-id />';
		echo '<p class="ah-admin-actions"><button type="button" class="button" data-hero-choose>Bild wählen</button>';
		echo '<button type="button" class="button-link button-link-delete" data-hero-remove' . ( $src ? '' : ' hidden' ) . '>Entfernen</button></p>';
		echo '</div>';
	}

	/**
	 * Backend „Titelbilder“: ein Bild je Bereich, plus ein Hintergrundbild.
	 */
	private static function admin_tab_heroes() {
		$heroes = get_option( self::OPT_HEROES, array() );
		$heroes = is_array( $heroes ) ? $heroes : array();

		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'titelbilder' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_heroes" />';
		echo '<div class="ah-admin-panel"><h2>Titelbilder</h2>';
		echo '<p class="description">Das Bild erscheint oben in jedem Unterpunkt des Bereichs, der Seitentitel steht darauf. Ohne Bild wird kein Titelbild angezeigt. Empfohlen: Querformat, mindestens 1600 × 500 px, Motiv eher mittig.</p>';
		echo '<div class="ah-hero-grid">';
		foreach ( self::hero_areas() as $key => $area ) {
			self::admin_hero_pick( $key, $area['label'], $heroes );
		}
		echo '</div>';
		echo '<h3>Hintergrundbild</h3>';
		echo '<p class="description">Fallback, wenn für einen Bereich kein Titelbild gesetzt ist. Dann erscheint nur ein schmaler Balken mit Übertitel und Titel.</p>';
		echo '<div class="ah-hero-grid">';
		self::admin_hero_pick( 'hintergrund', 'Hintergrundbild', $heroes );
		echo '</div></div>';
		echo '<p><button type="submit" class="button button-primary">Titelbilder speichern</button></p>';
		echo '</form>';
	}

	/**
	 * Backend „Gewinner“: Mannschaften ab 10 Mitspielern + aktuelle Top 5 Tipper.
	 */
	private static function admin_tab_winners() {
		$ready = self::teams_ready_for_shipping();
		$top   = array();
		foreach ( self::ranking() as $row ) {
			if ( (int) $row['rank'] > self::TOP_TIPPERS ) {
				break;
			}
			$top[] = $row;
		}

		echo '<div class="ah-admin-panel">';
		echo '<h2>Mannschaften ab ' . esc_html( (string) self::SHIP_MIN ) . ' Mitspielern</h2>';
		echo '<p class="description">Diese Teams haben die Hürde für den Trikot-Versand erreicht – unabhängig von der Tipprangliste.</p>';
		if ( ! $ready ) {
			echo '<p><em>Noch keine Mannschaft mit ' . esc_html( (string) self::SHIP_MIN ) . ' oder mehr bestätigten Mitspielern.</em></p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>Mannschaft</th><th>Mitspieler</th><th>Status</th></tr></thead><tbody>';
			foreach ( $ready as $row ) {
				echo '<tr><td><strong>' . esc_html( $row['team'] ) . '</strong></td>';
				echo '<td>' . esc_html( (string) $row['count'] ) . '</td>';
				echo '<td><span class="ah-badge is-done">Versand möglich</span></td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';

		echo '<div class="ah-admin-panel">';
		echo '<h2>Aktuell Platz 1–' . esc_html( (string) self::TOP_TIPPERS ) . ' (Einzelwertung)</h2>';
		echo '<p class="description">Persönliche Extra-Pakete für die besten Tipper. Stand aktualisiert sich mit jedem eingetragenen Ergebnis.</p>';
		if ( ! $top ) {
			echo '<p><em>Noch keine Tipper in der Rangliste.</em></p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>Platz</th><th>Spielername</th><th>Mannschaft</th><th>Punkte</th></tr></thead><tbody>';
			foreach ( $top as $row ) {
				echo '<tr><td><strong>' . esc_html( (string) $row['rank'] ) . '</strong></td>';
				echo '<td>' . esc_html( $row['name'] ) . '</td>';
				echo '<td>' . esc_html( $row['team'] !== '' ? $row['team'] : '—' ) . '</td>';
				echo '<td>' . esc_html( (string) $row['pts'] ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	}

	private static function admin_tab_overview() {
		$matches = get_option( self::OPT_MATCHES, array() );
		$results = get_option( self::OPT_RESULTS, array() );
		$stock   = get_option( self::OPT_STOCK, array() );
		$joined  = self::joined_users_sorted();
		$open    = 0;
		$due     = 0;
		foreach ( (array) $matches as $match ) {
			$id  = $match['id'] ?? '';
			$has = isset( $results[ $id ]['h'], $results[ $id ]['a'] ) && '' !== $results[ $id ]['h'] && '' !== $results[ $id ]['a'];
			if ( ! $has ) {
				++$open;
				if ( self::match_kickoff_passed( $match ) ) {
					++$due;
				}
			}
		}

		echo '<div class="ah-admin-panel"><h2>Eigene Tippspiel-Seite</h2>';
		echo '<p class="description">Den ganzen Gewinnspiel-Bereich auf einer Seite einbinden: Shortcode-Block oder Shortcode-Widget mit <code>[tippspiel]</code>. Gleichbedeutend: <code>[gewinnspiel]</code>. Eine Ansicht allein, zum Beispiel <code>[tippspiel ansicht="rangliste"]</code>.</p>';
		echo '</div>';

		echo '<div class="ah-admin-cards">';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) count( $joined ) ) . '</strong><span>Angemeldete Mitspieler</span></div>';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) count( (array) $matches ) ) . '</strong><span>Spiele im Tippspiel</span></div>';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) $due ) . '</strong><span>Ergebnisse noch einzutragen</span></div>';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) self::stock_article_left( $stock, 'jersey' ) ) . '</strong><span>Trikots noch verfügbar</span></div>';
		echo '</div>';

		echo '<div class="ah-admin-panel"><h2>Was möchtest du tun?</h2><div class="ah-admin-actions">';
		echo '<a class="button button-primary button-hero" href="' . esc_url( self::admin_page_url( 'ergebnisse', array( 'filter' => 'faellig' ) ) ) . '">Ergebnisse eintragen</a>';
		echo '<a class="button button-secondary" href="' . esc_url( self::admin_page_url( 'gewinner' ) ) . '">Gewinner &amp; Versand-Teams</a>';
		echo '<a class="button button-secondary" href="' . esc_url( self::admin_page_url( 'spiele' ) ) . '">Neues Spiel anlegen</a>';
		echo '<a class="button button-secondary" href="' . esc_url( self::admin_page_url( 'bestand' ) ) . '">Trikot-Bestand prüfen</a>';
		echo '<a class="button button-secondary" href="' . esc_url( self::admin_page_url( 'teilnehmer' ) ) . '">Teilnehmer &amp; Versandliste</a>';
		echo '</div></div>';

		echo '<div class="ah-admin-panel"><h2>Spiele ohne Ergebnis (Anpfiff schon vorbei)</h2>';
		$rows = 0;
		echo '<table class="widefat striped"><thead><tr><th>Anstoß</th><th>Spiel</th><th>Status</th></tr></thead><tbody>';
		foreach ( (array) $matches as $match ) {
			$id  = $match['id'] ?? '';
			$has = isset( $results[ $id ]['h'], $results[ $id ]['a'] ) && '' !== (string) $results[ $id ]['h'] && '' !== (string) $results[ $id ]['a'];
			if ( $has || ! self::match_kickoff_passed( $match ) ) {
				continue;
			}
			++$rows;
			echo '<tr><td>' . esc_html( date_i18n( 'D d.m.Y H:i', strtotime( $match['when'] ) ) ) . '</td>';
			echo '<td><strong>' . esc_html( self::match_label( $match ) ) . '</strong>';
			if ( ! empty( $match['double'] ) ) {
				echo ' <span class="ah-badge">Doppelte Punkte</span>';
			}
			echo '</td><td><span class="ah-badge is-open">Ergebnis fehlt noch</span></td></tr>';
			if ( $rows >= 8 ) {
				break;
			}
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="3">Alles erledigt – gerade nichts einzutragen.</td></tr>';
		}
		echo '</tbody></table>';
		if ( $due > 0 ) {
			$due_label = 1 === $due ? 'Jetzt 1 Ergebnis eintragen' : ( 'Jetzt ' . $due . ' Ergebnisse eintragen' );
			echo '<p style="margin-top:12px"><a class="button button-primary" href="' . esc_url( self::admin_page_url( 'ergebnisse', array( 'filter' => 'faellig' ) ) ) . '">' . esc_html( $due_label ) . '</a></p>';
		}
		echo '</div>';
	}

	private static function admin_tab_matches() {
		$matches = get_option( self::OPT_MATCHES, array() );
		$matches = is_array( $matches ) ? $matches : array();

		echo '<div class="ah-admin-panel"><h2>Neues Spiel hinzufügen</h2>';
		echo '<p class="description">Heim, Gast und Anstoßzeit. Für KO-Spiele Platzhalter erlaubt (z. B. „Sieger VF 1“) – Tipper können trotzdem sofort tippen. Tipps schließen 5 Minuten vor Anpfiff.</p>';
		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'spiele' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="add_match" />';
		echo '<div class="ah-add-grid">';
		echo '<div class="ah-field"><label for="new_home">Heimmannschaft</label><input type="text" name="new_home" id="new_home" required placeholder="z. B. Deutschland oder Sieger VF 1" autocomplete="off" /></div>';
		echo '<div class="ah-field"><label for="new_away">Gastmannschaft</label><input type="text" name="new_away" id="new_away" required placeholder="z. B. Tunesien oder Sieger VF 2" autocomplete="off" /></div>';
		echo '<div class="ah-field"><label for="new_when">Anstoß (Datum &amp; Uhrzeit)</label><input type="datetime-local" name="new_when" id="new_when" required /></div>';
		echo '<div class="ah-field"><label for="new_double"><input type="checkbox" name="new_double" id="new_double" value="1" /> Zählt doppelt</label><p class="description" style="margin:4px 0 0">Tipps bringen dann die doppelte Punktzahl.</p></div>';
		echo '<div class="ah-field"><label>&nbsp;</label><button type="submit" class="button button-primary">Spiel hinzufügen</button></div>';
		echo '</div></form></div>';

		echo '<div class="ah-admin-panel"><h2>Alle Spiele (' . esc_html( (string) count( $matches ) ) . ')</h2>';
		if ( ! $matches ) {
			echo '<div class="ah-empty">Noch keine Spiele. Lege oben das erste Spiel an.</div></div>';
			return;
		}
		echo '<p class="description">Zeilen links am Griff verschieben. „Zählt doppelt“ markieren, wenn das Spiel doppelte Punkte gibt. Mülleimer löscht das Spiel – danach speichern.</p>';
		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'spiele' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_matches" />';
		echo '<table class="ah-match-grid widefat striped"><thead><tr>';
		echo '<th class="ah-drag-col"><span class="screen-reader-text">Reihenfolge</span></th>';
		echo '<th>Anstoß</th><th>Heim</th><th>Gast</th>';
		echo '<th class="ah-double-col" title="Doppelte Punkte für dieses Spiel">Zählt doppelt</th>';
		echo '<th class="ah-delete-col"><span class="screen-reader-text">Löschen</span></th>';
		echo '</tr></thead><tbody id="ah-hwm27-matches-body">';
		foreach ( $matches as $match ) {
			$id = $match['id'];
			echo '<tr data-match-id="' . esc_attr( $id ) . '">';
			echo '<td class="ah-drag-col"><span class="ah-drag-handle dashicons dashicons-menu" title="Ziehen, um die Reihenfolge zu ändern" aria-hidden="true"></span>';
			echo '<input type="hidden" class="ah-match-order" name="match_order[]" value="' . esc_attr( $id ) . '" /></td>';
			echo '<td><input type="datetime-local" name="matches[' . esc_attr( $id ) . '][when]" value="' . esc_attr( self::match_when_input_value( $match['when'] ?? '' ) ) . '" required /></td>';
			echo '<td><input type="text" name="matches[' . esc_attr( $id ) . '][home]" value="' . esc_attr( $match['home'] ?? '' ) . '" required /></td>';
			echo '<td><input type="text" name="matches[' . esc_attr( $id ) . '][away]" value="' . esc_attr( $match['away'] ?? '' ) . '" required /></td>';
			echo '<td class="ah-double-col"><label title="Doppelte Punkte"><input type="checkbox" name="matches[' . esc_attr( $id ) . '][double]" value="1" ' . checked( ! empty( $match['double'] ), true, false ) . ' /> Ja</label></td>';
			echo '<td class="ah-delete-col"><button type="button" class="button-link-delete" data-delete-match title="Spiel löschen" aria-label="Spiel löschen"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
		echo '<div class="ah-sticky-bar"><button type="submit" class="button button-primary button-large">Änderungen speichern</button>';
		echo '<span class="description">Nach dem Verschieben oder Löschen bitte speichern.</span></div>';
		echo '</form></div>';
	}

	private static function admin_tab_results() {
		$matches = get_option( self::OPT_MATCHES, array() );
		$results = get_option( self::OPT_RESULTS, array() );
		$filter  = isset( $_GET['filter'] ) ? sanitize_key( wp_unslash( $_GET['filter'] ) ) : 'faellig'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $filter, array( 'faellig', 'offen', 'alle', 'fertig' ), true ) ) {
			$filter = 'faellig';
		}

		self::admin_render_bonus_results_form();

		echo '<div class="ah-admin-panel"><h2>Ergebnisse eintragen</h2>';
		echo '<p class="description">Tore links = Heim, rechts = Gast. Tipps schließen 5 Min. vor Anpfiff; Ergebnisse erst nach Anpfiff.</p>';
		echo '<div class="ah-filter-bar">';
		$filters = array(
			'faellig' => 'Jetzt eintragen (Anpfiff vorbei)',
			'offen'   => 'Noch ohne Ergebnis',
			'fertig'  => 'Schon eingetragen',
			'alle'    => 'Alle Spiele',
		);
		foreach ( $filters as $slug => $label ) {
			printf(
				'<a class="button%1$s" href="%2$s">%3$s</a>',
				$filter === $slug ? ' button-primary is-active' : '',
				esc_url( self::admin_page_url( 'ergebnisse', array( 'filter' => $slug ) ) ),
				esc_html( $label )
			);
		}
		echo '</div>';

		$list = array();
		foreach ( (array) $matches as $match ) {
			$id  = $match['id'] ?? '';
			$has = isset( $results[ $id ]['h'], $results[ $id ]['a'] ) && '' !== (string) $results[ $id ]['h'] && '' !== (string) $results[ $id ]['a'];
			$due = self::match_kickoff_passed( $match ) && ! $has;
			if ( 'faellig' === $filter && ! $due ) {
				continue;
			}
			if ( 'offen' === $filter && $has ) {
				continue;
			}
			if ( 'fertig' === $filter && ! $has ) {
				continue;
			}
			$list[] = $match;
		}

		if ( ! $list ) {
			echo '<div class="ah-empty">Hier gibt es gerade nichts. Anderen Filter wählen oder unter „Spiele“ neue Spiele anlegen.</div></div>';
			return;
		}

		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'ergebnisse', array( 'filter' => $filter ) ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_results" />';
		echo '<table class="widefat striped"><thead><tr><th style="width:42%">Spiel</th><th>Endstand</th><th style="width:110px"></th></tr></thead><tbody>';
		foreach ( $list as $match ) {
			$id     = $match['id'];
			$res    = $results[ $id ] ?? array( 'h' => '', 'a' => '' );
			$has    = '' !== (string) ( $res['h'] ?? '' ) && '' !== (string) ( $res['a'] ?? '' );
			$started = self::match_kickoff_passed( $match );
			$status = $has ? 'is-done' : ( $started ? 'is-open' : 'is-live' );
			$status_label = $has ? 'Schon eingetragen' : ( $started ? 'Bitte eintragen' : 'Noch nicht angepfiffen' );
			echo '<tr>';
			echo '<td><strong style="font-size:1.05rem">' . esc_html( self::match_label( $match ) ) . '</strong>';
			if ( ! empty( $match['double'] ) ) {
				echo ' <span class="ah-badge">Doppelte Punkte</span>';
			}
			echo '<div class="ah-match-meta">' . esc_html( wp_date( 'l, d.m.Y · H:i', self::match_ts( $match ) ) ) . '</div>';
			echo '<span class="ah-badge ' . esc_attr( $status ) . '">' . esc_html( $status_label ) . '</span>';
			if ( ! $started ) {
				echo '<p class="description" style="margin:8px 0 0">Ergebnis erst nach Anpfiff. Tipps schließen 5 Min. vorher.</p>';
			}
			echo '</td>';
			echo '<td><div class="ah-score-row">';
			printf(
				'<input type="number" inputmode="numeric" min="0" max="99" step="1" name="results[%1$s][h]" value="%2$s" %3$s aria-label="Tore Heim" />',
				esc_attr( $id ),
				esc_attr( (string) ( $res['h'] ?? '' ) ),
				disabled( ! $started, true, false )
			);
			echo '<span class="ah-score-colon">:</span>';
			printf(
				'<input type="number" inputmode="numeric" min="0" max="99" step="1" name="results[%1$s][a]" value="%2$s" %3$s aria-label="Tore Gast" />',
				esc_attr( $id ),
				esc_attr( (string) ( $res['a'] ?? '' ) ),
				disabled( ! $started, true, false )
			);
			echo '<input type="hidden" name="results_clear[' . esc_attr( $id ) . ']" value="0" data-clear-flag />';
			echo '</div></td>';
			echo '<td>';
			if ( $started ) {
				echo '<button type="button" class="button-link" data-clear-result>Ergebnis löschen</button>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<div class="ah-sticky-bar">';
		echo '<button type="submit" class="button button-primary button-hero">Ergebnisse speichern</button>';
		echo '<span class="description">Nur nach Anpfiff. Leere Felder ändern nichts; „Ergebnis löschen“ + Speichern entfernt ein Ergebnis.</span>';
		echo '</div></form></div>';
	}

	private static function admin_render_bonus_results_form() {
		$nations = self::tournament_nations();
		$res     = self::get_bonus_results();
		echo '<div class="ah-admin-panel"><h2>Bonus-Auswertung</h2>';
		echo '<p class="description">Offizielle Antworten für die Bonusfragen (Sieger + 4 Halbfinalisten). Wertung: Sieger ' . esc_html( (string) self::BONUS_WINNER_PTS ) . ' Punkte, je Halbfinalist ' . esc_html( (string) self::BONUS_SEMI_PTS ) . '.</p>';
		if ( ! $nations ) {
			echo '<div class="ah-empty">Keine Turnier-Teams – bitte unter „Spiele“ echte Mannschaftsnamen eintragen (keine Platzhalter).</div></div>';
			return;
		}
		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'ergebnisse' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_bonus_results" />';
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row"><label for="bonus_winner">Turniersieger</label></th><td>';
		echo '<select name="bonus_winner" id="bonus_winner">';
		echo '<option value="">— noch offen —</option>';
		foreach ( $nations as $nation ) {
			printf(
				'<option value="%1$s" %2$s>%3$s</option>',
				esc_attr( $nation ),
				selected( $res['winner'], $nation, false ),
				esc_html( $nation )
			);
		}
		echo '</select></td></tr>';
		echo '<tr><th scope="row">Halbfinale (4 Teams)</th><td><fieldset style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 12px;max-width:520px">';
		$picked = array_map( array( __CLASS__, 'team_key' ), $res['semis'] );
		foreach ( $nations as $nation ) {
			$key = self::team_key( $nation );
			printf(
				'<label><input type="checkbox" name="bonus_semis[]" value="%1$s" %2$s /> %3$s</label>',
				esc_attr( $nation ),
				checked( in_array( $key, $picked, true ), true, false ),
				esc_html( $nation )
			);
		}
		echo '</fieldset><p class="description">Genau 4 Teams anhaken.</p></td></tr>';
		echo '</tbody></table>';
		echo '<p><button type="submit" class="button button-primary">Bonus speichern</button></p>';
		echo '</form></div>';
	}

	/**
	 * @param array<string,mixed> $request Request.
	 */
	private static function admin_save_bonus_results( $request ) {
		$nations = self::tournament_nations();
		$allowed = array();
		foreach ( $nations as $nation ) {
			$allowed[ self::team_key( $nation ) ] = $nation;
		}
		$winner_raw = isset( $request['bonus_winner'] ) ? sanitize_text_field( (string) $request['bonus_winner'] ) : '';
		$winner     = ( '' !== $winner_raw && isset( $allowed[ self::team_key( $winner_raw ) ] ) )
			? $allowed[ self::team_key( $winner_raw ) ]
			: '';
		$semis_in = isset( $request['bonus_semis'] ) && is_array( $request['bonus_semis'] ) ? $request['bonus_semis'] : array();
		$semis    = array();
		foreach ( $semis_in as $item ) {
			$name = sanitize_text_field( (string) $item );
			$key  = self::team_key( $name );
			if ( isset( $allowed[ $key ] ) && ! isset( $semis[ $key ] ) ) {
				$semis[ $key ] = $allowed[ $key ];
			}
		}
		$semis = array_values( $semis );
		if ( count( $semis ) > 4 ) {
			$semis = array_slice( $semis, 0, 4 );
		}
		update_option(
			self::OPT_BONUS,
			array(
				'winner' => $winner,
				'semis'  => $semis,
			),
			false
		);
	}

	private static function admin_tab_stock() {
		$stock   = get_option( self::OPT_STOCK, array() );
		$by_size = self::tracks_jersey_by_size( $stock );
		$jersey_sum = self::stock_sizes_sum( is_array( $stock ) ? $stock : array(), 'jersey' );
		$shirt_sum  = self::stock_sizes_sum( is_array( $stock ) ? $stock : array(), 'shirt' );
		$jersey_left_stored = (int) ( is_array( $stock ) ? ( $stock['jersey_left'] ?? 0 ) : 0 );
		$shirt_left_stored  = (int) ( is_array( $stock ) ? ( $stock['shirt_left'] ?? $stock['shirt_total'] ?? 0 ) : 0 );

		echo '<div class="ah-admin-panel"><h2>Trikots &amp; T-Shirts</h2>';
		echo '<p class="description">Hier stellst du ein, wie viele Trikots und T-Shirts noch vergeben werden können.</p>';
		if ( $by_size && ( $jersey_left_stored !== $jersey_sum || $shirt_left_stored !== $shirt_sum ) ) {
			echo '<div class="notice notice-warning inline"><p>Die gespeicherte Gesamtmenge weicht von der Summe der Einzelgrößen ab (Trikots ' . esc_html( (string) $jersey_left_stored ) . ' statt ' . esc_html( (string) $jersey_sum ) . ', T-Shirts ' . esc_html( (string) $shirt_left_stored ) . ' statt ' . esc_html( (string) $shirt_sum ) . '). Beim Speichern wird die Gesamtmenge aus den Größen übernommen.</p></div>';
		}
		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'bestand' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="save_stock" />';

		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row">Nach Größe führen?</th><td>';
		echo '<label for="track_jersey_by_size"><input name="track_jersey_by_size" id="track_jersey_by_size" type="checkbox" value="1" ' . checked( $by_size, true, false ) . ' /> Ja, Bestand je Größe (XS–3XL) getrennt zählen</label>';
		echo '<p class="description">Ohne Häkchen reicht die Gesamtzahl. Mit Häkchen siehst du zusätzlich, wie viele Stück pro Größe noch da sind.</p></td></tr>';
		echo '<tr><th scope="row"><label for="jersey_total">Trikots insgesamt geplant</label></th>';
		echo '<td><input name="jersey_total" id="jersey_total" type="number" min="0" class="small-text" value="' . esc_attr( (string) (int) ( $stock['jersey_total'] ?? $stock['jersey_left'] ?? 0 ) ) . '" />';
		echo '<p class="description">z. B. 300 – nur zur Übersicht.</p></td></tr>';
		echo '<tr><th scope="row"><label for="jersey_left">Trikots noch verfügbar</label></th>';
		if ( $by_size ) {
			echo '<td><input name="jersey_left" id="jersey_left" type="number" min="0" class="small-text" value="' . esc_attr( (string) $jersey_sum ) . '" readonly />';
			echo '<p class="description">Wird automatisch aus der Summe der Größen XS–3XL berechnet. Bitte die Stückzahlen unten anpassen.</p></td></tr>';
		} else {
			echo '<td><input name="jersey_left" id="jersey_left" type="number" min="0" class="small-text" value="' . esc_attr( (string) (int) ( $stock['jersey_left'] ?? 0 ) ) . '" />';
			echo '<p class="description">Das sehen die Mitspieler auf der Tippspiel-Seite. Bei jeder Anmeldung sinkt die Zahl um 1.</p></td></tr>';
		}
		echo '</tbody></table>';

		echo '<div id="ah-hwm27-jersey-sizes"' . ( $by_size ? '' : ' hidden' ) . '>';
		echo '<h3>Noch verfügbare Trikots je Größe</h3>';
		echo '<table class="widefat striped" style="max-width:480px"><thead><tr><th>Größe</th><th>Stück</th></tr></thead><tbody>';
		foreach ( self::SIZES as $size ) {
			$val = (int) ( $stock['jersey'][ $size ] ?? 0 );
			echo '<tr><td><label for="jersey_' . esc_attr( $size ) . '">Größe ' . esc_html( $size ) . '</label></td>';
			echo '<td><input name="jersey[' . esc_attr( $size ) . ']" id="jersey_' . esc_attr( $size ) . '" type="number" min="0" class="small-text" value="' . esc_attr( (string) $val ) . '" /></td></tr>';
		}
		echo '</tbody></table></div>';

		echo '<h3 style="margin-top:28px">T-Shirts (wenn Trikots weg sind)</h3>';
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row"><label for="shirt_total">T-Shirts insgesamt geplant</label></th>';
		echo '<td><input name="shirt_total" id="shirt_total" type="number" min="0" class="small-text" value="' . esc_attr( (string) (int) ( $stock['shirt_total'] ?? 500 ) ) . '" /></td></tr>';
		echo '<tr><th scope="row"><label for="shirt_left">T-Shirts noch verfügbar</label></th>';
		if ( $by_size ) {
			echo '<td><input name="shirt_left" id="shirt_left" type="number" min="0" class="small-text" value="' . esc_attr( (string) $shirt_sum ) . '" readonly />';
			echo '<p class="description">Wird automatisch aus der Summe der T-Shirt-Größen berechnet.</p></td></tr>';
		} else {
			echo '<td><input name="shirt_left" id="shirt_left" type="number" min="0" class="small-text" value="' . esc_attr( (string) (int) ( $stock['shirt_left'] ?? $stock['shirt_total'] ?? 500 ) ) . '" />';
			echo '<p class="description">Nur nötig, wenn die Trikots aufgebraucht sind und du nicht nach Größe führst.</p></td></tr>';
		}
		echo '</tbody></table>';

		echo '<div id="ah-hwm27-shirt-sizes"' . ( $by_size ? '' : ' hidden' ) . '>';
		echo '<h3>Noch verfügbare T-Shirts je Größe</h3>';
		echo '<table class="widefat striped" style="max-width:480px"><thead><tr><th>Größe</th><th>Stück</th></tr></thead><tbody>';
		foreach ( self::SIZES as $size ) {
			$val = (int) ( $stock['shirt'][ $size ] ?? 0 );
			echo '<tr><td><label for="shirt_' . esc_attr( $size ) . '">Größe ' . esc_html( $size ) . '</label></td>';
			echo '<td><input name="shirt[' . esc_attr( $size ) . ']" id="shirt_' . esc_attr( $size ) . '" type="number" min="0" class="small-text" value="' . esc_attr( (string) $val ) . '" /></td></tr>';
		}
		echo '</tbody></table></div>';

		echo '<div class="ah-sticky-bar"><button type="submit" class="button button-primary button-large">Bestand speichern</button></div>';
		echo '</form></div>';
	}

	/**
	 * Gespeicherte Mannschaften inkl. leerer Einträge, damit sie im Admin löschbar sind.
	 */
	private static function admin_render_team_cleanup() {
		$teams = (array) get_option( self::OPT_TEAMS, array() );
		echo '<div class="ah-admin-panel"><h3>Mannschaften</h3>';
		echo '<p class="description">Leere Mannschaften bleiben sonst in der gespeicherten Liste und tauchen im Team-Vorschlag wieder auf. Löschen geht nur, wenn keine bestätigten Mitspieler und keine offenen Anmeldungen mehr dazugehören.</p>';
		if ( ! $teams ) {
			echo '<p><em>Keine Mannschaften gespeichert.</em></p></div>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>Mannschaft</th><th>Mitspieler</th><th>Status</th><th></th></tr></thead><tbody>';
		foreach ( $teams as $team ) {
			$team    = self::normalize_team( $team );
			$count   = self::team_count( $team );
			$pending = self::team_pending_count( $team );
			$empty   = ( $count < 1 && $pending < 1 );
			echo '<tr>';
			echo '<td><strong>' . esc_html( $team ) . '</strong></td>';
			echo '<td>' . esc_html( (string) $count ) . '</td>';
			if ( $empty ) {
				echo '<td><span class="ah-badge is-open">Leer</span></td>';
			} elseif ( $count < 1 ) {
				echo '<td><span class="ah-badge is-open">Anmeldung offen</span></td>';
			} else {
				echo '<td><span class="ah-badge is-done">Aktiv</span></td>';
			}
			echo '<td style="white-space:nowrap">';
			if ( $empty ) {
				echo '<form method="post" action="' . esc_url( self::admin_page_url( 'teilnehmer' ) ) . '" style="display:inline" onsubmit="return confirm(' . esc_attr( wp_json_encode( 'Mannschaft „' . $team . '“ wirklich aus der Liste löschen?' ) ) . ');">';
				wp_nonce_field( self::NONCE, 'ah_nonce' );
				echo '<input type="hidden" name="ah_hwm27_admin" value="delete_team" />';
				echo '<input type="hidden" name="team" value="' . esc_attr( $team ) . '" />';
				echo '<button type="submit" class="button-link-delete">Löschen</button>';
				echo '</form>';
			} else {
				echo '<span class="description">—</span>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	private static function admin_tab_participants() {
		$joined = self::joined_users_sorted();
		$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'liste'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $view, array( 'liste', 'packliste' ), true ) ) {
			$view = 'liste';
		}

		$export_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'            => 'ah-hwm27',
					'tab'             => 'teilnehmer',
					'ah_hwm27_export' => '1',
				),
				admin_url( 'admin.php' )
			),
			self::NONCE,
			'ah_nonce'
		);

		echo '<div class="ah-admin-panel"><h2>Teilnehmer</h2>';
		echo '<div class="ah-filter-bar">';
		printf( '<a class="button%1$s" href="%2$s">Alle Teilnehmer</a>', 'liste' === $view ? ' button-primary' : '', esc_url( self::admin_page_url( 'teilnehmer', array( 'view' => 'liste' ) ) ) );
		printf( '<a class="button%1$s" href="%2$s">Versandliste nach Mannschaft</a>', 'packliste' === $view ? ' button-primary' : '', esc_url( self::admin_page_url( 'teilnehmer', array( 'view' => 'packliste' ) ) ) );
		echo '<a class="button" href="' . esc_url( $export_url ) . '">Liste herunterladen</a>';
		echo '</div>';
		echo '<p><strong>' . esc_html( (string) count( $joined ) ) . '</strong> ' . esc_html( 1 === count( $joined ) ? 'angemeldeter Mitspieler' : 'angemeldete Mitspieler' ) . '</p>';

		self::admin_render_team_cleanup();

		if ( ! $joined ) {
			echo '<div class="ah-empty">Noch niemand hat mitgemacht.</div></div>';
			return;
		}

		if ( 'packliste' === $view ) {
			$by_team = array();
			foreach ( $joined as $uid ) {
				$p    = self::get_profile( $uid );
				$team = self::normalize_team( $p['team'] ?? '' );
				if ( '' === $team ) {
					$team = 'Ohne Mannschaft';
				}
				if ( ! isset( $by_team[ $team ] ) ) {
					$by_team[ $team ] = array();
				}
				$by_team[ $team ][] = array(
					'uid' => $uid,
					'p'   => $p,
				);
			}
			uksort( $by_team, 'strnatcasecmp' );

			foreach ( $by_team as $team => $rows ) {
				$count = count( $rows );
				echo '<div class="ah-team-block">';
				echo '<h3>' . esc_html( $team ) . ' · ' . esc_html( self::people_label( $count ) ) . '</h3>';
				$lead_id = 'Ohne Mannschaft' === $team ? 0 : self::team_lead_id( $team );
				if ( $lead_id ) {
					$lead_p = self::get_profile( $lead_id );
					$addr   = get_user_meta( $lead_id, self::META_ADDRESS, true );
					$addr   = is_array( $addr ) ? $addr : array();
					$lead_name = '' !== (string) ( $addr['name'] ?? '' ) ? (string) $addr['name'] : (string) ( $lead_p['name'] ?? '' );
					$line      = trim( $lead_name . ', ' . ( $addr['email'] ?? '' ) . ', ' . ( $addr['street'] ?? '' ) . ', ' . ( $addr['zip'] ?? '' ) . ' ' . ( $addr['city'] ?? '' ) );
					echo '<p>Team-Lead: ' . esc_html( trim( $line, ', ' ) ) . '</p>';
				}
				echo '<table class="widefat striped"><thead><tr><th>Name</th><th>Größe</th><th>Belohnung</th><th>E-Mail</th></tr></thead><tbody>';
				foreach ( $rows as $row ) {
					$p       = $row['p'];
					$article = ( $p['article'] ?? '' ) === 'shirt' ? 'T-Shirt' : 'Trikot';
					echo '<tr><td>' . esc_html( $p['name'] ?? '' ) . '</td>';
					echo '<td>' . esc_html( $p['size'] ?? '' ) . '</td>';
					echo '<td>' . esc_html( $article ) . '</td>';
					echo '<td>' . esc_html( $p['email'] ?? '' ) . '</td></tr>';
				}
				echo '</tbody></table></div>';
			}
			echo '</div>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr><th>#</th><th>Spielername</th><th>Name</th><th>Mannschaft</th><th>Team-Lead</th><th>Größe</th><th>Belohnung</th><th>Punkte</th><th>Angemeldet am</th><th></th></tr></thead><tbody>';
		$n = 0;
		foreach ( $joined as $uid ) {
			++$n;
			$p       = self::get_profile( $uid );
			$article = ( $p['article'] ?? '' ) === 'shirt' ? 'T-Shirt' : 'Trikot';
			$name    = (string) ( $p['name'] ?? '' );
			echo '<tr>';
			$is_lead = self::team_lead_id( (string) ( $p['team'] ?? '' ) ) === (int) $uid;
			echo '<td>' . esc_html( (string) $n ) . '</td>';
			echo '<td>' . esc_html( (string) ( $p['nickname'] ?? '' ) ) . '<div class="ah-match-meta">' . esc_html( $p['email'] ?? '' ) . '</div></td>';
			echo '<td>' . esc_html( $name ) . '</td>';
			echo '<td>' . esc_html( $p['team'] ?? '' ) . '</td>';
			echo '<td>' . ( $is_lead ? 'Ja' : '' ) . '</td>';
			echo '<td>' . esc_html( $p['size'] ?? '' ) . '</td>';
			echo '<td>' . esc_html( $article ) . '</td>';
			echo '<td>' . esc_html( (string) self::user_points( $uid ) ) . '</td>';
			echo '<td>' . esc_html( ! empty( $p['confirmed_at'] ) ? wp_date( 'd.m.Y H:i', (int) $p['confirmed_at'] ) : '—' ) . '</td>';
			echo '<td style="white-space:nowrap">';
			echo '<form method="post" action="' . esc_url( self::admin_page_url( 'teilnehmer' ) ) . '" style="display:inline" onsubmit="return confirm(' . esc_attr( wp_json_encode( 'Teilnahme von „' . $name . '“ wirklich löschen? Tipps werden entfernt, Bestand zurückgebucht. Das Shop-Konto bleibt erhalten.' ) ) . ');">';
			wp_nonce_field( self::NONCE, 'ah_nonce' );
			echo '<input type="hidden" name="ah_hwm27_admin" value="delete_participant" />';
			echo '<input type="hidden" name="user_id" value="' . esc_attr( (string) $uid ) . '" />';
			echo '<button type="submit" class="button-link-delete">Löschen</button>';
			echo '</form></td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}

	private static function admin_tab_reset() {
		$joined = count( self::joined_users_sorted() );
		$matches = count( (array) get_option( self::OPT_MATCHES, array() ) );
		$results = count( (array) get_option( self::OPT_RESULTS, array() ) );
		$teams   = count( self::suggested_teams() );
		$stock   = get_option( self::OPT_STOCK, array() );
		$jersey  = self::stock_article_left( is_array( $stock ) ? $stock : array(), 'jersey' );

		echo '<div class="ah-admin-panel" style="border-color:#d63638">';
		echo '<h2 style="color:#b32d2e">Tippspiel komplett zurücksetzen</h2>';
		echo '<p><strong>Achtung:</strong> Das löscht die Tippspiel-Daten unwiderruflich. Shop-Konten (WordPress-Benutzer) bleiben erhalten.</p>';
		echo '<ul style="list-style:disc;padding-left:1.25rem">';
		echo '<li>Alle Anmeldungen / Profile / Tipps / Mannschafts-Zuordnungen der Teilnehmer</li>';
		echo '<li>Alle Ergebnisse</li>';
		echo '<li>Spiele, Teams und Trikot-Bestand werden auf die Werkseinstellung gesetzt</li>';
		echo '</ul>';
		echo '<p class="description">Aktuell: <strong>' . esc_html( (string) $joined ) . '</strong> Teilnehmer · <strong>' . esc_html( (string) $matches ) . '</strong> Spiele · <strong>' . esc_html( (string) $results ) . '</strong> Ergebnisse · <strong>' . esc_html( (string) $teams ) . '</strong> Teams · <strong>' . esc_html( (string) $jersey ) . '</strong> Trikots frei</p>';

		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'zuruecksetzen' ) ) . '" onsubmit="return confirm(' . esc_attr( wp_json_encode( 'Wirklich das gesamte Tippspiel zurücksetzen? Das kann nicht rückgängig gemacht werden.' ) ) . ');">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="reset_all" />';
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row"><label for="ah_reset_confirm">Bestätigung</label></th><td>';
		echo '<input type="text" class="regular-text" name="ah_reset_confirm" id="ah_reset_confirm" autocomplete="off" placeholder="ZURÜCKSETZEN" required />';
		echo '<p class="description">Tippe zur Bestätigung genau <code>ZURÜCKSETZEN</code> (Großbuchstaben).</p>';
		echo '</td></tr></tbody></table>';
		echo '<p><button type="submit" class="button button-secondary" style="color:#b32d2e;border-color:#b32d2e">Alles zurücksetzen</button></p>';
		echo '</form></div>';
	}

	/**
	 * @param string $word Confirm word from admin form.
	 */
	private static function is_reset_confirm_word( $word ) {
		$word  = trim( (string) $word );
		$upper = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $word, 'UTF-8' ) : strtoupper( $word );
		$ascii = str_replace( array( 'Ü', 'ü' ), array( 'UE', 'UE' ), $upper );
		return ( 'ZURÜCKSETZEN' === $upper ) || ( 'ZURUECKSETZEN' === $ascii );
	}

	/**
	 * Setzt Tippspiel-Daten auf Werkseinstellung. WP-/Shop-Konten bleiben.
	 *
	 * @return array{profiles:int,tips:int,teams:int}
	 */
	private static function admin_reset_all() {
		$stats = array(
			'profiles' => 0,
			'tips'     => 0,
			'teams'    => 0,
		);

		$users = get_users(
			array(
				'fields' => array( 'ID' ),
				'number' => 10000,
			)
		);
		foreach ( $users as $user ) {
			$uid = (int) $user->ID;
			if ( metadata_exists( 'user', $uid, self::META_PROFILE ) ) {
				delete_user_meta( $uid, self::META_PROFILE );
				++$stats['profiles'];
			}
			if ( metadata_exists( 'user', $uid, self::META_TIPS ) ) {
				delete_user_meta( $uid, self::META_TIPS );
				++$stats['tips'];
			}
			if ( metadata_exists( 'user', $uid, self::META_BONUS ) ) {
				delete_user_meta( $uid, self::META_BONUS );
			}
			if ( metadata_exists( 'user', $uid, self::META_TEAM ) ) {
				delete_user_meta( $uid, self::META_TEAM );
				++$stats['teams'];
			}
		}

		update_option(
			self::OPT_MATCHES,
			array(
				array( 'id' => 'm01', 'when' => '2027-01-13 20:30:00', 'home' => 'Deutschland', 'away' => 'Tunesien', 'double' => 1 ),
				array( 'id' => 'm02', 'when' => '2027-01-14 18:00:00', 'home' => 'Island', 'away' => 'Spanien', 'double' => 1 ),
				array( 'id' => 'm03', 'when' => '2027-01-15 15:30:00', 'home' => 'Färöer', 'away' => 'Kroatien', 'double' => 1 ),
				array( 'id' => 'm04', 'when' => '2027-01-16 20:30:00', 'home' => 'Frankreich', 'away' => 'Norwegen', 'double' => 0 ),
				array( 'id' => 'm05', 'when' => '2027-01-17 18:00:00', 'home' => 'Deutschland', 'away' => 'Island', 'double' => 1 ),
				array( 'id' => 'm06', 'when' => '2027-01-22 18:00:00', 'home' => 'Deutschland', 'away' => 'Frankreich', 'double' => 1 ),
			),
			false
		);
		self::ensure_ko_placeholder_matches();
		delete_option( self::OPT_NATIONS );
		update_option( self::OPT_RESULTS, array(), false );
		update_option( self::OPT_BONUS, array( 'winner' => '', 'semis' => array() ), false );
		update_option(
			self::OPT_STOCK,
			array(
				'track_jersey_by_size' => 0,
				'jersey_left'          => 300,
				'jersey_total'         => 300,
				'jersey'               => array_fill_keys( self::SIZES, 40 ),
				'shirt'                => array_fill_keys( self::SIZES, 70 ),
				'shirt_total'          => 500,
				'shirt_left'           => 500,
			),
			false
		);
		update_option(
			self::OPT_TEAMS,
			array( 'HC Bünde', 'TuS Spenge', 'HTC Handball OWL', 'TV Emsdetten' ),
			false
		);

		return $stats;
	}
}

} // class_exists

if ( class_exists( 'AH_Hwm27_Tippspiel_App', false ) ) {
	AH_Hwm27_Tippspiel_App::init();
}
