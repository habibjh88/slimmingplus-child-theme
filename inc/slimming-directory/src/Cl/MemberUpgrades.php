<?php
/**
 * No packages, upgrades or advertising for community members (client, 2026-12-31).
 *
 * A community member can't have a listing, so a package is of no use to them. They get:
 * - on /my-account/: the "Become a professional" panel in place of the Membership box;
 * - on the checkout page: the same panel in place of the packages. Receipts of earlier payments stay open;
 * - on the server: every order is refused (form, AJAX; the mobile API route is in Users\ListingAccess).
 *
 * Off switch: add_filter( 'spd_member_no_upgrades', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Users\AccountType;

defined( 'ABSPATH' ) || exit;

final class MemberUpgrades {

	/** Store's callback that prints the Membership box. */
	const MEMBERSHIP_BOX = [ 'RtclStore\Controllers\Hooks\TemplateHooks', 'membership_statistic_report' ];

	/** Checkout screens about a payment that was already made. */
	const RECEIPTS = [ 'payment-receipt', 'payment-failure' ];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether community members are kept away from packages and upgrades.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_member_no_upgrades', true ) ) {
			return;
		}
		add_filter( 'rtcl_checkout_validation_errors', [ __CLASS__, 'refuse_order' ], PHP_INT_MAX ); // Last: nothing can clear it.
		add_filter( 'pre_do_shortcode_tag', [ __CLASS__, 'checkout_page' ], 10, 2 );
		add_action( 'rtcl_account_dashboard_report', [ __CLASS__, 'dashboard' ], 1 );
	}

	/**
	 * Is the current user somebody who can't use a package?
	 *
	 * @return bool
	 */
	private static function applies() {
		return is_user_logged_in() && ! AccountType::can_list();
	}

	/**
	 * @return string Plain text.
	 */
	public static function message() {
		return __( 'Packages are for professional accounts. Become a professional first, then choose a package.', 'slimming-plus' );
	}

	/**
	 * Stop an order before Classified Listing saves it (checkout form and AJAX).
	 *
	 * @param mixed $errors WP_Error from CL.
	 *
	 * @return mixed
	 */
	public static function refuse_order( $errors ) {
		if ( AccountType::can_list() ) {
			return $errors;
		}
		// One clear reason, in place of the messages of CL's own checks.
		return new \WP_Error( 'spd_not_professional', esc_html( self::message() ) );
	}

	/**
	 * Checkout page of a community member: the panel in place of the packages.
	 *
	 * @param mixed  $output Output so far, false to run the shortcode.
	 * @param string $tag    Shortcode name.
	 *
	 * @return mixed
	 */
	public static function checkout_page( $output, $tag ) {
		/** This filter is documented in Classified Listing (app/Controllers/Shortcodes.php) */
		if ( false !== $output || apply_filters( 'rtcl_checkout_shortcode_tag', 'rtcl_checkout' ) !== $tag || ! self::applies() ) {
			return $output;
		}
		global $wp;
		if ( isset( $wp->query_vars ) && array_intersect( self::RECEIPTS, array_keys( (array) $wp->query_vars ) ) ) {
			return $output;
		}
		$card = EmptyListings::become_card( get_current_user_id() );

		return '' !== $card ? $card : '<p>' . esc_html( self::message() ) . '</p>';
	}

	/**
	 * Dashboard of a community member: the panel in place of the Membership box.
	 *
	 * @return void
	 */
	public static function dashboard() {
		if ( ! self::applies() ) {
			return;
		}
		remove_action( 'rtcl_account_dashboard_report', self::MEMBERSHIP_BOX, 10 );
		echo EmptyListings::become_card( get_current_user_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in templates/become-professional.php.
	}
}
