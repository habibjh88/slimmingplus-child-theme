<?php
/**
 * People change their own e-mail address and password on Account Details, not through WordPress itself.
 *
 * Account Details asks for the current password first (CL setting "Confirm Account Changes"). WordPress'
 * own profile page and REST routes don't, so somebody with an open session could still take over the
 * account there. For everybody except administrators:
 * - wp-admin/profile.php (also reached as user-edit.php) leads to Account Details, and saves nothing;
 * - the users routes of the REST API, BuddyBoss' members routes included, refuse a new e-mail address
 *   or password for the own account. Everything else about the account can still be saved there.
 *
 * Changes to other people's accounts are not touched: WordPress checks the capability for those.
 *
 * Off switch: add_filter( 'spd_account_change_guard', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

use SlimmingPlus\Directory\Cl\BusinessArea;

defined( 'ABSPATH' ) || exit;

final class AccountChangeGuard {

	/**
	 * @return void
	 */
	public static function init() {
		// Before WordPress saves the profile, or confirms a new address from an e-mailed link.
		add_action( 'load-profile.php', [ __CLASS__, 'guard_profile_page' ], 0 );
		add_action( 'load-user-edit.php', [ __CLASS__, 'guard_profile_page' ], 0 );
		add_filter( 'rest_request_before_callbacks', [ __CLASS__, 'guard_rest' ], 10, 3 );
	}

	/**
	 * Must the current user use Account Details for these changes?
	 *
	 * @return bool
	 */
	private static function applies() {
		$user_id = get_current_user_id();
		if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
			return false;
		}

		/**
		 * Whether a user may change their own e-mail address and password on Account Details only.
		 *
		 * @param bool $enabled Default true, administrators excepted.
		 * @param int  $user_id Current user.
		 */
		return (bool) apply_filters( 'spd_account_change_guard', true, $user_id );
	}

	/**
	 * @return void
	 */
	public static function guard_profile_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only compared with the current user; nothing is saved.
		$user_id = isset( $_REQUEST['user_id'] ) && is_scalar( $_REQUEST['user_id'] ) ? absint( $_REQUEST['user_id'] ) : 0;
		// profile.php also edits the account named in user_id, exactly as WordPress reads it.
		if ( ( $user_id && get_current_user_id() !== $user_id ) || ! self::applies() ) {
			return;
		}
		$url = BusinessArea::link( 'edit-account' );
		nocache_headers();
		if ( '' === $url || '' === BusinessArea::url() ) {
			// Account page missing: refuse instead of leading nowhere.
			wp_die( esc_html( self::message() ), '', [ 'response' => 403 ] );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Runs for every REST request, also inside a batch, before the permission check.
	 *
	 * @param mixed            $response Response so far (null to go on).
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 *
	 * @return mixed
	 */
	public static function guard_rest( $response, $handler, $request ) {
		if ( is_wp_error( $response ) || ! $request instanceof \WP_REST_Request || ! self::is_own_update( $handler, $request ) ) {
			return $response;
		}
		if ( ( ! isset( $request['password'] ) && ! self::is_new_email( $request['email'] ) ) || ! self::applies() ) {
			return $response;
		}

		return new \WP_Error( 'spd_use_account_details', self::message(), [ 'status' => 403 ] );
	}

	/**
	 * Does this request save the current user's own account? BuddyBoss' members routes extend WordPress' class.
	 *
	 * @param mixed            $handler Route handler.
	 * @param \WP_REST_Request $request Request.
	 *
	 * @return bool
	 */
	private static function is_own_update( $handler, $request ) {
		$callback = is_array( $handler ) && isset( $handler['callback'] ) ? $handler['callback'] : null;
		if ( ! is_array( $callback ) || ! isset( $callback[0], $callback[1] ) || ! $callback[0] instanceof \WP_REST_Users_Controller ) {
			return false;
		}
		if ( 'update_current_item' === $callback[1] ) {
			return is_user_logged_in();
		}

		// Read from the request like the controller does, so both always mean the same account.
		return 'update_item' === $callback[1] && is_user_logged_in() && (int) $request['id'] === get_current_user_id();
	}

	/**
	 * Is this another address than the saved one? Sending the saved address back changes nothing.
	 *
	 * @param mixed $email Address from the request, null when not sent.
	 *
	 * @return bool
	 */
	private static function is_new_email( $email ) {
		if ( null === $email ) {
			return false;
		}
		$saved = (string) wp_get_current_user()->user_email;

		// WordPress saves "&" as "&amp;".
		return ! is_string( $email ) || ! in_array( $email, [ $saved, wp_specialchars_decode( $saved, ENT_QUOTES ) ], true );
	}

	/**
	 * @return string Plain text.
	 */
	private static function message() {
		return __( 'Please change your e-mail address or password on the Account Details page of your account.', 'slimming-plus' );
	}
}
