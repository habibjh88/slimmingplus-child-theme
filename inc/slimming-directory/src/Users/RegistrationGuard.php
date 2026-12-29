<?php
/**
 * Classified Listing self-registration is always closed.
 *
 * Visitors join through our own forms, which check the e-mail address first: CommunityJoin and
 * ProfessionalJoin. CL has its own registration switch (on by default) and registers visitors
 * through admin-ajax with the general CL nonce printed on every public directory page, then signs
 * them in: anyone could enter the private community without a real address. Every CL registration
 * path is refused, also when WordPress or BuddyBoss sign-up is switched on later: My Account form,
 * AJAX popup, guest listing form, Pro mobile signup / social sign-up.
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
		 * Whether CL self-registration is refused.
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
	 * May visitors open an account through Classified Listing? No, whatever the site's own sign-up
	 * switches say: CL signs a visitor in at once, without an e-mail check.
	 *
	 * @return bool
	 */
	public static function is_open() {
		/**
		 * Whether visitors may open an account through Classified Listing.
		 *
		 * @param bool $open Default false.
		 */
		return (bool) apply_filters( 'spd_cl_self_registration_open', false );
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
