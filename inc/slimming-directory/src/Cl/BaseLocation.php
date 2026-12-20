<?php
/**
 * UK as the directory's base country.
 *
 * CL has no setting for it: Functions::get_base_location() defaults to US / CA and is
 * only changed through the `rtcl_get_base_location` filter. It is the default billing
 * country at checkout and the default phone country code (Settings → Misc → Phone).
 * Code only, nothing in the DB.
 *
 * @package SlimmingPlus\Directory
 */

namespace SlimmingPlus\Directory\Cl;

defined( 'ABSPATH' ) || exit;

final class BaseLocation {

	/**
	 * @return void
	 */
	public static function init() {
		// Early priority so another plugin or a later filter can still change it.
		add_filter( 'rtcl_get_base_location', [ __CLASS__, 'base_location' ], 5 );
	}

	/**
	 * @param mixed $location [ country, state ].
	 *
	 * @return array
	 */
	public static function base_location( $location ) {
		$location = is_array( $location ) ? $location : [];

		/**
		 * Base country for the directory (2-letter code). Default GB.
		 *
		 * @param string $country Country code.
		 */
		$country = strtoupper( (string) apply_filters( 'spd_base_country', 'GB' ) );
		if ( ! preg_match( '/^[A-Z]{2}$/', $country ) ) {
			return $location;
		}

		$location['country'] = $country;
		$location['state']   = '';

		return $location;
	}
}
