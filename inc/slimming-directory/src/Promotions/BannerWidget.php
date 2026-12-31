<?php
/**
 * Widget "Slimming Plus: Sponsored banner": the space for banners from Listings › Community banners.
 * Display only; prints nothing while no banner is running for the page.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Promotions;

defined( 'ABSPATH' ) || exit;

final class BannerWidget extends \WP_Widget {

	const BASE = 'spd-banner';
	const MAX  = 3;

	public function __construct() {
		parent::__construct(
			self::BASE,
			__( 'Slimming Plus: Sponsored banner', 'slimming-plus' ),
			[
				'classname'             => 'widget_spd_banner',
				'description'           => __( 'Banners from Listings › Community banners. They take turns, a new one on every page view.', 'slimming-plus' ),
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
		$body = self::body( self::clean( $instance ), CommunityPromotions::place(), false );
		if ( '' === $body ) {
			return;
		}
		wp_enqueue_style( CommunityPromotions::HANDLE );
		// Sidebar markup comes from register_sidebar(); the body is escaped in its template.
		echo $args['before_widget'] . $body . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * @param array  $instance Clean settings.
	 * @param string $place    Page type.
	 * @param bool   $strip    Compact banner above the content (always one) or sidebar cards.
	 *
	 * @return string Escaped HTML.
	 */
	public static function body( array $instance, $place, $strip ) {
		$html = '';
		foreach ( CommunityBanners::pick( $place, $strip ? 1 : $instance['count'] ) as $banner ) {
			$html .= CommunityPromotions::template( 'banner', $banner + [ 'strip' => (bool) $strip ] );
		}

		return $html;
	}

	/**
	 * @param array $instance Settings.
	 *
	 * @return string
	 */
	public function form( $instance ) {
		$instance = self::clean( $instance );
		printf(
			'<p><label for="%1$s">%2$s</label> <input class="tiny-text" type="number" min="1" max="%5$d" id="%1$s" name="%3$s" value="%4$d"></p>',
			esc_attr( $this->get_field_id( 'count' ) ),
			esc_html__( 'Banners at the same time', 'slimming-plus' ),
			esc_attr( $this->get_field_name( 'count' ) ),
			absint( $instance['count'] ),
			absint( self::MAX )
		);
		echo '<p>' . esc_html__( 'Add and change banners in Listings › Community banners. Without a running banner nothing is shown here.', 'slimming-plus' ) . '</p>';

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
	 * @return array{count:int}
	 */
	public static function clean( $instance ) {
		$count = is_array( $instance ) && isset( $instance['count'] ) && is_scalar( $instance['count'] ) ? absint( $instance['count'] ) : 1;

		return [ 'count' => max( 1, min( self::MAX, $count ) ) ];
	}
}
