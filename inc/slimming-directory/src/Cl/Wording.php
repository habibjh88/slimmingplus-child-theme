<?php
/**
 * Directory wording: CL's classified-ads words → words for a professional directory (Harborly gap 2).
 *
 *   "Related Listing" (details page heading)          → "Similar professionals"
 *   "Message to Seller" (contact card e-mail link)     → "Send a message"
 *   "Listings" (listings archive heading)              → "Find a professional"
 *   "Select a category" (listing form)                 → "Select a profession"
 *   "No category found" (listing form)                 → "No profession found"
 *   "Classified Listings Archive" (Yoast archive title) → "Find a professional"
 *
 * Each change applies only while CL's own text is still there: a page the admin renamed, a Yoast
 * title template the admin changed, or another plugin's filter on the button text wins.
 * PLACEHOLDER copy until the client confirms (SlimmingPlus.md section 6).
 *
 * Display only: no request input is used (CL's own query vars only decide whether the main archive
 * is shown), no writes. CL escapes the texts it prints; ours are fixed strings.
 *
 * Off switch: add_filter( 'spd_cl_wording', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class Wording {

	const FUNCTIONS = '\Rtcl\Helpers\Functions';

	/** Listing post type. */
	const POST_TYPE = 'rtcl_listing';

	/** CL's default listings page title (CL installer). */
	const CL_LISTINGS_TITLE = 'Listings';

	/** Yoast's default archive title for the listing post type (%%pt_plural%% Archive). */
	const YOAST_ARCHIVE_TITLE = 'Classified Listings Archive';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether the directory wording replaces CL's classified-ads words.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_cl_wording', true ) ) {
			return;
		}

		add_filter( 'gettext_classified-listing', [ __CLASS__, 'gettext' ], 10, 2 );
		add_filter( 'rtcl_single_listing_email_button_text', [ __CLASS__, 'email_button' ] );
		add_filter( 'rtcl_fb_localized_public_strings', [ __CLASS__, 'form_strings' ] );
		add_filter( 'rtcl_page_title', [ __CLASS__, 'page_title' ] );
		add_filter( 'wpseo_title', [ __CLASS__, 'seo_title' ] );
		add_filter( 'wpseo_opengraph_title', [ __CLASS__, 'seo_title' ] );
	}

	/**
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 *
	 * @return string
	 */
	public static function gettext( $translation, $text ) {
		if ( 'Related Listing' === $text ) {
			return __( 'Similar professionals', 'slimming-plus' );
		}

		return $translation;
	}

	/**
	 * @param string $text Button text.
	 *
	 * @return string
	 */
	public static function email_button( $text ) {
		// Only CL's own text (in any language); another filter's text is kept.
		if ( __( 'Message to Seller', 'classified-listing' ) === $text ) {
			return __( 'Send a message', 'slimming-plus' );
		}

		return $text;
	}

	/**
	 * Listing form: the category field is labelled "Profession" (data/forms.php), so its placeholder says so too.
	 *
	 * @param mixed $strings Form strings.
	 *
	 * @return mixed
	 */
	public static function form_strings( $strings ) {
		if ( ! is_array( $strings ) || ! isset( $strings['category'] ) || ! is_array( $strings['category'] ) ) {
			return $strings;
		}
		// Only CL's own text (in any language); another filter's text is kept.
		if ( isset( $strings['category']['select'] ) && __( 'Select a category', 'classified-listing' ) === $strings['category']['select'] ) {
			$strings['category']['select'] = __( 'Select a profession', 'slimming-plus' );
		}
		if ( isset( $strings['category']['no_data'] ) && __( 'No category found', 'classified-listing' ) === $strings['category']['no_data'] ) {
			$strings['category']['no_data'] = __( 'No profession found', 'slimming-plus' );
		}

		return $strings;
	}

	/**
	 * Listings archive heading. CL shows the listings page title there, or the category/location
	 * name on a filtered page; only the plain page with CL's default title changes.
	 *
	 * @param string $title Page title.
	 *
	 * @return string
	 */
	public static function page_title( $title ) {
		if ( ! self::is_main_archive() ) {
			return $title;
		}
		$functions = self::FUNCTIONS;
		$page_id   = method_exists( $functions, 'get_page_id' ) ? absint( $functions::get_page_id( 'listings' ) ) : 0;
		if ( ! $page_id || self::CL_LISTINGS_TITLE !== get_the_title( $page_id ) || $title !== get_the_title( $page_id ) ) {
			return $title;
		}

		return __( 'Find a professional', 'slimming-plus' );
	}

	/**
	 * Yoast title of the listings archive, while Yoast's default template is used.
	 *
	 * @param string $title Title.
	 *
	 * @return string
	 */
	public static function seo_title( $title ) {
		// Any view of the archive (filtered ones too): Yoast uses the same template for all of them.
		if ( ! is_string( $title ) || false === strpos( $title, self::YOAST_ARCHIVE_TITLE ) || is_admin() || ! is_post_type_archive( self::POST_TYPE ) ) {
			return $title;
		}

		return str_replace( self::YOAST_ARCHIVE_TITLE, __( 'Find a professional', 'slimming-plus' ), $title );
	}

	/**
	 * The unfiltered listings archive (no search, category or location page).
	 *
	 * @return bool
	 */
	private static function is_main_archive() {
		if ( is_admin() || is_search() || is_tax() ) {
			return false;
		}
		$on_archive = is_post_type_archive( self::POST_TYPE );
		$functions  = self::FUNCTIONS;
		if ( ! $on_archive && method_exists( $functions, 'get_page_id' ) ) {
			$page_id    = absint( $functions::get_page_id( 'listings' ) );
			$on_archive = $page_id && is_page( $page_id );
		}
		if ( ! $on_archive ) {
			return false;
		}
		// CL's own filters for a category / location view (read only, never printed).
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( get_query_var( '__cat' ) || get_query_var( '__loc' ) || ! empty( $_GET['rtcl_category'] ) || ! empty( $_GET['rtcl_location'] ) ) {
			return false;
		}
		// phpcs:enable

		return true;
	}
}
