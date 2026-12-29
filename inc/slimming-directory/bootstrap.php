<?php
/**
 * Slimming Plus Directory: child theme bootstrap.
 *
 * Loaded from the child theme's functions.php. Everything the directory needs
 * (setup migration, user types, BuddyBoss glue, template overrides) starts here.
 *
 * @package SlimmingPlus\Directory
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'SPD_VERSION' ) ) {
	return;
}

define( 'SPD_VERSION', '1.0.11' );
define( 'SPD_PATH', __DIR__ . '/' );
define( 'SPD_URL', get_stylesheet_directory_uri() . '/inc/slimming-directory/' );

/**
 * PSR-4 autoloader for SlimmingPlus\Directory\ → inc/slimming-directory/src/.
 * Only class names made of safe characters are resolved, and only inside src/.
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'SlimmingPlus\\Directory\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		if ( ! preg_match( '/^[A-Za-z0-9_\\\\]+$/', $relative ) ) {
			return;
		}
		$file = SPD_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

add_action( 'after_setup_theme', [ 'SlimmingPlus\\Directory\\Plugin', 'init' ], 20 );
