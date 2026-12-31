<?php
/**
 * Account types of Slimming Plus: Community Member and Professional / Advertiser (client, 2026-12-30).
 *
 * They replace Classified Listing's own "Seller" and "Buyer" through its filter `rtcl_user_types`
 * (CL 6.3.3.1+), so registration, the Users screen, the user profile and CL's own posting checks all
 * use these two. Stored in CL's user meta `_rtcl_user_type`:
 * - `professional`     = may create, claim and own listings. Who also has the community: CommunityAccess;
 * - `community_member` = community only. Anything else (empty, unknown) counts as this one.
 * Accounts from before setup 1.43.0 may still hold "seller" / "buyer" until setup renames them
 * (Setup\Steps\AccountTypesStep); "seller" is read as professional.
 *
 * CL itself lets an empty type post; we do not. Every BuddyBoss user starts with no type, so a new
 * community member can never list by accident (fail closed).
 * Directory staff (CL listing editors / CL managers / admins) may always list.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

defined( 'ABSPATH' ) || exit;

final class AccountType {

	/** CL user meta holding the account type. */
	const META_KEY = '_rtcl_user_type';

	const PROFESSIONAL = 'professional';
	const COMMUNITY    = 'community_member';

	/** CL's own types => ours (accounts created before setup 1.43.0). */
	const LEGACY = [
		'seller' => self::PROFESSIONAL,
		'buyer'  => self::COMMUNITY,
	];

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'rtcl_user_types', [ __CLASS__, 'cl_types' ] );
		add_filter( 'rtcl_acf_user_account_type', [ __CLASS__, 'acf_type' ], 10, 2 );
	}

	/**
	 * The two account types a visitor chooses from.
	 *
	 * @return array<string, array{label:string, text:string}>
	 */
	public static function types() {
		return [
			self::COMMUNITY    => [
				'label' => __( 'Community Member', 'slimming-plus' ),
				'text'  => __( 'Free access to the Slimming Plus community.', 'slimming-plus' ),
			],
			self::PROFESSIONAL => [
				'label' => __( 'Professional / Advertiser', 'slimming-plus' ),
				'text'  => __( 'Create or claim your directory listing.', 'slimming-plus' ),
			],
		];
	}

	/**
	 * Classified Listing's account types: ours instead of Seller and Buyer.
	 *
	 * @return array<string, array{label:string, can_post:bool}>
	 */
	public static function cl_types() {
		$types = [];
		foreach ( self::types() as $slug => $type ) {
			$types[ $slug ] = [
				'label'    => $type['label'],
				'can_post' => self::PROFESSIONAL === $slug,
			];
		}

		return $types;
	}

	/**
	 * Account Fields Builder shows a field to "seller", "buyer" or both: translate our types.
	 *
	 * @param string $type    Type the addon found ('' for ours).
	 * @param int    $user_id User id.
	 *
	 * @return string
	 */
	public static function acf_type( $type, $user_id = 0 ) {
		if ( '' !== $type || ! $user_id ) {
			return $type;
		}

		return self::is_professional( $user_id ) ? 'seller' : 'buyer';
	}

	/**
	 * Is the user a professional?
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

		return in_array( get_user_meta( $user_id, self::META_KEY, true ), [ self::PROFESSIONAL, 'seller' ], true );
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
