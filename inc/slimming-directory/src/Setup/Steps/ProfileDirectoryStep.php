<?php
/**
 * Setup step: "Professional Directory" widget in the BuddyBoss profile sidebar (data/profile-directory.php).
 *
 * Added once, above the widgets already there; those are not changed. The placed widget is remembered
 * (option spd_setup_profile_directory), so one an admin moved, edited or removed stays that way.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

use SlimmingPlus\Directory\BuddyBoss\DirectoryWidget;

defined( 'ABSPATH' ) || exit;

final class ProfileDirectoryStep extends Step {

	/** Option: id of the widget placed or found by this step. */
	const OPTION_DONE = 'spd_setup_profile_directory';

	/**
	 * @return string
	 */
	public function id() {
		return 'profile-directory';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'Professional Directory panel on member profiles', 'slimming-plus' );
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
		$data    = $this->data( 'profile-directory' );
		$sidebar = isset( $data['sidebar'] ) ? sanitize_key( (string) $data['sidebar'] ) : '';
		/* translators: %s: sidebar id */
		$label = sprintf( __( 'Widget in sidebar: %s', 'slimming-plus' ), $sidebar );
		if ( '' === $sidebar || ! is_registered_sidebar( $sidebar ) ) {
			return [ $this->row( self::SKIP, $label, __( 'This theme has no such sidebar.', 'slimming-plus' ) ) ];
		}

		$sidebars = get_option( 'sidebars_widgets', [] );
		$sidebars = is_array( $sidebars ) ? $sidebars : [];
		foreach ( $sidebars as $sidebar_id => $widgets ) {
			if ( 'wp_inactive_widgets' === $sidebar_id || ! is_array( $widgets ) ) {
				continue;
			}
			foreach ( $widgets as $widget_id ) {
				if ( is_string( $widget_id ) && 0 === strpos( $widget_id, DirectoryWidget::BASE . '-' ) ) {
					if ( $write && ! get_option( self::OPTION_DONE ) ) {
						update_option( self::OPTION_DONE, $widget_id, false );
					}

					return [ $this->row( self::OK, $label, __( 'Placed; left as it is (Appearance › Widgets).', 'slimming-plus' ) ) ];
				}
			}
		}
		if ( get_option( self::OPTION_DONE ) ) {
			return [ $this->row( self::KEEP, $label, __( 'Removed by an admin; not added again.', 'slimming-plus' ) ) ];
		}

		$instance = DirectoryWidget::clean( $data['widget'] ?? [] );
		if ( $write ) {
			$option    = 'widget_' . DirectoryWidget::BASE;
			$instances = get_option( $option, [] );
			$instances = is_array( $instances ) ? $instances : [];
			$numbers   = array_filter( array_keys( $instances ), 'is_int' );
			$number    = max( 1, $numbers ? max( $numbers ) : 0 ) + 1; // WordPress numbers multi-widgets from 2.

			$instances[ $number ]      = $instance;
			$instances['_multiwidget'] = 1;
			update_option( $option, $instances );

			$widget_id            = DirectoryWidget::BASE . '-' . $number;
			$present              = isset( $sidebars[ $sidebar ] ) && is_array( $sidebars[ $sidebar ] ) ? array_values( $sidebars[ $sidebar ] ) : [];
			$sidebars[ $sidebar ] = array_merge( [ $widget_id ], $present );
			update_option( 'sidebars_widgets', $sidebars );

			$check = get_option( 'sidebars_widgets', [] );
			if ( ! is_array( $check ) || ! in_array( $widget_id, (array) ( $check[ $sidebar ] ?? [] ), true ) ) {
				return [ $this->row( self::ERROR, $label, __( 'The widget could not be saved.', 'slimming-plus' ) ) ];
			}
			update_option( self::OPTION_DONE, $widget_id, false );
		}

		/* translators: %s: widget title */
		return [ $this->row( self::CREATE, $label, sprintf( __( '"%s" at the top; other widgets stay', 'slimming-plus' ), $instance['title'] ) ) ];
	}
}
