<?php
/**
 * Setup step: "Featured professionals" and "Sponsored banner" widgets in the BuddyBoss sidebars
 * (data/community-promotions.php).
 *
 * Each one is added once; the widgets already there are not changed. What was placed is remembered
 * (option spd_setup_promotions), so a widget an admin moved, edited or removed stays that way.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

use SlimmingPlus\Directory\Promotions\BannerWidget;
use SlimmingPlus\Directory\Promotions\FeaturedWidget;

defined( 'ABSPATH' ) || exit;

final class PromotionsStep extends Step {

	/** Option: "sidebar:widget" => id of the widget placed or found by this step. */
	const OPTION_DONE = 'spd_setup_promotions';

	const WIDGETS = [
		'featured' => FeaturedWidget::class,
		'banner'   => BannerWidget::class,
	];

	/**
	 * @return string
	 */
	public function id() {
		return 'community-promotions';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Featured professionals and banner space on the community pages', 'slimming-plus' );
	}

	/**
	 * @return string
	 */
	public function unavailable_reason() {
		return function_exists( 'buddypress' ) ? '' : __( 'Needs the BuddyBoss Platform.', 'slimming-plus' );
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
	 * @param bool $write Save (true) or dry run (false).
	 *
	 * @return array Rows.
	 */
	private function process( $write ) {
		$done = get_option( self::OPTION_DONE, [] );
		$done = is_array( $done ) ? $done : [];
		$rows = [];
		foreach ( $this->data( 'community-promotions' ) as $item ) {
			$sidebar = isset( $item['sidebar'] ) ? sanitize_key( (string) $item['sidebar'] ) : '';
			$key     = isset( $item['widget'] ) ? (string) $item['widget'] : '';
			if ( ! isset( self::WIDGETS[ $key ] ) ) {
				continue;
			}
			$rows[] = $this->place( $sidebar, $key, isset( $item['after'] ) ? (string) $item['after'] : '', $item['settings'] ?? [], $done, $write );
		}
		if ( $write ) {
			update_option( self::OPTION_DONE, $done, false );
		}

		return $rows;
	}

	/**
	 * @param string $sidebar  Sidebar id.
	 * @param string $key      Key of WIDGETS.
	 * @param string $after    Id base of the widget it goes below, '' = top.
	 * @param mixed  $settings Widget settings.
	 * @param array  $done     Placed widgets, updated here.
	 * @param bool   $write    Save.
	 *
	 * @return array Row.
	 */
	private function place( $sidebar, $key, $after, $settings, array &$done, $write ) {
		global $wp_registered_sidebars;
		$class = self::WIDGETS[ $key ];
		$base  = $class::BASE;
		$mark  = $sidebar . ':' . $key;
		$name  = isset( $wp_registered_sidebars[ $sidebar ]['name'] ) ? (string) $wp_registered_sidebars[ $sidebar ]['name'] : $sidebar;
		$label = ( 'banner' === $key ? __( 'Sponsored banner', 'slimming-plus' ) : __( 'Featured professionals', 'slimming-plus' ) ) . ': ' . $name;
		if ( '' === $sidebar || ! is_registered_sidebar( $sidebar ) ) {
			return $this->row( self::SKIP, $label, __( 'This theme has no such sidebar.', 'slimming-plus' ) );
		}

		$sidebars = get_option( 'sidebars_widgets', [] );
		$sidebars = is_array( $sidebars ) ? $sidebars : [];
		$present  = isset( $sidebars[ $sidebar ] ) && is_array( $sidebars[ $sidebar ] ) ? array_values( $sidebars[ $sidebar ] ) : [];
		$position = 0;
		foreach ( $present as $index => $widget_id ) {
			$id_base = is_string( $widget_id ) ? (string) preg_replace( '/-\d+$/', '', $widget_id ) : '';
			if ( $id_base === $base ) {
				$done[ $mark ] = $widget_id;

				return $this->row( self::OK, $label, __( 'Placed; left as it is (Appearance › Widgets).', 'slimming-plus' ) );
			}
			if ( '' !== $after && $id_base === $after ) {
				$position = $index + 1;
			}
		}
		if ( isset( $done[ $mark ] ) ) {
			return $this->row( self::KEEP, $label, __( 'Moved or removed by an admin; not added again.', 'slimming-plus' ) );
		}

		if ( $write ) {
			$option    = 'widget_' . $base;
			$instances = get_option( $option, [] );
			$instances = is_array( $instances ) ? $instances : [];
			$numbers   = array_filter( array_keys( $instances ), 'is_int' );
			$number    = max( 1, $numbers ? max( $numbers ) : 0 ) + 1; // WordPress numbers multi-widgets from 2.

			$instances[ $number ]      = $class::clean( $settings );
			$instances['_multiwidget'] = 1;
			update_option( $option, $instances );

			$widget_id = $base . '-' . $number;
			array_splice( $present, $position, 0, [ $widget_id ] );
			$sidebars[ $sidebar ] = $present;
			update_option( 'sidebars_widgets', $sidebars );

			$check = get_option( 'sidebars_widgets', [] );
			if ( ! is_array( $check ) || ! in_array( $widget_id, (array) ( $check[ $sidebar ] ?? [] ), true ) ) {
				return $this->row( self::ERROR, $label, __( 'The widget could not be saved.', 'slimming-plus' ) );
			}
			$done[ $mark ] = $widget_id;
		}

		return $this->row( self::CREATE, $label, __( 'Added; other widgets stay', 'slimming-plus' ) );
	}
}
