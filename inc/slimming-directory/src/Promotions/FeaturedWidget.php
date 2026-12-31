<?php
/**
 * Widget "Slimming Plus: Featured professionals", see FeaturedProfessionals for who appears. Display only.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Promotions;

use SlimmingPlus\Directory\BuddyBoss\SingleLogin;

defined( 'ABSPATH' ) || exit;

final class FeaturedWidget extends \WP_Widget {

	const BASE = 'spd-featured';

	/** Text settings and their maximum length. */
	const TEXTS = [
		'title'  => 80,
		'label'  => 30,
		'button' => 60,
	];

	const MAX = 8;

	public function __construct() {
		parent::__construct(
			self::BASE,
			__( 'Slimming Plus: Featured professionals', 'slimming-plus' ),
			[
				'classname'             => 'widget_spd_featured',
				'description'           => __( 'Professionals with a paid plan, Premium first. A new selection on every page view.', 'slimming-plus' ),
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
		$body     = self::body( $instance, false );
		if ( '' === $body ) {
			return;
		}
		wp_enqueue_style( CommunityPromotions::HANDLE );

		/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
		$title = (string) apply_filters( 'widget_title', $instance['title'], $instance, $this->id_base );

		// Sidebar markup comes from register_sidebar(); the body is escaped in its template.
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $args['before_widget'];
		if ( '' !== $title ) {
			echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
		}
		echo $body;
		echo $args['after_widget'];
		// phpcs:enable
	}

	/**
	 * @param array $instance Clean settings.
	 * @param bool  $strip    Compact row above the content (true) or sidebar list (false).
	 *
	 * @return string Escaped HTML, '' when nobody is featured.
	 */
	public static function body( array $instance, $strip ) {
		$cards = array_values( array_filter( array_map( [ FeaturedProfessionals::class, 'card' ], FeaturedProfessionals::pick( $instance['count'] ) ) ) );

		return $cards ? CommunityPromotions::template(
			'featured',
			[
				'strip'  => (bool) $strip,
				'title'  => $instance['title'],
				'label'  => $instance['label'],
				'button' => $instance['button'],
				'url'    => SingleLogin::directory_url(),
				'cards'  => $cards,
			]
		) : '';
	}

	/**
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	public function form( $instance ) {
		$instance = self::clean( $instance );
		$labels   = [
			'title'  => __( 'Title', 'slimming-plus' ),
			'label'  => __( 'Advertising label', 'slimming-plus' ),
			'button' => __( 'Button to all professionals (empty = no button)', 'slimming-plus' ),
		];
		foreach ( self::TEXTS as $key => $max ) {
			printf(
				'<p><label for="%1$s">%2$s</label><input class="widefat" type="text" id="%1$s" name="%3$s" value="%4$s" maxlength="%5$d"></p>',
				esc_attr( $this->get_field_id( $key ) ),
				esc_html( $labels[ $key ] ),
				esc_attr( $this->get_field_name( $key ) ),
				esc_attr( $instance[ $key ] ),
				absint( $max )
			);
		}
		printf(
			'<p><label for="%1$s">%2$s</label> <input class="tiny-text" type="number" min="1" max="%5$d" id="%1$s" name="%3$s" value="%4$d"></p>',
			esc_attr( $this->get_field_id( 'count' ) ),
			esc_html__( 'Number of professionals', 'slimming-plus' ),
			esc_attr( $this->get_field_name( 'count' ) ),
			absint( $instance['count'] ),
			absint( self::MAX )
		);
		echo '<p>' . esc_html__( 'Shows professionals with an active Enhanced or Premium plan, and listings marked as Featured.', 'slimming-plus' ) . '</p>';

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
	 * @return array{title:string, label:string, button:string, count:int}
	 */
	public static function clean( $instance ) {
		$instance = is_array( $instance ) ? $instance : [];
		$out      = [];
		foreach ( self::TEXTS as $key => $max ) {
			$value       = isset( $instance[ $key ] ) && is_scalar( $instance[ $key ] ) ? sanitize_text_field( (string) $instance[ $key ] ) : '';
			$out[ $key ] = function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $max ) : substr( $value, 0, $max );
		}
		// Paid visibility is always labelled.
		$out['label'] = '' !== $out['label'] ? $out['label'] : __( 'Promoted', 'slimming-plus' );
		$count        = isset( $instance['count'] ) && is_scalar( $instance['count'] ) ? absint( $instance['count'] ) : 0;
		$out['count'] = $count ? min( self::MAX, $count ) : 4;

		return $out;
	}
}
