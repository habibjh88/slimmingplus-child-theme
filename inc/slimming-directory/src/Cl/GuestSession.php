<?php
/**
 * Cache-friendly pages for visitors: no Classified Listing guest session.
 *
 * CL starts a session for every visitor and sets the `wp_rtcl_session_*` cookie on every
 * page (home, listings, profiles). It also makes each visitor's nonces unique to that
 * session. Behind a page cache (StackCache on live) that means either the public directory
 * is never cached (a response that sets a cookie) or a cached page hands one visitor's
 * nonce to everyone, so the enquiry form fails for them.
 *
 * Visitors on this site never use CL's cart, checkout, login or registration (checkout and
 * My Account need sign-in, sign-in is BuddyBoss'), so the guest session is not needed:
 * - no guest session cookie (CL filter `wp_rtcl_session_allow_guest_user`);
 * - visitor nonces are WordPress' normal shared logged-out nonces, also for visitors that
 *   still carry an old CL session cookie, so a cached page's nonce works for every visitor.
 * Signed-in users keep CL's session exactly as before.
 *
 * Off switch: add_filter( 'spd_disable_guest_session', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class GuestSession {

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether CL's guest session (cookie + per-visitor nonces) is turned off for visitors.
		 *
		 * @param bool $disabled Default true.
		 */
		if ( ! apply_filters( 'spd_disable_guest_session', true ) ) {
			return;
		}
		// CL reads this when it starts the session (init, priority 0); no-op on CL versions without it.
		add_filter( 'wp_rtcl_session_allow_guest_user', '__return_false' );
		// Before any nonce is made (page output) or checked (admin-ajax runs after wp_loaded).
		add_action( 'wp_loaded', [ __CLASS__, 'shared_visitor_nonces' ], 0 );
	}

	/**
	 * Drop CL's per-session nonce owner for visitors (only added for signed-out requests).
	 *
	 * @return void
	 */
	public static function shared_visitor_nonces() {
		if ( is_user_logged_in() || ! function_exists( 'rtcl' ) ) {
			return;
		}
		$session = rtcl()->session ?? null;
		if ( is_object( $session ) && method_exists( $session, 'nonce_user_logged_out' ) ) {
			remove_filter( 'nonce_user_logged_out', [ $session, 'nonce_user_logged_out' ] );
		}
	}
}
