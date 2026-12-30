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
 * Other members see the professional's public listing cards on that tab, not the owner's management
 * table (upgrade prompt, status filters, analytics button). They get no Listings tab at all when the
 * member has no published listing, or is directory staff (pre-filled listings are not theirs).
 * Off switch: add_filter( 'spd_bp_member_listings', '__return_false' );
 *
 * On their own profile, members get a last sub-tab "Find a professional" that opens the public directory.
 * Off switch: add_filter( 'spd_bp_directory_link', '__return_false' );
 *
 * The tab is the first one and opens by default on /members/<name>/ (client, 2026-12-30). When the viewer
 * gets no Listings tab on that profile, BuddyBoss' own default (Profile) stays.
 * Off switch: add_filter( 'spd_bp_listings_default_tab', '__return_false' );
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

		if ( apply_filters( 'spd_bp_member_listings', true ) ) {
			add_filter( 'rtcl_get_template', [ __CLASS__, 'member_template' ], 20, 2 );
			// After rtcl-buddyboss adds its tab (priority 100).
			add_action( 'bp_setup_nav', [ __CLASS__, 'hide_empty_tab' ], 110 );
		}

		if ( apply_filters( 'spd_bp_directory_link', true ) ) {
			// After rtcl-buddyboss adds its tab (priority 100).
			add_action( 'bp_setup_nav', [ __CLASS__, 'directory_link' ], 110 );
		}

		if ( apply_filters( 'spd_bp_listings_default_tab', true ) ) {
			add_filter( 'bp_member_default_component', [ __CLASS__, 'default_tab' ], 20 );
			add_action( 'bp_setup_nav', [ __CLASS__, 'first_tab' ], 120 );
			add_filter( 'get_pagenum_link', [ __CLASS__, 'page_link' ] );
		}

		if ( ! apply_filters( 'spd_bp_profile_tab_trim', true ) ) {
			return;
		}
		add_filter( 'rtcl_bp_show_logout_nav', '__return_false', 20 );
		add_filter( 'rtcl_bp_listings_subnav_items', [ __CLASS__, 'subnav_items' ], 20, 3 );
	}

	/**
	 * Open a profile on its Listings tab. Runs before BuddyBoss builds the tabs, so it checks the same
	 * conditions as hide_empty_tab() instead of looking for the tab.
	 *
	 * @param mixed $component Default tab slug.
	 *
	 * @return mixed
	 */
	public static function default_tab( $component ) {
		// rtcl-buddyboss adds the tab; without it the profile would open on nothing.
		if ( ! function_exists( 'RtclBBoss' ) || ! function_exists( 'bp_displayed_user_id' ) || ! bp_displayed_user_id() ) {
			return $component;
		}
		// Hidden by the admin in BuddyBoss' profile navigation settings.
		$hidden = function_exists( 'bp_nouveau_get_appearance_settings' ) ? bp_nouveau_get_appearance_settings( 'user_nav_hide' ) : [];
		if ( is_array( $hidden ) && in_array( 'listings', $hidden, true ) ) {
			return $component;
		}

		return self::is_tab_empty() ? $component : 'listings';
	}

	/**
	 * Listings as the first tab, so the open tab is not hidden in the "more" menu. A tab order that
	 * includes Listings, saved in BuddyBoss' settings, still wins.
	 *
	 * @return void
	 */
	public static function first_tab() {
		$nav = function_exists( 'buddypress' ) && isset( buddypress()->members->nav ) ? buddypress()->members->nav : null;
		if ( $nav && $nav->get_primary( [ 'slug' => 'listings' ], false ) ) {
			$nav->edit_nav( [ 'position' => 1 ], 'listings' );
		}
	}

	/**
	 * Page links on the bare profile address: /members/<name>/page/2/ does not exist, the tab's own does.
	 *
	 * @param string $link Page link.
	 *
	 * @return string
	 */
	public static function page_link( $link ) {
		if ( ! is_string( $link ) || ! function_exists( 'bp_is_user' ) || ! bp_is_user() || ! bp_is_current_component( 'listings' ) ) {
			return $link;
		}
		$root = bp_displayed_user_domain();

		return 0 === strpos( $link, $root . 'page/' ) ? $root . 'listings/' . substr( $link, strlen( $root ) ) : $link;
	}

	/**
	 * "Find a professional" as the last sub-tab: a plain link to the public directory.
	 *
	 * @return void
	 */
	public static function directory_link() {
		if ( ! function_exists( 'bp_core_new_subnav_item' ) || ! function_exists( 'bp_is_my_profile' ) || ! bp_is_my_profile()
			|| ! buddypress()->members->nav->get_primary( [ 'slug' => 'listings' ], false ) ) {
			return;
		}
		$url = SingleLogin::directory_url();
		if ( '' === $url ) {
			return;
		}
		bp_core_new_subnav_item(
			[
				'name'            => __( 'Find a professional', 'slimming-plus' ),
				'slug'            => SingleLogin::DIRECTORY_ITEM,
				'parent_url'      => bp_displayed_user_domain() . 'listings/',
				'parent_slug'     => 'listings',
				'link'            => $url,
				'position'        => 999,
				'user_has_access' => true,
				'screen_function' => [ __CLASS__, 'directory_redirect' ],
			]
		);
	}

	/**
	 * Someone opened the sub-tab's own address: send them to the directory.
	 *
	 * @return void
	 */
	public static function directory_redirect() {
		$url = SingleLogin::directory_url();
		wp_safe_redirect( '' !== $url ? $url : home_url( '/' ) );
		exit;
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
	 * Is an ordinary member (not staff) looking at someone else's profile?
	 *
	 * @return bool
	 */
	private static function is_other_member_view() {
		if ( ! function_exists( 'bp_is_user' ) || ! function_exists( 'bp_displayed_user_id' ) || ! bp_is_user() ) {
			return false;
		}
		$viewer = get_current_user_id();

		return absint( bp_displayed_user_id() ) !== $viewer && ! AccountType::is_staff( $viewer );
	}

	/**
	 * Public cards instead of CL's "My listings" management table. The query is already limited to the
	 * profile owner's published listings by rtcl-buddyboss 1.1.1.1+ (`rtcl_my_listings_args`).
	 *
	 * @param string $located       Located template file.
	 * @param string $template_name Template name without ".php".
	 *
	 * @return string
	 */
	public static function member_template( $located, $template_name = '' ) {
		if ( 'myaccount/my-listings' !== $template_name || ! self::is_other_member_view() ) {
			return $located;
		}
		$file = SPD_PATH . 'templates/profile/member-listings.php';

		return is_readable( $file ) ? $file : $located;
	}

	/**
	 * No Listings tab for other members when there is nothing of this member to show.
	 *
	 * @return void
	 */
	public static function hide_empty_tab() {
		if ( function_exists( 'bp_core_remove_nav_item' ) && self::is_tab_empty() ) {
			bp_core_remove_nav_item( 'listings' );
		}
	}

	/**
	 * Is there nothing of this member that the viewer may see on the Listings tab?
	 *
	 * @return bool
	 */
	private static function is_tab_empty() {
		if ( ! self::is_other_member_view() ) {
			return false;
		}
		$owner = absint( bp_displayed_user_id() );

		return AccountType::is_staff( $owner ) || ! self::has_published_listing( $owner );
	}

	/**
	 * @param int $user_id Listing owner.
	 *
	 * @return bool
	 */
	private static function has_published_listing( $user_id ) {
		if ( ! $user_id || ! function_exists( 'rtcl' ) ) {
			return false;
		}

		return (bool) get_posts(
			[
				'post_type'              => rtcl()->post_type,
				'post_status'            => 'publish',
				'author'                 => $user_id,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			]
		);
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
