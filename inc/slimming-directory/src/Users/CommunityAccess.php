<?php
/**
 * Who may use the community (client, 2026-12-31; rules agreed the same day).
 *
 * People who registered as Professional / Advertiser have no community: no news feed, groups, members,
 * messages or other member facilities. They get their own business area instead (Cl\BusinessArea).
 *
 * Everyone else keeps the community:
 * - community members and directory staff;
 * - community members who became a professional later;
 * - professionals without a join record (accounts from before the record existed, or whose type was
 *   set by an admin).
 *
 * The record is the user meta ProfessionalJoin::META_JOINED, written by the server only. This class
 * only answers the question; BuddyBoss\CommunityGuard enforces it.
 *
 * Off switch (everybody has the community again): add_filter( 'spd_community_block', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

defined( 'ABSPATH' ) || exit;

final class CommunityAccess {

	/** Values of the join record's "via" that mean "registered as a professional". */
	const REGISTERED = [
		'join',   // Chosen on the registration form.
		'choice', // Chosen on the screen right after registration (child theme 1.0.14 to 1.0.17).
	];

	/** @var int[]|null Ids of professionals without the community, for this request. */
	private static $ids = null;

	/**
	 * Is the block on?
	 *
	 * @return bool
	 */
	public static function enabled() {
		/**
		 * Whether people who registered as a professional are kept out of the community.
		 *
		 * @param bool $enabled Default true.
		 */
		return (bool) apply_filters( 'spd_community_block', true );
	}

	/**
	 * May the user use the community?
	 *
	 * @param int|null $user_id User id, null for the current user. A visitor (0) is not our decision: true.
	 *
	 * @return bool
	 */
	public static function has_community( $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : absint( $user_id );
		if ( ! $user_id || ! self::enabled() ) {
			return true;
		}
		$has = AccountType::is_staff( $user_id )
			|| ! AccountType::is_professional( $user_id )
			|| ! self::registered_as_professional( $user_id );

		/**
		 * Whether a user may use the community.
		 *
		 * @param bool $has     Default: everybody except people who registered as a professional.
		 * @param int  $user_id User id.
		 */
		return (bool) apply_filters( 'spd_user_has_community', $has, $user_id );
	}

	/**
	 * Did this person register as a professional? Stays true when they switch to a community account and
	 * back (CommunitySwitch), so switching twice does not open the community to a professional.
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	public static function registered_as_professional( $user_id ) {
		$joined = get_user_meta( $user_id, ProfessionalJoin::META_JOINED, true );

		return is_array( $joined ) && isset( $joined['via'] ) && in_array( $joined['via'], self::REGISTERED, true );
	}

	/**
	 * Does a community member lose the community when they become a professional (again)?
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	public static function loses_community( $user_id ) {
		return self::enabled() && ! AccountType::is_staff( $user_id ) && self::registered_as_professional( $user_id );
	}

	/**
	 * Users without the community, to leave them out of member lists.
	 *
	 * @return int[]
	 */
	public static function user_ids_without() {
		if ( null !== self::$ids ) {
			return self::$ids;
		}
		self::$ids = [];
		if ( ! self::enabled() ) {
			return self::$ids;
		}
		$ids = get_users(
			[
				'fields'      => 'ID',
				'count_total' => false,
				'meta_key'    => ProfessionalJoin::META_JOINED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once per request, member lists only.
			]
		);
		cache_users( $ids );
		self::$ids = array_values(
			array_filter(
				array_map( 'absint', $ids ),
				static function ( $id ) {
					return ! self::has_community( $id );
				}
			)
		);

		return self::$ids;
	}
}
