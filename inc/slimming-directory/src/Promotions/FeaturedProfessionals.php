<?php
/**
 * Who appears in the "Featured professionals" panel (our suggestion to the client, 2026-12-31, question 4):
 *
 * - professionals with an active paid plan, Premium first, then Enhanced;
 * - listings an admin marked as Featured by hand count as Enhanced here.
 *
 * Everybody gets a turn: the order within each group is random per page view, and one place stays free
 * for the second group, so Premium never pushes Enhanced out completely.
 *
 * The list of ids is kept for 10 minutes and renewed when a listing or a membership changes.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Promotions;

use SlimmingPlus\Directory\Cl\ProfilePage;
use SlimmingPlus\Directory\Cl\VerifiedBadge;
use SlimmingPlus\Directory\Plugin;
use SlimmingPlus\Directory\Setup\Steps\PricingStep;

defined( 'ABSPATH' ) || exit;

final class FeaturedProfessionals {

	const CACHE     = 'spd_featured_pool';
	const CACHE_TTL = 600;

	/** At most this many paying members are looked up. */
	const MAX_MEMBERS = 1000;

	/** @var array{0:int[], 1:int[]}|null Shuffled ids for this page view. */
	private static $pool = null;

	/**
	 * @return void
	 */
	public static function init() {
		$type = rtcl()->post_type;
		foreach ( [ 'save_post_' . $type, 'rtcl_membership_added', 'rtcl_membership_updated', 'deleted_user' ] as $hook ) {
			add_action( $hook, [ __CLASS__, 'flush' ], 99, 0 );
		}
		add_action( 'transition_post_status', [ __CLASS__, 'on_status' ], 10, 3 );
		foreach ( [ 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ] as $hook ) {
			add_action( $hook, [ __CLASS__, 'on_meta' ], 10, 3 );
		}
	}

	/**
	 * @return void
	 */
	public static function flush() {
		self::$pool = null;
		delete_transient( self::CACHE );
	}

	/**
	 * @param string   $new_status New status.
	 * @param string   $old_status Old status.
	 * @param \WP_Post $post       Post.
	 *
	 * @return void
	 */
	public static function on_status( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && $post instanceof \WP_Post && rtcl()->post_type === $post->post_type ) {
			self::flush();
		}
	}

	/**
	 * The Featured mark was set or removed.
	 *
	 * @param mixed  $meta_id  Meta id(s).
	 * @param int    $post_id  Post.
	 * @param string $meta_key Key.
	 *
	 * @return void
	 */
	public static function on_meta( $meta_id, $post_id, $meta_key ) {
		if ( 'featured' === $meta_key ) {
			self::flush();
		}
	}

	/**
	 * Listings for one panel.
	 *
	 * @param int $count How many.
	 *
	 * @return int[] Listing ids, Premium first.
	 */
	public static function pick( $count ) {
		if ( null === self::$pool ) {
			self::$pool = self::ids();
			shuffle( self::$pool[0] );
			shuffle( self::$pool[1] );
		}
		list( $first, $second ) = self::$pool;

		$count  = max( 1, absint( $count ) );
		$take   = $count > 1 && $second ? $count - 1 : $count;
		$picked = array_slice( $first, 0, $take );

		return array_merge( $picked, array_slice( $second, 0, $count - count( $picked ) ) );
	}

	/**
	 * @return array{0:int[], 1:int[]} Premium listings, other promoted listings.
	 */
	private static function ids() {
		$saved = get_transient( self::CACHE );
		if ( is_array( $saved ) && isset( $saved[0], $saved[1] ) && is_array( $saved[0] ) && is_array( $saved[1] ) ) {
			return [ array_map( 'absint', $saved[0] ), array_map( 'absint', $saved[1] ) ];
		}

		list( $premium, $paid ) = self::members();

		$first  = $premium ? self::listings( [ 'author__in' => $premium ] ) : [];
		$second = $paid ? self::listings( [ 'author__in' => $paid ] ) : [];
		$marked = self::listings(
			[
				'meta_key'   => 'featured', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- cached.
				'meta_value' => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			]
		);
		$pool   = [ $first, array_values( array_diff( array_unique( array_merge( $second, $marked ) ), $first ) ) ];
		set_transient( self::CACHE, $pool, self::CACHE_TTL );

		return $pool;
	}

	/**
	 * @param array $query Extra query arguments.
	 *
	 * @return int[] Published listings.
	 */
	private static function listings( array $query ) {
		return array_map(
			'intval',
			get_posts(
				$query + [
					'post_type'        => rtcl()->post_type,
					'post_status'      => 'publish',
					'posts_per_page'   => 500,
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => true,
				]
			)
		);
	}

	/**
	 * Members with an active paid plan.
	 *
	 * @return array{0:int[], 1:int[]} User ids: with Premium, with another plan.
	 */
	private static function members() {
		global $wpdb;
		$out   = [ [], [] ];
		$table = $wpdb->prefix . 'rtcl_membership';
		if ( ! Plugin::cl_store_active() || $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $out;
		}
		$users   = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT user_id FROM %i WHERE expiry_date > %s ORDER BY user_id DESC LIMIT %d', $table, current_time( 'mysql' ), self::MAX_MEMBERS ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$package = PricingStep::find( 'premium' );
		$factory = rtclStore()->factory ?? null;
		foreach ( array_filter( array_map( 'absint', $users ) ) as $user_id ) {
			$open = [];
			if ( $package && is_object( $factory ) && method_exists( $factory, 'get_membership' ) ) {
				$membership = $factory->get_membership( $user_id );
				$open       = is_object( $membership ) && method_exists( $membership, 'get_open_pricing_ids' ) ? $membership->get_open_pricing_ids() : [];
			}
			$out[ in_array( $package, array_map( 'absint', (array) $open ), true ) ? 0 : 1 ][] = $user_id;
		}

		return $out;
	}

	/**
	 * What the panel shows of a listing.
	 *
	 * @param int $listing_id Listing.
	 *
	 * @return array{name:string, url:string, photo:string, initials:string, profession:string, place:string, verified:bool}|null
	 */
	public static function card( $listing_id ) {
		$listing_id = absint( $listing_id );
		if ( 'publish' !== get_post_status( $listing_id ) || ! isset( rtcl()->factory ) || ! method_exists( rtcl()->factory, 'get_listing' ) ) {
			return null;
		}
		$listing = rtcl()->factory->get_listing( $listing_id );
		if ( ! is_object( $listing ) ) {
			return null;
		}
		$name  = wp_specialchars_decode( wp_strip_all_tags( (string) get_the_title( $listing_id ) ), ENT_QUOTES );
		$image = has_post_thumbnail( $listing_id ) ? (int) get_post_thumbnail_id( $listing_id ) : 0;
		if ( ! $image && method_exists( $listing, 'get_images' ) ) {
			$images = $listing->get_images();
			$one    = is_array( $images ) ? reset( $images ) : null;
			$image  = is_object( $one ) && isset( $one->ID ) ? (int) $one->ID : 0;
		}
		$term  = self::deepest( method_exists( $listing, 'get_categories' ) ? $listing->get_categories() : [] );
		$place = '';
		if ( method_exists( $listing, 'get_locations' ) && ( ! method_exists( $listing, 'can_show_location' ) || $listing->can_show_location() ) ) {
			$last  = self::deepest( $listing->get_locations() );
			$place = $last ? wp_specialchars_decode( $last->name, ENT_QUOTES ) : '';
		}

		return [
			'name'       => $name,
			'url'        => (string) get_permalink( $listing_id ),
			'photo'      => $image ? (string) wp_get_attachment_image( $image, 'thumbnail', false, [ 'alt' => '', 'loading' => 'lazy', 'class' => 'spd-pros__img' ] ) : '',
			'initials'   => ProfilePage::initials( $name ),
			'profession' => $term ? wp_specialchars_decode( $term->name, ENT_QUOTES ) : '',
			'place'      => $place,
			'verified'   => VerifiedBadge::is_verified( $listing_id ),
		];
	}

	/**
	 * The most specific term: the profession, not its main category; the town, not the country.
	 *
	 * @param mixed $terms Terms of a listing.
	 *
	 * @return \WP_Term|null
	 */
	private static function deepest( $terms ) {
		$best  = null;
		$depth = -1;
		foreach ( is_array( $terms ) ? $terms : [] as $term ) {
			if ( $term instanceof \WP_Term ) {
				$level = count( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) );
				if ( $level > $depth ) {
					$best  = $term;
					$depth = $level;
				}
			}
		}

		return $best;
	}
}
