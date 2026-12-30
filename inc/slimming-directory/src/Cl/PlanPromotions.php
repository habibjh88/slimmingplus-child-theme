<?php
/**
 * Featured + Top of a paid plan start by themselves.
 *
 * Store gives the promotions of a membership package (Premium: Featured and Top) as credits the member
 * has to spend under My listings › Promote. Here one credit of each is spent for them, through Store's
 * own Membership::apply_promotion():
 *
 * - when a payment has added its package to the membership (any gateway, or marked as paid by an admin);
 *   an early renewal adds its days to the days left;
 * - when a listing of a member with unused credits goes live later (paid before the listing was approved)
 *   or gets a new owner (approved claim).
 *
 * Only a published listing is promoted. With several, the one that is already promoted is extended;
 * otherwise the credits stay and the member chooses the listing under Promote, as before.
 *
 * Needs Classified Listing Store (rtcl_membership_added / rtcl_membership_updated, apply_promotion());
 * without it nothing happens.
 *
 * Off switch: add_filter( 'spd_auto_plan_promotions', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\Plugin;

defined( 'ABSPATH' ) || exit;

final class PlanPromotions {

	/** Promotion key => meta key of its end date. */
	const PROMOTIONS = [
		'featured' => 'feature_expiry_date',
		'_top'     => '_top_expiry_date',
	];

	/** @var bool Guard: applying a promotion can save the listing. */
	private static $running = false;

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the promotions of a paid plan are applied without the member choosing them.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! Plugin::cl_store_active() || ! apply_filters( 'spd_auto_plan_promotions', true ) ) {
			return;
		}
		add_action( 'rtcl_membership_added', [ __CLASS__, 'on_payment' ], 20, 2 );
		add_action( 'rtcl_membership_updated', [ __CLASS__, 'on_payment' ], 20, 2 );
		// After save_post: the admin edit screen writes the promotion checkboxes there.
		add_action( 'wp_after_insert_post', [ __CLASS__, 'on_listing_saved' ], 20, 4 );
	}

	/**
	 * A paid package was added to a membership.
	 *
	 * @param mixed $membership Store membership.
	 * @param mixed $payment    CL payment.
	 *
	 * @return void
	 */
	public static function on_payment( $membership, $payment = null ) {
		if ( ! is_object( $membership ) || ! method_exists( $membership, 'get_user_id' )
			|| ! is_object( $payment ) || ! method_exists( $payment, 'get_id' ) ) {
			return;
		}
		$paid = get_post_meta( absint( $payment->get_id() ), '_rtcl_membership_promotions', true );
		if ( ! is_array( $paid ) || ! $paid ) {
			return; // A plan without promotions (Enhanced) spends no older credits.
		}
		$user_id    = absint( $membership->get_user_id() );
		$listing_id = self::target( $user_id );
		if ( $listing_id ) {
			self::apply( $user_id, $listing_id, array_intersect( array_keys( self::PROMOTIONS ), array_keys( $paid ) ) );
		}
	}

	/**
	 * A listing went live or changed owner: use credits that are still waiting.
	 *
	 * @param int           $post_id Post id.
	 * @param \WP_Post      $post    Post.
	 * @param bool          $update  Existing post?
	 * @param \WP_Post|null $before  Post before the update.
	 *
	 * @return void
	 */
	public static function on_listing_saved( $post_id, $post, $update = false, $before = null ) {
		if ( self::$running || ! $post instanceof \WP_Post || rtcl()->post_type !== $post->post_type || 'publish' !== $post->post_status ) {
			return;
		}
		if ( $before instanceof \WP_Post && 'publish' === $before->post_status && (int) $before->post_author === (int) $post->post_author ) {
			return;
		}
		$user_id = absint( $post->post_author );
		if ( absint( $post_id ) !== self::target( $user_id ) ) {
			return;
		}
		// Not one that already runs: approving an edit must not spend another credit.
		$keys = array_filter(
			array_keys( self::PROMOTIONS ),
			static function ( $key ) use ( $post_id ) {
				return ! self::is_running( $post_id, $key );
			}
		);
		self::apply( $user_id, absint( $post_id ), $keys );
	}

	/**
	 * The listing to promote: the only published one, or the only published one already promoted.
	 *
	 * @param int $user_id Owner.
	 *
	 * @return int Listing id, 0 when the member has to choose (or has none).
	 */
	private static function target( $user_id ) {
		if ( ! $user_id ) {
			return 0;
		}
		$ids = array_map(
			'absint',
			get_posts(
				[
					'post_type'        => rtcl()->post_type,
					'post_status'      => 'publish',
					'author'           => $user_id,
					'fields'           => 'ids',
					'posts_per_page'   => 50,
					'no_found_rows'    => true,
					'suppress_filters' => true,
				]
			)
		);
		if ( count( $ids ) > 1 ) {
			$ids = array_values(
				array_filter(
					$ids,
					static function ( $id ) {
						return self::is_running( $id, 'featured' ) || self::is_running( $id, '_top' );
					}
				)
			);
		}

		return 1 === count( $ids ) ? $ids[0] : 0;
	}

	/**
	 * @param int    $listing_id Listing.
	 * @param string $key        Promotion key.
	 *
	 * @return bool
	 */
	private static function is_running( $listing_id, $key ) {
		if ( ! get_post_meta( $listing_id, $key, true ) ) {
			return false;
		}
		$until = (string) get_post_meta( $listing_id, self::PROMOTIONS[ $key ], true );

		return '' === $until || $until > current_time( 'mysql' ); // Without an end date: set by an admin.
	}

	/**
	 * Spend one credit of each promotion on a listing.
	 *
	 * @param int      $user_id    Member.
	 * @param int      $listing_id Their published listing.
	 * @param string[] $keys       Promotion keys.
	 *
	 * @return void
	 */
	private static function apply( $user_id, $listing_id, array $keys ) {
		if ( self::$running || ! $keys || ! isset( rtclStore()->factory ) || ! method_exists( rtclStore()->factory, 'get_membership' ) ) {
			return;
		}
		// Read again: the object passed to the hook was loaded before its new credits were saved.
		$membership = rtclStore()->factory->get_membership( $user_id );
		if ( ! is_object( $membership ) || ! method_exists( $membership, 'apply_promotion' ) || ! method_exists( $membership, 'get_promotions' )
			|| ! method_exists( $membership, 'is_expired' ) || $membership->is_expired() ) {
			return;
		}
		$credits = $membership->get_promotions();
		$keys    = array_values( array_intersect( $keys, array_keys( is_array( $credits ) ? $credits : [] ) ) );
		if ( ! $keys ) {
			return;
		}

		self::$running = true;
		try {
			$membership->apply_promotion(
				[
					'promotions' => $keys,
					'listing_id' => $listing_id,
				],
				new \WP_Error()
			);
		} catch ( \Throwable $e ) {
			// The payment itself must go through; unused credits stay available under Promote.
			error_log( 'Slimming Plus: plan promotions not applied to listing ' . $listing_id . ': ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		} finally {
			self::$running = false;
		}
	}
}
