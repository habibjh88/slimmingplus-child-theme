<?php
/**
 * "Upgrade your listing" call to action in CL My Account (Phase 3).
 *
 * Shown to a professional who owns at least one listing and has no active paid membership
 * (Store), on the account dashboard and above My listings, plus a "Free listing" line on each
 * row of My listings. The button opens Store's membership checkout. What an upgrade unlocks is
 * read from the default form: the fields CL reports as locked for this user
 * (FBHelper::isFieldLocked(), filled by Store's "Paid membership only" toggle).
 *
 * Display only: it changes no data and handles no request. Staff never see it.
 *
 * Needs: Classified Listing 6.3.3.1+ (field list; without it the card shows a general text),
 * Store 3.2.4.1+ (MembershipFieldGate::user_has_membership(); without it nothing is shown).
 *
 * Off switch: add_filter( 'spd_upgrade_cta', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Plugin;
use SlimmingPlus\Directory\Users\AccountType;

defined( 'ABSPATH' ) || exit;

final class UpgradeCta {

	/** Store helper that tells whether a user has an active membership. */
	const MEMBERSHIP_GATE = '\RtclStore\Controllers\Hooks\MembershipFieldGate';

	/** CL form builder helper. */
	const FB_HELPER = '\Rtcl\Services\FormBuilder\FBHelper';

	/** Listing statuses that count as "has a listing" (CL My listings shows these). */
	const LISTING_STATUSES = [ 'publish', 'pending', 'draft', 'rtcl-expired' ];

	/** @var array<int, array|false> Card data per user for this request. */
	private static $cache = [];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the "Upgrade your listing" call to action is shown in My Account.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_upgrade_cta', true ) ) {
			return;
		}

		add_action( 'rtcl_account_dashboard', [ __CLASS__, 'render_card' ], 5 );
		add_action( 'rtcl_my_account_before_my_listing', [ __CLASS__, 'render_card' ], 5 );
		add_action( 'rtcl_my_listings_meta_lists', [ __CLASS__, 'render_row_note' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ] );
	}

	/**
	 * Card data for a user, or false when no call to action applies.
	 *
	 * @param int $user_id User id.
	 *
	 * @return array|false { url, expired, unlocks[] }
	 */
	public static function data( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return false;
		}
		if ( array_key_exists( $user_id, self::$cache ) ) {
			return self::$cache[ $user_id ];
		}

		self::$cache[ $user_id ] = false;

		if ( ! Plugin::cl_store_active()
			|| ! class_exists( self::MEMBERSHIP_GATE ) || ! method_exists( self::MEMBERSHIP_GATE, 'user_has_membership' )
			|| ! class_exists( '\RtclStore\Helpers\Functions' ) || ! method_exists( '\RtclStore\Helpers\Functions', 'is_membership_enabled' )
			|| ! class_exists( '\Rtcl\Helpers\Link' ) || ! method_exists( '\Rtcl\Helpers\Link', 'get_checkout_endpoint_url' ) ) {
			return false;
		}
		if ( ! \RtclStore\Helpers\Functions::is_membership_enabled() ) {
			return false;
		}
		if ( method_exists( '\Rtcl\Helpers\Functions', 'is_payment_disabled' ) && \Rtcl\Helpers\Functions::is_payment_disabled() ) {
			return false;
		}
		// Only professionals; staff manage listings for others and never buy a plan here.
		if ( ! AccountType::is_professional( $user_id ) || AccountType::is_staff( $user_id ) ) {
			return false;
		}
		if ( call_user_func( [ self::MEMBERSHIP_GATE, 'user_has_membership' ], $user_id ) ) {
			return false;
		}
		if ( ! self::user_has_listing( $user_id ) || ! self::has_membership_package() ) {
			return false;
		}

		$data = [
			'url'     => (string) \Rtcl\Helpers\Link::get_checkout_endpoint_url( 'membership' ),
			'expired' => self::had_membership( $user_id ),
			'unlocks' => self::unlocked_labels( $user_id ),
		];

		/**
		 * Data of the "Upgrade your listing" card; return false to hide it.
		 *
		 * @param array|false $data    { url, expired, unlocks[] } (labels are plain text).
		 * @param int         $user_id User id.
		 */
		$data = apply_filters( 'spd_upgrade_cta_data', $data, $user_id );

		self::$cache[ $user_id ] = is_array( $data ) && ! empty( $data['url'] ) ? $data : false;

		return self::$cache[ $user_id ];
	}

	/**
	 * Print the card (dashboard and My listings).
	 *
	 * @return void
	 */
	public static function render_card() {
		$data = self::data( get_current_user_id() );
		if ( ! $data ) {
			return;
		}

		$file = SPD_PATH . 'templates/upgrade-cta.php';
		if ( is_readable( $file ) ) {
			$args = $data;
			include $file;
		}
	}

	/**
	 * "Free listing · Upgrade" line on a My listings row.
	 *
	 * @param mixed $listing CL listing.
	 *
	 * @return void
	 */
	public static function render_row_note( $listing ) {
		if ( ! is_object( $listing ) || ! method_exists( $listing, 'get_owner_id' ) ) {
			return;
		}
		$user_id = get_current_user_id();
		if ( absint( $listing->get_owner_id() ) !== $user_id ) {
			return;
		}
		$data = self::data( $user_id );
		if ( ! $data ) {
			return;
		}
		wp_enqueue_style( 'spd-upgrade-cta' );
		printf(
			'<li class="spd-upgrade-note"><span class="spd-upgrade-note__plan">%1$s</span> <a href="%2$s">%3$s</a></li>',
			esc_html__( 'Free listing', 'slimming-plus' ),
			esc_url( $data['url'] ),
			esc_html__( 'Upgrade', 'slimming-plus' )
		);
	}

	/**
	 * Register the card CSS; the template enqueues it when it prints.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'spd-upgrade-cta', SPD_URL . 'assets/css/upgrade-cta.css', [], SPD_VERSION );
	}

	/**
	 * Does the user own a listing?
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	private static function user_has_listing( $user_id ) {
		$ids = get_posts(
			[
				'post_type'        => rtcl()->post_type,
				'post_status'      => self::LISTING_STATUSES,
				'author'           => $user_id,
				'fields'           => 'ids',
				'posts_per_page'   => 1,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			]
		);

		return ! empty( $ids );
	}

	/**
	 * Is there a published membership package to buy?
	 *
	 * @return bool
	 */
	private static function has_membership_package() {
		static $has = null;
		if ( null === $has ) {
			$ids = get_posts(
				[
					'post_type'        => 'rtcl_pricing',
					'post_status'      => 'publish',
					'fields'           => 'ids',
					'posts_per_page'   => 1,
					'no_found_rows'    => true,
					'suppress_filters' => true,
					'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						[
							'key'   => 'pricing_type',
							'value' => 'membership',
						],
					],
				]
			);
			$has = ! empty( $ids );
		}

		return $has;
	}

	/**
	 * Did the user have a membership that has now expired?
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	private static function had_membership( $user_id ) {
		if ( ! function_exists( 'rtclStore' ) || ! isset( rtclStore()->factory ) || ! method_exists( rtclStore()->factory, 'get_membership' ) ) {
			return false;
		}
		$membership = rtclStore()->factory->get_membership( $user_id );

		return is_object( $membership ) && method_exists( $membership, 'is_expired' ) && $membership->is_expired();
	}

	/**
	 * Labels of the default form's fields that are locked for this user (what an upgrade opens).
	 *
	 * @param int $user_id User id (the current user; CL checks locks in 'edit' for the current user).
	 *
	 * @return string[] Plain-text labels.
	 */
	private static function unlocked_labels( $user_id ) {
		$helper = self::FB_HELPER;
		if ( get_current_user_id() !== $user_id || ! class_exists( $helper )
			|| ! method_exists( $helper, 'getDefaultForm' ) || ! method_exists( $helper, 'isFieldLocked' ) ) {
			return [];
		}
		if ( method_exists( $helper, 'isEnabled' ) && ! $helper::isEnabled() ) {
			return [];
		}
		$form = $helper::getDefaultForm();
		if ( ! is_object( $form ) || ! method_exists( $form, 'getFields' ) ) {
			return [];
		}

		$labels = [];
		foreach ( (array) $form->getFields() as $field ) {
			if ( ! is_array( $field ) || ! $helper::isFieldLocked( $field, null, 'edit' ) ) {
				continue;
			}
			$label = isset( $field['label'] ) && is_string( $field['label'] ) ? trim( wp_strip_all_tags( $field['label'] ) ) : '';
			if ( '' !== $label ) {
				$labels[] = $label;
			}
		}

		return array_values( array_unique( $labels ) );
	}
}
