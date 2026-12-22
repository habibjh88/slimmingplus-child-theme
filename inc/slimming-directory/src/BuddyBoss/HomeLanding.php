<?php
/**
 * Landing page at the site address for visitors (Phase 9, R21b; client 2026-12-22: "the address
 * bar should show only https://slimming.co.uk, like facebook.com").
 *
 * A logged-out visitor on the bare front page (/) gets the setup page "landing" (intro, JOIN NOW,
 * member login form) at /, without a redirect. Signed-in users keep the BuddyBoss News Feed.
 * CleanLogin sends visitors who need to log in to / as well (src/BuddyBoss/CleanLogin.php).
 *
 * - BuddyBoss maps / to its News Feed component through bp_core_set_uri_show_on_front (only
 *   called for /): visitors skip that, so the request stays a normal page request;
 * - the main request of / (no query vars) → page_id = landing;
 * - the landing page's canonical URL is the site address (it is served there).
 *
 * Off switch: add_filter( 'spd_home_landing', '__return_false' ); then visitors get the
 * BuddyBoss sign-in screen at plain wp-login.php again (CleanLogin).
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

use SlimmingPlus\Directory\Setup\Steps\PagesStep;

defined( 'ABSPATH' ) || exit;

final class HomeLanding {

	/** Setup page key (data/pages.php). */
	const LANDING_KEY = 'landing';

	/**
	 * @return void
	 */
	public static function init() {
		if ( ! self::enabled() ) {
			return;
		}

		add_filter( 'bp_core_set_uri_show_on_front', [ __CLASS__, 'bp_front_page' ] );
		add_filter( 'request', [ __CLASS__, 'front_page_request' ] );
		add_filter( 'wpseo_canonical', [ __CLASS__, 'canonical' ] );
		add_filter( 'get_canonical_url', [ __CLASS__, 'canonical' ] );
	}

	/**
	 * Is the landing page served at / for visitors (switch on and the page published)?
	 *
	 * @return bool
	 */
	public static function enabled() {
		/**
		 * Whether logged-out visitors get the landing page (with the member login) at the site address.
		 *
		 * @param bool $on Default true.
		 */
		return (bool) apply_filters( 'spd_home_landing', true ) && self::landing_id() > 0;
	}

	/**
	 * Published landing page id, or 0.
	 *
	 * @return int
	 */
	public static function landing_id() {
		$id = PagesStep::page_id( self::LANDING_KEY );

		return ( $id && 'publish' === get_post_status( $id ) ) ? $id : 0;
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
	 * Visitors: BuddyBoss does not turn / into its News Feed component.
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
	 * @param string|false $url Canonical URL.
	 *
	 * @return string|false
	 */
	public static function canonical( $url ) {
		$id = self::landing_id();

		return ( $id && is_page( $id ) ) ? home_url( '/' ) : $url;
	}
}
