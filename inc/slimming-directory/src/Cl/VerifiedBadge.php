<?php
/**
 * Manual "Verified" badge on a professional's listing (R11, Phase 6 item 4).
 *
 * rtcl-verification only checks a phone number by OTP, so the directory admin marks a listing as
 * verified by hand after checking the professional's memberships and registrations. The flag lives on
 * the listing (one listing per professional) and stays when a claim moves the listing to its new owner:
 * the admin re-checks it when approving the claim.
 *
 *   - Admin: "Verification" box on the listing edit screen, "Verified" column and bulk actions
 *     (Mark as verified / Remove verified) on the listings screen (no result notice: CL hides all notices there).
 *   - Front: a "Verified" chip in the profile hero (spd_profile_hero_badges) and on listing cards
 *     (spd_listing_card_badges). Styles live in profile.css and listing-card.css.
 *
 * Writes need the CL admin capability (manage_rtcl_options) plus edit_post on the listing, and a nonce
 * (own nonce on the edit screen; WordPress' bulk-posts nonce for bulk actions). Owners never see or
 * change the flag: it is protected meta (leading underscore), not a form field, not in REST.
 *
 * Meta: _spd_verified = 'yes', _spd_verified_by (user id), _spd_verified_at (UTC timestamp).
 *
 * Off switch: add_filter( 'spd_verified_badge', '__return_false' ); (the flag is kept, just not used).
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class VerifiedBadge {

	const META    = '_spd_verified';
	const META_BY = '_spd_verified_by';
	const META_AT = '_spd_verified_at';

	const CAPABILITY = 'manage_rtcl_options';
	const NONCE      = 'spd_verified_nonce';
	const FIELD      = 'spd_verified';

	const BULK_ON  = 'spd_verify';
	const BULK_OFF = 'spd_unverify';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the manual Verified badge is used (admin box, column, badges).
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_verified_badge', true ) || ! function_exists( 'rtcl' ) ) {
			return;
		}

		add_action( 'spd_profile_hero_badges', [ __CLASS__, 'print_badge' ] );
		add_action( 'spd_listing_card_badges', [ __CLASS__, 'print_badge' ] );

		if ( is_admin() ) {
			$type = rtcl()->post_type;
			add_action( 'add_meta_boxes_' . $type, [ __CLASS__, 'add_meta_box' ] );
			add_action( 'save_post_' . $type, [ __CLASS__, 'save' ], 10, 2 );
			add_filter( 'manage_' . $type . '_posts_columns', [ __CLASS__, 'add_column' ], 20 );
			add_action( 'manage_' . $type . '_posts_custom_column', [ __CLASS__, 'render_column' ], 10, 2 );
			add_filter( 'bulk_actions-edit-' . $type, [ __CLASS__, 'bulk_actions' ] );
			add_filter( 'handle_bulk_actions-edit-' . $type, [ __CLASS__, 'handle_bulk' ], 10, 3 );
		}
	}

	/**
	 * Is the listing marked as verified?
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return bool
	 */
	public static function is_verified( $listing_id ) {
		$listing_id = absint( $listing_id );

		return $listing_id > 0 && 'yes' === get_post_meta( $listing_id, self::META, true );
	}

	/**
	 * "Verified" chip for a listing (hero and card hooks).
	 *
	 * @param object $listing CL listing.
	 *
	 * @return void
	 */
	public static function print_badge( $listing ) {
		if ( ! is_object( $listing ) || ! method_exists( $listing, 'get_id' ) || ! self::is_verified( $listing->get_id() ) ) {
			return;
		}
		printf(
			'<span class="spd-verified" title="%1$s">%2$s</span>',
			esc_attr__( 'Memberships and registrations checked by Slimming Plus', 'slimming-plus' ),
			esc_html__( 'Verified', 'slimming-plus' )
		);
	}

	/**
	 * May the current user change the flag on this listing?
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return bool
	 */
	private static function can_edit( $listing_id ) {
		return current_user_can( self::CAPABILITY ) && current_user_can( 'edit_post', absint( $listing_id ) );
	}

	/**
	 * Set or clear the flag (only when it changes).
	 *
	 * @param int  $listing_id Listing id.
	 * @param bool $verified   New state.
	 *
	 * @return bool Whether it changed.
	 */
	private static function set( $listing_id, $verified ) {
		if ( (bool) $verified === self::is_verified( $listing_id ) ) {
			return false;
		}
		if ( $verified ) {
			update_post_meta( $listing_id, self::META, 'yes' );
			update_post_meta( $listing_id, self::META_BY, get_current_user_id() );
			update_post_meta( $listing_id, self::META_AT, time() );
		} else {
			delete_post_meta( $listing_id, self::META );
			delete_post_meta( $listing_id, self::META_BY );
			delete_post_meta( $listing_id, self::META_AT );
		}
		/**
		 * After a listing's Verified flag changed.
		 *
		 * @param int  $listing_id Listing id.
		 * @param bool $verified   New state.
		 */
		do_action( 'spd_listing_verified_changed', $listing_id, (bool) $verified );

		return true;
	}

	/**
	 * Edit screen box, only for users who may change the flag.
	 *
	 * @param \WP_Post $post Listing.
	 *
	 * @return void
	 */
	public static function add_meta_box( $post ) {
		if ( ! $post instanceof \WP_Post || ! self::can_edit( $post->ID ) ) {
			return;
		}
		add_meta_box( 'spd-verified', __( 'Verification', 'slimming-plus' ), [ __CLASS__, 'render_meta_box' ], null, 'side', 'high' );
	}

	/**
	 * @param \WP_Post $post Listing.
	 *
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		wp_nonce_field( 'spd_verified_' . $post->ID, self::NONCE );
		$on = self::is_verified( $post->ID );
		?>
		<p>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( self::FIELD ); ?>" value="1" <?php checked( $on ); ?>>
				<?php esc_html_e( 'Verified professional', 'slimming-plus' ); ?>
			</label>
		</p>
		<?php
		if ( $on ) {
			$by   = get_userdata( absint( get_post_meta( $post->ID, self::META_BY, true ) ) );
			$at   = absint( get_post_meta( $post->ID, self::META_AT, true ) );
			$when = $at ? wp_date( get_option( 'date_format' ), $at ) : '';
			if ( $by || $when ) {
				echo '<p class="description">' . esc_html(
					sprintf(
						/* translators: 1: admin name, 2: date */
						__( 'Verified by %1$s on %2$s.', 'slimming-plus' ),
						$by ? $by->display_name : __( 'unknown', 'slimming-plus' ),
						'' !== $when ? $when : __( 'unknown date', 'slimming-plus' )
					)
				) . '</p>';
			}
		}
		?>
		<p class="description"><?php esc_html_e( 'Tick after checking the professional\'s memberships and registrations. Shows a "Verified" badge on the profile and cards. Re-check when you approve a claim.', 'slimming-plus' ); ?></p>
		<?php
	}

	/**
	 * Save the box.
	 *
	 * @param int      $post_id Listing id.
	 * @param \WP_Post $post    Listing.
	 *
	 * @return void
	 */
	public static function save( $post_id, $post ) {
		// Our box was on the submitted form (not a front-end save, quick edit or import).
		if ( ! isset( $_POST[ self::NONCE ] ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) );
		if ( ! wp_verify_nonce( $nonce, 'spd_verified_' . $post_id ) || ! $post instanceof \WP_Post || ! self::can_edit( $post_id ) ) {
			return;
		}
		$verified = isset( $_POST[ self::FIELD ] ) && '1' === sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );
		self::set( $post_id, $verified );
	}

	/**
	 * "Verified" column on the listings screen.
	 *
	 * @param array $columns Columns.
	 *
	 * @return array
	 */
	public static function add_column( $columns ) {
		$columns = is_array( $columns ) ? $columns : [];
		$out     = [];
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'title' === $key ) {
				$out['spd_verified'] = __( 'Verified', 'slimming-plus' );
			}
		}
		if ( ! isset( $out['spd_verified'] ) ) {
			$out['spd_verified'] = __( 'Verified', 'slimming-plus' );
		}

		return $out;
	}

	/**
	 * @param string $column  Column key.
	 * @param int    $post_id Listing id.
	 *
	 * @return void
	 */
	public static function render_column( $column, $post_id ) {
		if ( 'spd_verified' !== $column ) {
			return;
		}
		if ( self::is_verified( $post_id ) ) {
			echo '<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Verified', 'slimming-plus' ) . '</span>';
		} else {
			echo '<span aria-hidden="true">&ndash;</span><span class="screen-reader-text">' . esc_html__( 'Not verified', 'slimming-plus' ) . '</span>';
		}
	}

	/**
	 * Bulk actions, for users with the CL admin capability.
	 *
	 * @param array $actions Bulk actions.
	 *
	 * @return array
	 */
	public static function bulk_actions( $actions ) {
		$actions = is_array( $actions ) ? $actions : [];
		if ( current_user_can( self::CAPABILITY ) ) {
			$actions[ self::BULK_ON ]  = __( 'Mark as verified', 'slimming-plus' );
			$actions[ self::BULK_OFF ] = __( 'Remove verified', 'slimming-plus' );
		}

		return $actions;
	}

	/**
	 * Run a bulk action. WordPress checked the bulk-posts nonce before calling this.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param int[]  $ids      Listing ids.
	 *
	 * @return string
	 */
	public static function handle_bulk( $redirect, $action, $ids ) {
		if ( ! in_array( $action, [ self::BULK_ON, self::BULK_OFF ], true ) || ! current_user_can( self::CAPABILITY ) ) {
			return $redirect;
		}
		// No result notice: CL removes every admin notice on its listing screens; the Verified column shows the result.
		foreach ( array_map( 'absint', (array) $ids ) as $id ) {
			if ( $id && rtcl()->post_type === get_post_type( $id ) && self::can_edit( $id ) ) {
				self::set( $id, self::BULK_ON === $action );
			}
		}

		return $redirect;
	}
}
