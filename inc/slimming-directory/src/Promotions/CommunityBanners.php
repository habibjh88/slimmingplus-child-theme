<?php
/**
 * Sponsored banners for the community pages: Listings › Community banners.
 *
 * An admin adds a banner (organisation = title, picture = banner image, text, link, period, pages) and
 * publishes it; nothing goes live without that. A banner runs from its start to its end date and then
 * stops by itself. Banners are not sold online yet: price and buyers wait for the client's answer.
 *
 * Writes: the edit screen only, with the CL admin capability (manage_rtcl_options) and a nonce per banner.
 * The post type has no public page and is not in REST.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Promotions;

defined( 'ABSPATH' ) || exit;

final class CommunityBanners {

	const POST_TYPE  = 'spd_banner';
	const CAPABILITY = 'manage_rtcl_options';
	const NONCE      = 'spd_banner_nonce';

	const META_TEXT   = '_spd_banner_text';
	const META_URL    = '_spd_banner_url';
	const META_BUTTON = '_spd_banner_button';
	const META_START  = '_spd_banner_start';
	const META_END    = '_spd_banner_end';
	const META_PLACES = '_spd_banner_places';

	const MAX_TEXT   = 140;
	const MAX_BUTTON = 30;

	/** @var array[]|null Running banners in random order, for this page view. */
	private static $live = null;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'init', [ __CLASS__, 'register' ], 20 );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::POST_TYPE, [ __CLASS__, 'add_meta_box' ] );
			add_action( 'save_post_' . self::POST_TYPE, [ __CLASS__, 'save' ], 10, 2 );
			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ __CLASS__, 'columns' ] );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ __CLASS__, 'column' ], 10, 2 );
			add_filter( 'enter_title_here', [ __CLASS__, 'title_hint' ], 10, 2 );
		}
	}

	/**
	 * @return void
	 */
	public static function register() {
		$cap = self::CAPABILITY;
		register_post_type(
			self::POST_TYPE,
			[
				'labels'              => [
					'name'                  => __( 'Community banners', 'slimming-plus' ),
					'singular_name'         => __( 'Community banner', 'slimming-plus' ),
					'menu_name'             => __( 'Community banners', 'slimming-plus' ),
					'all_items'             => __( 'Community banners', 'slimming-plus' ),
					'add_new'               => __( 'Add banner', 'slimming-plus' ),
					'add_new_item'          => __( 'Add banner', 'slimming-plus' ),
					'edit_item'             => __( 'Edit banner', 'slimming-plus' ),
					'search_items'          => __( 'Search banners', 'slimming-plus' ),
					'not_found'             => __( 'No banners yet. Add one to show it beside the community pages.', 'slimming-plus' ),
					'featured_image'        => __( 'Banner image', 'slimming-plus' ),
					'set_featured_image'    => __( 'Choose the banner image (best: 800 × 400 px)', 'slimming-plus' ),
					'remove_featured_image' => __( 'Remove the banner image', 'slimming-plus' ),
					'use_featured_image'    => __( 'Use as banner image', 'slimming-plus' ),
				],
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => 'edit.php?post_type=' . rtcl()->post_type,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => [ 'title', 'thumbnail' ],
				'map_meta_cap'        => false,
				'capabilities'        => [
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'edit_published_posts'   => $cap,
					'edit_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_others_posts'    => $cap,
					'delete_published_posts' => $cap,
					'delete_private_posts'   => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'create_posts'           => $cap,
				],
			]
		);
	}

	/**
	 * Pages a banner can be limited to.
	 *
	 * @return array<string, string> Key of CommunityPromotions::SIDEBARS => label.
	 */
	public static function places() {
		return [
			'activity' => __( 'News feed', 'slimming-plus' ),
			'members'  => __( 'Members list', 'slimming-plus' ),
			'profile'  => __( 'Member profiles', 'slimming-plus' ),
			'groups'   => __( 'Groups list', 'slimming-plus' ),
			'group'    => __( 'Group pages', 'slimming-plus' ),
			'forums'   => __( 'Forums', 'slimming-plus' ),
			'media'    => __( 'Photos, videos and documents', 'slimming-plus' ),
		];
	}

	/**
	 * Banners for a page, a random choice per page view.
	 *
	 * @param string $place Page type, '' for a page we don't know (only banners for all pages).
	 * @param int    $count How many.
	 *
	 * @return array[] Each: name, text, url, button, image (attachment id), external.
	 */
	public static function pick( $place, $count ) {
		if ( null === self::$live ) {
			self::$live = array_values( array_filter( array_map( [ __CLASS__, 'data' ], self::ids() ), [ __CLASS__, 'is_running' ] ) );
			shuffle( self::$live );
		}
		$fit = array_filter(
			self::$live,
			static function ( $banner ) use ( $place ) {
				return ! $banner['places'] || in_array( $place, $banner['places'], true );
			}
		);

		return array_slice( array_values( $fit ), 0, max( 1, absint( $count ) ) );
	}

	/**
	 * @return int[] Published banners.
	 */
	private static function ids() {
		return get_posts(
			[
				'post_type'        => self::POST_TYPE,
				'post_status'      => 'publish',
				'posts_per_page'   => 100,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
			]
		);
	}

	/**
	 * A banner as saved.
	 *
	 * @param int $id Banner.
	 *
	 * @return array
	 */
	public static function data( $id ) {
		$id     = absint( $id );
		$url    = esc_url_raw( (string) get_post_meta( $id, self::META_URL, true ), [ 'http', 'https' ] );
		$places = get_post_meta( $id, self::META_PLACES, true );
		$button = (string) get_post_meta( $id, self::META_BUTTON, true );

		return [
			'id'       => $id,
			'status'   => (string) get_post_status( $id ),
			'name'     => trim( wp_specialchars_decode( wp_strip_all_tags( (string) get_post_field( 'post_title', $id ) ), ENT_QUOTES ) ),
			'text'     => (string) get_post_meta( $id, self::META_TEXT, true ),
			'url'      => $url,
			'external' => '' !== $url && wp_parse_url( $url, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ),
			'button'   => '' !== $button ? $button : __( 'Find out more', 'slimming-plus' ),
			'start'    => (string) get_post_meta( $id, self::META_START, true ),
			'end'      => (string) get_post_meta( $id, self::META_END, true ),
			'places'   => is_array( $places ) ? array_values( array_intersect( array_keys( self::places() ), $places ) ) : [],
			'image'    => wp_attachment_is_image( (int) get_post_thumbnail_id( $id ) ) ? (int) get_post_thumbnail_id( $id ) : 0,
		];
	}

	/**
	 * @param array $banner From data().
	 *
	 * @return bool
	 */
	public static function is_running( array $banner ) {
		return 'running' === self::state( $banner );
	}

	/**
	 * @param array $banner From data().
	 *
	 * @return string off | incomplete | scheduled | ended | running
	 */
	public static function state( array $banner ) {
		$today = current_time( 'Y-m-d' ); // Dates are Y-m-d in site time, so they compare as text.
		if ( 'publish' !== $banner['status'] ) {
			return 'off';
		}
		if ( '' === $banner['name'] || '' === $banner['url'] || ! $banner['image'] ) {
			return 'incomplete';
		}
		if ( '' !== $banner['start'] && $banner['start'] > $today ) {
			return 'scheduled';
		}
		if ( '' !== $banner['end'] && $banner['end'] < $today ) {
			return 'ended';
		}

		return 'running';
	}

	/**
	 * @param array $banner From data().
	 *
	 * @return string
	 */
	private static function state_label( array $banner ) {
		$labels = [
			'off'        => __( 'Not published', 'slimming-plus' ),
			'incomplete' => __( 'Not shown: name, link or image is missing', 'slimming-plus' ),
			'scheduled'  => __( 'Scheduled', 'slimming-plus' ),
			'ended'      => __( 'Ended', 'slimming-plus' ),
			'running'    => __( 'Running', 'slimming-plus' ),
		];

		return $labels[ self::state( $banner ) ];
	}

	/**
	 * @param string   $text Hint.
	 * @param \WP_Post $post Post.
	 *
	 * @return string
	 */
	public static function title_hint( $text, $post ) {
		return $post instanceof \WP_Post && self::POST_TYPE === $post->post_type ? __( 'Name of the organisation', 'slimming-plus' ) : $text;
	}

	/**
	 * @return void
	 */
	public static function add_meta_box() {
		add_meta_box( 'spd-banner', __( 'Banner', 'slimming-plus' ), [ __CLASS__, 'render_meta_box' ], null, 'normal', 'high' );
	}

	/**
	 * @param \WP_Post $post Banner.
	 *
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		$banner = self::data( $post->ID );
		wp_nonce_field( 'spd_banner_' . $post->ID, self::NONCE );
		?>
		<p><strong><?php esc_html_e( 'Status:', 'slimming-plus' ); ?></strong> <?php echo esc_html( self::state_label( $banner ) ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="spd-banner-text"><?php esc_html_e( 'Text', 'slimming-plus' ); ?></label></th>
				<td><input class="large-text" type="text" id="spd-banner-text" name="spd_banner[text]" maxlength="<?php echo esc_attr( (string) self::MAX_TEXT ); ?>" value="<?php echo esc_attr( $banner['text'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spd-banner-url"><?php esc_html_e( 'Link', 'slimming-plus' ); ?></label></th>
				<td><input class="large-text" type="url" id="spd-banner-url" name="spd_banner[url]" maxlength="255" placeholder="https://" value="<?php echo esc_attr( $banner['url'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spd-banner-button"><?php esc_html_e( 'Button', 'slimming-plus' ); ?></label></th>
				<td><input class="regular-text" type="text" id="spd-banner-button" name="spd_banner[button]" maxlength="<?php echo esc_attr( (string) self::MAX_BUTTON ); ?>" value="<?php echo esc_attr( $banner['button'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Period', 'slimming-plus' ); ?></th>
				<td>
					<label><?php esc_html_e( 'From', 'slimming-plus' ); ?> <input type="date" name="spd_banner[start]" value="<?php echo esc_attr( $banner['start'] ); ?>"></label>
					<label><?php esc_html_e( 'until', 'slimming-plus' ); ?> <input type="date" name="spd_banner[end]" value="<?php echo esc_attr( $banner['end'] ); ?>"></label>
					<p class="description"><?php esc_html_e( 'Both days included. Empty = starts at once / has no end.', 'slimming-plus' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Pages', 'slimming-plus' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Pages', 'slimming-plus' ); ?></legend>
						<?php foreach ( self::places() as $key => $label ) : ?>
							<label><input type="checkbox" name="spd_banner[places][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $banner['places'], true ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'None ticked = all community pages.', 'slimming-plus' ); ?></p>
					</fieldset>
				</td>
			</tr>
		</table>
		<p class="description"><?php esc_html_e( 'The banner is always labelled "Sponsored". It shows beside the community pages, never as a post in the news feed. Several running banners take turns.', 'slimming-plus' ); ?></p>
		<?php
	}

	/**
	 * @param int      $post_id Banner.
	 * @param \WP_Post $post    Banner.
	 *
	 * @return void
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST[ self::NONCE ], $_POST['spd_banner'] ) || ! is_array( $_POST['spd_banner'] ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), 'spd_banner_' . $post_id ) || ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		self::store( $post_id, wp_unslash( $_POST['spd_banner'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is cleaned in store().
	}

	/**
	 * Validate and save the fields of a banner (also used by the demo banners).
	 *
	 * @param int   $post_id Banner.
	 * @param array $raw     Unslashed fields: text, url, button, start, end, places.
	 *
	 * @return void
	 */
	public static function store( $post_id, array $raw ) {
		$text = static function ( $key, $max ) use ( $raw ) {
			$value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';

			return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
		};
		$date = static function ( $key ) use ( $text ) {
			$value = $text( $key, 10 );

			return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
		};
		$url    = isset( $raw['url'] ) && is_string( $raw['url'] ) ? esc_url_raw( trim( $raw['url'] ), [ 'http', 'https' ] ) : '';
		$url    = strlen( $url ) <= 255 && wp_parse_url( $url, PHP_URL_HOST ) ? $url : '';
		$places = isset( $raw['places'] ) && is_array( $raw['places'] ) ? array_filter( $raw['places'], 'is_string' ) : [];
		$fields = [
			self::META_TEXT   => $text( 'text', self::MAX_TEXT ),
			self::META_URL    => $url,
			self::META_BUTTON => $text( 'button', self::MAX_BUTTON ),
			self::META_START  => $date( 'start' ),
			self::META_END    => $date( 'end' ),
			self::META_PLACES => array_values( array_intersect( array_keys( self::places() ), $places ) ),
		];
		foreach ( $fields as $key => $value ) {
			if ( '' === $value || [] === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, wp_slash( $value ) );
			}
		}
	}

	/**
	 * @param array $columns Columns.
	 *
	 * @return array
	 */
	public static function columns( $columns ) {
		return [
			'cb'         => $columns['cb'] ?? '',
			'title'      => __( 'Organisation', 'slimming-plus' ),
			'spd_image'  => __( 'Image', 'slimming-plus' ),
			'spd_state'  => __( 'Status', 'slimming-plus' ),
			'spd_period' => __( 'Period', 'slimming-plus' ),
			'spd_places' => __( 'Pages', 'slimming-plus' ),
		];
	}

	/**
	 * @param string $column  Column.
	 * @param int    $post_id Banner.
	 *
	 * @return void
	 */
	public static function column( $column, $post_id ) {
		$banner = self::data( $post_id );
		if ( 'spd_image' === $column ) {
			echo $banner['image'] ? wp_get_attachment_image( $banner['image'], [ 120, 60 ], false, [ 'alt' => '' ] ) : '&ndash;';
		} elseif ( 'spd_state' === $column ) {
			echo esc_html( self::state_label( $banner ) );
		} elseif ( 'spd_period' === $column ) {
			$from  = '' !== $banner['start'] ? mysql2date( get_option( 'date_format' ), $banner['start'] ) : __( 'at once', 'slimming-plus' );
			$until = '' !== $banner['end'] ? mysql2date( get_option( 'date_format' ), $banner['end'] ) : __( 'no end', 'slimming-plus' );
			echo esc_html( $from . ' – ' . $until );
		} elseif ( 'spd_places' === $column ) {
			echo esc_html( $banner['places'] ? implode( ', ', array_intersect_key( self::places(), array_flip( $banner['places'] ) ) ) : __( 'All community pages', 'slimming-plus' ) );
		}
	}
}
