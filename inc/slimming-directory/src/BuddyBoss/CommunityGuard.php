<?php
/**
 * Keeps professionals without the community (Users\CommunityAccess) out of it, on the server.
 *
 * Fail closed: every door is shut unless it is known to belong to their business area.
 * - Pages: only what a visitor may open (directory, Partnerships, legal pages), the Classified Listing
 *   account, listing form, checkout and compare pages, and the contact page. Every other page, feed and
 *   community address leads to the business area.
 * - admin-ajax.php / admin-post.php: every handler that belongs to BuddyBoss, its add-ons, GamiPress or
 *   rtcl-buddyboss is refused. The owner is read from the file the handler is defined in, so handlers
 *   of later BuddyBoss versions are covered too.
 * - REST API: BuddyBoss' routes, and WordPress' own content routes (posts, users, media…).
 * - Forum form posts and BuddyBoss' parts of the heartbeat.
 *
 * The other way round, community members don't meet them there: they are left out of member lists,
 * search and recipient suggestions (nobody would read the message), and their community profile leads
 * to their public listing.
 *
 * Off switch: add_filter( 'spd_community_block', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

use SlimmingPlus\Directory\Cl\BusinessArea;
use SlimmingPlus\Directory\Setup\Steps\LegalPagesStep;
use SlimmingPlus\Directory\Setup\Steps\PagesStep;
use SlimmingPlus\Directory\Users\AccountType;
use SlimmingPlus\Directory\Users\CommunityAccess;
use SlimmingPlus\Directory\Users\CommunityJoin;
use SlimmingPlus\Directory\Users\ProfessionalJoin;

defined( 'ABSPATH' ) || exit;

final class CommunityGuard {

	/** Folders of the community's plugins and theme (never this child theme). */
	const OWNERS = '#/(?:plugins|themes)/(?:buddyboss-(?!theme-child/)[^/]+|gamipress[^/]*|bbpress)/|/rtcl-buddyboss/#';

	/** Background jobs that run as whoever opened the page; each checks its own nonce. */
	const BACKGROUND_AJAX = '#(?:_updater|_async_request)\z#';

	/** REST routes a professional without the community may not use. */
	const REST_ROUTES = '#\A/(?:buddyboss|buddypress|bbp|bbapp|gamipress|wp/v2(?!/users/me(?:/|\z)))(?:[/-]|\z)#i';

	/** Classified Listing page keys that belong to the business area. */
	const CL_PAGES = [ 'myaccount', 'listing_form', 'checkout', 'compare_page' ];

	/**
	 * @return void
	 */
	public static function init() {
		if ( ! CommunityAccess::enabled() ) {
			return;
		}
		// Before every other handler of the page: BuddyBoss' actions, forum posts, the join pages.
		add_action( 'template_redirect', [ __CLASS__, 'guard_page' ], -100 );
		// After every plugin has added its handlers.
		add_action( 'admin_init', [ __CLASS__, 'guard_admin_request' ], PHP_INT_MAX );
		add_filter( 'rest_request_before_callbacks', [ __CLASS__, 'guard_rest' ], 5, 3 );

		add_action( 'template_redirect', [ __CLASS__, 'professional_profile' ], -99 );
		add_action( 'bp_pre_user_query_construct', [ __CLASS__, 'hide_from_lists' ] );
		add_filter( 'bp_user_search_where_sql', [ __CLASS__, 'hide_from_search' ], 20, 2 );
	}

	/* -------------------------------------------------------------------------
	 * Pages
	 * ---------------------------------------------------------------------- */

	/**
	 * @return void
	 */
	public static function guard_page() {
		if ( CommunityAccess::has_community() ) {
			return;
		}
		// Forum forms and links are handled on any address, also on an allowed page.
		remove_all_actions( 'bbp_post_request' );
		remove_all_actions( 'bbp_get_request' );

		if ( self::is_unsubscribe_link() ) {
			// Saves the choice and redirects. Called here, so the page behind the link is never shown.
			do_action( 'bp_get_request_unsubscribe', 'unsubscribe' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- BuddyBoss hook.
		}
		if ( self::is_join_page() ) {
			// Form posts of the join pages change nothing for a professional; the pages lead to the business area.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display flag only.
			$new = isset( $_GET['spd_join'] ) && 'welcome' === $_GET['spd_join'];
			self::leave( $new ? [ BusinessArea::VIEW_KEY => 'welcome' ] : [] );
		}
		if ( self::is_open_request() ) {
			return;
		}
		// Site address, own profile (logo, login, "my account" links): just go there. Else say why.
		$own = function_exists( 'bp_is_my_profile' ) && bp_is_my_profile();
		self::leave( $own || is_front_page() || self::is_site_address() ? [] : [ BusinessArea::VIEW_KEY => 'no-community' ] );
	}

	/**
	 * Is this page part of the business area or open to everybody?
	 *
	 * @return bool
	 */
	private static function is_open_request() {
		$open = false;
		if ( is_robots() || is_favicon() ) {
			$open = true;
		} elseif ( ! PublicDirectory::is_community_request() && ! is_feed() ) {
			$open = is_404() || PublicDirectory::is_open_request() || is_page( self::open_page_ids() );
		}

		/**
		 * Whether a professional without the community may open the current page.
		 *
		 * @param bool $open Default: directory, business area, legal and contact pages.
		 */
		return (bool) apply_filters( 'spd_business_open_request', $open );
	}

	/**
	 * Pages a professional without the community may open, besides the directory itself.
	 *
	 * @return int[]
	 */
	public static function open_page_ids() {
		static $ids = null;
		if ( null !== $ids ) {
			return $ids;
		}
		$ids = [ PagesStep::page_id( CleanLogin::LOGIN_KEY ) ]; // /login/ only redirects.
		if ( class_exists( '\Rtcl\Helpers\Functions' ) && method_exists( '\Rtcl\Helpers\Functions', 'get_page_id' ) ) {
			foreach ( array_merge( self::CL_PAGES, [ 'listings' ] ) as $key ) {
				$ids[] = \Rtcl\Helpers\Functions::get_page_id( $key );
			}
		}
		$contact = get_page_by_path( 'contact-us' );
		$ids[]   = $contact instanceof \WP_Post ? $contact->ID : 0;
		$ids     = array_merge( $ids, LegalPagesStep::page_ids(), PagesStep::public_page_ids() );
		// Visitor pages that make no sense for somebody with an account.
		$ids = array_diff( array_map( 'absint', $ids ), [ HomeLanding::landing_id(), CommunityJoin::page_id(), ProfessionalJoin::page_id() ] );

		/**
		 * Pages a professional without the community may open, besides the directory itself.
		 *
		 * @param int[] $ids Page ids.
		 */
		$ids = array_map( 'absint', (array) apply_filters( 'spd_business_open_pages', $ids ) );
		$ids = array_values( array_unique( array_filter( $ids, static fn( $id ) => $id > 0 ) ) );
		// is_page( [] ) would mean "any page".
		$ids = $ids ? $ids : [ PHP_INT_MAX ];

		return $ids;
	}

	/**
	 * @return bool
	 */
	private static function is_join_page() {
		if ( PublicDirectory::is_community_request() ) {
			return false;
		}
		$landing = HomeLanding::landing_id();

		return ProfessionalJoin::is_join_page() || CommunityJoin::is_join_page() || ( $landing && is_page( $landing ) );
	}

	/**
	 * The unsubscribe link of a BuddyBoss e-mail: BuddyBoss checks its hash, saves and redirects.
	 *
	 * @return bool
	 */
	private static function is_unsubscribe_link() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- BuddyBoss checks the link's own hash.
		return isset( $_GET['action'], $_GET['nh'], $_GET['uid'] ) && 'unsubscribe' === $_GET['action']
			&& has_action( 'bp_get_request_unsubscribe' ) && self::is_site_address();
	}

	/**
	 * Is this the bare site address (whatever the query string)?
	 *
	 * @return bool
	 */
	private static function is_site_address() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised by esc_url_raw.
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		return trailingslashit( $path ) === trailingslashit( $home );
	}

	/**
	 * Go to the business area.
	 *
	 * @param array $args Query arguments.
	 *
	 * @return void
	 */
	private static function leave( array $args ) {
		$url = BusinessArea::url();
		nocache_headers();
		if ( '' === $url ) {
			// Account page missing: refuse instead of redirecting in circles.
			wp_die( esc_html( self::message() ), '', [ 'response' => 403 ] );
		}
		wp_safe_redirect( $args ? add_query_arg( $args, $url ) : $url );
		exit;
	}

	/**
	 * @return string Plain text.
	 */
	public static function message() {
		return __( 'The community is not part of a Professional / Advertiser account.', 'slimming-plus' );
	}

	/* -------------------------------------------------------------------------
	 * admin-ajax.php, admin-post.php, REST
	 * ---------------------------------------------------------------------- */

	/**
	 * @return void
	 */
	public static function guard_admin_request() {
		$ajax = wp_doing_ajax();
		$post = isset( $GLOBALS['pagenow'] ) && 'admin-post.php' === $GLOBALS['pagenow'];
		if ( ( ! $ajax && ! $post ) || CommunityAccess::has_community() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- only compared with registered hook names, exactly as WordPress reads it.
		$action = isset( $_REQUEST['action'] ) && is_string( $_REQUEST['action'] ) ? wp_unslash( $_REQUEST['action'] ) : '';
		if ( 'heartbeat' === $action ) {
			foreach ( [ 'heartbeat_received', 'heartbeat_send', 'heartbeat_tick' ] as $hook ) {
				self::remove_community_callbacks( $hook );
			}

			return;
		}
		if ( '' === $action || preg_match( self::BACKGROUND_AJAX, $action ) || ! self::community_callbacks( ( $ajax ? 'wp_ajax_' : 'admin_post_' ) . $action ) ) {
			return;
		}
		if ( $ajax ) {
			wp_send_json_error( [ 'message' => self::message(), 'feedback' => esc_html( self::message() ) ], 403 );
		}
		wp_die( esc_html( self::message() ), '', [ 'response' => 403 ] );
	}

	/**
	 * Callbacks of a hook that belong to the community's plugins.
	 *
	 * @param string $hook Hook name.
	 *
	 * @return array[] Each: [ callback, priority ].
	 */
	private static function community_callbacks( $hook ) {
		global $wp_filter;
		$found = [];
		if ( ! isset( $wp_filter[ $hook ] ) ) {
			return $found;
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( self::is_community_code( $callback['function'] ) ) {
					$found[] = [ $callback['function'], $priority ];
				}
			}
		}

		return $found;
	}

	/**
	 * @param string $hook Hook name.
	 *
	 * @return void
	 */
	private static function remove_community_callbacks( $hook ) {
		foreach ( self::community_callbacks( $hook ) as $callback ) {
			remove_filter( $hook, $callback[0], $callback[1] );
		}
	}

	/**
	 * Is this function or method defined in one of the community's plugins?
	 *
	 * @param mixed $callback Callback.
	 *
	 * @return bool
	 */
	private static function is_community_code( $callback ) {
		try {
			if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
				$callback = explode( '::', $callback, 2 );
			}
			if ( is_array( $callback ) ) {
				$code = new \ReflectionMethod( $callback[0], $callback[1] );
			} elseif ( is_object( $callback ) && ! $callback instanceof \Closure ) {
				$code = new \ReflectionMethod( $callback, '__invoke' );
			} else {
				$code = new \ReflectionFunction( $callback );
			}
		} catch ( \ReflectionException $e ) {
			return false; // Not callable: WordPress can't run it either.
		}

		return (bool) preg_match( self::OWNERS, wp_normalize_path( (string) $code->getFileName() ) );
	}

	/**
	 * Runs for every REST request, also inside a batch.
	 *
	 * @param mixed            $response Response so far (null to go on).
	 * @param array            $handler  Route handler.
	 * @param \WP_REST_Request $request  Request.
	 *
	 * @return mixed
	 */
	public static function guard_rest( $response, $handler, $request ) {
		if ( is_wp_error( $response ) || ! $request instanceof \WP_REST_Request
			|| ! preg_match( self::REST_ROUTES, (string) $request->get_route() ) || CommunityAccess::has_community() ) {
			return $response;
		}

		return new \WP_Error( 'spd_no_community', self::message(), [ 'status' => 403 ] );
	}

	/* -------------------------------------------------------------------------
	 * What community members see of them
	 * ---------------------------------------------------------------------- */

	/**
	 * A professional's community profile, opened by a member: their public listing, else the members list.
	 *
	 * @return void
	 */
	public static function professional_profile() {
		if ( ! is_user_logged_in() || ! function_exists( 'bp_is_user' ) || ! bp_is_user() ) {
			return;
		}
		$owner  = absint( bp_displayed_user_id() );
		$viewer = get_current_user_id();
		if ( ! $owner || $owner === $viewer || CommunityAccess::has_community( $owner )
			|| user_can( $viewer, 'edit_users' ) || AccountType::is_staff( $viewer ) ) {
			return;
		}
		$listing = BusinessArea::public_listing_url( $owner );
		$url     = '' !== $listing ? $listing : (string) bp_get_members_directory_permalink();
		nocache_headers();
		wp_safe_redirect( '' !== $url ? $url : home_url( '/' ) );
		exit;
	}

	/**
	 * Member directory, widgets, recipient suggestions. Lists of given ids are not touched.
	 *
	 * @param mixed $query BP_User_Query, before it runs.
	 *
	 * @return void
	 */
	public static function hide_from_lists( $query ) {
		if ( ! is_object( $query ) || ! isset( $query->query_vars ) || ! is_array( $query->query_vars ) || self::sees_everybody() ) {
			return;
		}
		$ids = CommunityAccess::user_ids_without();
		if ( ! $ids ) {
			return;
		}
		$exclude = isset( $query->query_vars['exclude'] ) ? $query->query_vars['exclude'] : [];
		$exclude = is_array( $exclude ) || ( is_string( $exclude ) && '' !== $exclude ) || is_int( $exclude ) ? wp_parse_id_list( $exclude ) : [];

		$query->query_vars['exclude'] = array_values( array_unique( array_merge( array_filter( $exclude ), $ids ) ) );
	}

	/**
	 * BuddyBoss' site search builds its own member query.
	 *
	 * @param mixed  $where  Conditions.
	 * @param string $column User id column, set by BuddyBoss.
	 *
	 * @return mixed
	 */
	public static function hide_from_search( $where, $column = 'id' ) {
		if ( ! is_array( $where ) || self::sees_everybody() ) {
			return $where;
		}
		$ids = CommunityAccess::user_ids_without();
		if ( $ids ) {
			global $wpdb;
			$marks   = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
			$where[] = $wpdb->prepare( "u.id NOT IN ( {$marks} )", $ids ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- placeholders only.
		}

		return $where;
	}

	/**
	 * Admins find every account, also in BuddyBoss' own admin screens.
	 *
	 * @return bool
	 */
	private static function sees_everybody() {
		return current_user_can( 'edit_users' );
	}
}
