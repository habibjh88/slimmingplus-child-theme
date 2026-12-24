<?php
/**
 * Setup step: pricing packages (data/pricing.php) as CL Store membership plans, and
 * "Category sponsorship" plans (Store 3.2.4.1+, `RtclStore\Sponsorship\Sponsorship`).
 *
 * A package is matched by its setup key (post meta). A missing package is created once;
 * an existing one is never changed, and one an admin deleted is not created again. Only a description
 * that is still an earlier setup text ("replaces") gets the current text.
 *
 * Packages are written with wp_insert_post() + post meta outside an admin POST, so CL/Pro/Store
 * save_post handlers (which read $_POST) do nothing.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class PricingStep extends Step {

	/** Post meta holding the setup key of a package created by this step. */
	const META_KEY = '_spd_package_key';

	/** Option: setup key => post id of every package this step created. */
	const OPTION_CREATED = 'spd_setup_packages';

	const OPTIONS_CLASS = '\Rtcl\Resources\Options';

	/** Store's category sponsorship feature (Store 3.2.4.1+). */
	const SPONSORSHIP_CLASS = '\RtclStore\Sponsorship\Sponsorship';

	/** Package types this step writes. */
	const TYPES = [ 'membership', 'sponsorship' ];

	const MAX_TITLE  = 100;
	const MAX_DESC   = 1000;
	const MAX_DAYS   = 3650;
	const MAX_COUNT  = 1000;
	const MAX_PRICE  = 100000;

	/**
	 * @return string
	 */
	public function id() {
		return 'pricing';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Pricing packages (membership)', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		if ( ! function_exists( 'rtcl' ) || ! post_type_exists( 'rtcl_pricing' ) || ! class_exists( self::OPTIONS_CLASS )
			|| ! method_exists( self::OPTIONS_CLASS, 'get_pricing_types' ) || ! method_exists( self::OPTIONS_CLASS, 'get_listing_promotions' ) ) {
			return __( 'Activate Classified Listing first.', 'slimming-plus' );
		}
		if ( ! function_exists( 'rtclStore' ) || ! array_key_exists( 'membership', (array) call_user_func( [ self::OPTIONS_CLASS, 'get_pricing_types' ] ) ) ) {
			return __( 'Activate Classified Listing Store (membership) first.', 'slimming-plus' );
		}

		return '';
	}

	/**
	 * @return array
	 */
	public function plan() {
		return $this->process( false );
	}

	/**
	 * @return array
	 */
	public function run() {
		return $this->process( true );
	}

	/**
	 * @param bool $write Create (true) or dry run (false).
	 *
	 * @return array
	 */
	private function process( $write ) {
		$rows    = [];
		$created = get_option( self::OPTION_CREATED, [] );
		$created = is_array( $created ) ? $created : [];
		$seen    = [];

		foreach ( $this->data( 'pricing' ) as $raw ) {
			$def = $this->validate( $raw );
			if ( is_string( $def ) ) {
				$rows[] = $this->row( self::SKIP, __( 'Invalid package', 'slimming-plus' ), $def );
				continue;
			}
			if ( isset( $seen[ $def['key'] ] ) ) {
				continue;
			}
			$seen[ $def['key'] ] = true;
			/* translators: %s: package title */
			$label = sprintf( __( 'Package: %s', 'slimming-plus' ), $def['title'] );

			if ( 'sponsorship' === $def['type'] && ! $this->sponsorship_available() ) {
				$rows[] = $this->row( self::SKIP, $label, __( 'Needs Category Sponsorship switched on in Classified Listing Store (3.2.4.1+).', 'slimming-plus' ) );
				continue;
			}

			$existing_id = self::find( $def['key'] );
			if ( $existing_id ) {
				$current = trim( (string) get_post_meta( $existing_id, 'description', true ) );
				if ( $current !== $def['description'] && in_array( $current, $def['replaces'], true ) ) {
					if ( $write ) {
						update_post_meta( $existing_id, 'description', wp_slash( $def['description'] ) );
					}
					$rows[] = $this->row( self::UPDATE, $label, __( 'New description (the old one was the setup text).', 'slimming-plus' ) );
					continue;
				}
				$rows[] = $this->row( self::OK, $label, __( 'Exists; left as it is (edit it in Listings → Pricing).', 'slimming-plus' ) );
				continue;
			}
			if ( isset( $created[ $def['key'] ] ) ) {
				$rows[] = $this->row( self::KEEP, $label, __( 'Deleted by an admin; not created again.', 'slimming-plus' ) );
				continue;
			}

			$detail = $this->summary( $def );
			if ( $write ) {
				$post_id = $this->create( $def );
				if ( is_wp_error( $post_id ) || ! $post_id ) {
					$rows[] = $this->row( self::ERROR, $label, __( 'The package could not be saved.', 'slimming-plus' ) );
					continue;
				}
				$created[ $def['key'] ] = (int) $post_id;
				update_option( self::OPTION_CREATED, $created, false );
			}
			$rows[] = $this->row( self::CREATE, $label, $detail );
		}

		return $rows;
	}

	/**
	 * Find a package by setup key, in any status except trash/auto-draft.
	 * A trashed package counts as deleted by the admin.
	 *
	 * @param string $key Setup key.
	 *
	 * @return int Post id or 0.
	 */
	public static function find( $key ) {
		$ids = get_posts(
			[
				'post_type'        => 'rtcl_pricing',
				'post_status'      => [ 'publish', 'draft', 'pending', 'private', 'future' ],
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					[
						'key'   => self::META_KEY,
						'value' => $key,
					],
				],
			]
		);

		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Create one package with the same meta CL / Store's pricing screen saves.
	 *
	 * @param array $def Validated package.
	 *
	 * @return int|\WP_Error
	 */
	private function create( array $def ) {
		$meta = [
			self::META_KEY => $def['key'],
			'pricing_type' => $def['type'],
			'price'        => $def['price'],
			'visible'      => $def['days'],
			'description'  => $def['description'],
		];
		// Sponsorship plans: price + days (sponsorship length) only.
		if ( 'membership' === $def['type'] ) {
			$meta['regular_ads'] = $def['regular_ads'];
		}
		if ( 'membership' === $def['type'] && $def['image_count'] > 0 ) {
			$meta['_rtcl_image_count'] = $def['image_count'];
		}
		if ( 'membership' === $def['type'] && $def['promotions'] ) {
			$meta['_rtcl_membership_promotions'] = $def['promotions'];
		}
		if ( '' !== $def['highlight'] ) {
			$meta['_rtcl_pricing_featured']       = 1;
			$meta['_rtcl_pricing_featured_label'] = $def['highlight'];
		}

		$post_id = wp_insert_post(
			wp_slash(
				[
					'post_type'   => 'rtcl_pricing',
					'post_status' => 'publish',
					'post_title'  => $def['title'],
					'menu_order'  => $def['order'],
					'post_author' => get_current_user_id(),
				]
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return $post_id;
		}
		foreach ( $meta as $key => $value ) {
			update_post_meta( $post_id, $key, is_array( $value ) ? $value : wp_slash( $value ) );
		}

		return (int) $post_id;
	}

	/**
	 * Store's category sponsorship is installed and switched on (in the saved settings, so a
	 * setting written earlier in this run counts) or its pricing type is already registered.
	 *
	 * @return bool
	 */
	private function sponsorship_available() {
		if ( ! class_exists( self::SPONSORSHIP_CLASS ) || ! defined( self::SPONSORSHIP_CLASS . '::SETTING' ) ) {
			return false;
		}
		if ( array_key_exists( 'sponsorship', (array) call_user_func( [ self::OPTIONS_CLASS, 'get_pricing_types' ] ) ) ) {
			return true;
		}
		$settings = get_option( 'rtcl_membership_settings', [] );
		$setting  = constant( self::SPONSORSHIP_CLASS . '::SETTING' );

		return is_array( $settings ) && isset( $settings[ $setting ] ) && 'yes' === $settings[ $setting ];
	}

	/**
	 * Validate and sanitize one package definition.
	 *
	 * @param mixed $raw Raw definition.
	 *
	 * @return array|string Clean package, or an error message.
	 */
	private function validate( $raw ) {
		if ( ! is_array( $raw ) || empty( $raw['key'] ) || empty( $raw['title'] ) ) {
			return __( 'Package needs a key and a title.', 'slimming-plus' );
		}
		$key   = sanitize_key( (string) $raw['key'] );
		$title = sanitize_text_field( (string) $raw['title'] );
		$title = function_exists( 'mb_substr' ) ? mb_substr( $title, 0, self::MAX_TITLE ) : substr( $title, 0, self::MAX_TITLE );
		if ( '' === $key || '' === $title ) {
			return __( 'Package needs a key and a title.', 'slimming-plus' );
		}

		$type = isset( $raw['type'] ) ? (string) $raw['type'] : 'membership';
		if ( ! in_array( $type, self::TYPES, true ) ) {
			/* translators: %s: package key */
			return sprintf( __( 'Package "%s": unknown type.', 'slimming-plus' ), $key );
		}

		$price = isset( $raw['price'] ) ? (string) $raw['price'] : '';
		if ( ! preg_match( '/^\d{1,6}(\.\d{1,2})?$/', $price ) || (float) $price > self::MAX_PRICE ) {
			/* translators: %s: package key */
			return sprintf( __( 'Package "%s": price must be a number like 9.99.', 'slimming-plus' ), $key );
		}
		$days = isset( $raw['days'] ) ? absint( $raw['days'] ) : 0;
		if ( $days < 1 || $days > self::MAX_DAYS ) {
			/* translators: %s: package key */
			return sprintf( __( 'Package "%s": days must be 1–3650.', 'slimming-plus' ), $key );
		}

		$description = isset( $raw['description'] ) ? wp_kses_post( (string) $raw['description'] ) : '';
		$description = function_exists( 'mb_substr' ) ? mb_substr( $description, 0, self::MAX_DESC ) : substr( $description, 0, self::MAX_DESC );

		$allowed_promos = array_keys( (array) call_user_func( [ self::OPTIONS_CLASS, 'get_listing_promotions' ] ) );
		$promotions     = [];
		foreach ( isset( $raw['promotions'] ) && is_array( $raw['promotions'] ) ? $raw['promotions'] : [] as $promo => $conf ) {
			$promo = (string) $promo;
			if ( ! in_array( $promo, $allowed_promos, true ) || ! is_array( $conf ) ) {
				/* translators: 1: package key, 2: promotion key */
				return sprintf( __( 'Package "%1$s": unknown promotion "%2$s".', 'slimming-plus' ), $key, sanitize_key( $promo ) );
			}
			$ads   = isset( $conf['ads'] ) ? min( absint( $conf['ads'] ), self::MAX_COUNT ) : 0;
			$pdays = isset( $conf['days'] ) ? min( absint( $conf['days'] ), self::MAX_DAYS ) : 0;
			if ( $ads && $pdays ) {
				// Store's format: 'validate' = days the promotion lasts.
				$promotions[ $promo ] = [
					'ads'      => $ads,
					'validate' => $pdays,
				];
			}
		}

		return [
			'key'         => $key,
			'type'        => $type,
			'title'       => $title,
			'price'       => $price,
			'days'        => $days,
			'description' => $description,
			'replaces'    => isset( $raw['replaces'] ) && is_array( $raw['replaces'] ) ? array_values( array_filter( array_map( 'trim', array_filter( $raw['replaces'], 'is_string' ) ) ) ) : [],
			'order'       => isset( $raw['order'] ) ? absint( $raw['order'] ) : 0,
			'regular_ads' => isset( $raw['regular_ads'] ) ? min( absint( $raw['regular_ads'] ), self::MAX_COUNT ) : 0,
			'image_count' => isset( $raw['image_count'] ) ? min( absint( $raw['image_count'] ), self::MAX_COUNT ) : 0,
			'promotions'  => $promotions,
			'highlight'   => isset( $raw['highlight'] ) ? sanitize_text_field( (string) $raw['highlight'] ) : '',
		];
	}

	/**
	 * One-line description of what will be created.
	 *
	 * @param array $def Validated package.
	 *
	 * @return string
	 */
	private function summary( array $def ) {
		if ( 'sponsorship' === $def['type'] ) {
			/* translators: 1: price, 2: days */
			return sprintf( __( 'Category sponsorship · £%1$s / %2$d days', 'slimming-plus' ), $def['price'], $def['days'] );
		}
		$parts = [
			/* translators: 1: price, 2: days */
			sprintf( __( '£%1$s / %2$d days', 'slimming-plus' ), $def['price'], $def['days'] ),
			/* translators: %d: listing count */
			sprintf( __( '%d listing(s)', 'slimming-plus' ), $def['regular_ads'] ),
		];
		if ( $def['image_count'] ) {
			/* translators: %d: image count */
			$parts[] = sprintf( __( '%d images', 'slimming-plus' ), $def['image_count'] );
		}
		foreach ( $def['promotions'] as $promo => $conf ) {
			/* translators: 1: promotion, 2: count, 3: days */
			$parts[] = sprintf( __( '%1$s ×%2$d for %3$d days', 'slimming-plus' ), ltrim( $promo, '_' ), $conf['ads'], $conf['validate'] );
		}

		return implode( ' · ', $parts );
	}
}
