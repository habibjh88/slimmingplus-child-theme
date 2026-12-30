<?php
/**
 * Landing page: loads its small stylesheet (assets/css/landing.css) and leaves the "Featured professionals" band out while it would be empty.
 *
 * The band (elementor-templates/landing.json, built by tools/build-landing.py) carries the CSS
 * class CLASS_FEATURED. While no published listing is featured, the frontend skips the whole
 * section instead of showing a large band with one "coming soon" line. The Elementor editor and
 * preview always show it, so the client can still edit it. Any Elementor section with the class
 * behaves the same, on any page.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Elementor;

use SlimmingPlus\Directory\Setup\Steps\PagesStep;

defined( 'ABSPATH' ) || exit;

final class LandingSections {

	/** Section CSS class (Elementor → Advanced → CSS Classes). */
	const CLASS_FEATURED = 'spd-if-featured';

	/** @var bool|null Featured listing found (per request). */
	private static $has_featured = null;

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
		if ( ! apply_filters( 'spd_landing_hide_empty_featured', true ) ) {
			return;
		}
		add_filter( 'elementor/frontend/section/should_render', [ __CLASS__, 'should_render' ], 10, 2 );
		add_filter( 'elementor/frontend/container/should_render', [ __CLASS__, 'should_render' ], 10, 2 );
		// Elementor's element cache stores the page HTML; a dynamic element is rendered on every request.
		add_filter( 'elementor/element/is_dynamic_content', [ __CLASS__, 'is_dynamic' ], 10, 2 );
	}

	/**
	 * Load the landing page CSS on the landing page only.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		$landing = PagesStep::page_id( 'landing' );
		if ( $landing && (int) get_queried_object_id() === $landing ) {
			wp_enqueue_style( 'spd-landing', SPD_URL . 'assets/css/landing.css', [], SPD_VERSION );
			// In the head, not when the widget prints: no unstyled first paint.
			wp_enqueue_style( 'spd-login-register' );
		}
	}

	/**
	 * Our band is dynamic: whether it shows depends on today's featured listings, not on the page.
	 *
	 * @param bool  $is_dynamic Dynamic so far.
	 * @param array $raw_data   Element raw data.
	 * @return bool
	 */
	public static function is_dynamic( $is_dynamic, $raw_data ) {
		if ( $is_dynamic || ! is_array( $raw_data ) ) {
			return $is_dynamic;
		}

		return self::has_class( $raw_data['settings']['css_classes'] ?? '' );
	}

	/**
	 * @param mixed $classes CSS classes setting.
	 * @return bool
	 */
	private static function has_class( $classes ) {
		return is_string( $classes ) && in_array( self::CLASS_FEATURED, preg_split( '/\s+/', trim( $classes ) ), true );
	}

	/**
	 * @param bool                   $should_render Render the element.
	 * @param \Elementor\Element_Base $element      Section or container.
	 * @return bool
	 */
	public static function should_render( $should_render, $element ) {
		if ( ! $should_render || ! is_object( $element ) || ! method_exists( $element, 'get_settings' ) ) {
			return $should_render;
		}

		if ( ! self::has_class( $element->get_settings( 'css_classes' ) ) ) {
			return $should_render;
		}

		if ( self::is_editing() ) {
			return $should_render;
		}

		return self::has_featured();
	}

	/**
	 * Elementor editor or preview: always show the band.
	 *
	 * @return bool
	 */
	private static function is_editing() {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$elementor = \Elementor\Plugin::$instance;

		return ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() )
			|| ( isset( $elementor->preview ) && $elementor->preview->is_preview_mode() );
	}

	/**
	 * At least one published, featured listing (CL meta "featured" = 1; CL's cron removes it at expiry).
	 *
	 * @return bool
	 */
	private static function has_featured() {
		if ( null !== self::$has_featured ) {
			return self::$has_featured;
		}
		$post_type = function_exists( 'rtcl' ) && isset( rtcl()->post_type ) ? rtcl()->post_type : 'rtcl_listing';

		$ids = get_posts(
			[
				'post_type'        => $post_type,
				'post_status'      => 'publish',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				'meta_query'       => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one row, LIMIT 1.
					[
						'key'   => 'featured',
						'value' => 1,
					],
				],
			]
		);

		self::$has_featured = ! empty( $ids );

		return self::$has_featured;
	}
}
