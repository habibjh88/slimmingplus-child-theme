<?php
/**
 * No YouTube / Vimeo cookies on pages without an AutomatorWP video.
 *
 * AutomatorWP Pro loads the YouTube and Vimeo player APIs on every page. YouTube's script sets
 * identifying cookies (VISITOR_INFO1_LIVE, YSC…) as soon as it loads, before any consent, while
 * the Privacy Policy promises consent for non-essential cookies. The scripts only work on videos
 * printed by the [automatorwp_youtube] / [automatorwp_vimeo] shortcodes, so they are now loaded
 * only when one of those shortcodes is on the page. Video automations keep working.
 *
 * Videos on professional profiles don't use these scripts (see Cl\ProfilePage: youtube-nocookie.com
 * and Vimeo's "do not track" player).
 *
 * Off switch: add_filter( 'spd_limit_video_scripts', '__return_false' );
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Privacy;

defined( 'ABSPATH' ) || exit;

final class VideoScripts {

	/** Shortcode => script handles AutomatorWP enqueues for it (priority 100). */
	const SCRIPTS = [
		'automatorwp_youtube' => [ 'automatorwp-youtube-api-js', 'automatorwp-youtube-js' ],
		'automatorwp_vimeo'   => [ 'automatorwp-vimeo-api-js', 'automatorwp-vimeo-js' ],
	];

	/** @var array<string,bool> Shortcodes already printed in this request. */
	private static $used = [];

	/**
	 * @return void
	 */
	public static function init() {
		/**
		 * Whether AutomatorWP's video scripts load only on pages with an AutomatorWP video.
		 *
		 * @param bool $enabled Default true.
		 */
		if ( ! apply_filters( 'spd_limit_video_scripts', true ) ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'dequeue' ], 101 );
		add_filter( 'do_shortcode_tag', [ __CLASS__, 'enqueue_for_shortcode' ], 10, 2 );
	}

	/**
	 * Take the scripts off the page again, unless their shortcode was already printed.
	 *
	 * @return void
	 */
	public static function dequeue() {
		foreach ( self::SCRIPTS as $tag => $handles ) {
			if ( empty( self::$used[ $tag ] ) ) {
				array_map( 'wp_dequeue_script', $handles );
			}
		}
	}

	/**
	 * Load the scripts for a video that is on the page (they print in the footer).
	 *
	 * @param string $output Shortcode output, returned unchanged.
	 * @param string $tag    Shortcode name.
	 *
	 * @return string
	 */
	public static function enqueue_for_shortcode( $output, $tag ) {
		if ( isset( self::SCRIPTS[ $tag ] ) && empty( self::$used[ $tag ] ) ) {
			self::$used[ $tag ] = true;
			foreach ( self::SCRIPTS[ $tag ] as $handle ) {
				if ( wp_script_is( $handle, 'registered' ) ) {
					wp_enqueue_script( $handle );
				}
			}
		}

		return $output;
	}
}
