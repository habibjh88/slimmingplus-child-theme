<?php
/**
 * Widget "Slimming Plus: Professional Directory": listing locations and categories as links, no search bar.
 *
 * Made for the BuddyBoss profile sidebar, see ProfileDirectory. Display only.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\BuddyBoss;

defined( 'ABSPATH' ) || exit;

final class DirectoryWidget extends \WP_Widget {

	const BASE = 'spd-directory';

	/** Settings: text fields and their maximum length. */
	const FIELDS = [
		'title'    => 80,
		'location' => 60,
		'text'     => 200,
		'button'   => 60,
	];

	public function __construct() {
		parent::__construct(
			self::BASE,
			__( 'Slimming Plus: Professional Directory', 'slimming-plus' ),
			[
				'classname'             => 'widget_spd_directory',
				'description'           => __( 'All directory categories and locations as links. Made for member profiles.', 'slimming-plus' ),
				'show_instance_in_rest' => true,
			]
		);
	}

	/**
	 * @param array $args     Sidebar markup.
	 * @param array $instance Settings.
	 *
	 * @return void
	 */
	public function widget( $args, $instance ) {
		$instance = self::clean( $instance );
		$body     = ProfileDirectory::body( $instance );
		if ( '' === $body ) {
			return;
		}
		wp_enqueue_style( ProfileDirectory::HANDLE );

		/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
		$title = apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );

		// Sidebar markup comes from register_sidebar(); the body is escaped in its template.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $args['before_widget'];
		if ( '' !== (string) $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
		}
		echo '<div class="spd-dirbox">' . $body . '</div>';
		echo $args['after_widget'];
		// phpcs:enable
	}

	/**
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	public function form( $instance ) {
		$instance = self::clean( $instance );
		$labels   = [
			'title'    => __( 'Title', 'slimming-plus' ),
			'location' => __( 'Heading of the location list (empty = no locations)', 'slimming-plus' ),
			'text'     => __( 'Text above the categories', 'slimming-plus' ),
			'button'   => __( 'Button to all professionals (empty = no button)', 'slimming-plus' ),
		];
		foreach ( self::FIELDS as $key => $max ) {
			printf(
				'<p><label for="%1$s">%2$s</label><input class="widefat" type="text" id="%1$s" name="%3$s" value="%4$s" maxlength="%5$d"></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_html( $labels[ $key ] ),
				esc_attr( $this->get_field_name( $key ) ),
				esc_attr( $instance[ $key ] ),
				absint( $max )
			);
		}
		echo '<p>' . esc_html__( 'The categories and locations come from Listings › Categories and Listings › Locations.', 'slimming-plus' ) . '</p>';

		return '';
	}

	/**
	 * @param array $new_instance New settings.
	 * @param array $old_instance Old settings.
	 *
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return self::clean( $new_instance );
	}

	/**
	 * @param mixed $instance Raw settings.
	 *
	 * @return array{title:string, location:string, text:string, button:string}
	 */
	public static function clean( $instance ) {
		// Widgets saved before the location list existed have no such setting: show it.
		if ( is_array( $instance ) && ! isset( $instance['location'] ) ) {
			$instance['location'] = __( 'Browse by location', 'slimming-plus' );
		}
		$out = [];
		foreach ( self::FIELDS as $key => $max ) {
			$value       = is_array( $instance ) && isset( $instance[ $key ] ) && is_scalar( $instance[ $key ] ) ? sanitize_text_field( (string) $instance[ $key ] ) : '';
			$out[ $key ] = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
		}

		return $out;
	}
}
