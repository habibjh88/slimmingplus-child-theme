<?php
/**
 * Setup step: site footer columns (data/footer-menus.php).
 *
 * The original footer menus linked to one admin's profile (/members/<admin>/…) and held a
 * logout link with a fixed nonce, so visitors saw empty headings and members got someone
 * else's pages. For each footer widget area that still holds exactly those original menus,
 * this step creates a new menu (or adopts one with the same name) and puts it in the area as
 * one Navigation Menu widget. The old widgets go to Inactive Widgets and the old menus stay,
 * so an admin can switch back. Each area is set once: an area an admin has changed (also back
 * to the old menus), or a menu an admin deleted, is kept as it is. Items of a menu that already exists are never changed.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class FooterMenusStep extends Step {

	/** Option: setup key => menu term id of the menus this step created or adopted. */
	const OPTION_MENUS = 'spd_setup_footer_menus';

	/** BuddyBoss nav slug format (letters, digits, dash, underscore). */
	const BP_SLUG = '/^[a-z0-9_-]{1,40}$/';

	/**
	 * @return string
	 */
	public function id() {
		return 'footer-menus';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Footer menus', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		if ( ! function_exists( 'wp_create_nav_menu' ) || ! function_exists( 'wp_get_sidebars_widgets' ) ) {
			return __( 'WordPress menus or widgets are not available.', 'slimming-plus' );
		}

		return '';
	}

	/**
	 * @return array
	 */
	public function plan() {
		return $this->process( false );
	}

	/**
	 * @return array
	 */
	public function run() {
		return $this->process( true );
	}

	/**
	 * @param bool $write Apply changes (false = dry run).
	 * @return array
	 */
	private function process( $write ) {
		$rows    = [];
		$menus   = get_option( self::OPTION_MENUS, [] );
		$menus   = is_array( $menus ) ? $menus : [];
		$changed = false;

		foreach ( $this->data( 'footer-menus' ) as $def ) {
			$def = $this->validate( $def );
			if ( ! $def ) {
				$rows[] = $this->row( self::SKIP, __( 'Footer column', 'slimming-plus' ), __( 'Invalid data entry.', 'slimming-plus' ) );
				continue;
			}
			$label = sprintf( '%s (%s)', $def['title'], $def['sidebar'] );

			$own_id = isset( $menus[ $def['key'] ] ) ? (int) $menus[ $def['key'] ] : 0;
			if ( $own_id && ! wp_get_nav_menu_object( $own_id ) ) {
				$rows[] = $this->row( self::KEEP, $label, __( 'Menu was deleted by an admin; not created again.', 'slimming-plus' ) );
				continue;
			}

			$state = $this->area_state( $def, $own_id );
			if ( 'ours' === $state ) {
				$rows[] = $this->row( self::OK, $label, $def['menu'] );
				continue;
			}
			if ( 'original' !== $state || $own_id ) {
				$rows[] = $this->row( self::KEEP, $label, __( 'Footer area was changed by an admin; kept.', 'slimming-plus' ) );
				continue;
			}

			if ( ! $write ) {
				$rows[] = $this->row(
					self::CREATE,
					$label,
					sprintf(
						/* translators: %s: menu name. */
						__( 'Menu "%s" replaces the original footer menus (moved to Inactive Widgets).', 'slimming-plus' ),
						$def['menu']
					)
				);
				continue;
			}

			$menu_id = $this->create_menu( $def, $rows, $label );
			if ( ! $menu_id ) {
				continue;
			}
			$menus[ $def['key'] ] = $menu_id;
			$changed              = true;

			if ( ! $this->swap_area( $def, $menu_id ) ) {
				$rows[] = $this->row( self::ERROR, $label, __( 'Could not update the footer area.', 'slimming-plus' ) );
				continue;
			}
			$rows[] = $this->row( self::CREATE, $label, $def['menu'] );
		}

		if ( $write && $changed ) {
			update_option( self::OPTION_MENUS, $menus, false );
		}

		return $rows;
	}

	/**
	 * What the widget area holds now.
	 *
	 * @param array $def    Column definition.
	 * @param int   $own_id Menu id this step recorded (0 = none).
	 * @return string "original" (the menus in "replaces", in order), "ours" (one widget with our menu) or "other".
	 */
	private function area_state( array $def, $own_id ) {
		$sidebars = wp_get_sidebars_widgets();
		$widgets  = isset( $sidebars[ $def['sidebar'] ] ) && is_array( $sidebars[ $def['sidebar'] ] ) ? array_values( $sidebars[ $def['sidebar'] ] ) : [];
		$settings = get_option( 'widget_nav_menu', [] );
		$settings = is_array( $settings ) ? $settings : [];

		$menu_ids = [];
		foreach ( $widgets as $widget_id ) {
			if ( ! is_string( $widget_id ) || ! preg_match( '/^nav_menu-(\d+)$/', $widget_id, $m ) ) {
				return 'other';
			}
			$instance   = isset( $settings[ (int) $m[1] ] ) && is_array( $settings[ (int) $m[1] ] ) ? $settings[ (int) $m[1] ] : [];
			$menu_ids[] = isset( $instance['nav_menu'] ) ? (int) $instance['nav_menu'] : 0;
		}

		if ( $own_id && [ $own_id ] === $menu_ids ) {
			return 'ours';
		}

		if ( count( $menu_ids ) !== count( $def['replaces'] ) ) {
			return 'other';
		}
		foreach ( $menu_ids as $i => $menu_id ) {
			$menu = $menu_id ? wp_get_nav_menu_object( $menu_id ) : false;
			if ( ! $menu || $menu->slug !== $def['replaces'][ $i ] ) {
				return 'other';
			}
		}

		return 'original';
	}

	/**
	 * Create the menu with its items, or adopt an existing menu of the same name (items untouched).
	 *
	 * @param array  $def   Column definition.
	 * @param array  $rows  Result rows (skipped items are added).
	 * @param string $label Row label.
	 * @return int Menu id, 0 on failure.
	 */
	private function create_menu( array $def, array &$rows, $label ) {
		$existing = wp_get_nav_menu_object( $def['menu'] );
		if ( $existing ) {
			return (int) $existing->term_id;
		}

		$menu_id = wp_create_nav_menu( $def['menu'] );
		if ( is_wp_error( $menu_id ) || ! $menu_id ) {
			$rows[] = $this->row( self::ERROR, $label, __( 'Could not create the menu.', 'slimming-plus' ) );

			return 0;
		}

		$position = 0;
		foreach ( $def['items'] as $item ) {
			$args = $this->item_args( $item );
			if ( ! $args ) {
				$rows[] = $this->row(
					self::SKIP,
					$label,
					sprintf(
						/* translators: %s: menu item title. */
						__( 'Link "%s" left out: its page or BuddyBoss is missing.', 'slimming-plus' ),
						$item['title']
					)
				);
				continue;
			}
			$args['menu-item-position'] = ++$position;
			$args['menu-item-status']   = 'publish';
			wp_update_nav_menu_item( (int) $menu_id, 0, $args );
		}

		return (int) $menu_id;
	}

	/**
	 * Menu item fields for one data item.
	 *
	 * @param array $item Item definition.
	 * @return array Empty when the target does not exist.
	 */
	private function item_args( array $item ) {
		if ( 'page' === $item['type'] ) {
			$page = get_page_by_path( $item['slug'], OBJECT, 'page' );
			if ( ! $page || 'publish' !== $page->post_status ) {
				return [];
			}

			return [
				'menu-item-title'     => $item['title'],
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => (int) $page->ID,
			];
		}

		// BuddyBoss sets the URL per visitor from the "bp-<slug>-nav" class (bp_setup_nav_menu_item).
		if ( ! function_exists( 'bp_setup_nav_menu_item' ) ) {
			return [];
		}

		return [
			'menu-item-title'   => $item['title'],
			'menu-item-type'    => 'custom',
			'menu-item-url'     => '#',
			'menu-item-classes' => 'bp-menu bp-' . $item['slug'] . '-nav',
		];
	}

	/**
	 * Put one Navigation Menu widget with our menu in the area; the old widgets go to Inactive Widgets.
	 *
	 * @param array $def     Column definition.
	 * @param int   $menu_id Menu id.
	 * @return bool
	 */
	private function swap_area( array $def, $menu_id ) {
		$settings = get_option( 'widget_nav_menu', [] );
		$settings = is_array( $settings ) ? $settings : [];
		$numbers  = array_filter( array_keys( $settings ), 'is_int' );
		$number   = $numbers ? max( $numbers ) + 1 : 2;

		$settings[ $number ]       = [
			'title'    => $def['title'],
			'nav_menu' => (int) $menu_id,
		];
		$settings['_multiwidget'] = 1;
		update_option( 'widget_nav_menu', $settings );

		$sidebars = wp_get_sidebars_widgets();
		$old      = isset( $sidebars[ $def['sidebar'] ] ) && is_array( $sidebars[ $def['sidebar'] ] ) ? $sidebars[ $def['sidebar'] ] : [];
		$inactive = isset( $sidebars['wp_inactive_widgets'] ) && is_array( $sidebars['wp_inactive_widgets'] ) ? $sidebars['wp_inactive_widgets'] : [];

		$sidebars['wp_inactive_widgets'] = array_values( array_merge( $inactive, $old ) );
		$sidebars[ $def['sidebar'] ]     = [ 'nav_menu-' . $number ];
		wp_set_sidebars_widgets( $sidebars );

		$check = wp_get_sidebars_widgets();

		return isset( $check[ $def['sidebar'] ] ) && [ 'nav_menu-' . $number ] === array_values( (array) $check[ $def['sidebar'] ] );
	}

	/**
	 * @param mixed $raw Data entry.
	 * @return array|null
	 */
	private function validate( $raw ) {
		if ( ! is_array( $raw ) ) {
			return null;
		}
		foreach ( [ 'key', 'sidebar', 'menu', 'title' ] as $field ) {
			if ( empty( $raw[ $field ] ) || ! is_string( $raw[ $field ] ) ) {
				return null;
			}
		}
		if ( ! preg_match( '/^[a-z0-9-]+$/', $raw['key'] ) || ! preg_match( '/^footer-[1-4]$/', $raw['sidebar'] ) ) {
			return null;
		}
		if ( empty( $raw['replaces'] ) || ! is_array( $raw['replaces'] ) || empty( $raw['items'] ) || ! is_array( $raw['items'] ) ) {
			return null;
		}

		$items = [];
		foreach ( $raw['items'] as $item ) {
			if ( ! is_array( $item ) || empty( $item['title'] ) || ! is_string( $item['title'] ) || empty( $item['slug'] ) || ! is_string( $item['slug'] ) ) {
				return null;
			}
			$type = $item['type'] ?? '';
			if ( 'page' === $type && sanitize_title( $item['slug'] ) === $item['slug'] ) {
				$items[] = [ 'type' => 'page', 'slug' => $item['slug'], 'title' => sanitize_text_field( $item['title'] ) ];
			} elseif ( 'bp' === $type && preg_match( self::BP_SLUG, $item['slug'] ) ) {
				$items[] = [ 'type' => 'bp', 'slug' => $item['slug'], 'title' => sanitize_text_field( $item['title'] ) ];
			} else {
				return null;
			}
		}

		return [
			'key'      => $raw['key'],
			'sidebar'  => $raw['sidebar'],
			'replaces' => array_values( array_map( 'sanitize_title', $raw['replaces'] ) ),
			'menu'     => sanitize_text_field( $raw['menu'] ),
			'title'    => sanitize_text_field( $raw['title'] ),
			'items'    => $items,
		];
	}
}
