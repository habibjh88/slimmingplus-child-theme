<?php
/**
 * One sign-in for the community and the directory (Phase 2, R19).
 *
 * The BuddyBoss login (wp-login.php, styled by the BuddyBoss theme) is the only sign-in
 * and password-reset page. Classified Listing keeps working for signed-in users, but:
 * - CL's login forms (My Account, listing form, checkout, restricted pages, login popup)
 *   show a "Sign in" card that opens the BuddyBoss login and comes back to the same page;
 * - CL's own login handlers (form post + AJAX) refuse, so there is one login door with the
 *   site's login protections;
 * - "Forgot password" links go to WordPress's reset page, not CL's lost-password endpoint;
 * - CL's My Account menu gets a "Find a professional" link to the public directory, and its
 *   Logout, Account Details and Privacy Settings items open working pages;
 * - the BuddyBoss profile dropdown gets a "Directory" section (CL My Account, listings…).
 *
 * Off switch: add_filter( 'spd_single_login', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

use SlimmingPlus\Directory\Cl\BusinessArea;
use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\CommunityAccess;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

final class SingleLogin {

	/** My Account menu item that opens the public directory (not a CL endpoint). */
	const DIRECTORY_ITEM = 'find-a-professional';

	/**
	 * CL templates that print a login form.
	 */
	const LOGIN_TEMPLATES = [ 'global/form-login', 'myaccount/form-login' ];

	/** CL Pro mobile API routes that sign in or reset a password (a second login door). */
	const REST_LOGIN_ROUTES = '#^/rtcl/v1/(login|social-login|reset-password)/?$#';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the BuddyBoss login is the only sign-in page for the directory.
		 *
		 * @param bool $on Default true.
		 */
		if ( ! apply_filters( 'spd_single_login', true ) ) {
			return;
		}

		add_filter( 'rtcl_get_template', [ __CLASS__, 'sign_in_template' ], 20, 2 );
		add_filter( 'rtcl_process_login_errors', [ __CLASS__, 'refuse_cl_login' ], 1 );
		add_filter( 'rest_request_before_callbacks', [ __CLASS__, 'refuse_rest_login' ], 10, 3 );
		add_action( 'wp_loaded', [ __CLASS__, 'remove_cl_lost_password' ], 1 );
		add_filter( 'lostpassword_url', [ __CLASS__, 'lostpassword_url' ], 20, 2 );
		add_action( 'template_redirect', [ __CLASS__, 'redirect_cl_lost_password' ], 5 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ] );
		add_action( 'buddyboss_theme_after_bb_profile_menu', [ __CLASS__, 'profile_menu' ] );
		add_filter( 'rtcl_account_menu_items', [ __CLASS__, 'account_menu_item' ], 1001 );
		add_filter( 'rtcl_get_account_endpoint_url', [ __CLASS__, 'account_menu_url' ], 20, 2 );
	}

	/* -------------------------------------------------------------------------
	 * Login forms → sign-in card
	 * ---------------------------------------------------------------------- */

	/**
	 * Swap CL's login form templates for the sign-in card.
	 *
	 * @param string $located       Located template file.
	 * @param string $template_name Template name without ".php".
	 *
	 * @return string
	 */
	public static function sign_in_template( $located, $template_name ) {
		if ( ! in_array( $template_name, self::LOGIN_TEMPLATES, true ) ) {
			return $located;
		}
		$file = SPD_PATH . 'templates/sign-in.php';

		return is_readable( $file ) ? $file : $located;
	}

	/**
	 * Sign-in URL (BuddyBoss login) that comes back to the given or the current page.
	 *
	 * @param string $redirect_to Optional page to come back to.
	 *
	 * @return string
	 */
	public static function login_url( $redirect_to = '' ) {
		$redirect_to = is_string( $redirect_to ) && '' !== $redirect_to ? $redirect_to : self::current_url();

		return wp_login_url( wp_validate_redirect( $redirect_to, home_url( '/' ) ) );
	}

	/**
	 * URL of the current front-end request, on this site's host only.
	 *
	 * @return string
	 */
	public static function current_url() {
		if ( wp_doing_ajax() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return home_url( '/' );
		}
		$uri  = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised by esc_url_raw.
		$home = wp_parse_url( home_url() );
		if ( empty( $home['host'] ) || '' === $uri || '/' !== $uri[0] ) {
			return home_url( '/' );
		}
		$origin = ( is_ssl() ? 'https' : 'http' ) . '://' . $home['host'] . ( empty( $home['port'] ) ? '' : ':' . (int) $home['port'] );

		// One leading slash only, so the path can never read as another host.
		return $origin . '/' . ltrim( $uri, '/' );
	}

	/**
	 * Refuse CL's own login (form post and AJAX): signing in happens on the BuddyBoss login.
	 *
	 * @param \WP_Error|mixed $errors Validation errors.
	 *
	 * @return \WP_Error|mixed
	 */
	public static function refuse_cl_login( $errors ) {
		if ( ! $errors instanceof \WP_Error ) {
			$errors = new \WP_Error();
		}
		$errors->add(
			'spd_use_site_login',
			esc_html__( 'Please sign in on the Slimming Plus sign-in page.', 'slimming-plus' )
		);

		return $errors;
	}

	/**
	 * Refuse sign-in and password reset through the CL Pro mobile API (if it is ever turned on).
	 * Runs after the route's permission callback, so with the API off CL's own 403 comes first.
	 *
	 * @param mixed            $response Response so far (null to go on).
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 *
	 * @return mixed
	 */
	public static function refuse_rest_login( $response, $handler, $request ) {
		if ( null !== $response || ! $request instanceof \WP_REST_Request ) {
			return $response;
		}
		if ( 'POST' !== $request->get_method() || ! preg_match( self::REST_LOGIN_ROUTES, (string) $request->get_route() ) ) {
			return $response;
		}

		return new \WP_Error( 'spd_use_site_login', __( 'Please sign in on the Slimming Plus sign-in page.', 'slimming-plus' ), [ 'status' => 403 ] );
	}

	/* -------------------------------------------------------------------------
	 * Password reset → WordPress (BuddyBoss-styled) only
	 * ---------------------------------------------------------------------- */

	/**
	 * Undo CL's lostpassword_url change: the reset page is wp-login.php?action=lostpassword.
	 *
	 * Same URL as wp_lostpassword_url() builds before its filter.
	 *
	 * @param string $url      Filtered URL.
	 * @param string $redirect Redirect after reset.
	 *
	 * @return string
	 */
	public static function lostpassword_url( $url, $redirect = '' ) {
		$args = [ 'action' => 'lostpassword' ];
		if ( is_string( $redirect ) && '' !== $redirect ) {
			$args['redirect_to'] = rawurlencode( $redirect );
		}
		$base = is_multisite() ? get_site_url( get_current_blog_id(), 'wp-login.php', 'login' ) : network_site_url( 'wp-login.php', 'login' );

		return add_query_arg( $args, $base );
	}

	/**
	 * CL's lost-password form post (wp_loaded, 20) is a second reset door with its own
	 * messages: take it off. Resetting with a WordPress key link keeps working.
	 *
	 * @return void
	 */
	public static function remove_cl_lost_password() {
		$class = 'Rtcl\\Controllers\\FormHandler';
		if ( class_exists( $class ) && method_exists( $class, 'process_lost_password' ) ) {
			remove_action( 'wp_loaded', [ $class, 'process_lost_password' ], 20 );
		}
	}

	/**
	 * CL's lost-password endpoint leads to the WordPress reset page, for visitors and signed-in users
	 * (CL shows its own form to them too when Account Details asks for the current password).
	 *
	 * @return void
	 */
	public static function redirect_cl_lost_password() {
		if ( ! class_exists( '\Rtcl\Helpers\Functions' )
			|| ! method_exists( '\Rtcl\Helpers\Functions', 'is_account_page' )
			|| ! method_exists( '\Rtcl\Helpers\Functions', 'is_endpoint_url' ) ) {
			return;
		}
		if ( \Rtcl\Helpers\Functions::is_account_page() && \Rtcl\Helpers\Functions::is_endpoint_url( 'lost-password' ) ) {
			wp_safe_redirect( wp_lostpassword_url() );
			exit;
		}
	}

	/* -------------------------------------------------------------------------
	 * BuddyBoss profile dropdown → "Directory" section
	 * ---------------------------------------------------------------------- */

	/**
	 * URL of the public directory (CL's listings page), '' when CL or the page is missing.
	 *
	 * @return string
	 */
	public static function directory_url() {
		if ( ! class_exists( '\Rtcl\Helpers\Functions' ) || ! method_exists( '\Rtcl\Helpers\Functions', 'get_page_id' ) ) {
			return '';
		}
		$page_id = absint( \Rtcl\Helpers\Functions::get_page_id( 'listings' ) );

		return $page_id && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : '';
	}

	/**
	 * "Find a professional" in CL's My Account menu, before Logout and Add Listing.
	 *
	 * @param mixed $items Endpoint => label.
	 *
	 * @return mixed
	 */
	public static function account_menu_item( $items ) {
		if ( ! is_array( $items ) || ! is_user_logged_in() || '' === self::directory_url() ) {
			return $items;
		}
		$last  = array_intersect_key( $items, array_flip( [ 'add-listing', 'logout' ] ) );
		$items = array_diff_key( $items, $last );

		$items[ self::DIRECTORY_ITEM ] = __( 'Find a professional', 'slimming-plus' );

		return $items + $last;
	}

	/**
	 * Links of CL's My Account menu that rtcl-buddyboss has no working page for.
	 *
	 * Runs after rtcl-buddyboss (10), which points Logout at a profile tab this site removes and
	 * the two settings items at the Listings tab.
	 *
	 * @param string $url      Account endpoint URL.
	 * @param mixed  $endpoint Endpoint.
	 *
	 * @return string
	 */
	public static function account_menu_url( $url, $endpoint = '' ) {
		if ( ! is_user_logged_in() ) {
			return $url;
		}
		$target = '';
		switch ( $endpoint ) {
			case self::DIRECTORY_ITEM:
				$target = self::directory_url();
				break;
			case 'logout':
				// wp_logout_url() is HTML-escaped; callers escape the URL themselves.
				$target = str_replace( '&amp;', '&', wp_logout_url( home_url( '/' ) ) );
				break;
			case 'edit-account':
				$target = self::settings_url();
				break;
			case 'profile-settings':
				$target = self::settings_url( 'profile' );
				break;
		}

		return '' !== $target ? $target : $url;
	}

	/**
	 * The signed-in user's BuddyBoss account settings, '' when BuddyBoss doesn't offer them or the user has
	 * no community (they keep CL's own Account Details and Privacy Settings).
	 *
	 * @param string $tab '' for the login details, 'profile' for the privacy tab.
	 *
	 * @return string
	 */
	private static function settings_url( $tab = '' ) {
		if ( ! function_exists( 'bp_is_active' ) || ! function_exists( 'bp_loggedin_user_domain' )
			|| ! function_exists( 'bp_get_settings_slug' ) || ! bp_is_active( 'settings' )
			|| ! CommunityAccess::has_community() ) {
			return '';
		}
		$url = trailingslashit( bp_loggedin_user_domain() . bp_get_settings_slug() );

		return 'profile' === $tab && bp_is_active( 'xprofile' ) ? $url . 'profile/' : $url;
	}

	/**
	 * Links to the user's directory pages, in the BuddyBoss profile dropdown markup.
	 *
	 * @return array<int, array{label: string, url: string}>
	 */
	public static function directory_links() {
		if ( ! is_user_logged_in() || ! class_exists( '\Rtcl\Helpers\Link' ) || ! method_exists( '\Rtcl\Helpers\Link', 'get_account_endpoint_url' ) ) {
			return [];
		}
		$endpoints = class_exists( '\Rtcl\Helpers\Functions' ) && method_exists( '\Rtcl\Helpers\Functions', 'get_my_account_page_endpoints' )
			? (array) \Rtcl\Helpers\Functions::get_my_account_page_endpoints()
			: [];
		$can_list  = class_exists( AccountType::class ) && AccountType::can_list();
		$links     = [
			[
				'label' => __( 'Find a professional', 'slimming-plus' ),
				'url'   => self::directory_url(), // Dropped below when empty.
			],
			[
				'label' => BusinessArea::is_for() ? BusinessArea::name() : __( 'My directory account', 'slimming-plus' ),
				'url'   => \Rtcl\Helpers\Link::get_account_endpoint_url(),
			],
		];

		if ( $can_list ) {
			if ( ! empty( $endpoints['listings'] ) ) {
				$links[] = [
					'label' => __( 'My listings', 'slimming-plus' ),
					'url'   => \Rtcl\Helpers\Link::get_account_endpoint_url( $endpoints['listings'] ),
				];
			}
			if ( method_exists( '\Rtcl\Helpers\Link', 'get_listing_form_page_link' ) ) {
				$links[] = [
					'label' => __( 'Add a listing', 'slimming-plus' ),
					'url'   => \Rtcl\Helpers\Link::get_listing_form_page_link(),
				];
			}
		}
		if ( ! empty( $endpoints['favourites'] ) ) {
			$links[] = [
				'label' => __( 'Saved professionals', 'slimming-plus' ),
				'url'   => \Rtcl\Helpers\Link::get_account_endpoint_url( $endpoints['favourites'] ),
			];
		}
		if ( ! $can_list && class_exists( ProfessionalJoin::class ) && ProfessionalJoin::page_id() ) {
			$links[] = [
				'label' => __( 'Become a professional', 'slimming-plus' ),
				'url'   => ProfessionalJoin::url(),
			];
		}

		/**
		 * Links in the "Directory" section of the BuddyBoss profile dropdown.
		 *
		 * @param array $links    Each: label, url.
		 * @param bool  $can_list Whether the user may list.
		 */
		$links = (array) apply_filters( 'spd_profile_menu_links', $links, $can_list );

		return array_values(
			array_filter(
				$links,
				static function ( $link ) {
					return is_array( $link ) && ! empty( $link['label'] ) && ! empty( $link['url'] );
				}
			)
		);
	}

	/**
	 * Print the "Directory" section (BuddyBoss's own menupop markup and classes).
	 *
	 * @return void
	 */
	public static function profile_menu() {
		$links = self::directory_links();
		if ( ! $links ) {
			return;
		}
		$top = \Rtcl\Helpers\Link::get_account_endpoint_url();
		?>
		<li id="wp-admin-bar-my-account-spd-directory" class="menupop parent">
			<a class="ab-item" aria-haspopup="true" href="<?php echo esc_url( $top ); ?>">
				<i class="bb-icon-l bb-icon-briefcase"></i>
				<span class="wp-admin-bar-arrow" aria-hidden="true"></span><?php esc_html_e( 'Directory', 'slimming-plus' ); ?>
			</a>
			<div class="ab-sub-wrapper wrapper">
				<ul id="wp-admin-bar-my-account-spd-directory-default" class="ab-submenu">
					<?php foreach ( $links as $link ) : ?>
						<li>
							<a class="ab-item" href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</li>
		<?php
	}

	/* -------------------------------------------------------------------------
	 * Assets
	 * ---------------------------------------------------------------------- */

	/**
	 * Register the sign-in card CSS; the template enqueues it when it prints.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'spd-sign-in', SPD_URL . 'assets/css/sign-in.css', [], SPD_VERSION );
	}
}
