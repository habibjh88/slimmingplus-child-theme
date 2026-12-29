<?php
/**
 * "Create your listing" card on an empty My Listings page (/my-account/ and the BuddyBoss profile tab).
 *
 * Shown to a professional who looks at their own list and owns no listing at all. A filter or search
 * without results does not count as empty. The card takes the place of CL's search form and
 * "No listing found." text. Community members, staff and other people's lists are unchanged.
 *
 * Display only: it changes no data and handles no request.
 *
 * Off switch: add_filter( 'spd_empty_listings_card', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

final class EmptyListings {

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether a professional without a listing gets a "Create your listing" card on My Listings.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_empty_listings_card', true ) ) {
			return;
		}
		add_action( 'rtcl_my_account_after_my_listing', [ __CLASS__, 'render' ] );
	}

	/**
	 * @param mixed $query CL's My Listings query.
	 *
	 * @return void
	 */
	public static function render( $query = null ) {
		$user_id = get_current_user_id();
		// The author check keeps the card off other people's lists and Store's "Listing for store" view.
		if ( ! $user_id || ! $query instanceof \WP_Query || $query->post_count || absint( $query->get( 'author' ) ) !== $user_id ) {
			return;
		}
		if ( ! AccountType::is_professional( $user_id ) || AccountType::is_staff( $user_id )
			|| ! AccountType::can_list( $user_id ) || UpgradeCta::user_has_listing( $user_id ) ) {
			return;
		}
		$links = ProfessionalJoin::listing_links();
		if ( '' === $links['form'] ) {
			return;
		}

		UpgradeCta::register_assets(); // Same card design; also there when the upgrade card is switched off.
		wp_enqueue_style( 'spd-upgrade-cta' );
		load_template(
			SPD_PATH . 'templates/empty-listings.php',
			false,
			[
				'form'     => $links['form'],
				'listings' => $links['listings'],
			]
		);
	}
}
