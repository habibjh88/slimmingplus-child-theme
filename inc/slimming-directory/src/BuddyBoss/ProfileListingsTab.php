<?php
/**
 * BuddyBoss profile "Listings" tab (rtcl-buddyboss), trimmed for this site.
 *
 * /my-account/ stays the one full account area. On the BuddyBoss profile:
 * - no extra "Logout" tab (BuddyBoss already has its own logout in the profile menu);
 * - no "Membership Report" sub-tab for community members (they can't hold a listing plan).
 *
 * Needs rtcl-buddyboss 1.1.1.1+ (filters `rtcl_bp_show_logout_nav`, `rtcl_bp_listings_subnav_items`);
 * older versions ignore them and keep their tabs. Code only, nothing in the DB.
 *
 * Off switch: add_filter( 'spd_bp_profile_tab_trim', '__return_false' );
 *
 * Also loads assets/css/profile-listings.css on that tab: CL's account layout follows the window
 * width and overflowed the narrower BuddyBoss column; this CSS follows the column width instead.
 * Off switch: add_filter( 'spd_bp_listings_css', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

use SlimmingPlus\Directory\Users\AccountType;

defined( 'ABSPATH' ) || exit;

final class ProfileListingsTab {

	/** Sub-tabs only professionals and staff get. */
	const PROFESSIONAL_ITEMS = [ 'membership_statistic' ];

	/**
	 * @return void
	 */
	public static function init() {
		if ( apply_filters( 'spd_bp_listings_css', true ) ) {
			add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 20 );
		}

		if ( ! apply_filters( 'spd_bp_profile_tab_trim', true ) ) {
			return;
		}
		add_filter( 'rtcl_bp_show_logout_nav', '__return_false', 20 );
		add_filter( 'rtcl_bp_listings_subnav_items', [ __CLASS__, 'subnav_items' ], 20, 3 );
	}

	/**
	 * @param mixed $items             Endpoint => label.
	 * @param int   $displayed_user_id Profile owner.
	 * @param int   $current_user_id   Viewer.
	 *
	 * @return mixed
	 */
	public static function subnav_items( $items, $displayed_user_id = 0, $current_user_id = 0 ) {
		if ( ! is_array( $items ) || AccountType::can_list( absint( $current_user_id ) ) ) {
			return $items;
		}

		return array_diff_key( $items, array_flip( self::PROFESSIONAL_ITEMS ) );
	}

	/**
	 * Layout fixes for CL's account content inside the BuddyBoss profile Listings tab.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! function_exists( 'bp_is_user' ) || ! function_exists( 'bp_is_current_component' )
			|| ! bp_is_user() || ! bp_is_current_component( 'listings' ) ) {
			return;
		}

		$deps = wp_style_is( 'rtcl-public', 'registered' ) ? [ 'rtcl-public' ] : [];
		$file = SPD_PATH . 'assets/css/profile-listings.css';
		$ver  = file_exists( $file ) ? SPD_VERSION . '.' . filemtime( $file ) : SPD_VERSION;
		wp_enqueue_style( 'spd-profile-listings', SPD_URL . 'assets/css/profile-listings.css', $deps, $ver );
	}
}
