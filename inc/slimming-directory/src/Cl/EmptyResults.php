<?php
/**
 * Directory archives without a result (e.g. a category nobody has joined yet): say why it is empty and
 * offer a way on, instead of CL's bare "No result found.".
 *
 * CL's Ajax filter prints the text in the browser (`rtcl_ajax_filter_localize`, "no_result_found");
 * assets/js/empty-results.js adds the hint and the button after each render. Display only.
 *
 * Off switch: add_filter( 'spd_empty_results', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

use SlimmingPlus\Directory\BuddyBoss\SingleLogin;

defined( 'ABSPATH' ) || exit;

final class EmptyResults {

	const HANDLE = 'spd-empty-results';

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether empty directory results explain themselves and offer a button.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_empty_results', true ) ) {
			return;
		}
		add_filter( 'rtcl_ajax_filter_localize', [ __CLASS__, 'text' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'assets' ], 30 );
	}

	/**
	 * @param mixed $data CL's Ajax filter strings.
	 *
	 * @return mixed
	 */
	public static function text( $data ) {
		// Only CL's own text (in any language); another filter's text is kept.
		if ( is_array( $data ) && isset( $data['no_result_found'] ) && __( 'No result found.', 'classified-listing' ) === $data['no_result_found'] ) {
			$data['no_result_found'] = __( 'No professionals found', 'slimming-plus' );
		}

		return $data;
	}

	/**
	 * @return void
	 */
	public static function assets() {
		$is_archive = is_callable( [ '\Rtcl\Helpers\Functions', 'is_listings' ] ) && \Rtcl\Helpers\Functions::is_listings();
		if ( ! $is_archive && ! ( function_exists( 'rtcl' ) && is_tax( get_object_taxonomies( rtcl()->post_type ) ) ) ) {
			return;
		}
		wp_enqueue_style( self::HANDLE, SPD_URL . 'assets/css/empty-results.css', [], SPD_VERSION );
		wp_enqueue_script( self::HANDLE, SPD_URL . 'assets/js/empty-results.js', [ 'jquery' ], SPD_VERSION, true );
		wp_add_inline_script(
			self::HANDLE,
			'window.spdEmptyResults = ' . wp_json_encode(
				[
					'hint'   => __( 'The directory is still growing. Try another category, location or keyword, or look through all professionals.', 'slimming-plus' ),
					'button' => __( 'View all professionals', 'slimming-plus' ),
					'url'    => esc_url_raw( SingleLogin::directory_url() ),
				],
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}
}
