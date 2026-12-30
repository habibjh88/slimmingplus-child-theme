<?php
/**
 * Directory page layout fixes found in the responsive pass (Phase 6, 360 / 768 / 1024 / 1440).
 *
 * 1. Archive sidebar. When CL's "Listing archive" widget area (`rtcl-archive-sidebar`) is empty, CL
 *    falls back to the theme sidebar (`get_sidebar( 'listing' )`). On BuddyBoss that is the blog
 *    sidebar: Recent Posts, Recent Comments, Archives… next to the professionals, and on phones it
 *    keeps 28 % of the width (CL sizes `#secondary` without a mobile rule), one word per line.
 *    Only that fallback is removed, on directory archives (listings, category, location, tag and
 *    author pages): the results use the full width. As soon as the admin puts a widget in the
 *    Listing archive area (e.g. CL's Ajax filter), CL's own sidebar shows again: nothing to undo.
 *    The details page is not touched (own layout).
 *
 * 2. My Account on phones (assets/css/account.css, CL account pages only). CL gives the My listings
 *    title column `min-width: 220px`; with the 100 px photo the table is wider than a 360 px
 *    screen and the row's action menu is cut off. The same file hides the Price column of My
 *    listings and Favourites: professional profiles have no price.
 *
 * 3. Membership report styles (assets/css/membership-report.css) for the child-theme override
 *    classified-listing/myaccount/membership-statistic.php. Registered everywhere, enqueued in the
 *    head on CL account pages and the BuddyBoss profile Listings tab (the template also enqueues it).
 *
 * 4. Filter sidebar (assets/css/archive-filter.css, directory archives with a widget in CL's archive
 *    area): one flat card, without the inner shadow and the doubled padding. Up to 1030 px (tablets)
 *    the filter sits behind CL's "Show Filter" bar, as on phones, and the results use the full width.
 *
 * 5. Checkout (assets/css/checkout.css, CL checkout page only): one light payment box and a full-size
 *    card field for Stripe.
 *
 * Display only: no request input, no writes.
 *
 * Off switches: add_filter( 'spd_archive_hide_theme_sidebar', '__return_false' );
 *               add_filter( 'spd_account_mobile_css', '__return_false' );
 *               add_filter( 'spd_archive_filter_css', '__return_false' );
 *               add_filter( 'spd_checkout_css', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class PageLayout {

	const FUNCTIONS = '\Rtcl\Helpers\Functions';

	// No leading backslash: remove_action() matches the callback by its exact 'Class::method' string.
	const HOOKS = 'Rtcl\Controllers\Hooks\TemplateHooks';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether directory archives drop the theme's (blog) sidebar while CL's archive sidebar is empty.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( apply_filters( 'spd_archive_hide_theme_sidebar', true ) ) {
			add_action( 'template_redirect', [ __CLASS__, 'maybe_remove_fallback' ] );
		}

		/**
		 * Whether CL account pages get the small-screen fixes and lose the Price column (assets/css/account.css).
		 *
		 * @param bool $enabled Default true.
		 */
		if ( apply_filters( 'spd_account_mobile_css', true ) ) {
			add_action( 'wp_enqueue_scripts', [ __CLASS__, 'account_assets' ], 20 );
		}

		/**
		 * Whether the archive filter sidebar is shown as one flat card (assets/css/archive-filter.css).
		 *
		 * @param bool $enabled Default true.
		 */
		if ( apply_filters( 'spd_archive_filter_css', true ) ) {
			add_action( 'wp_enqueue_scripts', [ __CLASS__, 'archive_filter_assets' ], 20 );
		}

		/**
		 * Whether the checkout page gets the payment box styles (assets/css/checkout.css).
		 *
		 * @param bool $enabled Default true.
		 */
		if ( apply_filters( 'spd_checkout_css', true ) ) {
			add_action( 'wp_enqueue_scripts', [ __CLASS__, 'checkout_assets' ], 20 );
		}

		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'membership_report_assets' ], 20 );
	}

	/**
	 * Load the payment box CSS on CL's checkout page.
	 *
	 * @return void
	 */
	public static function checkout_assets() {
		$functions = self::FUNCTIONS;
		if ( class_exists( $functions ) && method_exists( $functions, 'is_checkout_page' ) && $functions::is_checkout_page() ) {
			wp_enqueue_style( 'spd-checkout', SPD_URL . 'assets/css/checkout.css', [], SPD_VERSION );
		}
	}

	/**
	 * Load the filter sidebar CSS on directory archives that show CL's archive sidebar.
	 *
	 * @return void
	 */
	public static function archive_filter_assets() {
		if ( ! self::is_archive() || ! is_active_sidebar( 'rtcl-archive-sidebar' ) ) {
			return;
		}
		$file = SPD_PATH . 'assets/css/archive-filter.css';
		$ver  = file_exists( $file ) ? SPD_VERSION . '.' . filemtime( $file ) : SPD_VERSION;
		wp_enqueue_style( 'spd-archive-filter', SPD_URL . 'assets/css/archive-filter.css', [], $ver );
	}

	/**
	 * Whether this is a directory archive: listings, category, location, tag or author page.
	 *
	 * @return bool
	 */
	private static function is_archive() {
		$functions = self::FUNCTIONS;
		if ( ! class_exists( $functions ) ) {
			return false;
		}

		return ( method_exists( $functions, 'is_listings' ) && $functions::is_listings() )
			|| ( method_exists( $functions, 'is_listing_taxonomy' ) && $functions::is_listing_taxonomy() )
			|| is_author(); // CL serves every author page with its author-rtcl_listing template.
	}

	/**
	 * Register the membership report CSS; load it early where the report can show.
	 *
	 * @return void
	 */
	public static function membership_report_assets() {
		$file = SPD_PATH . 'assets/css/membership-report.css';
		$ver  = file_exists( $file ) ? SPD_VERSION . '.' . filemtime( $file ) : SPD_VERSION;
		wp_register_style( 'spd-membership-report', SPD_URL . 'assets/css/membership-report.css', [], $ver );

		$functions  = self::FUNCTIONS;
		$on_account = class_exists( $functions ) && method_exists( $functions, 'is_account_page' ) && $functions::is_account_page();
		$on_bp_tab  = function_exists( 'bp_is_user' ) && function_exists( 'bp_is_current_component' )
			&& bp_is_user() && bp_is_current_component( 'listings' );
		if ( $on_account || $on_bp_tab ) {
			wp_enqueue_style( 'spd-membership-report' );
		}
	}

	/**
	 * Remove CL's sidebar output on directory archives when it would only print the theme sidebar.
	 *
	 * @return void
	 */
	public static function maybe_remove_fallback() {
		$functions = self::FUNCTIONS;
		$hooks     = self::HOOKS;
		if ( ! class_exists( $functions ) || ! class_exists( $hooks ) || ! method_exists( $hooks, 'get_sidebar' ) ) {
			return;
		}

		// The details page has its own layout and CL's single sidebar logic.
		if ( method_exists( $functions, 'is_listing' ) && $functions::is_listing() ) {
			return;
		}

		if ( ! self::is_archive() || is_active_sidebar( 'rtcl-archive-sidebar' ) ) {
			return;
		}

		remove_action( 'rtcl_sidebar', [ $hooks, 'get_sidebar' ], 10 );
	}

	/**
	 * Load the account small-screen CSS on CL's My Account pages.
	 *
	 * @return void
	 */
	public static function account_assets() {
		$functions = self::FUNCTIONS;
		if ( ! class_exists( $functions ) || ! method_exists( $functions, 'is_account_page' ) || ! $functions::is_account_page() ) {
			return;
		}
		wp_enqueue_style( 'spd-account', SPD_URL . 'assets/css/account.css', [], SPD_VERSION );
	}
}
