<?php
/**
 * Our Elementor widgets and the assets they share with the join pages.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Elementor;

defined( 'ABSPATH' ) || exit;

final class Widgets {

	/** Widget name of LoginRegisterWidget. */
	const LOGIN_REGISTER = 'spd-login-register';

	/**
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'register_assets' ], 5 );
		add_action( 'elementor/widgets/register', [ __CLASS__, 'register' ] );
	}

	/**
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style( 'spd-professional-join', SPD_URL . 'assets/css/professional-join.css', [], SPD_VERSION );
		wp_register_style( 'spd-login-register', SPD_URL . 'assets/css/login-register.css', [ 'spd-professional-join' ], SPD_VERSION );
		wp_register_script( 'spd-join', SPD_URL . 'assets/js/join.js', [], SPD_VERSION, true );
	}

	/**
	 * @param \Elementor\Widgets_Manager $manager Widgets manager.
	 *
	 * @return void
	 */
	public static function register( $manager ) {
		$manager->register( new LoginRegisterWidget() );
	}
}
