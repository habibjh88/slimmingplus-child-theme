<?php
/**
 * Promotion on the community pages (client, 2026-12-31): the "Featured professionals" panel and the
 * space for sponsored banners. Both sit beside the content and are labelled; nothing is added to the
 * news feed itself.
 *
 * Wide screens: two widgets in the BuddyBoss sidebars of the news feed, members, member profiles, groups
 * and forums (placed by the setup step PromotionsStep, then managed in Appearance › Widgets). Where
 * BuddyBoss moves the sidebar below the content (799 px; profiles 1030 px, groups 1080 px; earlier with the
 * side menu open), a compact strip above the content takes over. Photos, videos and documents have no sidebar: they show the strip on
 * every screen, following the widgets of the news feed. Removing a widget removes its part of the strip.
 *
 * A sidebar that holds only these widgets is not shown while they have nothing to show, so no empty
 * column appears.
 *
 * Display only: no request input, no writes.
 *
 * Off switch: add_filter( 'spd_community_promotions', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Promotions;

defined( 'ABSPATH' ) || exit;

final class CommunityPromotions {

	const HANDLE = 'spd-community-promotions';

	/** Page type => sidebars whose widgets decide what the strip shows. */
	const SIDEBARS = [
		'activity' => [ 'activity_right', 'activity_left' ],
		'members'  => [ 'members' ],
		'profile'  => [ 'profile' ],
		'groups'   => [ 'groups' ],
		'group'    => [ 'group' ],
		'forums'   => [ 'forums' ],
		'media'    => [ 'activity_right', 'activity_left' ],
	];

	/** Template actions above the content of these pages. */
	const STRIP_HOOKS = [
		'bp_before_directory_activity',
		'bp_before_directory_members_page',
		'bp_before_directory_groups_page',
		'bp_before_member_body',
		'bp_before_group_body',
		'bbp_template_before_forums_index',
		'bbp_template_before_single_forum',
		'bbp_template_before_single_topic',
		'bp_before_directory_media',
		'bp_before_directory_video',
		'bp_before_directory_document',
	];

	/** Profile screens without the sidebar (BuddyBoss' own conditions): no promotion there either. */
	const PRIVATE_SCREENS = [
		'bp_is_user_settings',
		'bp_is_user_messages',
		'bp_is_user_notifications',
		'bp_is_user_profile_edit',
		'bp_is_user_change_avatar',
		'bp_is_user_change_cover_image',
		'bp_is_user_front',
	];

	/** @var bool Is the feature on? */
	private static $on = false;

	/** @var string The action that prints the strip on this page. */
	private static $hook = '';

	/**
	 * @return void
	 */
	public static function init() {
		// Also while switched off: the placed widgets then leave no empty column.
		add_filter( 'is_active_sidebar', [ __CLASS__, 'hide_empty_sidebar' ], 20, 2 );

		/**
		 * Whether the community pages show featured professionals and sponsored banners.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_community_promotions', true ) ) {
			return;
		}
		self::$on = true;
		CommunityBanners::init();
		FeaturedProfessionals::init();

		add_action( 'widgets_init', [ __CLASS__, 'register_widgets' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 20 );
		foreach ( self::STRIP_HOOKS as $hook ) {
			add_action( $hook, [ __CLASS__, 'render_strip' ], 6 ); // Profiles: after the directory panel (5).
		}
	}

	/**
	 * @return void
	 */
	public static function register_widgets() {
		register_widget( FeaturedWidget::class );
		register_widget( BannerWidget::class );
	}

	/**
	 * Registered everywhere (the widgets may be used in another sidebar), loaded in the head on community pages.
	 *
	 * @return void
	 */
	public static function assets() {
		wp_register_style( self::HANDLE, SPD_URL . 'assets/css/community-promotions.css', [], SPD_VERSION );
		if ( '' !== self::place() ) {
			wp_enqueue_style( self::HANDLE );
		}
	}

	/**
	 * Which community page is this? A key of SIDEBARS, '' for any other page.
	 *
	 * @return string
	 */
	public static function place() {
		static $place = null;
		if ( null !== $place ) {
			return $place;
		}
		if ( ! did_action( 'wp' ) || ! function_exists( 'bp_is_user' ) ) {
			return ''; // Too early to know; not remembered.
		}

		return $place = self::find_place();
	}

	/**
	 * @return string
	 */
	private static function find_place() {
		if ( bp_is_user() ) {
			foreach ( self::PRIVATE_SCREENS as $check ) {
				if ( function_exists( $check ) && $check() ) {
					return '';
				}
			}

			return 'profile';
		}
		if ( function_exists( 'bp_is_group_create' ) && bp_is_group_create() ) {
			return '';
		}
		if ( function_exists( 'bp_is_group' ) && bp_is_group() ) {
			return 'group';
		}
		$checks = [
			'activity' => [ 'bp_is_activity_directory' ],
			'members'  => [ 'bp_is_members_directory' ],
			'groups'   => [ 'bp_is_groups_directory' ],
			'media'    => [ 'bp_is_media_directory', 'bp_is_video_directory', 'bp_is_document_directory' ],
			'forums'   => [ 'is_bbpress' ],
		];
		foreach ( $checks as $place => $functions ) {
			foreach ( $functions as $check ) {
				if ( function_exists( $check ) && $check() ) {
					return $place;
				}
			}
		}

		return '';
	}

	/**
	 * Compact strip above the content: one banner and a row of professionals.
	 *
	 * @return void
	 */
	public static function render_strip() {
		$place = self::place();
		$hook  = (string) current_action();
		// Several of the actions can fire on one page (a forum inside a group): the first one wins.
		// Not on Photos, where BuddyBoss also renders the video list and throws it away.
		if ( '' === $place || ( 'media' !== $place && '' !== self::$hook && $hook !== self::$hook ) ) {
			return;
		}
		self::$hook = $hook;

		$html   = '';
		$banner = self::placed_widget( $place, BannerWidget::BASE );
		if ( null !== $banner ) {
			$html .= BannerWidget::body( BannerWidget::clean( $banner ), $place, true );
		}
		$featured = self::placed_widget( $place, FeaturedWidget::BASE );
		if ( null !== $featured ) {
			$html .= FeaturedWidget::body( FeaturedWidget::clean( $featured ), true );
		}
		if ( '' === $html ) {
			return;
		}
		wp_enqueue_style( self::HANDLE );
		printf(
			'<div class="spd-promo-strip spd-promo-strip--%1$s">%2$s</div>',
			esc_attr( $place ),
			$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in its templates.
		);
	}

	/**
	 * Saved settings of our widget in the sidebar of a page type, null when it isn't there.
	 *
	 * @param string $place Page type.
	 * @param string $base  Widget id base.
	 *
	 * @return array|null
	 */
	private static function placed_widget( $place, $base ) {
		$sidebars = wp_get_sidebars_widgets();
		foreach ( self::SIDEBARS[ $place ] ?? [] as $sidebar ) {
			foreach ( isset( $sidebars[ $sidebar ] ) && is_array( $sidebars[ $sidebar ] ) ? $sidebars[ $sidebar ] : [] as $widget_id ) {
				$instance = self::instance( $widget_id, $base );
				if ( null !== $instance ) {
					return $instance;
				}
			}
		}

		return null;
	}

	/**
	 * @param mixed  $widget_id Widget id, e.g. "spd-banner-2".
	 * @param string $base      Widget id base.
	 *
	 * @return array|null Saved settings, null when it is another widget.
	 */
	private static function instance( $widget_id, $base ) {
		if ( ! is_string( $widget_id ) || ! preg_match( '/^' . preg_quote( $base, '/' ) . '-(\d+)$/', $widget_id, $match ) ) {
			return null;
		}
		$all = get_option( 'widget_' . $base, [] );
		$one = is_array( $all ) ? ( $all[ (int) $match[1] ] ?? null ) : null;

		return is_array( $one ) ? $one : null;
	}

	/**
	 * No empty column: a sidebar with only our widgets counts as empty while they have nothing to show.
	 *
	 * @param bool       $active  WordPress' answer.
	 * @param int|string $sidebar Sidebar id.
	 *
	 * @return bool
	 */
	public static function hide_empty_sidebar( $active, $sidebar ) {
		$place = self::place();
		if ( ! $active || is_admin() || '' === $place || ! in_array( $sidebar, self::SIDEBARS[ $place ], true ) ) {
			return $active;
		}
		$sidebars = wp_get_sidebars_widgets();
		foreach ( (array) ( $sidebars[ $sidebar ] ?? [] ) as $widget_id ) {
			if ( null !== self::instance( $widget_id, BannerWidget::BASE ) ) {
				if ( self::$on && CommunityBanners::pick( $place, 1 ) ) {
					return true;
				}
			} elseif ( null !== self::instance( $widget_id, FeaturedWidget::BASE ) ) {
				if ( self::$on && FeaturedProfessionals::pick( 1 ) ) {
					return true;
				}
			} else {
				return true; // Somebody else's widget.
			}
		}

		return false;
	}

	/**
	 * Render a template to a string.
	 *
	 * @param string $name Template in templates/promotions/.
	 * @param array  $args Template data.
	 *
	 * @return string
	 */
	public static function template( $name, array $args ) {
		ob_start();
		load_template( SPD_PATH . 'templates/promotions/' . sanitize_file_name( $name ) . '.php', false, $args );

		return trim( (string) ob_get_clean() );
	}
}
