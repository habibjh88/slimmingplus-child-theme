<?php
/**
 * Account types: Professional vs Community Member (Phase 2).
 *
 * Built on Classified Listing's own account type (user meta `_rtcl_user_type`, setting
 * `rtcl_account_settings › enable_user_type`, labels set by the setup step):
 * - `seller` = Professional: may create, claim and own listings.
 * - anything else (empty, `buyer`, unknown) = Community Member.
 *
 * CL itself treats an empty type as a seller; we do not. Every BuddyBoss user starts with no
 * CL type, so a new community member can never list by accident (fail closed).
 * Directory staff (CL listing editors / CL managers / admins) may always list.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

defined( 'ABSPATH' ) || exit;

final class AccountType {

	/** CL user meta holding the account type. */
	const META_KEY = '_rtcl_user_type';

	/** CL type value meaning "Professional". */
	const PROFESSIONAL = 'seller';

	/** CL type value meaning "Community member". */
	const COMMUNITY = 'buyer';

	/**
	 * Is the user a professional (CL type "seller")?
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	public static function is_professional( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return false;
		}

		return self::PROFESSIONAL === get_user_meta( $user_id, self::META_KEY, true );
	}

	/**
	 * Is the user directory staff (can manage other people's listings)?
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	public static function is_staff( $user_id ) {
		$user_id = absint( $user_id );

		return $user_id && ( user_can( $user_id, 'manage_rtcl_options' ) || user_can( $user_id, 'edit_others_rtcl_listings' ) );
	}

	/**
	 * May the user create, edit, claim or receive listings?
	 *
	 * @param int|null $user_id User id, null for the current user. 0 = logged-out visitor.
	 *
	 * @return bool
	 */
	public static function can_list( $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : absint( $user_id );
		$can     = $user_id && ( self::is_professional( $user_id ) || self::is_staff( $user_id ) );

		/**
		 * Whether a user may create, edit, claim or receive directory listings.
		 *
		 * @param bool $can     Default: professional or directory staff.
		 * @param int  $user_id User id (0 = logged out).
		 */
		return (bool) apply_filters( 'spd_user_can_list', $can, $user_id );
	}
}
