<?php
/**
 * Demo professionals: installs and removes fictional profiles (data/demo-professionals.php)
 * so the directory can be previewed on a fresh site. Never part of "Run setup": an admin
 * clicks Install / Remove on Tools → Slimming Plus setup (or a test-data script runs it locally).
 *
 * Everything it creates is tagged (`_spd_demo_key` on listings and users, `_spd_demo` on photos),
 * and Remove deletes only tagged items. A demo listing claimed by a real user, and a demo user who
 * owns other content, are kept. While it runs, e-mails and outgoing HTTP requests are blocked, so no
 * welcome mail, CRM sync (WP Fusion), webhook or GamiPress sign-up points fire for the demo accounts, and
 * the BuddyBoss feed items for new listings are deleted (demo profiles stay out of the community feed).
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup;

use SlimmingPlus\Directory\Cl\VerifiedBadge;
use SlimmingPlus\Directory\Plugin;
use SlimmingPlus\Directory\Setup\Steps\PricingStep;
use SlimmingPlus\Directory\Setup\Steps\Step;

defined( 'ABSPATH' ) || exit;

final class DemoContent {

	const ACTION     = 'spd_demo_content';
	const NONCE      = 'spd_demo_content_nonce';
	const META_KEY   = '_spd_demo_key';
	const META_PHOTO = '_spd_demo';
	const LOGIN_PRE  = 'spdemo-';
	const LOCK       = 'spd_demo_lock';
	const LOCK_TTL   = 300;
	const DAYS       = 365;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, [ __CLASS__, 'handle' ] );
	}

	/**
	 * The demo data, validated: only rows with a safe key and a name.
	 *
	 * @return array[]
	 */
	public static function data() {
		$rows = include SPD_PATH . 'data/demo-professionals.php';
		$out  = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			if ( ! is_array( $row ) || empty( $row['key'] ) || empty( $row['name'] ) || ! preg_match( '/^[a-z0-9-]{1,40}$/', (string) $row['key'] ) ) {
				continue;
			}
			$row['plan']    = in_array( $row['plan'] ?? '', [ 'prefilled', 'free', 'enhanced', 'premium' ], true ) ? $row['plan'] : 'prefilled';
			$out[ $row['key'] ] = $row;
		}

		return $out;
	}

	/**
	 * Demo listing ids on this site, keyed by demo key.
	 *
	 * @return array<string, int>
	 */
	public static function installed() {
		$ids = get_posts(
			[
				'post_type'        => 'rtcl_listing',
				'post_status'      => array_values( array_diff( array_keys( get_post_stati() ), [ 'auto-draft', 'inherit' ] ) ),
				'posts_per_page'   => 200,
				'fields'           => 'ids',
				'meta_key'         => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'no_found_rows'    => true,
				'suppress_filters' => true,
			]
		);
		$out = [];
		foreach ( $ids as $id ) {
			$out[ (string) get_post_meta( $id, self::META_KEY, true ) ] = (int) $id;
		}

		return $out;
	}

	/**
	 * Why demo content cannot be installed now, or '' when it can.
	 *
	 * @return string
	 */
	public static function unavailable() {
		if ( ! Plugin::cl_active() ) {
			return __( 'Classified Listing is not active.', 'slimming-plus' );
		}
		if ( ! self::form_id() || ! get_term_by( 'slug', 'dietitian', 'rtcl_category' ) || ! get_term_by( 'slug', 'manchester', 'rtcl_location' ) ) {
			return __( 'Run setup first: the professional form, categories and locations are needed.', 'slimming-plus' );
		}

		return '';
	}

	/**
	 * Install every demo professional that is not on the site yet.
	 *
	 * @param int $staff_id Owner of the pre-filled (claimable) listings; must be staff.
	 *
	 * @return array{ok: bool, message: string, rows: array}
	 */
	public static function install( $staff_id ) {
		$staff_id = absint( $staff_id );
		$why      = self::unavailable();
		if ( '' === $why && ! user_can( $staff_id, 'manage_options' ) ) {
			$why = __( 'The owner of pre-filled listings must be an administrator.', 'slimming-plus' );
		}
		if ( '' !== $why ) {
			return self::result( false, $why, [] );
		}
		if ( ! self::lock() ) {
			return self::result( false, __( 'Demo content is already being changed. Try again in a few minutes.', 'slimming-plus' ), [] );
		}

		self::quiet( true );
		$rows = [];
		try {
			$have = self::installed();
			foreach ( self::data() as $key => $pro ) {
				if ( isset( $have[ $key ] ) ) {
					$rows[] = self::top_up( $pro, $have[ $key ] );
					continue;
				}
				$rows[] = self::install_one( $pro, $staff_id );
			}
		} finally {
			self::quiet( false );
			delete_transient( self::LOCK );
		}

		$errors = count( wp_list_filter( $rows, [ 'status' => Step::ERROR ] ) );

		return self::result( 0 === $errors, $errors ? __( 'Demo content installed with errors.', 'slimming-plus' ) : __( 'Demo content installed.', 'slimming-plus' ), $rows );
	}

	/**
	 * Remove the demo content (tagged items only).
	 *
	 * @return array{ok: bool, message: string, rows: array}
	 */
	public static function remove() {
		if ( ! self::lock() ) {
			return self::result( false, __( 'Demo content is already being changed. Try again in a few minutes.', 'slimming-plus' ), [] );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';

		self::quiet( true );
		$rows = [];
		try {
			$demo_users = self::demo_users();
			foreach ( self::installed() as $key => $id ) {
				$owner = (int) get_post_field( 'post_author', $id );
				$title = get_the_title( $id );
				// Claimed by a real professional (live): no longer demo content.
				if ( ! in_array( $owner, $demo_users, true ) && ! user_can( $owner, 'manage_options' ) ) {
					$rows[] = self::row( Step::KEEP, $title, __( 'Kept: the listing now belongs to a real user.', 'slimming-plus' ) );
					continue;
				}
				self::delete_photos( $id );
				self::delete_activity( $id );
				wp_delete_post( $id, true );
				$rows[] = self::row( Step::UPDATE, $title, __( 'Listing and photos deleted.', 'slimming-plus' ) );
			}
			foreach ( $demo_users as $uid ) {
				$user = get_userdata( $uid );
				if ( ! $user || 0 !== strpos( $user->user_login, self::LOGIN_PRE ) ) {
					continue;
				}
				if ( self::owns_content( $uid ) ) {
					$rows[] = self::row( Step::KEEP, $user->display_name, __( 'Kept: this account owns other content.', 'slimming-plus' ) );
					continue;
				}
				self::delete_membership( $uid );
				wp_delete_user( $uid );
				$rows[] = self::row( Step::UPDATE, $user->display_name, __( 'Demo account deleted.', 'slimming-plus' ) );
			}
			// Photos left without a listing (e.g. a failed install).
			foreach ( self::orphan_photos() as $aid ) {
				wp_delete_attachment( $aid, true );
			}
		} finally {
			self::quiet( false );
			delete_transient( self::LOCK );
		}

		return self::result( true, $rows ? __( 'Demo content removed.', 'slimming-plus' ) : __( 'No demo content found.', 'slimming-plus' ), $rows );
	}

	/**
	 * admin-post handler for the Install / Remove buttons.
	 *
	 * @return void
	 */
	public static function handle() {
		if ( ! current_user_can( AdminPage::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'slimming-plus' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::ACTION, self::NONCE );

		$do = isset( $_POST['spd_demo_do'] ) ? sanitize_key( wp_unslash( $_POST['spd_demo_do'] ) ) : '';
		if ( function_exists( 'wp_raise_memory_limit' ) ) {
			wp_raise_memory_limit( 'admin' );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- may be disabled on the host.
		}

		if ( 'install' === $do ) {
			$result = self::install( get_current_user_id() );
		} elseif ( 'remove' === $do && ! empty( $_POST['spd_demo_confirm'] ) ) {
			$result = self::remove();
		} else {
			$result = self::result( false, __( 'Tick the box to confirm the removal.', 'slimming-plus' ), [] );
		}
		set_transient( self::result_key(), $result, AdminPage::RESULT_TTL );

		wp_safe_redirect( add_query_arg( 'spd_demo', '1', AdminPage::page_url() ) . '#spd-demo' );
		exit;
	}

	/**
	 * The "Demo professionals" box on the setup screen.
	 *
	 * @return void
	 */
	public static function render_box() {
		echo '<h2 id="spd-demo">' . esc_html__( 'Demo professionals', 'slimming-plus' ) . '</h2>';
		echo '<p>' . esc_html__( 'Adds 14 fictional professionals to preview the directory: pre-filled (claimable), free, Enhanced and Premium profiles, some featured, promoted and verified, with generated photos. Demo accounts get no e-mails and are not sent to any connected service. Remove them before launch: only demo items are deleted.', 'slimming-plus' ) . '</p>';

		// Read-only flag set by our own redirect; the data comes from a per-user transient.
		if ( isset( $_GET['spd_demo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$result = get_transient( self::result_key() );
			delete_transient( self::result_key() );
			if ( is_array( $result ) ) {
				printf(
					'<div class="notice %1$s inline"><p>%2$s</p></div>',
					esc_attr( ! empty( $result['ok'] ) ? 'notice-success' : 'notice-error' ),
					esc_html( isset( $result['message'] ) ? $result['message'] : '' )
				);
				self::render_rows( isset( $result['rows'] ) && is_array( $result['rows'] ) ? $result['rows'] : [] );
			}
		}

		$have  = self::installed();
		$count = count( $have );
		$total = count( self::data() );
		/* translators: 1: demo profiles on the site, 2: demo profiles available. */
		echo '<p><strong>' . esc_html( sprintf( __( 'On this site: %1$d of %2$d demo profiles.', 'slimming-plus' ), $count, $total ) ) . '</strong></p>';

		$why = self::unavailable();
		if ( '' !== $why ) {
			echo '<p><em>' . esc_html( $why ) . '</em></p>';
		} elseif ( $count < $total ) {
			self::open_form( 'install' );
			submit_button( $count ? __( 'Add the missing demo profiles', 'slimming-plus' ) : __( 'Install demo professionals', 'slimming-plus' ), 'secondary', 'submit', false );
			echo '</form>';
		} elseif ( self::outdated( $have ) ) {
			echo '<p>' . esc_html__( 'These demo profiles come from an earlier version: some have no plan package or lack the newer example details (FAQs, opening hours, video).', 'slimming-plus' ) . '</p>';
			self::open_form( 'install' );
			submit_button( __( 'Update the demo profiles', 'slimming-plus' ), 'secondary', 'submit', false );
			echo '</form>';
		}

		if ( $count > 0 ) {
			self::open_form( 'remove' );
			echo '<p><label><input type="checkbox" name="spd_demo_confirm" value="1" required> ' . esc_html__( 'Delete the demo listings, their photos and the demo accounts.', 'slimming-plus' ) . '</label></p>';
			submit_button( __( 'Remove demo professionals', 'slimming-plus' ), 'delete', 'submit', false );
			echo '</form>';
		}
	}

	/**
	 * @param array $pro      One demo row.
	 * @param int   $staff_id Owner of pre-filled listings.
	 *
	 * @return array Result row.
	 */
	private static function install_one( array $pro, $staff_id ) {
		$owner = $staff_id;
		if ( 'prefilled' !== $pro['plan'] ) {
			$owner = self::ensure_user( $pro );
			if ( is_wp_error( $owner ) ) {
				return self::row( Step::ERROR, $pro['name'], $owner->get_error_message() );
			}
		}

		$bio = (string) ( $pro['bio'] ?? '' ) . "\n\n" . __( 'This is a sample profile, created to preview the directory.', 'slimming-plus' );
		$id  = wp_insert_post(
			[
				'post_type'    => 'rtcl_listing',
				'post_status'  => 'publish',
				'post_title'   => sanitize_text_field( $pro['name'] ),
				'post_content' => wp_kses_post( $bio ),
				'post_excerpt' => sanitize_text_field( $pro['excerpt'] ?? '' ),
				'post_author'  => $owner,
			],
			true
		);
		if ( is_wp_error( $id ) ) {
			return self::row( Step::ERROR, $pro['name'], $id->get_error_message() );
		}

		update_post_meta( $id, self::META_KEY, $pro['key'] );
		self::delete_activity( $id );
		update_post_meta( $id, '_rtcl_form_id', self::form_id() );
		update_post_meta( $id, 'never_expires', 1 );
		update_post_meta( $id, 'phone', '+447700900' . str_pad( (string) ( abs( crc32( $pro['key'] ) ) % 1000 ), 3, '0', STR_PAD_LEFT ) );
		update_post_meta( $id, 'email', $pro['key'] . '@example.com' );
		update_post_meta( $id, 'website', 'https://example.com/' . $pro['key'] );
		update_post_meta( $id, 'latitude', (string) (float) $pro['lat'] );
		update_post_meta( $id, 'longitude', (string) (float) $pro['lng'] );

		foreach ( (array) ( $pro['coverage'] ?? [] ) as $value ) {
			if ( in_array( $value, [ 'local', 'region', 'nationwide', 'online' ], true ) ) {
				add_post_meta( $id, 'sp_coverage', $value );
			}
		}
		self::set_text( $id, 'sp_coverage_areas', $pro['areas'] ?? '' );
		self::set_text( $id, 'sp_services', $pro['services'] ?? '' );
		self::set_repeater( $id, 'sp_qualifications', $pro['qualifications'] ?? [], [ 'sp_qualification', 'sp_qualification_body', 'sp_qualification_year' ] );
		self::set_repeater( $id, 'sp_memberships', $pro['memberships'] ?? [], [ 'sp_membership_body', 'sp_membership_number' ] );
		self::set_repeater( $id, 'sp_registrations', $pro['registrations'] ?? [], [ 'sp_registration_body', 'sp_registration_number' ] );
		if ( in_array( $pro['plan'], [ 'enhanced', 'premium' ], true ) ) {
			update_post_meta( $id, '_rtcl_social_profiles', [ 'facebook' => 'https://facebook.com/', 'instagram' => 'https://instagram.com/' ] );
		}
		self::set_extras( $id, $pro );

		self::set_terms( $id, 'rtcl_category', $pro['category'] ?? '' );
		self::set_terms( $id, 'rtcl_location', $pro['town'] ?? '' );
		$town = get_term_by( 'slug', (string) ( $pro['town'] ?? '' ), 'rtcl_location' );
		if ( $town ) {
			update_post_meta( $id, 'address', $town->name );
		}

		$until = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) + self::DAYS * DAY_IN_SECONDS ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- CL stores local time.
		if ( ! empty( $pro['featured'] ) ) {
			update_post_meta( $id, 'featured', 1 );
			update_post_meta( $id, 'feature_expiry_date', $until );
		}
		if ( ! empty( $pro['top'] ) && Plugin::cl_pro_active() ) {
			update_post_meta( $id, '_top', 1 );
			update_post_meta( $id, '_top_expiry_date', $until );
		}
		if ( ! empty( $pro['verified'] ) && class_exists( VerifiedBadge::class ) ) {
			update_post_meta( $id, VerifiedBadge::META, 'yes' );
			update_post_meta( $id, VerifiedBadge::META_BY, $staff_id );
			update_post_meta( $id, VerifiedBadge::META_AT, time() );
		}

		$detail = [ ucfirst( $pro['plan'] ) ];
		if ( in_array( $pro['plan'], [ 'enhanced', 'premium' ], true ) ) {
			$detail[] = self::ensure_membership( $owner, $pro['plan'] ) ? __( 'membership 1 year', 'slimming-plus' ) : __( 'no membership (Store missing)', 'slimming-plus' );
		}
		$photos = min( 8, absint( $pro['photos'] ?? 0 ) );
		$made   = 0;
		for ( $n = 1; $n <= $photos; $n++ ) {
			$made += self::add_photo( $id, $pro, $n ) ? 1 : 0;
		}
		/* translators: %d: number of photos. */
		$detail[] = sprintf( _n( '%d photo', '%d photos', $made, 'slimming-plus' ), $made );

		return self::row( Step::CREATE, $pro['name'], implode( ', ', $detail ) );
	}

	/**
	 * Bring a demo profile an earlier version installed up to date: the plan's package (fields limited to
	 * a plan stay locked without it) and the newer example details. Only adds what is missing.
	 *
	 * @param array $pro Demo row.
	 * @param int   $id  Demo listing.
	 *
	 * @return array Result row.
	 */
	private static function top_up( array $pro, $id ) {
		$owner = (int) get_post_field( 'post_author', $id );
		$added = [];
		if ( get_user_meta( $owner, self::META_KEY, true ) === $pro['key'] ) {
			if ( self::needs_payment( $pro, $owner ) && self::ensure_membership( $owner, $pro['plan'] ) && ! self::needs_payment( $pro, $owner ) ) {
				$added[] = __( 'plan package', 'slimming-plus' );
			}
			if ( self::missing_extras( $pro, $id ) ) {
				self::set_extras( $id, $pro );
				$added[] = __( 'example details', 'slimming-plus' );
			}
		}

		return $added
			/* translators: %s: what was added. */
			? self::row( Step::CREATE, $pro['name'], sprintf( __( 'Added: %s.', 'slimming-plus' ), implode( ', ', $added ) ) )
			: self::row( Step::OK, $pro['name'], __( 'Already on the site.', 'slimming-plus' ) );
	}

	/**
	 * Does an installed demo profile lack something top_up() adds?
	 *
	 * @param array<string, int> $have Demo listing ids by key.
	 *
	 * @return bool
	 */
	private static function outdated( array $have ) {
		foreach ( self::data() as $key => $pro ) {
			if ( empty( $have[ $key ] ) ) {
				continue;
			}
			$owner = (int) get_post_field( 'post_author', $have[ $key ] );
			if ( get_user_meta( $owner, self::META_KEY, true ) === $key
				&& ( self::missing_extras( $pro, $have[ $key ] ) || self::needs_payment( $pro, $owner ) ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Example details of the newer fields, by meta key: FAQs, opening hours, video link.
	 *
	 * @param array $pro Demo row.
	 *
	 * @return array<string, array>
	 */
	private static function extras( array $pro ) {
		$out  = [];
		$faqs = [];
		foreach ( isset( $pro['faqs'] ) ? (array) $pro['faqs'] : [] as $faq ) {
			$faq = array_values( (array) $faq );
			if ( ! empty( $faq[0] ) && ! empty( $faq[1] ) ) {
				$faqs[] = [
					'sp_faq_question' => sanitize_text_field( (string) $faq[0] ),
					'sp_faq_answer'   => sanitize_textarea_field( (string) $faq[1] ),
				];
			}
		}
		if ( $faqs ) {
			$out['sp_faqs'] = $faqs;
		}
		$days = [];
		foreach ( isset( $pro['hours'] ) ? (array) $pro['hours'] : [] as $day => $time ) {
			// Day 0 = Sunday … 6 = Saturday, "HH:MM-HH:MM" (CL's saved format).
			if ( absint( $day ) <= 6 && preg_match( '/^(\d{2}:\d{2})-(\d{2}:\d{2})$/', (string) $time, $m ) ) {
				$days[ absint( $day ) ] = [ 'open' => true, 'times' => [ [ 'start' => $m[1], 'end' => $m[2] ] ] ];
			}
		}
		if ( $days ) {
			$out['_rtcl_bhs'] = [ 'active' => true, 'type' => 'selective', 'days' => $days ];
		}
		$video = isset( $pro['video'] ) ? esc_url_raw( (string) $pro['video'], [ 'https' ] ) : '';
		if ( '' !== $video ) {
			$out['_rtcl_video_urls'] = [ $video ];
		}

		return $out;
	}

	/**
	 * @param array $pro Demo row.
	 * @param int   $id  Listing.
	 *
	 * @return bool
	 */
	private static function missing_extras( array $pro, $id ) {
		foreach ( array_keys( self::extras( $pro ) ) as $key ) {
			if ( ! metadata_exists( 'post', $id, $key ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Save the example details the listing does not have yet.
	 *
	 * @param int   $id  Listing.
	 * @param array $pro Demo row.
	 *
	 * @return void
	 */
	private static function set_extras( $id, array $pro ) {
		foreach ( self::extras( $pro ) as $key => $value ) {
			if ( ! metadata_exists( 'post', $id, $key ) ) {
				update_post_meta( $id, $key, wp_slash( $value ) );
			}
		}
	}

	/**
	 * Demo account for a claimed / paid professional.
	 *
	 * @param array $pro Demo row.
	 *
	 * @return int|\WP_Error
	 */
	private static function ensure_user( array $pro ) {
		$login = self::LOGIN_PRE . $pro['key'];
		$uid   = username_exists( $login );
		if ( $uid ) {
			if ( get_user_meta( $uid, self::META_KEY, true ) !== $pro['key'] ) {
				return new \WP_Error( 'spd_demo_user', __( 'A non-demo account already uses the demo username.', 'slimming-plus' ) );
			}

			return (int) $uid;
		}
		$parts = explode( ' ', preg_replace( '/^Dr\s+/', '', $pro['name'] ), 2 );
		$uid   = wp_insert_user(
			[
				'user_login'   => $login,
				'user_email'   => $pro['key'] . '@example.com',
				'user_pass'    => wp_generate_password( 32, true, true ),
				'role'         => 'subscriber',
				'display_name' => $pro['name'],
				'first_name'   => $parts[0],
				'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
			]
		);
		if ( is_wp_error( $uid ) ) {
			return $uid;
		}
		update_user_meta( $uid, self::META_KEY, $pro['key'] );
		update_user_meta( $uid, '_rtcl_user_type', 'seller' );

		return (int) $uid;
	}

	/**
	 * Active Store membership for a paid demo professional, with a £0 demo order for the matching setup
	 * package (Store reads the member's package from it, for fields limited to a plan).
	 * Gets the image count of that package, as a real purchase does.
	 * Promotion credits are left out: the demo listing already carries its Featured / Top.
	 *
	 * @param int    $uid  Demo user.
	 * @param string $plan Package setup key (enhanced / premium).
	 *
	 * @return bool
	 */
	private static function ensure_membership( $uid, $plan ) {
		global $wpdb;
		$table = $wpdb->prefix . 'rtcl_membership';
		if ( ! Plugin::cl_store_active() || $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return false;
		}
		$exists = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE user_id = %d', $table, $uid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $exists ) {
			$exists = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				[
					'user_id'      => $uid,
					'ads'          => 1,
					'posted_ads'   => 1,
					'expiry_date'  => gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) + self::DAYS * DAY_IN_SECONDS ), // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
					'member_since' => current_time( 'mysql' ),
				],
				[ '%d', '%d', '%d', '%s', '%s' ]
			);
		}
		if ( $exists ) {
			self::set_membership_images( $uid, $plan );
			self::ensure_payment( $uid, $plan );
		}

		return (bool) $exists;
	}

	/**
	 * Does a paid demo professional's membership lack its demo order (while the package exists)?
	 *
	 * @param array $pro Demo row.
	 * @param int   $uid Demo user.
	 *
	 * @return bool
	 */
	private static function needs_payment( array $pro, $uid ) {
		return in_array( $pro['plan'], [ 'enhanced', 'premium' ], true ) && Plugin::cl_store_active()
			&& ! self::demo_payments( $uid ) && PricingStep::find( $pro['plan'] );
	}

	/**
	 * Demo orders of a demo user.
	 *
	 * @param int $uid Demo user.
	 *
	 * @return int[]
	 */
	private static function demo_payments( $uid ) {
		return array_map(
			'intval',
			get_posts(
				[
					'post_type'        => rtcl()->post_type_payment,
					'post_status'      => array_values( get_post_stati() ),
					'author'           => $uid,
					'posts_per_page'   => 20,
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => true,
					'meta_key'         => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				]
			)
		);
	}

	/**
	 * Completed £0 order for the package, once, linked to the membership. Marked as applied before its
	 * status is set, so Store adds no ads, days or promotions for it.
	 *
	 * @param int    $uid  Demo user.
	 * @param string $plan Package setup key.
	 *
	 * @return void
	 */
	private static function ensure_payment( $uid, $plan ) {
		$package = PricingStep::find( $plan );
		if ( ! $package || self::demo_payments( $uid ) || ! function_exists( 'rtclStore' ) ) {
			return;
		}
		$membership = rtclStore()->factory->get_membership( $uid );
		if ( ! $membership || ! method_exists( $membership, 'update_meta' ) ) {
			return;
		}
		$order_id = wp_insert_post(
			[
				'post_type'   => rtcl()->post_type_payment,
				'post_status' => 'rtcl-completed',
				'post_title'  => __( 'Demo order (sample profile, no payment)', 'slimming-plus' ),
				'post_author' => $uid,
				'ping_status' => 'closed',
				'meta_input'  => [
					self::META_KEY => 1,
					'customer_id'  => $uid,
					'_pricing_id'  => $package,
					'payment_type' => 'membership',
					'amount'       => 0,
					'_applied'     => 1,
				],
			]
		);
		if ( $order_id && ! is_wp_error( $order_id ) ) {
			$membership->update_meta( '_rtcl_order_ids', [ (int) $order_id ] );
			if ( method_exists( $membership, 'cacheClear' ) ) {
				$membership->cacheClear();
			}
		}
	}

	/**
	 * Copy the package's "images per listing" to the demo membership (Store reads it in the form).
	 * Skipped quietly when the package or Store's membership model is missing (site default applies).
	 *
	 * @param int    $uid  Demo user.
	 * @param string $plan Package setup key.
	 *
	 * @return void
	 */
	private static function set_membership_images( $uid, $plan ) {
		if ( ! function_exists( 'rtclStore' ) || ! class_exists( PricingStep::class ) ) {
			return;
		}
		$package = get_posts(
			[
				'post_type'        => 'rtcl_pricing',
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					[
						'key'   => PricingStep::META_KEY,
						'value' => (string) $plan,
					],
				],
			]
		);
		$store = rtclStore();
		if ( ! $package || ! isset( $store->factory ) || ! method_exists( $store->factory, 'get_membership' ) ) {
			return;
		}
		$membership = $store->factory->get_membership( $uid );
		if ( ! $membership || ! method_exists( $membership, 'update_meta' ) ) {
			return;
		}
		$count = absint( get_post_meta( (int) $package[0], '_rtcl_image_count', true ) );
		if ( $count ) {
			$membership->update_meta( '_rtcl_image_count', $count );
		} elseif ( method_exists( $membership, 'delete_meta' ) ) {
			$membership->delete_meta( '_rtcl_image_count' );
		}
		if ( method_exists( $membership, 'cacheClear' ) ) {
			$membership->cacheClear();
		}
	}

	/**
	 * @param int $uid Demo user.
	 *
	 * @return void
	 */
	private static function delete_membership( $uid ) {
		global $wpdb;
		if ( function_exists( 'rtcl' ) ) {
			foreach ( self::demo_payments( $uid ) as $order_id ) {
				wp_delete_post( $order_id, true );
			}
		}
		$table = $wpdb->prefix . 'rtcl_membership';
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return;
		}
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM %i WHERE user_id = %d', $table, $uid ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $ids as $mid ) {
			$meta = $wpdb->prefix . 'rtcl_membership_meta';
			if ( $meta === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $meta ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->delete( $meta, [ 'membership_id' => (int) $mid ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
		$wpdb->delete( $table, [ 'user_id' => $uid ], [ '%d' ] ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Generated photo: n = 1 is a portrait silhouette, the rest are abstract gallery images.
	 *
	 * @param int   $listing_id Listing.
	 * @param array $pro        Demo row.
	 * @param int   $n          Photo number.
	 *
	 * @return bool
	 */
	private static function add_photo( $listing_id, array $pro, $n ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) || ! function_exists( 'imagejpeg' ) ) {
			return false;
		}
		$rgb = array_map( 'absint', array_slice( array_values( (array) ( $pro['colour'] ?? [] ) ), 0, 3 ) );
		$rgb = 3 === count( $rgb ) ? array_map( static function ( $c ) { return min( 255, $c ); }, $rgb ) : [ 0, 120, 200 ];
		$w   = 1 === $n ? 900 : 1200;
		$h   = 1 === $n ? 900 : 800;
		$im  = imagecreatetruecolor( $w, $h );
		mt_srand( crc32( $pro['key'] . '-' . $n ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand -- same picture every install.

		// Vertical gradient from the colour to a light tint.
		for ( $y = 0; $y < $h; $y++ ) {
			$t = $y / $h;
			$c = imagecolorallocate( $im, (int) ( $rgb[0] + ( 235 - $rgb[0] ) * $t * 0.7 ), (int) ( $rgb[1] + ( 240 - $rgb[1] ) * $t * 0.7 ), (int) ( $rgb[2] + ( 245 - $rgb[2] ) * $t * 0.7 ) );
			imageline( $im, 0, $y, $w, $y, $c );
		}
		if ( 1 === $n ) {
			$white = imagecolorallocatealpha( $im, 255, 255, 255, 30 );
			imagefilledellipse( $im, 450, 360, 300, 330, $white );
			imagefilledellipse( $im, 450, 900, 640, 560, $white );
		} else {
			for ( $i = 0; $i < 7; $i++ ) {
				$c = imagecolorallocatealpha( $im, 255, 255, 255, mt_rand( 70, 110 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand
				$s = mt_rand( 120, 420 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand
				imagefilledellipse( $im, mt_rand( 0, $w ), mt_rand( 0, $h ), $s, $s, $c ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand
			}
		}
		mt_srand(); // phpcs:ignore WordPress.WP.AlternativeFunctions.rand_seeding_mt_srand
		ob_start();
		imagejpeg( $im, null, 82 );
		$bits = ob_get_clean();
		imagedestroy( $im );

		$up = wp_upload_bits( 'spdemo-' . $pro['key'] . '-' . $n . '.jpg', null, $bits );
		if ( ! empty( $up['error'] ) ) {
			return false;
		}
		/* translators: 1: professional's name, 2: photo number. */
		$title = sprintf( __( '%1$s – demo photo %2$d', 'slimming-plus' ), $pro['name'], $n );
		$aid   = wp_insert_attachment(
			[
				'post_mime_type' => 'image/jpeg',
				'post_title'     => $title,
				'post_status'    => 'inherit',
				'menu_order'     => $n,
			],
			$up['file'],
			$listing_id,
			true
		);
		if ( is_wp_error( $aid ) ) {
			wp_delete_file( $up['file'] );
			return false;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $up['file'] ) );
		update_post_meta( $aid, '_rtcl_attachment_type', 'image' );
		update_post_meta( $aid, self::META_PHOTO, 1 );

		return true;
	}

	/**
	 * @param int $listing_id Listing.
	 *
	 * @return void
	 */
	private static function delete_photos( $listing_id ) {
		foreach ( get_children( [ 'post_parent' => $listing_id, 'post_type' => 'attachment', 'fields' => 'ids' ] ) as $aid ) {
			if ( get_post_meta( $aid, self::META_PHOTO, true ) ) {
				wp_delete_attachment( $aid, true );
			}
		}
	}

	/**
	 * BuddyBoss posts each new listing to the community feed: demo listings stay out of it.
	 *
	 * @param int $listing_id Listing.
	 *
	 * @return void
	 */
	private static function delete_activity( $listing_id ) {
		if ( function_exists( 'bp_activity_delete' ) && function_exists( 'bp_is_active' ) && bp_is_active( 'activity' ) ) {
			bp_activity_delete(
				[
					'type'              => 'new_rtcl_listing',
					'secondary_item_id' => (int) $listing_id,
				]
			);
		}
	}

	/**
	 * @return int[]
	 */
	private static function orphan_photos() {
		$ids = get_posts(
			[
				'post_type'        => 'attachment',
				'post_status'      => 'inherit',
				'posts_per_page'   => 200,
				'fields'           => 'ids',
				'meta_key'         => self::META_PHOTO, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'suppress_filters' => true,
			]
		);

		return array_values(
			array_filter(
				$ids,
				static function ( $aid ) {
					$parent = (int) wp_get_post_parent_id( $aid );
					return ! $parent || ! get_post( $parent );
				}
			)
		);
	}

	/**
	 * @return int[]
	 */
	private static function demo_users() {
		return array_map(
			'intval',
			get_users(
				[
					'meta_key' => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'fields'   => 'ID',
					'number'   => 200,
				]
			)
		);
	}

	/**
	 * Does a demo user own anything that is not demo content (claimed listings, posts…)?
	 *
	 * @param int $uid User.
	 *
	 * @return bool
	 */
	private static function owns_content( $uid ) {
		global $wpdb;
		$count = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i p
				LEFT JOIN %i k ON k.post_id = p.ID AND k.meta_key = %s
				LEFT JOIN %i f ON f.post_id = p.ID AND f.meta_key = %s
				WHERE p.post_author = %d AND k.meta_id IS NULL AND f.meta_id IS NULL AND p.post_type NOT IN ( %s, %s )',
				$wpdb->posts,
				$wpdb->postmeta,
				self::META_KEY,
				$wpdb->postmeta,
				self::META_PHOTO,
				$uid,
				'revision',
				'nav_menu_item'
			)
		);

		return (int) $count > 0;
	}

	/**
	 * @param int    $id    Listing.
	 * @param string $key   Meta key.
	 * @param string $value Multi-line text.
	 *
	 * @return void
	 */
	private static function set_text( $id, $key, $value ) {
		$value = sanitize_textarea_field( (string) $value );
		if ( '' !== $value ) {
			update_post_meta( $id, $key, $value );
		}
	}

	/**
	 * @param int    $id     Listing.
	 * @param string $key    Repeater meta key.
	 * @param array  $items  Rows of values, in sub-field order.
	 * @param array  $fields Sub-field names.
	 *
	 * @return void
	 */
	private static function set_repeater( $id, $key, $items, array $fields ) {
		$rows = [];
		foreach ( (array) $items as $item ) {
			$item = array_values( (array) $item );
			$row  = [];
			foreach ( $fields as $i => $field ) {
				$row[ $field ] = sanitize_text_field( isset( $item[ $i ] ) ? (string) $item[ $i ] : '' );
			}
			$rows[] = $row;
		}
		if ( $rows ) {
			update_post_meta( $id, $key, $rows );
		}
	}

	/**
	 * Term by slug plus its ancestors (as CL saves them).
	 *
	 * @param int    $id       Listing.
	 * @param string $taxonomy Taxonomy.
	 * @param string $slug     Term slug.
	 *
	 * @return void
	 */
	private static function set_terms( $id, $taxonomy, $slug ) {
		$term = get_term_by( 'slug', (string) $slug, $taxonomy );
		if ( $term ) {
			wp_set_object_terms( $id, array_merge( [ (int) $term->term_id ], array_map( 'intval', get_ancestors( $term->term_id, $taxonomy, 'taxonomy' ) ) ), $taxonomy );
		}
	}

	/**
	 * @return int
	 */
	private static function form_id() {
		if ( ! class_exists( '\Rtcl\Services\FormBuilder\FBHelper' ) || ! method_exists( '\Rtcl\Services\FormBuilder\FBHelper', 'getDefaultForm' ) ) {
			return 0;
		}
		$form = \Rtcl\Services\FormBuilder\FBHelper::getDefaultForm();
		$id   = $form ? $form->id : 0;

		return (int) $id;
	}

	/**
	 * Block e-mails, outgoing HTTP and WP Fusion's sign-up sync while demo content changes.
	 *
	 * @param bool $on Start or stop.
	 *
	 * @return void
	 */
	private static function quiet( $on ) {
		$hooks = [
			[ 'pre_wp_mail', '__return_false' ],
			[ 'pre_http_request', [ __CLASS__, 'block_http' ] ],
			[ 'wpf_user_register', '__return_null' ],
		];
		foreach ( $hooks as $hook ) {
			if ( $on ) {
				add_filter( $hook[0], $hook[1], PHP_INT_MAX );
			} else {
				remove_filter( $hook[0], $hook[1], PHP_INT_MAX );
			}
		}
		// GamiPress: no sign-up points (and no points e-mail) for demo accounts.
		static $gamipress = false;
		if ( $on && function_exists( 'gamipress_register_listener' ) && false !== has_action( 'user_register', 'gamipress_register_listener' ) ) {
			$gamipress = has_action( 'user_register', 'gamipress_register_listener' );
			remove_action( 'user_register', 'gamipress_register_listener', $gamipress );
		} elseif ( ! $on && false !== $gamipress ) {
			add_action( 'user_register', 'gamipress_register_listener', $gamipress );
			$gamipress = false;
		}
	}

	/**
	 * @return \WP_Error
	 */
	public static function block_http() {
		return new \WP_Error( 'spd_demo_quiet', 'Blocked while demo content is installed.' );
	}

	/**
	 * @return bool
	 */
	private static function lock() {
		if ( get_transient( self::LOCK ) ) {
			return false;
		}
		set_transient( self::LOCK, 1, self::LOCK_TTL );

		return true;
	}

	/**
	 * @param string $mode install|remove.
	 *
	 * @return void
	 */
	private static function open_form( $mode ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="spd_demo_do" value="' . esc_attr( $mode ) . '">';
		wp_nonce_field( self::ACTION, self::NONCE );
	}

	/**
	 * @param array $rows Result rows.
	 *
	 * @return void
	 */
	private static function render_rows( array $rows ) {
		if ( ! $rows ) {
			return;
		}
		$labels = [
			Step::CREATE => __( 'Created', 'slimming-plus' ),
			Step::UPDATE => __( 'Removed', 'slimming-plus' ),
			Step::OK     => __( 'Already OK', 'slimming-plus' ),
			Step::KEEP   => __( 'Kept', 'slimming-plus' ),
			Step::ERROR  => __( 'Error', 'slimming-plus' ),
		];
		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $row ) {
			$status = isset( $row['status'] ) ? (string) $row['status'] : '';
			printf(
				'<tr><td><strong>%1$s</strong></td><td>%2$s</td><td>%3$s</td></tr>',
				esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status ),
				esc_html( isset( $row['target'] ) ? $row['target'] : '' ),
				esc_html( isset( $row['detail'] ) ? $row['detail'] : '' )
			);
		}
		echo '</tbody></table>';
	}

	/**
	 * @param string $status Step status.
	 * @param string $target Item.
	 * @param string $detail Detail.
	 *
	 * @return array
	 */
	private static function row( $status, $target, $detail ) {
		return [ 'status' => $status, 'target' => (string) $target, 'detail' => (string) $detail ];
	}

	/**
	 * @param bool   $ok      Success.
	 * @param string $message Summary.
	 * @param array  $rows    Rows.
	 *
	 * @return array
	 */
	private static function result( $ok, $message, array $rows ) {
		return [ 'ok' => (bool) $ok, 'message' => (string) $message, 'rows' => $rows ];
	}

	/**
	 * @return string
	 */
	private static function result_key() {
		return 'spd_demo_result_' . get_current_user_id();
	}
}
