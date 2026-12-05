<?php
/**
 * License-gated updates for the Stackless theme downloaded from GauravTiwari.org.
 * Included only in the direct-download distribution, never WordPress.org builds.
 * The key gates theme updates only; every theme feature works without it.
 *
 * Every site sees new versions under Dashboard > Updates and Appearance > Themes. Without an
 * active license the update entry has no package, the way WordPress lists an update it cannot
 * install, and installing it stops with a message that points to the license screen.
 *
 * @package Stackless
 * @license GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'Stackless_Theme_License', false ) ) {
	return;
}

final class Stackless_Theme_License {
	const SLUG          = 'stackless-theme';
	const PRODUCT_ID    = 1183774;
	const SERVER        = 'https://gauravtiwari.org/';
	const ACCOUNT       = 'https://gauravtiwari.org/account/licenses/';
	const PRODUCT       = 'https://gauravtiwari.org/product/stackless-theme/';
	const CHANGELOG     = 'https://gauravtiwari.org/changelogs/stackless-theme/';
	const SUPPORT       = 'https://gauravtiwari.org/support/';
	const COMMUNITY     = 'https://gauravtiwari.org/portal/space/stackless-for-woocommerce/home';
	const OPTION        = 'stackless_theme_license';
	const UPDATE_CACHE  = 'stackless_theme_license_update';
	const RELEASE_CACHE = 'stackless_theme_release';
	const NOTICE        = 'stackless_theme_license_notice';
	const CRON          = 'stackless_theme_license_check';
	const PAGE          = 'stackless-license';

	/**
	 * Action fired on the license screen after the theme's key card. Stackless Theme Pro renders its
	 * own key card here, so one screen holds both keys. Cards use the screen's stl-card markup.
	 */
	const CARDS_HOOK    = 'stackless_theme_license_cards';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_stackless_theme_license', array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'reminder' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'pre_set_site_transient_update_themes', array( __CLASS__, 'updates' ) );
		add_filter( 'upgrader_pre_download', array( __CLASS__, 'refuse_download' ), 10, 4 );
		add_filter( 'auto_update_theme', array( __CLASS__, 'auto_update' ), 20, 2 );
		add_filter( 'wp_prepare_themes_for_js', array( __CLASS__, 'themes_screen' ) );
		add_action( 'in_theme_update_message-' . self::SLUG, array( __CLASS__, 'network_row' ) );
		add_action( 'admin_footer-update-core.php', array( __CLASS__, 'updates_row' ) );
		add_filter( 'stackless_theme_admin_tabs', array( __CLASS__, 'tab' ) );
		add_action( self::CRON, array( __CLASS__, 'check' ) );
		add_action( 'switch_theme', array( __CLASS__, 'unschedule' ) );
		add_action( 'admin_init', array( __CLASS__, 'schedule' ) );
	}

	private static function version() {
		return (string) wp_get_theme( self::SLUG )->get( 'Version' );
	}

	private static function page_url() {
		return admin_url( 'themes.php?page=' . self::PAGE );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON );
	}

	public static function state() {
		$data = get_option( self::OPTION, array() );
		return wp_parse_args(
			is_array( $data ) ? $data : array(),
			array( 'key' => '', 'status' => 'unregistered', 'activation_hash' => '', 'expires' => '', 'checked_at' => 0 )
		);
	}

	/** A saved key the server last reported as valid, and not past its expiry date. */
	public static function licensed() {
		$state   = self::state();
		$expires = $state['expires'] && 'lifetime' !== $state['expires'] ? strtotime( $state['expires'] ) : false;
		return 'valid' === $state['status'] && '' !== $state['key'] && ! ( $expires && $expires < time() );
	}

	private static function save( $data ) {
		update_option( self::OPTION, $data, false );
	}

	/**
	 * A request to the FluentCart license API. $identify adds the site address; the public release
	 * lookup for unlicensed sites leaves it out and sends only the product and installed version.
	 */
	private static function request( $action, $params, $identify = true ) {
		if ( ! in_array( $action, array( 'activate_license', 'check_license', 'deactivate_license', 'get_license_version' ), true ) ) {
			return new WP_Error( 'stackless_license_action', __( 'Unsupported license request.', 'stackless-theme' ) );
		}
		$body = array( 'item_id' => self::PRODUCT_ID, 'current_version' => self::version() );
		if ( $identify ) {
			$body['site_url'] = home_url( '/' );
		}
		$response = wp_remote_post(
			add_query_arg( 'fluent-cart', $action, self::SERVER ),
			array(
				'timeout'             => 15,
				'redirection'         => 0,
				'sslverify'           => true,
				'limit_response_size' => 131072,
				'body'                => array_merge( $body, $params ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'stackless_license_connection', __( 'Could not reach the license server. Your saved license has been kept.', 'stackless-theme' ) );
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 422 === $code && is_array( $data ) && ! empty( $data['error_type'] ) ) {
			$messages = array(
				'site_not_found'     => __( 'This website is not activated on that license. It may have moved to a new address.', 'stackless-theme' ),
				'license_not_found'  => __( 'This license key was not found. Copy it again from your GauravTiwari.org account.', 'stackless-theme' ),
				'key_mismatch'       => __( 'This key belongs to another product. Enter your Stackless theme license key.', 'stackless-theme' ),
				'license_not_active' => __( 'This license is inactive. Contact support from your GauravTiwari.org account.', 'stackless-theme' ),
				'license_expired'    => __( 'This license has expired. Get a new free key from the Stackless theme page.', 'stackless-theme' ),
			);
			return new WP_Error( 'stackless_license_invalid', $messages[ $data['error_type'] ] ?? __( 'This key could not be verified for the Stackless theme.', 'stackless-theme' ), array( 'error_type' => (string) $data['error_type'] ) );
		}
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			return new WP_Error( 'stackless_license_response', __( 'The license server could not verify this request. Please try again.', 'stackless-theme' ) );
		}
		return $data;
	}

	private static function status( $data ) {
		$status = $data['status'] ?? $data['license'] ?? 'invalid';
		if ( isset( $data['success'] ) && ! $data['success'] && 'valid' === $status ) {
			return 'invalid';
		}
		return in_array( $status, array( 'valid', 'expired', 'disabled', 'invalid', 'inactive', 'unregistered' ), true ) ? $status : 'invalid';
	}

	public static function activate( $key ) {
		$key = trim( sanitize_text_field( $key ) );
		if ( '' === $key || strlen( $key ) > 512 ) {
			return new WP_Error( 'stackless_license_key', __( 'Enter a valid license key.', 'stackless-theme' ) );
		}
		if ( ! empty( self::state()['key'] ) ) {
			return new WP_Error( 'stackless_license_existing', __( 'Deactivate the saved license before activating a different key.', 'stackless-theme' ) );
		}
		$data = self::request( 'activate_license', array( 'license_key' => $key ) );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $data['success'] ) || 'valid' !== self::status( $data ) || empty( $data['activation_hash'] ) ) {
			return new WP_Error( 'stackless_license_invalid', __( 'This key could not be activated for the Stackless theme.', 'stackless-theme' ) );
		}
		self::save(
			array(
				'key'             => $key,
				'status'          => 'valid',
				'activation_hash' => sanitize_text_field( $data['activation_hash'] ),
				'expires'         => sanitize_text_field( $data['expiration_date'] ?? '' ),
				'checked_at'      => time(),
			)
		);
		self::clear_update();
		return true;
	}

	public static function check() {
		$state = self::state();
		if ( empty( $state['key'] ) ) {
			return new WP_Error( 'stackless_license_missing', __( 'No license key is saved.', 'stackless-theme' ) );
		}
		$params = $state['activation_hash'] ? array( 'activation_hash' => $state['activation_hash'] ) : array( 'license_key' => $state['key'] );
		$data   = self::request( 'check_license', $params );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$state['status']     = self::status( $data );
		$state['checked_at'] = time();
		if ( isset( $data['expiration_date'] ) ) {
			$state['expires'] = sanitize_text_field( $data['expiration_date'] );
		}
		self::save( $state );
		self::clear_update();
		return 'valid' === $state['status'] ? true : new WP_Error( 'stackless_license_status', __( 'The saved license is not currently valid. The theme keeps working; updates are paused.', 'stackless-theme' ) );
	}

	public static function deactivate() {
		$state = self::state();
		if ( empty( $state['key'] ) ) {
			return new WP_Error( 'stackless_license_missing', __( 'No license key is saved.', 'stackless-theme' ) );
		}
		$data = self::request( 'deactivate_license', array( 'license_key' => $state['key'], 'activation_hash' => $state['activation_hash'] ) );
		if ( is_wp_error( $data ) ) {
			$error_data = $data->get_error_data();
			$type       = is_array( $error_data ) ? (string) ( $error_data['error_type'] ?? '' ) : '';
			if ( ! in_array( $type, array( 'license_not_found', 'site_not_found' ), true ) ) {
				return $data;
			}
			delete_option( self::OPTION );
			self::clear_update();
			return true;
		}
		if ( empty( $data['success'] ) ) {
			return new WP_Error( 'stackless_license_deactivate', __( 'The server could not deactivate this website. Your saved key has been kept so you can retry.', 'stackless-theme' ) );
		}
		delete_option( self::OPTION );
		self::clear_update();
		return true;
	}

	/**
	 * Drops the cached release and rebuilds this theme's update entry. Saving the update_themes
	 * transient runs updates() again, so the entry matches the license state right away.
	 */
	private static function clear_update() {
		delete_transient( self::UPDATE_CACHE );
		delete_transient( self::RELEASE_CACHE );
		$cache = get_site_transient( 'update_themes' );
		if ( is_object( $cache ) && ! empty( $cache->checked[ self::SLUG ] ) ) {
			unset( $cache->response[ self::SLUG ], $cache->no_update[ self::SLUG ] );
			set_site_transient( 'update_themes', $cache );
		} elseif ( function_exists( 'wp_update_themes' ) ) {
			wp_update_themes();
		}
	}

	/**
	 * The latest release from the license server. With an active license it carries a signed
	 * package; without one it carries only the public facts: version and changelog. A failed
	 * lookup is cached briefly so an unreachable server does not stall every update check.
	 */
	private static function release( $licensed ) {
		$cache = $licensed ? self::UPDATE_CACHE : self::RELEASE_CACHE;
		$data  = get_transient( $cache );
		if ( false !== $data ) {
			return is_array( $data ) && ! empty( $data['failed'] ) ? new WP_Error( 'stackless_license_connection', '' ) : $data;
		}
		if ( $licensed ) {
			$state  = self::state();
			$params = $state['activation_hash'] ? array( 'activation_hash' => $state['activation_hash'] ) : array( 'license_key' => $state['key'] );
			$data   = self::request( 'get_license_version', $params );
		} else {
			$data = self::request( 'get_license_version', array(), false );
		}
		if ( is_wp_error( $data ) ) {
			set_transient( $cache, array( 'failed' => true ), HOUR_IN_SECONDS );
		} else {
			set_transient( $cache, $data, 4 * HOUR_IN_SECONDS );
		}
		return $data;
	}

	private static function valid_version( $version ) {
		return is_string( $version ) && preg_match( '/^\d+(?:\.\d+){1,3}(?:-(?:alpha|beta|rc)\.\d+)?$/D', $version );
	}

	/** Why an update cannot be installed here, as plain text for update rows and upgrader errors. */
	private static function locked_message() {
		return self::licensed()
			? __( 'Your Stackless license could not be confirmed for this update. Check it under Appearance > Stackless License.', 'stackless-theme' )
			: __( 'Activate your Stackless license to update. Add your free key under Appearance > Stackless License.', 'stackless-theme' );
	}

	public static function updates( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked[ self::SLUG ] ) ) {
			return $transient;
		}
		$licensed = self::licensed();
		$data     = self::release( $licensed );
		if ( is_wp_error( $data ) || ! is_array( $data ) ) {
			return $transient;
		}
		$version = $data['new_version'] ?? '';
		if ( ! self::valid_version( $version ) || ! version_compare( $version, self::version(), '>' ) ) {
			unset( $transient->response[ self::SLUG ] );
			return $transient;
		}
		$package = '';
		if ( $licensed && 'valid' === ( $data['license_status'] ?? '' ) && ! empty( $data['package'] ) ) {
			$url = esc_url_raw( $data['package'] );
			if ( 'https' === wp_parse_url( $url, PHP_URL_SCHEME ) ) {
				$package = $url;
			}
		}
		$entry = array(
			'theme'        => self::SLUG,
			'new_version'  => $version,
			'url'          => self::PRODUCT,
			'package'      => $package,
			'requires'     => sanitize_text_field( $data['requires'] ?? '6.6' ),
			'requires_php' => sanitize_text_field( $data['requires_php'] ?? '7.4' ),
		);
		if ( '' === $package ) {
			$entry['upgrade_notice'] = self::locked_message();
		}
		$transient->response[ self::SLUG ] = $entry;
		return $transient;
	}

	/** This theme's pending update entry, if WordPress has one. */
	private static function pending() {
		$cache = get_site_transient( 'update_themes' );
		$entry = is_object( $cache ) && isset( $cache->response[ self::SLUG ] ) ? (array) $cache->response[ self::SLUG ] : array();
		return ! empty( $entry['new_version'] ) && version_compare( $entry['new_version'], self::version(), '>' ) ? $entry : array();
	}

	private static function locked() {
		$entry = self::pending();
		return $entry && empty( $entry['package'] );
	}

	/** Stops the download of a package-less update with the license message instead of "Update package not available". */
	public static function refuse_download( $reply, $package, $upgrader = null, $hook_extra = array() ) {
		if ( false !== $reply || ! empty( $package ) || ! is_array( $hook_extra ) || self::SLUG !== ( $hook_extra['theme'] ?? '' ) ) {
			return $reply;
		}
		return new WP_Error( 'stackless_license_required', self::locked_message() );
	}

	public static function auto_update( $update, $item ) {
		$item = (object) $item;
		return isset( $item->theme ) && self::SLUG === $item->theme && empty( $item->package ) ? false : $update;
	}

	private static function locked_html() {
		return sprintf(
			'<strong>%s</strong> <a href="%s">%s</a>',
			esc_html__( 'Activate your Stackless license to update.', 'stackless-theme' ),
			esc_url( self::page_url() ),
			esc_html__( 'Add your license key', 'stackless-theme' )
		);
	}

	/** Appearance > Themes: the update details say why there is no Update now button. */
	public static function themes_screen( $themes ) {
		if ( isset( $themes[ self::SLUG ] ) && ! empty( $themes[ self::SLUG ]['hasUpdate'] ) && empty( $themes[ self::SLUG ]['hasPackage'] ) && self::locked() ) {
			$themes[ self::SLUG ]['update'] .= '<p>' . self::locked_html() . '</p>';
		}
		return $themes;
	}

	/** Network Admin > Themes update row. */
	public static function network_row() {
		if ( self::locked() ) {
			echo ' ' . self::locked_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in locked_html().
		}
	}

	/** Dashboard > Updates prints no notice for theme rows, so add the license line to this theme's row. */
	public static function updates_row() {
		if ( ! current_user_can( 'update_themes' ) || ! self::locked() ) {
			return;
		}
		?>
		<script>
		( function () {
			var box = document.querySelector( '#update-themes-table input[name="checked[]"][value="<?php echo esc_js( self::SLUG ); ?>"]' );
			var row = box && box.closest( 'tr' );
			var text = row && row.querySelector( '.plugin-title p' );
			if ( text ) {
				text.insertAdjacentHTML( 'beforeend', <?php echo wp_json_encode( '<br>' . self::locked_html() ); ?> );
			}
		}() );
		</script>
		<?php
	}

	public static function tab( $tabs ) {
		$tabs['license'] = array( __( 'License', 'stackless-theme' ), self::page_url(), 'edit_theme_options' );
		return $tabs;
	}

	public static function menu() {
		add_theme_page( __( 'Stackless License', 'stackless-theme' ), __( 'Stackless License', 'stackless-theme' ), 'edit_theme_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function reminder() {
		if ( ! current_user_can( 'edit_theme_options' ) || self::licensed() ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'themes', 'update-core', 'dashboard' ), true ) ) {
			return;
		}
		$entry   = self::pending();
		$message = $entry
			/* translators: %s: new theme version */
			? sprintf( __( 'Stackless %s is available. Activate your free license key to install it.', 'stackless-theme' ), $entry['new_version'] )
			: __( 'Activate your free Stackless theme license key to receive theme updates.', 'stackless-theme' );
		printf(
			'<style>div.notice.stackless-theme-notice{border:1px solid #b7d4ef;border-radius:2px;background:#f0f6fc;box-shadow:none}</style><div class="notice notice-info stackless-theme-notice"><p>%s <a href="%s">%s</a></p></div>',
			esc_html( $message ),
			esc_url( self::page_url() ),
			esc_html__( 'Add License Key', 'stackless-theme' )
		);
	}

	public static function handle() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You cannot manage this theme license.', 'stackless-theme' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'stackless_theme_license' );
		$action = sanitize_key( wp_unslash( $_POST['license_action'] ?? '' ) );
		if ( 'activate' === $action ) {
			$result = self::activate( wp_unslash( $_POST['license_key'] ?? '' ) );
		} elseif ( 'check' === $action ) {
			$result = self::check();
		} elseif ( 'deactivate' === $action ) {
			$result = self::deactivate();
		} elseif ( 'refresh' === $action && current_user_can( 'update_themes' ) ) {
			self::clear_update();
			$result = true;
		} else {
			$result = new WP_Error( 'stackless_license_action', __( 'Choose a license action.', 'stackless-theme' ) );
		}
		$labels = array(
			'activate'   => __( 'License activated. Theme updates are on.', 'stackless-theme' ),
			'deactivate' => __( 'License deactivated on this website.', 'stackless-theme' ),
			'check'      => __( 'License verified.', 'stackless-theme' ),
			'refresh'    => __( 'Checked for theme updates.', 'stackless-theme' ),
		);
		$message = is_wp_error( $result ) ? $result->get_error_message() : $labels[ $action ];
		set_transient( self::NOTICE . '_' . get_current_user_id(), array( 'error' => is_wp_error( $result ), 'message' => $message ), MINUTE_IN_SECONDS );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/* ------------------------------------------------------------------ Screen */

	/** Tabler icons (MIT), inline so the license screen needs no theme files. */
	private static function icon( $name, $size = 20 ) {
		$paths = array(
			'key'       => '<path d="M16.555 3.843l3.602 3.602a2.877 2.877 0 0 1 0 4.069l-2.643 2.643a2.877 2.877 0 0 1 -4.069 0l-.301 -.301l-6.558 6.558a2 2 0 0 1 -1.239 .578l-.175 .008h-1.172a1 1 0 0 1 -.993 -.883l-.007 -.117v-1.172a2 2 0 0 1 .467 -1.284l.119 -.13l.414 -.414h2v-2h2v-2l2.144 -2.144l-.301 -.301a2.877 2.877 0 0 1 0 -4.069l2.643 -2.643a2.877 2.877 0 0 1 4.069 0"/><path d="M15 9h.01"/>',
			'refresh'   => '<path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4"/>',
			'history'   => '<path d="M12 8l0 4l2 2"/><path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"/>',
			'user'      => '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M9 10a3 3 0 1 0 6 0a3 3 0 1 0 -6 0"/><path d="M6.168 18.849a4 4 0 0 1 3.832 -2.849h4a4 4 0 0 1 3.834 2.855"/>',
			'lifebuoy'  => '<path d="M8 12a4 4 0 1 0 8 0a4 4 0 1 0 -8 0"/><path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M15 15l3.35 3.35"/><path d="M9 15l-3.35 3.35"/><path d="M5.65 5.65l3.35 3.35"/><path d="M18.35 5.65l-3.35 3.35"/>',
			'messages'  => '<path d="M21 14l-3 -3h-7a1 1 0 0 1 -1 -1v-6a1 1 0 0 1 1 -1h9a1 1 0 0 1 1 1v10"/><path d="M14 15v2a1 1 0 0 1 -1 1h-7l-3 3v-10a1 1 0 0 1 1 -1h2"/>',
			'bag'       => '<path d="M6.331 8h11.339a2 2 0 0 1 1.977 2.304l-1.255 8.152a3 3 0 0 1 -2.966 2.544h-6.852a3 3 0 0 1 -2.965 -2.544l-1.255 -8.152a2 2 0 0 1 1.977 -2.304z"/><path d="M9 11v-5a3 3 0 0 1 6 0v5"/>',
			'puzzle'    => '<path d="M4 7h3a1 1 0 0 0 1 -1v-1a2 2 0 0 1 4 0v1a1 1 0 0 0 1 1h3a1 1 0 0 1 1 1v3a1 1 0 0 0 1 1h1a2 2 0 0 1 0 4h-1a1 1 0 0 0 -1 1v3a1 1 0 0 1 -1 1h-3a1 1 0 0 1 -1 -1v-1a2 2 0 0 0 -4 0v1a1 1 0 0 1 -1 1h-3a1 1 0 0 1 -1 -1v-3a1 1 0 0 1 1 -1h1a2 2 0 0 0 0 -4h-1a1 1 0 0 1 -1 -1v-3a1 1 0 0 1 1 -1"/>',
			'external'  => '<path d="M12 6h-6a2 2 0 0 0 -2 2v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-6"/><path d="M11 13l9 -9"/><path d="M15 4h5v5"/>',
			'info'      => '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0"/><path d="M12 9h.01"/><path d="M11 12h1v4h1"/>',
			'tools'     => '<path d="M3 21h4l13 -13a1.5 1.5 0 0 0 -4 -4l-13 13v4"/><path d="M14.5 5.5l4 4"/><path d="M12 8l-5 -5l-4 4l5 5"/><path d="M7 8l-1.5 1.5"/><path d="M16 12l5 5l-4 4l-5 -5"/><path d="M16 17l-1.5 1.5"/>',
			'customize' => '<path d="M3 21v-4a4 4 0 1 1 4 4h-4"/><path d="M21 3a16 16 0 0 0 -12.8 10.2"/><path d="M21 3a16 16 0 0 1 -10.2 12.8"/><path d="M10.6 9a9 9 0 0 1 4.4 4.4"/>',
			'gauge'     => '<path d="M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0"/><path d="M11 12a1 1 0 1 0 2 0a1 1 0 1 0 -2 0"/><path d="M13.41 10.59l2.59 -2.59"/><path d="M7 12a5 5 0 0 1 5 -5"/>',
		);
		$attrs = sprintf( 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="%1$d" height="%1$d" aria-hidden="true" focusable="false" class="stl-icon"', (int) $size );
		if ( 'stackless' === $name ) {
			return '<svg ' . $attrs . ' fill="currentColor"><path d="M12 3.5l8.5 4.25L12 12 3.5 7.75z"/><path d="M3.5 12.4l8.5 4.25 8.5-4.25v2.7L12 19.35 3.5 15.1z" opacity=".72"/></svg>';
		}
		return isset( $paths[ $name ] ) ? '<svg ' . $attrs . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>' : '';
	}

	public static function assets( $hook ) {
		if ( 'appearance_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_register_style( 'stackless-theme-license', false, array(), self::version() );
		wp_enqueue_style( 'stackless-theme-license' );
		wp_add_inline_style( 'stackless-theme-license', self::css() );
	}

	/** Styles of the Stackless for WooCommerce admin: soft canvas, white cards, Stackless Blue, 2px controls 40px tall. */
	private static function css() {
		return <<<'CSS'
body.appearance_page_stackless-license { background: #f6f8fb; }
.stl-license { --stl-accent: #066fd1; --stl-accent-dark: #0559a8; --stl-accent-soft: #e7f1fb; --stl-ring: rgba(6, 111, 209, .25); --stl-text: #182433; --stl-muted: #5b6b80; --stl-border: #dadfe5; --stl-line: #e6e9ee; --stl-surface: #fff; --stl-canvas: #f6f8fb; --stl-radius: 4px; --stl-radius-sm: 2px; --stl-h: 40px; max-width: 1180px; color: var(--stl-text); font-size: 13px; line-height: 1.5; }
.stl-license *, .stl-license *::before, .stl-license *::after { box-sizing: border-box; }
.stl-license .stl-icon { display: block; flex: none; }
.stl-header { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin: 12px 0 20px; }
.stl-header__logo { display: grid; place-items: center; width: 44px; height: 44px; border-radius: var(--stl-radius); background: var(--stl-accent); color: #fff; flex: none; }
.stl-header__text { flex: 1 1 280px; min-width: 0; }
.stl-license .stl-header__title { margin: 0; padding: 0; font-size: 22px; font-weight: 600; line-height: 1.25; color: var(--stl-text); }
.stl-header__sub { margin: 2px 0 0; color: var(--stl-muted); max-width: 680px; font-size: 13px; }
.stl-header__nav { display: flex; gap: 4px; margin-left: auto; padding: 4px; background: var(--stl-surface); border: 1px solid var(--stl-border); border-radius: var(--stl-radius); max-width: 100%; overflow-x: auto; scrollbar-width: none; }
.stl-license .stl-header__link { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: var(--stl-radius-sm); color: var(--stl-text); text-decoration: none; font-weight: 500; white-space: nowrap; }
.stl-license .stl-header__link:hover, .stl-license .stl-header__link:visited { color: var(--stl-text); }
.stl-license .stl-header__link:hover { background: #f1f4f8; }
.stl-license .stl-header__link:focus { outline: none; box-shadow: 0 0 0 2px var(--stl-accent); }
.stl-license .stl-header__link.is-current { background: var(--stl-accent-soft); color: var(--stl-accent); font-weight: 600; }
.stl-header__link .stl-icon { color: var(--stl-muted); }
.stl-header__link.is-current .stl-icon { color: var(--stl-accent); }
.stl-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 20px; align-items: start; }
.stl-stack { display: grid; gap: 20px; min-width: 0; }
.stl-card { background: var(--stl-surface); border: 1px solid var(--stl-border); border-radius: var(--stl-radius); min-width: 0; }
.stl-card__head { display: flex; align-items: flex-start; gap: 14px; padding: 20px 24px 16px; border-bottom: 1px solid var(--stl-line); }
.stl-card__icon { display: grid; place-items: center; width: 38px; height: 38px; border-radius: var(--stl-radius-sm); background: var(--stl-accent-soft); color: var(--stl-accent); flex: none; }
.stl-card__titles { flex: 1; min-width: 0; }
.stl-license .stl-card__title { margin: 0 0 2px; padding: 0; font-size: 15px; font-weight: 600; line-height: 1.4; color: var(--stl-text); }
.stl-card__desc { margin: 0; color: var(--stl-muted); }
.stl-card__body { padding: 20px 24px 24px; }
.stl-card__body > :first-child { margin-top: 0; }
.stl-card__body > :last-child { margin-bottom: 0; }
.stl-card__foot { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 12px; padding: 14px 24px; border-top: 1px solid var(--stl-line); background: #fbfcfd; border-radius: 0 0 var(--stl-radius) var(--stl-radius); }
.stl-card__foot form { margin: 0; }
.stl-card__foot .stl-help { margin: 0 auto 0 0; }
.stl-badge { display: inline-flex; align-items: center; gap: 6px; flex: none; margin-left: auto; padding: 3px 8px; border: 1px solid; border-radius: var(--stl-radius-sm); font-size: 12px; font-weight: 600; line-height: 18px; white-space: nowrap; }
.stl-badge::before { content: ""; width: 6px; height: 6px; border-radius: 1px; background: currentColor; }
.stl-badge.is-success { color: #1a7f37; background: #eaf7ed; border-color: #bfe5c7; }
.stl-badge.is-danger { color: #b42323; background: #fcecec; border-color: #f1c0c0; }
.stl-badge.is-warning { color: #8a5300; background: #fff5e1; border-color: #f5d79e; }
.stl-badge.is-info { color: var(--stl-accent-dark); background: var(--stl-accent-soft); border-color: #b7d4ef; }
.stl-badge.is-neutral { color: #4b5768; background: #eef1f5; border-color: var(--stl-border); }
.stl-facts { display: grid; grid-template-columns: 170px minmax(0, 1fr); margin: 0; }
.stl-facts dt, .stl-facts dd { margin: 0; padding: 11px 0; border-bottom: 1px solid var(--stl-line); }
.stl-facts dt { color: var(--stl-muted); font-weight: 500; padding-right: 16px; }
.stl-facts dd { overflow-wrap: anywhere; }
.stl-facts dt:last-of-type, .stl-facts dd:last-of-type { border-bottom: 0; }
.stl-facts dt:first-of-type, .stl-facts dd:first-of-type { padding-top: 0; }
.stl-license .stl-label { display: block; margin: 0 0 6px; font-weight: 600; }
.stl-field { display: flex; flex-wrap: wrap; gap: 8px; }
.stl-license .stl-field input { flex: 1 1 240px; min-width: 0; min-height: var(--stl-h); margin: 0; padding: 0 12px; border: 1px solid var(--stl-border); border-radius: var(--stl-radius-sm); background: #fff; color: var(--stl-text); font-size: 14px; box-shadow: none; }
.stl-license .stl-field input:focus { border-color: var(--stl-accent); box-shadow: 0 0 0 3px var(--stl-ring); outline: none; }
.stl-help { margin: 8px 0 0; color: var(--stl-muted); }
.stl-license a { color: var(--stl-accent); }
.stl-license a:focus { outline: none; box-shadow: 0 0 0 2px var(--stl-ring); border-radius: var(--stl-radius-sm); }
.stl-license .button { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: var(--stl-h); margin: 0; padding: 0 16px; border: 1px solid var(--stl-border); border-radius: var(--stl-radius-sm); background: #fff; color: var(--stl-text); font-size: 13px; font-weight: 500; line-height: 1; box-shadow: none; text-decoration: none; }
.stl-license .button:hover { background: #f6f8fb; border-color: #c5ccd6; color: var(--stl-text); }
.stl-license .button:focus { border-color: var(--stl-accent); box-shadow: 0 0 0 3px var(--stl-ring); outline: none; }
.stl-license .button.button-primary { background: var(--stl-accent); border-color: var(--stl-accent); color: #fff; font-weight: 600; }
.stl-license .button.button-primary:hover { background: var(--stl-accent-dark); border-color: var(--stl-accent-dark); color: #fff; }
.stl-license .button.is-danger { color: #b42323; }
.stl-license .button.is-danger:hover { background: #fcecec; border-color: #f1c0c0; color: #b42323; }
.stl-key { display: inline-block; padding: 3px 8px; border: 1px solid var(--stl-border); border-radius: var(--stl-radius-sm); background: var(--stl-canvas); font-size: 13px; letter-spacing: .04em; }
.stl-callout { display: flex; gap: 12px; margin-top: 18px; padding: 14px 16px; border: 1px solid #b7d4ef; border-radius: var(--stl-radius-sm); background: #f0f6fc; }
.stl-callout .stl-icon { color: var(--stl-accent); margin-top: 1px; }
.stl-callout p { margin: 0; }
.stl-callout__notes { margin-top: 10px; color: var(--stl-muted); }
.stl-callout__notes ul { margin: 6px 0 0; padding-left: 18px; list-style: disc; }
.stl-callout__notes li { margin: 0 0 4px; }
.stl-notice { margin: 0 0 16px; padding: 10px 14px; border: 1px solid #b7d4ef; border-radius: var(--stl-radius-sm); background: #f0f6fc; }
.stl-notice p { margin: 0; }
.stl-notice.is-success { border-color: #bfe5c7; background: #eaf7ed; }
.stl-notice.is-error { border-color: #f1c0c0; background: #fcecec; }
body.appearance_page_stackless-license .notice { border: 1px solid #dadfe5; border-radius: 2px; background: #fff; box-shadow: none; }
.stl-links { margin: 0; padding: 8px; list-style: none; }
.stl-links li { margin: 0; }
.stl-link { display: flex; align-items: flex-start; gap: 12px; padding: 10px 12px; border-radius: var(--stl-radius-sm); color: var(--stl-text); text-decoration: none; }
.stl-license .stl-link, .stl-license .stl-link:visited, .stl-license .stl-link:hover { color: var(--stl-text); }
.stl-link:hover { background: var(--stl-canvas); }
.stl-link__icon { display: grid; place-items: center; width: 32px; height: 32px; border-radius: var(--stl-radius-sm); background: #eef1f5; color: var(--stl-muted); flex: none; }
.stl-link:hover .stl-link__icon { background: var(--stl-accent-soft); color: var(--stl-accent); }
.stl-link__text { flex: 1; min-width: 0; }
.stl-link__title { display: block; font-weight: 600; }
.stl-link__desc { display: block; color: var(--stl-muted); }
.stl-link__go { color: var(--stl-muted); margin-top: 2px; }
@media (max-width: 1100px) { .stl-layout { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 782px) { .stl-header__nav { margin-left: 0; flex: 1 1 100%; } }
@media (max-width: 600px) {
	.stl-card__head, .stl-card__body { padding-left: 16px; padding-right: 16px; }
	.stl-card__head { flex-wrap: wrap; }
	.stl-card__foot { padding: 12px 16px; }
	.stl-facts { grid-template-columns: minmax(0, 1fr); }
	.stl-facts dt { padding-bottom: 0; border-bottom: 0; }
	.stl-facts dd { padding-top: 2px; }
	.stl-facts dd:first-of-type { padding-top: 2px; }
	.stl-license .stl-field .button { flex: 1 1 100%; }
}
CSS;
	}

	/** The badge for the saved license: [label, tone]. */
	private static function badge( $state ) {
		if ( self::licensed() ) {
			return array( __( 'Active', 'stackless-theme' ), 'success' );
		}
		if ( '' === $state['key'] ) {
			return array( __( 'Unregistered', 'stackless-theme' ), 'neutral' );
		}
		$expires = $state['expires'] && 'lifetime' !== $state['expires'] ? strtotime( $state['expires'] ) : false;
		if ( 'expired' === $state['status'] || ( $expires && $expires < time() ) ) {
			return array( __( 'Expired', 'stackless-theme' ), 'danger' );
		}
		if ( 'disabled' === $state['status'] ) {
			return array( __( 'Disabled', 'stackless-theme' ), 'danger' );
		}
		return array( __( 'Not active', 'stackless-theme' ), 'warning' );
	}

	/** The newest release this site knows of: [version, notes HTML or ''], or an empty array. */
	private static function latest() {
		$keys = self::licensed() ? array( self::UPDATE_CACHE, self::RELEASE_CACHE ) : array( self::RELEASE_CACHE, self::UPDATE_CACHE );
		foreach ( $keys as $key ) {
			$data = get_transient( $key );
			if ( is_array( $data ) && self::valid_version( $data['new_version'] ?? '' ) ) {
				$notes = '';
				$log   = (string) ( $data['sections']['changelog'] ?? '' );
				if ( preg_match( '#<h4>\s*' . preg_quote( $data['new_version'], '#' ) . '\s*</h4>\s*(<ul>.*?</ul>)#s', $log, $match ) ) {
					$notes = wp_kses( $match[1], array( 'ul' => array(), 'li' => array(), 'strong' => array(), 'em' => array(), 'code' => array() ) );
				}
				return array( $data['new_version'], $notes );
			}
		}
		$entry = self::pending();
		return $entry ? array( $entry['new_version'], '' ) : array();
	}

	/** Links between the Stackless screens, in the header of the Stackless for WooCommerce screens. */
	private static function nav() {
		$tabs = function_exists( 'stackless_theme_admin_tabs' ) ? stackless_theme_admin_tabs() : self::tab( array() );
		if ( ! isset( $tabs['license'] ) ) {
			$tabs = self::tab( $tabs );
		}
		$icons = array( 'tools' => 'tools', 'customize' => 'customize', 'performance' => 'gauge', 'license' => 'key' );
		echo '<nav class="stl-header__nav" aria-label="' . esc_attr__( 'Stackless screens', 'stackless-theme' ) . '">';
		foreach ( $tabs as $slug => $tab ) {
			$current = 'license' === $slug;
			printf(
				'<a href="%1$s" class="stl-header__link%2$s"%3$s>%4$s<span>%5$s</span></a>',
				esc_url( (string) $tab[1] ),
				$current ? ' is-current' : '',
				$current ? ' aria-current="page"' : '',
				isset( $icons[ $slug ] ) ? self::icon( $icons[ $slug ], 18 ) : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG.
				esc_html( (string) $tab[0] )
			);
		}
		echo '</nav>';
	}

	/** Resource links. Each URL is a live GauravTiwari.org page; the Stackless plugin shows only when none is installed. */
	private static function links() {
		$links = array(
			array( 'history', __( 'Changelog', 'stackless-theme' ), __( 'What changed in each theme version', 'stackless-theme' ), self::CHANGELOG ),
			array( 'user', __( 'My licenses', 'stackless-theme' ), __( 'Your keys and the sites using them', 'stackless-theme' ), self::ACCOUNT ),
			array( 'lifebuoy', __( 'Support', 'stackless-theme' ), __( 'Ask a question or report a problem', 'stackless-theme' ), self::SUPPORT ),
			array( 'messages', __( 'Stackless community', 'stackless-theme' ), __( 'Talk with other Stackless store owners', 'stackless-theme' ), self::COMMUNITY ),
			array( 'bag', __( 'Theme page', 'stackless-theme' ), __( 'Features, downloads and the free key', 'stackless-theme' ), self::PRODUCT ),
		);
		$plugin = self::plugin_suggestion();
		if ( $plugin ) {
			$links[] = $plugin;
		}
		echo '<ul class="stl-links">';
		foreach ( $links as $link ) {
			printf(
				'<li><a class="stl-link" href="%1$s" target="_blank" rel="noopener noreferrer"><span class="stl-link__icon">%2$s</span><span class="stl-link__text"><span class="stl-link__title">%3$s</span><span class="stl-link__desc">%4$s</span></span><span class="stl-link__go">%5$s</span><span class="screen-reader-text"> %6$s</span></a></li>',
				esc_url( $link[3] ),
				self::icon( $link[0], 18 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG.
				esc_html( $link[1] ),
				esc_html( $link[2] ),
				self::icon( 'external', 16 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG.
				esc_html__( '(opens in a new tab)', 'stackless-theme' )
			);
		}
		echo '</ul>';
	}

	/** The Stackless plugin for this store, when no Stackless plugin is installed. */
	private static function plugin_suggestion() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( get_plugins() as $data ) {
			if ( preg_match( '/^Stackless (Lite )?for /', (string) ( $data['Name'] ?? '' ) ) ) {
				return array();
			}
		}
		if ( class_exists( 'Easy_Digital_Downloads', false ) && ! class_exists( 'WooCommerce', false ) ) {
			return array( 'puzzle', __( 'Stackless for EDD', 'stackless-theme' ), __( 'The store toolkit this theme is built for', 'stackless-theme' ), 'https://gauravtiwari.org/product/stackless-for-edd/' );
		}
		if ( defined( 'FLUENTCART_VERSION' ) && ! class_exists( 'WooCommerce', false ) ) {
			return array( 'puzzle', __( 'Stackless for FluentCart', 'stackless-theme' ), __( 'The store toolkit this theme is built for', 'stackless-theme' ), 'https://gauravtiwari.org/product/stackless-for-fluentcart/' );
		}
		return array( 'puzzle', __( 'Stackless for WooCommerce', 'stackless-theme' ), __( 'The store toolkit this theme is built for', 'stackless-theme' ), 'https://gauravtiwari.org/product/stackless-for-woocommerce/' );
	}

	private static function mask( $key ) {
		$key = (string) $key;
		return str_repeat( '•', 8 ) . substr( $key, -4 );
	}

	public static function page() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$state     = self::state();
		$licensed  = self::licensed();
		$installed = self::version();
		$latest    = self::latest();
		$available = $latest && version_compare( $latest[0], $installed, '>' );
		$badge     = self::badge( $state );
		$notice    = get_transient( self::NOTICE . '_' . get_current_user_id() );
		delete_transient( self::NOTICE . '_' . get_current_user_id() );
		$post_url = admin_url( 'admin-post.php' );
		$more     = has_action( self::CARDS_HOOK );
		?>
		<div class="wrap stl-license">
			<div class="stl-header">
				<span class="stl-header__logo"><?php echo self::icon( 'stackless', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG. ?></span>
				<div class="stl-header__text">
					<h1 class="stl-header__title"><?php esc_html_e( 'Stackless License', 'stackless-theme' ); ?></h1>
					<p class="stl-header__sub"><?php echo $more ? esc_html__( 'License keys turn on updates for the Stackless theme and Stackless Theme Pro. The free theme key is lifetime and works on any number of websites. Everything works without a key.', 'stackless-theme' ) : esc_html__( 'Your free license key turns on theme updates. It is lifetime and works on any number of websites. The theme works fully without it.', 'stackless-theme' ); ?></p>
				</div>
				<?php self::nav(); ?>
			</div>
			<hr class="wp-header-end">
			<?php if ( $notice ) : ?>
				<div class="stl-notice <?php echo $notice['error'] ? 'is-error' : 'is-success'; ?>" role="<?php echo $notice['error'] ? 'alert' : 'status'; ?>"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
			<?php endif; ?>

			<div class="stl-layout">
				<div class="stl-stack">
					<section class="stl-card" aria-labelledby="stl-license-title">
						<div class="stl-card__head">
							<span class="stl-card__icon"><?php echo self::icon( 'key' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG. ?></span>
							<div class="stl-card__titles">
								<h2 class="stl-card__title" id="stl-license-title"><?php echo $more ? esc_html__( 'Stackless theme', 'stackless-theme' ) : esc_html__( 'License key', 'stackless-theme' ); ?></h2>
								<p class="stl-card__desc"><?php echo $licensed ? esc_html__( 'Theme updates install on this website.', 'stackless-theme' ) : esc_html__( 'Add your key to install theme updates on this website.', 'stackless-theme' ); ?></p>
							</div>
							<span class="stl-badge is-<?php echo esc_attr( $badge[1] ); ?>"><?php echo esc_html( $badge[0] ); ?></span>
						</div>
						<form method="post" action="<?php echo esc_url( $post_url ); ?>">
							<input type="hidden" name="action" value="stackless_theme_license">
							<?php wp_nonce_field( 'stackless_theme_license' ); ?>
							<div class="stl-card__body">
								<?php if ( ! $state['key'] ) : ?>
									<label class="stl-label" for="stackless-license-key"><?php esc_html_e( 'License key', 'stackless-theme' ); ?></label>
									<div class="stl-field">
										<input id="stackless-license-key" name="license_key" type="password" autocomplete="off" spellcheck="false" maxlength="512" required aria-describedby="stackless-license-help" placeholder="<?php esc_attr_e( 'Paste your license key', 'stackless-theme' ); ?>">
										<button class="button button-primary" name="license_action" value="activate"><?php esc_html_e( 'Activate License', 'stackless-theme' ); ?></button>
									</div>
									<p class="stl-help" id="stackless-license-help">
										<?php esc_html_e( 'Find your key under Licenses in your GauravTiwari.org account. It is sent securely to GauravTiwari.org to verify this website.', 'stackless-theme' ); ?>
										<a href="<?php echo esc_url( self::ACCOUNT ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open my licenses', 'stackless-theme' ); ?></a>
										&middot;
										<a href="<?php echo esc_url( self::PRODUCT ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get a free key', 'stackless-theme' ); ?></a>
									</p>
								<?php else : ?>
									<dl class="stl-facts">
										<dt><?php esc_html_e( 'Key', 'stackless-theme' ); ?></dt>
										<dd><code class="stl-key"><?php echo esc_html( self::mask( $state['key'] ) ); ?></code></dd>
										<dt><?php esc_html_e( 'Valid until', 'stackless-theme' ); ?></dt>
										<dd>
											<?php
											$expires = $state['expires'] && 'lifetime' !== $state['expires'] ? strtotime( $state['expires'] ) : false;
											echo esc_html( $expires ? wp_date( (string) get_option( 'date_format' ), $expires ) : __( 'Lifetime', 'stackless-theme' ) );
											?>
										</dd>
										<?php if ( $state['checked_at'] ) : ?>
											<dt><?php esc_html_e( 'Last checked', 'stackless-theme' ); ?></dt>
											<?php /* translators: %s: time since, e.g. "3 hours" */ ?>
											<dd><?php echo esc_html( sprintf( __( '%s ago', 'stackless-theme' ), human_time_diff( (int) $state['checked_at'] ) ) ); ?></dd>
										<?php endif; ?>
									</dl>
								<?php endif; ?>
							</div>
							<?php if ( $state['key'] ) : ?>
								<div class="stl-card__foot">
									<span class="stl-help"><?php esc_html_e( 'The saved key is hidden for security.', 'stackless-theme' ); ?></span>
									<button class="button button-primary" name="license_action" value="check"><?php esc_html_e( 'Check License', 'stackless-theme' ); ?></button>
									<button class="button is-danger" name="license_action" value="deactivate"><?php esc_html_e( 'Deactivate License', 'stackless-theme' ); ?></button>
								</div>
							<?php endif; ?>
						</form>
					</section>

					<?php
					/**
					 * Fires after the theme's key card on Appearance > Stackless License.
					 * Stackless Theme Pro adds its key card here.
					 */
					do_action( self::CARDS_HOOK );
					?>

					<section class="stl-card" aria-labelledby="stl-updates-title">
						<div class="stl-card__head">
							<span class="stl-card__icon"><?php echo self::icon( 'refresh' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG. ?></span>
							<div class="stl-card__titles">
								<h2 class="stl-card__title" id="stl-updates-title"><?php esc_html_e( 'Theme updates', 'stackless-theme' ); ?></h2>
								<p class="stl-card__desc"><?php esc_html_e( 'New versions show under Dashboard > Updates on every website. Installing them needs an active license.', 'stackless-theme' ); ?></p>
							</div>
							<?php if ( $available ) : ?>
								<span class="stl-badge is-info"><?php esc_html_e( 'Update available', 'stackless-theme' ); ?></span>
							<?php elseif ( $latest ) : ?>
								<span class="stl-badge is-success"><?php esc_html_e( 'Up to date', 'stackless-theme' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="stl-card__body">
							<dl class="stl-facts">
								<dt><?php esc_html_e( 'Installed version', 'stackless-theme' ); ?></dt>
								<dd><?php echo esc_html( $installed ); ?></dd>
								<dt><?php esc_html_e( 'Latest version', 'stackless-theme' ); ?></dt>
								<dd><?php echo esc_html( $latest ? $latest[0] : __( 'Not checked yet', 'stackless-theme' ) ); ?></dd>
								<dt><?php esc_html_e( 'Website', 'stackless-theme' ); ?></dt>
								<dd><?php echo esc_html( home_url( '/' ) ); ?></dd>
							</dl>
							<?php if ( $available ) : ?>
								<div class="stl-callout" role="status">
									<?php echo self::icon( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG. ?>
									<div>
										<p>
											<strong>
												<?php
												echo esc_html(
													$licensed
														/* translators: %s: new theme version */
														? sprintf( __( 'Stackless %s is ready to install.', 'stackless-theme' ), $latest[0] )
														/* translators: %s: new theme version */
														: sprintf( __( 'Stackless %s is available. Activate your license to update.', 'stackless-theme' ), $latest[0] )
												);
												?>
											</strong>
											<?php if ( $licensed && current_user_can( 'update_themes' ) ) : ?>
												<a href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>"><?php esc_html_e( 'Go to Updates', 'stackless-theme' ); ?></a>
											<?php endif; ?>
										</p>
										<?php if ( $latest[1] ) : ?>
											<div class="stl-callout__notes">
												<?php /* translators: %s: new theme version */ ?>
												<strong><?php echo esc_html( sprintf( __( "What's new in %s", 'stackless-theme' ), $latest[0] ) ); ?></strong>
												<?php echo $latest[1]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtered with wp_kses() in latest(). ?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							<?php endif; ?>
						</div>
						<?php if ( current_user_can( 'update_themes' ) ) : ?>
							<form class="stl-card__foot" method="post" action="<?php echo esc_url( $post_url ); ?>">
								<input type="hidden" name="action" value="stackless_theme_license">
								<?php wp_nonce_field( 'stackless_theme_license' ); ?>
								<a class="stl-help" href="<?php echo esc_url( self::CHANGELOG ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read the changelog', 'stackless-theme' ); ?></a>
								<button class="button" name="license_action" value="refresh"><?php echo self::icon( 'refresh', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local SVG. ?><?php esc_html_e( 'Check for Updates', 'stackless-theme' ); ?></button>
							</form>
						<?php endif; ?>
					</section>
				</div>

				<aside class="stl-card" aria-labelledby="stl-links-title">
					<div class="stl-card__head">
						<div class="stl-card__titles">
							<h2 class="stl-card__title" id="stl-links-title"><?php esc_html_e( 'Help and resources', 'stackless-theme' ); ?></h2>
							<p class="stl-card__desc"><?php esc_html_e( 'Everything for the Stackless theme on GauravTiwari.org.', 'stackless-theme' ); ?></p>
						</div>
					</div>
					<?php self::links(); ?>
				</aside>
			</div>
		</div>
		<?php
	}
}
