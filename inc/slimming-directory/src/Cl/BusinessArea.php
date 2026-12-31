<?php
/**
 * Business area: Classified Listing's My Account as the professional's own workplace (client, 2026-12-31).
 *
 * For every professional (not staff):
 * - /my-account/ is titled "Business area" and opens with their listing, its state and the four things
 *   they come for: business profile, packages, payments, public page;
 * - the account menu gets "Packages", and the account links stay here. Without this, rtcl-buddyboss sends
 *   them to the Listings tab of the community profile.
 *
 * People who registered as a professional have no community (Users\CommunityAccess): they also land here
 * after login, and BuddyBoss\BusinessMenus gives them their own menus.
 *
 * Display and links only: no saved data, no request handler. The listing, checkout and account pages keep
 * Classified Listing's own permission checks.
 *
 * Off switch: add_filter( 'spd_business_area', '__return_false' );
 * With it off the community block still leads to the plain /my-account/ page.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\BuddyBoss\SingleLogin;
use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\CommunityAccess;
use SlimmingPlus\Directory\Users\CommunitySwitch;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

final class BusinessArea {

	const FUNCTIONS = '\Rtcl\Helpers\Functions';
	const LINK      = '\Rtcl\Helpers\Link';

	/** Query key of the page: "welcome" (new account), "no-community" (came from a community page) or a CommunitySwitch screen. */
	const VIEW_KEY = 'spd_area';

	/** Account menu item that opens the packages page (not a CL endpoint). */
	const PACKAGES_ITEM = 'packages';

	/** Order of the account menu; unknown items come before the last three. */
	const MENU_ORDER = [ 'dashboard', 'listings', self::PACKAGES_ITEM, 'payments', 'sponsorships', 'chat', 'edit-account', 'profile-settings', 'favourites' ];
	const MENU_LAST  = [ SingleLogin::DIRECTORY_ITEM, 'logout', 'add-listing' ];

	/** Listings shown on the overview; the rest is one click away. */
	const MAX_LISTINGS = 3;

	/**
	 * @return void
	 */
	public static function init() {
		// The block needs the login target also when the business area design is off.
		add_filter( 'login_redirect', [ __CLASS__, 'login_redirect' ], 110, 3 ); // After ProfessionalJoin (100).
		add_action( 'rtcl_account_dashboard', [ __CLASS__, 'render_switch_back' ], 0 ); // Accounts without the overview.

		/**
		 * Whether professionals get the business area on Classified Listing's account page.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_business_area', true ) ) {
			return;
		}
		add_action( 'init', [ __CLASS__, 'setup' ], 20 ); // rtcl-buddyboss adds its filters on init, 10.
	}

	/**
	 * Is the user a professional who works in the business area?
	 *
	 * @param int|null $user_id User id, null for the current user.
	 *
	 * @return bool
	 */
	public static function is_for( $user_id = null ) {
		$user_id = null === $user_id ? get_current_user_id() : absint( $user_id );

		return $user_id && AccountType::is_professional( $user_id ) && ! AccountType::is_staff( $user_id );
	}

	/**
	 * Hooks for the signed-in professional.
	 *
	 * @return void
	 */
	public static function setup() {
		if ( ! self::is_for() ) {
			return;
		}
		// rtcl-buddyboss: account links and "after saving a listing" lead to the community profile.
		remove_filter( 'rtcl_get_account_endpoint_url', [ 'RadiusTheme\BBoss\Controllers\Hooks\FilterHooks', 'get_account_endpoint_url' ], 10 );
		remove_action( 'rtcl_listing_form_after_save_or_update_responses', [ 'RadiusTheme\BBoss\Controllers\Hooks\ActionsHooks', 'listing_form_after_save_or_update_responses' ], 10 );
		add_filter( 'rtcl_listing_form_after_save_or_update_responses', [ __CLASS__, 'after_save' ], 20 );

		add_filter( 'rtcl_account_menu_items', [ __CLASS__, 'menu_items' ], 1002 ); // After SingleLogin (1001).
		add_filter( 'rtcl_get_account_endpoint_url', [ __CLASS__, 'menu_url' ], 30, 2 );
		add_filter( 'rtcl_edit_account_profile_url', [ __CLASS__, 'public_profile_url' ], 20, 2 );

		add_filter( 'the_title', [ __CLASS__, 'page_title' ], 20, 2 );
		add_filter( 'wpseo_title', [ __CLASS__, 'document_title' ], 20 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 20 );

		self::setup_account_pages();

		// The overview replaces CL's name card and its four listing counters.
		remove_action( 'rtcl_account_dashboard', [ 'Rtcl\Controllers\Hooks\TemplateHooks', 'user_information' ] );
		add_action( 'rtcl_account_dashboard', [ __CLASS__, 'render' ], 1 );
		add_action( 'rtcl_account_dashboard_report', [ CommunitySwitch::class, 'render_link' ], 100 ); // Last on the page.
	}

	/* -------------------------------------------------------------------------
	 * Addresses
	 * ---------------------------------------------------------------------- */

	/**
	 * Address of the business area, '' when CL's account page is missing.
	 *
	 * @return string
	 */
	public static function url() {
		$id = self::page_id();

		return $id ? (string) get_permalink( $id ) : '';
	}

	/**
	 * @return int CL's published account page, or 0.
	 */
	private static function page_id() {
		$functions = self::FUNCTIONS;
		if ( ! class_exists( $functions ) || ! method_exists( $functions, 'get_page_id' ) ) {
			return 0;
		}
		$id = (int) $functions::get_page_id( 'myaccount' );

		return $id > 0 && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/**
	 * Address of a business area page: '' for one that does not exist here.
	 *
	 * @param string $endpoint CL account endpoint, "packages" or "add-listing"; '' for the overview.
	 *
	 * @return string
	 */
	public static function link( $endpoint = '' ) {
		$link = self::LINK;
		if ( '' === $endpoint ) {
			return self::url();
		}
		if ( self::PACKAGES_ITEM === $endpoint ) {
			return ListingLimit::packages_url();
		}
		if ( 'add-listing' === $endpoint ) {
			return ProfessionalJoin::listing_links()['form'];
		}
		$functions = self::FUNCTIONS;
		$endpoints = method_exists( $functions, 'get_my_account_page_endpoints' ) ? (array) $functions::get_my_account_page_endpoints() : [];
		if ( empty( $endpoints[ $endpoint ] ) || ! method_exists( $link, 'get_account_endpoint_url' ) ) {
			return '';
		}

		return (string) $link::get_account_endpoint_url( $endpoint );
	}

	/**
	 * Way back for an admin who opened this account with BuddyBoss' "View As", '' for everybody else.
	 * There is no admin bar here, and BuddyBoss' own link sits on the community profile.
	 *
	 * BuddyBoss validates its signed cookie here, and the session and nonce again when the link is used.
	 *
	 * @return string
	 */
	public static function switch_back_url() {
		$switching = 'BP_Core_Members_Switching';
		if ( ! is_user_logged_in() || ! class_exists( $switching ) || ! function_exists( 'bp_member_switching_get_olduser_cookie' )
			|| ! method_exists( $switching, 'get_old_user' ) || ! method_exists( $switching, 'switch_back_url' ) ) {
			return '';
		}
		$admin = $switching::get_old_user();
		if ( ! $admin instanceof \WP_User || get_current_user_id() === $admin->ID ) {
			return '';
		}

		return str_replace( '&amp;', '&', (string) $switching::switch_back_url( $admin ) );
	}

	/**
	 * The same way back at the top of the account page of everybody who has no overview: community members.
	 *
	 * @return void
	 */
	public static function render_switch_back() {
		if ( has_action( 'rtcl_account_dashboard', [ __CLASS__, 'render' ] ) ) {
			return; // render() shows it.
		}
		$url = self::switch_back_url();
		if ( '' === $url ) {
			return;
		}
		wp_enqueue_style( 'spd-business-area', SPD_URL . 'assets/css/business-area.css', [], SPD_VERSION );
		echo '<div class="spd-area">';
		load_template( SPD_PATH . 'templates/switch-back.php', false, [ 'url' => $url ] );
		echo '</div>';
	}

	/**
	 * The user's newest published listing, '' without one.
	 *
	 * @param int $user_id User id.
	 *
	 * @return string
	 */
	public static function public_listing_url( $user_id ) {
		$ids = self::listing_ids( $user_id, [ 'publish' ], 1 );

		return $ids ? (string) get_permalink( $ids[0] ) : '';
	}

	/**
	 * People who registered as a professional land in the business area after login. A page of their own
	 * (listing, checkout…) that they asked for still opens; CommunityGuard stops the rest.
	 *
	 * @param string         $redirect_to Redirect.
	 * @param string         $requested   Requested redirect.
	 * @param \WP_User|mixed $user        User or error.
	 *
	 * @return string
	 */
	public static function login_redirect( $redirect_to, $requested, $user ) {
		if ( ! $user instanceof \WP_User || CommunityAccess::has_community( $user->ID ) || '' === self::url() ) {
			return $redirect_to;
		}
		$target = is_string( $redirect_to ) ? untrailingslashit( $redirect_to ) : '';
		$start  = [ '', untrailingslashit( home_url() ), untrailingslashit( admin_url() ) ];

		return in_array( $target, $start, true ) ? self::url() : $redirect_to;
	}

	/**
	 * After saving a listing: the listings page of the business area.
	 *
	 * @param mixed $response CL's response.
	 *
	 * @return mixed
	 */
	public static function after_save( $response ) {
		$url = self::link( 'listings' );
		if ( is_array( $response ) && '' !== $url ) {
			$response['redirect_url'] = $url;
		}

		return $response;
	}

	/**
	 * "View Public Profile" on Account Details: the public listing, no link without one.
	 *
	 * @param mixed $url  URL.
	 * @param mixed $user User.
	 *
	 * @return mixed
	 */
	public static function public_profile_url( $url, $user = null ) {
		return $user instanceof \WP_User ? self::public_listing_url( $user->ID ) : $url;
	}

	/* -------------------------------------------------------------------------
	 * Account menu and titles
	 * ---------------------------------------------------------------------- */

	/**
	 * @param mixed $items Endpoint => label.
	 *
	 * @return mixed
	 */
	public static function menu_items( $items ) {
		if ( ! is_array( $items ) ) {
			return $items;
		}
		$labels = [
			'dashboard'  => __( 'Overview', 'slimming-plus' ),
			'chat'       => __( 'Messages', 'slimming-plus' ),
			'favourites' => __( 'Saved professionals', 'slimming-plus' ),
		];
		foreach ( $labels as $key => $label ) {
			if ( isset( $items[ $key ] ) ) {
				$items[ $key ] = $label;
			}
		}
		if ( '' !== self::link( self::PACKAGES_ITEM ) ) {
			$items[ self::PACKAGES_ITEM ] = __( 'Packages', 'slimming-plus' );
		}

		$first = [];
		foreach ( self::MENU_ORDER as $key ) {
			if ( isset( $items[ $key ] ) ) {
				$first[ $key ] = $items[ $key ];
			}
		}
		$last = [];
		foreach ( self::MENU_LAST as $key ) {
			if ( isset( $items[ $key ] ) ) {
				$last[ $key ] = $items[ $key ];
			}
		}

		return $first + array_diff_key( $items, $last ) + $last;
	}

	/**
	 * @param string $url      Account endpoint URL.
	 * @param mixed  $endpoint Endpoint.
	 *
	 * @return string
	 */
	public static function menu_url( $url, $endpoint = '' ) {
		return self::PACKAGES_ITEM === $endpoint ? self::link( self::PACKAGES_ITEM ) : $url;
	}

	/**
	 * @param mixed $title   Title.
	 * @param mixed $post_id Post id.
	 *
	 * @return mixed
	 */
	public static function page_title( $title, $post_id = 0 ) {
		return ! is_admin() && $post_id && absint( $post_id ) === self::page_id() && in_the_loop() && is_main_query() ? self::name() : $title;
	}

	/**
	 * Browser tab (Yoast SEO).
	 *
	 * @param mixed $title Title.
	 *
	 * @return mixed
	 */
	public static function document_title( $title ) {
		return self::is_overview_page() ? self::name() . ' - ' . wp_strip_all_tags( get_bloginfo( 'name' ) ) : $title;
	}

	/**
	 * @return string
	 */
	public static function name() {
		return __( 'Business area', 'slimming-plus' );
	}

	/**
	 * Is this CL's account page (any of its screens)?
	 *
	 * @return bool
	 */
	private static function is_overview_page() {
		$id = self::page_id();

		return $id && is_page( $id );
	}

	/**
	 * @return void
	 */
	public static function assets() {
		if ( self::is_overview_page() ) {
			wp_enqueue_style( 'spd-business-area', SPD_URL . 'assets/css/business-area.css', [], SPD_VERSION );
			// rtcl-verification's script keeps "Update Account" disabled without its code field, see phone_field().
			wp_dequeue_script( 'rtcl-verification' );
			wp_dequeue_script( 'firebase' );
		}
	}

	/* -------------------------------------------------------------------------
	 * CL's account pages
	 * ---------------------------------------------------------------------- */

	/**
	 * Account Details asks for the account only: area, map and social links belong to the listing. Empty
	 * pages say what will be there.
	 *
	 * @return void
	 */
	private static function setup_account_pages() {
		$hooks = 'Rtcl\Controllers\Hooks\TemplateHooks';
		foreach ( [
			'edit_account_wrapper_column_start'      => 10,
			'edit_account_form_location_field'       => 50,
			'edit_account_form_geo_location'         => 50,
			'edit_account_map_field'                 => 60,
			'edit_account_wrapper_column_end'        => 60,
			'edit_account_form_social_profile_field' => 70,
		] as $method => $priority ) {
			remove_action( 'rtcl_edit_account_form', [ $hooks, $method ], $priority );
		}
		add_filter( 'rtcl_update_user_account_data', [ __CLASS__, 'keep_saved_address' ], 20, 3 );

		// CL's own phone field: rtcl-verification swaps it for a code by text message, not used on this site.
		add_filter( 'rtcl_edit_account_phone_field', [ __CLASS__, 'phone_field' ], 1 );
		add_filter( 'rtcl_edit_account_phone_field', [ __CLASS__, 'phone_field' ], PHP_INT_MAX );

		add_action( 'rtcl_account_payments_endpoint', [ __CLASS__, 'payments_start' ], 1 );
		add_action( 'rtcl_account_payments_endpoint', [ __CLASS__, 'payments_end' ], 1000 );
		add_filter( 'gettext_classified-listing-pro', [ __CLASS__, 'no_messages_text' ], 20, 2 );
	}

	/**
	 * CL empties the address of a form without address fields. Keep what is saved.
	 *
	 * @param mixed $meta    Meta key => value to save.
	 * @param mixed $user_id User id.
	 * @param mixed $posted  Form data.
	 *
	 * @return mixed
	 */
	public static function keep_saved_address( $meta, $user_id = 0, $posted = [] ) {
		if ( ! is_array( $meta ) || ! is_array( $posted ) ) {
			return $meta;
		}
		$fields = [
			'_rtcl_zipcode'     => 'zipcode',
			'_rtcl_address'     => 'address',
			'_rtcl_geo_address' => 'rtcl_geo_address',
			'_rtcl_latitude'    => 'latitude',
			'_rtcl_longitude'   => 'longitude',
			'_rtcl_location'    => 'location',
		];
		foreach ( $fields as $key => $field ) {
			if ( ! isset( $posted[ $field ] ) ) {
				unset( $meta[ $key ] );
			}
		}

		return $meta;
	}

	/**
	 * Runs first and last: remembers CL's field, then gives it back.
	 *
	 * @param mixed $html Field.
	 *
	 * @return mixed
	 */
	public static function phone_field( $html ) {
		static $own = null;
		if ( null === $own ) {
			$own = $html;

			return $html;
		}
		$html = $own;
		$own  = null;

		return $html;
	}

	/**
	 * @return void
	 */
	public static function payments_start() {
		ob_start();
	}

	/**
	 * No payments yet: say so, with the way to the packages, in place of "No Results Found."
	 *
	 * @return void
	 */
	public static function payments_end() {
		$html = (string) ob_get_clean();
		$url  = self::link( self::PACKAGES_ITEM );
		$card = '<div class="spd-area"><section class="spd-area__card"><h3 class="spd-area__title">' . esc_html__( 'No payments yet', 'slimming-plus' ) . '</h3>'
			. '<p class="spd-area__text">' . esc_html__( 'When you buy an Enhanced or Premium package, your order and receipt show here.', 'slimming-plus' ) . '</p>'
			. ( '' !== $url ? '<div class="spd-area__start"><a class="spd-area__button spd-area__button--main" href="' . esc_url( $url ) . '">' . esc_html__( 'See packages', 'slimming-plus' ) . '</a></div>' : '' )
			. '</section></div>';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CL's own template output and the escaped card above.
		echo preg_replace_callback( '#<p class="rtcl-no-data-found">.*?</p>#s', static fn() => $card, $html, 1 ) ?? $html;
	}

	/**
	 * Empty messages page.
	 *
	 * @param mixed $translation Translated text.
	 * @param mixed $text        English text.
	 *
	 * @return mixed
	 */
	public static function no_messages_text( $translation, $text = '' ) {
		return 'You have no conversation yet.' === $text
			? __( 'No messages yet. When somebody writes to you from your listing, the conversation shows here.', 'slimming-plus' )
			: $translation;
	}

	/* -------------------------------------------------------------------------
	 * Overview
	 * ---------------------------------------------------------------------- */

	/**
	 * @return void
	 */
	public static function render() {
		$user = wp_get_current_user();
		if ( ! self::is_for( $user->ID ) ) {
			return;
		}
		$functions = self::FUNCTIONS;
		$view      = isset( $_GET[ self::VIEW_KEY ] ) && is_string( $_GET[ self::VIEW_KEY ] ) ? sanitize_key( wp_unslash( $_GET[ self::VIEW_KEY ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
		if ( CommunitySwitch::VIEW_CONFIRM === $view && CommunitySwitch::available( $user->ID ) ) {
			// One question on this screen: no package cards around it.
			remove_action( 'rtcl_account_dashboard', [ UpgradeCta::class, 'render_card' ], 5 );
			remove_all_actions( 'rtcl_account_dashboard_report' );
			CommunitySwitch::render_confirm( $user->ID );

			return;
		}
		$ids       = self::listing_ids( $user->ID, UpgradeCta::LISTING_STATUSES, self::MAX_LISTINGS + 1 );
		$first     = trim( (string) $user->first_name );

		wp_enqueue_style( 'spd-business-area', SPD_URL . 'assets/css/business-area.css', [], SPD_VERSION );
		load_template(
			SPD_PATH . 'templates/business-area.php',
			false,
			[
				'name'         => '' !== $first ? $first : (string) $user->display_name,
				'switch_back'  => self::switch_back_url(),
				'welcome'      => 'welcome' === $view,
				'no_community' => 'no-community' === $view && ! CommunityAccess::has_community( $user->ID ),
				'note'         => method_exists( $functions, 'get_option_item' ) ? (string) $functions::get_option_item( 'rtcl_general_settings', 'admin_note_to_users' ) : '',
				'listings'     => array_map( [ __CLASS__, 'listing_card' ], array_slice( $ids, 0, self::MAX_LISTINGS ) ),
				'more'         => count( $ids ) > self::MAX_LISTINGS,
				'links'        => [
					'form'      => self::link( 'add-listing' ),
					'directory' => SingleLogin::directory_url(),
					'listings'  => self::link( 'listings' ),
					'packages'  => self::link( self::PACKAGES_ITEM ),
					'payments'  => self::link( 'payments' ),
					'account'   => self::link( 'edit-account' ),
					'community' => CommunityAccess::has_community( $user->ID ) && function_exists( 'buddypress' ) ? home_url( '/' ) : '',
				],
			]
		);
	}

	/**
	 * The user's own listings, newest first.
	 *
	 * @param int      $user_id  Owner.
	 * @param string[] $statuses Post statuses.
	 * @param int      $limit    How many.
	 *
	 * @return int[]
	 */
	private static function listing_ids( $user_id, array $statuses, $limit ) {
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
					'posts_per_page'   => $limit,
					'no_found_rows'    => true,
					'suppress_filters' => true,
				]
			)
		);
	}

	/**
	 * What the overview shows of a listing.
	 *
	 * @param int $id Listing of the current user.
	 *
	 * @return array{title:string,image:string,state:string,edit:string,view:string}
	 */
	private static function listing_card( $id ) {
		$functions = self::FUNCTIONS;
		$link      = self::LINK;
		$status    = (string) get_post_status( $id );
		$edit      = '';
		if ( method_exists( $link, 'get_listing_edit_page_link' ) && method_exists( $functions, 'current_user_can' )
			&& $functions::current_user_can( 'edit_' . rtcl()->post_type, $id ) ) {
			$edit = (string) $link::get_listing_edit_page_link( $id );
		}
		$listing = isset( rtcl()->factory ) ? rtcl()->factory->get_listing( $id ) : null;
		$image   = is_object( $listing ) && method_exists( $listing, 'get_the_thumbnail' ) ? (string) $listing->get_the_thumbnail( 'thumbnail' ) : '';

		return [
			'title' => (string) get_the_title( $id ),
			'image' => $image,
			'state' => $status,
			'edit'  => $edit,
			'view'  => 'publish' === $status ? (string) get_permalink( $id ) : '',
		];
	}
}
