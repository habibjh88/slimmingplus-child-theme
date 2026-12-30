<?php
/**
 * Professional listing cards on archive, category, location and search pages (Phase 6, R20).
 *
 * CL's own card (content-listing.php, Modern style) is kept, so the Ajax filter, Pro's Top block,
 * Store pages and the author page all get the same card. No template is copied. This class:
 *
 *   - adds the `spd-card` class (scopes assets/css/listing-card.css): the photo fills a 5:4 frame, centred
 *     text in the grid, a row in the list view;
 *   - prints the whole photo instead of CL's pre-cropped 4:3 one, at the vertical position the admin
 *     chose for the listing (PhotoPosition);
 *   - shows initials when the listing has no photo, instead of CL's placeholder image;
 *   - adds an `spd_listing_card_badges` action under the title (for "Verified", R11), the
 *     Nationwide / Online coverage chips and a "View profile" button;
 *   - shows the excerpt only from the Short description field, and only while that field is not
 *     locked (CL falls back to the full bio, which is a paid-plan field).
 *
 * Which meta rows show (no date, author, views or price) is the archive "display options" setting,
 * written by the setup (data/cl-settings.php).
 *
 * Display only: no request input, no writes; everything printed is escaped here.
 *
 * Needs: Classified Listing 6.x (Modern card hooks); 6.3.3.1+ for field locks.
 *
 * Off switch: add_filter( 'spd_listing_cards', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class ListingCard {

	const LISTING_CLASS = '\Rtcl\Models\Listing';
	const FUNCTIONS     = '\Rtcl\Helpers\Functions';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether listing cards get the professional look and parts.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_listing_cards', true ) ) {
			return;
		}

		add_filter( 'post_class', [ __CLASS__, 'card_class' ], 10, 2 );
		add_filter( 'rtcl_listing_get_the_thumbnail', [ __CLASS__, 'thumbnail' ], 20, 2 );
		add_filter( 'rtcl_listing_can_show_excerpt', [ __CLASS__, 'can_show_excerpt' ], 20, 2 );
		add_action( 'rtcl_listing_loop_item', [ __CLASS__, 'badges' ], 25 );
		add_action( 'rtcl_listing_loop_item', [ __CLASS__, 'coverage' ], 55 );
		add_action( 'rtcl_listing_loop_item', [ __CLASS__, 'footer' ], 90 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ] );
	}

	/**
	 * Register the card CSS; load it in the head on listing pages, and late anywhere else a card prints.
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'spd-listing-card', SPD_URL . 'assets/css/listing-card.css', [], SPD_VERSION );
		$functions = self::FUNCTIONS;
		if ( ! class_exists( $functions ) ) {
			return;
		}
		$listing_page = ( method_exists( $functions, 'is_listings' ) && $functions::is_listings() )
			|| ( method_exists( $functions, 'is_listing_taxonomy' ) && $functions::is_listing_taxonomy() )
			|| is_author();
		if ( $listing_page ) {
			wp_enqueue_style( 'spd-listing-card' );
		}
	}

	/**
	 * `spd-card` on CL's archive card only (content-listing.php asks for `rtcl-listing-card`); widgets,
	 * blocks and the details page keep their own look.
	 *
	 * @param string[]        $classes Post classes.
	 * @param string|string[] $class   Classes the caller asked for.
	 *
	 * @return string[]
	 */
	public static function card_class( $classes, $class = [] ) {
		$classes = is_array( $classes ) ? $classes : [];
		$asked   = is_array( $class ) ? $class : preg_split( '#\s+#', (string) $class );
		if ( ! in_array( 'rtcl-listing-card', (array) $asked, true ) ) {
			return $classes;
		}
		$classes[] = 'spd-card';
		if ( did_action( 'wp_enqueue_scripts' ) ) {
			// Cards outside the listing pages (shortcode, Store page): the CSS follows them.
			wp_enqueue_style( 'spd-listing-card' );
		}

		return $classes;
	}

	/**
	 * In a card: the whole photo at its chosen position, or initials instead of CL's placeholder image
	 * when the listing has no photo.
	 *
	 * @param string $html       Thumbnail HTML from CL.
	 * @param int    $listing_id Listing id.
	 *
	 * @return string
	 */
	public static function thumbnail( $html, $listing_id = 0 ) {
		if ( ! doing_action( 'rtcl_listing_loop_item_start' ) ) {
			return $html;
		}
		$listing_id = absint( $listing_id );
		if ( ! $listing_id ) {
			return $html;
		}
		if ( has_post_thumbnail( $listing_id ) ) {
			return self::photo( get_post_thumbnail_id( $listing_id ), $listing_id, $html );
		}
		$listing = self::listing_by_id( $listing_id );
		if ( ! $listing ) {
			return $html;
		}
		$images = method_exists( $listing, 'get_images' ) ? $listing->get_images() : [];
		if ( ! empty( $images ) ) {
			$first = is_array( $images ) ? reset( $images ) : null;

			return self::photo( is_object( $first ) && isset( $first->ID ) ? $first->ID : 0, $listing_id, $html );
		}
		$title = wp_strip_all_tags( (string) get_the_title( $listing_id ) );

		return sprintf(
			'<span class="spd-card__initials" aria-hidden="true">%1$s</span><span class="screen-reader-text">%2$s</span>',
			esc_html( ProfilePage::initials( $title ) ),
			esc_html( $title )
		);
	}

	/**
	 * Card photo, or CL's own image when the file can't be used.
	 *
	 * @param int    $attachment_id Photo.
	 * @param int    $listing_id    Listing id.
	 * @param string $fallback      Thumbnail HTML from CL.
	 *
	 * @return string
	 */
	private static function photo( $attachment_id, $listing_id, $fallback ) {
		$photo = absint( $attachment_id ) ? PhotoPosition::image_html( absint( $attachment_id ), $listing_id ) : '';

		return '' !== $photo ? $photo : $fallback;
	}

	/**
	 * In a card: the excerpt is the Short description only (never the bio CL falls back to), and hidden
	 * while that field is locked for the listing.
	 *
	 * @param bool   $can     CL's answer (display options).
	 * @param object $listing CL listing.
	 *
	 * @return bool
	 */
	public static function can_show_excerpt( $can, $listing = null ) {
		if ( ! $can || ! doing_action( 'rtcl_listing_loop_item' ) || ! is_a( $listing, self::LISTING_CLASS ) ) {
			return $can;
		}
		$excerpt = get_post_field( 'post_excerpt', absint( $listing->get_id() ) );
		if ( ! is_string( $excerpt ) || '' === trim( $excerpt ) ) {
			return false;
		}
		$field = ProfilePage::form_field( $listing, 'excerpt' );

		return ! ( $field && ProfilePage::locked( $field, $listing ) );
	}

	/**
	 * Extra badges under the title (e.g. "Verified", R11); prints nothing when nobody hooks in.
	 *
	 * @return void
	 */
	public static function badges() {
		$listing = self::current();
		if ( ! $listing ) {
			return;
		}
		ob_start();
		/**
		 * Extra badges on a listing card, under the title.
		 *
		 * @param object $listing CL listing.
		 */
		do_action( 'spd_listing_card_badges', $listing );
		$badges = trim( (string) ob_get_clean() );
		if ( '' === $badges ) {
			return;
		}
		// Output of the hooked callbacks, each responsible for escaping its own markup.
		echo '<div class="spd-card__badges">' . wp_kses_post( $badges ) . '</div>';
	}

	/**
	 * Nationwide / Online chips (sp_coverage), same rule as the profile hero.
	 *
	 * @return void
	 */
	public static function coverage() {
		$listing = self::current();
		if ( ! $listing ) {
			return;
		}
		$labels = ProfilePage::wide_coverage( $listing );
		if ( ! $labels ) {
			return;
		}
		echo '<ul class="spd-card__coverage">';
		foreach ( $labels as $label ) {
			echo '<li>' . esc_html( $label ) . '</li>';
		}
		echo '</ul>';
	}

	/**
	 * "View profile" button at the bottom of the card.
	 *
	 * @return void
	 */
	public static function footer() {
		$listing = self::current();
		if ( ! $listing ) {
			return;
		}
		printf(
			'<div class="spd-card__footer"><a class="spd-card__button" href="%1$s">%2$s<span class="screen-reader-text">: %3$s</span></a></div>',
			esc_url( get_permalink( absint( $listing->get_id() ) ) ),
			esc_html__( 'View profile', 'slimming-plus' ),
			esc_html( wp_strip_all_tags( (string) get_the_title( absint( $listing->get_id() ) ) ) )
		);
	}

	/**
	 * The listing of the card being printed.
	 *
	 * @return object|null CL listing.
	 */
	private static function current() {
		global $listing;

		return is_a( $listing, self::LISTING_CLASS ) ? $listing : null;
	}

	/**
	 * CL listing by id: the card's global listing when it matches, else from CL's factory.
	 *
	 * @param int $listing_id Listing id.
	 *
	 * @return object|null CL listing.
	 */
	private static function listing_by_id( $listing_id ) {
		$current = self::current();
		if ( $current && absint( $current->get_id() ) === $listing_id ) {
			return $current;
		}
		if ( ! function_exists( 'rtcl' ) || ! isset( rtcl()->factory ) || ! method_exists( rtcl()->factory, 'get_listing' ) ) {
			return null;
		}
		$listing = rtcl()->factory->get_listing( $listing_id );

		return is_a( $listing, self::LISTING_CLASS ) ? $listing : null;
	}
}
