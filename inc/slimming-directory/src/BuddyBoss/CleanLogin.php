<?php
/**
 * Clean login address (Phase 7, R21 + Phase 9, R21b).
 *
 * Visitors who must log in see one clean "login screen" address instead of
 * wp-login.php?redirect_to=…&bp-auth=1&action=bpnoaccess:
 * - home mode (HomeLanding on, client 2026-12-22 "like facebook.com"): the site address /,
 *   where the landing page holds the member login form;
 * - plain mode (HomeLanding off): the BuddyBoss sign-in screen at plain wp-login.php.
 *
 * - a visitor's GET to wp-login.php carrying only redirect_to / bp-auth / action=bpnoaccess|login
 *   (home mode: also no query at all) is sent once to the login screen; the page they wanted is
 *   kept in a short-lived cookie and opened after they log in. Every other wp-login.php URL
 *   (lost password, reset, register, wp-admin re-auth, interim login, language switch…) is left
 *   alone. A failed login still shows its error on wp-login.php (the form posts there);
 * - /login/ (setup page "login") → the login screen (visitors), remembering redirect_to;
 *   signed-in users go to redirect_to or the site;
 * - home mode: front-end login links (wp_login_url(), not re-auth) point to / or
 *   /login/?redirect_to=…, and a logout without its own target ends on /.
 *
 * Off switch: add_filter( 'spd_clean_login', '__return_false' ); (home mode alone: spd_home_landing).
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

use SlimmingPlus\Directory\Setup\Steps\PagesStep;

defined( 'ABSPATH' ) || exit;

final class CleanLogin {

	/** Setup page key of /login/ (data/pages.php). */
	const LOGIN_KEY = 'login';

	/** Cookie: page a visitor wanted before being sent to the login (local URL only). */
	const NEXT_COOKIE = 'spd_login_next';

	/** Lifetime of NEXT_COOKIE in seconds. */
	const NEXT_TTL = 900;

	/** Query keys removed from the login address (nothing else may be present). */
	const STRIP_KEYS = [ 'redirect_to', 'bp-auth', 'action' ];

	/** "action" values that are only the plain login screen. */
	const LOGIN_ACTIONS = [ '', 'login', 'bpnoaccess' ];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether visitors see the login screen at the plain wp-login.php address.
		 *
		 * @param bool $on Default true.
		 */
		if ( ! apply_filters( 'spd_clean_login', true ) ) {
			return;
		}

		add_action( 'login_init', [ __CLASS__, 'strip_query' ], 1 );
		add_action( 'template_redirect', [ __CLASS__, 'login_page' ], 1 );
		// Before ProfessionalJoin (100), whose welcome page wins on a first login.
		add_filter( 'login_redirect', [ __CLASS__, 'login_redirect' ], 90, 3 );
		add_filter( 'login_url', [ __CLASS__, 'login_url' ], 90, 3 );
		add_filter( 'logout_redirect', [ __CLASS__, 'logout_redirect' ], 90, 2 );
	}

	/**
	 * Is the login screen the landing page at / (HomeLanding on)?
	 *
	 * @return bool
	 */
	private static function home_mode() {
		return HomeLanding::enabled();
	}

	/**
	 * Address visitors see for the login screen: / (home mode) or plain wp-login.php.
	 *
	 * @return string
	 */
	private static function login_screen() {
		if ( self::home_mode() ) {
			return home_url( '/' );
		}

		return remove_query_arg( self::STRIP_KEYS, wp_login_url() );
	}

	/**
	 * Home mode: front-end login links → / (or /login/?redirect_to=…, which remembers the page
	 * and opens /). wp-admin, re-auth and wp-login.php's own screens keep the real address.
	 *
	 * @param string $url          Login URL.
	 * @param string $redirect     Page to return to.
	 * @param bool   $force_reauth Re-authentication asked.
	 *
	 * @return string
	 */
	public static function login_url( $url, $redirect = '', $force_reauth = false ) {
		if ( $force_reauth || is_admin() || is_user_logged_in() || ! self::home_mode() ) {
			return $url;
		}
		$target = self::local_target( is_string( $redirect ) ? $redirect : '' );
		$page   = PagesStep::page_id( self::LOGIN_KEY );
		if ( '' === $target || ! $page || 'publish' !== get_post_status( $page ) ) {
			return home_url( '/' );
		}

		return add_query_arg( 'redirect_to', rawurlencode( $target ), get_permalink( $page ) );
	}

	/**
	 * Home mode: a logout without its own target ends on / (not wp-login.php?loggedout=true).
	 *
	 * @param string $redirect_to Redirect URL.
	 * @param string $requested   Requested redirect URL.
	 *
	 * @return string
	 */
	public static function logout_redirect( $redirect_to, $requested = '' ) {
		if ( ( is_string( $requested ) && '' !== $requested ) || ! self::home_mode() ) {
			return $redirect_to;
		}

		return home_url( '/' );
	}

	/**
	 * wp-login.php?redirect_to=…&bp-auth=1&action=bpnoaccess → wp-login.php (visitors, GET only).
	 *
	 * @return void
	 */
	public static function strip_query() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only redirect, no state change except the visitor's own cookie.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( 'GET' !== $method || is_user_logged_in() || ( empty( $_GET ) && ! self::home_mode() ) ) {
			return;
		}
		if ( array_diff( array_map( 'strval', array_keys( $_GET ) ), self::STRIP_KEYS ) ) {
			return; // Another wp-login.php screen or option: leave it alone.
		}
		$action = isset( $_GET['action'] ) && is_string( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		if ( ( isset( $_GET['action'] ) && ! is_string( $_GET['action'] ) ) || ! in_array( $action, self::LOGIN_ACTIONS, true ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by local_target().
		$redirect = isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ? wp_unslash( $_GET['redirect_to'] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$screen = self::login_screen();
		if ( ! self::home_mode() && wp_parse_url( $screen, PHP_URL_QUERY ) ) {
			return; // Some plugin needs its own query on the login URL: never loop.
		}

		self::remember_next( $redirect );
		nocache_headers();
		wp_safe_redirect( $screen );
		exit;
	}

	/**
	 * /login/: visitors → the plain login address, remembering redirect_to; signed-in users →
	 * redirect_to or the site. Runs before the Private Network check.
	 *
	 * @return void
	 */
	public static function login_page() {
		$id = PagesStep::page_id( self::LOGIN_KEY );
		if ( ! $id || ! is_page( $id ) ) {
			return;
		}

		$home     = home_url( '/' );
		$redirect = $home;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only redirect target, validated below.
		if ( isset( $_GET['redirect_to'] ) && is_string( $_GET['redirect_to'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised by esc_url_raw, then wp_validate_redirect.
			$redirect = wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), $home );
		}

		nocache_headers();
		if ( is_user_logged_in() ) {
			wp_safe_redirect( $redirect );
			exit;
		}

		self::remember_next( $redirect );
		wp_safe_redirect( self::login_screen() );
		exit;
	}

	/**
	 * After a login, open the page the visitor wanted (cookie), unless the login form asked for
	 * a page of its own (wp-login.php's default wp-admin target does not count). Used once.
	 *
	 * @param string             $redirect_to Redirect URL.
	 * @param string             $requested   Requested redirect URL.
	 * @param \WP_User|\WP_Error $user        Logged-in user or error.
	 *
	 * @return string
	 */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( ! $user instanceof \WP_User || ! isset( $_COOKIE[ self::NEXT_COOKIE ] ) ) {
			return $redirect_to;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by local_target().
		$raw  = is_string( $_COOKIE[ self::NEXT_COOKIE ] ) ? wp_unslash( $_COOKIE[ self::NEXT_COOKIE ] ) : '';
		$next = self::local_target( $raw );
		self::forget_next();

		$requested = is_string( $requested ) ? $requested : '';
		$asked     = admin_url() === $requested ? '' : self::local_target( $requested );
		if ( '' === $next || '' !== $asked ) {
			return $redirect_to;
		}

		return $next;
	}

	/**
	 * A URL on this site other than the site address itself, or ''.
	 *
	 * @param string $url URL.
	 *
	 * @return string
	 */
	private static function local_target( $url ) {
		$url = (string) $url;
		if ( '' === $url || strlen( $url ) > 2000 ) {
			return '';
		}
		$url  = wp_validate_redirect( esc_url_raw( $url ), '' );
		$home = wp_parse_url( home_url( '/' ) );
		$part = $url ? wp_parse_url( $url ) : false;
		if ( ! is_array( $part ) || empty( $part['host'] ) || empty( $home['host'] ) || strtolower( $part['host'] ) !== strtolower( $home['host'] ) ) {
			return '';
		}
		if ( empty( $part['query'] ) && trailingslashit( $part['path'] ?? '/' ) === trailingslashit( $home['path'] ?? '/' ) ) {
			return ''; // The site address: nothing to remember.
		}

		return $url;
	}

	/**
	 * @param string $url Page the visitor wanted.
	 *
	 * @return void
	 */
	private static function remember_next( $url ) {
		$target = self::local_target( $url );
		if ( '' === $target ) {
			if ( isset( $_COOKIE[ self::NEXT_COOKIE ] ) ) {
				self::forget_next();
			}
			return;
		}
		self::set_cookie( $target, time() + self::NEXT_TTL );
	}

	/**
	 * @return void
	 */
	private static function forget_next() {
		self::set_cookie( '', time() - YEAR_IN_SECONDS );
	}

	/**
	 * @param string $value   Cookie value.
	 * @param int    $expires Expiry timestamp.
	 *
	 * @return void
	 */
	private static function set_cookie( $value, $expires ) {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			self::NEXT_COOKIE,
			$value,
			[
				'expires'  => $expires,
				'path'     => SITECOOKIEPATH ? SITECOOKIEPATH : '/', // Read on wp-login.php.
				'domain'   => COOKIE_DOMAIN ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			]
		);
	}
}
