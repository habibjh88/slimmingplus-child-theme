<?php
/**
 * Menus of a professional without the community (Users\CommunityAccess).
 *
 * BuddyBoss' header, side panel, phone menu and profile dropdown show the business area instead of the
 * community; search, messages and notifications leave the header (they are community tools). Footer and
 * other menus lose their community links, and a footer column with nothing left is not shown.
 *
 * Display only, for the current page view: the saved menus and theme options are not changed.
 * What can be opened is decided by CommunityGuard, not by these menus.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

use SlimmingPlus\Directory\Cl\BusinessArea;
use SlimmingPlus\Directory\Users\CommunityAccess;

defined( 'ABSPATH' ) || exit;

final class BusinessMenus {

	/** Theme menu locations that get the business menu. */
	const LOCATIONS = [ 'header-menu', 'mobile-menu-logged-in', 'buddypanel-loggedin', 'header-my-account' ];

	/** Theme header options (option => keys) switched off for the page view. */
	const HEADER_TOOLS = [
		'desktop_component_opt_multi_checkbox' => [ 'desktop_header_search', 'desktop_messages', 'desktop_notifications' ],
		'mobile_component_opt_multi_checkbox'  => [ 'mobile_header_search', 'mobile_messages', 'mobile_notifications' ],
	];

	/**
	 * @return void
	 */
	public static function init() {
		if ( CommunityAccess::enabled() ) {
			// After CommunityGuard has let the page through.
			add_action( 'template_redirect', [ __CLASS__, 'setup' ], 5 );
		}
	}

	/**
	 * @return void
	 */
	public static function setup() {
		if ( CommunityAccess::has_community() || '' === BusinessArea::url() ) {
			return;
		}
		add_filter( 'wp_nav_menu_objects', [ __CLASS__, 'menu' ], 100, 2 );
		add_filter( 'nav_menu_item_id', [ __CLASS__, 'item_id' ], 20, 2 );
		add_filter( 'bb_theme_buddypanel_nav_menu_item_icon', [ __CLASS__, 'panel_icon' ], 20, 2 );
		add_filter( 'sidebars_widgets', [ __CLASS__, 'footer_widgets' ], 100 );
		add_filter( 'bp_core_get_user_domain', [ __CLASS__, 'own_profile_url' ], 20, 2 );
		add_filter( 'body_class', [ __CLASS__, 'body_class' ] );
		self::hide_header_tools();

		if ( defined( 'THEME_HOOK_PREFIX' ) ) {
			$hook = THEME_HOOK_PREFIX . 'header_user_menu_items';
			remove_all_actions( $hook );
			add_action( $hook, [ __CLASS__, 'profile_dropdown' ] );
		}
	}

	/**
	 * The theme reads these options from a global and has no filter for them.
	 *
	 * @return void
	 */
	private static function hide_header_tools() {
		if ( ! function_exists( 'buddyboss_theme_get_option' ) ) {
			return;
		}
		buddyboss_theme_get_option( 'buddyboss_header' ); // Fills the global.
		global $buddyboss_theme_options;
		foreach ( self::HEADER_TOOLS as $option => $keys ) {
			foreach ( $keys as $key ) {
				if ( isset( $buddyboss_theme_options[ $option ][ $key ] ) ) {
					$buddyboss_theme_options[ $option ][ $key ] = ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- theme's global, this page view only.
				}
			}
		}
	}

	/**
	 * Pages of the business area.
	 *
	 * @param bool $all Everything (side panel, phone menu, dropdown) or the main ones (header).
	 *
	 * @return array<string, array{label:string, icon:string, url:string}>
	 */
	public static function pages( $all ) {
		$pages = [
			''          => [ BusinessArea::name(), 'briefcase' ],
			'listings'  => [ __( 'My listings', 'slimming-plus' ), 'list' ],
			'packages'  => [ __( 'Packages', 'slimming-plus' ), 'award' ],
			'directory' => [ __( 'Find a professional', 'slimming-plus' ), 'search' ],
		];
		if ( $all ) {
			$pages = array_merge(
				array_slice( $pages, 0, 3, true ),
				[
					'payments'     => [ __( 'Payments', 'slimming-plus' ), 'credit-card' ],
					'chat'         => [ __( 'Messages', 'slimming-plus' ), 'comments' ],
					'edit-account' => [ __( 'Account details', 'slimming-plus' ), 'user' ],
				],
				array_slice( $pages, 3, null, true ),
				[
					'switch-back' => [ __( 'Switch back to Admin', 'slimming-plus' ), 'undo' ], // Only for an admin using "View As".
					'logout'      => [ __( 'Log out', 'slimming-plus' ), 'sign-out' ],
				]
			);
		}

		$out = [];
		foreach ( $pages as $key => $page ) {
			if ( 'directory' === $key ) {
				$url = SingleLogin::directory_url();
			} elseif ( 'switch-back' === $key ) {
				$url = BusinessArea::switch_back_url();
			} elseif ( 'logout' === $key ) {
				$url = str_replace( '&amp;', '&', wp_logout_url( home_url( '/' ) ) );
			} else {
				$url = BusinessArea::link( $key );
			}
			if ( '' !== $url ) {
				$out[ $key ] = [
					'label' => $page[0],
					'icon'  => $page[1],
					'url'   => $url,
				];
			}
		}

		/**
		 * Menu of a professional without the community.
		 *
		 * @param array $out Key => { label, icon (BuddyBoss icon name), url }.
		 * @param bool  $all All pages, or only the main ones of the header.
		 */
		return (array) apply_filters( 'spd_business_menu', $out, $all );
	}

	/**
	 * @param mixed $items Menu item objects.
	 * @param mixed $args  wp_nav_menu() arguments.
	 *
	 * @return mixed
	 */
	public static function menu( $items, $args = null ) {
		if ( ! is_array( $items ) ) {
			return $items;
		}
		$location = is_object( $args ) && isset( $args->theme_location ) ? (string) $args->theme_location : '';
		if ( ! in_array( $location, self::LOCATIONS, true ) ) {
			return self::without_community( $items );
		}
		// On phones the theme prints the header menu again as the side menu.
		$is_mobile = isset( $args->menu_class ) && false !== strpos( (string) $args->menu_class, 'mobile-menu' );

		return self::menu_objects( self::pages( 'header-menu' !== $location || $is_mobile ), 'buddypanel-loggedin' === $location );
	}

	/**
	 * @param array $pages Pages.
	 * @param bool  $panel Side panel: the label needs the theme's class, so it hides when the panel is closed.
	 *
	 * @return object[] Items as wp_nav_menu() expects them.
	 */
	private static function menu_objects( array $pages, $panel ) {
		$here  = untrailingslashit( strtok( SingleLogin::current_url(), '?' ) );
		$items = [];
		$order = 0;
		foreach ( $pages as $key => $page ) {
			++$order;
			$current         = untrailingslashit( strtok( $page['url'], '?' ) ) === $here;
			$items[ $order ] = (object) [
				'ID'               => 0,
				'db_id'            => $order,
				'menu_item_parent' => '0',
				'menu_order'       => $order,
				'object_id'        => '0',
				'object'           => 'custom',
				'type'             => 'custom',
				'post_type'        => 'nav_menu_item',
				'post_content'     => '',
				'spd_icon'         => 'bb-icon-' . sanitize_html_class( $page['icon'] ),
				'title'            => sprintf(
					'<i class="_mi _before bb-icon-l buddyboss bb-icon-%1$s" aria-hidden="true"></i><span%3$s>%2$s</span>',
					esc_attr( sanitize_html_class( $page['icon'] ) ),
					esc_html( $page['label'] ),
					$panel ? ' class="link-text"' : ''
				),
				'url'              => $page['url'],
				'target'           => '',
				'attr_title'       => '',
				'description'      => '',
				'xfn'              => '',
				'classes'          => array_merge( [ 'menu-item', 'menu-item-type-custom', 'icon-added', 'spd-business-item', 'spd-business-item--' . ( '' === $key ? 'overview' : sanitize_html_class( $key ) ) ], $current ? [ 'current-menu-item' ] : [] ),
				'current'          => $current,
			];
		}

		return $items;
	}

	/**
	 * Business items have no post: no "menu-item-0" id on each of them.
	 *
	 * @param mixed $id   Id attribute.
	 * @param mixed $item Menu item.
	 *
	 * @return mixed
	 */
	public static function item_id( $id, $item = null ) {
		return is_object( $item ) && isset( $item->classes ) && in_array( 'spd-business-item', (array) $item->classes, true ) ? '' : $id;
	}

	/**
	 * Side panel: the title already has its icon. With an icon given here the theme adds no second one.
	 *
	 * @param mixed $icon Icon class from the theme.
	 * @param mixed $item Menu item.
	 *
	 * @return mixed
	 */
	public static function panel_icon( $icon, $item = null ) {
		return is_object( $item ) && ! empty( $item->spd_icon ) ? esc_attr( $item->spd_icon ) : $icon;
	}

	/**
	 * Any other menu (footer): without links this account can't open.
	 *
	 * @param object[] $items Menu items.
	 *
	 * @return object[]
	 */
	private static function without_community( array $items ) {
		$kept    = [];
		$dropped = [];
		foreach ( $items as $index => $item ) {
			$parent = isset( $item->menu_item_parent ) ? absint( $item->menu_item_parent ) : 0;
			$item   = $parent && isset( $dropped[ $parent ] ) ? null : self::translate_item( $item );
			if ( $item ) {
				$kept[ $index ] = $item;
			} else {
				$dropped[ absint( $items[ $index ]->db_id ?? 0 ) ] = true;
			}
		}

		return $kept;
	}

	/**
	 * @param object $item Menu item.
	 *
	 * @return object|null The item to show, null to leave it out.
	 */
	private static function translate_item( $item ) {
		$classes = isset( $item->classes ) ? (array) $item->classes : [];
		$url     = isset( $item->url ) ? (string) $item->url : '';

		// BuddyBoss' own links: profile and settings have a counterpart here.
		if ( in_array( 'bp-menu', $classes, true ) ) {
			if ( in_array( 'bp-logout-nav', $classes, true ) ) {
				return $item;
			}
			$own = [
				'bp-profile-nav'  => [ '', BusinessArea::name() ],
				'bp-settings-nav' => [ 'edit-account', __( 'Account details', 'slimming-plus' ) ],
			];
			foreach ( $own as $class => $page ) {
				$link = in_array( $class, $classes, true ) ? BusinessArea::link( $page[0] ) : '';
				if ( '' !== $link ) {
					$item        = clone $item;
					$item->url   = $link;
					$item->title = esc_html( $page[1] );

					return $item;
				}
			}

			return null;
		}
		if ( isset( $item->type, $item->object ) && 'post_type' === $item->type && 'page' === $item->object ) {
			return in_array( absint( $item->object_id ), CommunityGuard::open_page_ids(), true ) ? $item : null;
		}
		if ( '' === $url || '#' === $url[0] ) {
			return $item; // Heading.
		}
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( $host && strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) !== $host ) {
			return $item; // Another website.
		}
		if ( isset( $item->type ) && 'custom' !== $item->type ) {
			// Directory categories, locations and listings are open; blog posts and forums are not.
			return isset( $item->object ) && 0 === strpos( (string) $item->object, 'rtcl_' ) ? $item : null;
		}

		return in_array( url_to_postid( $url ), CommunityGuard::open_page_ids(), true ) ? $item : null;
	}

	/**
	 * Leave out menu widgets with nothing left to show, so no empty column with a title remains.
	 *
	 * @param mixed $sidebars Sidebar id => widget ids.
	 *
	 * @return mixed
	 */
	public static function footer_widgets( $sidebars ) {
		static $empty = null;
		if ( ! is_array( $sidebars ) ) {
			return $sidebars;
		}
		if ( null === $empty ) {
			$empty = [];
			foreach ( (array) get_option( 'widget_nav_menu', [] ) as $number => $widget ) {
				if ( ! is_array( $widget ) || empty( $widget['nav_menu'] ) ) {
					continue;
				}
				$items = wp_get_nav_menu_items( absint( $widget['nav_menu'] ) );
				if ( $items && ! self::without_community( $items ) ) {
					$empty[] = 'nav_menu-' . absint( $number );
				}
			}
		}
		foreach ( $sidebars as $id => $widgets ) {
			if ( is_array( $widgets ) && 0 === strpos( (string) $id, 'footer-' ) ) {
				$sidebars[ $id ] = array_values( array_diff( $widgets, $empty ) );
			}
		}

		return $sidebars;
	}

	/**
	 * The theme links the name and photo in the header to the community profile.
	 *
	 * @param mixed $url     Profile URL.
	 * @param mixed $user_id User id.
	 *
	 * @return mixed
	 */
	public static function own_profile_url( $url, $user_id = 0 ) {
		return absint( $user_id ) === get_current_user_id() ? trailingslashit( BusinessArea::url() ) : $url;
	}

	/**
	 * @param mixed $classes Body classes.
	 *
	 * @return mixed
	 */
	public static function body_class( $classes ) {
		if ( is_array( $classes ) ) {
			$classes[] = 'spd-business';
		}

		return $classes;
	}

	/**
	 * Profile dropdown, in the theme's own markup.
	 *
	 * @return void
	 */
	public static function profile_dropdown() {
		foreach ( self::pages( true ) as $key => $page ) {
			printf(
				'<li class="%1$s"><a class="ab-item" href="%2$s"><i class="bb-icon-l bb-icon-%3$s" aria-hidden="true"></i>%4$s</a></li>',
				esc_attr( 'logout' === $key ? 'logout-link' : 'spd-business-link' ),
				esc_url( $page['url'] ),
				esc_attr( sanitize_html_class( $page['icon'] ) ),
				esc_html( $page['label'] )
			);
		}
	}
}
