<?php
/**
 * Setup step: BuddyBoss "Private REST APIs" on.
 *
 * The community is private, but BuddyBoss' REST API still answers visitors (member names, activity,
 * groups, forums) until this BuddyBoss setting is on. It is switched on once: when an admin turns it
 * off afterwards, it stays off. Webhooks that must keep working for visitors: see
 * BuddyBoss\PrivateRestApi.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Setup\Steps;

defined( 'ABSPATH' ) || exit;

final class PrivateRestApiStep extends Step {

	/** BuddyBoss option: BuddyBoss → Settings → Advanced → Privacy → Private REST APIs. */
	const OPTION = 'bb-enable-private-rest-apis';

	/** Our option: the setting was switched on (or found on) by this step. */
	const OPTION_DONE = 'spd_setup_private_rest';

	/**
	 * @return string
	 */
	public function id() {
		return 'private-rest-api';
	}

	/**
	 * @return string
	 */
	public function label() {
		return __( 'BuddyBoss privacy (Private REST APIs)', 'slimming-plus' );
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
		$target = __( 'Private REST APIs', 'slimming-plus' );

		if ( ! function_exists( 'bp_get_option' ) || ! function_exists( 'bp_update_option' ) || ! function_exists( 'bp_enable_private_rest_apis' ) || ! function_exists( 'bp_enable_private_network' ) ) {
			return [ $this->row( self::SKIP, $target, __( 'Needs the BuddyBoss Platform.', 'slimming-plus' ) ) ];
		}
		if ( bp_get_option( self::OPTION, 0 ) ) {
			if ( $write ) {
				update_option( self::OPTION_DONE, 1, false );
			}

			return [ $this->row( self::OK, $target, __( 'On', 'slimming-plus' ) ) ];
		}
		if ( get_option( self::OPTION_DONE ) ) {
			return [ $this->row( self::KEEP, $target, __( 'Switched off by an admin; not changed.', 'slimming-plus' ) ) ];
		}
		// Inverted in BuddyBoss: true means the community is public.
		if ( bp_enable_private_network() ) {
			return [ $this->row( self::SKIP, $target, __( 'The community is public (Private Website is off).', 'slimming-plus' ) ) ];
		}
		// BuddyBoss ignores the setting while its app is public.
		if ( function_exists( 'bbapp_is_private_app_enabled' ) && ! bbapp_is_private_app_enabled() ) {
			return [ $this->row( self::SKIP, $target, __( 'Switch on "Private App" in the BuddyBoss App settings first.', 'slimming-plus' ) ) ];
		}

		if ( $write ) {
			bp_update_option( self::OPTION, 1 );
			if ( ! bp_get_option( self::OPTION, 0 ) ) {
				return [ $this->row( self::ERROR, $target, __( 'The setting could not be saved.', 'slimming-plus' ) ) ];
			}
			update_option( self::OPTION_DONE, 1, false );
		}

		return [ $this->row( self::UPDATE, $target, __( 'Off → On: visitors can no longer read members, activity, groups and forums through the REST API', 'slimming-plus' ) ) ];
	}
}
