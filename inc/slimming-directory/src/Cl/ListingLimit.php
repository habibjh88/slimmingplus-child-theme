<?php
/**
 * Card on the listing form page for a professional who has no listing left to post.
 *
 * Store stops the form there and CL prints a red bar on an otherwise empty page. This card says why
 * and offers the next step: edit the existing listing and / or see the packages. The form stays
 * closed: Store's error is still what stops it, only CL's red bar for it is not printed.
 *
 * Shown only when Store's "nothing left" message is the one and only error. Community members, staff,
 * AJAX and REST requests keep the plain message.
 *
 * Display only: no request input is used, it changes no data and handles no request.
 *
 * Off switch: add_filter( 'spd_listing_limit_card', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

final class ListingLimit {

	const FUNCTIONS = '\Rtcl\Helpers\Functions';

	/** Store's filters on its "nothing left" messages => reason. */
	const REASONS = [
		'rtcl_remaining_free_ads_error_text'       => 'free',
		'rtcl_remaining_ads_error_text'            => 'plan',
		'rtcl_membership_buy_membership_error_text' => 'none',
	];

	/** @var string Reason Store gave in this request, or ''. */
	private static $reason = '';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether a professional without a listing left gets a card instead of the red bar.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_listing_limit_card', true ) ) {
			return;
		}
		foreach ( array_keys( self::REASONS ) as $filter ) {
			add_filter( $filter, [ __CLASS__, 'note_reason' ], PHP_INT_MAX );
		}
		// After Store's own check (priority 10).
		add_action( 'rtcl_before_add_edit_listing_before_category_condition', [ __CLASS__, 'render' ], 100 );
	}

	/**
	 * Remember which message Store used. The text itself is not changed.
	 *
	 * @param mixed $text Message.
	 *
	 * @return mixed
	 */
	public static function note_reason( $text ) {
		$reasons      = self::REASONS;
		self::$reason = $reasons[ current_filter() ] ?? '';

		return $text;
	}

	/**
	 * @param mixed $post_id Listing being edited, 0 for a new one.
	 *
	 * @return void
	 */
	public static function render( $post_id = 0 ) {
		$reason       = self::$reason;
		self::$reason = '';
		if ( '' === $reason || $post_id || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$functions = self::FUNCTIONS;
		if ( ! method_exists( $functions, 'notice_count' ) || 1 !== (int) $functions::notice_count( 'error' ) ) {
			return;
		}
		$user_id = get_current_user_id();
		if ( ! $user_id || AccountType::is_staff( $user_id ) || ! AccountType::is_professional( $user_id ) ) {
			return;
		}

		$own      = self::own_listing_link( $user_id );
		$packages = self::packages_url();
		if ( '' === $own['url'] && '' === $packages ) {
			return; // No next step to offer: keep CL's message.
		}

		// CL prints the notices right after this action and stops: leave out the red bar this one time.
		add_filter( 'rtcl_notice_types', [ __CLASS__, 'skip_error_bar' ], PHP_INT_MAX );

		$upgrade = 'plan' !== $reason && '' !== $packages ? UpgradeCta::data( $user_id ) : false;
		UpgradeCta::register_assets(); // Same card design; also there when the upgrade card is switched off.
		wp_enqueue_style( 'spd-upgrade-cta' );
		load_template(
			SPD_PATH . 'templates/listing-limit.php',
			false,
			[
				'reason'   => $reason,
				'own'      => $own,
				'packages' => $packages,
				'unlocks'  => is_array( $upgrade ) && ! empty( $upgrade['unlocks'] ) ? (array) $upgrade['unlocks'] : [],
			]
		);
	}

	/**
	 * Drop the error type from the next print_notices() call only (CL still clears the notice there).
	 *
	 * @param mixed $types Notice types.
	 *
	 * @return mixed
	 */
	public static function skip_error_bar( $types ) {
		remove_filter( 'rtcl_notice_types', [ __CLASS__, 'skip_error_bar' ], PHP_INT_MAX );

		return is_array( $types ) ? array_diff( $types, [ 'error' ] ) : $types;
	}

	/**
	 * Edit link of the user's only listing, or their listings page when they have more.
	 *
	 * @param int $user_id Current user.
	 *
	 * @return array { url, count } (url '' without a listing they can edit)
	 */
	private static function own_listing_link( $user_id ) {
		$ids   = get_posts(
			[
				'post_type'        => rtcl()->post_type,
				'post_status'      => UpgradeCta::LISTING_STATUSES,
				'author'           => $user_id,
				'fields'           => 'ids',
				'posts_per_page'   => 2,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			]
		);
		$count = count( $ids );
		$url   = '';
		if ( 1 === $count ) {
			$functions = self::FUNCTIONS;
			if ( method_exists( '\Rtcl\Helpers\Link', 'get_listing_edit_page_link' ) && method_exists( $functions, 'current_user_can' )
				&& $functions::current_user_can( 'edit_' . rtcl()->post_type, $ids[0] ) ) {
				$url = (string) \Rtcl\Helpers\Link::get_listing_edit_page_link( $ids[0] );
			}
		} elseif ( $count ) {
			$url = ProfessionalJoin::listing_links()['my_listings'];
		}

		return [
			'url'   => $url,
			'count' => $count,
		];
	}

	/**
	 * Membership packages page, or '' when nothing can be bought.
	 *
	 * @return string
	 */
	private static function packages_url() {
		$functions = self::FUNCTIONS;
		if ( ! method_exists( '\Rtcl\Helpers\Link', 'get_checkout_endpoint_url' )
			|| ( method_exists( $functions, 'is_payment_disabled' ) && $functions::is_payment_disabled() ) ) {
			return '';
		}

		return (string) \Rtcl\Helpers\Link::get_checkout_endpoint_url( 'membership' );
	}
}
