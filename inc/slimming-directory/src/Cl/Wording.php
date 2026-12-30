<?php
/**
 * Directory wording: CL's classified-ads words → words for a professional directory (Harborly gap 2).
 *
 *   "Related Listing" (details page heading)          → "Similar professionals"
 *   "Message to Seller" (contact card e-mail link)     → "Send a message"
 *   "Listings" (listings archive heading)              → "Find a professional"
 *   "Select a category" (listing form)                 → "Select a profession"
 *   "No category found" (listing form)                 → "No profession found"
 *   "You have 1 free ads." (Store, My Listings)        → "You have 1 free listing."
 *   "You have 5 regular ads." (Store, My Listings)     → "You have 5 regular listings."
 *   "1 Regular Ads" (Store, package cards)             → "Regular listings: 1"
 *   "1 Featured Ads" (Store, package cards)            → "Featured listings: 1"
 *   "Remaining ads" (Store, promotion cards)           → "Listings left"
 *   "Ads" (Store, package summary on orders, e-mails)  → "Listings"
 *   "You have no free ads remaining…" (Store, listing form)  → "You have no free listings left…"
 *   "You have no remaining ads…" (Store, listing form)  → "You have no listings left in your membership…"
 *   "You can buy a membership to post ad…" (Store, listing form) → "…to add a listing…"
 *   "Thank you for submitting your ad!" (listing form)  → "Thank you for submitting your listing!"
 *   "Promote your ad" (promotion checkout title)       → "Promote your listing"
 *   "Membership Report" (BuddyBoss profile tab, Store) → "Membership"
 *   "Remaining Ads", "Posted Ads", "Free Ads" (Store's own report) → "Listings left", "Listings posted", "Free listings left"
 *   Stripe's default checkout text (Pro)               → "Your card details go straight to Stripe…"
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
		add_filter( 'gettext_classified-listing-store', [ __CLASS__, 'store_gettext' ], 10, 2 );
		add_filter( 'gettext_rtcl-buddyboss', [ __CLASS__, 'buddyboss_gettext' ], 10, 2 );
		add_filter( 'rtcl_single_listing_email_button_text', [ __CLASS__, 'email_button' ] );
		add_filter( 'rtcl_fb_localized_public_strings', [ __CLASS__, 'form_strings' ] );
		add_filter( 'rtcl_remaining_free_ads_success_text', [ __CLASS__, 'free_listings_left' ], 10, 2 );
		add_filter( 'rtcl_remaining_regular_ads_success_text', [ __CLASS__, 'regular_listings_left' ], 10, 2 );
		add_filter( 'rtcl_stripe_description', [ __CLASS__, 'stripe_description' ] );
		add_filter( 'rtcl_page_title', [ __CLASS__, 'page_title' ] );
		add_filter( 'wpseo_title', [ __CLASS__, 'seo_title' ] );
		add_filter( 'wpseo_opengraph_title', [ __CLASS__, 'seo_title' ] );
	}

	/**
	 * Clearer text above the card field, only while Pro's default text is still there.
	 *
	 * @param mixed $html Description HTML.
	 *
	 * @return mixed
	 */
	public static function stripe_description( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, 'we do not store any card details' ) ) {
			return $html;
		}

		return '<p>' . esc_html__( 'Your card details go straight to Stripe, our payment provider. They are never stored on this website.', 'slimming-plus' ) . '</p>';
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
		// Only CL's own text; a translation or another filter's text is kept.
		if ( 'Thank you for submitting your ad!' === $text && $translation === $text ) {
			return __( 'Thank you for submitting your listing!', 'slimming-plus' );
		}
		if ( 'Promote your ad' === $text && $translation === $text ) {
			return __( 'Promote your listing', 'slimming-plus' );
		}

		return $translation;
	}

	/**
	 * Profile tab of rtcl-buddyboss: same name as the box it opens.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 *
	 * @return string
	 */
	public static function buddyboss_gettext( $translation, $text ) {
		return 'Membership Report' === $text && $translation === $text ? __( 'Membership', 'slimming-plus' ) : $translation;
	}

	/**
	 * Store's package cards, package summaries and listing form messages. The number stands after the words, because the
	 * count is not known here and "1 regular listings" would be wrong.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original text.
	 *
	 * @return string
	 */
	public static function store_gettext( $translation, $text ) {
		// Only Store's own text; a translation or another filter's text is kept.
		if ( $translation !== $text ) {
			return $translation;
		}

		switch ( $text ) {
			case 'Unlimited Regular Ads':
				return __( 'Unlimited regular listings', 'slimming-plus' );
			case '%d Regular Ads':
				/* translators: %d: number of regular listings in the package. */
				return __( 'Regular listings: %d', 'slimming-plus' );
			case '%1$d %2$s Ads':
				/* translators: 1: number of listings, 2: promotion name, e.g. Featured. */
				return __( '%2$s listings: %1$d', 'slimming-plus' );
			case 'Remaining ads':
			case 'Remaining Ads':
				return __( 'Listings left', 'slimming-plus' );
			case 'Remaining ads:':
				return __( 'Listings left:', 'slimming-plus' );
			case 'Posted Ads':
				return __( 'Listings posted', 'slimming-plus' );
			case 'Free Ads':
				return __( 'Free listings left', 'slimming-plus' );
			case 'Membership Report':
				return __( 'Membership', 'slimming-plus' );
			case 'Ads':
				return __( 'Listings', 'slimming-plus' );

			// Listing form messages (on the page and in Store's category check).
			case 'You have %s free ads as unregistered user.':
				/* translators: %s: number of free listings. */
				return __( 'Free listings without an account: %s', 'slimming-plus' );
			case 'You have no free ads remaining. You can buy a membership to post ad. <a href="%s">Buy a Membership.</a>':
				/* translators: %s: URL of the membership packages. */
				return __( 'You have no free listings left. You can buy a membership to add a listing. <a href="%s">Buy a membership</a>.', 'slimming-plus' );
			case 'You have no remaining ads at your current membership. <a href="%s">Update your membership</a>.':
				/* translators: %s: URL of the membership packages. */
				return __( 'You have no listings left in your current membership. <a href="%s">Update your membership</a>.', 'slimming-plus' );
			case 'You can buy a membership to post ad. <a href="%s">Buy a Membership</a>':
				/* translators: %s: URL of the membership packages. */
				return __( 'You can buy a membership to add a listing. <a href="%s">Buy a membership</a>.', 'slimming-plus' );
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
	 * Store's "free ads" notice: queued by the listing form, printed on My Listings.
	 *
	 * @param string $text  Notice text.
	 * @param mixed  $count Free listings left; Store passes the word "unlimited" when there is no limit.
	 *
	 * @return string
	 */
	public static function free_listings_left( $text, $count = 0 ) {
		// Only Store's own text (in any language); another filter's text is kept.
		if ( ! is_scalar( $count ) || sprintf( __( 'You have %s free ads.', 'classified-listing-store' ), $count ) !== $text ) {
			return $text;
		}
		if ( ! is_numeric( $count ) ) {
			return __( 'You have unlimited free listings.', 'slimming-plus' );
		}
		$count = absint( $count );

		/* translators: %s: number of free listings left. */
		return sprintf( _n( 'You have %s free listing.', 'You have %s free listings.', $count, 'slimming-plus' ), number_format_i18n( $count ) );
	}

	/**
	 * Store's "regular ads" notice (paid plans), printed next to the free one.
	 *
	 * @param string $text  Notice text.
	 * @param mixed  $count Listings left in the plan; a large number when the plan has no limit.
	 *
	 * @return string
	 */
	public static function regular_listings_left( $text, $count = 0 ) {
		$original = __( 'You have %s regular ads.', 'classified-listing-store' );
		if ( sprintf( $original, __( 'unlimited', 'classified-listing-store' ) ) === $text ) {
			return __( 'You have unlimited regular listings.', 'slimming-plus' );
		}
		// Only Store's own text (in any language); another filter's text is kept.
		if ( ! is_numeric( $count ) || sprintf( $original, $count ) !== $text ) {
			return $text;
		}
		$count = absint( $count );

		/* translators: %s: number of listings left in the plan. */
		return sprintf( _n( 'You have %s regular listing.', 'You have %s regular listings.', $count, 'slimming-plus' ), number_format_i18n( $count ) );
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
