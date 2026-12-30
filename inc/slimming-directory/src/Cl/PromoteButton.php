<?php
/**
 * No "Promote" button in My Listings while it leads nowhere.
 *
 * The button opens CL's promotion checkout. Without a single-listing promotion package that page only
 * says "No promotion plan found.". The button stays for a member who still has Featured / Top credits
 * from their package: they spend them on that same page (Store's own check: active membership, credits).
 * It comes back by itself as soon as such a package is published.
 *
 * Display only: the checkout page and its own permission checks are unchanged.
 *
 * Off switch: add_filter( 'spd_hide_promote_button', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Plugin;

defined( 'ABSPATH' ) || exit;

final class PromoteButton {

	const FUNCTIONS = '\Rtcl\Helpers\Functions';

	/** CL's callback on rtcl_my_listing_actions. */
	const BUTTON = [ 'Rtcl\Controllers\Hooks\TemplateHooks', 'my_listing_promotion_button' ];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the Promote button is hidden while there is nothing to promote a listing with.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_hide_promote_button', true ) ) {
			return;
		}
		// Before CL prints the buttons (priority 10), so nothing is looked up on other pages.
		add_action( 'rtcl_my_listing_actions', [ __CLASS__, 'maybe_remove' ], 1 );
	}

	/**
	 * Decided once per page: the answer is the same for every row.
	 *
	 * @return void
	 */
	public static function maybe_remove() {
		remove_action( 'rtcl_my_listing_actions', [ __CLASS__, 'maybe_remove' ], 1 );
		if ( ! self::can_promote() ) {
			remove_action( 'rtcl_my_listing_actions', self::BUTTON );
		}
	}

	/**
	 * Does the promotion page have something to offer the current user?
	 *
	 * @return bool
	 */
	public static function can_promote() {
		$functions = self::FUNCTIONS;
		if ( ! method_exists( $functions, 'get_regular_pricing_options' ) || $functions::get_regular_pricing_options() ) {
			return true;
		}
		if ( ! Plugin::cl_store_active() || ! isset( rtclStore()->factory ) || ! method_exists( rtclStore()->factory, 'get_membership' ) ) {
			return false;
		}
		$membership = rtclStore()->factory->get_membership();

		return is_object( $membership ) && method_exists( $membership, 'is_expired' ) && method_exists( $membership, 'get_promotions' )
			&& ! $membership->is_expired() && ! empty( $membership->get_promotions() );
	}
}
