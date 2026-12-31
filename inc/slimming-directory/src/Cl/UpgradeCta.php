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
 * A professional on a paid plan sees the same places as "Upgrade to <plan>" when a dearer package
 * adds something (Enhanced → Premium). The package and what it adds are read from the packages and
 * the form, so new prices, names or plan fields need no code change. Not shown to members on the top
 * plan, members whose package is unknown (membership added by hand), and members with a running
 * auto-renewing subscription: buying another plan does not cancel it, so they would pay for both.
 *
 * Display only: it changes no data and handles no request. Staff never see it.
 *
 * Needs: Classified Listing 6.3.3.1+ (field list; without it the card shows a general text),
 * Store 3.2.4.1+ (MembershipFieldGate::user_has_membership(); without it nothing is shown;
 * ::user_active_plan_ids() and ::field_plan_ids() for the paid plan version).
 *
 * Off switches: add_filter( 'spd_upgrade_cta', '__return_false' );      (everything)
 *               add_filter( 'spd_upgrade_cta_paid', '__return_false' ); (members on a paid plan only)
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

	/** Pro's auto-renewing subscriptions. */
	const SUBSCRIPTIONS = '\RtclPro\Models\Subscriptions';

	/** Subscription statuses that can never charge again. */
	const ENDED_SUBSCRIPTIONS = [ 'canceled', 'expired', 'terminated' ];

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
	 * @return array|false { url, expired, unlocks[], plan, target, keeps_days } (plan = current paid plan and
	 *                     target = plan to upgrade to, both '' without a paid plan)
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
		if ( ! self::user_has_listing( $user_id ) || ! self::membership_packages() ) {
			return false;
		}

		$url = (string) \Rtcl\Helpers\Link::get_checkout_endpoint_url( 'membership' );
		if ( call_user_func( [ self::MEMBERSHIP_GATE, 'user_has_membership' ], $user_id ) ) {
			$data = self::paid_plan_data( $user_id );
			if ( ! $data ) {
				return false;
			}
			$data['url'] = $url;
		} else {
			$unlocks = self::unlocked_labels( $user_id );
			$data    = [
				'url'        => $url,
				'expired'    => self::had_membership( $user_id ),
				'unlocks'    => $unlocks ? array_merge( $unlocks, [ __( 'More photos', 'slimming-plus' ) ] ) : [],
				'plan'       => '',
				'target'     => '',
				'keeps_days' => false,
			];
		}

		/**
		 * Data of the "Upgrade your listing" card; return false to hide it.
		 *
		 * @param array|false $data    { url, expired, unlocks[], plan, target, keeps_days } (labels and plan names
		 *                             are plain text; plan and target are '' without a paid plan).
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
	 * "Free listing · Upgrade" (or "Enhanced plan · Upgrade to Premium") line on a My listings row.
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
		$target = isset( $data['target'] ) ? (string) $data['target'] : '';
		$plan   = isset( $data['plan'] ) ? (string) $data['plan'] : '';
		wp_enqueue_style( 'spd-upgrade-cta' );
		printf(
			'<li class="spd-upgrade-note"><span class="spd-upgrade-note__plan">%1$s</span> <a href="%2$s">%3$s</a></li>',
			/* translators: %s: plan name */
			esc_html( '' !== $target ? sprintf( __( '%s plan', 'slimming-plus' ), $plan ) : __( 'Free listing', 'slimming-plus' ) ),
			esc_url( $data['url'] ),
			esc_html( '' !== $target ? self::upgrade_label( $target ) : __( 'Upgrade', 'slimming-plus' ) )
		);
	}

	/**
	 * "Upgrade to Premium" (plain text, not escaped).
	 *
	 * @param string $target Plan name.
	 *
	 * @return string
	 */
	public static function upgrade_label( $target ) {
		/* translators: %s: plan name */
		return sprintf( __( 'Upgrade to %s', 'slimming-plus' ), $target );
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
	public static function user_has_listing( $user_id ) {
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
	 * Card data for a member on a paid plan: the cheapest dearer package that adds something.
	 *
	 * @param int $user_id User id.
	 *
	 * @return array|false Data without 'url', or false when there is nothing to upgrade to.
	 */
	private static function paid_plan_data( $user_id ) {
		/**
		 * Whether members on a paid plan are offered a higher one.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_upgrade_cta_paid', true )
			|| ! method_exists( self::MEMBERSHIP_GATE, 'user_active_plan_ids' ) || ! method_exists( self::MEMBERSHIP_GATE, 'field_plan_ids' ) ) {
			return false;
		}

		// Current plan = the dearest package with paid days left.
		$current = 0;
		foreach ( (array) call_user_func( [ self::MEMBERSHIP_GATE, 'user_active_plan_ids' ], $user_id ) as $plan_id ) {
			$plan_id = absint( $plan_id );
			if ( $plan_id && ( ! $current || self::package_price( $plan_id ) > self::package_price( $current ) ) ) {
				$current = $plan_id;
			}
		}
		if ( ! $current || self::has_running_subscription( $user_id ) ) {
			return false;
		}

		$packages = array_filter(
			self::membership_packages(),
			static function ( $id ) use ( $current ) {
				return self::package_price( $id ) > self::package_price( $current );
			}
		);
		usort(
			$packages,
			static function ( $a, $b ) {
				return self::package_price( $a ) <=> self::package_price( $b );
			}
		);
		foreach ( $packages as $target ) {
			$unlocks = array_merge( self::unlocked_labels( $user_id, $target ), self::package_extras( $current, $target ) );
			$plan    = self::package_title( $current );
			$name    = self::package_title( $target );
			if ( $unlocks && '' !== $plan && '' !== $name ) {
				return [
					'expired'    => false,
					'unlocks'    => $unlocks,
					'plan'       => $plan,
					'target'     => $name,
					// Store's own rule: a purchase before the end date adds its days to the days left.
					'keeps_days' => (bool) apply_filters( 'rtcl_store_membership_carry_forward', true ),
				];
			}
		}

		return false;
	}

	/**
	 * The user's running package, for a warning before the account type changes.
	 *
	 * @param int $user_id User id.
	 *
	 * @return array{name:string, until:string, renews:bool}|array{} Empty without a running package.
	 */
	public static function active_plan( $user_id ) {
		$user_id = absint( $user_id );
		$renews  = $user_id && self::has_running_subscription( $user_id );
		$active  = $user_id && Plugin::cl_store_active() && class_exists( self::MEMBERSHIP_GATE ) && method_exists( self::MEMBERSHIP_GATE, 'user_has_membership' )
			&& call_user_func( [ self::MEMBERSHIP_GATE, 'user_has_membership' ], $user_id );
		if ( ! $active && ! $renews ) {
			return [];
		}
		$names = [];
		$until = '';
		if ( $active ) {
			$ids        = method_exists( self::MEMBERSHIP_GATE, 'user_active_plan_ids' ) ? (array) call_user_func( [ self::MEMBERSHIP_GATE, 'user_active_plan_ids' ], $user_id ) : [];
			$names      = array_filter( array_unique( array_map( [ __CLASS__, 'package_title' ], array_map( 'absint', $ids ) ) ) );
			$membership = isset( rtclStore()->factory ) && method_exists( rtclStore()->factory, 'get_membership' ) ? rtclStore()->factory->get_membership( $user_id ) : null;
			$date       = is_object( $membership ) && method_exists( $membership, 'get_expiry_date' ) ? (string) $membership->get_expiry_date() : '';
			$until      = '' !== $date ? (string) mysql2date( get_option( 'date_format' ), $date ) : '';
		}

		return [
			'name'   => $names ? implode( ', ', $names ) : __( 'Membership', 'slimming-plus' ),
			'until'  => $until,
			'renews' => $renews,
		];
	}

	/**
	 * Does the user have a subscription that can still charge?
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	private static function has_running_subscription( $user_id ) {
		$class = self::SUBSCRIPTIONS;
		if ( ! class_exists( $class ) || ! method_exists( $class, 'findAllByUserId' ) ) {
			return false;
		}
		foreach ( (array) ( new $class() )->findAllByUserId( $user_id ) as $subscription ) {
			$status = is_object( $subscription ) && method_exists( $subscription, 'getStatus' ) ? (string) $subscription->getStatus() : '';
			if ( ! in_array( $status, self::ENDED_SUBSCRIPTIONS, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * What a package adds besides form fields: more photos and promotions the current one lacks.
	 *
	 * @param int $current Current package id.
	 * @param int $target  Package id to upgrade to.
	 *
	 * @return string[] Plain-text labels.
	 */
	private static function package_extras( $current, $target ) {
		$labels = [];
		$photos = absint( get_post_meta( $target, '_rtcl_image_count', true ) );
		if ( $photos > absint( get_post_meta( $current, '_rtcl_image_count', true ) ) ) {
			/* translators: %s: number of photos */
			$labels[] = sprintf( _n( 'Up to %s photo', 'Up to %s photos', $photos, 'slimming-plus' ), number_format_i18n( $photos ) );
		}

		if ( class_exists( '\Rtcl\Resources\Options' ) && method_exists( '\Rtcl\Resources\Options', 'get_listing_promotions' ) ) {
			$names = (array) \Rtcl\Resources\Options::get_listing_promotions();
			$has   = get_post_meta( $current, '_rtcl_membership_promotions', true );
			$adds  = get_post_meta( $target, '_rtcl_membership_promotions', true );
			foreach ( is_array( $adds ) ? $adds : [] as $key => $promotion ) {
				if ( empty( $promotion['ads'] ) || empty( $promotion['validate'] ) || ! empty( $has[ $key ]['ads'] ) || empty( $names[ $key ] ) ) {
					continue;
				}
				/* translators: %s: promotion name, e.g. Featured */
				$labels[] = sprintf( __( '%s placement', 'slimming-plus' ), trim( wp_strip_all_tags( (string) $names[ $key ] ) ) );
			}
		}

		return $labels;
	}

	/**
	 * @param int $id Package id.
	 *
	 * @return float
	 */
	private static function package_price( $id ) {
		return (float) get_post_meta( $id, 'price', true );
	}

	/**
	 * @param int $id Package id.
	 *
	 * @return string Plain text.
	 */
	private static function package_title( $id ) {
		return trim( html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Published membership packages (what the checkout offers).
	 *
	 * @return int[]
	 */
	private static function membership_packages() {
		static $packages = null;
		if ( null === $packages ) {
			$ids = get_posts(
				[
					'post_type'        => 'rtcl_pricing',
					'post_status'      => 'publish',
					'fields'           => 'ids',
					'posts_per_page'   => 50,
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
			$packages = array_map( 'absint', $ids );
		}

		return $packages;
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
	 * @param int $user_id    User id (the current user; CL checks locks in 'edit' for the current user).
	 * @param int $package_id Only fields this package opens; 0 = every locked field.
	 *
	 * @return string[] Plain-text labels.
	 */
	private static function unlocked_labels( $user_id, $package_id = 0 ) {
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
			if ( $package_id ) {
				$plan_ids = (array) call_user_func( [ self::MEMBERSHIP_GATE, 'field_plan_ids' ], $field );
				if ( $plan_ids && ! in_array( $package_id, $plan_ids, true ) ) {
					continue;
				}
			}
			$label = isset( $field['label'] ) && is_string( $field['label'] ) ? trim( wp_strip_all_tags( $field['label'] ) ) : '';
			if ( '' !== $label ) {
				$labels[] = $label;
			}
		}

		return array_values( array_unique( $labels ) );
	}
}
