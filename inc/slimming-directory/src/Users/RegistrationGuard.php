<?php
/**
 * Classified Listing self-registration follows the site's sign-up policy.
 *
 * The community is private and its sign-up is closed (WordPress "Anyone can register" off,
 * BuddyBoss registration off). CL has its own registration switch (on by default) and
 * registers visitors through admin-ajax with the general CL nonce printed on every public
 * directory page, then logs them in: a visitor could open an account and enter the private
 * community. While the site's own sign-up is closed, every CL registration path is refused:
 * My Account form, AJAX popup, guest listing form, Pro mobile signup / social sign-up.
 *
 * The answer is the same for a known and an unknown e-mail (no account probing): the first
 * filter runs before CL looks the e-mail up.
 *
 * Off switch: add_filter( 'spd_cl_registration_guard', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

defined( 'ABSPATH' ) || exit;

final class RegistrationGuard {

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether CL self-registration is refused while the site's sign-up is closed.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_cl_registration_guard', true ) ) {
			return;
		}

		// Form, AJAX and guest listing form paths: runs before CL checks the e-mail.
		add_filter( 'rtcl_process_registration_errors', [ __CLASS__, 'refuse' ], 1 );
		// Last gate inside Functions::create_new_user(): covers Pro's mobile signup and social sign-up.
		add_filter( 'rtcl_registration_errors', [ __CLASS__, 'refuse' ], 1 );
	}

	/**
	 * Is visitor self-registration open on this site?
	 *
	 * @return bool
	 */
	public static function is_open() {
		$open = (bool) get_option( 'users_can_register' );
		if ( ! $open && function_exists( 'bp_get_signup_allowed' ) ) {
			$open = (bool) bp_get_signup_allowed();
		}

		/**
		 * Whether visitors may open an account through Classified Listing.
		 *
		 * @param bool $open True when WordPress or BuddyBoss sign-up is on.
		 */
		return (bool) apply_filters( 'spd_cl_self_registration_open', $open );
	}

	/**
	 * Add the "closed" error to CL's registration errors.
	 *
	 * @param mixed $errors WP_Error from CL.
	 *
	 * @return mixed
	 */
	public static function refuse( $errors ) {
		if ( ! $errors instanceof \WP_Error || self::is_open() || current_user_can( 'create_users' ) ) {
			return $errors;
		}
		if ( ! $errors->get_error_code() ) {
			$errors->add( 'spd_registration_closed', __( 'New accounts cannot be created here.', 'slimming-plus' ) );
		}

		return $errors;
	}
}
