<?php
/**
 * Public landing page and a clean login link (Phase 7, R21).
 *
 * The site's front page is the private BuddyBoss News Feed, so a logged-out visitor who types
 * the site address is sent to wp-login.php?redirect_to=…&action=bpnoaccess. With this class:
 * - a logged-out visitor on the front page (/) sees the public landing page (setup page
 *   "landing", data/pages.php) at the same address; signed-in members keep the News Feed;
 * - /login/ (setup page "login") sends visitors to the BuddyBoss login and signed-in users
 *   back to the site, so menus, e-mails and the landing page can link to a short URL.
 *
 * Only the bare front page request is changed (no query vars); every other URL keeps the
 * Private Network rules. Off switch: add_filter( 'spd_public_landing', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

use SlimmingPlus\Directory\Setup\Steps\PagesStep;

defined( 'ABSPATH' ) || exit;

final class PublicLanding {

	/** Setup page keys (data/pages.php). */
	const LANDING_KEY = 'landing';
	const LOGIN_KEY   = 'login';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether logged-out visitors get the public landing page on the front page.
		 *
		 * @param bool $on Default true.
		 */
		if ( ! apply_filters( 'spd_public_landing', true ) ) {
			return;
		}

		add_filter( 'bp_core_set_uri_show_on_front', [ __CLASS__, 'bp_front_page' ] );
		add_filter( 'request', [ __CLASS__, 'front_page_request' ] );
		add_action( 'template_redirect', [ __CLASS__, 'login_page' ], 1 );
		add_filter( 'wpseo_canonical', [ __CLASS__, 'canonical' ] );
		add_filter( 'get_canonical_url', [ __CLASS__, 'canonical' ] );
	}

	/**
	 * Published landing page id, or 0 when it should not replace the front page.
	 *
	 * @return int
	 */
	public static function landing_id() {
		$id = PagesStep::page_id( self::LANDING_KEY );

		// Already the site's front page: nothing to swap.
		if ( $id && 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $id ) {
			return 0;
		}

		return $id;
	}

	/**
	 * Should this request get the landing page instead of the front page?
	 *
	 * @return bool
	 */
	private static function for_visitor() {
		return ! is_user_logged_in() && ! is_admin() && ! wp_doing_ajax() && ! wp_doing_cron()
			&& ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && self::landing_id() > 0;
	}

	/**
	 * BuddyBoss turns the bare front page URL into its News Feed component; skip that for
	 * visitors, so the request stays a normal WordPress page request (the landing page).
	 * BuddyBoss calls this filter only for the front page URL.
	 *
	 * @param bool $show Whether BuddyBoss maps the front page to its component.
	 *
	 * @return bool
	 */
	public static function bp_front_page( $show ) {
		return self::for_visitor() ? false : $show;
	}

	/**
	 * Front page request (no query vars) of a visitor → the landing page.
	 *
	 * @param array $query_vars Parsed query vars.
	 *
	 * @return array
	 */
	public static function front_page_request( $query_vars ) {
		if ( ! is_array( $query_vars ) || ! empty( $query_vars ) || ! self::for_visitor() ) {
			return $query_vars;
		}

		return [ 'page_id' => self::landing_id() ];
	}

	/**
	 * The landing page's canonical URL is the site address (it is served there).
	 *
	 * @param string|false $url Canonical URL.
	 *
	 * @return string|false
	 */
	public static function canonical( $url ) {
		$id = self::landing_id();

		return ( $id && is_page( $id ) ) ? home_url( '/' ) : $url;
	}

	/**
	 * /login/: visitors → the BuddyBoss login (back to redirect_to or the site), signed-in
	 * users → redirect_to or the site. Runs before the Private Network check.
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

		// Plain wp-login.php when there is nowhere special to go back to.
		wp_safe_redirect( $home === $redirect ? wp_login_url() : wp_login_url( $redirect ) );
		exit;
	}
}
