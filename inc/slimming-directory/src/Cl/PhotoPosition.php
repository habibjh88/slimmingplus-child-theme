<?php
/**
 * Which part of a professional's photo shows on the listing card.
 *
 * The card photo fills its frame (5:4), so a tall or square photo loses some of its top or bottom. The
 * admin sets the vertical position per listing in the "Card photo position" box on the listing edit
 * screen: 0 = top of the photo, 100 = bottom. Not set = DEFAULT_Y (near the top, where the face is).
 *
 * Writes need the CL admin capability (manage_rtcl_options) plus edit_post on the listing, and a nonce.
 * Owners never see or change it: protected meta (leading underscore), not a form field, not in REST.
 *
 * Meta: _spd_photo_y = int 0-100 (no row while it equals the default).
 *
 * Off switch: add_filter( 'spd_photo_position', '__return_false' ); (every card uses the default).
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class PhotoPosition {

	const META       = '_spd_photo_y';
	const DEFAULT_Y  = 10;
	const CAPABILITY = 'manage_rtcl_options';
	const NONCE      = 'spd_photo_position_nonce';
	const FIELD      = 'spd_photo_y';

	/**
	 * Whole-photo size for the frame. CL's own rtcl-thumbnail is already cut to 4:3.
	 */
	const IMAGE_SIZE = 'medium_large';

	/**
	 * @return void
	 */
	public static function init() {
		add_filter( 'rtcl_image_sizes', [ __CLASS__, 'image_sizes' ] );

		if ( ! is_admin() || ! self::enabled() || ! function_exists( 'rtcl' ) ) {
			return;
		}
		$type = rtcl()->post_type;
		add_action( 'add_meta_boxes_' . $type, [ __CLASS__, 'add_meta_box' ] );
		add_action( 'save_post_' . $type, [ __CLASS__, 'save' ], 10, 2 );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'admin_assets' ] );
	}

	/**
	 * @return bool
	 */
	private static function enabled() {
		/**
		 * Whether the admin can set the card photo position per listing.
		 *
		 * @param bool $enabled Default true.
		 */
		return (bool) apply_filters( 'spd_photo_position', true );
	}

	/**
	 * Listing uploads only get CL's cropped sizes; also make an uncropped 768 px one, so cards don't
	 * have to load the original file.
	 *
	 * @param array $sizes CL image sizes.
	 *
	 * @return array
	 */
	public static function image_sizes( $sizes ) {
		$sizes = is_array( $sizes ) ? $sizes : [];
		if ( ! isset( $sizes[ self::IMAGE_SIZE ] ) ) {
			$sizes[ self::IMAGE_SIZE ] = [
				'width'  => 768,
				'height' => 0,
				'crop'   => false,
			];
		}

		return $sizes;
	}

	/**
	 * Vertical position for a listing's card photo.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return int 0-100.
	 */
	public static function get( $listing_id ) {
		$value = self::enabled() ? get_post_meta( absint( $listing_id ), self::META, true ) : '';

		return is_numeric( $value ) ? max( 0, min( 100, (int) $value ) ) : self::DEFAULT_Y;
	}

	/**
	 * <img> of the whole photo, placed for the card frame (WordPress escapes the attributes).
	 *
	 * @param int $attachment_id Photo.
	 * @param int $listing_id    Listing id.
	 *
	 * @return string Empty when the file is not a usable image.
	 */
	public static function image_html( $attachment_id, $listing_id ) {
		$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

		return (string) wp_get_attachment_image(
			$attachment_id,
			self::IMAGE_SIZE,
			false,
			[
				'class' => 'rtcl-thumbnail spd-card__photo',
				'alt'   => '' !== $alt ? $alt : wp_strip_all_tags( (string) get_the_title( $listing_id ) ),
				'sizes' => '(max-width: 600px) 100vw, 400px',
				'style' => 'object-position:50% ' . self::get( $listing_id ) . '%',
			]
		);
	}

	/**
	 * @param int $listing_id Listing id.
	 *
	 * @return bool
	 */
	private static function can_edit( $listing_id ) {
		return current_user_can( self::CAPABILITY ) && current_user_can( 'edit_post', absint( $listing_id ) );
	}

	/**
	 * @param \WP_Post $post Listing.
	 *
	 * @return void
	 */
	public static function add_meta_box( $post ) {
		if ( ! $post instanceof \WP_Post || ! self::can_edit( $post->ID ) ) {
			return;
		}
		add_meta_box( 'spd-photo-position', __( 'Card photo position', 'slimming-plus' ), [ __CLASS__, 'render_meta_box' ], null, 'side' );
	}

	/**
	 * Preview script and style, on the listing edit screen only.
	 *
	 * @param string $hook Admin page.
	 *
	 * @return void
	 */
	public static function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) || ! $screen || rtcl()->post_type !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'spd-photo-position', SPD_URL . 'assets/css/photo-position.css', [], SPD_VERSION );
		wp_enqueue_script( 'spd-photo-position', SPD_URL . 'assets/js/photo-position.js', [], SPD_VERSION, true );
	}

	/**
	 * @param \WP_Post $post Listing.
	 *
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$photo_id = self::photo_id( $post->ID );
		$photo    = $photo_id ? self::image_html( $photo_id, $post->ID ) : '';
		if ( '' === $photo ) {
			echo '<p class="description">' . esc_html__( 'Add a photo and save the listing first. You can then choose which part of it shows on the card.', 'slimming-plus' ) . '</p>';
			return;
		}
		wp_nonce_field( 'spd_photo_position_' . $post->ID, self::NONCE );
		?>
		<div class="spd-photo-position" data-default="<?php echo esc_attr( (string) self::DEFAULT_Y ); ?>">
			<div class="spd-photo-position__frame"><?php echo wp_get_attachment_image( $photo_id, self::IMAGE_SIZE, false, [ 'alt' => '', 'loading' => 'eager', 'style' => 'object-position:50% ' . self::get( $post->ID ) . '%' ] ); ?></div>
			<label for="spd-photo-y"><?php esc_html_e( 'Move the photo up or down', 'slimming-plus' ); ?></label>
			<input type="range" id="spd-photo-y" name="<?php echo esc_attr( self::FIELD ); ?>" min="0" max="100" step="1" value="<?php echo esc_attr( (string) self::get( $post->ID ) ); ?>">
			<div class="spd-photo-position__ends" aria-hidden="true">
				<span><?php esc_html_e( 'Top of photo', 'slimming-plus' ); ?></span>
				<span><?php esc_html_e( 'Bottom of photo', 'slimming-plus' ); ?></span>
			</div>
			<button type="button" class="button-link spd-photo-position__reset"><?php esc_html_e( 'Reset', 'slimming-plus' ); ?></button>
			<p class="description spd-photo-position__wide" hidden><?php esc_html_e( 'This photo is wide, so its full height already shows. Moving it up or down changes nothing.', 'slimming-plus' ); ?></p>
			<p class="description"><?php esc_html_e( 'This is how the photo looks on the listing card. Update the listing to save. After changing the photo, save first to see the new one here.', 'slimming-plus' ); ?></p>
		</div>
		<?php
	}

	/**
	 * The photo CL shows on the card.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return int Attachment id, 0 when the listing has no photo of its own.
	 */
	private static function photo_id( $listing_id ) {
		if ( has_post_thumbnail( $listing_id ) ) {
			return absint( get_post_thumbnail_id( $listing_id ) );
		}
		$listing = isset( rtcl()->factory ) && method_exists( rtcl()->factory, 'get_listing' ) ? rtcl()->factory->get_listing( $listing_id ) : null;
		$images  = is_object( $listing ) && method_exists( $listing, 'get_images' ) ? $listing->get_images() : [];
		$first   = is_array( $images ) ? reset( $images ) : false;

		return is_object( $first ) && isset( $first->ID ) ? absint( $first->ID ) : 0;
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
		if ( ! isset( $_POST[ self::NONCE ], $_POST[ self::FIELD ] ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) );
		if ( ! wp_verify_nonce( $nonce, 'spd_photo_position_' . $post_id ) || ! $post instanceof \WP_Post || ! self::can_edit( $post_id ) ) {
			return;
		}
		$value = sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) );
		if ( ! preg_match( '/^\d{1,3}$/', $value ) || (int) $value > 100 ) {
			return;
		}
		if ( self::DEFAULT_Y === (int) $value ) {
			delete_post_meta( $post_id, self::META );
		} else {
			update_post_meta( $post_id, self::META, (int) $value );
		}
	}
}
