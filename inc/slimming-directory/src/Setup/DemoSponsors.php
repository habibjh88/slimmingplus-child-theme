<?php
/**
 * Demo sponsors and banners: invented organisations (data/demo-sponsors.php) as active category sponsors
 * (category pages, search results, Partnerships page) and as community banners. Never part of
 * "Run setup": an admin clicks Install / Remove on Tools → Slimming Plus setup.
 *
 * Everything is tagged like the demo professionals (DemoContent::META_KEY on records and banners,
 * DemoContent::META_PHOTO on pictures) and Remove deletes only tagged items. A category that already has
 * a sponsor is left alone. No order is made and no e-mail is sent.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup;

use SlimmingPlus\Directory\Plugin;
use SlimmingPlus\Directory\Promotions\CommunityBanners;
use SlimmingPlus\Directory\Setup\Steps\PagesStep;
use SlimmingPlus\Directory\Setup\Steps\Step;

defined( 'ABSPATH' ) || exit;

final class DemoSponsors {

	const ACTION      = 'spd_demo_sponsors';
	const NONCE       = 'spd_demo_sponsors_nonce';
	const DAYS        = 365;
	const SPONSORSHIP = '\RtclStore\Sponsorship\Sponsorship';
	const ACCOUNT     = '\RtclStore\Sponsorship\SponsorshipAccount';

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, [ __CLASS__, 'handle' ] );
	}

	/**
	 * @return array<string, array> Rows with a safe key and a name, by key.
	 */
	public static function data() {
		$rows = include SPD_PATH . 'data/demo-sponsors.php';
		$out  = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			if ( is_array( $row ) && ! empty( $row['name'] ) && preg_match( '/^[a-z0-9-]{1,40}$/', (string) ( $row['key'] ?? '' ) ) ) {
				$out[ $row['key'] ] = $row;
			}
		}

		return $out;
	}

	/**
	 * Can sponsored categories be shown (Store with the feature on)?
	 *
	 * @return bool
	 */
	private static function has_sponsorship() {
		return Plugin::cl_store_active() && class_exists( self::SPONSORSHIP ) && class_exists( self::ACCOUNT )
			&& method_exists( self::SPONSORSHIP, 'is_enabled' ) && method_exists( self::SPONSORSHIP, 'is_category_taken' )
			&& call_user_func( [ self::SPONSORSHIP, 'is_enabled' ] ) && post_type_exists( constant( self::SPONSORSHIP . '::POST_TYPE' ) );
	}

	/**
	 * @return string[] Post types this class creates that exist now.
	 */
	private static function types() {
		$types = [ CommunityBanners::POST_TYPE ];
		if ( class_exists( self::SPONSORSHIP ) ) {
			$types[] = constant( self::SPONSORSHIP . '::POST_TYPE' );
		}

		return array_values( array_filter( $types, 'post_type_exists' ) );
	}

	/**
	 * Demo records on this site.
	 *
	 * @param string $type Post type.
	 *
	 * @return array<string, int> Demo key => post id.
	 */
	public static function installed( $type ) {
		$ids = get_posts(
			[
				'post_type'        => $type,
				'post_status'      => array_values( array_diff( array_keys( get_post_stati() ), [ 'auto-draft', 'inherit' ] ) ),
				'posts_per_page'   => 200,
				'fields'           => 'ids',
				'meta_key'         => DemoContent::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'no_found_rows'    => true,
				'suppress_filters' => true,
			]
		);
		$out = [];
		foreach ( $ids as $id ) {
			$out[ (string) get_post_meta( $id, DemoContent::META_KEY, true ) ] = (int) $id;
		}

		return $out;
	}

	/**
	 * Why the demo sponsors cannot be installed now, or ''.
	 *
	 * @return string
	 */
	public static function unavailable() {
		if ( ! post_type_exists( CommunityBanners::POST_TYPE ) ) {
			return __( 'The community banners are switched off or BuddyBoss is not active.', 'slimming-plus' );
		}
		if ( ! self::has_sponsorship() || ! get_term_by( 'slug', 'fitness', 'rtcl_category' ) || ! PagesStep::page_id( 'partnerships' ) ) {
			return __( 'Run setup first: category sponsorship, the categories and the Partnerships page are needed.', 'slimming-plus' );
		}

		return '';
	}

	/**
	 * Install what is missing.
	 *
	 * @param int $staff_id Owner of the records; must be an administrator.
	 *
	 * @return array{ok: bool, message: string, rows: array}
	 */
	public static function install( $staff_id ) {
		$staff_id = absint( $staff_id );
		$why      = self::unavailable();
		if ( '' === $why && ! user_can( $staff_id, AdminPage::CAPABILITY ) ) {
			$why = __( 'The owner of the demo sponsors must be an administrator.', 'slimming-plus' );
		}
		if ( '' !== $why ) {
			return DemoContent::result( false, $why, [] );
		}

		return self::locked(
			static function () use ( $staff_id ) {
				$rows    = [];
				$records = self::installed( constant( self::SPONSORSHIP . '::POST_TYPE' ) );
				$banners = self::installed( CommunityBanners::POST_TYPE );
				$url     = (string) get_permalink( PagesStep::page_id( 'partnerships' ) );
				foreach ( self::data() as $key => $org ) {
					$rows[] = isset( $records[ $key ] )
						? DemoContent::row( Step::OK, $org['name'], __( 'Category sponsor: already on the site.', 'slimming-plus' ) )
						: self::add_sponsor( $org, $staff_id, $url );
					$rows[] = isset( $banners[ $key ] )
						? DemoContent::row( Step::OK, $org['name'], __( 'Community banner: already on the site.', 'slimming-plus' ) )
						: self::add_banner( $org, $staff_id, $url );
				}
				$errors = count( wp_list_filter( $rows, [ 'status' => Step::ERROR ] ) );

				return DemoContent::result( 0 === $errors, $errors ? __( 'Demo sponsors installed with errors.', 'slimming-plus' ) : __( 'Demo sponsors and banners installed.', 'slimming-plus' ), $rows );
			}
		);
	}

	/**
	 * Remove the demo sponsors, banners and their pictures (tagged items only).
	 *
	 * @return array{ok: bool, message: string, rows: array}
	 */
	public static function remove() {
		return self::locked(
			static function () {
				$rows = [];
				foreach ( self::types() as $type ) {
					foreach ( self::installed( $type ) as $id ) {
						$title = wp_specialchars_decode( (string) get_the_title( $id ), ENT_QUOTES );
						self::delete( $id );
						$rows[] = DemoContent::row(
							Step::UPDATE,
							$title,
							CommunityBanners::POST_TYPE === $type ? __( 'Community banner deleted.', 'slimming-plus' ) : __( 'Category sponsor deleted.', 'slimming-plus' )
						);
					}
				}

				return DemoContent::result( true, $rows ? __( 'Demo sponsors and banners removed.', 'slimming-plus' ) : __( 'No demo sponsors found.', 'slimming-plus' ), $rows );
			}
		);
	}

	/**
	 * Run a change under the demo lock, without e-mails or outgoing requests.
	 *
	 * @param callable $work Returns a result.
	 *
	 * @return array
	 */
	private static function locked( callable $work ) {
		if ( ! DemoContent::lock() ) {
			return DemoContent::result( false, __( 'Demo content is already being changed. Try again in a few minutes.', 'slimming-plus' ), [] );
		}
		DemoContent::quiet( true );
		try {
			return $work();
		} finally {
			DemoContent::quiet( false );
			delete_transient( DemoContent::LOCK );
		}
	}

	/**
	 * Delete a demo record with its demo pictures.
	 *
	 * @param int $id Record or banner.
	 *
	 * @return void
	 */
	private static function delete( $id ) {
		foreach ( get_children( [ 'post_parent' => $id, 'post_type' => 'attachment', 'fields' => 'ids' ] ) as $attachment ) {
			if ( get_post_meta( $attachment, DemoContent::META_PHOTO, true ) ) {
				wp_delete_attachment( $attachment, true );
			}
		}
		wp_delete_post( $id, true );
	}

	/**
	 * Active category sponsorship, as the admin's approval leaves it (no order).
	 *
	 * @param array  $org      Demo row.
	 * @param int    $staff_id Owner.
	 * @param string $url      Link.
	 *
	 * @return array Result row.
	 */
	private static function add_sponsor( array $org, $staff_id, $url ) {
		$term = get_term_by( 'slug', (string) ( $org['category'] ?? '' ), 'rtcl_category' );
		if ( ! $term ) {
			return DemoContent::row( Step::KEEP, $org['name'], __( 'Category sponsor: the category is missing, skipped.', 'slimming-plus' ) );
		}
		if ( call_user_func( [ self::SPONSORSHIP, 'is_category_taken' ], $term->term_id ) ) {
			return DemoContent::row( Step::KEEP, $org['name'], __( 'Category sponsor: the category already has a sponsor, skipped.', 'slimming-plus' ) );
		}
		$record = static function ( $name ) {
			return constant( self::SPONSORSHIP . '::' . $name );
		};
		$detail = static function ( $name ) {
			return constant( self::ACCOUNT . '::' . $name );
		};
		// Without a logo and an end date the Store shows nothing yet.
		$id = wp_insert_post(
			wp_slash(
				[
					'post_type'   => $record( 'POST_TYPE' ),
					'post_status' => 'publish',
					'post_title'  => $org['name'],
					'post_author' => $staff_id,
				]
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return DemoContent::row( Step::ERROR, $org['name'], $id->get_error_message() );
		}
		update_post_meta( $id, DemoContent::META_KEY, $org['key'] );
		$logo   = self::add_picture( $id, $org, 'logo.png' );
		$banner = self::add_picture( $id, $org, 'banner.jpg' );
		if ( ! $logo ) {
			self::delete( $id );

			return DemoContent::row( Step::ERROR, $org['name'], __( 'The logo could not be saved.', 'slimming-plus' ) );
		}
		$now  = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the Store keeps site time.
		$meta = [
			$record( 'META_CATEGORY' ) => (int) $term->term_id,
			$record( 'META_DAYS' )     => self::DAYS,
			$record( 'META_STARTS' )   => gmdate( 'Y-m-d H:i:s', $now ),
			$record( 'META_EXPIRES' )  => gmdate( 'Y-m-d H:i:s', $now + self::DAYS * DAY_IN_SECONDS ),
			$detail( 'META_ORG' )      => sanitize_text_field( $org['name'] ),
			$detail( 'META_LOGO' )     => $logo,
			$detail( 'META_BANNER' )   => $banner,
			$detail( 'META_MESSAGE' )  => sanitize_text_field( (string) ( $org['message'] ?? '' ) ),
			$detail( 'META_WEBSITE' )  => esc_url_raw( $url ),
		];
		foreach ( array_filter( $meta ) as $key => $value ) {
			update_post_meta( $id, $key, wp_slash( $value ) );
		}

		/* translators: %s: category */
		return DemoContent::row( Step::CREATE, $org['name'], sprintf( __( 'Category sponsor of "%s", 1 year.', 'slimming-plus' ), wp_specialchars_decode( $term->name, ENT_QUOTES ) ) );
	}

	/**
	 * @param array  $org      Demo row.
	 * @param int    $staff_id Owner.
	 * @param string $url      Link.
	 *
	 * @return array Result row.
	 */
	private static function add_banner( array $org, $staff_id, $url ) {
		$id = wp_insert_post(
			wp_slash(
				[
					'post_type'   => CommunityBanners::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => $org['name'],
					'post_author' => $staff_id,
				]
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return DemoContent::row( Step::ERROR, $org['name'], $id->get_error_message() );
		}
		update_post_meta( $id, DemoContent::META_KEY, $org['key'] );
		$image = self::add_picture( $id, $org, 'community.jpg' );
		if ( ! $image ) {
			self::delete( $id );

			return DemoContent::row( Step::ERROR, $org['name'], __( 'The banner image could not be saved.', 'slimming-plus' ) );
		}
		set_post_thumbnail( $id, $image );
		CommunityBanners::store(
			$id,
			[
				'text'   => $org['text'] ?? '',
				'url'    => $url,
				'button' => $org['button'] ?? '',
			]
		);

		return DemoContent::row( Step::CREATE, $org['name'], __( 'Community banner, all community pages.', 'slimming-plus' ) );
	}

	/**
	 * Copy a picture of the theme to the media library, attached to its record.
	 *
	 * @param int    $post_id Record or banner.
	 * @param array  $org     Demo row (its key is checked in data()).
	 * @param string $file    logo.png | banner.jpg | community.jpg.
	 *
	 * @return int Attachment id, 0 on failure.
	 */
	private static function add_picture( $post_id, array $org, $file ) {
		$source = SPD_PATH . 'data/demo-sponsors/' . $org['key'] . '-' . $file;
		$bits   = is_readable( $source ) ? file_get_contents( $source ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- file of this theme.
		if ( ! $bits ) {
			return 0;
		}
		$upload = wp_upload_bits( 'spdemo-' . $org['key'] . '-' . $file, null, $bits );
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$id = wp_insert_attachment(
			wp_slash(
				[
					'post_mime_type' => '.png' === substr( $file, -4 ) ? 'image/png' : 'image/jpeg',
					/* translators: %s: organisation */
					'post_title'     => sprintf( __( '%s – demo picture', 'slimming-plus' ), $org['name'] ),
					'post_status'    => 'inherit',
				]
			),
			$upload['file'],
			$post_id,
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $upload['file'] );

			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		update_post_meta( $id, DemoContent::META_PHOTO, 1 );
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );

		return (int) $id;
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
		AdminPage::raise_limits();
		if ( 'install' === $do ) {
			$result = self::install( get_current_user_id() );
		} elseif ( 'remove' === $do && ! empty( $_POST['spd_demo_confirm'] ) ) {
			$result = self::remove();
		} else {
			$result = DemoContent::result( false, __( 'Tick the box to confirm the removal.', 'slimming-plus' ), [] );
		}
		set_transient( self::result_key(), $result, AdminPage::RESULT_TTL );

		wp_safe_redirect( add_query_arg( 'spd_demo_sponsors', '1', AdminPage::page_url() ) . '#spd-demo-sponsors' );
		exit;
	}

	/**
	 * The "Demo sponsors and banners" box on the setup screen.
	 *
	 * @return void
	 */
	public static function render_box() {
		echo '<h2 id="spd-demo-sponsors">' . esc_html__( 'Demo sponsors and banners', 'slimming-plus' ) . '</h2>';
		echo '<p>' . esc_html__( 'Adds 4 invented organisations as category sponsors (category pages, search results and the Partnerships page) and as banners on the community pages. All texts say "sample" and all links go to the Partnerships page. Remove them before launch: only demo items are deleted.', 'slimming-plus' ) . '</p>';

		// Read-only flag set by our own redirect; the data comes from a per-user transient.
		if ( isset( $_GET['spd_demo_sponsors'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$result = get_transient( self::result_key() );
			delete_transient( self::result_key() );
			if ( is_array( $result ) ) {
				printf(
					'<div class="notice %1$s inline"><p>%2$s</p></div>',
					esc_attr( ! empty( $result['ok'] ) ? 'notice-success' : 'notice-error' ),
					esc_html( isset( $result['message'] ) ? $result['message'] : '' )
				);
				DemoContent::render_rows( isset( $result['rows'] ) && is_array( $result['rows'] ) ? $result['rows'] : [] );
			}
		}

		$count = 0;
		foreach ( self::types() as $type ) {
			$count += count( self::installed( $type ) );
		}
		$total = 2 * count( self::data() );
		/* translators: 1: demo items on the site, 2: demo items available. */
		echo '<p><strong>' . esc_html( sprintf( __( 'On this site: %1$d of %2$d demo sponsors and banners.', 'slimming-plus' ), $count, $total ) ) . '</strong></p>';

		$why = self::unavailable();
		if ( '' !== $why ) {
			echo '<p><em>' . esc_html( $why ) . '</em></p>';
		} elseif ( $count < $total ) {
			self::open_form( 'install' );
			submit_button( $count ? __( 'Add the missing demo sponsors', 'slimming-plus' ) : __( 'Install demo sponsors and banners', 'slimming-plus' ), 'secondary', 'submit', false );
			echo '</form>';
		}
		if ( $count > 0 ) {
			self::open_form( 'remove' );
			echo '<p><label><input type="checkbox" name="spd_demo_confirm" value="1" required> ' . esc_html__( 'Delete the demo sponsors, banners and their pictures.', 'slimming-plus' ) . '</label></p>';
			submit_button( __( 'Remove demo sponsors and banners', 'slimming-plus' ), 'delete', 'submit', false );
			echo '</form>';
		}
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
	 * @return string
	 */
	private static function result_key() {
		return 'spd_demo_sponsors_result_' . get_current_user_id();
	}
}
