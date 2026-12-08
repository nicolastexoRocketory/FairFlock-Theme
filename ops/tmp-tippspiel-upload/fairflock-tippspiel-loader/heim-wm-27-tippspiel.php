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
	const VERSION       = '0.4.8';
	const ENDPOINT      = 'tippspiel';
	const OPT_MATCHES   = 'ah_hwm27_matches';
	const OPT_RESULTS   = 'ah_hwm27_results';
	const OPT_STOCK     = 'ah_hwm27_stock';
	const OPT_TEAMS     = 'ah_hwm27_teams';
	const META_PROFILE  = 'ah_hwm27_profile';
	const META_TIPS     = 'ah_hwm27_tips';
	const META_TEAM     = 'ah_hwm27_team';
	const NONCE         = 'ah_hwm27_nonce';
	const SIZES         = array( 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL' );
	const SHIP_MIN      = 10;
	const TOP_TIPPERS   = 5;

	/** @var bool */
	private static $booted = false;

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
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_ah_hwm27_action', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_post_nopriv_ah_hwm27_action', array( __CLASS__, 'handle_post' ) );
		add_action( 'wp_ajax_ah_hwm27_teams', array( __CLASS__, 'ajax_teams' ) );
		add_action( 'wp_ajax_nopriv_ah_hwm27_teams', array( __CLASS__, 'ajax_teams' ) );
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
		if ( ! is_account_page() && ! is_admin() ) {
			return;
		}
		wp_register_style( 'ah-hwm27', false, array(), self::VERSION );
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
			)
		);
	}

	public static function css() {
		return '
.ah-hwm27{
	--ah-line: color-mix(in srgb, var(--ff-trust-ink, var(--wp--preset--color--contrast, #0e1114)) 12%, transparent);
	--ah-panel: var(--ff-trust-surface, var(--ff-account-panel, #fff));
	--ah-field: var(--ff-trust-soft, var(--ff-account-field, #f3f5f4));
	--ah-ink: var(--ff-trust-ink, var(--wp--preset--color--contrast, #0e1114));
	--ah-muted: var(--ff-trust-muted, var(--wp--preset--color--muted, #66707a));
	--ah-brand: var(--wp--preset--color--brand, #377530);
	--ah-radius: var(--wp--custom--radius--sm, 8px);
	--ah-radius-md: var(--wp--custom--radius--md, 16px);
	color: var(--ah-ink);
	font-family: var(--wp--preset--font-family--body, inherit);
}
.ah-hwm27 *{box-sizing:border-box}
.ah-hwm27 h2,.ah-hwm27 h3{
	margin:0 0 12px;
	font-family: var(--wp--preset--font-family--body, inherit);
	font-size:1.125rem;
	font-weight:700;
	letter-spacing:normal;
	line-height:1.3;
	text-transform:none;
	color:var(--ah-ink);
}
.ah-hwm27 .ah-card{
	background:transparent;
	border:0;
	border-radius:0;
	padding:0;
	margin:0 0 16px;
}
.ah-hwm27 .ah-muted{color:var(--ah-muted)}
.ah-hwm27 .ah-row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.ah-hwm27 .ah-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
@media(max-width:640px){.ah-hwm27 .ah-grid{grid-template-columns:1fr}}
.ah-hwm27 label{
	display:block;
	margin:0 0 6px;
	font-size:.8125rem;
	font-weight:600;
	color:var(--ah-muted);
}
.ah-hwm27 input[type=text],
.ah-hwm27 input[type=email],
.ah-hwm27 input[type=date],
.ah-hwm27 input[type=number],
.ah-hwm27 select{
	width:100%;
	min-height:44px;
	padding:10px 12px;
	border-radius:var(--ah-radius);
	border:1px solid var(--ah-line);
	background:var(--ah-field);
	color:var(--ah-ink);
	font:inherit;
}
.ah-hwm27 .ah-field{margin:0 0 12px}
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
	background:var(--wp--preset--color--brand, #377530) !important;
	color:#fff !important;
	font-family:var(--wp--preset--font-family--body, inherit) !important;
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
	filter:brightness(1.06);
	color:#fff !important;
	background:var(--wp--preset--color--brand, #377530) !important;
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
	font-family:var(--wp--preset--font-family--body, inherit) !important;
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
	background:transparent !important;
}
.ah-hwm27 .ah-rewards{
	display:grid;
	gap:12px;
	margin:0 0 20px;
}
.ah-hwm27 .ah-reward{
	background:var(--ah-panel);
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius-md);
	padding:16px;
}
.ah-hwm27 .ah-reward h3{margin:0 0 6px;font-size:1.0625rem}
.ah-hwm27 .ah-reward p{margin:0;color:var(--ah-muted);font-size:.9375rem}
.ah-hwm27 .ah-reward .ah-bar{margin-top:12px;height:8px;border-radius:999px;background:color-mix(in srgb,var(--ah-ink) 10%,transparent);overflow:hidden}
.ah-hwm27 .ah-reward .ah-bar>i{display:block;height:100%;border-radius:999px;background:var(--ah-brand,#377530)}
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
	background:var(--wp--preset--color--brand,#377530);
	border-color:var(--wp--preset--color--brand,#377530);
	color:#fff;
}
.ah-hwm27 .ah-timeline-card{
	background:var(--ah-panel);
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius-md);
	padding:14px 16px;
}
.ah-hwm27 .ah-timeline-step.is-done .ah-timeline-card{
	border-color:color-mix(in srgb, var(--ah-brand,#377530) 35%, transparent);
	background:color-mix(in srgb, var(--ah-brand,#377530) 8%, transparent);
}
.ah-hwm27 .ah-timeline-head{
	display:flex;
	flex-wrap:wrap;
	align-items:center;
	justify-content:space-between;
	gap:8px;
	margin:0 0 4px;
}
.ah-hwm27 .ah-timeline-head strong{font-size:1rem}
.ah-hwm27 .ah-timeline-state{
	font-size:.75rem;
	font-weight:700;
	letter-spacing:.03em;
	text-transform:uppercase;
	color:#9a5b00;
}
.ah-hwm27 .ah-timeline-step.is-done .ah-timeline-state{color:#1e7a34}
.ah-hwm27 .ah-timeline-card p{margin:0;color:var(--ah-muted);font-size:.875rem}
.ah-hwm27 .ah-timeline-card .ah-row{margin-top:10px}
.ah-hwm27 .ah-banner{
	padding:12px 14px;
	border-radius:var(--ah-radius);
	margin:0 0 12px;
	border:1px solid var(--ah-line);
	background:var(--ah-field);
	color:var(--ah-ink);
	font-size:.9375rem;
}
.ah-hwm27 .ah-banner.ok{
	border-color:color-mix(in srgb, var(--ah-brand) 35%, transparent);
	background:color-mix(in srgb, var(--ah-brand) 10%, transparent);
}
.ah-hwm27 .ah-banner.warn,
.ah-hwm27 .ah-banner.info{
	border-color:var(--ah-line);
}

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
	background:color-mix(in srgb, var(--ah-ink) 5%, transparent) !important;
	box-shadow:none !important;
	color:var(--ah-ink) !important;
	font-family:var(--wp--preset--font-family--body, inherit) !important;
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
	background:color-mix(in srgb, var(--ah-ink) 10%, transparent) !important;
	color:var(--ah-ink) !important;
	outline:none;
}
.ah-hwm27 .ah-tabs li.is-active a,
.ah-hwm27 .ah-tabs a.active,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs li.is-active a,
.woocommerce-MyAccount-content .ah-hwm27 .ah-tabs a.active{
	background:var(--ah-brand) !important;
	color:#fff !important;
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
.ah-hwm27 .ah-score{display:flex;gap:0;align-items:center}
.ah-hwm27 .ah-score input{width:56px;text-align:center;min-height:40px;margin:0}
.ah-hwm27 .ah-score .ah-score-sep{padding:0;margin:0 2px;font-weight:700;line-height:1}
.ah-hwm27 .ah-pill{
	display:inline-block;
	font-size:.75rem;
	font-weight:700;
	padding:4px 8px;
	border-radius:999px;
	border:1px solid var(--ah-line);
	color:var(--ah-muted);
	background:var(--ah-field);
}
.ah-hwm27 .ah-pill.double,
.ah-hwm27 .ah-pill.open{
	border-color:color-mix(in srgb, var(--ah-brand) 35%, transparent);
	color:var(--ah-ink);
	background:color-mix(in srgb, var(--ah-brand) 10%, transparent);
}
.ah-hwm27 .ah-suggest{position:relative}
.ah-hwm27 .ah-suggest-list{
	position:absolute;left:0;right:0;top:calc(100% + 4px);z-index:20;
	background:var(--ah-panel);
	border:1px solid var(--ah-line);
	border-radius:var(--ah-radius);
	max-height:220px;overflow:auto;
	box-shadow:0 8px 24px color-mix(in srgb, var(--ah-ink) 12%, transparent);
}
.ah-hwm27 .ah-suggest-list button{
	display:flex;width:100%;justify-content:space-between;gap:10px;
	border:0;border-bottom:1px solid var(--ah-line);
	background:transparent;color:var(--ah-ink);
	text-align:left;padding:10px 12px;cursor:pointer;font:inherit;
}
.ah-hwm27 .ah-suggest-list button:hover{background:color-mix(in srgb, var(--ah-ink) 5%, transparent)}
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
.ah-hwm27 .ah-check{display:flex;gap:8px;align-items:flex-start;margin:10px 0;font-size:.9375rem}
.ah-hwm27 .ah-check input{width:auto;margin-top:3px}
.ah-hwm27 .ah-check label{margin:0;font-weight:500;color:var(--ah-ink)}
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
  function bindSuggest(){
    var input=qs('#ah-team-input'); if(!input||!window.ahHwm27) return;
    var box=qs('.ah-suggest-list');
    function render(items, typed){
      if(!box) return;
      if(!items.length){
        box.innerHTML='<div style="padding:10px 12px;color:#9aa3ad;font-size:12px">'+(typed?('Neue Mannschaft: „'+typed+'“'):'Namen der Mannschaft eintippen')+'</div>';
        box.hidden=false; return;
      }
      box.innerHTML=items.map(function(it){
        var n=it.count||0;
        var c=n===1?'1 Mitspieler':(n+' Mitspieler');
        return '<button type="button" data-team="'+it.name.replace(/"/g,'&quot;')+'"><span>'+it.name+'</span><span style="color:#9aa3ad">'+c+'</span></button>';
      }).join('');
      box.hidden=false;
      qsa('button[data-team]', box).forEach(function(btn){
        btn.addEventListener('click', function(e){
          e.preventDefault();
          input.value=btn.getAttribute('data-team');
          box.hidden=true;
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
    qsa('[data-pick-team]').forEach(function(btn){
      btn.addEventListener('click', function(e){
        e.preventDefault();
        input.value=btn.getAttribute('data-pick-team');
      });
    });
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded', bindSuggest);
  else bindSuggest();
})();
JS;
	}

	public static function get_profile( $user_id = 0 ) {
		$user_id = $user_id ? (int) $user_id : get_current_user_id();
		$profile = get_user_meta( $user_id, self::META_PROFILE, true );
		$profile = is_array( $profile ) ? $profile : array();
		// Name, E-Mail und Mannschaft kommen aus dem WooCommerce-Konto.
		$profile['name']  = self::account_display_name( $user_id );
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

	public static function account_edit_url() {
		return wc_get_endpoint_url( 'edit-account', '', wc_get_page_permalink( 'myaccount' ) );
	}

	public static function account_team_field() {
		$user_id = get_current_user_id();
		$team    = self::account_team( $user_id );
		$teams   = get_option( self::OPT_TEAMS, array() );
		echo '<fieldset class="ah-hwm27 ah-hwm27-account-team">';
		echo '<legend>' . esc_html__( 'Tippspiel', 'ah-hwm27' ) . '</legend>';
		echo '<div class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide ah-field">';
		echo '<label for="ah-team-input">' . esc_html__( 'Mannschaft', 'ah-hwm27' ) . '</label>';
		echo '<span class="ah-suggest" style="display:block;position:relative">';
		echo '<input type="text" class="woocommerce-Input woocommerce-Input--text input-text" name="ah_hwm27_team" id="ah-team-input" value="' . esc_attr( $team ) . '" autocomplete="off" placeholder="z. B. TuS Bünde" />';
		echo '<div class="ah-suggest-list" hidden></div></span>';
		echo '<span class="description">' . esc_html__( 'Für die Mannschaftswertung. Bestehende Mannschaft wählen oder neuen Namen eintippen.', 'ah-hwm27' ) . '</span>';
		echo '</div>';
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
		if ( $th === $rh && $ta === $ra ) {
			$p = 3;
		} elseif ( ( $th - $ta ) !== 0 && ( $rh - $ra ) !== 0 && ( ( $th > $ta && $rh > $ra ) || ( $th < $ta && $rh < $ra ) ) ) {
			$p = 1;
		} elseif ( $th === $ta && $rh === $ra ) {
			$p = 1;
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
		return $sum;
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
			return wc_get_page_permalink( 'myaccount' );
		}
		return $redirect;
	}

	/**
	 * @param string           $redirect Redirect URL.
	 * @param string           $requested Requested redirect.
	 * @param \WP_User|WP_Error $user User.
	 */
	public static function wp_login_redirect( $redirect, $requested, $user ) {
		if ( $user instanceof WP_User && self::user_should_use_my_account( $user ) ) {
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
				'name' => (string) ( $p['name'] ?? '' ),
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

	public static function match_locked( $match ) {
		$ts = self::match_ts( $match );
		return $ts > 0 && time() >= $ts;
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
			$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'uebersicht'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$labels = array(
				'uebersicht'    => 'Tippspiel',
				'anmeldung'     => 'Tippspiel-Anmeldung',
				'tippen'        => 'Tippen',
				'rangliste'     => 'Rangliste',
				'mannschaften'  => 'Mannschaften',
				'admin'         => 'Tippspiel-Verwaltung',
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

	public static function render_endpoint() {
		if ( ! is_user_logged_in() ) {
			echo '<div class="ah-hwm27"><div class="ah-card"><p>Bitte anmelden, um am Tippspiel teilzunehmen.</p></div></div>';
			return;
		}

		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'uebersicht'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base = wc_get_account_endpoint_url( self::ENDPOINT );
		$uid  = get_current_user_id();

		echo '<div class="ah-hwm27">';
		echo '<nav class="ah-tabs" aria-label="' . esc_attr__( 'Tippspiel Bereiche', 'ah-hwm27' ) . '"><ul>';
		self::tab( $base, 'uebersicht', 'Übersicht', $view );
		self::tab( $base, 'anmeldung', self::is_joined( $uid ) ? 'Meine Daten' : 'Mitmachen', $view );
		self::tab( $base, 'tippen', 'Tippen', $view );
		self::tab( $base, 'rangliste', 'Rangliste', $view );
		self::tab( $base, 'mannschaften', 'Mannschaften', $view );
		if ( self::can_manage() ) {
			self::tab( $base, 'admin', 'Verwaltung', $view );
		}
		echo '</ul></nav>';

		if ( isset( $_GET['ah_msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$msg = sanitize_text_field( wp_unslash( $_GET['ah_msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="ah-banner ok" role="status">' . esc_html( $msg ) . '</div>';
		}
		if ( isset( $_GET['ah_err'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$err = sanitize_text_field( wp_unslash( $_GET['ah_err'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="ah-banner warn" role="alert">' . esc_html( $err ) . '</div>';
		}

		switch ( $view ) {
			case 'anmeldung':
				self::render_join( $uid );
				break;
			case 'tippen':
				self::render_tips( $uid );
				break;
			case 'rangliste':
				self::render_rank();
				break;
			case 'mannschaften':
				self::render_teams( $uid, $base );
				break;
			case 'admin':
				if ( self::can_manage() ) {
					self::render_admin();
				} else {
					echo '<div class="ah-card"><div class="ah-banner warn">Dieser Bereich ist nur für die Shop-Verwaltung.</div>';
					echo '<p><a class="ah-btn secondary" href="' . esc_url( $base ) . '">Zur Übersicht</a></p></div>';
				}
				break;
			default:
				self::render_overview( $uid, $base );
		}
		echo '</div>';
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

	private static function action_url() {
		return admin_url( 'admin-post.php' );
	}

	public static function render_overview( $uid, $base ) {
		$stock       = get_option( self::OPT_STOCK, array() );
		$p           = self::get_profile( $uid );
		$jersey      = (int) ( $stock['jersey_left'] ?? 0 );
		$joined      = count( self::joined_users_sorted() );
		$is_in       = self::is_joined( $uid );
		$team        = self::account_team( $uid );
		$team_n      = '' !== $team ? self::team_count( $team ) : 0;
		$team_pct    = min( 100, (int) round( $team_n / self::SHIP_MIN * 100 ) );
		$team_ready  = $team_n >= self::SHIP_MIN;
		$account_url = self::account_edit_url();
		$tips_prog   = self::tips_progress( $uid );

		echo '<div class="ah-card">';
		echo '<h2>HEIM WM 27 Tippspiel</h2>';
		echo '<p class="ah-muted">Präsentiert von Bank-Banner. Tippe mit und sichere dir deine Belohnung.</p>';

		echo '<div class="ah-rewards" aria-label="Belohnungen">';
		echo '<div class="ah-reward"><h3>Mannschaft ab ' . esc_html( (string) self::SHIP_MIN ) . ' Mitspielern</h3>';
		echo '<p>Sind in deiner Mannschaft mindestens ' . esc_html( (string) self::SHIP_MIN ) . ' Personen angemeldet und beim Tippspiel dabei, erhält das Team Trikots – unabhängig davon, wer gewinnt.</p>';
		if ( '' !== $team ) {
			echo '<p style="margin-top:8px"><strong>' . esc_html( $team ) . '</strong> · ' . esc_html( self::people_label( $team_n ) );
			echo $team_ready
				? ' · <strong>Versand möglich</strong>'
				: ( ' · noch ' . esc_html( (string) ( self::SHIP_MIN - $team_n ) ) . ' bis zum Versand' );
			echo '</p><div class="ah-bar" aria-hidden="true"><i style="width:' . esc_attr( (string) $team_pct ) . '%"></i></div>';
		} else {
			echo '<p style="margin-top:8px">Trag unter Kontodetails deine Mannschaft ein, dann siehst du hier den Fortschritt.</p>';
		}
		echo '</div>';
		echo '<div class="ah-reward"><h3>Pakete für die Top ' . esc_html( (string) self::TOP_TIPPERS ) . ' Tipper</h3>';
		echo '<p>Zusätzlich gibt es Extra-Pakete für die besten ' . esc_html( (string) self::TOP_TIPPERS ) . ' Einzelpersonen in der Tipprangliste – das sind persönliche Preise, kein Mannschaftspreis.</p>';
		echo '<div class="ah-row" style="margin-top:10px"><a class="ah-btn secondary" href="' . esc_url( add_query_arg( 'view', 'rangliste', $base ) ) . '">Zur Rangliste</a></div>';
		echo '</div></div>';

		echo '<div class="ah-grid" style="margin-bottom:16px">';
		echo '<div class="ah-stat"><strong>' . esc_html( (string) $jersey ) . '</strong><span>' . esc_html( 1 === $jersey ? 'Trikot noch verfügbar' : 'Trikots noch verfügbar' ) . '</span></div>';
		if ( $is_in && '' !== $team ) {
			echo '<div class="ah-stat"><strong>' . esc_html( (string) $team_n ) . '</strong><span>in deiner Mannschaft</span></div>';
		} elseif ( $is_in ) {
			echo '<div class="ah-stat"><strong>' . esc_html( (string) self::user_points( $uid ) ) . '</strong><span>Deine Punkte</span></div>';
		} else {
			echo '<div class="ah-stat"><strong>' . esc_html( (string) $joined ) . '</strong><span>Mitspieler dabei</span></div>';
		}
		echo '</div>';

		echo '<h3>Dein Fortschritt</h3>';
		self::render_progress_timeline( $uid, $base, $account_url, $tips_prog );

		if ( $is_in ) {
			$team_label = (string) ( $p['team'] ?? '' );
			if ( '' !== $team_label ) {
				$team_label .= ' (' . $team_n . ' / ' . self::SHIP_MIN . ' Teilnehmer)';
			}
			echo '<div class="ah-banner ok" style="margin-top:16px"><ul class="ah-facts">';
			echo '<li><span class="ah-fact-label">Name</span><span class="ah-fact-value">' . esc_html( $p['name'] ?? '' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Mannschaft</span><span class="ah-fact-value">' . esc_html( $team_label ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Belohnung</span><span class="ah-fact-value">' . esc_html( self::reward_label( $uid ) ) . '</span></li>';
			echo '</ul></div>';
			echo '<div class="ah-row" style="margin-top:12px"><a class="ah-btn button" href="' . esc_url( add_query_arg( 'view', 'tippen', $base ) ) . '">Jetzt tippen</a>';
			echo '<a class="ah-btn secondary" href="' . esc_url( add_query_arg( 'view', 'mannschaften', $base ) ) . '">Mannschaften ansehen</a></div>';
		}
		echo '</div>';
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
				'title' => 'Mannschaft wählen',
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
				'desc'  => $is_in ? 'Du bist dabei. Trikotgröße und Teilnahme sind bestätigt.' : 'Größe wählen, Geburtsdatum angeben und Teilnahme bestätigen.',
				'done'  => $is_in,
				'links' => $is_in ? array() : array(
					array(
						'url'     => add_query_arg( 'view', 'anmeldung', $base ),
						'label'   => 'Jetzt mitmachen',
						'primary' => ( '' !== $name && '' !== $email && '' !== $team ),
					),
				),
			),
		);

		if ( $is_in ) {
			$open   = (int) $tips_prog['open'];
			$tipped = (int) $tips_prog['tipped'];
			$steps[] = array(
				'title' => 'Offene Spiele tippen',
				'desc'  => $open > 0
					? ( $tipped . ' von ' . $open . ' offenen Spielen getippt.' )
					: 'Aktuell keine offenen Spiele – Ergebnisse folgen in der Rangliste.',
				'done'  => ! empty( $tips_prog['done'] ),
				'links' => array(
					array( 'url' => add_query_arg( 'view', 'tippen', $base ), 'label' => 'Zum Tippen', 'primary' => empty( $tips_prog['done'] ) && $open > 0 ),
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
		echo '<div class="ah-bar" aria-hidden="true" style="margin:0 0 16px;height:8px;border-radius:999px;background:color-mix(in srgb,var(--ah-ink) 10%,transparent);overflow:hidden"><i style="display:block;height:100%;width:' . esc_attr( (string) $pct ) . '%;background:var(--ah-brand,#377530);border-radius:999px"></i></div>';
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
		return array(
			'open'   => $open,
			'tipped' => $tipped,
			'done'   => ( 0 === $open ) || ( $tipped >= $open ),
		);
	}

	public static function render_teams( $uid, $base ) {
		$teams = (array) get_option( self::OPT_TEAMS, array() );
		$my    = strtolower( self::account_team( $uid ) );
		echo '<div class="ah-card"><h2>Mitspielende Mannschaften</h2>';
		echo '<p class="ah-muted">Ab ' . esc_html( (string) self::SHIP_MIN ) . ' bestätigten Mitspielern ist der Trikot-Versand an die Mannschaft möglich.</p>';
		if ( ! $teams ) {
			echo '<div class="ah-banner info">Noch keine Mannschaft eingetragen.</div></div>';
			return;
		}
		$rows = array();
		foreach ( $teams as $team ) {
			$n = self::team_count( $team );
			if ( $n < 1 ) {
				continue;
			}
			$rows[] = array(
				'team' => $team,
				'n'    => $n,
			);
		}
		usort(
			$rows,
			static function ( $a, $b ) {
				return ( $b['n'] <=> $a['n'] ) ?: strcasecmp( $a['team'], $b['team'] );
			}
		);
		if ( ! $rows ) {
			echo '<div class="ah-banner info">Noch keine Mannschaft mit Mitspielern.</div></div>';
			return;
		}
		echo '<div class="ah-chips">';
		foreach ( $rows as $row ) {
			$team  = $row['team'];
			$n     = $row['n'];
			$mine  = '' !== $my && strtolower( $team ) === $my;
			$extra = $n >= self::SHIP_MIN ? ' · Versand möglich' : '';
			echo '<span class="ah-chip"' . ( $mine ? ' style="border-color:var(--ah-brand,#377530);background:color-mix(in srgb,var(--ah-brand,#377530) 10%,transparent)"' : '' ) . '>';
			echo '<strong>' . esc_html( $team ) . '</strong> · ' . esc_html( self::people_label( $n ) ) . esc_html( $extra );
			if ( $mine ) {
				echo ' · Du';
			}
			echo '</span>';
		}
		echo '</div>';
		echo '<div class="ah-row" style="margin-top:16px"><a class="ah-btn secondary" href="' . esc_url( self::account_edit_url() ) . '">Mannschaft in Kontodetails ändern</a></div>';
		echo '</div>';
	}

	public static function render_join( $uid ) {
		$account_url = self::account_edit_url();
		if ( self::is_joined( $uid ) ) {
			$p      = self::get_profile( $uid );
			$stock  = get_option( self::OPT_STOCK, array() );
			$jersey = (int) ( $stock['jersey_left'] ?? 0 );
			echo '<div class="ah-card"><h2>Meine Daten</h2>';
			echo '<ul class="ah-facts">';
			echo '<li><span class="ah-fact-label">Name</span><span class="ah-fact-value">' . esc_html( $p['name'] ?? '' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">E-Mail</span><span class="ah-fact-value">' . esc_html( $p['email'] ?? '' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Mannschaft</span><span class="ah-fact-value">' . esc_html( $p['team'] ?? '' ) . '</span></li>';
			echo '<li><span class="ah-fact-label">Trikotgröße</span><span class="ah-fact-value">' . esc_html( $p['size'] ?? '' ) . '</span></li>';
			echo '</ul>';
			echo '<p class="ah-muted" style="margin-top:12px">Name, E-Mail und Mannschaft änderst du unter <a href="' . esc_url( $account_url ) . '">Mein Konto → Kontodetails</a>.</p>';
			echo '<div class="ah-banner ok" style="margin-top:12px">Deine Belohnung: ' . esc_html( self::reward_label( $uid ) ) . '</div>';
			echo '<div class="ah-banner info" style="margin-top:12px">' . esc_html( 1 === $jersey ? 'Noch 1 Trikot verfügbar' : ( 'Noch ' . $jersey . ' Trikots verfügbar' ) ) . '</div></div>';
			return;
		}

		$name    = self::account_display_name( $uid );
		$email   = self::account_email( $uid );
		$team    = self::account_team( $uid );
		$stock   = get_option( self::OPT_STOCK, array() );
		$by_size = self::tracks_jersey_by_size( $stock );
		$sizes   = self::SIZES;
		$jersey  = (int) ( $stock['jersey_left'] ?? 0 );
		$ready   = ( '' !== $name && '' !== $email && '' !== $team );

		echo '<div class="ah-card"><h2>Mitmachen beim Tippspiel</h2>';
		echo '<p class="ah-muted">Name, E-Mail und Mannschaft kommen aus deinem Shop-Konto.</p>';

		echo '<div class="ah-banner ' . ( $ready ? 'ok' : 'warn' ) . '"><ul class="ah-facts">';
		echo '<li><span class="ah-fact-label">Name</span><span class="ah-fact-value">' . esc_html( $name !== '' ? $name : 'noch nicht hinterlegt' ) . '</span></li>';
		echo '<li><span class="ah-fact-label">E-Mail</span><span class="ah-fact-value">' . esc_html( $email !== '' ? $email : 'noch nicht hinterlegt' ) . '</span></li>';
		echo '<li><span class="ah-fact-label">Mannschaft</span><span class="ah-fact-value">' . esc_html( $team !== '' ? $team : 'noch nicht hinterlegt' ) . '</span></li>';
		echo '</ul>';
		echo '<p style="margin:10px 0 0"><a href="' . esc_url( $account_url ) . '">In den Kontodetails ändern</a></p></div>';

		if ( ! $ready ) {
			echo '<div class="ah-banner info">Bitte zuerst Name, E-Mail und Mannschaft unter Kontodetails eintragen. Danach kannst du hier mitmachen.</div>';
			echo '<a class="ah-btn" href="' . esc_url( $account_url ) . '">Zu den Kontodetails</a></div>';
			return;
		}

		echo '<form method="post" action="' . esc_url( self::action_url() ) . '">';
		echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
		echo '<input type="hidden" name="ah_do" value="join" />';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<div class="ah-field"><label>Geburtsdatum</label><input type="date" name="dob" required /></div>';
		echo '<div class="ah-field"><label>Trikotgröße</label><select name="size" required>';
		echo '<option value="" selected disabled>Größe wählen</option>';
		foreach ( $sizes as $size ) {
			$left     = (int) ( $stock['jersey'][ $size ] ?? 0 );
			$disabled = $by_size && $left <= 0;
			printf(
				'<option value="%1$s" %2$s>Größe %1$s%3$s</option>',
				esc_attr( $size ),
				disabled( $disabled, true, false ),
				( $by_size && $left <= 0 ) ? ' – leider ausverkauft' : ''
			);
		}
		echo '</select></div>';
		echo '<div class="ah-banner info">' . esc_html( 1 === $jersey ? 'Noch 1 Trikot verfügbar' : ( 'Noch ' . $jersey . ' Trikots verfügbar' ) ) . '</div>';
		echo '<div class="ah-check"><input type="checkbox" name="terms" id="ah-terms" value="1" required /><label for="ah-terms">Ich akzeptiere die Teilnahmebedingungen</label></div>';
		echo '<div class="ah-check"><input type="checkbox" name="newsletter" id="ah-nl" value="1" /><label for="ah-nl">Ja, ich möchte den Newsletter (ab 18 Jahren)</label></div>';
		echo '<div class="ah-check"><input type="checkbox" name="keep_account" id="ah-keep" value="1" /><label for="ah-keep">Mein Konto nach der WM behalten (für den Shop)</label></div>';
		echo '<button class="ah-btn" type="submit">Jetzt teilnehmen</button>';
		echo '</form></div>';
	}

	public static function render_tips( $uid ) {
		if ( ! self::is_joined( $uid ) ) {
			echo '<div class="ah-card"><div class="ah-banner warn">Bitte zuerst mitmachen – dann kannst du tippen.</div>';
			echo '<p><a class="ah-btn" href="' . esc_url( add_query_arg( 'view', 'anmeldung', wc_get_account_endpoint_url( self::ENDPOINT ) ) ) . '">Zur Anmeldung</a></p></div>';
			return;
		}
		$tips    = get_user_meta( $uid, self::META_TIPS, true );
		$tips    = is_array( $tips ) ? $tips : array();
		$results = get_option( self::OPT_RESULTS, array() );
		$matches = self::sorted_matches();
		$points  = self::user_points( $uid );

		echo '<div class="ah-card"><h2>Deine Tipps</h2>';
		echo '<p class="ah-muted">Aktuell: ' . esc_html( self::points_label( $points ) ) . '. Vor dem Anpfiff kannst du den Tipp noch ändern.</p>';
		echo '<form method="post" action="' . esc_url( self::action_url() ) . '">';
		echo '<input type="hidden" name="action" value="ah_hwm27_action" />';
		echo '<input type="hidden" name="ah_do" value="tips" />';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<table><thead><tr><th>Spiel</th><th>Dein Tipp</th><th>Ergebnis</th><th>Punkte</th></tr></thead><tbody>';
		foreach ( $matches as $match ) {
			$id     = $match['id'];
			$ts     = self::match_ts( $match );
			$locked = self::match_locked( $match );
			$tip    = $tips[ $id ] ?? array( 'h' => '', 'a' => '' );
			$res    = ( $locked && isset( $results[ $id ]['h'], $results[ $id ]['a'] ) && '' !== (string) $results[ $id ]['h'] && '' !== (string) $results[ $id ]['a'] )
				? $results[ $id ]
				: null;
			$pts    = self::tip_points( $tip, $res, ! empty( $match['double'] ) );
			echo '<tr><td><strong>' . esc_html( $match['home'] . ' – ' . $match['away'] ) . '</strong>';
			echo '<div class="ah-muted">' . esc_html( $ts ? wp_date( 'D d.m.Y H:i', $ts ) : '' ) . '</div>';
			if ( ! empty( $match['double'] ) ) {
				echo ' <span class="ah-pill double">Doppelte Punkte</span>';
			}
			echo $locked ? ' <span class="ah-pill">Tipp geschlossen</span>' : ' <span class="ah-pill open">Noch tippbar</span>';
			echo '</td><td><div class="ah-score">';
			printf(
				'<input type="number" min="0" max="99" name="tips[%1$s][h]" value="%2$s" %3$s aria-label="Tore Heim" /><span class="ah-score-sep" aria-hidden="true">:</span><input type="number" min="0" max="99" name="tips[%1$s][a]" value="%4$s" %3$s aria-label="Tore Gast" />',
				esc_attr( $id ),
				esc_attr( (string) ( $tip['h'] ?? '' ) ),
				disabled( $locked, true, false ),
				esc_attr( (string) ( $tip['a'] ?? '' ) )
			);
			echo '</div></td><td>';
			echo $res ? esc_html( $res['h'] . ':' . $res['a'] ) : ( $locked ? 'Ergebnis folgt' : '–' );
			echo '</td><td><strong>' . ( $res ? esc_html( (string) $pts ) : '–' ) . '</strong></td></tr>';
		}
		echo '</tbody></table><p style="margin-top:12px"><button class="ah-btn" type="submit">Tipps speichern</button></p></form></div>';
	}

	public static function render_rank() {
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'einzel'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base = add_query_arg( 'view', 'rangliste', wc_get_account_endpoint_url( self::ENDPOINT ) );
		echo '<div class="ah-card"><h2>Rangliste</h2>';
		echo '<nav class="ah-tabs" aria-label="' . esc_attr__( 'Ranglisten', 'ah-hwm27' ) . '"><ul>';
		printf(
			'<li class="%1$s"><a class="%2$s" href="%3$s"%4$s>Einzelwertung</a></li>',
			esc_attr( 'einzel' === $tab ? 'is-active' : '' ),
			esc_attr( 'einzel' === $tab ? 'active' : '' ),
			esc_url( add_query_arg( 'tab', 'einzel', $base ) ),
			'einzel' === $tab ? ' aria-current="page"' : ''
		);
		printf(
			'<li class="%1$s"><a class="%2$s" href="%3$s"%4$s>Mannschaftswertung</a></li>',
			esc_attr( 'verein' === $tab ? 'is-active' : '' ),
			esc_attr( 'verein' === $tab ? 'active' : '' ),
			esc_url( add_query_arg( 'tab', 'verein', $base ) ),
			'verein' === $tab ? ' aria-current="page"' : ''
		);
		echo '</ul></nav>';

		if ( 'verein' === $tab ) {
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
			echo '<table><thead><tr><th>Platz</th><th>Mannschaft</th><th>Mitspieler</th><th>Punkte</th><th>Versand</th></tr></thead><tbody>';
			$prev = null;
			$rank = 0;
			foreach ( $rows as $i => $row ) {
				if ( $row['pts'] !== $prev ) {
					$rank = $i + 1;
					$prev = $row['pts'];
				}
				$paket = $row['count'] >= self::SHIP_MIN
					? '<span class="ah-pill open">ab ' . esc_html( (string) self::SHIP_MIN ) . ': Versand möglich</span>'
					: '<span class="ah-pill">noch ' . esc_html( (string) ( self::SHIP_MIN - (int) $row['count'] ) ) . ' bis Versand</span>';
				echo '<tr><td>' . esc_html( (string) $rank ) . '</td><td>' . esc_html( $row['team'] ) . '</td><td>' . esc_html( (string) $row['count'] ) . '</td><td><strong>' . esc_html( (string) $row['pts'] ) . '</strong></td><td>' . $paket . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			if ( ! $rows ) {
				echo '<tr><td colspan="5" class="ah-muted">Noch keine Mannschaften in der Wertung.</td></tr>';
			}
			echo '</tbody></table></div>';
			return;
		}

		$rows = self::ranking();
		echo '<table><thead><tr><th>Platz</th><th>Name</th><th>Mannschaft</th><th>Punkte</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr><td>' . esc_html( (string) $row['rank'] ) . '</td><td>' . esc_html( $row['name'] ) . '</td><td>' . esc_html( $row['team'] ) . '</td><td><strong>' . esc_html( (string) $row['pts'] ) . '</strong></td></tr>';
		}
		if ( ! $rows ) {
			echo '<tr><td colspan="4" class="ah-muted">Noch niemand tippt mit.</td></tr>';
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
		$jersey = (int) ( $stock['jersey_left'] ?? 0 );
		echo '<div class="ah-card"><h2>Verwaltung</h2>';
		echo '<p class="ah-muted">Nur für Administratoren und Shop-Manager. Hier pflegst du Spiele, Ergebnisse und den Trikot-Bestand – alles in der Shop-Verwaltung.</p>';
		echo '<div class="ah-row" style="margin:12px 0">';
		echo '<a class="ah-btn button" href="' . esc_url( self::admin_page_url( 'ergebnisse' ) ) . '">Ergebnisse eintragen</a>';
		echo '<a class="ah-btn secondary" href="' . esc_url( self::admin_page_url( 'spiele' ) ) . '">Spiele bearbeiten</a>';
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
		$base = wc_get_account_endpoint_url( self::ENDPOINT );

		if ( 'join' === $do ) {
			self::handle_join( $uid );
			wp_safe_redirect( add_query_arg( array( 'view' => 'uebersicht', 'ah_msg' => rawurlencode( 'Du bist dabei – viel Erfolg beim Tippen!' ) ), $base ) );
			exit;
		}
		if ( 'tips' === $do ) {
			self::handle_tips( $uid );
			wp_safe_redirect( add_query_arg( array( 'view' => 'tippen', 'ah_msg' => rawurlencode( 'Deine Tipps wurden gespeichert.' ) ), $base ) );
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

	private static function handle_join( $uid ) {
		if ( self::is_joined( $uid ) ) {
			return;
		}
		$name  = self::account_display_name( $uid );
		$email = self::account_email( $uid );
		$team  = self::account_team( $uid );
		if ( '' !== $team ) {
			$team = self::upsert_team( $team );
			update_user_meta( $uid, self::META_TEAM, $team );
		}
		$dob        = isset( $_POST['dob'] ) ? sanitize_text_field( wp_unslash( $_POST['dob'] ) ) : '';
		$size       = isset( $_POST['size'] ) ? sanitize_text_field( wp_unslash( $_POST['size'] ) ) : '';
		$terms      = ! empty( $_POST['terms'] );
		$newsletter = ! empty( $_POST['newsletter'] );
		$keep       = ! empty( $_POST['keep_account'] );

		if ( ! $name || ! $email || ! $team ) {
			wp_die( esc_html__( 'Bitte zuerst Name, E-Mail und Mannschaft unter Mein Konto → Kontodetails eintragen.', 'ah-hwm27' ) );
		}
		if ( ! $dob || ! $terms ) {
			wp_die( esc_html__( 'Bitte Geburtsdatum angeben und die Teilnahmebedingungen akzeptieren.', 'ah-hwm27' ) );
		}
		if ( ! in_array( $size, self::SIZES, true ) ) {
			wp_die( esc_html__( 'Bitte eine Trikotgröße wählen.', 'ah-hwm27' ) );
		}

		$age = self::age_from_dob( $dob );
		if ( null !== $age && $age < 18 ) {
			$newsletter = false;
		}

		$article = self::with_stock_lock(
			static function () use ( $size ) {
				$stock   = get_option( self::OPT_STOCK, array() );
				$by_size = self::tracks_jersey_by_size( $stock );
				$article = 'jersey';

				if ( $by_size ) {
					if ( (int) ( $stock['jersey_left'] ?? 0 ) <= 0 || (int) ( $stock['jersey'][ $size ] ?? 0 ) <= 0 ) {
						$article = 'shirt';
						if ( (int) ( $stock['shirt'][ $size ] ?? 0 ) <= 0 ) {
							return new WP_Error( 'sold_out', __( 'Diese Größe ist leider ausverkauft. Bitte eine andere Größe wählen.', 'ah-hwm27' ) );
						}
						$stock['shirt'][ $size ] = (int) $stock['shirt'][ $size ] - 1;
					} else {
						$stock['jersey_left']     = (int) $stock['jersey_left'] - 1;
						$stock['jersey'][ $size ] = (int) $stock['jersey'][ $size ] - 1;
					}
				} elseif ( (int) ( $stock['jersey_left'] ?? 0 ) <= 0 ) {
					$article    = 'shirt';
					$shirt_left = (int) ( $stock['shirt_left'] ?? $stock['shirt_total'] ?? 0 );
					if ( $shirt_left <= 0 ) {
						return new WP_Error( 'sold_out', __( 'Leider sind keine Trikots oder T-Shirts mehr verfügbar.', 'ah-hwm27' ) );
					}
					$stock['shirt_left'] = $shirt_left - 1;
				} else {
					$stock['jersey_left'] = (int) $stock['jersey_left'] - 1;
				}

				update_option( self::OPT_STOCK, $stock, false );
				return $article;
			}
		);

		if ( is_wp_error( $article ) ) {
			wp_die( esc_html( $article->get_error_message() ) );
		}

		update_user_meta(
			$uid,
			self::META_PROFILE,
			array(
				'name'         => $name,
				'email'        => $email,
				'dob'          => $dob,
				'team'         => $team,
				'size'         => $size,
				'newsletter'   => $newsletter ? 1 : 0,
				'keep_account' => $keep ? 1 : 0,
				'article'      => $article,
				'confirmed'    => 1,
				'confirmed_at' => time(),
			)
		);
		if ( ! get_user_meta( $uid, self::META_TIPS, true ) ) {
			update_user_meta( $uid, self::META_TIPS, array() );
		}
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

	private static function handle_tips( $uid ) {
		if ( ! self::is_joined( $uid ) ) {
			return;
		}
		$posted  = isset( $_POST['tips'] ) && is_array( $_POST['tips'] ) ? wp_unslash( $_POST['tips'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$current = get_user_meta( $uid, self::META_TIPS, true );
		$current = is_array( $current ) ? $current : array();
		foreach ( get_option( self::OPT_MATCHES, array() ) as $match ) {
			$id = $match['id'];
			if ( self::match_locked( $match ) ) {
				continue;
			}
			if ( ! isset( $posted[ $id ] ) || ! is_array( $posted[ $id ] ) ) {
				continue;
			}
			$current[ $id ] = array(
				'h' => '' === $posted[ $id ]['h'] ? '' : (string) max( 0, min( 99, (int) $posted[ $id ]['h'] ) ),
				'a' => '' === $posted[ $id ]['a'] ? '' : (string) max( 0, min( 99, (int) $posted[ $id ]['a'] ) ),
			);
		}
		update_user_meta( $uid, self::META_TIPS, $current );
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
			// Ergebnisse erst nach Anpfiff – sonst können Tipps noch geändert werden.
			if ( ! self::match_locked( $match ) ) {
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

	public static function ajax_teams() {
		check_ajax_referer( self::NONCE, 'nonce' );
		$q = isset( $_POST['q'] ) ? self::normalize_team( wp_unslash( $_POST['q'] ) ) : '';
		$q_l = strtolower( $q );
		$items = array();
		foreach ( (array) get_option( self::OPT_TEAMS, array() ) as $team ) {
			if ( $q_l && false === strpos( strtolower( $team ), $q_l ) ) {
				continue;
			}
			$items[] = array(
				'name'  => $team,
				'count' => self::team_count( $team ),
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
		$ok  = array( 'uebersicht', 'gewinner', 'spiele', 'ergebnisse', 'bestand', 'teilnehmer', 'zuruecksetzen' );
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
	$(document).on('click','[data-delete-match]',function(e){
		e.preventDefault();
		var $row=$(this).closest('tr');
		var label=($row.find('input[name$="[home]"]').val()||'')+' – '+($row.find('input[name$="[away]"]').val()||'');
				if(!window.confirm('Dieses Spiel wirklich löschen?\n'+label)) return;
		$row.remove();
	});
})(jQuery);
JS;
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
			case 'save_stock':
				self::save_stock_from_request( wp_unslash( $_POST ) );
				$msg = 'Der Bestand wurde gespeichert.';
				$tab = 'bestand';
				break;
			case 'delete_participant':
				$deleted = self::admin_delete_participant( isset( $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0 );
				$msg     = $deleted ? 'Teilnehmer wurde gelöscht. Bestand wurde zurückgebucht.' : 'Teilnehmer konnte nicht gelöscht werden.';
				$tab     = 'teilnehmer';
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
					$stock['shirt_left'] = (int) ( $stock['shirt_left'] ?? 0 ) + 1;
				} else {
					if ( $by_size && '' !== $size && isset( $stock['jersey'][ $size ] ) ) {
						$stock['jersey'][ $size ] = (int) $stock['jersey'][ $size ] + 1;
					}
					$stock['jersey_left'] = (int) ( $stock['jersey_left'] ?? 0 ) + 1;
				}
				update_option( self::OPT_STOCK, $stock, false );
				return true;
			}
		);

		if ( is_wp_error( $restored ) ) {
			return false;
		}

		delete_user_meta( $user_id, self::META_PROFILE );
		delete_user_meta( $user_id, self::META_TIPS );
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
		fputcsv( $out, array( '#', 'Name', 'E-Mail', 'Mannschaft', 'Größe', 'Artikel', 'Punkte', 'Bestätigt am' ), ';' );
		$n = 0;
		foreach ( self::joined_users_sorted() as $uid ) {
			++$n;
			$p = self::get_profile( $uid );
			fputcsv(
				$out,
				array(
					$n,
					$p['name'] ?? '',
					$p['email'] ?? '',
					$p['team'] ?? '',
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
			$class  = ( false !== stripos( $notice, 'abgebrochen' ) ) ? 'notice-error' : 'notice-success';
			echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
		}

		$tabs = array(
			'uebersicht'    => 'Übersicht',
			'gewinner'      => 'Gewinner',
			'spiele'        => 'Spiele',
			'ergebnisse'    => 'Ergebnisse',
			'bestand'       => 'Trikots &amp; T-Shirts',
			'teilnehmer'    => 'Teilnehmer',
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
			case 'ergebnisse':
				self::admin_tab_results();
				break;
			case 'bestand':
				self::admin_tab_stock();
				break;
			case 'teilnehmer':
				self::admin_tab_participants();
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
			echo '<table class="widefat striped"><thead><tr><th>Platz</th><th>Name</th><th>Mannschaft</th><th>Punkte</th></tr></thead><tbody>';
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
			$id = $match['id'] ?? '';
			$has = isset( $results[ $id ]['h'], $results[ $id ]['a'] ) && '' !== $results[ $id ]['h'] && '' !== $results[ $id ]['a'];
			if ( ! $has ) {
				++$open;
				if ( self::match_locked( $match ) ) {
					++$due;
				}
			}
		}

		echo '<div class="ah-admin-cards">';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) count( $joined ) ) . '</strong><span>Angemeldete Mitspieler</span></div>';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) count( (array) $matches ) ) . '</strong><span>Spiele im Tippspiel</span></div>';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) $due ) . '</strong><span>Ergebnisse noch einzutragen</span></div>';
		echo '<div class="ah-admin-card"><strong>' . esc_html( (string) (int) ( $stock['jersey_left'] ?? 0 ) ) . '</strong><span>Trikots noch verfügbar</span></div>';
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
			if ( $has || ! self::match_locked( $match ) ) {
				continue;
			}
			++$rows;
			echo '<tr><td>' . esc_html( date_i18n( 'D d.m.Y H:i', strtotime( $match['when'] ) ) ) . '</td>';
			echo '<td><strong>' . esc_html( $match['home'] . ' – ' . $match['away'] ) . '</strong>';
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
		echo '<p class="description">Einfach Heim, Gast und Anstoßzeit eintragen. Die Uhrzeit ist die Zeit auf der Website.</p>';
		echo '<form method="post" action="' . esc_url( self::admin_page_url( 'spiele' ) ) . '">';
		wp_nonce_field( self::NONCE, 'ah_nonce' );
		echo '<input type="hidden" name="ah_hwm27_admin" value="add_match" />';
		echo '<div class="ah-add-grid">';
		echo '<div class="ah-field"><label for="new_home">Heimmannschaft</label><input type="text" name="new_home" id="new_home" required placeholder="z. B. Deutschland" autocomplete="off" /></div>';
		echo '<div class="ah-field"><label for="new_away">Gastmannschaft</label><input type="text" name="new_away" id="new_away" required placeholder="z. B. Tunesien" autocomplete="off" /></div>';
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

		echo '<div class="ah-admin-panel"><h2>Ergebnisse eintragen</h2>';
		echo '<p class="description">Tore links = Heim, rechts = Gast. Mit Enter oder „:“ springst du zum nächsten Feld. Felder leer lassen, wenn das Ergebnis noch fehlt.</p>';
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
			$due = self::match_locked( $match ) && ! $has;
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
			$locked = self::match_locked( $match );
			$status = $has ? 'is-done' : ( $locked ? 'is-open' : 'is-live' );
			$status_label = $has ? 'Schon eingetragen' : ( $locked ? 'Bitte eintragen' : 'Noch nicht angepfiffen' );
			echo '<tr>';
			echo '<td><strong style="font-size:1.05rem">' . esc_html( $match['home'] . ' – ' . $match['away'] ) . '</strong>';
			if ( ! empty( $match['double'] ) ) {
				echo ' <span class="ah-badge">Doppelte Punkte</span>';
			}
			echo '<div class="ah-match-meta">' . esc_html( wp_date( 'l, d.m.Y · H:i', self::match_ts( $match ) ) ) . '</div>';
			echo '<span class="ah-badge ' . esc_attr( $status ) . '">' . esc_html( $status_label ) . '</span>';
			if ( ! $locked ) {
				echo '<p class="description" style="margin:8px 0 0">Ergebnis erst nach Anpfiff speicherbar – Tipps sind bis dahin noch offen.</p>';
			}
			echo '</td>';
			echo '<td><div class="ah-score-row">';
			printf(
				'<input type="number" inputmode="numeric" min="0" max="99" step="1" name="results[%1$s][h]" value="%2$s" %3$s aria-label="Tore Heim" />',
				esc_attr( $id ),
				esc_attr( (string) ( $res['h'] ?? '' ) ),
				disabled( ! $locked, true, false )
			);
			echo '<span class="ah-score-colon">:</span>';
			printf(
				'<input type="number" inputmode="numeric" min="0" max="99" step="1" name="results[%1$s][a]" value="%2$s" %3$s aria-label="Tore Gast" />',
				esc_attr( $id ),
				esc_attr( (string) ( $res['a'] ?? '' ) ),
				disabled( ! $locked, true, false )
			);
			echo '<input type="hidden" name="results_clear[' . esc_attr( $id ) . ']" value="0" data-clear-flag />';
			echo '</div></td>';
			echo '<td>';
			if ( $locked ) {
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

	private static function admin_tab_stock() {
		$stock   = get_option( self::OPT_STOCK, array() );
		$by_size = self::tracks_jersey_by_size( $stock );

		echo '<div class="ah-admin-panel"><h2>Trikots &amp; T-Shirts</h2>';
		echo '<p class="description">Hier stellst du ein, wie viele Trikots und T-Shirts noch vergeben werden können.</p>';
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
		echo '<td><input name="jersey_left" id="jersey_left" type="number" min="0" class="small-text" value="' . esc_attr( (string) (int) ( $stock['jersey_left'] ?? 0 ) ) . '" />';
		echo '<p class="description">Das sehen die Mitspieler auf der Tippspiel-Seite. Bei jeder Anmeldung sinkt die Zahl um 1.</p></td></tr>';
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
		echo '<td><input name="shirt_left" id="shirt_left" type="number" min="0" class="small-text" value="' . esc_attr( (string) (int) ( $stock['shirt_left'] ?? $stock['shirt_total'] ?? 500 ) ) . '" />';
		echo '<p class="description">Nur nötig, wenn die Trikots aufgebraucht sind und du nicht nach Größe führst.</p></td></tr>';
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
				$ready = $count >= self::SHIP_MIN;
				echo '<div class="ah-team-block">';
				echo '<h3>' . esc_html( $team ) . ' · ' . esc_html( self::people_label( $count ) ) . ' ';
				echo $ready
					? '<span class="ah-badge is-done">Versand möglich (ab ' . esc_html( (string) self::SHIP_MIN ) . ')</span>'
					: '<span class="ah-badge is-open">noch ' . esc_html( (string) ( self::SHIP_MIN - $count ) ) . ' Mitspieler bis zum Versand</span>';
				echo '</h3>';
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

		echo '<table class="widefat striped"><thead><tr><th>#</th><th>Name</th><th>Mannschaft</th><th>Größe</th><th>Belohnung</th><th>Punkte</th><th>Angemeldet am</th><th></th></tr></thead><tbody>';
		$n = 0;
		foreach ( $joined as $uid ) {
			++$n;
			$p       = self::get_profile( $uid );
			$article = ( $p['article'] ?? '' ) === 'shirt' ? 'T-Shirt' : 'Trikot';
			$name    = (string) ( $p['name'] ?? '' );
			echo '<tr>';
			echo '<td>' . esc_html( (string) $n ) . '</td>';
			echo '<td>' . esc_html( $name ) . '<div class="ah-match-meta">' . esc_html( $p['email'] ?? '' ) . '</div></td>';
			echo '<td>' . esc_html( $p['team'] ?? '' ) . '</td>';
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
		$teams   = count( (array) get_option( self::OPT_TEAMS, array() ) );
		$stock   = get_option( self::OPT_STOCK, array() );
		$jersey  = (int) ( $stock['jersey_left'] ?? 0 );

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
		update_option( self::OPT_RESULTS, array(), false );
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
