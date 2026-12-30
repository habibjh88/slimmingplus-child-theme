<?php
/**
 * "Professional Directory" panel on every member's profile: listing locations and categories, no search bar.
 *
 * Wide screens: a widget in BuddyBoss' "Members → Single Profile" sidebar (placed by the setup step
 * ProfileDirectoryStep, then managed in Appearance › Widgets). Below 1031 px BuddyBoss moves that
 * sidebar under the whole profile, so there the same list sits above the profile content as a panel
 * that opens on tap, and the sidebar copy is hidden. Removing the widget removes both.
 *
 * Like the sidebar itself, it is not shown on the private full-width screens (messages, settings,
 * notifications, edit profile, change photo).
 *
 * Off switch: add_filter( 'spd_bp_profile_directory', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

defined( 'ABSPATH' ) || exit;

final class ProfileDirectory {

	const HANDLE  = 'spd-profile-directory';
	const SIDEBAR = 'profile';

	/** BuddyBoss' own conditions for a profile screen without the sidebar. */
	const NO_SIDEBAR = [
		'bp_is_user_settings',
		'bp_is_user_messages',
		'bp_is_user_notifications',
		'bp_is_user_profile_edit',
		'bp_is_user_change_avatar',
		'bp_is_user_change_cover_image',
		'bp_is_user_front',
	];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether member profiles show the "Professional Directory" panel.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_bp_profile_directory', true ) ) {
			return;
		}
		add_action( 'widgets_init', [ __CLASS__, 'register_widget' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 20 );
		add_action( 'bp_before_member_body', [ __CLASS__, 'render_compact' ], 5 );
	}

	/**
	 * @return void
	 */
	public static function register_widget() {
		register_widget( DirectoryWidget::class );
	}

	/**
	 * Registered everywhere (the widget may be used in another sidebar), loaded in the head on profiles.
	 *
	 * @return void
	 */
	public static function assets() {
		wp_register_style( self::HANDLE, SPD_URL . 'assets/css/profile-directory.css', [], SPD_VERSION );
		if ( self::is_profile_screen() && null !== self::placed_widget() ) {
			wp_enqueue_style( self::HANDLE );
		}
	}

	/**
	 * The panel above the profile content, for screens where the sidebar is not beside it.
	 *
	 * @return void
	 */
	public static function render_compact() {
		if ( ! self::is_profile_screen() ) {
			return;
		}
		$instance = self::placed_widget();
		if ( null === $instance ) {
			return;
		}
		$body = self::body( $instance );
		if ( '' === $body ) {
			return;
		}
		$title = '' !== $instance['title'] ? $instance['title'] : __( 'Professional Directory', 'slimming-plus' );

		wp_enqueue_style( self::HANDLE );
		load_template(
			SPD_PATH . 'templates/profile/directory-compact.php',
			false,
			[
				'title' => $title,
				'body'  => $body,
			]
		);
	}

	/**
	 * Location list, text, category list and button. '' when there is no category to show.
	 *
	 * @param array $instance Clean widget settings.
	 *
	 * @return string Escaped HTML.
	 */
	public static function body( array $instance ) {
		$groups = self::groups();
		if ( ! $groups ) {
			return '';
		}
		ob_start();
		load_template(
			SPD_PATH . 'templates/profile/directory-categories.php',
			false,
			[
				'groups'         => $groups,
				'locations'      => '' !== $instance['location'] ? self::locations() : [],
				'location_title' => $instance['location'],
				'text'           => $instance['text'],
				'button'         => $instance['button'],
				'url'            => SingleLogin::directory_url(),
			]
		);

		return trim( (string) ob_get_clean() );
	}

	/**
	 * Main categories, each with all categories below it, in the admin's order (Listings › Categories);
	 * without an order, as they were created. Categories without a listing are included.
	 *
	 * @return array<int, array{name:string, url:string, children:array}>
	 */
	private static function groups() {
		static $groups = null; // One page prints the list up to three times.
		if ( null !== $groups ) {
			return $groups;
		}
		$groups   = [];
		$taxonomy = isset( rtcl()->category ) ? (string) rtcl()->category : '';
		$terms    = '' !== $taxonomy && taxonomy_exists( $taxonomy ) ? get_terms(
			[
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			]
		) : [];
		if ( ! is_array( $terms ) || ! $terms ) {
			return $groups;
		}

		$order = [];
		foreach ( $terms as $term ) {
			$order[ $term->term_id ] = (int) get_term_meta( $term->term_id, '_rtcl_order', true );
		}
		usort(
			$terms,
			static function ( $a, $b ) use ( $order ) {
				return [ $order[ $a->term_id ], $a->term_id ] <=> [ $order[ $b->term_id ], $b->term_id ];
			}
		);

		$by_parent = [];
		foreach ( $terms as $term ) {
			$by_parent[ (int) $term->parent ][] = $term;
		}
		foreach ( $by_parent[0] ?? [] as $term ) {
			$item = self::item( $term );
			if ( $item ) {
				$groups[] = $item + [ 'children' => self::descendants( $term->term_id, $by_parent ) ];
			}
		}

		return $groups;
	}

	/**
	 * Top locations (the UK nations) in the admin's order, each with the areas directly below it, A to Z.
	 * Towns are left out: there are hundreds, and an area's page includes its towns.
	 *
	 * @return array<int, array{name:string, url:string, children:array}>
	 */
	private static function locations() {
		static $locations = null;
		if ( null !== $locations ) {
			return $locations;
		}
		$locations = [];
		$taxonomy  = isset( rtcl()->location ) ? (string) rtcl()->location : '';
		if ( '' === $taxonomy || ! taxonomy_exists( $taxonomy ) ) {
			return $locations;
		}
		$query = [
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'orderby'    => 'name',
		];
		$tops  = get_terms( $query + [ 'parent' => 0 ] );
		if ( ! is_array( $tops ) ) {
			return $locations;
		}
		usort(
			$tops,
			static function ( $a, $b ) {
				return [ (int) get_term_meta( $a->term_id, '_rtcl_order', true ), $a->term_id ] <=> [ (int) get_term_meta( $b->term_id, '_rtcl_order', true ), $b->term_id ];
			}
		);
		foreach ( $tops as $top ) {
			$item = self::item( $top );
			if ( ! $item ) {
				continue;
			}
			$areas       = get_terms( $query + [ 'parent' => $top->term_id ] );
			$locations[] = $item + [ 'children' => array_values( array_filter( array_map( [ __CLASS__, 'item' ], is_array( $areas ) ? $areas : [] ) ) ) ];
		}

		return $locations;
	}

	/**
	 * @param int   $parent    Term id.
	 * @param array $by_parent Terms by parent id.
	 * @param int   $depth     Guard against a broken term tree.
	 *
	 * @return array Flat list of items.
	 */
	private static function descendants( $parent, array $by_parent, $depth = 0 ) {
		$items = [];
		if ( $depth > 5 ) {
			return $items;
		}
		foreach ( $by_parent[ $parent ] ?? [] as $term ) {
			$item = self::item( $term );
			if ( $item ) {
				$items[] = $item;
			}
			$items = array_merge( $items, self::descendants( $term->term_id, $by_parent, $depth + 1 ) );
		}

		return $items;
	}

	/**
	 * @param \WP_Term $term Category or location.
	 *
	 * @return array{name:string, url:string}|array{} Plain text name (term names are stored HTML-escaped).
	 */
	private static function item( $term ) {
		$url = get_term_link( $term );

		return is_string( $url ) ? [
			'name' => wp_specialchars_decode( $term->name, ENT_QUOTES ),
			'url'  => $url,
		] : [];
	}

	/**
	 * A member profile screen on which BuddyBoss shows its profile sidebar?
	 *
	 * @return bool
	 */
	private static function is_profile_screen() {
		if ( ! function_exists( 'bp_is_user' ) || ! bp_is_user() ) {
			return false;
		}
		foreach ( self::NO_SIDEBAR as $check ) {
			if ( function_exists( $check ) && $check() ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Settings of our widget in the profile sidebar, null when it isn't there.
	 *
	 * @return array{title:string, location:string, text:string, button:string}|null
	 */
	private static function placed_widget() {
		$sidebars = wp_get_sidebars_widgets();
		$widgets  = isset( $sidebars[ self::SIDEBAR ] ) && is_array( $sidebars[ self::SIDEBAR ] ) ? $sidebars[ self::SIDEBAR ] : [];
		foreach ( $widgets as $widget_id ) {
			if ( is_string( $widget_id ) && preg_match( '/^' . DirectoryWidget::BASE . '-(\d+)$/', $widget_id, $match ) ) {
				$all = get_option( 'widget_' . DirectoryWidget::BASE, [] );
				$one = is_array( $all ) ? ( $all[ (int) $match[1] ] ?? null ) : null;

				return is_array( $one ) ? DirectoryWidget::clean( $one ) : null;
			}
		}

		return null;
	}
}
