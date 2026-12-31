<?php
/**
 * "Switch to a community account" in the business area (rules agreed 2026-12-31).
 *
 * The way back of "Become a professional" (ProfessionalJoin), for the user's own account only: a
 * confirmation screen, then a POST with a per-user nonce. The switch:
 * - hides the user's listings, whatever their state, and never deletes them. They get the post status
 *   HIDDEN, which only this class sets. Classified Listing's hourly jobs (expiry, reminders, deletion)
 *   and plan renewals work on named statuses, so a hidden listing waits untouched;
 * - withdraws claims that are still waiting, so none can be approved for an account without listings;
 * - keeps a paid package and a sponsorship running: no refund, no pause, said before the switch.
 *
 * Listings come back in the state they had as soon as the account is professional again, whoever
 * changes it (the user, or an admin in wp-admin), or when an admin gives one to a professional.
 *
 * Off switch: add_filter( 'spd_switch_to_community', '__return_false' );
 * With it off nobody can switch, but hidden listings still come back.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Users;

use SlimmingPlus\Directory\Cl\BusinessArea;
use SlimmingPlus\Directory\Cl\UpgradeCta;

defined( 'ABSPATH' ) || exit;

final class CommunitySwitch {

	/** Post status of a listing whose owner has a community account (20 characters at most). */
	const HIDDEN = 'spd-hidden';

	/** Listing meta: [ 'status' => status to go back to, 'time' => when it was hidden ]. */
	const META = '_spd_hidden_from';

	/** Listing statuses that are hidden. Not the bin and not CL's unsaved "rtcl-temp". */
	const STATUSES = [ 'publish', 'pending', 'draft', 'future', 'private', 'rtcl-reviewed', 'rtcl-expired' ];

	/** CL's e-mails and app notifications about a status change: [ hook, callback ]. */
	const MESSAGES = [
		[ 'rtcl_transition_listing_status', [ 'Rtcl\Controllers\Hooks\AppliedBothEndHooks', 'new_post_notification_email_user_submitted' ] ],
		[ 'rtcl_transition_listing_status', [ 'Rtcl\Controllers\Hooks\AppliedBothEndHooks', 'new_post_notification_email_user_published' ] ],
		[ 'rtcl_transition_listing_status', [ 'Rtcl\Controllers\Hooks\AppliedBothEndHooks', 'new_post_notification_email_admin' ] ],
		[ 'transition_post_status', [ 'RtclPro\Controllers\Hooks\PushNotificationHooks', 'notify_device_for_listing_status_changes' ] ],
	];

	/** Screens of the account page (BusinessArea::VIEW_KEY). */
	const VIEW_CONFIRM = 'switch';
	const VIEW_DONE    = 'switched';

	/** Form fields. */
	const ACTION = 'spd_area_action';
	const NONCE  = 'spd_area_nonce';

	/** @var bool This class is changing a listing right now. */
	private static $running = false;

	/** @var string Error for the confirmation screen. */
	private static $error = '';

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'init', [ __CLASS__, 'register_status' ], 9 ); // With CL's own statuses.
		add_action( 'added_user_meta', [ __CLASS__, 'on_type_changed' ], 10, 4 );
		add_action( 'updated_user_meta', [ __CLASS__, 'on_type_changed' ], 10, 4 );
		add_filter( 'wp_insert_post_data', [ __CLASS__, 'keep_hidden' ], 50, 2 );
		add_action( 'wp_after_insert_post', [ __CLASS__, 'on_listing_saved' ], 30, 2 );
		add_filter( 'display_post_states', [ __CLASS__, 'admin_label' ], 10, 2 );

		add_action( 'template_redirect', [ __CLASS__, 'handle_post' ], 1 ); // After CommunityGuard.
		add_action( 'rtcl_account_dashboard', [ __CLASS__, 'render_done' ], 1 );
	}

	/**
	 * May this user switch? Professionals only; staff keep their account.
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	public static function available( $user_id ) {
		if ( '' === BusinessArea::url() || ! BusinessArea::is_for( $user_id ) ) {
			return false;
		}

		/**
		 * Whether a professional may switch their own account to a community account.
		 *
		 * @param bool $allowed Default true.
		 * @param int  $user_id User id.
		 */
		return (bool) apply_filters( 'spd_switch_to_community', true, absint( $user_id ) );
	}

	/**
	 * Address of the confirmation screen, '' when the user can't switch.
	 *
	 * @param int $user_id User id.
	 *
	 * @return string
	 */
	public static function confirm_url( $user_id ) {
		return self::available( $user_id ) ? add_query_arg( BusinessArea::VIEW_KEY, self::VIEW_CONFIRM, BusinessArea::url() ) : '';
	}

	/* -------------------------------------------------------------------------
	 * The switch
	 * ---------------------------------------------------------------------- */

	/**
	 * @return void
	 */
	public static function handle_post() {
		if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || ! isset( $_POST[ self::ACTION ] )
			|| 'to_community' !== $_POST[ self::ACTION ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- compared with a fixed text; nonce below.
			return;
		}
		$user_id = get_current_user_id();
		if ( ! $user_id || '' === BusinessArea::url() ) {
			return;
		}
		nocache_headers();
		$done = add_query_arg( BusinessArea::VIEW_KEY, self::VIEW_DONE, BusinessArea::url() );
		if ( ! AccountType::is_professional( $user_id ) ) {
			wp_safe_redirect( $done ); // Sent twice: the first one did it.
			exit;
		}
		$nonce = isset( $_POST[ self::NONCE ] ) && is_string( $_POST[ self::NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::nonce_action( $user_id ) ) ) {
			self::$error = __( 'Your session has expired. Please try again.', 'slimming-plus' );

			return;
		}
		if ( ! self::available( $user_id ) ) {
			self::$error = __( 'This account can’t be switched here. Please contact us.', 'slimming-plus' );

			return;
		}
		if ( ! self::to_community( $user_id ) ) {
			self::$error = __( 'Sorry, something went wrong and your account was not changed. Please try again later.', 'slimming-plus' );

			return;
		}
		wp_safe_redirect( $done );
		exit;
	}

	/**
	 * Switch an account to Community Member. The caller has checked the nonce and that it is the user's own.
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool False: nothing was changed.
	 */
	public static function to_community( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! self::available( $user_id ) ) {
			return false;
		}
		// Listings first: a community account with a public listing must never exist.
		if ( ! self::hide_listings( $user_id ) ) {
			self::restore_listings( $user_id );

			return false;
		}
		update_user_meta( $user_id, AccountType::META_KEY, AccountType::COMMUNITY );
		if ( AccountType::is_professional( $user_id ) ) {
			self::restore_listings( $user_id );

			return false;
		}
		self::withdraw_claims( $user_id );

		/**
		 * A professional switched to a community account. Their listings are hidden.
		 *
		 * @param int $user_id User id.
		 */
		do_action( 'spd_became_community_member', $user_id );

		return true;
	}

	/**
	 * @param int $user_id User id.
	 *
	 * @return string
	 */
	private static function nonce_action( $user_id ) {
		return 'spd_switch_to_community_' . absint( $user_id );
	}

	/* -------------------------------------------------------------------------
	 * Listings
	 * ---------------------------------------------------------------------- */

	/**
	 * @return void
	 */
	public static function register_status() {
		register_post_status(
			self::HIDDEN,
			[
				'label'                     => __( 'Hidden (community account)', 'slimming-plus' ),
				'protected'                 => true, // Not public; people who may edit it can open it.
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'date_floating'             => true, // A listing that was never live gets its date when it goes live.
				/* translators: %s: number of listings */
				'label_count'               => _n_noop( 'Hidden <span class="count">(%s)</span>', 'Hidden <span class="count">(%s)</span>', 'slimming-plus' ),
			]
		);
	}

	/**
	 * @param int      $user_id  Owner.
	 * @param string[] $statuses Post statuses.
	 *
	 * @return int[]
	 */
	private static function listing_ids( $user_id, array $statuses ) {
		if ( ! $user_id || ! function_exists( 'rtcl' ) ) {
			return [];
		}

		return array_map(
			'absint',
			get_posts(
				[
					'post_type'        => rtcl()->post_type,
					'post_status'      => $statuses,
					'author'           => absint( $user_id ),
					'fields'           => 'ids',
					'posts_per_page'   => -1,
					'no_found_rows'    => true,
					'suppress_filters' => true,
				]
			)
		);
	}

	/**
	 * Number of listings that come back when the user is a professional again.
	 *
	 * @param int $user_id User id.
	 *
	 * @return int
	 */
	public static function hidden_count( $user_id ) {
		return count( self::listing_ids( absint( $user_id ), [ self::HIDDEN ] ) );
	}

	/**
	 * @param int $user_id Owner.
	 *
	 * @return bool False when one could not be hidden.
	 */
	private static function hide_listings( $user_id ) {
		foreach ( self::listing_ids( $user_id, self::STATUSES ) as $id ) {
			update_post_meta( $id, self::META, [ 'status' => (string) get_post_status( $id ), 'time' => time() ] );
			if ( ! self::set_status( $id, self::HIDDEN ) ) {
				delete_post_meta( $id, self::META );

				return false;
			}
		}

		return true;
	}

	/**
	 * @param int $user_id Owner.
	 *
	 * @return void
	 */
	private static function restore_listings( $user_id ) {
		array_map( [ __CLASS__, 'restore' ], self::listing_ids( $user_id, [ self::HIDDEN ] ) );
	}

	/**
	 * Give a hidden listing the state it had. One whose end date passed meanwhile goes live and is expired
	 * by CL's hourly job, with CL's own e-mail and clean-up.
	 *
	 * @param int $id Listing.
	 *
	 * @return void
	 */
	private static function restore( $id ) {
		$from   = get_post_meta( $id, self::META, true );
		$status = is_array( $from ) && isset( $from['status'] ) ? (string) $from['status'] : '';
		$since  = is_array( $from ) && isset( $from['time'] ) ? absint( $from['time'] ) : 0;
		// Without a usable record: checked by an admin before it is public.
		$status = in_array( $status, self::STATUSES, true ) ? $status : 'pending';

		if ( 'rtcl-expired' === $status && $since ) {
			// CL deletes expired listings after some days. The hidden time does not count.
			$until = strtotime( (string) get_post_meta( $id, 'deletion_date', true ) );
			if ( $until ) {
				update_post_meta( $id, 'deletion_date', gmdate( 'Y-m-d H:i:s', $until + max( 0, time() - $since ) ) );
			}
		}
		if ( self::set_status( $id, $status ) ) {
			delete_post_meta( $id, self::META );
		}
	}

	/**
	 * Change nothing but the status.
	 *
	 * @param int    $id     Listing.
	 * @param string $status New status.
	 *
	 * @return bool
	 */
	private static function set_status( $id, $status ) {
		// WordPress filters the saved text by the rights of whoever is signed in: an admin's text would lose tags.
		$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		if ( $kses ) {
			kses_remove_filters();
		}
		// CL's messages about new and approved listings: nothing was submitted or approved here.
		$muted = [];
		foreach ( self::MESSAGES as $message ) {
			$priority = has_action( $message[0], $message[1] );
			if ( false !== $priority ) {
				remove_action( $message[0], $message[1], $priority );
				$muted[] = [ $message[0], $message[1], $priority ];
			}
		}
		$before        = self::$running;
		self::$running = true;
		try {
			$result = wp_update_post(
				[
					'ID'          => $id,
					'post_status' => $status,
				],
				true
			);
		} finally {
			self::$running = $before;
			foreach ( $muted as $message ) {
				add_action( $message[0], $message[1], $message[2], 3 );
			}
			if ( $kses ) {
				kses_init_filters();
			}
		}

		return ! is_wp_error( $result ) && get_post_status( $id ) === $status;
	}

	/**
	 * The account is professional again: its listings come back.
	 *
	 * @param mixed $meta_id Meta id.
	 * @param mixed $user_id User id.
	 * @param mixed $key     Meta key.
	 * @param mixed $value   New value.
	 *
	 * @return void
	 */
	public static function on_type_changed( $meta_id, $user_id, $key, $value = '' ) {
		if ( AccountType::META_KEY === $key && AccountType::PROFESSIONAL === $value ) {
			self::restore_listings( absint( $user_id ) );
		}
	}

	/**
	 * Saving a hidden listing in wp-admin must not change its status: the edit screen does not know this one
	 * and sends "draft" or "pending". An admin who presses Publish still publishes it.
	 *
	 * @param mixed $data    Post data to save.
	 * @param mixed $postarr Post data as given.
	 *
	 * @return mixed
	 */
	public static function keep_hidden( $data, $postarr = [] ) {
		if ( self::$running || ! is_array( $data ) || empty( $postarr['ID'] ) || ! isset( $data['post_status'] )
			|| ! in_array( $data['post_status'], [ 'draft', 'pending' ], true ) || self::HIDDEN !== get_post_field( 'post_status', absint( $postarr['ID'] ) ) ) {
			return $data;
		}
		$data['post_status'] = self::HIDDEN;

		return $data;
	}

	/**
	 * A hidden listing got a new owner who may have listings (admin, or a claim that was undone).
	 *
	 * @param mixed $post_id Post id.
	 * @param mixed $post    Post.
	 *
	 * @return void
	 */
	public static function on_listing_saved( $post_id, $post = null ) {
		if ( ! self::$running && $post instanceof \WP_Post && self::HIDDEN === $post->post_status && AccountType::can_list( $post->post_author ) ) {
			self::restore( absint( $post_id ) );
		}
	}

	/**
	 * Listings screen in wp-admin.
	 *
	 * @param mixed $states Labels.
	 * @param mixed $post   Post.
	 *
	 * @return mixed
	 */
	public static function admin_label( $states, $post = null ) {
		if ( is_array( $states ) && $post instanceof \WP_Post && self::HIDDEN === $post->post_status ) {
			$states[ self::HIDDEN ] = esc_html__( 'Hidden (community account)', 'slimming-plus' );
		}

		return $states;
	}

	/* -------------------------------------------------------------------------
	 * Claims
	 * ---------------------------------------------------------------------- */

	/**
	 * @return string Table of rtcl-claim-listing, '' without the plugin.
	 */
	private static function claims_table() {
		global $wpdb;

		return class_exists( '\RtclClaimListing\Helpers\Functions' ) ? $wpdb->prefix . 'rtcl_claims' : '';
	}

	/**
	 * @param int $user_id User id.
	 *
	 * @return int Claims an admin has not answered yet.
	 */
	private static function waiting_claims( $user_id ) {
		global $wpdb;
		$table = self::claims_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin has no function for it.
		return '' === $table ? 0 : (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d AND status = %s', $table, $user_id, 'pending' ) );
	}

	/**
	 * @param int $user_id User id.
	 *
	 * @return void
	 */
	private static function withdraw_claims( $user_id ) {
		global $wpdb;
		$table = self::claims_table();
		if ( '' !== $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the plugin has no function for it.
			$wpdb->update(
				$table,
				[
					'status'     => 'cancelled',
					'updated_at' => current_time( 'mysql' ),
				],
				[
					'user_id' => $user_id,
					'status'  => 'pending',
				],
				[ '%s', '%s' ],
				[ '%d', '%s' ]
			);
		}
	}

	/* -------------------------------------------------------------------------
	 * Screens
	 * ---------------------------------------------------------------------- */

	/**
	 * Link to the confirmation screen, at the end of the business area.
	 *
	 * @return void
	 */
	public static function render_link() {
		$user_id = get_current_user_id();
		$url     = self::confirm_url( $user_id );
		if ( '' === $url ) {
			return;
		}
		printf(
			'<div class="spd-area spd-area--end"><p class="spd-area__community">%1$s <a href="%2$s">%3$s</a></p></div>',
			CommunityAccess::has_community( $user_id ) ? esc_html__( 'No longer offering services?', 'slimming-plus' ) : esc_html__( 'Here for the community instead?', 'slimming-plus' ),
			esc_url( $url ),
			esc_html__( 'Switch to a community account', 'slimming-plus' )
		);
	}

	/**
	 * Confirmation screen, in place of the overview.
	 *
	 * @param int $user_id Current user, see available().
	 *
	 * @return void
	 */
	public static function render_confirm( $user_id ) {
		load_template(
			SPD_PATH . 'templates/switch-to-community.php',
			false,
			[
				'view'          => 'confirm',
				'error'         => self::$error,
				'action'        => self::confirm_url( $user_id ),
				'nonce'         => wp_create_nonce( self::nonce_action( $user_id ) ),
				'back'          => BusinessArea::url(),
				'has_community' => CommunityAccess::has_community( $user_id ),
				'listings'      => count( self::listing_ids( $user_id, self::STATUSES ) ),
				'claims'        => self::waiting_claims( $user_id ),
				'plan'          => UpgradeCta::active_plan( $user_id ),
				'sponsorship'   => self::has_sponsorship( $user_id ),
			]
		);
	}

	/**
	 * "You now have a community account", on the account page after the switch.
	 *
	 * @return void
	 */
	public static function render_done() {
		$view = isset( $_GET[ BusinessArea::VIEW_KEY ] ) && is_string( $_GET[ BusinessArea::VIEW_KEY ] ) ? sanitize_key( wp_unslash( $_GET[ BusinessArea::VIEW_KEY ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
		if ( self::VIEW_DONE !== $view || ! is_user_logged_in() || AccountType::can_list() ) {
			return;
		}
		wp_enqueue_style( 'spd-business-area', SPD_URL . 'assets/css/business-area.css', [], SPD_VERSION );
		load_template(
			SPD_PATH . 'templates/switch-to-community.php',
			false,
			[
				'view'      => 'done',
				'listings'  => self::hidden_count( get_current_user_id() ),
				'community' => function_exists( 'buddypress' ) ? home_url( '/' ) : '',
			]
		);
	}

	/**
	 * Does the user sponsor a category, running or waiting for approval?
	 *
	 * @param int $user_id User id.
	 *
	 * @return bool
	 */
	private static function has_sponsorship( $user_id ) {
		$class = '\RtclStore\Sponsorship\Sponsorship';
		if ( ! class_exists( $class ) || ! method_exists( $class, 'holding_statuses' ) || ! defined( $class . '::POST_TYPE' ) ) {
			return false;
		}

		return (bool) get_posts(
			[
				'post_type'        => $class::POST_TYPE,
				'post_status'      => $class::holding_statuses(),
				'author'           => absint( $user_id ),
				'fields'           => 'ids',
				'posts_per_page'   => 1,
				'no_found_rows'    => true,
				'suppress_filters' => true,
			]
		);
	}
}
