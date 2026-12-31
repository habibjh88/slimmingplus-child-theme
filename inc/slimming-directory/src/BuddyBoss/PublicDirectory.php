<?php
/**
 * Keep the directory public while the BuddyBoss community is a Private Network (R21).
 *
 * BuddyBoss sends logged-out visitors to the login page on every front-end request
 * unless 'bp_private_network_pre_check' returns true. We return true only when WordPress's
 * parsed main query is a directory page: the listings page, the listing archive, a single
 * listing, a listing category / location / tag archive, the professional registration
 * page, or a setup page marked "public" in data/pages.php (e.g. Partnerships). No URL string matching, so
 * community URLs that merely contain a directory word stay private.
 *
 * The Privacy Policy and Terms pages are always open: visitors must read them before they join.
 *
 * Placeholder decision until the client answers (SlimmingPlus.md section 6): directory public.
 * Turn it off with: add_filter( 'spd_public_directory', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

defined( 'ABSPATH' ) || exit;

final class PublicDirectory {

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'bp_private_network_pre_check', [ __CLASS__, 'allow' ] );
	}

	/**
	 * @param mixed $allow True when another plugin already allowed the request.
	 *
	 * @return mixed
	 */
	public static function allow( $allow ) {
		if ( $allow || is_user_logged_in() ) {
			return $allow;
		}

		if ( self::is_legal_request() ) {
			return true;
		}

		/**
		 * Whether logged-out visitors may see the directory on a Private Network.
		 *
		 * @param bool $public Default true.
		 */
		if ( ! apply_filters( 'spd_public_directory', true ) ) {
			return $allow;
		}

		return self::is_directory_request() ? true : $allow;
	}

	/**
	 * Is the current page open to everybody (directory, Partnerships, legal pages)?
	 *
	 * @return bool
	 */
	public static function is_open_request() {
		return self::is_legal_request() || self::is_directory_request();
	}

	/**
	 * Is the current main query the Privacy Policy or Terms page (LegalPagesStep)?
	 *
	 * @return bool
	 */
	private static function is_legal_request() {
		if ( is_404() || is_feed() || is_search() || self::is_community_request() ) {
			return false;
		}
		$pages = \SlimmingPlus\Directory\Setup\Steps\LegalPagesStep::page_ids();

		return $pages && is_page( $pages );
	}

	/**
	 * BuddyBoss picks its page from the URL path, WordPress from the query string: on a community URL
	 * with "?pagename=listings" both answer, and the community page would be shown. Never open those.
	 *
	 * @return bool
	 */
	public static function is_community_request() {
		return ( function_exists( 'bp_current_component' ) && bp_current_component() )
			|| ( function_exists( 'is_buddypress' ) && is_buddypress() );
	}

	/**
	 * Is the current main query a public directory page?
	 *
	 * @return bool
	 */
	public static function is_directory_request() {
		if ( ! function_exists( 'rtcl' ) || is_404() || is_feed() || is_search() ) {
			return false;
		}
		if ( self::is_community_request() ) {
			return false;
		}
		$cl = rtcl();

		if ( is_singular( $cl->post_type ) || is_post_type_archive( $cl->post_type ) ) {
			return true;
		}

		$taxonomies = array_filter( [ $cl->category, $cl->location, isset( $cl->tag ) ? $cl->tag : '' ] );
		if ( $taxonomies && is_tax( $taxonomies ) ) {
			return true;
		}

		// The professional registration page (Phase 2).
		if ( class_exists( '\SlimmingPlus\Directory\Users\ProfessionalJoin' ) && \SlimmingPlus\Directory\Users\ProfessionalJoin::is_join_page() ) {
			return true;
		}

		// Setup pages marked "public" (Partnerships, Phase 7).
		$public_pages = \SlimmingPlus\Directory\Setup\Steps\PagesStep::public_page_ids();
		if ( $public_pages && is_page( $public_pages ) ) {
			return true;
		}

		// The listings page also serves /listings/listing-category/…/ and /listings/listing-location/…/.
		if ( class_exists( '\Rtcl\Helpers\Functions' ) && method_exists( '\Rtcl\Helpers\Functions', 'get_page_id' ) ) {
			$listings_page = absint( \Rtcl\Helpers\Functions::get_page_id( 'listings' ) );
			if ( $listings_page && is_page( $listings_page ) ) {
				return true;
			}
		}

		return false;
	}
}
